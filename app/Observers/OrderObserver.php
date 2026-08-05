<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\Product;

class OrderObserver
{
    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        $this->updateProductSales($order);
    }

    /**
     * Handle the Order "updated" event.
     */
    public function updated(Order $order): void
    {
        // অর্ডার স্ট্যাটাস 'delivered' বা 'completed' হলে আপডেট করুন
        if ($order->wasChanged('order_status') && 
            in_array($order->order_status, ['delivered', 'completed', 'shipped'])) {
            $this->updateProductSales($order);
        }
    }

    /**
     * Update product sold count and revenue from order items
     */
    private function updateProductSales(Order $order): void
    {
        if (!$order->items) {
            return;
        }

        $items = is_string($order->items) ? json_decode($order->items, true) : $order->items;
        
        if (!is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            $productId = $item['id'] ?? $item['product_id'] ?? null;
            $quantity = $item['qty'] ?? $item['quantity'] ?? 1;
            $price = $item['price'] ?? 0;

            if ($productId) {
                $product = Product::find($productId);
                if ($product) {
                    $product->sold_count += (int) $quantity;
                    $product->revenue += (float) $price * (int) $quantity;
                    $product->save();
                }
            }
        }
    }
}