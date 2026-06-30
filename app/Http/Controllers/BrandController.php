<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Illuminate\Support\Facades\Storage;

class BrandController extends Controller
{
    // Display brands page with filtering, sorting, and pagination
    public function index(Request $request)
    {
        $query = Brand::query();
        
        // Search by name or slug
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        
        // Filter by status
        if ($request->filled('status') && in_array($request->status, ['active', 'inactive'])) {
            $query->where('status', $request->status);
        }
        
        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        
        // Validate sort column to prevent SQL injection
        $allowedSortColumns = ['id', 'name', 'slug', 'status', 'products_count', 'created_at', 'updated_at'];
        if (in_array($sortBy, $allowedSortColumns)) {
            $query->orderBy($sortBy, $sortDirection === 'asc' ? 'asc' : 'desc');
        } else {
            $query->orderBy('created_at', 'desc');
        }
        
        // Paginate results
        $perPage = $request->get('per_page', 12);
        $brands = $query->paginate($perPage);
        
        return Inertia::render('Brands', [
            'brands' => $brands,
            'filters' => $request->only(['search', 'status', 'sort_by', 'sort_direction'])
        ]);
    }

    // Store new brand with image upload
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:brands',
            'slug' => 'required|string|unique:brands',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'description' => 'nullable|string',
            'website' => 'nullable|url|max:255',
            'status' => 'required|in:active,inactive'
        ]);

        $logoPath = null;
        
        // Handle logo upload
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $file->storeAs('public/brands', $filename);
            $logoPath = $filename;
        }

        $brand = Brand::create([
            'name' => $request->name,
            'slug' => $request->slug,
            'logo' => $logoPath,
            'description' => $request->description,
            'website' => $request->website,
            'status' => $request->status,
            'products_count' => 0
        ]);

        return redirect()->back()->with('success', 'Brand created successfully!');
    }

    // Update brand with image upload
    public function update(Request $request, $id)
    {
        $brand = Brand::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255|unique:brands,name,' . $id,
            'slug' => 'required|string|unique:brands,slug,' . $id,
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'description' => 'nullable|string',
            'website' => 'nullable|url|max:255',
            'status' => 'required|in:active,inactive'
        ]);

        $logoPath = $brand->logo;
        
        // Handle logo upload
        if ($request->hasFile('logo')) {
            // Delete old logo
            if ($brand->logo && Storage::exists('public/brands/' . $brand->logo)) {
                Storage::delete('public/brands/' . $brand->logo);
            }
            
            $file = $request->file('logo');
            $filename = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $file->storeAs('public/brands', $filename);
            $logoPath = $filename;
        }

        $brand->update([
            'name' => $request->name,
            'slug' => $request->slug,
            'logo' => $logoPath,
            'description' => $request->description,
            'website' => $request->website,
            'status' => $request->status
        ]);

        return redirect()->back()->with('success', 'Brand updated successfully!');
    }

    // Delete brand
    public function destroy($id)
    {
        $brand = Brand::findOrFail($id);
        
        // Delete logo file
        if ($brand->logo && Storage::exists('public/brands/' . $brand->logo)) {
            Storage::delete('public/brands/' . $brand->logo);
        }
        
        $brand->delete();

        return redirect()->back()->with('success', 'Brand deleted successfully!');
    }

    /**
     * Get all active brands for dropdown (for product form)
     */
    public function getAllBrands()
    {
        $brands = Brand::where('status', 'active')
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'logo']);
        
        return response()->json([
            'success' => true,
            'brands' => $brands
        ]);
    }
}