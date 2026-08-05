<?php

namespace App\Http\Controllers;

use App\Models\ShippingSetting;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;

class ShippingSettingController extends Controller
{
    /**
     * Display shipping settings page
     */
    public function index(): Response
    {
        // Get first record or create default
        $settings = ShippingSetting::first();
        
        if (!$settings) {
            $settings = ShippingSetting::create([
                'inside_city' => true,
                'outside_city' => true,
                'pickup' => false,
                'inside_city_label' => 'Inside Sylhet',
                'outside_city_label' => 'Outside Sylhet',
                'inside_city_charge' => 60,
                'outside_city_charge' => 120,
                'additional_charge' => 0,
                'additional_charge_label' => null,
                'free_shipping_enabled' => true,
                'free_shipping_minimum_order' => 2000,
                'inside_city_delivery_time' => '1-2',
                'outside_city_delivery_time' => '2-5',
                'courier_name' => 'steadfast',
                'courier_api_enabled' => false,
                'courier_api_key' => null,
                'courier_secret_key' => null,
                'courier_base_url' => null,
                'courier_sandbox_mode' => false,
                'default_zone' => 'inside',
                'shipping_status' => true,
            ]);
        }

        // Directly send the model - NO DATA TRANSFORMATION
        return Inertia::render('ShippingSettings', [
            'settings' => $settings,
            'canUpdate' => Auth::check() ? true : false, // Simple check
        ]);
    }

    /**
     * Update shipping settings
     */
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            // Shipping Methods
            'shipping_methods.inside_city' => 'required|boolean',
            'shipping_methods.outside_city' => 'required|boolean',
            'shipping_methods.pickup' => 'required|boolean',
            'shipping_methods.inside_city_label' => 'required|string|max:255',
            'shipping_methods.outside_city_label' => 'required|string|max:255',
            
            // Shipping Charges
            'shipping_charges.inside_city' => 'required|numeric|min:0',
            'shipping_charges.outside_city' => 'required|numeric|min:0',
            'shipping_charges.additional_charge' => 'nullable|numeric|min:0',
            'shipping_charges.additional_charge_label' => 'nullable|string|max:255',
            
            // Free Shipping
            'free_shipping.enabled' => 'required|boolean',
            'free_shipping.minimum_order' => 'required|numeric|min:0',
            
            // Delivery Time
            'delivery_time.inside_city' => 'required|string',
            'delivery_time.outside_city' => 'required|string',
            
            // Courier
            'courier.name' => 'required|string|max:255',
            'courier.api_enabled' => 'required|boolean',
            'courier.api_key' => 'nullable|string|max:255',
            'courier.secret_key' => 'nullable|string|max:255',
            'courier.base_url' => 'nullable|url|max:255',
            'courier.sandbox_mode' => 'required|boolean',
            
            // Default Zone & Status
            'default_zone' => 'required|in:inside,outside',
            'shipping_status' => 'required|boolean',
        ]);

        try {
            $settings = ShippingSetting::first();
            
            if (!$settings) {
                $settings = new ShippingSetting();
            }

            // Map validated data to database columns
            $settings->inside_city = $validated['shipping_methods']['inside_city'];
            $settings->outside_city = $validated['shipping_methods']['outside_city'];
            $settings->pickup = $validated['shipping_methods']['pickup'];
            $settings->inside_city_label = $validated['shipping_methods']['inside_city_label'];
            $settings->outside_city_label = $validated['shipping_methods']['outside_city_label'];
            
            $settings->inside_city_charge = $validated['shipping_charges']['inside_city'];
            $settings->outside_city_charge = $validated['shipping_charges']['outside_city'];
            $settings->additional_charge = $validated['shipping_charges']['additional_charge'] ?? 0;
            $settings->additional_charge_label = $validated['shipping_charges']['additional_charge_label'];
            
            $settings->free_shipping_enabled = $validated['free_shipping']['enabled'];
            $settings->free_shipping_minimum_order = $validated['free_shipping']['minimum_order'];
            
            $settings->inside_city_delivery_time = $validated['delivery_time']['inside_city'];
            $settings->outside_city_delivery_time = $validated['delivery_time']['outside_city'];
            
            $settings->courier_name = $validated['courier']['name'];
            $settings->courier_api_enabled = $validated['courier']['api_enabled'];
            $settings->courier_api_key = $validated['courier']['api_key'];
            $settings->courier_secret_key = $validated['courier']['secret_key'];
            $settings->courier_base_url = $validated['courier']['base_url'];
            $settings->courier_sandbox_mode = $validated['courier']['sandbox_mode'];
            
            $settings->default_zone = $validated['default_zone'];
            $settings->shipping_status = $validated['shipping_status'];
            
            $settings->save();

            return response()->json([
                'success' => true,
                'message' => 'Shipping settings updated successfully!',
                'data' => $settings
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update shipping settings: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test courier API connection
     */
    public function testConnection(Request $request): JsonResponse
    {
        $request->validate([
            'api_key' => 'required|string',
            'secret_key' => 'required|string',
            'base_url' => 'required|url',
        ]);

        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $request->base_url . '/test');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HEADER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode === 200) {
                return response()->json([
                    'success' => true,
                    'message' => 'API connection successful!',
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'API connection failed. Please check your credentials.',
                ], 400);
            }
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Connection error: ' . $e->getMessage(),
            ], 500);
        }
    }
}