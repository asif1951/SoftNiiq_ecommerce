<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    use HasFactory;

    protected $table = 'brands';
    
    protected $fillable = [
        'name',
        'slug',
        'logo',
        'description',
        'website',
        'status',
        'products_count'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Accessor for logo URL
    public function getLogoUrlAttribute()
    {
        if ($this->logo && file_exists(storage_path('app/public/brands/' . $this->logo))) {
            return asset('storage/brands/' . $this->logo);
        }
        return null;
    }
    
    // Relationship with Products
    public function products()
    {
        return $this->hasMany(Product::class, 'brand', 'id');
    }
}