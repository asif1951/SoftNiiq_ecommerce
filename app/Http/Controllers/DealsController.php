<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Foundation\Application;

class DealsController extends Controller
{
    /**
     * Display a listing of the deals products with filters.
     */
    public function index(Request $request)
    {
        // Start query for products with discount
        $query = Product::with(['brandInfo', 'categoryInfo', 'images'])
            ->where('discount_percent', '>', 0);

        // Filter by category (using category_id)
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Filter by price range
        if ($request->filled('price_range') && $request->price_range !== 'all') {
            $priceRange = explode('-', $request->price_range);
            if (count($priceRange) == 2) {
                $min = (float) $priceRange[0];
                $max = (float) $priceRange[1];
                $query->whereBetween('final_price', [$min, $max]);
            }
        }

        // Search by product name
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('product_name', 'LIKE', "%{$search}%")
                  ->orWhere('short_description', 'LIKE', "%{$search}%")
                  ->orWhere('long_description', 'LIKE', "%{$search}%");
            });
        }

        // Sort products
        switch ($request->sort) {
            case 'price-low':
                $query->orderBy('final_price', 'asc');
                break;
            case 'price-high':
                $query->orderBy('final_price', 'desc');
                break;
            case 'name':
                $query->orderBy('product_name', 'asc');
                break;
            case 'discount-high':
            default:
                $query->orderBy('discount_percent', 'desc');
                break;
        }

        // Get products
        $products = $query->get();

        // Transform products to include proper image URLs
        $products = $products->map(function ($product) {
            return $this->transformProduct($product);
        });

        // Get categories - use 'name' column instead of 'display_name'
        $categories = Category::where('status', 'active')
            ->orderBy('name')
            ->get();

        return Inertia::render('Deals', [
            'canLogin' => true,
            'canRegister' => true,
            'laravelVersion' => Application::VERSION,
            'phpVersion' => PHP_VERSION,
            'products' => $products,
            'categories' => $categories,
            'selectedCategory' => $request->category ?? '',
            'selectedPriceRange' => $request->price_range ?? 'all',
            'selectedSort' => $request->sort ?? 'discount-high',
        ]);
    }

    /**
     * Transform product to include image URLs
     */
    private function transformProduct($product)
    {
        // Get main image URL
        $mainImage = null;
        
        // Check if main_image column exists
        if ($product->main_image) {
            $mainImage = $this->getImageUrl($product->main_image);
        }
        
        // If no main_image, check images relationship
        if (!$mainImage && $product->images && $product->images->count() > 0) {
            $mainImageObj = $product->images->where('is_main', 1)->first();
            if ($mainImageObj) {
                $mainImage = $this->getImageUrl($mainImageObj->image_path);
            } else {
                $mainImage = $this->getImageUrl($product->images->first()->image_path);
            }
        }
        
        // If still no image, use placeholder
        if (!$mainImage) {
            $mainImage = 'https://via.placeholder.com/400x400?text=Deal';
        }
        
        // Get all image URLs
        $images = [];
        if ($product->images && $product->images->count() > 0) {
            foreach ($product->images as $image) {
                $images[] = [
                    'id' => $image->id,
                    'image_path' => $this->getImageUrl($image->image_path),
                    'is_main' => $image->is_main,
                    'alt_text' => $image->alt_text ?? $product->product_name,
                ];
            }
        }
        
        // Get category name
        $categoryName = 'Uncategorized';
        if (isset($product->category) && is_string($product->category)) {
            $categoryName = $product->category;
        } elseif (isset($product->categoryInfo) && $product->categoryInfo) {
            $categoryName = $product->categoryInfo->name ?? 'Uncategorized';
        } elseif (isset($product->category_name) && is_string($product->category_name)) {
            $categoryName = $product->category_name;
        }
        
        return [
            'id' => $product->id,
            'product_name' => $product->product_name,
            'price' => $product->price,
            'final_price' => $product->final_price ?? $product->price,
            'discount_percent' => $product->discount_percent ?? 0,
            'stock_quantity' => $product->stock_quantity ?? 0,
            'short_description' => $product->short_description ?? '',
            'long_description' => $product->long_description ?? '',
            'category_id' => $product->category_id ?? null,
            'category_name' => $categoryName,
            'main_image' => $mainImage,
            'images' => $images,
            'average_rating' => $product->average_rating ?? 0,
            'total_reviews' => $product->total_reviews ?? 0,
            'created_at' => $product->created_at,
            'updated_at' => $product->updated_at,
        ];
    }

    /**
     * Get full image URL
     */
    private function getImageUrl($imagePath)
    {
        if (!$imagePath) {
            return null;
        }
        
        // If it's already a full URL
        if (str_starts_with($imagePath, 'http://') || str_starts_with($imagePath, 'https://')) {
            return $imagePath;
        }
        
        // If it starts with /storage
        if (str_starts_with($imagePath, '/storage')) {
            return $imagePath;
        }
        
        // If it starts with storage/
        if (str_starts_with($imagePath, 'storage/')) {
            return '/' . $imagePath;
        }
        
        // Default: prepend /storage/
        return '/storage/' . $imagePath;
    }
}