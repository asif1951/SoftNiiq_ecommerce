<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    protected $table = 'product_images';
    
    protected $fillable = [
        'product_id',
        'image_path',
        'is_main',
        'order'
    ];
    
    protected $casts = [
        'is_main' => 'boolean',
        'order' => 'integer'
    ];
    
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
    
    public function getImageUrlAttribute()
    {
        if ($this->image_path) {
            return asset('storage/' . $this->image_path);
        }
        return null;
    }
}