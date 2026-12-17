<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('fulfillment_method', 30)->default('delivery');
            $table->json('pickup_location')->nullable();
            $table->json('pickup_contact')->nullable();
            $table->timestamp('ready_for_pickup_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
        });

        foreach (['enabled', 'shop_name', 'shop_address', 'shop_phone', 'opening_hours', 'google_maps_url', 'instructions'] as $field) {
            DB::table('settings')->insert([
                'key' => 'pickup_'.$field,
                'group' => 'pickup',
                'value' => $field === 'enabled' ? '0' : '',
                'type' => $field === 'enabled' ? 'boolean' : 'string',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->where('group', 'pickup')->delete();
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn([
            'fulfillment_method', 'pickup_location', 'pickup_contact', 'ready_for_pickup_at', 'picked_up_at',
        ]));
    }
};
