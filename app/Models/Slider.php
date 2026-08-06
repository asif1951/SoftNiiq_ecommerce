<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Slider extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'subtitle',
        'image',
        'button_text',
        'button_link',
        'discount',
        'badge',
        'position',
        'status',
        'order'
    ];

    protected $casts = [
        'order' => 'integer',
        'status' => 'string',
        'position' => 'string'
    ];

    // Scope for active sliders
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // Scope for ordered sliders
    public function scopeOrdered($query)
    {
        return $query->orderBy('order', 'asc');
    }

    /**
     * Get slider settings (singleton)
     */
    public static function getSettings()
    {
        $settings = DB::table('slider_settings')->first();
        
        if (!$settings) {
            $id = DB::table('slider_settings')->insertGetId([
                'auto_play_enabled' => true,
                'auto_play_interval' => 4000,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            $settings = DB::table('slider_settings')->where('id', $id)->first();
        }
        
        return $settings;
    }

    /**
     * Update slider settings
     */
    public static function updateSettings($data)
    {
        $settings = self::getSettings();
        
        DB::table('slider_settings')
            ->where('id', $settings->id)
            ->update([
                'auto_play_enabled' => $data['auto_play_enabled'],
                'auto_play_interval' => $data['auto_play_interval'],
                'updated_at' => now()
            ]);
        
        return self::getSettings();
    }
}