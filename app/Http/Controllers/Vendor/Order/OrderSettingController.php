<?php

namespace App\Http\Controllers\Vendor\Order;

use App\Http\Controllers\Controller;
use App\Models\OrderLog;
use App\Models\OrderSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Order setting page (Setting button on the order board).
 *   GET  vendor.orders.settings       -> page
 *   POST vendor.orders.settings.save  -> save (JSON: { settings: {...} })
 *   POST vendor.orders.settings.field -> save one key from the order form (JSON: { key, value })
 * What can be saved is defined in config/order_settings.php.
 */
class OrderSettingController extends Controller
{
    public function index()
    {
        return view('vendors.orders.settings.index', [
            'settings' => OrderSetting::forShop(),
            'schema' => OrderSetting::schema(),
            'categories' => (array) config('order_settings.categories', []),
            'mpinIsSet' => OrderSetting::hasDeleteMpin(),
        ]);
    }

    public function save(Request $request)
    {
        try {
            $input = (array) $request->input('settings', []);
            $schema = OrderSetting::schema();
            $input = array_filter($input, fn ($k) => (($schema[$k]['page'] ?? true) !== false), ARRAY_FILTER_USE_KEY);

            // Validate M-PIN change if a new delete_mpin is submitted
            $changingMpin = array_key_exists('delete_mpin', $input) && $input['delete_mpin'] !== null && $input['delete_mpin'] !== '';
            $rateKey = 'order-mpin-change:'.(auth()->id() ?? 'guest').'|'.(string) $request->ip();

            if ($changingMpin) {
                if (RateLimiter::tooManyAttempts($rateKey, 5)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Too many attempts, try again later',
                    ], 429);
                }

                $newPin = (string) $input['delete_mpin'];
                $confirmPin = $request->input('settings.delete_mpin_confirmation', $request->input('delete_mpin_confirmation'));
                if ($confirmPin !== null && $confirmPin !== $newPin) {
                    throw new \InvalidArgumentException('New M-PIN and confirmation do not match');
                }
                if (OrderSetting::hasDeleteMpin()) {
                    $currentPin = (string) $request->input('settings.current_mpin', $request->input('current_mpin', ''));
                    if ($currentPin === '' || ! OrderSetting::checkDeleteMpin($currentPin)) {
                        RateLimiter::hit($rateKey, 600);
                        throw new \InvalidArgumentException('Current M-PIN is incorrect');
                    }
                }
                RateLimiter::clear($rateKey);
            }

            $values = OrderSetting::saveForShop($input);

            if ($changingMpin) {
                OrderLog::create([
                    'order_id' => null,
                    'action' => 'MPIN_CHANGED',
                    'remark' => 'Delete M-PIN updated',
                    'user_id' => auth()->id(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => now(),
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Settings saved',
                'settings' => $values,
                'mpin_is_set' => OrderSetting::hasDeleteMpin(),
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => 'Could not save settings: '.$e->getMessage()], 500);
        }
    }

    /** Order form "Show / hide fields" saves only form_hidden_fields. */
    public function saveField(Request $request)
    {
        try {
            $key = (string) $request->input('key');
            $values = OrderSetting::saveField($key, $request->input('value'));

            return response()->json(['status' => 'success', 'message' => 'Saved', 'value' => $values[$key] ?? null]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => 'Could not save: '.$e->getMessage()], 500);
        }
    }
}
