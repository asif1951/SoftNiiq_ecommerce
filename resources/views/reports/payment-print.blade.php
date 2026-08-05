@extends('reports.layout')

@section('content')
    <!-- SUMMARY SECTION -->
    <div class="summary-section">
        <div class="summary-title">💳 Payment Summary</div>
        <div class="summary-grid">
            <div class="summary-item highlight">
                <div class="label">💰 Total Revenue</div>
                <div class="value">৳{{ number_format($totalRevenue ?? 0, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">✅ Paid Amount</div>
                <div class="value green">৳{{ number_format($totalPaid ?? 0, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">⏳ Pending Amount</div>
                <div class="value yellow">৳{{ number_format($pendingPayment ?? 0, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">💵 COD Orders</div>
                <div class="value blue">{{ $codOrders ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🌐 Online Payments</div>
                <div class="value purple">{{ $onlinePayments ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">❌ Failed Payments</div>
                <div class="value red">{{ $failedPayments ?? 0 }}</div>
            </div>
        </div>
    </div>

    <hr class="divider">

    <!-- PAYMENT TABLE -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th style="width:10%;">Invoice</th>
                    <th style="width:12%;">Order ID</th>
                    <th style="width:15%;">Customer</th>
                    <th style="width:12%;">Method</th>
                    <th style="width:12%;">Transaction ID</th>
                    <th style="width:12%;text-align:right;">Amount</th>
                    <th style="width:12%;">Status</th>
                    <th style="width:15%;">Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments ?? [] as $payment)
                    <tr>
                        <td><strong>{{ $payment->invoice ?? 'N/A' }}</strong></td>
                        <td>{{ $payment->order_id ?? 'N/A' }}</td>
                        <td>{{ $payment->customer ?? 'Guest' }}</td>
                        <td>
                            {{ $payment->method_label ?? $payment->method ?? 'Cash' }}
                        </td>
                        <td>{{ $payment->transaction_id ?? '—' }}</td>
                        <td class="text-right">৳{{ number_format($payment->amount ?? 0, 2) }}</td>
                        <td>
                            <span class="payment-badge {{ strtolower($payment->status ?? 'pending') }}">
                                {{ ucfirst($payment->status ?? 'Pending') }}
                            </span>
                        </td>
                        <td>{{ \Carbon\Carbon::parse($payment->date ?? now())->format('d M Y, h:i A') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="no-data">
                                <span class="icon">📭</span>
                                <div class="message">No payments found.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background:#f8f9fa;font-weight:700;">
                    <td colspan="5" style="text-align:right;border:1px solid #ddd;padding:8px;">
                        Total Payments : {{ $payments ? count($payments) : 0 }}
                    </td>
                    <td style="text-align:right;border:1px solid #ddd;padding:8px;color:#16a34a;font-size:13px;">
                        ৳{{ number_format($totalRevenue ?? 0, 2) }}
                    </td>
                    <td colspan="2" style="border:1px solid #ddd;padding:8px;"></td>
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