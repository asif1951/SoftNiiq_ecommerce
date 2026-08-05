<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ShippingSetting;
use Inertia\Inertia;

class CheckoutController extends Controller
{
    public function index()
    {
        return Inertia::render('Checkout', [
            'products' => Product::all(),
            
            // Pass empty array or null for paymentMethods since we're using hardcoded ones in frontend
            'paymentMethods' => [],
            
            'shippingSetting' => ShippingSetting::where('shipping_status', 1)
                ->first(),
        ]);
    }
}