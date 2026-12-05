<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Order module settings, one row per shop (settings = JSON).
 * Every key, type and default comes from config/order_settings.php.
 *
 *   OrderSetting::forShop()             -> all non-sensitive settings of the shop (defaults filled in)
 *   OrderSetting::get('allow_skip')     -> one value (sensitive keys return $default)
 *   OrderSetting::saveForShop($input)   -> validate + save (hashes delete_mpin, ignores unknown keys)
 *   OrderSetting::saveField($k, $v)     -> save one key from the order form ('form_save' => true)
 *   OrderSetting::hasDeleteMpin()       -> whether shop has a custom delete M-PIN saved
 *   OrderSetting::checkDeleteMpin($pin) -> verify PIN against saved hash or config('order.delete_pin') fallback
 */
class OrderSetting extends Model
{
    protected $table = 'order_settings';
    protected $fillable = ['shop_id', 'settings'];
    protected $casts = ['settings' => 'array'];

    /** per-request cache: shop_id => non-sensitive settings */
    protected static array $cache = [];

    public static function schema(): array
    {
        return (array) config('order_settings.fields', []);
    }

    public static function defaults(): array
    {
        $out = [];
        foreach (static::schema() as $key => $f) {
            if (! empty($f['sensitive']) || ($f['type'] ?? '') === 'mpin') {
                continue;
            }
            $out[$key] = $f['default'] ?? null;
        }

        return $out;
    }

    public static function shopId(): int
    {
        if (auth()->check() && isset(auth()->user()->shop_id)) {
            return (int) auth()->user()->shop_id;
        }

        return (int) config('shop.id', 1);
    }

    protected static function rawSaved(?int $shopId = null): array
    {
        $id = $shopId ?? static::shopId();
        try {
            if (Schema::hasTable((new static)->getTable())) {
                $row = static::where('shop_id', $id)->first();

                return $row ? (array) $row->settings : [];
            }
        } catch (\Throwable $e) {
            return [];
        }

        return [];
    }

    public static function forShop(?int $shopId = null): array
    {
        $id = $shopId ?? static::shopId();
        if (isset(static::$cache[$id])) {
            return static::$cache[$id];
        }

        $saved = static::rawSaved($id);
        $merged = array_merge(static::defaults(), static::clean($saved));

        // Never expose sensitive keys (such as delete_mpin)
        foreach (static::schema() as $key => $f) {
            if (! empty($f['sensitive']) || ($f['type'] ?? '') === 'mpin') {
                unset($merged[$key]);
            }
        }
        unset($merged['delete_mpin']);

        return static::$cache[$id] = $merged;
    }

    public static function clearCache(): void
    {
        static::$cache = [];
    }

    public static function get(string $key, $default = null, ?int $shopId = null)
    {
        $schema = static::schema();
        if ($key === 'delete_mpin' || ! empty($schema[$key]['sensitive']) || (($schema[$key]['type'] ?? '') === 'mpin')) {
            return $default;
        }

        $all = static::forShop($shopId);

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function hasDeleteMpin(?int $shopId = null): bool
    {
        $saved = static::rawSaved($shopId);

        return ! empty($saved['delete_mpin']) && is_string($saved['delete_mpin']);
    }

    public static function checkDeleteMpin(string $pin, ?int $shopId = null): bool
    {
        $saved = static::rawSaved($shopId);
        if (! empty($saved['delete_mpin']) && is_string($saved['delete_mpin'])) {
            return Hash::check($pin, $saved['delete_mpin']);
        }

        $fallback = (string) config('order.delete_pin', '1234');

        return hash_equals($fallback, (string) $pin);
    }

    /** Keep only known non-sensitive keys, and only valid values for each type. */
    public static function clean(array $input): array
    {
        $out = [];
        foreach (static::schema() as $key => $f) {
            if (! array_key_exists($key, $input)) {
                continue;
            }
            if (! empty($f['sensitive']) || ($f['type'] ?? '') === 'mpin') {
                continue;
            }
            $v = $input[$key];
            $def = $f['default'] ?? null;
            switch ($f['type'] ?? 'text') {
                case 'bool':
                    $b = filter_var($v, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    $out[$key] = $b === null ? (bool) $def : $b;
                    break;
                case 'select':
                case 'cards':
                    $out[$key] = array_key_exists((string) $v, (array) ($f['options'] ?? [])) ? (string) $v : $def;
                    break;
                case 'number':
                case 'range':
                    $n = is_numeric($v) ? (int) $v : (int) $def;
                    if (isset($f['min'])) {
                        $n = max((int) $f['min'], $n);
                    }
                    if (isset($f['max'])) {
                        $n = min((int) $f['max'], $n);
                    }
                    $out[$key] = $n;
                    break;
                case 'multi':
                    $allowed = array_keys((array) ($f['options'] ?? []));
                    $list = array_values(array_unique(array_intersect(array_map('strval', (array) $v), $allowed)));
                    usort($list, fn ($a, $b) => array_search($a, $allowed) <=> array_search($b, $allowed));
                    if (! empty($f['max'])) {
                        $list = array_slice($list, 0, (int) $f['max']);
                    }
                    $out[$key] = $list;
                    break;
                case 'image':
                    $v = trim((string) $v);
                    $out[$key] = ($v === '' || static::isStoredImage($v)) ? $v : (string) $def;
                    break;
                default: // text
                    $t = mb_substr(trim((string) $v), 0, (int) ($f['max'] ?? 255));
                    if (! empty($f['max_words'])) {
                        $t = implode(' ', array_slice(preg_split('/\s+/u', $t, -1, PREG_SPLIT_NO_EMPTY), 0, (int) $f['max_words']));
                    }
                    $out[$key] = $t;
            }
        }

        return $out;
    }

    public static function saveForShop(array $input, ?int $shopId = null): array
    {
        $id = $shopId ?? static::shopId();
        $rawSaved = static::rawSaved($id);
        $existingHash = $rawSaved['delete_mpin'] ?? null;

        $input = static::storeImages($input, $id);
        $values = array_merge(static::forShop($id), static::clean($input));

        // Handle delete_mpin separately: validate 4-6 digits & store ONLY Hash::make()
        if (array_key_exists('delete_mpin', $input) && $input['delete_mpin'] !== null && $input['delete_mpin'] !== '') {
            $pin = (string) $input['delete_mpin'];
            if (! preg_match('/^\d{4,6}$/', $pin)) {
                throw new \InvalidArgumentException('Delete M-PIN must be 4 to 6 digits');
            }
            $values['delete_mpin'] = Hash::make($pin);
        } elseif (! empty($existingHash)) {
            $values['delete_mpin'] = $existingHash;
        }

        static::updateOrCreate(['shop_id' => $id], ['settings' => $values]);
        unset(static::$cache[$id]);

        return static::forShop($id);
    }

    /**
     * Strip sensitive keys if the model itself is serialized to array/JSON.
     */
    public function toArray(): array
    {
        $arr = parent::toArray();
        if (isset($arr['settings']) && is_array($arr['settings'])) {
            unset($arr['settings']['delete_mpin']);
            foreach (static::schema() as $key => $f) {
                if (! empty($f['sensitive']) || ($f['type'] ?? '') === 'mpin') {
                    unset($arr['settings'][$key]);
                }
            }
        }

        return $arr;
    }

    /** Save ONE key from the order form (e.g. form_hidden_fields). Other keys are refused. */
    public static function saveField(string $key, $value, ?int $shopId = null): array
    {
        $f = static::schema()[$key] ?? null;
        if (! $f || empty($f['form_save'])) {
            throw new \InvalidArgumentException('This setting can not be saved from here');
        }

        return static::saveForShop([$key => $value], $shopId);
    }

    /** An image value we stored before (public disk URL of this module's folder). */
    public static function isStoredImage(string $v): bool
    {
        return str_contains($v, '/order_settings/') && ! str_contains($v, '..') && preg_match('/\.(png|jpe?g|webp|svg)$/i', $v);
    }

    /**
     * For every image field: a new "data:image/...;base64," (or URL-encoded SVG) value from the page is
     * checked (type + size) and written to storage/app/public/order_settings/shop_{id}/, and the value
     * becomes the public URL. Run "php artisan storage:link" once so /storage/... URLs work.
     */
    public static function storeImages(array $input, int $shopId): array
    {
        $old = static::forShop($shopId);
        foreach (static::schema() as $key => $f) {
            if (($f['type'] ?? '') !== 'image' || ! isset($input[$key])) {
                continue;
            }
            $v = (string) $input[$key];
            if (! str_starts_with($v, 'data:')) {
                continue;
            }
            if (! preg_match('#^data:image/(png|jpe?g|webp|svg\+xml)(;charset=[\w-]+)?(;base64)?,(.*)$#s', $v, $m)) {
                throw new \InvalidArgumentException(($f['label'] ?? $key) . ': choose a PNG, JPG, SVG or WEBP image');
            }
            $bin = $m[3] ? base64_decode($m[4], true) : rawurldecode($m[4]);
            if ($bin === false || $bin === '') {
                throw new \InvalidArgumentException(($f['label'] ?? $key) . ': the image could not be read');
            }
            if (strlen($bin) > (int) ($f['max_kb'] ?? 1024) * 1024) {
                throw new \InvalidArgumentException(($f['label'] ?? $key) . ': keep the image under ' . (int) ($f['max_kb'] ?? 1024) . ' KB');
            }
            $ext = ['png' => 'png', 'jpg' => 'jpg', 'jpeg' => 'jpg', 'webp' => 'webp', 'svg+xml' => 'svg'][$m[1]];
            if ($ext === 'svg' && preg_match('/<script|on\w+\s*=|javascript:/i', $bin)) {
                throw new \InvalidArgumentException(($f['label'] ?? $key) . ': this SVG is not allowed');
            }
            $path = 'order_settings/shop_' . $shopId . '/' . $key . '_' . date('YmdHis') . '_' . substr(md5($bin), 0, 6) . '.' . $ext;
            Storage::disk('public')->put($path, $bin);
            if (! empty($old[$key]) && static::isStoredImage($old[$key])) {
                $oldPath = ltrim(preg_replace('#^.*?/storage/#', '', $old[$key]), '/');
                if (str_starts_with($oldPath, 'order_settings/shop_' . $shopId . '/')) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
            $input[$key] = Storage::disk('public')->url($path);
        }

        return $input;
    }
}
