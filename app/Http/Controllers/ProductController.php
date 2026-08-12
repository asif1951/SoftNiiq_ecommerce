<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Category;
use App\Models\Order;
use App\Models\Slider;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Carbon\Carbon;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        try {
            // Get page parameters for each section
            $flashSalePage = $request->input('flash_sale_page', 1);
            $newArrivalPage = $request->input('new_arrival_page', 1);
            $bestSellerPage = $request->input('best_seller_page', 1);
            $featuredPage = $request->input('featured_page', 1);
            $perPage = 15;
            
            // Get filter parameters
            $searchQuery = $request->input('search', '');
            $selectedCategory = $request->input('category', '');
            $priceRange = $request->input('price_range', 'all');
            $sortBy = $request->input('sort_by', 'newest');
            
            // Build base query with relationships
            $query = Product::with([
                'images' => function($query) {
                    $query->orderBy('is_main', 'desc')->orderBy('order', 'asc');
                },
                'variants',
                'categoryInfo',
                'brandInfo'
            ]);
            
            // Apply search filter
            if (!empty($searchQuery)) {
                $query->where(function($q) use ($searchQuery) {
                    $q->where('product_name', 'like', '%' . $searchQuery . '%')
                      ->orWhere('sku', 'like', '%' . $searchQuery . '%')  // SKU দিয়েও সার্চ
                      ->orWhere('barcode', 'like', '%' . $searchQuery . '%')
                      ->orWhereHas('brandInfo', function($brandQuery) use ($searchQuery) {
                          $brandQuery->where('name', 'like', '%' . $searchQuery . '%');
                      })
                      ->orWhereHas('categoryInfo', function($categoryQuery) use ($searchQuery) {
                          $categoryQuery->where('name', 'like', '%' . $searchQuery . '%');
                      });
                });
            }
            
            // Apply category filter
            if (!empty($selectedCategory)) {
                $query->whereHas('categoryInfo', function($q) use ($selectedCategory) {
                    $q->where('name', $selectedCategory);
                });
            }
            
            // Apply price range filter
            if ($priceRange !== 'all') {
                $priceParts = explode('-', $priceRange);
                if (count($priceParts) === 2) {
                    $minPrice = (float) $priceParts[0];
                    $maxPrice = (float) $priceParts[1];
                    $query->where(function($q) use ($minPrice, $maxPrice) {
                        $q->whereBetween('final_price', [$minPrice, $maxPrice])
                          ->orWhere(function($subQ) use ($minPrice, $maxPrice) {
                              $subQ->where('discount_percent', 0)
                                   ->whereBetween('price', [$minPrice, $maxPrice]);
                          });
                    });
                }
            }
            
            // Apply sorting
            switch ($sortBy) {
                case 'price-low':
                    $query->orderBy('final_price', 'asc');
                    break;
                case 'price-high':
                    $query->orderBy('final_price', 'desc');
                    break;
                case 'name':
                    $query->orderBy('product_name', 'asc');
                    break;
                case 'newest':
                default:
                    $query->orderBy('created_at', 'desc');
                    break;
            }
            
            // Get all products with filters applied
            $allProducts = $query->get();
            
            // Process each product to add computed fields
            $processedProducts = $allProducts->map(function($product) {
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
                
                // Add profit calculations
                $product->profit_amount = $product->profit_amount;
                $product->profit_margin_percentage = $product->profit_margin_percentage;
                
                return $product;
            });

            // =============================================
            // BEST SELLER: Products from orders (most ordered)
            // =============================================
            $bestSellerProductIds = $this->getBestSellerProductIds();
            
            // Filter best seller products
            $bestSellerProducts = $processedProducts->filter(function($product) use ($bestSellerProductIds) {
                return in_array($product->id, $bestSellerProductIds);
            })->sortBy(function($product) use ($bestSellerProductIds) {
                // Sort by order count (higher first)
                return -array_search($product->id, $bestSellerProductIds);
            })->values();

            // =============================================
            // FLASH SALE: All products with discount > 0
            // =============================================
            $flashSaleProducts = $processedProducts->filter(function($product) {
                return $product->discount_percent > 0;
            })->values();

            // =============================================
            // NEW ARRIVAL: Products created within last 30 days
            // =============================================
            $oneMonthAgo = Carbon::now()->subDays(30);
            $newArrivalProducts = $processedProducts->filter(function($product) use ($oneMonthAgo) {
                return $product->created_at >= $oneMonthAgo;
            })->values();

            // =============================================
            // FEATURED PRODUCTS: All products (except those already in flash sale, new arrival, or best seller)
            // =============================================
            $flashSaleIds = $flashSaleProducts->pluck('id')->toArray();
            $newArrivalIds = $newArrivalProducts->pluck('id')->toArray();
            $bestSellerIds = $bestSellerProducts->pluck('id')->toArray();
            
            $featuredProducts = $processedProducts->filter(function($product) use ($flashSaleIds, $newArrivalIds, $bestSellerIds) {
                return !in_array($product->id, $flashSaleIds) && 
                       !in_array($product->id, $newArrivalIds) &&
                       !in_array($product->id, $bestSellerIds);
            })->values();

            // =============================================
            // APPLY PAGINATION ON EACH SECTION
            // =============================================
            
            // Flash Sale Pagination
            $flashSalePaginated = $this->paginateCollection($flashSaleProducts, $perPage, $flashSalePage, 'flash_sale_page');
            
            // New Arrival Pagination
            $newArrivalPaginated = $this->paginateCollection($newArrivalProducts, $perPage, $newArrivalPage, 'new_arrival_page');
            
            // Best Seller Pagination
            $bestSellerPaginated = $this->paginateCollection($bestSellerProducts, $perPage, $bestSellerPage, 'best_seller_page');
            
            // Featured Products Pagination
            $featuredPaginated = $this->paginateCollection($featuredProducts, $perPage, $featuredPage, 'featured_page');

            // Get all categories with hierarchy for dropdown
            $allCategories = Category::where('status', 'active')->orderBy('name')->get();
            $categoryTree = $this->buildCategoryTree($allCategories);

            // Slider ডেটা লোড করুন
            $sliderSettings = Slider::getSettings();
            $heroSliders = Slider::active()
                ->ordered()
                ->get();

            // Debug logging
            Log::info('Product categorization:', [
                'total_products' => $processedProducts->count(),
                'flash_sale' => $flashSaleProducts->count(),
                'new_arrival' => $newArrivalProducts->count(),
                'best_seller' => $bestSellerProducts->count(),
                'featured' => $featuredProducts->count(),
                'filters' => [
                    'search' => $searchQuery,
                    'category' => $selectedCategory,
                    'price_range' => $priceRange,
                    'sort_by' => $sortBy
                ]
            ]);
            
            return Inertia::render('Welcome', [
                'products' => $processedProducts->values()->toArray(),
                'flashSaleProducts' => $flashSalePaginated['data'],
                'flashSalePagination' => $flashSalePaginated['pagination'],
                'topProducts' => $newArrivalPaginated['data'],
                'newArrivalPagination' => $newArrivalPaginated['pagination'],
                'bestSellerProducts' => $bestSellerPaginated['data'],
                'bestSellerPagination' => $bestSellerPaginated['pagination'],
                'regularProducts' => $featuredPaginated['data'],
                'featuredPagination' => $featuredPaginated['pagination'],
                'categories' => $categoryTree,
                
                'heroSliders' => $heroSliders,
                'sliderSettings' => [
                    'auto_play_enabled' => $sliderSettings->auto_play_enabled ?? true,
                    'auto_play_interval' => $sliderSettings->auto_play_interval ?? 4000,
                ],
                
                'filters' => [
                    'search' => $searchQuery,
                    'category' => $selectedCategory,
                    'price_range' => $priceRange,
                    'sort_by' => $sortBy
                ],
                'canLogin' => true,
                'canRegister' => true,
                'laravelVersion' => app()->version(),
                'phpVersion' => phpversion(),
            ]);
            
        } catch (\Exception $e) {
            Log::error('Product index error: ' . $e->getMessage());
            
            return Inertia::render('Welcome', [
                'products' => [],
                'flashSaleProducts' => [],
                'flashSalePagination' => null,
                'topProducts' => [],
                'newArrivalPagination' => null,
                'bestSellerProducts' => [],
                'bestSellerPagination' => null,
                'regularProducts' => [],
                'featuredPagination' => null,
                'categories' => [],
                
                'heroSliders' => [],
                'sliderSettings' => [
                    'auto_play_enabled' => true,
                    'auto_play_interval' => 4000,
                ],
                
                'filters' => [
                    'search' => '',
                    'category' => '',
                    'price_range' => 'all',
                    'sort_by' => 'newest'
                ],
                'error' => $e->getMessage(),
                'canLogin' => true,
                'canRegister' => true,
                'laravelVersion' => app()->version(),
                'phpVersion' => phpversion(),
            ]);
        }
    }

    /**
     * Paginate a collection
     */
    private function paginateCollection($collection, $perPage, $currentPage, $pageName)
    {
        $total = $collection->count();
        $lastPage = max(1, ceil($total / $perPage));
        $currentPage = max(1, min($currentPage, $lastPage));
        
        $data = $collection->slice(($currentPage - 1) * $perPage, $perPage)->values();
        
        return [
            'data' => $data->toArray(),
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'from' => ($currentPage - 1) * $perPage + 1,
                'to' => min($currentPage * $perPage, $total),
                'page_name' => $pageName
            ]
        ];
    }

    /**
     * Get best seller product IDs from orders
     * Returns array of product IDs sorted by order count (most ordered first)
     */
    private function getBestSellerProductIds()
    {
        try {
            // Get all orders with their items
            $orders = Order::where('order_status', '!=', 'cancelled')
                          ->where('order_status', '!=', 'pending')
                          ->get();
            
            $productCount = [];
            
            foreach ($orders as $order) {
                $items = json_decode($order->items, true);
                if (is_array($items)) {
                    foreach ($items as $item) {
                        $productId = $item['id'] ?? $item['product_id'] ?? null;
                        if ($productId) {
                            $quantity = $item['qty'] ?? $item['quantity'] ?? 1;
                            if (!isset($productCount[$productId])) {
                                $productCount[$productId] = 0;
                            }
                            $productCount[$productId] += (int)$quantity;
                        }
                    }
                }
            }
            
            // Sort by count (highest first) and return only IDs
            arsort($productCount);
            
            return array_keys($productCount);
            
        } catch (\Exception $e) {
            Log::error('Error getting best seller products: ' . $e->getMessage());
            return [];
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
                $query->where(function($q) use ($request) {
                    $q->where('product_name', 'like', '%' . $request->search . '%')
                      ->orWhere('sku', 'like', '%' . $request->search . '%')
                      ->orWhere('barcode', 'like', '%' . $request->search . '%');
                });
            }
            
            if ($request->filled('category')) {
                $categoryId = $request->category;
                if (is_numeric($categoryId)) {
                    $query->where('category', $categoryId);
                } else {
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
                'brandInfo'
            ])->orderBy('created_at', 'desc')->get();
            
            foreach ($products as $product) {
                if ($product->discount_percent > 0) {
                    $product->final_price = $product->price - (($product->price * $product->discount_percent) / 100);
                } else {
                    $product->final_price = $product->price;
                }
                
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
                
                $product->average_rating = Review::getAverageRating($product->id);
                $product->total_reviews = Review::getTotalReviews($product->id);
                
                $product->category_name = $product->categoryInfo?->name;
                $product->brand_name = $product->brandInfo?->name;
                
                // Add profit calculations
                $product->profit_amount = $product->profit_amount;
                $product->profit_margin_percentage = $product->profit_margin_percentage;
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
            
            // SKU অটো-জেনারেট করুন যদি ইউজার SKU না দেয়
            $sku = $request->sku;
            if (empty($sku)) {
                $sku = Product::generateSku($request->product_name, $request->category);
            }
            
            // Cost Price এবং Profit Margin হিসাব করুন
            $costPrice = $request->cost_price ?? 0;
            $profitMargin = 0;
            
            if ($costPrice > 0 && $request->price > 0) {
                $profit = $request->price - $costPrice;
                $profitMargin = ($profit / $costPrice) * 100;
            }
            
            $product = Product::create([
                'product_name' => $request->product_name,
                'category' => $request->category,
                'price' => $request->price,
                'cost_price' => $costPrice,
                'profit_margin' => $profitMargin,
                'discount_percent' => $request->discount_percent ?? 0,
                'short_description' => $request->short_description,
                'long_description' => $request->long_description,
                'stock_quantity' => $request->stock_quantity,
                'brand' => $request->brand,
                'color' => $request->color,
                'size' => $request->size,
                'return_policy' => $request->return_policy,
                'barcode' => $request->barcode,
                'sku' => $sku,
                'final_price' => $finalPrice
            ]);
            
            Log::info('Product created', ['id' => $product->id, 'sku' => $product->sku]);
            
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
                            $variantSku = $variant['sku'] ?? $product->sku . '-' . ($variant['color'] ?? '') . ($variant['size'] ?? '');
                            $variantCostPrice = $variant['cost_price'] ?? $costPrice;
                            
                            ProductVariant::create([
                                'product_id' => $product->id,
                                'color' => $variant['color'] ?? null,
                                'size' => $variant['size'] ?? null,
                                'stock_quantity' => $variant['stock_quantity'] ?? 0,
                                'price' => $variant['price'] ?? $product->price,
                                'cost_price' => $variantCostPrice,
                                'sku' => $variantSku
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
            
            // SKU অটো-জেনারেট করুন যদি ইউজার SKU না দেয়
            $sku = $request->sku;
            if (empty($sku)) {
                $sku = Product::generateSku($request->product_name, $request->category);
            }
            
            // Cost Price এবং Profit Margin হিসাব করুন
            $costPrice = $request->cost_price ?? 0;
            $profitMargin = 0;
            
            if ($costPrice > 0 && $request->price > 0) {
                $profit = $request->price - $costPrice;
                $profitMargin = ($profit / $costPrice) * 100;
            }
            
            $product->update([
                'product_name' => $request->product_name,
                'category' => $request->category,
                'price' => $request->price,
                'cost_price' => $costPrice,
                'profit_margin' => $profitMargin,
                'discount_percent' => $request->discount_percent ?? 0,
                'short_description' => $request->short_description,
                'long_description' => $request->long_description,
                'stock_quantity' => $request->stock_quantity,
                'brand' => $request->brand,
                'color' => $request->color,
                'size' => $request->size,
                'return_policy' => $request->return_policy,
                'barcode' => $request->barcode,
                'sku' => $sku,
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
                            $variantSku = $variant['sku'] ?? $product->sku . '-' . ($variant['color'] ?? '') . ($variant['size'] ?? '');
                            $variantCostPrice = $variant['cost_price'] ?? $costPrice;
                            
                            ProductVariant::create([
                                'product_id' => $product->id,
                                'color' => $variant['color'] ?? null,
                                'size' => $variant['size'] ?? null,
                                'stock_quantity' => $variant['stock_quantity'] ?? 0,
                                'price' => $variant['price'] ?? $product->price,
                                'cost_price' => $variantCostPrice,
                                'sku' => $variantSku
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