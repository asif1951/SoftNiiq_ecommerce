<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Review;
use App\Models\User;
use App\Models\Order;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $products = Product::latest()->take(10)->get();
        $brands = Brand::all();
        $categories = Category::all();
        $reviews = Review::with('product')->latest()->take(10)->get();
        $users = User::all();
        $orders = Order::latest()->take(10)->get();
        
        // Statistics
        $totalProducts = Product::count();
        $totalBrands = Brand::count();
        $totalCategories = Category::count();
        $totalReviews = Review::count();
        $totalUsers = User::count();
        $totalRevenue = Order::where('payment_status', 'paid')->sum('total');
        $totalOrders = Order::count();
        $monthlyRevenue = Order::where('payment_status', 'paid')
    ->selectRaw('MONTH(created_at) as month, SUM(total) as revenue')
    ->groupByRaw('MONTH(created_at)')
    ->pluck('revenue', 'month');

        // Low stock products (stock < 10)
        $lowStockProducts = Product::where('stock_quantity', '<', 10)->count();
        
        // Recent activity (last 5 days)
        $recentProducts = Product::where('created_at', '>=', now()->subDays(5))->count();
        $recentUsers = User::where('created_at', '>=', now()->subDays(5))->count();
        $recentReviews = Review::where('created_at', '>=', now()->subDays(5))->count();
        $recentOrders = Order::where('created_at', '>=', now()->subDays(5))->count();

        return inertia('Dashboard', [
            'products' => $products,
            'brands' => $brands,
            'categories' => $categories,
            'reviews' => $reviews,
            'users' => $users,
            'orders' => $orders,
            'stats' => [
    'totalProducts' => $totalProducts,
    'totalBrands' => $totalBrands,
    'totalCategories' => $totalCategories,
    'totalReviews' => $totalReviews,
    'totalUsers' => $totalUsers,

    'totalRevenue' => $totalRevenue,

    'totalOrders' => $totalOrders,

    'monthlyRevenue' => $monthlyRevenue,

    'lowStockProducts' => $lowStockProducts,
    'recentProducts' => $recentProducts,
    'recentUsers' => $recentUsers,
    'recentReviews' => $recentReviews,
    'recentOrders' => $recentOrders,
]
        ]);
    }
}