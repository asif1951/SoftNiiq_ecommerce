<!DOCTYPE html>
<html>
<head>
    <title>Order Updated</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #2563EB; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
        .content { background: #f9fafb; padding: 30px; border-radius: 0 0 8px 8px; }
        .status-badge { display: inline-block; padding: 5px 15px; border-radius: 20px; font-weight: bold; }
        .status-old { background: #f3f4f6; color: #6b7280; }
        .status-new { background: #10b981; color: white; }
        .arrow { font-size: 20px; margin: 0 10px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin: 15px 0; }
        .grid-item { background: white; padding: 10px; border-radius: 6px; }
        .grid-item label { font-weight: bold; font-size: 12px; color: #6b7280; display: block; }
        .grid-item p { margin: 5px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Order Updated</h1>
        </div>
        <div class="content">
            <p>Dear {{ $order->full_name }},</p>
            
            <p>Your order has been updated.</p>
            
            <div style="background: white; padding: 15px; border-radius: 8px; margin: 20px 0;">
                <div class="grid">
                    <div class="grid-item">
                        <label>Order #</label>
                        <p><strong>{{ $order->order_number }}</strong></p>
                    </div>
                    <div class="grid-item">
                        <label>Total</label>
                        <p><strong>৳{{ number_format($order->total, 2) }}</strong></p>
                    </div>
                    <div class="grid-item">
                        <label>Order Status</label>
                        <p>
                            <span style="background: #f3f4f6; padding: 2px 10px; border-radius: 12px; font-size: 12px;">{{ ucfirst($oldOrderStatus) }}</span>
                            <span style="margin: 0 5px;">→</span>
                            <span style="background: #10b981; color: white; padding: 2px 10px; border-radius: 12px; font-size: 12px;">{{ ucfirst($order->order_status) }}</span>
                        </p>
                    </div>
                    <div class="grid-item">
                        <label>Payment Status</label>
                        <p>
                            <span style="background: #f3f4f6; padding: 2px 10px; border-radius: 12px; font-size: 12px;">{{ ucfirst($oldPaymentStatus) }}</span>
                            <span style="margin: 0 5px;">→</span>
                            <span style="background: #10b981; color: white; padding: 2px 10px; border-radius: 12px; font-size: 12px;">{{ ucfirst($order->payment_status) }}</span>
                        </p>
                    </div>
                </div>
            </div>
            
            <p>You can view your order details by logging into your account.</p>
            
            <p>Thank you for shopping with us!</p>
            
            <hr>
            <p style="font-size: 12px; color: #6b7280;">
                This is an automated message. Please do not reply to this email.
            </p>
        </div>
    </div>
</body>
</html>