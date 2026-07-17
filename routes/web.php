<?php

use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DealsController;
use App\Http\Controllers\NewArrivalController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderManagementController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductDetailsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\UserController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Home route - redirects based on user role
Route::get('/', function () {
    // Check if user is logged in and is admin (direct role check)
    if (Auth::check() && Auth::user()->role === 'admin') {
        return redirect()->route('dashboard');
    }
    
    // For non-admin users or guests, show welcome page
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('home');

// Dashboard - Admin only
    Route::get('/dashboard', function () {
        // Check if user is admin
        if (!Auth::check() || Auth::user()->role !== 'admin') {
            return redirect()->route('home');
        }
        
        // Load dashboard data using DashboardController
        $controller = app()->make(DashboardController::class);
        return $controller->index();
    })->name('dashboard');

// Profile routes - accessible by both admin and regular users
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Checkout Route
Route::get('/checkout', function () {
    return Inertia::render('Checkout', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
    ]);
})->name('checkout');
// Admin Routes - All pages without controllers
Route::middleware(['auth'])->group(function () {
    Route::get('/products', fn() => Inertia::render('Products'))->name('products');
    Route::get('/add-product', fn() => Inertia::render('AddProduct'))->name('add.product');
    Route::get('/categories', fn() => Inertia::render('Categories'))->name('categories');
    Route::get('/brands', fn() => Inertia::render('Brands'))->name('brands');
    Route::get('/settings', fn() => Inertia::render('Settings'))->name('settings');
    Route::get('/reports', fn() => Inertia::render('Reports'))->name('reports');
    Route::get('/notifications', fn() => Inertia::render('Notifications'))->name('notifications');
    Route::get('/help', fn() => Inertia::render('Help'))->name('help');
});

// User Management Routes (CRUD) using UserController
Route::middleware(['auth'])->prefix('admin')->group(function () {
    // View all users
    Route::get('/users', [UserController::class, 'index'])->name('users');
    
    // Store new user
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    
    // Update user
    Route::put('/users/{id}', [UserController::class, 'update'])->name('users.update');
    
    // Update user role
    Route::patch('/users/{id}/role', [UserController::class, 'updateRole'])->name('users.updateRole');
    
    // Delete user
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
});

Route::get('/brands', [BrandController::class, 'index'])->name('brands');
// Brand Management Routes (CRUD)
Route::middleware(['auth'])->prefix('admin')->group(function () {
    Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
    Route::put('/brands/{id}', [BrandController::class, 'update'])->name('brands.update');
    Route::delete('/brands/{id}', [BrandController::class, 'destroy'])->name('brands.destroy');
});

Route::get('/get-all-brands', [BrandController::class, 'getAllBrands'])->name('brands.list');

// ============ CATEGORY ROUTES ============
Route::middleware(['auth'])->group(function () {
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories');
});

// ক্যাটেগরি CRUD API রাউট
Route::middleware(['auth'])->prefix('admin')->group(function () {
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('categories.destroy');
});

Route::get('/get-categories', [CategoryController::class, 'getCategoriesList'])->name('categories.list');
Route::get('/get-subcategories/{id}', [CategoryController::class, 'getSubCategoriesList'])->name('subcategories.list');
Route::get('/get-all-categories', [CategoryController::class, 'getAllCategories'])->name('all.categories.list');

// Product Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/add-product', fn() => Inertia::render('AddProduct'))->name('add.product');
    Route::post('/add-product', [ProductController::class, 'store'])->name('add-product.store');
});



Route::get('/get-products', [ProductController::class, 'getProducts']);
Route::get('/get-all-categories', [CategoryController::class, 'getAllCategories']);
Route::get('/get-all-brands', [BrandController::class, 'getAllBrands']);
Route::post('/add-product', [ProductController::class, 'store']);

// Inertia Pages
Route::get('/add-product', [ProductController::class, 'create'])->name('add-product');

// API Routes for Products
Route::get('/get-products', [ProductController::class, 'getProducts']);
Route::post('/add-product', [ProductController::class, 'store']);
Route::put('/update-product/{id}', [ProductController::class, 'update']);  // PUT method ব্যবহার করুন
Route::delete('/delete-product/{id}', [ProductController::class, 'destroy']);

// API Routes for Categories & Brands
Route::get('/get-all-categories', [CategoryController::class, 'getAllCategories']);
Route::get('/get-all-brands', [BrandController::class, 'getAllBrands']);

// Page Route
Route::get('/add-product', [ProductController::class, 'create'])->name('add-product');

// Add this route at the top of your routes file
Route::get('/', [ProductController::class, 'index'])->name('home');


// Product Details Route
Route::get('/product/{id}', [ProductDetailsController::class, 'show'])->name('product.show');
//Review Route
Route::post('/product/{product}/review', [ReviewController::class, 'store'])->name('reviews.store');
Route::put('/review/{review}', [ReviewController::class, 'update'])->name('reviews.update');
Route::delete('/review/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

//Order Route
Route::middleware(['auth'])->group(function () {
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{id}', [OrderController::class, 'show'])->name('orders.show');
    Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
});
Route::post('/place-order', [OrderController::class, 'store'])->name('place.order');
//Sales Route
Route::middleware(['auth'])->group(function () {
    // Sales page - সব অর্ডার দেখাবে (soft deleted সহ)
    Route::get('/sales', [SalesController::class, 'index'])->name('sales');
    
    // Update order
    Route::put('/sales/{order}', [SalesController::class, 'update'])->name('sales.update');
    
    // Soft delete order (move to trash)
    Route::delete('/sales/{order}', [SalesController::class, 'destroy'])->name('sales.destroy');
    
    // Restore soft deleted order
    Route::patch('/sales/{id}/restore', [SalesController::class, 'restore'])->name('sales.restore');
});

// Deals Routes
Route::get('/deals', [DealsController::class, 'index'])->name('deals');
// // New Arrivals Routes

Route::get('/new-arrivals', [NewArrivalController::class, 'index'])->name('new-arrivals');

// Contact Us Route
Route::get('/contact', function () {
    return Inertia::render('ContactUs', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('contact');

// Compare Route
Route::get('/compare', function () {
    return Inertia::render('Compare', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('compare');
require __DIR__.'/auth.php';