<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    /**
     * Store a newly created review in storage.
     */
    public function store(Request $request, Product $product)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'You must be logged in to submit a review.'
                ], 401);
            }
            return redirect()->route('login')->with('error', 'Please login to submit a review.');
        }

        // Validate the request
        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|min:3|max:1000',
        ]);

        if ($validator->fails()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        $user = Auth::user();
        $userId = $user->id;

        // Check if user has already reviewed this product
        if (Review::hasUserReviewed($product->id, $userId)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'You have already reviewed this product.'
                ], 409);
            }
            return back()->with('error', 'You have already reviewed this product.');
        }

        try {
            // Create the review
            $review = Review::create([
                'product_id' => $product->id,
                'user_id' => $userId,
                'user_name' => $user->name,
                'rating' => $request->rating,
                'comment' => $request->comment,
                'is_approved' => true,
            ]);

            // Load the user relationship for response
            $review->load('user');

            // Get updated stats
            $averageRating = Review::getAverageRating($product->id);
            $totalReviews = Review::getTotalReviews($product->id);
            $reviews = Review::where('product_id', $product->id)
                ->where('is_approved', true)
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->get();

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Review submitted successfully!',
                    'review' => $review,
                    'reviews' => $reviews,
                    'average_rating' => round($averageRating, 2),
                    'total_reviews' => $totalReviews,
                ], 201);
            }

            return redirect()->back()->with([
                'success' => 'Review submitted successfully!',
                'reviews' => $reviews,
                'averageRating' => round($averageRating, 2),
                'totalReviews' => $totalReviews,
            ]);

        } catch (\Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Failed to submit review. Please try again.',
                    'error' => $e->getMessage()
                ], 500);
            }
            return back()->with('error', 'Failed to submit review. Please try again.');
        }
    }

    /**
     * Update the specified review in storage.
     */
    public function update(Request $request, Review $review)
    {
        // Check if user owns this review
        if ($review->user_id !== Auth::id()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Unauthorized to update this review.'
                ], 403);
            }
            return back()->with('error', 'Unauthorized to update this review.');
        }

        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|min:3|max:1000',
        ]);

        if ($validator->fails()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        try {
            $review->update([
                'rating' => $request->rating,
                'comment' => $request->comment,
            ]);

            // Get updated stats
            $averageRating = Review::getAverageRating($review->product_id);
            $totalReviews = Review::getTotalReviews($review->product_id);
            $reviews = Review::where('product_id', $review->product_id)
                ->where('is_approved', true)
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->get();

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Review updated successfully!',
                    'review' => $review,
                    'reviews' => $reviews,
                    'average_rating' => round($averageRating, 2),
                    'total_reviews' => $totalReviews,
                ], 200);
            }

            return redirect()->back()->with([
                'success' => 'Review updated successfully!',
                'reviews' => $reviews,
                'averageRating' => round($averageRating, 2),
                'totalReviews' => $totalReviews,
            ]);

        } catch (\Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Failed to update review.',
                    'error' => $e->getMessage()
                ], 500);
            }
            return back()->with('error', 'Failed to update review. Please try again.');
        }
    }

    /**
     * Remove the specified review from storage.
     */
    public function destroy(Request $request, Review $review)
    {
        // Check if user owns this review
        if ($review->user_id !== Auth::id()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Unauthorized to delete this review.'
                ], 403);
            }
            return back()->with('error', 'Unauthorized to delete this review.');
        }

        try {
            $productId = $review->product_id;
            $review->delete();

            // Get updated stats
            $averageRating = Review::getAverageRating($productId);
            $totalReviews = Review::getTotalReviews($productId);
            $reviews = Review::where('product_id', $productId)
                ->where('is_approved', true)
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->get();

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Review deleted successfully!',
                    'reviews' => $reviews,
                    'average_rating' => round($averageRating, 2),
                    'total_reviews' => $totalReviews,
                ], 200);
            }

            return redirect()->back()->with([
                'success' => 'Review deleted successfully!',
                'reviews' => $reviews,
                'averageRating' => round($averageRating, 2),
                'totalReviews' => $totalReviews,
            ]);

        } catch (\Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Failed to delete review.',
                    'error' => $e->getMessage()
                ], 500);
            }
            return back()->with('error', 'Failed to delete review. Please try again.');
        }
    }
}