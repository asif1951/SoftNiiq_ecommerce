<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function store(Request $request)
    {
        try {
            // Log incoming request
            Log::info('Order request received', ['data' => $request->all()]);

            // Validate request
            $validated = $request->validate([
                'fullName' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'phone' => 'required|string|max:20',
                'address' => 'required|string',
                'city' => 'required|string|max:100',
                'state' => 'required|string|max:100',
                'zipCode' => 'required|string|max:20',
                'deliveryZone' => 'required|in:inside,outside',
                'paymentMethod' => 'required|in:cash_on_delivery,bkash',
                'bkashTransactionId' => 'nullable|string|max:255',
                'items' => 'required|array|min:1',
                'subtotal' => 'required|numeric|min:0',
                'shipping' => 'required|numeric|min:0',
                'total' => 'required|numeric|min:0',
                'deliveryTime' => 'nullable|string',
            ]);

            // Calculate total items
            $totalItems = 0;
            foreach ($validated['items'] as $item) {
                $totalItems += $item['quantity'];
            }

            Log::info('Total items calculated: ' . $totalItems);

            // স্টক চেক করুন
            foreach ($validated['items'] as $item) {
                $product = Product::find($item['id']);
                if (!$product) {
                    return response()->json([
                        'success' => false,
                        'message' => "Product not found: {$item['product_name']}"
                    ], 404);
                }
                
                if ($product->stock_quantity < $item['quantity']) {
                    return response()->json([
                        'success' => false,
                        'message' => "Insufficient stock for: {$product->product_name}. Available: {$product->stock_quantity}"
                    ], 400);
                }
            }

            // Transaction শুরু করুন
            DB::beginTransaction();

            // Generate order number
            $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(uniqid());

            // Create order
            $order = new Order();
            $order->user_id = auth()->id();
            $order->order_number = $orderNumber;
            $order->full_name = $validated['fullName'];
            $order->email = $validated['email'];
            $order->phone = $validated['phone'];
            $order->address = $validated['address'];
            $order->city = $validated['city'];
            $order->state = $validated['state'];
            $order->zip_code = $validated['zipCode'];
            $order->delivery_zone = $validated['deliveryZone'];
            $order->payment_method = $validated['paymentMethod'];
            $order->bkash_transaction_id = $validated['bkashTransactionId'] ?? null;
            $order->subtotal = $validated['subtotal'];
            $order->shipping = $validated['shipping'];
            $order->total = $validated['total'];
            $order->total_items = $totalItems;
            $order->payment_status = 'pending';
            $order->order_status = 'pending';
            $order->items = json_encode($validated['items']);
            $order->delivery_time = $validated['deliveryTime'] ?? null;
            
            // Save order
            $order->save();

            Log::info('Order saved', ['order_id' => $order->id]);

            foreach ($validated['items'] as $item) {
                $product = Product::find($item['id']);
                if ($product) {
                    // Check if columns exist before incrementing
                    if (Schema::hasColumn('products', 'sale_count')) {
                        $product->increment('sale_count', 1);
                    }
                    if (Schema::hasColumn('products', 'total_sold')) {
                        $product->increment('total_sold', $item['quantity']);
                    }
                    $product->decrement('stock_quantity', $item['quantity']);
                    
                    Log::info('Product updated', [
                        'product_id' => $product->id,
                        'stock_quantity' => $product->stock_quantity
                    ]);
                }
            }

            // Commit transaction
            DB::commit();

            Log::info('New order placed successfully', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'total_items' => $totalItems,
                'total_amount' => $order->total
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Order placed successfully!',
                'order' => $order,
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation failed', ['errors' => $e->errors()]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            // Rollback transaction on error
            DB::rollBack();
            
            Log::error('Order placement failed: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to place order: ' . $e->getMessage(),
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    // User's orders page
    public function index()
    {
        // শুধু ডিলিট করা হয়নি এমন অর্ডার দেখান
        $orders = Order::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Order', [
            'orders' => $orders,
        ]);
    }

    // Single order details
    public function show($id)
    {
        $order = Order::where('user_id', auth()->id())
            ->where('id', $id)
            ->firstOrFail();

        return Inertia::render('OrderDetails', [
            'order' => $order,
        ]);
    }
    
    public function destroy(Order $order)
    {
        // Check if order can be deleted (only delivered or cancelled)
        if (!in_array($order->order_status, ['delivered', 'cancelled'])) {
            return redirect()->back()->with('error', 'Only delivered or cancelled orders can be deleted.');
        }
        
        // Soft delete - শুধু deleted_at সেট করবে, ডাটাবেস থেকে রিমুভ করবে না
        $order->delete();
        
        return redirect()->back()->with('success', 'Order removed from your view successfully!');
    }


    public function confirmOrder($orderId)
{
    $order = Order::find($orderId);
    $order->order_status = 'confirmed';
    $order->save();

    // Update product sales
    $this->updateProductSales($order);

    return redirect()->back()->with('success', 'Order confirmed!');
}

private function updateProductSales(Order $order)
{
    if (!$order->items) {
        return;
    }

    $items = is_string($order->items) ? json_decode($order->items, true) : $order->items;
    
    foreach ($items as $item) {
        $productId = $item['id'] ?? $item['product_id'] ?? null;
        $quantity = $item['qty'] ?? $item['quantity'] ?? 1;
        $price = $item['price'] ?? 0;

        if ($productId) {
            Product::where('id', $productId)
                ->increment('sold_count', (int) $quantity);
            
            Product::where('id', $productId)
                ->increment('revenue', (float) $price * (int) $quantity);
        }
    }
}
}