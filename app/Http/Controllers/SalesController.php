<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Mail\OrderStatusUpdated;
use App\Mail\PaymentStatusUpdated;
use App\Mail\OrderUpdated;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        // শুধু active orders (soft delete নয়) - মূল কোয়েরি
        $query = Order::query()->whereNull('deleted_at');

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('full_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('bkash_transaction_id', 'like', "%{$search}%");
            });
        }

        // Order Status filter
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('order_status', $request->status);
        }

        // Payment Status filter
        if ($request->filled('payment') && $request->payment !== 'all') {
            $query->where('payment_status', $request->payment);
        }

        // Pagination
        $perPage = $request->input('per_page', 10);
        $orders = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // ===== STATISTICS (Backend থেকে) =====
        
        // Total Active Orders (soft delete ছাড়া)
        $totalOrders = Order::whereNull('deleted_at')->count();
        
        // Total Order Value (সব অর্ডারের মোট টাকা)
        $totalOrderValue = Order::whereNull('deleted_at')->sum('total');
        
        // Total Pending Amount (শুধু pending payment status এর অর্ডার)
        $totalPendingAmount = Order::whereNull('deleted_at')
            ->where('payment_status', 'pending')
            ->sum('total');
        
        // Payment Statistics (Paid & Refunded)
        $paidTotal = Order::whereNull('deleted_at')
            ->where('payment_status', 'paid')
            ->sum('total');
            
        $refundedTotal = Order::whereNull('deleted_at')
            ->where('payment_status', 'refunded')
            ->sum('total');
            
        // Total Revenue (শুধু paid)
        $totalRevenue = $paidTotal;
        
        // Payment Status Statistics
        $paymentStats = [
            'pending' => Order::whereNull('deleted_at')->where('payment_status', 'pending')->count(),
            'paid' => Order::whereNull('deleted_at')->where('payment_status', 'paid')->count(),
            'failed' => Order::whereNull('deleted_at')->where('payment_status', 'failed')->count(),
            'refunded' => Order::whereNull('deleted_at')->where('payment_status', 'refunded')->count(),
        ];
        
        // Order Status Statistics
        $orderStats = [
            'pending' => Order::whereNull('deleted_at')->where('order_status', 'pending')->count(),
            'processing' => Order::whereNull('deleted_at')->where('order_status', 'processing')->count(),
            'shipped' => Order::whereNull('deleted_at')->where('order_status', 'shipped')->count(),
            'delivered' => Order::whereNull('deleted_at')->where('order_status', 'delivered')->count(),
            'cancelled' => Order::whereNull('deleted_at')->where('order_status', 'cancelled')->count(),
            'refunded' => Order::whereNull('deleted_at')->where('order_status', 'refunded')->count(),
        ];

        return Inertia::render('Sales', [
            'orders' => $orders->items(),
            'filters' => [
                'search' => $request->search ?? '',
                'status' => $request->status ?? 'all',
                'payment' => $request->payment ?? 'all',
            ],
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
            // Statistics data
            'statistics' => [
                'total_orders' => $totalOrders,
                'total_order_value' => $totalOrderValue, // নতুন
                'total_pending_amount' => $totalPendingAmount, // নতুন
                'total_revenue' => $totalRevenue,
                'paid_total' => $paidTotal,
                'refunded_total' => $refundedTotal,
                'payment_stats' => $paymentStats,
                'order_stats' => $orderStats,
            ]
        ]);
    }

    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'order_status' => 'required|string|in:pending,processing,shipped,delivered,cancelled,refunded',
            'payment_status' => 'required|string|in:pending,paid,failed,refunded',
            'payment_method' => 'nullable|string',
            'bkash_transaction_id' => 'nullable|string',
            'shipping' => 'nullable|numeric|min:0',
            'total' => 'nullable|numeric|min:0',
        ]);

        // Store old statuses before update
        $oldOrderStatus = $order->order_status;
        $oldPaymentStatus = $order->payment_status;

        // Update order
        $order->update($validated);

        // Send email notification if requested
        if ($request->has('send_email') && $request->send_email) {
            $notificationType = $request->notification_type ?? 'order_update';
            
            try {
                // Send email based on notification type
                if ($notificationType === 'order_status') {
                    Mail::to($order->email)->send(new OrderStatusUpdated($order, $oldOrderStatus));
                } elseif ($notificationType === 'payment_status') {
                    Mail::to($order->email)->send(new PaymentStatusUpdated($order, $oldPaymentStatus));
                } else {
                    Mail::to($order->email)->send(new OrderUpdated($order, $oldOrderStatus, $oldPaymentStatus));
                }
            } catch (\Exception $e) {
                \Log::error('Failed to send order update email: ' . $e->getMessage());
            }
        }

        return redirect()->back()->with('success', 'Order updated successfully!');
    }

    // Soft delete - শুধু deleted_at সেট করবে
    public function destroy(Order $order)
    {
        // Check if order can be deleted (only delivered or cancelled)
        if (!in_array($order->order_status, ['delivered', 'cancelled'])) {
            return redirect()->back()->with('error', 'Only delivered or cancelled orders can be deleted.');
        }
        
        $order->delete();

        return redirect()->back()->with('success', 'Order moved to trash successfully!');
    }

    // Force delete - permanent delete
    public function forceDestroy($id)
    {
        $order = Order::withTrashed()->findOrFail($id);
        
        // Check if order can be permanently deleted (only delivered or cancelled)
        if (!in_array($order->order_status, ['delivered', 'cancelled'])) {
            return redirect()->back()->with('error', 'Only delivered or cancelled orders can be permanently deleted.');
        }
        
        $order->forceDelete();

        return redirect()->back()->with('success', 'Order permanently deleted successfully!');
    }

    // Restore soft deleted order
    public function restore($id)
    {
        $order = Order::withTrashed()->findOrFail($id);
        $order->restore();
        
        return redirect()->back()->with('success', 'Order restored successfully!');
    }
}