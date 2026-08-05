@extends('reports.layout')

@section('content')
    <!-- SUMMARY SECTION -->
    <div class="summary-section">
        <div class="summary-title">📊 Sales Summary</div>
        <div class="summary-grid">
            <div class="summary-item highlight">
                <div class="label">💰 Total Revenue</div>
                <div class="value">৳{{ number_format($totalRevenue ?? 0, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">📦 Total Orders</div>
                <div class="value blue">{{ $totalOrders ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">📊 Average Order</div>
                <div class="value purple">৳{{ number_format($averageOrder ?? 0, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">📈 Net Revenue</div>
                <div class="value green">৳{{ number_format($netRevenue ?? 0, 2) }}</div>
            </div>
        </div>
    </div>

    <hr class="divider">

    <!-- CHART DATA - Simple Table -->
    <div class="table-container" style="margin-bottom:15px;">
        <div style="font-weight:700;font-size:13px;margin-bottom:8px;">📈 Sales Overview</div>
        <table style="width:60%;">
            <thead>
                <tr>
                    <th style="text-align:left;">Period</th>
                    <th style="text-align:right;">Sales (৳)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($chartData ?? [] as $item)
                    <tr>
                        <td>{{ $item['label'] ?? 'N/A' }}</td>
                        <td class="text-right">৳{{ number_format($item['sales'] ?? 0, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="2" class="text-center">No chart data available</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <hr class="divider">

    <!-- ORDERS TABLE -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th style="width:12%;">Order ID</th>
                    <th style="width:18%;">Customer</th>
                    <th style="width:8%;text-align:center;">Items</th>
                    <th style="width:14%;">Payment</th>
                    <th style="width:14%;">Status</th>
                    <th style="width:14%;text-align:right;">Total</th>
                    <th style="width:20%;">Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders ?? [] as $order)
                    <tr>
                        <td>
                            <strong>{{ $order->id ?? 'N/A' }}</strong>
                            @if(!empty($order->deleted_at))
                                <span style="color:#dc2626;font-size:8px;margin-left:4px;">🗑️</span>
                            @endif
                        </td>
                        <td>
                            <div>{{ $order->customer ?? 'Guest' }}</div>
                            <div style="font-size:9px;color:#888;">{{ $order->email ?? 'N/A' }}</div>
                        </td>
                        <td class="text-center">{{ $order->items ?? 0 }}</td>
                        <td>{{ $order->payment_method ?? 'Cash' }}</td>
                        <td>
                            <span class="status-badge {{ strtolower($order->status ?? 'pending') }}">
                                {{ ucfirst($order->status ?? 'Pending') }}
                            </span>
                        </td>
                        <td class="text-right">৳{{ number_format($order->amount ?? 0, 2) }}</td>
                        <td>{{ \Carbon\Carbon::parse($order->date ?? now())->format('d M Y, h:i A') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="no-data">
                                <span class="icon">📭</span>
                                <div class="message">No orders found.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background:#f8f9fa;font-weight:700;">
                    <td colspan="5" style="text-align:right;border:1px solid #ddd;padding:8px;">
                        Total Orders : {{ $totalOrders ?? 0 }}
                    </td>
                    <td style="text-align:right;border:1px solid #ddd;padding:8px;color:#16a34a;font-size:13px;">
                        ৳{{ number_format($totalRevenue ?? 0, 2) }}
                    </td>
                    <td style="border:1px solid #ddd;padding:8px;"></td>
                </tr>
            </tfoot>
        </table>
    </div>
@endsection

<!-- ===== PRINT SCRIPT ===== -->
<script>
    (function() {
        'use strict';

        function setPageNumbers() {
            var pageNumbers = document.querySelectorAll('.page-number');
            var pageCount = 1;
            pageNumbers.forEach(function(el) {
                el.textContent = 'Page ' + pageCount;
                pageCount++;
            });
        }

        function showPrintDialog() {
            document.body.style.opacity = '0';
            document.body.style.visibility = 'hidden';
            document.body.style.height = '0';
            document.body.style.overflow = 'hidden';
            
            setTimeout(function() {
                window.print();
            }, 300);
        }

        window.addEventListener('load', function() {
            setPageNumbers();
            showPrintDialog();
        });

        window.addEventListener('afterprint', function() {
            window.close();
        });

    })();
</script>

<style>
    body {
        margin: 0;
        padding: 0;
        background: #ffffff;
        opacity: 0;
        visibility: hidden;
        height: 0;
        overflow: hidden;
    }
    
    @media print {
        body {
            opacity: 1 !important;
            visibility: visible !important;
            height: auto !important;
            overflow: visible !important;
        }
    }
</style>