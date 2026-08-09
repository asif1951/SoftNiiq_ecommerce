<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    protected $table = 'products';
    
    protected $fillable = [
        'product_name',
        'category',
        'price',
        'discount_percent',
        'final_price',
        'short_description',
        'long_description',
        'stock_quantity',
        'brand',
        'color',
        'size',
        'return_policy',
        'barcode',
        'sold_count',
        'revenue',
        'rating',
        'reviews_count',
        'status',
        'featured',
        'reorder_level',
         'status',
    ];
    
    protected $casts = [
        'price' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'final_price' => 'decimal:2',
        'stock_quantity' => 'integer',
        'sold_count' => 'integer',
        'revenue' => 'decimal:2',
        'rating' => 'decimal:2',
        'reviews_count' => 'integer',
        'featured' => 'boolean',
        'reorder_level' => 'integer',
    ];
    
    // ============= RELATIONSHIPS =============
    
    // Relationship with Category - Using category (foreign key) to id (primary key)
    public function categoryInfo()
{
    return $this->belongsTo(Category::class, 'category', 'id');
}

public function brandInfo()
{
    return $this->belongsTo(Brand::class, 'brand', 'id');
}
    public function category()
    {
        return $this->belongsTo(Category::class, 'category', 'id');
    }
    
    // Relationship with Brand
    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand', 'id');
    }
    
    // Relationship with Product Images
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('order', 'asc');
    }
    
    // Relationship with Product Variants
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }
    
    // Relationship with Main Image
    public function mainImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_main', true);
    }
    
    // Relationship with Reviews
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
    
    // ============= ACCESSORS =============
    
    // Accessor for main image URL
    public function getMainImageUrlAttribute()
    {
        $mainImage = $this->images()->where('is_main', true)->first();
        if ($mainImage) {
            return asset('storage/' . $mainImage->image_path);
        }
        
        $firstImage = $this->images()->first();
        if ($firstImage) {
            return asset('storage/' . $firstImage->image_path);
        }
        
        return null;
    }
    
    // Accessor for formatted price
    public function getFormattedPriceAttribute()
    {
        return '৳' . number_format($this->price, 2);
    }
    
    // Accessor for formatted final price
    public function getFormattedFinalPriceAttribute()
    {
        return '৳' . number_format($this->final_price, 2);
    }
    
    // Accessor for stock status
    public function getStockStatusAttribute()
    {
        $stock = (int) ($this->stock_quantity ?? 0);
        if ($stock <= 0) {
            return 'Out of Stock';
        } elseif ($stock < 10) {
            return 'Low Stock';
        }
        return 'In Stock';
    }
    
    // Accessor for stock status color
    public function getStockStatusColorAttribute()
    {
        $stock = (int) ($this->stock_quantity ?? 0);
        if ($stock <= 0) {
            return 'red';
        } elseif ($stock < 10) {
            return 'yellow';
        }
        return 'green';
    }
    
    // Accessor for discount percentage
    public function getDiscountPercentageAttribute()
    {
        return (float) ($this->discount_percent ?? 0);
    }
    
    // Accessor for average rating
    public function getAverageRatingAttribute()
{
    return \App\Models\Review::getAverageRating($this->id);
}
    
    // Accessor for total reviews
    public function getTotalReviewsAttribute()
{
    return \App\Models\Review::getTotalReviews($this->id);
}
    
    // ============= SCOPES =============
    
    // Scope for active products
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
    
    // Scope for featured products
    public function scopeFeatured($query)
    {
        return $query->where('featured', true);
    }
    
    // Scope for in-stock products
    public function scopeInStock($query)
    {
        return $query->where('stock_quantity', '>', 0);
    }
    
    // Scope for low stock products
    public function scopeLowStock($query)
    {
        return $query->where('stock_quantity', '<', 10)->where('stock_quantity', '>', 0);
    }
    
    // Scope for out of stock products
    public function scopeOutOfStock($query)
    {
        return $query->where('stock_quantity', '<=', 0);
    }
    
    // Scope for products with discount
    public function scopeDiscounted($query)
    {
        return $query->where('discount_percent', '>', 0);
    }
    
    // ============= HELPERS =============
    
    // Check if product has stock
    public function hasStock($quantity = 1): bool
    {
        return ($this->stock_quantity ?? 0) >= $quantity;
    }
    
    // Decrease stock
    public function decreaseStock($quantity = 1): void
    {
        $this->decrement('stock_quantity', $quantity);
    }
    
    // Increase stock
    public function increaseStock($quantity = 1): void
    {
        $this->increment('stock_quantity', $quantity);
    }
    
    // Get final price
    public function getFinalPrice()
    {
        return $this->final_price ?? $this->price;
    }
    
    // Increment sold count
    public function incrementSoldCount($quantity = 1)
    {
        $this->increment('sold_count', $quantity);
    }
    
    // Add revenue
    public function addRevenue($amount)
    {
        $this->increment('revenue', $amount);
    }
    
    // Check if product has discount
    public function hasDiscount(): bool
    {
        return ($this->discount_percent ?? 0) > 0;
    }
    
    // Check if product is featured
    public function isFeatured(): bool
    {
        return (bool) ($this->featured ?? false);
    }
    
    // ============= SEARCH =============
    
    // Search products
    public static function search($keyword)
    {
        return self::where('product_name', 'LIKE', "%{$keyword}%")
            ->orWhere('barcode', 'LIKE', "%{$keyword}%")
            ->orWhere('short_description', 'LIKE', "%{$keyword}%")
            ->orWhere('long_description', 'LIKE', "%{$keyword}%");
    }
}