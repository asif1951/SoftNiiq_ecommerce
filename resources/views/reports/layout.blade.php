<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $settings['store_name'] ?? 'Store' }} - {{ $reportTitle ?? 'Report' }}</title>
    <style>
        @page {
            margin: 20mm;
            size: A4 portrait;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 12px;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
            background: #fff;
        }

        .print-header {
            border-bottom: 3px double #333;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .print-header .header-content {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .print-header .logo-area {
            flex-shrink: 0;
        }

        .print-header .logo-area img {
            max-height: 70px;
            max-width: 150px;
            object-fit: contain;
        }

        .print-header .store-info {
            flex: 1;
        }

        .print-header .store-name {
            font-size: 24px;
            font-weight: 700;
            color: #1a1a1a;
            margin: 0 0 2px 0;
        }

        .print-header .store-tagline {
            font-size: 13px;
            color: #666;
            margin: 0 0 5px 0;
            font-style: italic;
        }

        .print-header .store-details {
            font-size: 11px;
            color: #555;
        }

        .print-header .store-details span {
            margin-right: 15px;
        }

        .report-title-area {
            text-align: center;
            margin: 20px 0;
        }

        .report-title-area h1 {
            font-size: 20px;
            font-weight: 700;
            color: #1a1a1a;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .report-title-area .report-subtitle {
            color: #888;
            font-size: 12px;
            margin-top: 3px;
        }

        .divider {
            border: none;
            border-top: 2px dashed #ccc;
            margin: 15px 0;
        }

        .report-meta {
            background: #f8f9fa;
            padding: 12px 15px;
            margin: 15px 0 20px 0;
            border-radius: 4px;
            font-size: 11px;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            border: 1px solid #e9ecef;
        }

        .report-meta .meta-item {
            margin-right: 20px;
        }

        .report-meta .meta-item strong {
            color: #333;
            font-weight: 600;
        }

        .report-meta .meta-item span {
            color: #555;
        }

        .summary-section {
            margin: 15px 0 20px 0;
        }

        .summary-section .summary-title {
            font-size: 14px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 10px;
        }

        .summary-item {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 4px;
            padding: 8px 12px;
            text-align: center;
        }

        .summary-item .label {
            font-size: 10px;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .summary-item .value {
            font-size: 16px;
            font-weight: 700;
            margin-top: 2px;
        }

        .summary-item .value.blue { color: #2563eb; }
        .summary-item .value.yellow { color: #ca8a04; }
        .summary-item .value.green { color: #16a34a; }
        .summary-item .value.purple { color: #9333ea; }
        .summary-item .value.red { color: #dc2626; }
        .summary-item .value.orange { color: #ea580c; }

        .summary-item.highlight {
            background: #f0fdf4;
            border-color: #22c55e;
        }

        .summary-item.highlight .value {
            color: #16a34a;
        }

        .table-container {
            margin: 15px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }

        thead {
            display: table-header-group;
        }

        tfoot {
            display: table-footer-group;
        }

        thead th {
            background: #1a1a2e;
            color: #fff;
            padding: 8px 10px;
            text-align: left;
            font-weight: 600;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 1px solid #1a1a2e;
        }

        thead th.text-right {
            text-align: right;
        }

        tbody td {
            padding: 6px 10px;
            border: 1px solid #ddd;
            vertical-align: middle;
        }

        tbody td.text-right {
            text-align: right;
        }

        tbody tr:nth-child(even) {
            background: #fafafa;
        }

        .status-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .status-badge.pending { background: #fef3c7; color: #92400e; }
        .status-badge.processing { background: #dbeafe; color: #1e40af; }
        .status-badge.shipped { background: #ede9fe; color: #5b21b6; }
        .status-badge.delivered { background: #dcfce7; color: #166534; }
        .status-badge.completed { background: #dcfce7; color: #166534; }
        .status-badge.cancelled { background: #fee2e2; color: #991b1b; }
        .status-badge.returned { background: #ffedd5; color: #9a3412; }

        .payment-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 600;
            text-transform: capitalize;
        }

        .payment-badge.paid { background: #dcfce7; color: #166534; }
        .payment-badge.pending { background: #fef3c7; color: #92400e; }
        .payment-badge.failed { background: #fee2e2; color: #991b1b; }
        .payment-badge.refunded { background: #ffedd5; color: #9a3412; }

        .amount {
            font-weight: 600;
            white-space: nowrap;
        }

        .print-footer {
            border-top: 1px solid #ddd;
            padding-top: 12px;
            margin-top: 20px;
            font-size: 10px;
            color: #888;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .print-footer .footer-left strong {
            color: #555;
        }

        .print-footer .page-number {
            font-weight: 600;
            color: #555;
        }

        .no-data {
            text-align: center;
            padding: 40px 0;
            color: #999;
        }

        .no-data .icon {
            font-size: 36px;
            display: block;
            margin-bottom: 10px;
        }

        .no-data .message {
            font-size: 14px;
        }

        /* Print Button - Hide in print */
        .no-print {
            display: none !important;
        }

        @media print {
            body { margin: 0; padding: 0; }
            .no-print { display: none !important; }
            .print-header .logo-area img { max-height: 60px; }
            .summary-grid { grid-template-columns: repeat(4, 1fr); }
        }

        @media screen and (max-width: 768px) {
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .report-meta {
                flex-direction: column;
                gap: 5px;
            }
            .print-header .header-content {
                flex-direction: column;
                text-align: center;
            }
            .print-header .store-details span {
                display: block;
                margin: 2px 0;
            }
        }
    </style>
</head>
<body>

    <!-- HEADER -->
    <div class="print-header">
        <div class="header-content">
            <div class="logo-area">
                @if(!empty($settings['store_logo']))
                    <img src="{{ asset('storage/'.$settings['store_logo']) }}" alt="{{ $settings['store_name'] ?? 'Logo' }}">
                @else
                    <div style="width:70px;height:70px;background:#f0f0f0;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:30px;font-weight:bold;color:#ccc;">📦</div>
                @endif
            </div>
            <div class="store-info">
                <h1 class="store-name">{{ $settings['store_name'] ?? 'My Store' }}</h1>
                @if(!empty($settings['store_tagline']))
                    <p class="store-tagline">{{ $settings['store_tagline'] }}</p>
                @endif
                <div class="store-details">
                    @if(!empty($settings['store_address']))
                        <span>📍 {{ $settings['store_address'] }}</span>
                    @endif
                    @if(!empty($settings['store_phone']))
                        <span>📞 {{ $settings['store_phone'] }}</span>
                    @endif
                    @if(!empty($settings['store_email']))
                        <span>✉️ {{ $settings['store_email'] }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- REPORT TITLE -->
    <div class="report-title-area">
        <h1>{{ $reportTitle ?? 'Report' }}</h1>
        @if(!empty($reportSubtitle))
            <div class="report-subtitle">{{ $reportSubtitle }}</div>
        @endif
    </div>

    <hr class="divider">

    <!-- REPORT META -->
    <div class="report-meta">
        <div class="meta-item">
            <strong>📅 Report Period:</strong>
            <span>{{ $fromDate ?? 'N/A' }} - {{ $toDate ?? 'N/A' }}</span>
        </div>
        <div class="meta-item">
            <strong>🕐 Generated On:</strong>
            <span>{{ now()->format('d M Y, h:i A') }}</span>
        </div>
        <div class="meta-item">
            <strong>👤 Generated By:</strong>
            <span>{{ auth()->user()->name ?? 'System' }}</span>
        </div>
        @if(!empty($extraMeta))
            @foreach($extraMeta as $key => $value)
                <div class="meta-item">
                    <strong>{{ $key }}:</strong>
                    <span>{{ $value }}</span>
                </div>
            @endforeach
        @endif
    </div>

    <!-- MAIN CONTENT -->
    @yield('content')

    <!-- FOOTER -->
    <div class="print-footer">
        <div class="footer-left">
            Generated by <strong>{{ $settings['store_name'] ?? 'Store' }}</strong> Admin Panel
        </div>
        <div class="page-number"></div>
    </div>

    <!-- ===== PRINT SCRIPT ===== -->
    <script>
        (function() {
            'use strict';

            // Function to set page numbers
            function setPageNumbers() {
                var pageNumbers = document.querySelectorAll('.page-number');
                var pageCount = 1;
                pageNumbers.forEach(function(el) {
                    el.textContent = 'Page ' + pageCount;
                    pageCount++;
                });
            }

            // Function to start printing
            function startPrint() {
                setTimeout(function() {
                    window.print();
                }, 500);
            }

            // Wait for page to load
            window.addEventListener('load', function() {
                // Set page numbers
                setPageNumbers();

                // Check if logo exists and is loaded
                var logo = document.querySelector('.logo-area img');

                if (logo) {
                    // If logo already loaded
                    if (logo.complete) {
                        startPrint();
                    } else {
                        // Wait for logo to load
                        logo.onload = startPrint;
                        logo.onerror = startPrint; // Even if error, print
                    }
                } else {
                    // No logo, print directly
                    startPrint();
                }
            });

            // Close window after printing
            window.addEventListener('afterprint', function() {
                // Uncomment if you want to auto-close after print
                // window.close();
            });

        })();
    </script>
</body>
</html>