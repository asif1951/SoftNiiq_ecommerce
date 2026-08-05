<?php

namespace App\Http\Controllers;

use App\Models\GeneralSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class GeneralSettingController extends Controller
{
    public function index()
    {
        $settings = GeneralSetting::all()->pluck('value', 'key')->toArray();
        
        return Inertia::render('GeneralSettings', [
            'settings' => $settings
        ]);
    }

    public function store(Request $request)
    {
        try {
            // Validate the request
            $validated = $request->validate([
                'store_name' => 'required|string|max:255',
                'store_tagline' => 'nullable|string|max:255',
                'store_email' => 'required|email|max:255',
                'store_phone' => 'nullable|string|max:20',
                'store_address' => 'nullable|string|max:500',
                'store_country' => 'required|string|max:100',
                'store_currency' => 'required|string|max:10',
                'store_timezone' => 'required|string|max:50',
                'store_status' => 'required|in:active,inactive,maintenance',
                'maintenance_mode' => 'nullable|boolean',
                'store_logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
                'store_favicon' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,ico,webp|max:1024',
            ]);

            // Store text settings
            $textFields = [
                'store_name', 'store_tagline', 'store_email', 'store_phone',
                'store_address', 'store_country', 'store_currency', 'store_timezone', 'store_status'
            ];

            foreach ($textFields as $field) {
                if ($request->has($field)) {
                    GeneralSetting::set($field, $request->$field);
                }
            }

            // Store boolean settings
            GeneralSetting::set('maintenance_mode', $request->maintenance_mode ? '1' : '0', 'boolean');

            // Handle Logo Upload
            if ($request->hasFile('store_logo') && $request->file('store_logo')->isValid()) {
                $logoPath = $this->storeImage($request->file('store_logo'), 'logos');
                GeneralSetting::set('store_logo', $logoPath);
            }

            // Handle Favicon Upload
            if ($request->hasFile('store_favicon') && $request->file('store_favicon')->isValid()) {
                $faviconPath = $this->storeImage($request->file('store_favicon'), 'favicons');
                GeneralSetting::set('store_favicon', $faviconPath);
            }

            return response()->json([
                'message' => 'Settings saved successfully!',
                'type' => 'success'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors(),
                'type' => 'error'
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to save settings: ' . $e->getMessage(),
                'type' => 'error'
            ], 400);
        }
    }

    // Simple image storage function - no compression
    private function storeImage($image, $folder)
    {
        try {
            // Get original extension
            $extension = $image->getClientOriginalExtension();
            
            // Generate unique filename
            $filename = time() . '_' . uniqid() . '.' . $extension;
            
            // Store the image
            $path = $image->storeAs($folder, $filename, 'public');
            
            return $path;
            
        } catch (\Exception $e) {
            throw new \Exception('Failed to store image: ' . $e->getMessage());
        }
    }
}