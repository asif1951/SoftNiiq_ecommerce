<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'inside_city',
        'outside_city',
        'pickup',
        'inside_city_label',
        'outside_city_label',
        'inside_city_charge',
        'outside_city_charge',
        'additional_charge',
        'additional_charge_label',
        'free_shipping_enabled',
        'free_shipping_minimum_order',
        'inside_city_delivery_time',
        'outside_city_delivery_time',
        'courier_name',
        'courier_api_enabled',
        'courier_api_key',
        'courier_secret_key',
        'courier_base_url',
        'courier_sandbox_mode',
        'default_zone',
        'shipping_status',
    ];

    protected $casts = [
        'inside_city' => 'boolean',
        'outside_city' => 'boolean',
        'pickup' => 'boolean',
        'inside_city_charge' => 'decimal:2',
        'outside_city_charge' => 'decimal:2',
        'additional_charge' => 'decimal:2',
        'free_shipping_enabled' => 'boolean',
        'free_shipping_minimum_order' => 'decimal:2',
        'courier_api_enabled' => 'boolean',
        'courier_sandbox_mode' => 'boolean',
        'shipping_status' => 'boolean',
    ];
}