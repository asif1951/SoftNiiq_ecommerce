<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Category;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index()
    {
        try {
            $products = Product::with([
                'images' => function($query) {
                    $query->orderBy('is_main', 'desc')->orderBy('order', 'asc');
                },
                'variants',
                'categoryInfo',  // Load category relationship
                'brandInfo'      // Load brand relationship
            ])->latest()->get();
            
            // Get all categories with hierarchy for dropdown
            $allCategories = Category::where('status', 'active')->orderBy('name')->get();
            $categoryTree = $this->buildCategoryTree($allCategories);
            
            // Process each product to add main_image and average rating
            foreach ($products as $product) {
                // Calculate final price if not already set
                if ($product->discount_percent > 0 && $product->final_price == 0) {
                    $product->final_price = $product->price - (($product->price * $product->discount_percent) / 100);
                }
                
                // Set main image URL
                $product->main_image = $product->main_image_url;
                
                // Get average rating for this product using Review model
                $product->average_rating = Review::getAverageRating($product->id);
                $product->total_reviews = Review::getTotalReviews($product->id);
                
                // Add category name to product
                $product->category_name = $product->categoryInfo?->name;
                
                // Add brand name to product
                $product->brand_name = $product->brandInfo?->name;
            }
            
            // Debug - check if ratings are being fetched
            Log::info('Products with ratings:', [
                'count' => $products->count(),
                'first_product' => $products->first() ? [
                    'id' => $products->first()->id,
                    'name' => $products->first()->product_name,
                    'category_name' => $products->first()->category_name,
                    'brand_name' => $products->first()->brand_name,
                    'average_rating' => $products->first()->average_rating ?? 0,
                    'total_reviews' => $products->first()->total_reviews ?? 0,
                ] : null
            ]);
            
            return Inertia::render('Welcome', [
                'products' => $products,
                'categories' => $categoryTree, // Pass category tree to Vue
                'canLogin' => true,
                'canRegister' => true,
                'laravelVersion' => app()->version(),
                'phpVersion' => phpversion(),
            ]);
        } catch (\Exception $e) {
            Log::error('Product index error: ' . $e->getMessage());
            
            return Inertia::render('Welcome', [
                'products' => [],
                'categories' => [],
                'error' => $e->getMessage(),
                'canLogin' => true,
                'canRegister' => true,
                'laravelVersion' => app()->version(),
                'phpVersion' => phpversion(),
            ]);
        }
    }
    
    /**
     * Build category tree with proper indentation
     */
    private function buildCategoryTree($categories, $parentId = null, $level = 0)
    {
        $result = [];
        foreach ($categories as $category) {
            if ($category->parent_id == $parentId) {
                $indent = str_repeat('— ', $level);
                $category->display_name = $level > 0 ? $indent . $category->name : $category->name;
                $category->level = $level;
                $result[] = $category;
                
                // Get children
                $children = $this->buildCategoryTree($categories, $category->id, $level + 1);
                $result = array_merge($result, $children);
            }
        }
        return $result;
    }
    
    public function create()
    {
        return Inertia::render('AddProduct');
    }
    
    public function getProducts(Request $request)
    {
        try {
            $query = Product::query();
            
            if ($request->filled('search')) {
                $query->where('product_name', 'like', '%' . $request->search . '%');
            }
            
            if ($request->filled('category')) {
                // If category is a name, find by name, or use ID
                $categoryId = $request->category;
                // Check if it's a numeric ID
                if (is_numeric($categoryId)) {
                    $query->where('category', $categoryId);
                } else {
                    // Find category by name
                    $category = Category::where('name', $categoryId)->first();
                    if ($category) {
                        $query->where('category', $category->id);
                    }
                }
            }
            
            if ($request->filled('brand')) {
                $query->where('brand', $request->brand);
            }
            
            if ($request->filled('min_price')) {
                $query->where('final_price', '>=', $request->min_price);
            }
            
            if ($request->filled('max_price')) {
                $query->where('final_price', '<=', $request->max_price);
            }
            
            $products = $query->with([
                'images',
                'variants',
                'categoryInfo',
                'brandInfo'      // Load brand relationship
            ])->orderBy('created_at', 'desc')->get();
            
            foreach ($products as $product) {
                if ($product->discount_percent > 0) {
                    $product->final_price = $product->price - (($product->price * $product->discount_percent) / 100);
                } else {
                    $product->final_price = $product->price;
                }
                
                // Get main image URL for display
                if ($product->images && $product->images->count() > 0) {
                    $mainImage = $product->images->where('is_main', 1)->first();
                    if ($mainImage) {
                        $product->image_url = asset('storage/' . $mainImage->image_path);
                    } else {
                        $product->image_url = asset('storage/' . $product->images->first()->image_path);
                    }
                } else {
                    $product->image_url = null;
                }
                
                $product->main_image = $product->image_url;
                
                // Get average rating for this product
                $product->average_rating = Review::getAverageRating($product->id);
                $product->total_reviews = Review::getTotalReviews($product->id);
                
                // Add category name
                $product->category_name = $product->categoryInfo?->name;
                
                // Add brand name
                $product->brand_name = $product->brandInfo?->name;
            }
            
            return response()->json([
                'success' => true,
                'products' => $products
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching products: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    public function store(Request $request)
    {
        try {
            Log::info('Product store started', $request->all());
            
            $finalPrice = $request->price;
            if ($request->discount_percent && $request->discount_percent > 0) {
                $discountAmount = ($request->price * $request->discount_percent) / 100;
                $finalPrice = $request->price - $discountAmount;
            }
            
            $product = Product::create([
                'product_name' => $request->product_name,
                'category' => $request->category,
                'price' => $request->price,
                'discount_percent' => $request->discount_percent ?? 0,
                'short_description' => $request->short_description,
                'long_description' => $request->long_description,
                'stock_quantity' => $request->stock_quantity,
                'brand' => $request->brand,
                'color' => $request->color,
                'size' => $request->size,
                'return_policy' => $request->return_policy,
                'barcode' => $request->barcode,
                'final_price' => $finalPrice
            ]);
            
            Log::info('Product created', ['id' => $product->id]);
            
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('products', 'public');
                    
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'is_main' => $index === 0,
                        'order' => $index
                    ]);
                }
            }
            
            if ($request->variants) {
                $variants = json_decode($request->variants, true);
                if (is_array($variants)) {
                    foreach ($variants as $variant) {
                        if (!empty($variant['color']) || !empty($variant['size']) || !empty($variant['stock_quantity'])) {
                            ProductVariant::create([
                                'product_id' => $product->id,
                                'color' => $variant['color'] ?? null,
                                'size' => $variant['size'] ?? null,
                                'stock_quantity' => $variant['stock_quantity'] ?? 0,
                                'price' => $variant['price'] ?? $product->price,
                                'sku' => $variant['sku'] ?? null
                            ]);
                        }
                    }
                }
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Product created successfully!',
                'product' => $product
            ]);
            
        } catch (\Exception $e) {
            Log::error('Product store error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function update(Request $request, $id)
    {
        try {
            Log::info('Product update started', ['id' => $id]);
            
            $product = Product::findOrFail($id);
            
            $finalPrice = $request->price;
            if ($request->discount_percent && $request->discount_percent > 0) {
                $discountAmount = ($request->price * $request->discount_percent) / 100;
                $finalPrice = $request->price - $discountAmount;
            }
            
            $product->update([
                'product_name' => $request->product_name,
                'category' => $request->category,
                'price' => $request->price,
                'discount_percent' => $request->discount_percent ?? 0,
                'short_description' => $request->short_description,
                'long_description' => $request->long_description,
                'stock_quantity' => $request->stock_quantity,
                'brand' => $request->brand,
                'color' => $request->color,
                'size' => $request->size,
                'return_policy' => $request->return_policy,
                'barcode' => $request->barcode,
                'final_price' => $finalPrice
            ]);
            
            if ($request->deleted_images) {
                $deletedImages = json_decode($request->deleted_images, true);
                if (!empty($deletedImages)) {
                    foreach ($deletedImages as $imageId) {
                        $image = ProductImage::find($imageId);
                        if ($image) {
                            if (Storage::disk('public')->exists($image->image_path)) {
                                Storage::disk('public')->delete($image->image_path);
                            }
                            $image->delete();
                        }
                    }
                }
            }
            
            if ($request->hasFile('images')) {
                $currentImageCount = ProductImage::where('product_id', $product->id)->count();
                
                foreach ($request->file('images') as $index => $image) {
                    $path = $image->store('products', 'public');
                    $isMain = ($currentImageCount === 0 && $index === 0);
                    
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_path' => $path,
                        'is_main' => $isMain,
                        'order' => $currentImageCount + $index
                    ]);
                }
            }
            
            ProductVariant::where('product_id', $product->id)->delete();
            
            if ($request->variants) {
                $variants = json_decode($request->variants, true);
                if (is_array($variants)) {
                    foreach ($variants as $variant) {
                        if (!empty($variant['color']) || !empty($variant['size']) || !empty($variant['stock_quantity'])) {
                            ProductVariant::create([
                                'product_id' => $product->id,
                                'color' => $variant['color'] ?? null,
                                'size' => $variant['size'] ?? null,
                                'stock_quantity' => $variant['stock_quantity'] ?? 0,
                                'price' => $variant['price'] ?? $product->price,
                                'sku' => $variant['sku'] ?? null
                            ]);
                        }
                    }
                }
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Product updated successfully!',
                'product' => $product
            ]);
            
        } catch (\Exception $e) {
            Log::error('Product update error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function destroy($id)
    {
        try {
            $product = Product::findOrFail($id);
            
            $images = ProductImage::where('product_id', $id)->get();
            foreach ($images as $image) {
                if (Storage::disk('public')->exists($image->image_path)) {
                    Storage::disk('public')->delete($image->image_path);
                }
                $image->delete();
            }
            
            ProductVariant::where('product_id', $id)->delete();
            $product->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Product deleted successfully!'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Product delete error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}