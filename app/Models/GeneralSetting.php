<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GeneralSetting extends Model
{
    protected $table = 'general_settings';
    
    protected $fillable = ['key', 'value', 'type', 'meta'];

    protected $casts = [
        'meta' => 'array',
    ];

    public static function get($key, $default = null)
    {
        $setting = self::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    public static function set($key, $value, $type = 'string', $meta = null)
    {
        return self::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'type' => $type, 'meta' => $meta]
        );
    }

    public static function getLogoUrl()
    {
        $logo = self::get('store_logo');
        return $logo ? asset('storage/' . $logo) : null;
    }

    public static function getFaviconUrl()
    {
        $favicon = self::get('store_favicon');
        return $favicon ? asset('storage/' . $favicon) : null;
    }

    public static function getStoreName()
    {
        return self::get('store_name', 'My E-Commerce Store');
    }

    public static function getStoreEmail()
    {
        return self::get('store_email', 'info@mystore.com');
    }

    public static function getStorePhone()
    {
        return self::get('store_phone', '+1 (555) 123-4567');
    }

    public static function getStoreAddress()
    {
        return self::get('store_address', '123 Main Street, New York, NY 10001');
    }

    public static function getStoreCountry()
    {
        return self::get('store_country', 'United States');
    }

    public static function getStoreCurrency()
    {
        return self::get('store_currency', 'USD');
    }

    public static function getStoreTimezone()
    {
        return self::get('store_timezone', 'America/New_York');
    }

    public static function getStoreStatus()
    {
        return self::get('store_status', 'active');
    }

    public static function isMaintenanceMode()
    {
        return self::get('maintenance_mode', '0') === '1';
    }
}