@extends('reports.layout')

@section('content')
    <!-- SUMMARY SECTION -->
    <div class="summary-section">
        <div class="summary-title">📊 Inventory Summary</div>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="label">Total Items</div>
                <div class="value blue">{{ $totalItems ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">Total Products</div>
                <div class="value blue">{{ $totalProducts ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🟡 Low Stock</div>
                <div class="value yellow">{{ $lowStock ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🔴 Out of Stock</div>
                <div class="value red">{{ $outOfStock ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">📂 Categories</div>
                <div class="value blue">{{ $categories ?? 0 }}</div>
            </div>
            <div class="summary-item highlight">
                <div class="label">💰 Total Value</div>
                <div class="value">৳{{ number_format($totalValue ?? 0, 2) }}</div>
            </div>
        </div>
    </div>

    <hr class="divider">

    <!-- INVENTORY TABLE -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th style="width:20%;">Product</th>
                    <th style="width:12%;">SKU</th>
                    <th style="width:14%;">Category</th>
                    <th style="width:12%;text-align:right;">Price</th>
                    <th style="width:10%;text-align:center;">Stock</th>
                    <th style="width:10%;text-align:center;">Reorder</th>
                    <th style="width:12%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($inventory ?? [] as $item)
                    <tr>
                        <td><strong>{{ $item->product ?? $item->name ?? 'Unknown' }}</strong></td>
                        <td>{{ $item->sku ?? 'N/A' }}</td>
                        <td>{{ $item->category }}</td>
                        <td class="text-right">৳{{ number_format($item->price ?? 0, 2) }}</td>
                        <td class="text-center">
                            @if(($item->stock ?? 0) <= 0)
                                <span class="status-badge cancelled">{{ $item->stock ?? 0 }}</span>
                            @elseif(($item->stock ?? 0) < 10)
                                <span class="status-badge pending">{{ $item->stock ?? 0 }}</span>
                            @else
                                <span class="status-badge delivered">{{ $item->stock ?? 0 }}</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $item->reorder_level ?? 10 }}</td>
                        <td>
                            <span class="status-badge {{ strtolower($item->status ?? 'in stock') === 'in stock' ? 'delivered' : (strtolower($item->status ?? '') === 'low stock' ? 'pending' : 'cancelled') }}">
                                {{ $item->status ?? 'In Stock' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="no-data">
                                <span class="icon">📭</span>
                                <div class="message">No inventory items found.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background:#f8f9fa;font-weight:700;">
                    <td colspan="4" style="text-align:right;border:1px solid #ddd;padding:8px;">
                        Total Products : {{ $totalProducts ?? 0 }}
                    </td>
                    <td style="text-align:center;border:1px solid #ddd;padding:8px;">
                        {{ $totalItems ?? 0 }}
                    </td>
                    <td colspan="2" style="text-align:right;border:1px solid #ddd;padding:8px;color:#16a34a;font-size:13px;">
                        ৳{{ number_format($totalValue ?? 0, 2) }}
                    </td>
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