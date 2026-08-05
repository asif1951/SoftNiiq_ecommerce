<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use App\Models\GeneralSetting;
use App\Models\SocialLink;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): string|null
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // ========== general_settings থেকে সব ডাটা নেওয়া ==========
        $settings = GeneralSetting::whereIn('key', [
            'store_name', 
            'store_tagline', 
            'store_email', 
            'store_phone', 
            'store_address', 
            'store_country', 
            'store_logo'
        ])->pluck('value', 'key');
        
        // ========== লোগোর URL তৈরি করা ==========
        $storeLogo = $settings['store_logo'] ?? null;
        if ($storeLogo && !filter_var($storeLogo, FILTER_VALIDATE_URL)) {
            $storeLogo = asset('storage/' . $storeLogo);
        }

        // ========== সোশ্যাল লিংক থেকে সব ডাটা নেওয়া (শুধু active) ==========
        $socialLinks = SocialLink::where('is_active', 1)->get();

        // ========== ডিবাগ করার জন্য (প্রোডাকশনে রিমুভ করুন) ==========
        // \Log::info('Social Links:', $socialLinks->toArray());

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            // ========== গ্লোবালি সব ডাটা শেয়ার করুন ==========
            'storeLogo' => $storeLogo,
            'storeName' => $settings['store_name'] ?? 'Store',
            'storeTagline' => $settings['store_tagline'] ?? 'Your trusted e-commerce destination for quality products at affordable prices.',
            'storeEmail' => $settings['store_email'] ?? 'support@softniiq.com',
            'storePhone' => $settings['store_phone'] ?? '+880 1319-513026',
            'storeAddress' => $settings['store_address'] ?? 'Sylhet',
            'storeCountry' => $settings['store_country'] ?? 'Bangladesh',
            'socialLinks' => $socialLinks,
        ];
    }
}