<?php

use App\Models\JewelleryType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

if (! function_exists('header_btn_generate')) {
    /**
     * Build a breadcrumb header action button descriptor.
     *
     * @return array<string, string>
     */
    function header_btn_generate(string $title, string $url, string $icon = ''): array
    {
        return [
            'type' => 'button',
            'title' => $title,
            'url' => $url,
            'icon' => $icon,
        ];
    }
}

if (! function_exists('list_menu_generate')) {
    /**
     * Build a breadcrumb list switcher menu descriptor.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    function list_menu_generate(array $items = []): array
    {
        return [
            'type' => 'menu',
            'items' => $items,
        ];
    }
}

if (! function_exists('new_component_array')) {
    /**
     * Build breadcrumb component payload.
     *
     * @param  array<string, string>  $path
     * @return array<string, mixed>
     */
    function new_component_array(string $type, string $title, array $path = []): array
    {
        return [
            'type' => $type,
            'title' => $title,
            'path' => $path,
        ];
    }
}

if (! function_exists('states')) {
    /**
     * Return Indian states/UTs from config/india_locations.php as objects ({code, name}).
     */
    function states(): Collection
    {
        $states = (array) config('india_locations.states', []);

        return collect($states)->map(function (string $state): object {
            return (object) [
                'code' => $state,
                'name' => $state,
            ];
        });
    }
}

if (! function_exists('get_shop_metal_karats')) {
    /**
     * Return configured metal karats/purities as object entries.
     *
     * @return array<int, object>
     */
    function get_shop_metal_karats(string|int $metal = '1', ?int $shopId = null, ?int $branchId = null): array
    {
        $normalized = strtolower(trim((string) $metal));
        $key = in_array($normalized, ['2', 'silver'], true) ? 'SILVER' : 'GOLD';
        $karats = (array) config("order.karats.{$key}", []);

        return array_map(static fn (array $item): object => (object) $item, $karats);
    }
}

if (! function_exists('categories')) {
    /**
     * Return jewellery categories collection for default category hints on the order form.
     */
    function categories(?int $limit = null): Collection
    {
        $items = collect();

        try {
            if (Schema::hasTable('jewellery_types')) {
                $query = JewelleryType::query()->select('name')->distinct()->orderBy('name');
                if ($limit !== null && $limit > 0) {
                    $query->limit($limit);
                }
                $items = $query->get()->map(static fn ($row): object => (object) ['name' => $row->name]);
            }
        } catch (\Throwable $e) {
            $items = collect();
        }

        if ($items->isEmpty()) {
            $defaults = ['Ring', 'Chain', 'Bangle', 'Earring', 'Necklace'];
            if ($limit !== null && $limit > 0) {
                $defaults = array_slice($defaults, 0, $limit);
            }
            $items = collect($defaults)->map(static fn (string $name): object => (object) ['name' => $name]);
        }

        return $items;
    }
}
