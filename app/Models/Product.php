<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
        'barcode'
    ];
    
    protected $casts = [
        'price' => 'decimal:2',
        'discount_percent' => 'decimal:2',
        'final_price' => 'decimal:2',
        'stock_quantity' => 'integer',
    ];
    
    // Relationship with Category
    public function categoryInfo()
    {
        return $this->belongsTo(Category::class, 'category', 'id');
    }
    
    // Relationship with Brand - ETA THAKTE HOBE
    public function brandInfo()
    {
        return $this->belongsTo(Brand::class, 'brand', 'id');
    }
    
    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('order', 'asc');
    }
    
    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }
    
    public function mainImage()
    {
        return $this->hasOne(ProductImage::class)->where('is_main', true);
    }
    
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
        return '$' . number_format($this->price, 2);
    }
    
    // Accessor for formatted final price
    public function getFormattedFinalPriceAttribute()
    {
        return '$' . number_format($this->final_price, 2);
    }
}