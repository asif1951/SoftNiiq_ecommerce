<!DOCTYPE html>
<html>
<head>
    <title>Payment Status Updated</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #059669; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
        .content { background: #f9fafb; padding: 30px; border-radius: 0 0 8px 8px; }
        .status-badge { display: inline-block; padding: 5px 15px; border-radius: 20px; font-weight: bold; }
        .status-old { background: #f3f4f6; color: #6b7280; }
        .status-new { background: #10b981; color: white; }
        .status-new.pending { background: #f59e0b; color: white; }
        .status-new.failed { background: #ef4444; color: white; }
        .arrow { font-size: 20px; margin: 0 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Payment Status Updated</h1>
        </div>
        <div class="content">
            <p>Dear {{ $order->full_name }},</p>
            
            <p>Your payment status has been updated.</p>
            
            <div style="text-align: center; padding: 20px 0;">
                <span class="status-badge status-old">{{ ucfirst($oldStatus) }}</span>
                <span class="arrow">→</span>
                <span class="status-badge status-new">{{ ucfirst($order->payment_status) }}</span>
            </div>
            
            <div style="background: white; padding: 15px; border-radius: 8px; margin: 20px 0;">
                <p><strong>Order #:</strong> {{ $order->order_number }}</p>
                <p><strong>Total:</strong> ৳{{ number_format($order->total, 2) }}</p>
                <p><strong>Order Status:</strong> {{ ucfirst($order->order_status) }}</p>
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