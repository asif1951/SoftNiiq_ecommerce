<!DOCTYPE html>
<html>
<head>
    <title>Order Updated</title>
    <style>
        /* Base styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f3f4f6;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .container {
            max-width: 600px;
            width: 100%;
            margin: 0 auto;
            padding: 0;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        /* Header */
        .header {
            background: #2563EB;
            color: white;
            padding: 24px 20px;
            text-align: center;
        }
        .header h1 {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: -0.3px;
            word-break: break-word;
        }

        /* Content */
        .content {
            background: #f9fafb;
            padding: 28px 24px;
        }
        .content p {
            margin-bottom: 16px;
            font-size: 16px;
        }

        /* Order card */
        .order-card {
            background: white;
            padding: 18px 16px;
            border-radius: 12px;
            margin: 20px 0 24px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
            border: 1px solid #e5e7eb;
        }

        /* Grid layout */
        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px 20px;
            margin: 6px 0 2px;
        }
        .grid-item {
            background: white;
            padding: 6px 0;
            border-radius: 6px;
        }
        .grid-item label {
            font-weight: 700;
            font-size: 12px;
            color: #6b7280;
            display: block;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .grid-item p {
            margin: 4px 0 0;
            font-size: 15px;
            font-weight: 600;
            color: #1f2937;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px 6px;
        }
        .grid-item p strong {
            font-weight: 700;
        }

        /* Status chips */
        .chip {
            display: inline-block;
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }
        .chip-old {
            background: #f3f4f6;
            color: #6b7280;
        }
        .chip-new {
            background: #10b981;
            color: white;
        }
        .chip-arrow {
            margin: 0 2px;
            color: #9ca3af;
            font-weight: 400;
        }

        /* Footer */
        hr {
            border: 0;
            border-top: 1px solid #e5e7eb;
            margin: 24px 0 16px;
        }
        .footer-note {
            font-size: 12px;
            color: #6b7280;
            text-align: center;
        }

        /* ===== RESPONSIVE ===== */

        /* Tablets & small laptops */
        @media (max-width: 768px) {
            body {
                padding: 16px;
            }
            .container {
                border-radius: 10px;
            }
            .header {
                padding: 20px 16px;
            }
            .header h1 {
                font-size: 22px;
            }
            .content {
                padding: 24px 18px;
            }
            .content p {
                font-size: 15px;
            }
            .grid {
                gap: 12px 16px;
            }
            .grid-item p {
                font-size: 14px;
            }
            .chip {
                font-size: 11px;
                padding: 2px 10px;
            }
        }

        /* Mobile devices */
        @media (max-width: 480px) {
            body {
                padding: 10px;
                background: #f9fafb;
            }
            .container {
                border-radius: 8px;
                box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            }
            .header {
                padding: 18px 12px;
            }
            .header h1 {
                font-size: 20px;
            }
            .content {
                padding: 20px 14px;
            }
            .content p {
                font-size: 14px;
                margin-bottom: 12px;
            }

            .order-card {
                padding: 14px 12px;
                margin: 16px 0 18px;
                border-radius: 10px;
            }

            /* Grid becomes single column on small screens */
            .grid {
                grid-template-columns: 1fr;
                gap: 10px 0;
            }
            .grid-item {
                padding: 4px 0;
                border-bottom: 1px solid #f3f4f6;
            }
            .grid-item:last-child {
                border-bottom: none;
            }
            .grid-item label {
                font-size: 11px;
            }
            .grid-item p {
                font-size: 14px;
                margin-top: 2px;
                gap: 4px 6px;
            }
            .chip {
                font-size: 11px;
                padding: 2px 10px;
            }
            .chip-arrow {
                margin: 0 2px;
            }

            .footer-note {
                font-size: 11px;
            }
            hr {
                margin: 18px 0 12px;
            }
        }

        /* Very small screens */
        @media (max-width: 360px) {
            .header h1 {
                font-size: 18px;
            }
            .content {
                padding: 16px 10px;
            }
            .content p {
                font-size: 13px;
            }
            .grid-item p {
                font-size: 13px;
                flex-wrap: wrap;
            }
            .chip {
                font-size: 10px;
                padding: 1px 8px;
            }
            .order-card {
                padding: 12px 10px;
            }
        }

        /* Landscape phones */
        @media (max-width: 600px) and (orientation: landscape) {
            .container {
                max-width: 480px;
            }
            .header h1 {
                font-size: 20px;
            }
            .content {
                padding: 20px 16px;
            }
            .grid {
                grid-template-columns: 1fr 1fr;
                gap: 8px 14px;
            }
        }

        /* Large screens */
        @media (min-width: 1200px) {
            .container {
                max-width: 640px;
            }
            .header h1 {
                font-size: 28px;
            }
            .content {
                padding: 36px 32px;
            }
            .content p {
                font-size: 17px;
            }
            .grid-item p {
                font-size: 16px;
            }
            .chip {
                font-size: 13px;
                padding: 3px 14px;
            }
        }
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
            
            <div class="order-card">
                <div class="grid">
                    <div class="grid-item">
                        <label>Order #</label>
                        <p><strong>{{ $order->order_number }}</strong></p>
                    </div>
                    <div class="grid-item">
                        <label>Total</label>
                        <p><strong>BDT {{ number_format($order->total, 2) }}</strong></p>
                    </div>
                    <div class="grid-item">
                        <label>Order Status</label>
                        <p>
                            <span class="chip chip-old">{{ ucfirst($oldOrderStatus) }}</span>
                            <span class="chip-arrow">→</span>
                            <span class="chip chip-new">{{ ucfirst($order->order_status) }}</span>
                        </p>
                    </div>
                    <div class="grid-item">
                        <label>Payment Status</label>
                        <p>
                            <span class="chip chip-old">{{ ucfirst($oldPaymentStatus) }}</span>
                            <span class="chip-arrow">→</span>
                            <span class="chip chip-new">{{ ucfirst($order->payment_status) }}</span>
                        </p>
                    </div>
                </div>
            </div>
            
            <p>You can view your order details by logging into your account.</p>
            
            <p>Thank you for shopping with us!</p>
            
            <hr>
            <p class="footer-note">
                This is an automated message. Please do not reply to this email.
            </p>
        </div>
    </div>
</body>
</html>