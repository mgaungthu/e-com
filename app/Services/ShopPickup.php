<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Validation\ValidationException;

final class ShopPickup
{
    public static function location(): ?array
    {
        $settings = Setting::where('group', 'pickup')->pluck('value', 'key');
        if (!filter_var($settings['pickup_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        $location = [];
        foreach (['name', 'address', 'phone', 'opening_hours', 'google_maps_url', 'instructions'] as $field) {
            $key = in_array($field, ['name', 'address', 'phone']) ? 'pickup_shop_'.$field : 'pickup_'.$field;
            $location[$field] = $settings[$key] ?? '';
            if (blank($location[$field]) && !in_array($field, ['google_maps_url', 'instructions'])) {
                return null;
            }
        }

        return $location;
    }

    public static function requireLocation(): array
    {
        return self::location() ?? throw ValidationException::withMessages([
            'fulfillment_method' => 'Shop pickup is currently unavailable.',
        ]);
    }
}
