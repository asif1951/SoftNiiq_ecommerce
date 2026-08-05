@extends('reports.layout')

@section('content')
    <!-- SUMMARY SECTION -->
    <div class="summary-section">
        <div class="summary-title">📊 Summary</div>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="label">Total Orders</div>
                <div class="value blue">{{ $totalOrders ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🟡 Pending</div>
                <div class="value yellow">{{ $pending ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🔵 Processing</div>
                <div class="value blue">{{ $processing ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🟣 Shipped</div>
                <div class="value purple">{{ $shipped ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🟢 Delivered</div>
                <div class="value green">{{ $delivered ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🔴 Cancelled</div>
                <div class="value red">{{ $cancelled ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🔄 Returned</div>
                <div class="value orange">{{ $returned ?? 0 }}</div>
            </div>
            <div class="summary-item highlight">
                <div class="label">💰 Total Revenue</div>
                <div class="value">৳{{ number_format($totalRevenue ?? 0, 2) }}</div>
            </div>
        </div>
    </div>

    <hr class="divider">

    <!-- ORDERS TABLE -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th style="width:12%;">Order ID</th>
                    <th style="width:18%;">Customer</th>
                    <th style="width:12%;">Date</th>
                    <th style="width:14%;">Payment</th>
                    <th style="width:14%;">Payment Status</th>
                    <th style="width:14%;">Status</th>
                    <th style="width:16%;text-align:right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders ?? [] as $order)
                    <tr>
                        <td><strong>{{ $order->order_number ?? '#ORD-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT) }}</strong></td>
                        <td>{{ $order->full_name ?? $order->customer_name ?? 'Guest' }}</td>
                        <td>{{ \Carbon\Carbon::parse($order->created_at ?? $order->date ?? now())->format('d M Y') }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $order->payment_method ?? 'Cash')) }}</td>
                        <td>
                            <span class="payment-badge {{ strtolower($order->payment_status ?? 'pending') }}">
                                {{ ucfirst($order->payment_status ?? 'Pending') }}
                            </span>
                        </td>
                        <td>
                            <span class="status-badge {{ strtolower($order->order_status ?? $order->status ?? 'pending') }}">
                                {{ ucfirst($order->order_status ?? $order->status ?? 'Pending') }}
                            </span>
                        </td>
                        <td class="text-right amount">৳{{ number_format($order->total ?? $order->total_amount ?? 0, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="no-data">
                                <span class="icon">📭</span>
                                <div class="message">No orders found for the selected period.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background:#f8f9fa;font-weight:700;">
                    <td colspan="6" style="text-align:right;border:1px solid #ddd;padding:8px;">
                        Grand Total Orders : {{ $totalOrders ?? 0 }}
                    </td>
                    <td style="text-align:right;border:1px solid #ddd;padding:8px;color:#16a34a;font-size:13px;">
                        ৳{{ number_format($totalRevenue ?? 0, 2) }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
@endsection

<!-- ===== PRINT SCRIPT - NORMAL WINDOW, ONLY PRINT ===== -->
<script>
    (function() {
        'use strict';

        // Set page numbers
        function setPageNumbers() {
            var pageNumbers = document.querySelectorAll('.page-number');
            var pageCount = 1;
            pageNumbers.forEach(function(el) {
                el.textContent = 'Page ' + pageCount;
                pageCount++;
            });
        }

        // Function to hide content and show print dialog
        function showPrintDialog() {
            // Hide the page content
            document.body.style.opacity = '0';
            document.body.style.visibility = 'hidden';
            document.body.style.height = '0';
            document.body.style.overflow = 'hidden';
            
            // Small delay then trigger print
            setTimeout(function() {
                window.print();
            }, 300);
        }

        // Run when page loads
        window.addEventListener('load', function() {
            setPageNumbers();
            showPrintDialog();
        });

        // Close popup after printing
        window.addEventListener('afterprint', function() {
            window.close();
        });

        // If user cancels print dialog
        var isPrinting = false;
        window.addEventListener('beforeprint', function() {
            isPrinting = true;
        });

        window.addEventListener('focus', function() {
            setTimeout(function() {
                if (!window.matchMedia('print').matches && !isPrinting) {
                    window.close();
                }
            }, 500);
        });

    })();
</script>

<style>
    /* Hide body content - only print will show */
    body {
        margin: 0;
        padding: 0;
        background: #ffffff;
        opacity: 0;
        visibility: hidden;
        height: 0;
        overflow: hidden;
        transition: none;
    }
    
    /* Show only when printing */
    @media print {
        body {
            opacity: 1 !important;
            visibility: visible !important;
            height: auto !important;
            overflow: visible !important;
            background: #ffffff !important;
        }
        
        .no-print {
            display: none !important;
        }
        
        /* Ensure print layout is perfect */
        .print-header,
        .report-title-area,
        .report-meta,
        .summary-section,
        .table-container,
        .print-footer {
            opacity: 1 !important;
            visibility: visible !important;
        }
    }
</style>