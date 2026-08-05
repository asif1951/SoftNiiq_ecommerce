@extends('reports.layout')

@section('content')
    <!-- SUMMARY SECTION -->
    <div class="summary-section">
        <div class="summary-title">📊 Summary</div>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="label">Total Products</div>
                <div class="value blue">{{ $totalProducts ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🟢 Active</div>
                <div class="value green">{{ $activeProducts ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🔴 Inactive</div>
                <div class="value red">{{ $inactiveProducts ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">🏆 Top Selling</div>
                <div class="value purple">{{ $bestSellers ?? 0 }}</div>
            </div>
            <div class="summary-item">
                <div class="label">📦 Total Units Sold</div>
                <div class="value blue">{{ $totalUnitsSold ?? 0 }}</div>
            </div>
            <div class="summary-item highlight">
                <div class="label">💰 Total Revenue</div>
                <div class="value">৳{{ number_format($totalSales ?? 0, 2) }}</div>
            </div>
        </div>
    </div>

    <hr class="divider">

    <!-- PRODUCTS TABLE -->
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th style="width:18%;">Product</th>
                    <th style="width:10%;">SKU</th>
                    <th style="width:12%;">Category</th>
                    <th style="width:10%;text-align:right;">Price</th>
                    <th style="width:8%;text-align:center;">Stock</th>
                    <th style="width:8%;text-align:center;">Sold</th>
                    <th style="width:12%;text-align:right;">Avg. Sale Price</th>
                    <th style="width:12%;text-align:right;">Revenue</th>
                    <th style="width:10%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products ?? [] as $product)
                    <tr>
                        <td><strong>{{ $product->name }}</strong></td>
                        <td>{{ $product->sku ?? 'N/A' }}</td>
                        <td>{{ $product->category }}</td>
                        <td class="text-right">৳{{ number_format($product->price, 2) }}</td>
                        <td class="text-center">
                            @if($product->stock <= 0)
                                <span class="status-badge cancelled">0</span>
                            @elseif($product->stock < 10)
                                <span class="status-badge pending">{{ $product->stock }}</span>
                            @else
                                <span class="status-badge delivered">{{ $product->stock }}</span>
                            @endif
                        </td>
                        <td class="text-center"><strong>{{ $product->sold ?? 0 }}</strong></td>
                        <td class="text-right">
                            @if($product->avg_sale_price > 0)
                                ৳{{ number_format($product->avg_sale_price, 2) }}
                            @else
                                —
                            @endif
                        </td>
                        <td class="text-right">
                            @if($product->revenue > 0)
                                ৳{{ number_format($product->revenue, 2) }}
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <span class="status-badge {{ $product->status === 'active' ? 'delivered' : 'cancelled' }}">
                                {{ ucfirst($product->status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <div class="no-data">
                                <span class="icon">📭</span>
                                <div class="message">No products found for the selected period.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr style="background:#f8f9fa;font-weight:700;">
                    <td colspan="5" style="text-align:right;border:1px solid #ddd;padding:8px;">
                        Total Products : {{ $totalProducts ?? 0 }}
                    </td>
                    <td style="text-align:center;border:1px solid #ddd;padding:8px;">
                        {{ $totalUnitsSold ?? 0 }}
                    </td>
                    <td colspan="2" style="text-align:right;border:1px solid #ddd;padding:8px;color:#16a34a;font-size:13px;">
                        ৳{{ number_format($totalSales ?? 0, 2) }}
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

        // Set page numbers
        function setPageNumbers() {
            var pageNumbers = document.querySelectorAll('.page-number');
            var pageCount = 1;
            pageNumbers.forEach(function(el) {
                el.textContent = 'Page ' + pageCount;
                pageCount++;
            });
        }

        // Show print dialog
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