<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        // Get filter parameters
        $search = $request->search ?? '';
        $category = $request->category ?? 'all';
        $stockStatus = $request->stock_status ?? 'all';
        $sortBy = $request->sort_by ?? 'product_name';
        $sortOrder = $request->sort_order ?? 'asc';
        
        // Build query
        $query = Product::query();
        
        // Apply search filter
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('product_name', 'LIKE', "%{$search}%")
                  ->orWhere('barcode', 'LIKE', "%{$search}%")
                  ->orWhere('short_description', 'LIKE', "%{$search}%");
            });
        }
        
        // Apply category filter
        if ($category !== 'all') {
            $query->where('category', $category);
        }
        
        // Apply stock status filter
        if ($stockStatus !== 'all') {
            if ($stockStatus === 'in_stock') {
                $query->where('stock_quantity', '>=', 10);
            } elseif ($stockStatus === 'low_stock') {
                $query->where('stock_quantity', '<', 10)->where('stock_quantity', '>', 0);
            } elseif ($stockStatus === 'out_of_stock') {
                $query->where('stock_quantity', '<=', 0);
            }
        }
        
        // Apply sorting
        $query->orderBy($sortBy, $sortOrder);
        
        // Get products with pagination
        $products = $query->paginate(10);
        
        // Get all categories for filter
        $categories = Category::orderBy('name')->get();
        
        // Get category names for products - FIXED: Read reorder_level from database
        $inventory = $products->through(function ($product) {
            $status = 'In Stock';
            $stock = (int) ($product->stock_quantity ?? 0);
            
            if ($stock <= 0) {
                $status = 'Out of Stock';
            } elseif ($stock < 10) {
                $status = 'Low Stock';
            }
            
            // Get category name
            $categoryName = 'Uncategorized';
            if ($product->category) {
                $category = Category::find($product->category);
                if ($category) {
                    $categoryName = $category->name;
                }
            }
            
            return [
                'id' => $product->id,
                'product' => $product->product_name ?? 'Unknown',
                'sku' => $product->barcode ?? 'N/A',
                'category' => $categoryName,
                'category_id' => $product->category,
                'stock' => $stock,
                'reorder_level' => (int) ($product->reorder_level ?? 10), // ✅ Read from database
                'status' => $status,
                'price' => (float) ($product->price ?? 0),
                'stock_percentage' => $stock > 0 ? min(($stock / 50) * 100, 100) : 0,
            ];
        });
        
        // Calculate stats
        $stats = [
            'total_items' => (int) (Product::sum('stock_quantity') ?? 0),
            'low_stock' => (int) Product::where('stock_quantity', '<', 10)->where('stock_quantity', '>', 0)->count(),
            'out_of_stock' => (int) Product::where('stock_quantity', '<=', 0)->count(),
            'categories' => (int) Category::count(),
            'total_value' => (float) (Product::sum(DB::raw('price * stock_quantity')) ?? 0),
            'total_products' => (int) Product::count(),
        ];

        return Inertia::render('InventoryReport', [
            'inventory' => $inventory,
            'stats' => $stats,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category' => $category,
                'stock_status' => $stockStatus,
                'sort_by' => $sortBy,
                'sort_order' => $sortOrder,
            ],
        ]);
    }

    public function updateReorder(Request $request)
    {
        try {
            $validated = $request->validate([
                'id' => 'required|exists:products,id',
                'reorder_level' => 'required|integer|min:1',
            ]);

            $product = Product::find($validated['id']);
            
            if (!$product) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product not found'
                ], 404);
            }

            $product->reorder_level = $validated['reorder_level'];
            $product->save();

            // Return the updated product data
            return response()->json([
                'success' => true,
                'message' => 'Reorder level updated successfully!',
                'data' => [
                    'id' => $product->id,
                    'product' => $product->product_name,
                    'reorder_level' => (int) $product->reorder_level,
                    'stock' => (int) $product->stock_quantity,
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update reorder level: ' . $e->getMessage()
            ], 500);
        }
    }
}