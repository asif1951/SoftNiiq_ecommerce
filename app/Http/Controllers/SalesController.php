<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Mail\OrderStatusUpdated;
use App\Mail\PaymentStatusUpdated;
use App\Mail\OrderUpdated;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class SalesController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::query()->withTrashed(); // সব অর্ডার দেখাবে (soft deleted সহ)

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

        // Trashed filter
        if ($request->filled('trashed')) {
            switch ($request->trashed) {
                case 'active':
                    $query->whereNull('deleted_at');
                    break;
                case 'trashed':
                    $query->onlyTrashed();
                    break;
                case 'all':
                default:
                    // withTrashed() already called, so show all
                    break;
            }
        }

        // Pagination
        $perPage = $request->input('per_page', 10);
        $orders = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return Inertia::render('Sales', [
            'orders' => $orders->items(),
            'filters' => [
                'search' => $request->search ?? '',
                'status' => $request->status ?? 'all',
                'payment' => $request->payment ?? 'all',
                'trashed' => $request->trashed ?? 'all',
            ],
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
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
                // Log error but don't fail the request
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