<?php

namespace App\Http\Controllers;

use App\Models\Slider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class SliderController extends Controller
{
    /**
     * Display a listing of the resource (Page view).
     */
    public function index()
    {
        $sliders = Slider::ordered()->get();
        $settings = Slider::getSettings();
        
        return inertia('Slider', [
            'sliders' => $sliders,
            'settings' => $settings
        ]);
    }

    /**
     * Get hero slider data for frontend (Homepage)
     */
    public function getHeroSliders()
    {
        $sliders = Slider::active()->ordered()->get();
        $settings = Slider::getSettings();
        
        return response()->json([
            'sliders' => $sliders,
            'auto_play_enabled' => $settings->auto_play_enabled ?? true,
            'auto_play_interval' => $settings->auto_play_interval ?? 4000
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'image' => 'required|string',
            'button_text' => 'nullable|string|max:255',
            'button_link' => 'nullable|string|max:255',
            'discount' => 'nullable|string|max:100',
            'badge' => 'nullable|string|max:100',
            'position' => 'required|in:left,center,right',
            'status' => 'required|in:active,inactive',
            'order' => 'required|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        // Handle image upload with compression
        $imagePath = $this->compressAndStoreImage($request->image);

        $slider = Slider::create([
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'image' => $imagePath,
            'button_text' => $request->button_text,
            'button_link' => $request->button_link,
            'discount' => $request->discount,
            'badge' => $request->badge,
            'position' => $request->position,
            'status' => $request->status,
            'order' => $request->order
        ]);

        return response()->json([
            'message' => 'Slider created successfully',
            'slider' => $slider
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $slider = Slider::findOrFail($id);
        return response()->json($slider);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $slider = Slider::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'image' => 'required|string',
            'button_text' => 'nullable|string|max:255',
            'button_link' => 'nullable|string|max:255',
            'discount' => 'nullable|string|max:100',
            'badge' => 'nullable|string|max:100',
            'position' => 'required|in:left,center,right',
            'status' => 'required|in:active,inactive',
            'order' => 'required|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        // Handle image upload with compression
        $imagePath = $this->compressAndStoreImage($request->image, $slider->image);

        $slider->update([
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'image' => $imagePath,
            'button_text' => $request->button_text,
            'button_link' => $request->button_link,
            'discount' => $request->discount,
            'badge' => $request->badge,
            'position' => $request->position,
            'status' => $request->status,
            'order' => $request->order
        ]);

        return response()->json([
            'message' => 'Slider updated successfully',
            'slider' => $slider
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $slider = Slider::findOrFail($id);
        
        // Delete image if exists
        if ($slider->image && Storage::disk('public')->exists($slider->image)) {
            Storage::disk('public')->delete($slider->image);
        }
        
        $slider->delete();

        return response()->json([
            'message' => 'Slider deleted successfully'
        ]);
    }

    /**
     * Compress and store image with WebP format
     */
    private function compressAndStoreImage($image, $oldImage = null)
    {
        // Check if it's a base64 image
        if (preg_match('/^data:image\/(\w+);base64,/', $image, $matches)) {
            $imageData = substr($image, strpos($image, ',') + 1);
            $imageData = base64_decode($imageData);
            
            // Generate unique filename with WebP extension
            $filename = 'sliders/' . time() . '_' . uniqid() . '.webp';
            
            try {
                // Create image manager
                $manager = new ImageManager(new Driver());
                
                // Read image from string
                $img = $manager->read($imageData);
                
                // Get original dimensions
                $originalWidth = $img->width();
                $originalHeight = $img->height();
                
                // Set maximum dimensions for slider (1920x1080)
                $maxWidth = 1920;
                $maxHeight = 1080;
                
                // Resize if image is larger than max dimensions
                if ($originalWidth > $maxWidth || $originalHeight > $maxHeight) {
                    $img->resize($maxWidth, $maxHeight, function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    });
                }
                
                // Convert to WebP with 80% quality
                $compressedImage = $img->toWebp(80);
                
                // Store compressed image
                Storage::disk('public')->put($filename, $compressedImage);
                
                // Delete old image if exists
                if ($oldImage && Storage::disk('public')->exists($oldImage)) {
                    Storage::disk('public')->delete($oldImage);
                }
                
                return $filename;
                
            } catch (\Exception $e) {
                // If compression fails, store original image
                $filename = 'sliders/' . time() . '_' . uniqid() . '.' . $matches[1];
                Storage::disk('public')->put($filename, $imageData);
                return $filename;
            }
        }
        
        // If it's a URL or already stored path
        return $image;
    }

    /**
     * Reorder sliders
     */
    public function reorder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'orders' => 'required|array',
            'orders.*.id' => 'required|exists:sliders,id',
            'orders.*.order' => 'required|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        foreach ($request->orders as $item) {
            Slider::where('id', $item['id'])->update(['order' => $item['order']]);
        }

        return response()->json([
            'message' => 'Sliders reordered successfully'
        ]);
    }

    /**
     * Get slider settings
     */
    public function getSettings()
    {
        $settings = Slider::getSettings();
        return response()->json($settings);
    }

    /**
     * Update slider settings
     */
    public function updateSettings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'auto_play_enabled' => 'required|boolean',
            'auto_play_interval' => 'required|integer|min:1000|max:30000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->errors()
            ], 422);
        }

        $settings = Slider::updateSettings([
            'auto_play_enabled' => $request->auto_play_enabled,
            'auto_play_interval' => $request->auto_play_interval
        ]);

        return response()->json([
            'message' => 'Settings updated successfully',
            'settings' => $settings
        ]);
    }
}