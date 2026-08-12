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
        'cost_price',
        'profit_margin',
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
        'sku',
        'sold_count',
        'revenue',
        'rating',
        'reviews_count',
        'status',
        'featured',
        'reorder_level',
    ];
    
    protected $casts = [
        'price' => 'decimal:2',
        'cost_price' => 'decimal:2',
        'profit_margin' => 'decimal:2',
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
    
    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand', 'id');
    }
    
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('order', 'asc');
    }
    
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }
    
    public function mainImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_main', true);
    }
    
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
    
    // ============= ACCESSORS =============
    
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
    
    public function getFormattedPriceAttribute()
    {
        return '৳' . number_format($this->price, 2);
    }
    
    public function getFormattedFinalPriceAttribute()
    {
        return '৳' . number_format($this->final_price, 2);
    }
    
    public function getFormattedCostPriceAttribute()
    {
        if ($this->cost_price) {
            return '৳' . number_format($this->cost_price, 2);
        }
        return null;
    }
    
    /**
     * ✅ সঠিক Profit Amount (Discount দেওয়ার পর)
     * 
     * উদাহরণ:
     * Cost Price: 400
     * Selling Price: 600
     * Discount: 5% = 30
     * Final Price: 570
     * Profit: 570 - 400 = 170
     */
    public function getProfitAmountAttribute()
    {
        if ($this->cost_price && $this->final_price) {
            return $this->final_price - $this->cost_price;
        }
        return 0;
    }
    
    /**
     * ✅ সঠিক Profit Margin Percentage (Discount দেওয়ার পর)
     * 
     * উদাহরণ:
     * Cost Price: 400
     * Final Price: 570
     * Profit: 170
     * Margin: (170 / 400) * 100 = 42.5%
     */
    public function getProfitMarginPercentageAttribute()
    {
        if ($this->cost_price && $this->cost_price > 0 && $this->final_price) {
            $profit = $this->final_price - $this->cost_price;
            return ($profit / $this->cost_price) * 100;
        }
        return 0;
    }
    
    /**
     * ✅ Final Price Calculate (Selling Price - Discount)
     */
    public function getCalculatedFinalPriceAttribute()
    {
        if ($this->discount_percent > 0) {
            $discountAmount = ($this->price * $this->discount_percent) / 100;
            return $this->price - $discountAmount;
        }
        return $this->price;
    }
    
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
    
    public function getDiscountPercentageAttribute()
    {
        return (float) ($this->discount_percent ?? 0);
    }
    
    public function getAverageRatingAttribute()
    {
        return \App\Models\Review::getAverageRating($this->id);
    }
    
    public function getTotalReviewsAttribute()
    {
        return \App\Models\Review::getTotalReviews($this->id);
    }
    
    // ============= SCOPES =============
    
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
    
    public function scopeFeatured($query)
    {
        return $query->where('featured', true);
    }
    
    public function scopeInStock($query)
    {
        return $query->where('stock_quantity', '>', 0);
    }
    
    public function scopeLowStock($query)
    {
        return $query->where('stock_quantity', '<', 10)->where('stock_quantity', '>', 0);
    }
    
    public function scopeOutOfStock($query)
    {
        return $query->where('stock_quantity', '<=', 0);
    }
    
    public function scopeDiscounted($query)
    {
        return $query->where('discount_percent', '>', 0);
    }
    
    public function scopeProfitable($query)
    {
        return $query->whereRaw('final_price > cost_price');
    }
    
    public function scopeHasSku($query)
    {
        return $query->whereNotNull('sku');
    }
    
    // ============= HELPERS =============
    
    public static function generateSku($productName, $categoryId = null)
    {
        $namePrefix = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $productName), 0, 4));
        $categoryCode = $categoryId ? str_pad($categoryId, 2, '0', STR_PAD_LEFT) : '00';
        $random = strtoupper(substr(uniqid(), -4));
        $sku = $namePrefix . $categoryCode . $random;
        
        $count = self::where('sku', $sku)->count();
        if ($count > 0) {
            return self::generateSku($productName, $categoryId);
        }
        
        return $sku;
    }
    
    public static function validateSku($sku, $excludeId = null)
    {
        $query = self::where('sku', $sku);
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        return !$query->exists();
    }
    
    /**
     * ✅ Calculate Final Price with Discount
     */
    public function calculateFinalPrice()
    {
        if ($this->discount_percent > 0) {
            $discountAmount = ($this->price * $this->discount_percent) / 100;
            return $this->price - $discountAmount;
        }
        return $this->price;
    }
    
    /**
     * ✅ Calculate Profit Margin (Discount দেওয়ার পর)
     */
    public function calculateProfitMargin()
    {
        $finalPrice = $this->calculateFinalPrice();
        if ($this->cost_price && $this->cost_price > 0 && $finalPrice) {
            $profit = $finalPrice - $this->cost_price;
            return ($profit / $this->cost_price) * 100;
        }
        return 0;
    }
    
    /**
     * ✅ Update Final Price and Profit Margin
     */
    public function updatePricing()
    {
        $this->final_price = $this->calculateFinalPrice();
        $this->profit_margin = $this->calculateProfitMargin();
        $this->save();
    }
    
    public function hasStock($quantity = 1): bool
    {
        return ($this->stock_quantity ?? 0) >= $quantity;
    }
    
    public function decreaseStock($quantity = 1): void
    {
        $this->decrement('stock_quantity', $quantity);
    }
    
    public function increaseStock($quantity = 1): void
    {
        $this->increment('stock_quantity', $quantity);
    }
    
    public function getFinalPrice()
    {
        return $this->final_price ?? $this->price;
    }
    
    public function incrementSoldCount($quantity = 1)
    {
        $this->increment('sold_count', $quantity);
    }
    
    public function addRevenue($amount)
    {
        $this->increment('revenue', $amount);
    }
    
    public function hasDiscount(): bool
    {
        return ($this->discount_percent ?? 0) > 0;
    }
    
    public function isFeatured(): bool
    {
        return (bool) ($this->featured ?? false);
    }
    
    /**
     * ✅ Check if product has profit after discount
     */
    public function hasProfit(): bool
    {
        return $this->cost_price && $this->final_price > $this->cost_price;
    }
    
    // ============= SEARCH =============
    
    public static function search($keyword)
    {
        return self::where('product_name', 'LIKE', "%{$keyword}%")
            ->orWhere('barcode', 'LIKE', "%{$keyword}%")
            ->orWhere('sku', 'LIKE', "%{$keyword}%")
            ->orWhere('short_description', 'LIKE', "%{$keyword}%")
            ->orWhere('long_description', 'LIKE', "%{$keyword}%");
    }
}