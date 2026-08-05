<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SocialLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'platform',
        'url',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the user that owns the social link.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get platform icon by platform name.
     */
    public static function getPlatformIcon($platform)
    {
        $icons = [
            'facebook' => '📘',
            'twitter' => '🐦',
            'instagram' => '📸',
            'youtube' => '▶️',
            'linkedin' => '💼',
            'pinterest' => '📌',
            'tiktok' => '🎵',
            'github' => '🐙',
            'discord' => '💬',
            'whatsapp' => '💚',
        ];

        return $icons[$platform] ?? '🔗';
    }

    /**
     * Get platform color by platform name.
     */
    public static function getPlatformColor($platform)
    {
        $colors = [
            'facebook' => 'bg-blue-600',
            'twitter' => 'bg-black',
            'instagram' => 'bg-pink-600',
            'youtube' => 'bg-red-600',
            'linkedin' => 'bg-blue-700',
            'pinterest' => 'bg-red-500',
            'tiktok' => 'bg-black',
            'github' => 'bg-gray-800',
            'discord' => 'bg-indigo-600',
            'whatsapp' => 'bg-green-500',
        ];

        return $colors[$platform] ?? 'bg-gray-500';
    }
}