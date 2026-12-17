<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        Gate::authorize('settings.manage');

        return response()->json([
            'success' => true,
            'data' => Setting::query()
                ->orderBy('group')
                ->orderBy('key')
                ->get()
                ->mapWithKeys(fn (Setting $setting): array => [
                    $setting->key => $setting->typedValue(),
                ]),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        Gate::authorize('settings.manage');

        $validated = $request->validate([
            'pickup_enabled' => ['sometimes', 'boolean'],
            'pickup_shop_name' => ['required_if:pickup_enabled,true', 'nullable', 'string', 'max:255'],
            'pickup_shop_address' => ['required_if:pickup_enabled,true', 'nullable', 'string', 'max:1000'],
            'pickup_shop_phone' => ['required_if:pickup_enabled,true', 'nullable', 'string', 'max:30'],
            'pickup_opening_hours' => ['required_if:pickup_enabled,true', 'nullable', 'string', 'max:255'],
            'pickup_google_maps_url' => ['nullable', 'url:https', 'max:2048'],
            'pickup_instructions' => ['nullable', 'string', 'max:1000'],
            'store_name' => ['required', 'string', 'max:255'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'support_phone' => ['nullable', 'string', 'max:30'],
            'currency' => ['required', Rule::in(['MMK'])],
            'timezone' => ['required', 'timezone'],
            'order_prefix' => [
                'required',
                'string',
                'max:10',
                'regex:/^[A-Z0-9]+$/',
            ],
            'default_low_stock_threshold' => [
                'required',
                'integer',
                'min:0',
                'max:1000000',
            ],
            'tax_rate' => [
                'required',
                'numeric',
                'min:0',
                'max:100',
            ],
            'shipping_fee' => [
                'required',
                'numeric',
                'min:0',
            ],
            'checkout_discount_enabled' => [
                'required',
                'boolean',
            ],
            'checkout_discount_percent' => [
                'required',
                'numeric',
                'min:0',
                'max:100',
            ],
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated as $key => $value) {
                $storedValue = is_bool($value)
                    ? ($value ? '1' : '0')
                    : (string) ($value ?? '');

                Setting::query()
                    ->where('key', $key)
                    ->update([
                        'value' => $storedValue,
                    ]);
            }
        });

        Cache::forget('app.settings');

        return response()->json([
            'success' => true,
            'message' => 'Settings updated successfully.',
            'data' => $validated,
        ]);
    }
}
