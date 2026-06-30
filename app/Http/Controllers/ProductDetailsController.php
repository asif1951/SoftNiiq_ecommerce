<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ProductDetailsController extends Controller
{
    public function show($id)
    {
        try {
            // First get the product
            $product = Product::findOrFail($id);

            // Load relationships
            $product->load(['variants', 'images']);

            // Manually load category - DIRECT APPROACH
            $categoryName = 'General';
            if ($product->category) {
                $category = Category::find($product->category);
                if ($category) {
                    $categoryName = $category->name;
                    $product->categoryInfo = $category; // Attach full category object
                }
            }

            // Add category name directly to product
            $product->category_name = $categoryName;

            // Manually load brand
            if ($product->brand) {
                $brand = Brand::find($product->brand);
                if ($brand) {
                    $product->brandInfo = $brand;
                    $product->brand_name = $brand->name;
                }
            }

            // Debug - check if category is loaded
            Log::info('Product debug:', [
                'product_id' => $product->id,
                'category_id' => $product->category,
                'category_name' => $categoryName,
                'brand_id' => $product->brand,
                'brand_name' => $product->brand_name ?? 'null',
                'has_categoryInfo' => isset($product->categoryInfo)
            ]);

            // Get related products
            $relatedProducts = Product::with(['images'])
                ->where('category', $product->category)
                ->where('id', '!=', $product->id)
                ->orderBy('id', 'desc')
                ->get();

            // Process related products
            foreach ($relatedProducts as $relatedProduct) {
                if ($relatedProduct->discount_percent > 0 && $relatedProduct->final_price == 0) {
                    $relatedProduct->final_price = $relatedProduct->price - (($relatedProduct->price * $relatedProduct->discount_percent) / 100);
                }

                if ($relatedProduct->images && $relatedProduct->images->count() > 0) {
                    $mainImage = $relatedProduct->images->where('is_main', 1)->first();
                    if ($mainImage) {
                        $relatedProduct->main_image = asset('storage/' . $mainImage->image_path);
                    } else {
                        $relatedProduct->main_image = asset('storage/' . $relatedProduct->images->first()->image_path);
                    }
                } else {
                    $relatedProduct->main_image = null;
                }

                // Manually add brand for related products
                if ($relatedProduct->brand) {
                    $brand = Brand::find($relatedProduct->brand);
                    if ($brand) {
                        $relatedProduct->brandInfo = $brand;
                        $relatedProduct->brand_name = $brand->name;
                    }
                }

                // Manually add category for related products
                if ($relatedProduct->category) {
                    $category = Category::find($relatedProduct->category);
                    if ($category) {
                        $relatedProduct->categoryInfo = $category;
                        $relatedProduct->category_name = $category->name;
                    }
                }
            }

            // Get reviews for this product
            $reviews = Review::where('product_id', $product->id)
                ->where('is_approved', true)
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->get();

            // Calculate average rating and total reviews
            $averageRating = Review::getAverageRating($product->id);
            $totalReviews = Review::getTotalReviews($product->id);

            // Check if current user has already reviewed this product
            $hasUserReviewed = false;
            $userReview = null;
            $authUser = null;

            if (Auth::check()) {
                $user = Auth::user();
                $authUser = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ];

                $userId = $user->id;
                $hasUserReviewed = Review::hasUserReviewed($product->id, $userId);
                if ($hasUserReviewed) {
                    $userReview = Review::where('product_id', $product->id)
                        ->where('user_id', $userId)
                        ->first();
                }
            }

            return Inertia::render('ProductDetails', [
                'canLogin' => Route::has('login'),
                'canRegister' => Route::has('register'),
                'product' => $product,
                'relatedProducts' => $relatedProducts,
                'reviews' => $reviews,
                'averageRating' => round($averageRating, 2),
                'totalReviews' => $totalReviews,
                'hasUserReviewed' => $hasUserReviewed,
                'userReview' => $userReview,
                'authUser' => $authUser,
                'laravelVersion' => Application::VERSION,
                'phpVersion' => PHP_VERSION,
            ]);
        } catch (\Exception $e) {
            Log::error('Product show error: ' . $e->getMessage());
            return back()->with('error', 'Product not found');
        }
    }
}
