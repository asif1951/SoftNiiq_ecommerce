<?php

use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DealsController;
use App\Http\Controllers\GeneralSettingController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\NewArrivalController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderManagementController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductDetailsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\ShippingSettingController;
use App\Http\Controllers\SliderController;
use App\Http\Controllers\SocialLinkController;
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
Route::get('/checkout', [CheckoutController::class, 'index'])
    ->name('checkout');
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





// Settings Routes
Route::middleware(['auth', 'verified'])->group(function () {

//GeneralSeetings routes
    Route::get('/settings/general', function () {
        return Inertia::render('GeneralSettings');
    })->name('settings.general');
Route::middleware(['auth'])->group(function () {
    Route::get('/settings/general', [GeneralSettingController::class, 'index'])->name('settings.general');
    Route::post('/settings/store', [GeneralSettingController::class, 'store'])->name('settings.store');
});


// Shipping Settings
    Route::get('/settings/shipping', [ShippingSettingController::class, 'index'])
        ->name('settings.shipping');

    Route::put('/settings/shipping', [ShippingSettingController::class, 'update'])
        ->name('settings.shipping.update');

    Route::post('/settings/shipping/test-connection', [ShippingSettingController::class, 'testConnection'])
        ->name('settings.shipping.test-connection');

    Route::get('/settings/social', function () {
        return Inertia::render('SocialLinks');
    })->name('settings.social');
});


//Social Link Settings route
Route::middleware(['auth'])->group(function () {
     // Main page
    Route::get('/settings/social', [SocialLinkController::class, 'index'])
        ->name('settings.social');
    
    // CRUD Operations
    Route::post('/settings/social', [SocialLinkController::class, 'store'])
        ->name('social-links.store');
    
    Route::put('/settings/social/{socialLink}', [SocialLinkController::class, 'update'])
        ->name('social-links.update');
    
    Route::delete('/settings/social/{socialLink}', [SocialLinkController::class, 'destroy'])
        ->name('social-links.destroy');
    
    Route::patch('/settings/social/{socialLink}/toggle', [SocialLinkController::class, 'toggle'])
        ->name('social-links.toggle');
});






// Report Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
     Route::get('reports/sales/print', [ReportController::class, 'printSalesReport'])->name('reports.sales.print');
     Route::get('/reports/sales/export', [ReportController::class, 'exportSales'])->name('reports.sales.export');
    Route::get('/reports/orders', [ReportController::class, 'orders'])->name('reports.orders');
    Route::get('/reports/orders/print', [ReportController::class, 'printOrderReport'])->name('reports.orders.print');
    Route::get('/reports/products', [ReportController::class, 'products'])->name('reports.products');
      Route::get('reports/products/print', [ReportController::class, 'printProductReport'])->name('reports.products.print');
    Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');
    Route::get('reports/inventory/print', [ReportController::class, 'printInventoryReport'])->name('reports.inventory.print');
    Route::post('/inventory/update-reorder', [InventoryController::class, 'updateReorder'])->name('inventory.update.reorder');
    Route::get('/reports/customers', [ReportController::class, 'customers'])->name('reports.customers');
     Route::get('reports/customers/print', [ReportController::class, 'printCustomerReport'])->name('reports.customers.print');
    Route::get('/reports/payments', [ReportController::class, 'payments'])->name('reports.payments');
     Route::get('reports/payments/print', [ReportController::class, 'printPaymentReport'])->name('reports.payments.print');
    Route::get('/reports/shipping', [ReportController::class, 'shipping'])->name('reports.shipping');
});

Route::middleware(['auth'])->group(function () {
    // Page route only
    Route::get('/slider', [SliderController::class, 'index'])->name('slider');

    // AJAX CRUD routes
    Route::post('/sliders', [SliderController::class, 'store'])->name('sliders.store');
    Route::put('/sliders/{id}', [SliderController::class, 'update'])->name('sliders.update');
    Route::delete('/sliders/{id}', [SliderController::class, 'destroy'])->name('sliders.destroy');
    Route::post('/sliders/reorder', [SliderController::class, 'reorder'])->name('sliders.reorder');
    Route::get('/sliders/{id}', [SliderController::class, 'show'])->name('sliders.show');
    // Slider Settings routes (in same controller)
    Route::get('/slider-settings', [SliderController::class, 'getSettings'])->name('slider.settings');
    Route::put('/slider-settings', [SliderController::class, 'updateSettings'])->name('slider.settings.update');
    
});
// Hero Slider API route (for frontend)
    Route::get('/hero-sliders', [SliderController::class, 'getHeroSliders'])->name('hero.sliders');

// Route::get('/slider', function () {
//     return Inertia::render('Slider');
// })->name('slider');
require __DIR__.'/auth.php';