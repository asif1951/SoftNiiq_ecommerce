<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Category extends Model
{
    protected $table = 'categories';
    
    protected $fillable = [
        'name', 'slug', 'parent_id', 'description', 'status'
    ];
    
    protected $casts = [
        'parent_id' => 'integer',
        'status' => 'string'
    ];
    
    // Auto-generate slug
    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });
        
        static::updating(function ($category) {
            if ($category->isDirty('name')) {
                $category->slug = Str::slug($category->name);
            }
        });
    }
    
    // Parent category relationship
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }
    
    // Child categories relationship
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('name');
    }
    
    // Check if category has children
    public function hasChildren(): bool
    {
        return $this->children()->count() > 0;
    }
    
    // Get full path (for breadcrumb)
    public function getPathAttribute(): string
    {
        $path = [$this->name];
        $parent = $this->parent;
        
        while ($parent) {
            array_unshift($path, $parent->name);
            $parent = $parent->parent;
        }
        
        return implode(' → ', $path);
    }
    
    // Scope for active categories
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
    
    // Scope for main categories
    public function scopeMain($query)
    {
        return $query->whereNull('parent_id');
    }
}