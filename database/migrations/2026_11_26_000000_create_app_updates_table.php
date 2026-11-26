<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_updates', function (Blueprint $table) {
            $table->string('channel')->primary();
            $table->json('draft')->nullable();
            $table->json('published')->nullable();
        });

        foreach (['ios', 'android', 'android-apk'] as $channel) {
            DB::table('app_updates')->insert(['channel' => $channel]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_updates');
    }
};
