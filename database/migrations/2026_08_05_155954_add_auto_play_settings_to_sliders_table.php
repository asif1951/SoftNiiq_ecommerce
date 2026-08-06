<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slider_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('auto_play_enabled')->default(true);
            $table->integer('auto_play_interval')->default(4000);
            $table->timestamps();
        });

        // Insert default settings
        DB::table('slider_settings')->insert([
            'auto_play_enabled' => true,
            'auto_play_interval' => 4000,
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('slider_settings');
    }
};