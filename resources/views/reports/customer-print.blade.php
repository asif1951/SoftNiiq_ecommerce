@extends('reports.layout')

@section('content')
    <!-- SUMMARY SECTION -->
    <div class="summary-section">
        <div class="summary-title">👥 Customer Summary</div>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="label">Total Customers</div>
                <div class="value blue">{{ $totalCustomers ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🆕 New Customers</div>
                <div class="value blue">{{ $newCustomers ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🔄 Repeat Customers</div>
                <div class="value purple">{{ $repeatCustomers ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">⭐ Top Customers</div>
                <div class="value yellow">{{ $topCustomers ?? 0 }}</div>
            </div>
            <div class="summary-item highlight">
                <div class="label">💰 Total Spent</div>
                <div class="value">৳{{ number_format($totalSpent ?? 0, 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="label">📦 Total Orders</div>
                <div class="value blue">{{ $totalOrders ?? 0 }}</div>
            </div>
        </div>
    </div>

    <hr class="divider">

    <!-- CUSTOMER TABLE -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th style="width:15%;">Customer</th>
                    <th style="width:18%;">Email</th>
                    <th style="width:10%;">Type</th>
                    <th style="width:8%;text-align:center;">Orders</th>
                    <th style="width:12%;text-align:right;">Total Spent</th>
                    <th style="width:10%;text-align:right;">Avg. Order</th>
                    <th style="width:12%;">Last Order</th>
                    <th style="width:10%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers ?? [] as $customer)
                    <tr>
                        <td>
                            <strong>{{ $customer->name ?? 'Guest' }}</strong>
                            @if(($customer->is_top ?? false) || ($customer->spent ?? 0) > 1000)
                                <span class="status-badge" style="background:#fbbf24;color:#78350f;font-size:8px;padding:1px 6px;border-radius:10px;margin-left:4px;">⭐ Top</span>
                            @endif
                        </td>
                        <td>{{ $customer->email ?? 'N/A' }}</td>
                        <td>
                            @if(($customer->orders ?? 0) == 0)
                                <span class="status-badge" style="background:#dbeafe;color:#1e40af;">🆕 New</span>
                            @else
                                <span class="status-badge" style="background:#f3e8ff;color:#5b21b6;">🔄 Repeat</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $customer->orders ?? 0 }}</td>
                        <td class="text-right">৳{{ number_format($customer->spent ?? 0, 2) }}</td>
                        <td class="text-right">৳{{ number_format($customer->avg_order ?? 0, 2) }}</td>
                        <td>
                            @if($customer->last_order)
                                {{ \Carbon\Carbon::parse($customer->last_order)->format('d M Y') }}
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <span class="status-badge {{ strtolower($customer->status ?? 'active') === 'active' ? 'delivered' : 'cancelled' }}">
                                {{ ucfirst($customer->status ?? 'Active') }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="no-data">
                                <span class="icon">📭</span>
                                <div class="message">No customers found.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background:#f8f9fa;font-weight:700;">
                    <td colspan="3" style="text-align:right;border:1px solid #ddd;padding:8px;">
                        Total Customers : {{ $totalCustomers ?? 0 }}
                    </td>
                    <td style="text-align:center;border:1px solid #ddd;padding:8px;">
                        {{ $totalOrders ?? 0 }}
                    </td>
                    <td style="text-align:right;border:1px solid #ddd;padding:8px;color:#16a34a;font-size:13px;">
                        ৳{{ number_format($totalSpent ?? 0, 2) }}
                    </td>
                    <td colspan="3" style="border:1px solid #ddd;padding:8px;"></td>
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