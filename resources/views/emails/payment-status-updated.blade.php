<!DOCTYPE html>
<html>
<head>
    <title>Payment Status Updated</title>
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
            background: #059669;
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

        /* Status badge row */
        .status-row {
            text-align: center;
            padding: 16px 0 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 8px 12px;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 18px;
            border-radius: 30px;
            font-weight: 700;
            font-size: 15px;
            letter-spacing: 0.3px;
            white-space: nowrap;
        }
        .status-old {
            background: #f3f4f6;
            color: #6b7280;
        }
        .status-new {
            background: #10b981;
            color: white;
        }
        .status-new.pending {
            background: #f59e0b;
            color: white;
        }
        .status-new.failed {
            background: #ef4444;
            color: white;
        }
        .arrow {
            font-size: 22px;
            margin: 0 2px;
            color: #6b7280;
            line-height: 1;
        }

        /* Order details card */
        .order-card {
            background: white;
            padding: 18px 20px;
            border-radius: 12px;
            margin: 20px 0 24px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
            border: 1px solid #e5e7eb;
        }
        .order-card p {
            margin-bottom: 8px;
            font-size: 15px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            padding: 4px 0;
            border-bottom: 1px dashed #f0f0f0;
        }
        .order-card p:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        .order-card strong {
            font-weight: 600;
            color: #1f2937;
        }
        .order-card span {
            color: #374151;
        }

        /* Footer */
        hr {
            border: 0;
            border-top: 1px solid #e5e7eb;
            margin: 24px 0 16px;
        }
        .footer-note {
            font-size: 13px;
            color: #6b7280;
            text-align: center;
        }

        /* ===== RESPONSIVE BREAKPOINTS ===== */

        /* Tablets & small laptops (max-width: 768px) */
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
            .status-badge {
                font-size: 14px;
                padding: 5px 14px;
            }
            .arrow {
                font-size: 20px;
            }
            .order-card {
                padding: 16px;
            }
            .order-card p {
                font-size: 14px;
            }
            .footer-note {
                font-size: 12px;
            }
        }

        /* Mobile devices (max-width: 480px) */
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
            .status-row {
                padding: 10px 0 14px;
                gap: 6px 8px;
            }
            .status-badge {
                font-size: 13px;
                padding: 4px 12px;
                white-space: nowrap;
            }
            .arrow {
                font-size: 18px;
                margin: 0 0;
            }
            .order-card {
                padding: 14px 14px;
                margin: 16px 0 18px;
                border-radius: 10px;
            }
            .order-card p {
                font-size: 13px;
                flex-direction: column;
                align-items: flex-start;
                gap: 2px;
                padding: 6px 0;
                border-bottom: 1px solid #f3f4f6;
            }
            .order-card p:last-child {
                border-bottom: none;
            }
            .order-card strong {
                width: 100%;
            }
            .order-card span {
                width: 100%;
                font-weight: 500;
            }
            .footer-note {
                font-size: 11px;
                padding: 0 4px;
            }
            hr {
                margin: 18px 0 12px;
            }
        }

        /* Very small screens (max-width: 360px) */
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
            .status-badge {
                font-size: 11px;
                padding: 3px 10px;
            }
            .arrow {
                font-size: 16px;
            }
            .order-card p {
                font-size: 12px;
            }
            .order-card {
                padding: 12px 10px;
            }
        }

        /* Landscape phones & small tablets — keep readability */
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
        }

        /* Large screens (optional) */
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
            .status-badge {
                font-size: 17px;
                padding: 8px 24px;
            }
            .order-card p {
                font-size: 16px;
            }
        }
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
            
            <div class="status-row">
                <span class="status-badge status-old">{{ ucfirst($oldStatus) }}</span>
                <span class="arrow">→</span>
                <span class="status-badge status-new {{ $order->payment_status == 'pending' ? 'pending' : ($order->payment_status == 'failed' ? 'failed' : '') }}">{{ ucfirst($order->payment_status) }}</span>
            </div>
            
            <div class="order-card">
                <p><strong>Order #:</strong> <span>{{ $order->order_number }}</span></p>
                <p><strong>Total:</strong> <span>BDT {{ number_format($order->total, 2) }}</span></p>
                <p><strong>Order Status:</strong> <span>{{ ucfirst($order->order_status) }}</span></p>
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