<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'product_id',
        'user_id',
        'user_name',
        'rating',
        'comment',
        'avg_rating',
        'is_approved',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'rating' => 'integer',
        'avg_rating' => 'decimal:2',
        'is_approved' => 'boolean',
    ];

    /**
     * Get the product that owns the review.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the user that owns the review.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include approved reviews.
     */
    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    /**
     * Get the average rating for a product.
     */
    public static function getAverageRating($productId)
    {
        $avg = self::where('product_id', $productId)
            ->where('is_approved', true)
            ->avg('rating');

        return $avg ? round($avg, 2) : 0;
    }

    /**
     * Get the total reviews count for a product.
     */
    public static function getTotalReviews($productId)
    {
        return self::where('product_id', $productId)
            ->where('is_approved', true)
            ->count();
    }

    /**
     * Check if user has already reviewed this product.
     */
    public static function hasUserReviewed($productId, $userId)
    {
        return self::where('product_id', $productId)
            ->where('user_id', $userId)
            ->exists();
    }
}