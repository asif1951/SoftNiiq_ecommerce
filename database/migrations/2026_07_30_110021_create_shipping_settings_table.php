<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('shipping_settings', function (Blueprint $table) {
            $table->id();
            
            // Shipping Methods
            $table->boolean('inside_city')->default(true);
            $table->boolean('outside_city')->default(true);
            $table->boolean('pickup')->default(false);
            $table->string('inside_city_label')->default('Inside Sylhet');
            $table->string('outside_city_label')->default('Outside Sylhet');
            
            // Shipping Charges
            $table->decimal('inside_city_charge', 10, 2)->default(60);
            $table->decimal('outside_city_charge', 10, 2)->default(120);
            $table->decimal('additional_charge', 10, 2)->default(0);
            $table->string('additional_charge_label')->nullable();
            
            // Free Shipping
            $table->boolean('free_shipping_enabled')->default(true);
            $table->decimal('free_shipping_minimum_order', 10, 2)->default(2000);
            
            // Delivery Time
            $table->string('inside_city_delivery_time')->default('1-2');
            $table->string('outside_city_delivery_time')->default('2-5');
            
            // Courier
            $table->string('courier_name')->default('steadfast');
            $table->boolean('courier_api_enabled')->default(false);
            $table->string('courier_api_key')->nullable();
            $table->string('courier_secret_key')->nullable();
            $table->string('courier_base_url')->nullable();
            $table->boolean('courier_sandbox_mode')->default(false);
            
            // Default Zone & Status
            $table->string('default_zone')->default('inside');
            $table->boolean('shipping_status')->default(true);
            
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('shipping_settings');
    }
};