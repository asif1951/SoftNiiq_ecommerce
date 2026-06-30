<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Foundation\Application;

class NewArrivalController extends Controller
{
    public function index(Request $request)
    {
        // শুধুমাত্র নতুন প্রোডাক্ট (গত ৩০ দিনের)
        $query = Product::with(['images'])
            ->where('stock_quantity', '>', 0)
            ->where('created_at', '>=', now()->subDays(30))  // গত ৩০ দিনের
            ->orderBy('created_at', 'desc');
        
        // Filter by search query
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('short_description', 'like', "%{$search}%")
                  ->orWhere('long_description', 'like', "%{$search}%");
            });
        }
        
        // Filter by category
        if ($request->filled('category')) {
            $categoryId = $request->category;
            $category = Category::find($categoryId);
            
            if ($category) {
                $categoryIds = $this->getAllSubcategoryIds($category);
                $query->whereIn('category_id', $categoryIds);
            }
        }
        
        // Filter by price range
        if ($request->filled('price_range') && $request->price_range !== 'all') {
            $range = explode('-', $request->price_range);
            if (count($range) == 2) {
                $min = (float) $range[0];
                $max = (float) $range[1];
                if ($this->hasColumn('products', 'final_price')) {
                    $query->whereBetween('final_price', [$min, $max]);
                } else {
                    $query->whereBetween('price', [$min, $max]);
                }
            }
        }
        
        // Sort by
        switch ($request->sort) {
            case 'newest':
                $query->orderBy('created_at', 'desc');
                break;
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            case 'price-low':
                if ($this->hasColumn('products', 'final_price')) {
                    $query->orderBy('final_price', 'asc');
                } else {
                    $query->orderBy('price', 'asc');
                }
                break;
            case 'price-high':
                if ($this->hasColumn('products', 'final_price')) {
                    $query->orderBy('final_price', 'desc');
                } else {
                    $query->orderBy('price', 'desc');
                }
                break;
            case 'name':
                $query->orderBy('product_name', 'asc');
                break;
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }
        
        $products = $query->get();
        
        // Transform products
        $products = $products->map(function ($product) {
            return $this->transformProduct($product);
        });
        
        // Get categories
        $categories = Category::orderBy('name')->get()->map(function ($category) {
            return [
                'id' => $category->id,
                'name' => $category->name,
                'parent_id' => $category->parent_id,
                'level' => $category->level ?? 0,
                'display_name' => $this->getCategoryDisplayName($category),
            ];
        });
        
        return Inertia::render('NewArrival', [
            'products' => $products,
            'categories' => $categories,
            'selectedCategory' => $request->category ?? '',
            'selectedPriceRange' => $request->price_range ?? 'all',
            'selectedSort' => $request->sort ?? 'newest',
            'canLogin' => true,
            'canRegister' => true,
            'laravelVersion' => Application::VERSION,
            'phpVersion' => PHP_VERSION,
        ]);
    }
    
    private function transformProduct($product)
    {
        // Get main image URL
        $mainImage = null;
        
        if ($this->hasColumn('products', 'main_image') && $product->main_image) {
            $mainImage = $this->getImageUrl($product->main_image);
        }
        
        if (!$mainImage && $product->images && $product->images->count() > 0) {
            $mainImageObj = $product->images->where('is_main', 1)->first();
            if ($mainImageObj) {
                $mainImage = $this->getImageUrl($mainImageObj->image_path);
            } else {
                $mainImage = $this->getImageUrl($product->images->first()->image_path);
            }
        }
        
        if (!$mainImage) {
            $mainImage = 'https://via.placeholder.com/400x400?text=New+Arrival';
        }
        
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
        } elseif (isset($product->category) && is_object($product->category) && method_exists($product->category, 'getAttribute')) {
            $categoryName = $product->category->name ?? 'Uncategorized';
        } elseif (isset($product->category_name) && is_string($product->category_name)) {
            $categoryName = $product->category_name;
        } elseif (isset($product->category_id) && $product->category_id) {
            $category = Category::find($product->category_id);
            if ($category) {
                $categoryName = $category->name;
            }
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
    
    private function getImageUrl($imagePath)
    {
        if (!$imagePath) {
            return null;
        }
        
        if (str_starts_with($imagePath, 'http://') || str_starts_with($imagePath, 'https://')) {
            return $imagePath;
        }
        
        if (str_starts_with($imagePath, '/storage')) {
            return $imagePath;
        }
        
        if (str_starts_with($imagePath, 'storage/')) {
            return '/' . $imagePath;
        }
        
        return '/storage/' . $imagePath;
    }
    
    private function hasColumn($table, $column)
    {
        return \Illuminate\Support\Facades\Schema::hasColumn($table, $column);
    }
    
    private function getAllSubcategoryIds($category)
    {
        $ids = [$category->id];
        $children = Category::where('parent_id', $category->id)->get();
        
        foreach ($children as $child) {
            $ids = array_merge($ids, $this->getAllSubcategoryIds($child));
        }
        
        return $ids;
    }
    
    private function getCategoryDisplayName($category)
    {
        $prefix = '';
        if ($category->level > 0) {
            $prefix = str_repeat('—', $category->level) . ' ';
        }
        return $prefix . $category->name;
    }
}