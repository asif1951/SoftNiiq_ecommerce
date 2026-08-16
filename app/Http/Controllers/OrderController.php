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
                'deliveryZone' => 'required|in:inside,outside,pickup',
                'paymentMethod' => 'required|in:cash_on_delivery,bkash',
                'bkashTransactionId' => 'nullable|string|max:255',
                'items' => 'required|array|min:1',
                'subtotal' => 'required|numeric|min:0',
                'shipping' => 'required|numeric|min:0',
                'total' => 'required|numeric|min:0',
                'deliveryTime' => 'nullable|string',
                'color' => 'nullable|string|max:100',
                'size' => 'nullable|string|max:100',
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

            // Prepare items with color and size
            $itemsWithDetails = [];
            foreach ($validated['items'] as $item) {
                // Log প্রতিটি item এর color এবং size
                Log::info('Processing item:', [
                    'product_id' => $item['id'],
                    'color_from_item' => $item['color'] ?? 'null',
                    'size_from_item' => $item['size'] ?? 'null',
                    'order_color' => $validated['color'] ?? 'null',
                    'order_size' => $validated['size'] ?? 'null'
                ]);

                $itemsWithDetails[] = [
                    'id' => $item['id'],
                    'product_name' => $item['product_name'],
                    'price' => $item['price'],
                    'quantity' => $item['quantity'],
                    'main_image' => $item['main_image'] ?? null,
                    // এখানে color এবং size যোগ করুন
                    'color' => $item['color'] ?? $validated['color'] ?? null,
                    'size' => $item['size'] ?? $validated['size'] ?? null,
                ];
            }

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
            $order->items = json_encode($itemsWithDetails);
            $order->delivery_time = $validated['deliveryTime'] ?? null;
            
            // ✅ Order level color এবং size সেট করুন
            $order->color = $validated['color'] ?? null;
            $order->size = $validated['size'] ?? null;
            
            // Log final order data
            Log::info('Order data before save:', [
                'color' => $order->color,
                'size' => $order->size,
                'items' => $order->items
            ]);
            
            // Save order
            $order->save();

            Log::info('Order saved', ['order_id' => $order->id, 'color' => $order->color, 'size' => $order->size]);

            // Update product stock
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
                'total_amount' => $order->total,
                'color' => $order->color,
                'size' => $order->size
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

    /**
     * Display a listing of user's orders.
     * শুধু user_hidden_at = NULL এমন অর্ডার দেখাবে
     */
    public function index()
    {
        // শুধু user's visible orders দেখাবে
        // User hidden orders এবং admin/system deleted orders দেখাবে না
        $orders = Order::where('user_id', auth()->id())
            ->whereNull('user_hidden_at')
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
    
    /**
     * Remove the specified order from user's view.
     * This only hides the order from user's order history.
     * The order remains in the database for admin and revenue purposes.
     */
    public function destroy(Order $order)
    {
        // Make sure this order belongs to the logged-in user
        if ($order->user_id !== auth()->id()) {
            abort(403, 'Unauthorized action.');
        }

        // Only delivered, cancelled, or refunded orders can be hidden
        if (!in_array($order->order_status, [
            'delivered',
            'cancelled',
            'refunded'
        ])) {
            return redirect()->back()->with(
                'error',
                'Only delivered, cancelled, or refunded orders can be hidden.'
            );
        }

        // Hide only from this user's order history.
        // DO NOT soft-delete the actual order.
        $order->user_hidden_at = now();
        $order->save();

        return redirect()->back()->with(
            'success',
            'Order hidden from your order history successfully!'
        );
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