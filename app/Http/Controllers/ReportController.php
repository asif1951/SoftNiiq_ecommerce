<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Category;
use App\Models\GeneralSetting;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    protected $settings;

    public function __construct()
    {
        // ========== general_settings থেকে সব setting নেওয়া ==========
        $this->settings = GeneralSetting::pluck('value', 'key')->toArray();
        View::share('settings', $this->settings);
    }

    // ============= HELPER METHODS =============
    private function getDateFilter($range)
    {
        switch ($range) {
            case 'today':
                return [now()->startOfDay(), now()->endOfDay()];
            case 'yesterday':
                return [now()->subDay()->startOfDay(), now()->subDay()->endOfDay()];
            case 'this_week':
                return [now()->startOfWeek(), now()->endOfWeek()];
            case 'this_month':
                return [now()->startOfMonth(), now()->endOfMonth()];
            case 'last_month':
                return [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth()];
            case 'this_year':
                return [now()->startOfYear(), now()->endOfYear()];
            default:
                return null;
        }
    }

    private function getDateRangeLabel($range)
    {
        $labels = [
            'today' => 'Today',
            'yesterday' => 'Yesterday',
            'this_week' => 'This Week',
            'this_month' => 'This Month',
            'last_month' => 'Last Month',
            'this_year' => 'This Year',
            'all' => 'All Time',
        ];
        return $labels[$range] ?? ucfirst(str_replace('_', ' ', $range));
    }

    private function getChartData($view, $dateRange, $status, $paymentMethod, $search)
    {
        $query = Order::query();
        
        if ($dateRange && $dateRange !== 'all' && $dateRange !== 'custom') {
            $dateFilter = $this->getDateFilter($dateRange);
            if ($dateFilter) {
                $query->whereBetween('created_at', $dateFilter);
            }
        }
        
        if ($status !== 'all') {
            $query->where('order_status', $status);
        }
        
        if ($paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('order_number', 'LIKE', "%{$search}%")
                  ->orWhere('full_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }
        
        switch ($view) {
            case 'daily':
                $data = $query->select(
                    DB::raw('DATE(created_at) as label'),
                    DB::raw('SUM(total) as total')
                )
                ->groupBy('label')
                ->orderBy('label', 'ASC')
                ->get()
                ->map(function ($item) {
                    return [
                        'label' => date('d M', strtotime($item->label)),
                        'sales' => (float) ($item->total ?? 0)
                    ];
                });
                break;
                
            case 'weekly':
                $data = $query->select(
                    DB::raw('YEARWEEK(created_at) as week'),
                    DB::raw('MIN(DATE(created_at)) as label'),
                    DB::raw('SUM(total) as total')
                )
                ->groupBy('week')
                ->orderBy('week', 'ASC')
                ->get()
                ->map(function ($item) {
                    return [
                        'label' => 'Week ' . date('W', strtotime($item->label)),
                        'sales' => (float) ($item->total ?? 0)
                    ];
                });
                break;
                
            case 'yearly':
                $data = $query->select(
                    DB::raw('YEAR(created_at) as label'),
                    DB::raw('SUM(total) as total')
                )
                ->groupBy('label')
                ->orderBy('label', 'ASC')
                ->get()
                ->map(function ($item) {
                    return [
                        'label' => (string) $item->label,
                        'sales' => (float) ($item->total ?? 0)
                    ];
                });
                break;
                
            case 'monthly':
            default:
                $data = $query->select(
                    DB::raw('MONTH(created_at) as month'),
                    DB::raw('SUM(total) as total')
                )
                ->groupBy('month')
                ->orderBy('month', 'ASC')
                ->get()
                ->map(function ($item) {
                    return [
                        'label' => date('M', mktime(0, 0, 0, $item->month, 1)),
                        'sales' => (float) ($item->total ?? 0)
                    ];
                });
                break;
        }
        
        if ($data->isEmpty()) {
            return [];
        }
        
        return $data;
    }

    /**
     * Get store logo URL
     */
    private function getStoreLogo()
    {
        $logo = $this->settings['store_logo'] ?? null;
        if ($logo) {
            if (filter_var($logo, FILTER_VALIDATE_URL)) {
                return $logo;
            }
            return asset('storage/' . $logo);
        }
        return null;
    }

    /**
     * Get store name
     */
    private function getStoreName()
    {
        return $this->settings['store_name'] ?? 'Store';
    }

    // ============= SALES REPORT =============
public function sales(Request $request)
{
    $dateRange = $request->date_range ?? 'this_month';
    $status = $request->status ?? 'all';
    $paymentMethod = $request->payment_method ?? 'all';
    $search = $request->search ?? '';
    $chartView = $request->chart_view ?? 'monthly';
    
    $ordersQuery = Order::query();
    
    if ($dateRange && $dateRange !== 'all' && $dateRange !== 'custom') {
        $dateFilter = $this->getDateFilter($dateRange);
        if ($dateFilter) {
            $ordersQuery->whereBetween('created_at', $dateFilter);
        }
    }
    
    if ($status !== 'all') {
        $ordersQuery->where('order_status', $status);
    }
    
    if ($paymentMethod !== 'all') {
        $ordersQuery->where('payment_method', $paymentMethod);
    }
    
    if ($search) {
        $ordersQuery->where(function($q) use ($search) {
            $q->where('order_number', 'LIKE', "%{$search}%")
              ->orWhere('full_name', 'LIKE', "%{$search}%")
              ->orWhere('email', 'LIKE', "%{$search}%")
              ->orWhere('phone', 'LIKE', "%{$search}%");
        });
    }
    
    // ========== REVENUE CALCULATION ==========
    $statsQuery = Order::query();
    
    if ($dateRange && $dateRange !== 'all' && $dateRange !== 'custom') {
        $dateFilter = $this->getDateFilter($dateRange);
        if ($dateFilter) {
            $statsQuery->whereBetween('created_at', $dateFilter);
        }
    }
    
    if ($status !== 'all') {
        $statsQuery->where('order_status', $status);
    }
    if ($paymentMethod !== 'all') {
        $statsQuery->where('payment_method', $paymentMethod);
    }
    if ($search) {
        $statsQuery->where(function($q) use ($search) {
            $q->where('order_number', 'LIKE', "%{$search}%")
              ->orWhere('full_name', 'LIKE', "%{$search}%")
              ->orWhere('email', 'LIKE', "%{$search}%")
              ->orWhere('phone', 'LIKE', "%{$search}%");
        });
    }
    
    // ========================================
    // শুধুমাত্র payment_status = 'paid' অর্ডারের sum নিন
    // ========================================
    $totalRevenue = (float) (clone $statsQuery)
        ->where('payment_status', 'paid')
        ->sum('total') ?? 0;
    
    // Refunded amount (শুধু রেফারেন্সের জন্য, আলাদা করে minus করবেন না)
    $refundedRevenue = (float) (clone $statsQuery)
        ->whereIn('payment_status', ['refunded', 'cancelled'])
        ->sum('total') ?? 0;
    
    // Total Orders (সব অর্ডার)
    $totalOrders = (int) $statsQuery->count();
    $averageOrder = $totalOrders > 0 ? (float) ($totalRevenue / $totalOrders) : 0;
    
    // Net Revenue (শুধুমাত্র paid অর্ডারের total - shipping)
    $netRevenue = (float) (clone $statsQuery)
        ->where('payment_status', 'paid')
        ->sum(DB::raw('total - shipping')) ?? 0;
    
    // ========== GET ORDERS FOR TABLE ==========
    $orders = $ordersQuery->latest('created_at')
        ->paginate(10)
        ->through(function ($order) {
            return [
                'id' => $order->order_number ?? '#ORD-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
                'customer' => $order->full_name ?? 'Guest',
                'email' => $order->email ?? 'N/A',
                'items' => (int) ($order->total_items ?? 0),
                'payment_method' => $order->payment_method ?? 'Cash',
                'payment_status' => $order->payment_status ?? 'pending',
                'amount' => (float) ($order->total ?? 0),
                'status' => $order->order_status ?? 'pending',
                'date' => $order->created_at ? $order->created_at->format('Y-m-d H:i') : date('Y-m-d H:i'),
            ];
        });
    
    $chartData = $this->getChartData($chartView, $dateRange, $status, $paymentMethod, $search);
    
    $paymentMethods = Order::query()
        ->select('payment_method')
        ->distinct()
        ->whereNotNull('payment_method')
        ->pluck('payment_method')
        ->toArray();
    
    $statuses = Order::query()
        ->select('order_status')
        ->distinct()
        ->whereNotNull('order_status')
        ->pluck('order_status')
        ->toArray();

    return Inertia::render('SalesReport', [
        'stats' => [
            'total_revenue' => $totalRevenue,
            'total_orders' => $totalOrders,
            'average_order' => $averageOrder,
            'net_revenue' => $netRevenue,
            'total_refund' => $refundedRevenue,
        ],
        'orders' => $orders,
        'chartData' => $chartData,
        'filters' => [
            'date_range' => $dateRange,
            'status' => $status,
            'payment_method' => $paymentMethod,
            'search' => $search,
            'chart_view' => $chartView,
        ],
        'paymentMethods' => $paymentMethods,
        'statuses' => $statuses,
        'storeLogo' => $this->getStoreLogo(),
        'storeName' => $this->getStoreName(),
    ]);
}

    // ============= PRINT SALES REPORT =============
    public function printSalesReport(Request $request)
    {
        $dateRange = $request->date_range ?? 'this_month';
        $status = $request->status ?? 'all';
        $paymentMethod = $request->payment_method ?? 'all';
        $search = $request->search ?? '';
        $chartView = $request->chart_view ?? 'monthly';
        
        $ordersQuery = Order::query();
        
        if ($dateRange && $dateRange !== 'all' && $dateRange !== 'custom') {
            $dateFilter = $this->getDateFilter($dateRange);
            if ($dateFilter) {
                $ordersQuery->whereBetween('created_at', $dateFilter);
            }
        }
        
        if ($status !== 'all') {
            $ordersQuery->where('order_status', $status);
        }
        
        if ($paymentMethod !== 'all') {
            $ordersQuery->where('payment_method', $paymentMethod);
        }
        
        if ($search) {
            $ordersQuery->where(function($q) use ($search) {
                $q->where('order_number', 'LIKE', "%{$search}%")
                  ->orWhere('full_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }
        
        $statsQuery = Order::query();
        
        if ($status !== 'all') {
            $statsQuery->where('order_status', $status);
        }
        if ($paymentMethod !== 'all') {
            $statsQuery->where('payment_method', $paymentMethod);
        }
        if ($search) {
            $statsQuery->where(function($q) use ($search) {
                $q->where('order_number', 'LIKE', "%{$search}%")
                  ->orWhere('full_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }
        
        $totalRevenue = (float) $statsQuery->sum('total') ?? 0;
        $totalOrders = (int) $statsQuery->count();
        $averageOrder = $totalOrders > 0 ? (float) ($totalRevenue / $totalOrders) : 0;
        $netRevenue = (float) $statsQuery->sum(DB::raw('total - shipping')) ?? 0;
        
        $orders = $ordersQuery->latest('created_at')->get();
        
        $formattedOrders = $orders->map(function ($order) {
            return (object) [
                'id' => $order->order_number ?? '#ORD-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
                'customer' => $order->full_name ?? 'Guest',
                'email' => $order->email ?? 'N/A',
                'items' => (int) ($order->total_items ?? 0),
                'payment_method' => $order->payment_method ?? 'Cash',
                'amount' => (float) ($order->total ?? 0),
                'status' => $order->order_status ?? 'pending',
                'date' => $order->created_at ? $order->created_at->format('Y-m-d H:i') : date('Y-m-d H:i'),
                'deleted_at' => $order->deleted_at ? true : false,
            ];
        });
        
        $chartData = $this->getChartData($chartView, $dateRange, $status, $paymentMethod, $search);

        $data = [
            'orders' => $formattedOrders,
            'totalRevenue' => $totalRevenue,
            'totalOrders' => $totalOrders,
            'averageOrder' => $averageOrder,
            'netRevenue' => $netRevenue,
            'chartData' => $chartData,
            'fromDate' => $dateRange ? $this->getDateRangeLabel($dateRange) : 'All Time',
            'toDate' => now()->format('d M Y'),
            'reportTitle' => 'Sales Report',
            'reportSubtitle' => 'Sales performance and analytics report',
            'settings' => $this->settings,
            // ========== লোগো এবং স্টোর নাম যোগ করুন ==========
            'storeLogo' => $this->getStoreLogo(),
            'storeName' => $this->getStoreName(),
        ];

        return view('reports.sales-print', $data);
    }

    // ============= ORDER REPORT =============
    public function orders(Request $request)
    {
        $search = $request->search ?? '';
        $dateRange = $request->date_range ?? 'all';
        $status = $request->status ?? 'all';
        $paymentMethod = $request->payment_method ?? 'all';
        $paymentStatus = $request->payment_status ?? 'all';
        $perPage = $request->per_page ?? 10;
        
        $query = Order::query();
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('order_number', 'LIKE', "%{$search}%")
                  ->orWhere('full_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }
        
        if ($dateRange && $dateRange !== 'all') {
            $dateFilter = $this->getDateFilter($dateRange);
            if ($dateFilter) {
                $query->whereBetween('created_at', $dateFilter);
            }
        }
        
        if ($status !== 'all' && $status !== null && $status !== '') {
            $query->where('order_status', $status);
        }
        
        if ($paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }
        
        if ($paymentStatus !== 'all') {
            $query->where('payment_status', $paymentStatus);
        }
        
        $baseQuery = clone $query;
        $stats = [
            'total' => (int) (clone $baseQuery)->count(),
            'pending' => (int) (clone $baseQuery)->where('order_status', 'pending')->count(),
            'processing' => (int) (clone $baseQuery)->where('order_status', 'processing')->count(),
            'shipped' => (int) (clone $baseQuery)->where('order_status', 'shipped')->count(),
            'delivered' => (int) (clone $baseQuery)->where('order_status', 'delivered')->count(),
            'cancelled' => (int) (clone $baseQuery)->where('order_status', 'cancelled')->count(),
            'returned' => (int) (clone $baseQuery)->where('order_status', 'returned')->count(),
            'revenue' => (float) (clone $baseQuery)->whereIn('order_status', ['delivered', 'shipped', 'completed'])->sum('total'),
        ];
        
        $orders = $query->latest('created_at')
            ->paginate($perPage)
            ->through(function ($order) {
                return [
                    'id' => $order->order_number ?? '#ORD-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
                    'customer' => $order->full_name ?? 'Guest',
                    'phone' => $order->phone ?? 'N/A',
                    'items' => (int) ($order->total_items ?? 0),
                    'total' => (float) ($order->total ?? 0),
                    'payment_method' => $order->payment_method ?? 'Cash',
                    'payment_status' => $order->payment_status ?? 'pending',
                    'status' => $order->order_status ?? 'pending',
                    'date' => $order->created_at ? $order->created_at->format('Y-m-d') : date('Y-m-d'),
                    'deleted_at' => $order->deleted_at ? '🗑️ Deleted' : null,
                ];
            });

        $dbStatuses = Order::query()
            ->select('order_status')
            ->distinct()
            ->whereNotNull('order_status')
            ->pluck('order_status')
            ->toArray();
        
        $dbPaymentMethods = Order::query()
            ->select('payment_method')
            ->distinct()
            ->whereNotNull('payment_method')
            ->pluck('payment_method')
            ->toArray();

        if (empty($dbStatuses)) {
            $dbStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled', 'returned', 'completed'];
        }

        return Inertia::render('OrderReport', [
            'orders' => $orders,
            'stats' => $stats,
            'filters' => [
                'search' => $search,
                'date_range' => $dateRange,
                'status' => $status,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
            ],
            'paymentMethods' => $dbPaymentMethods,
            'statuses' => $dbStatuses,
            // ========== লোগো এবং স্টোর নাম যোগ করুন ==========
            'storeLogo' => $this->getStoreLogo(),
            'storeName' => $this->getStoreName(),
        ]);
    }

    // ============= PRINT ORDER REPORT =============
    public function printOrderReport(Request $request)
    {
        $query = Order::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('order_number', 'LIKE', "%{$search}%")
                  ->orWhere('full_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('date_range') && $request->date_range != 'all') {
            $dateFilter = $this->getDateFilter($request->date_range);
            if ($dateFilter) {
                $query->whereBetween('created_at', $dateFilter);
            }
        }

        if ($request->filled('status') && $request->status != 'all') {
            $query->where('order_status', $request->status);
        }

        if ($request->filled('payment_method') && $request->payment_method != 'all') {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('payment_status') && $request->payment_status != 'all') {
            $query->where('payment_status', $request->payment_status);
        }

        $orders = $query->latest('created_at')->get();
        
        $baseQuery = clone $query;
        $stats = [
            'total' => (int) (clone $baseQuery)->count(),
            'pending' => (int) (clone $baseQuery)->where('order_status', 'pending')->count(),
            'processing' => (int) (clone $baseQuery)->where('order_status', 'processing')->count(),
            'shipped' => (int) (clone $baseQuery)->where('order_status', 'shipped')->count(),
            'delivered' => (int) (clone $baseQuery)->where('order_status', 'delivered')->count(),
            'cancelled' => (int) (clone $baseQuery)->where('order_status', 'cancelled')->count(),
            'returned' => (int) (clone $baseQuery)->where('order_status', 'returned')->count(),
            'revenue' => (float) (clone $baseQuery)->whereIn('order_status', ['delivered', 'shipped', 'completed'])->sum('total'),
        ];

        $data = [
            'orders' => $orders,
            'totalOrders' => $stats['total'],
            'pending' => $stats['pending'],
            'processing' => $stats['processing'],
            'shipped' => $stats['shipped'],
            'delivered' => $stats['delivered'],
            'cancelled' => $stats['cancelled'],
            'returned' => $stats['returned'],
            'totalRevenue' => $stats['revenue'],
            'fromDate' => $request->date_range ? $this->getDateRangeLabel($request->date_range) : 'All Time',
            'toDate' => now()->format('d M Y'),
            'reportTitle' => 'Order Report',
            'reportSubtitle' => 'Detailed order report with status and payment information',
            'settings' => $this->settings,
            // ========== লোগো এবং স্টোর নাম যোগ করুন ==========
            'storeLogo' => $this->getStoreLogo(),
            'storeName' => $this->getStoreName(),
        ];

        return view('reports.order-print', $data);
    }

    // ============= EXPORT ORDER REPORT =============
    public function exportOrderReport(Request $request)
    {
        $format = $request->format ?? 'pdf';

        $query = Order::query();
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('order_number', 'LIKE', "%{$search}%")
                  ->orWhere('full_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('date_range') && $request->date_range != 'all') {
            $dateFilter = $this->getDateFilter($request->date_range);
            if ($dateFilter) {
                $query->whereBetween('created_at', $dateFilter);
            }
        }

        if ($request->filled('status') && $request->status != 'all') {
            $query->where('order_status', $request->status);
        }

        if ($request->filled('payment_method') && $request->payment_method != 'all') {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('payment_status') && $request->payment_status != 'all') {
            $query->where('payment_status', $request->payment_status);
        }

        $orders = $query->latest('created_at')->get();
        
        $baseQuery = clone $query;
        $stats = [
            'total' => (int) (clone $baseQuery)->count(),
            'pending' => (int) (clone $baseQuery)->where('order_status', 'pending')->count(),
            'processing' => (int) (clone $baseQuery)->where('order_status', 'processing')->count(),
            'shipped' => (int) (clone $baseQuery)->where('order_status', 'shipped')->count(),
            'delivered' => (int) (clone $baseQuery)->where('order_status', 'delivered')->count(),
            'cancelled' => (int) (clone $baseQuery)->where('order_status', 'cancelled')->count(),
            'returned' => (int) (clone $baseQuery)->where('order_status', 'returned')->count(),
            'revenue' => (float) (clone $baseQuery)->whereIn('order_status', ['delivered', 'shipped', 'completed'])->sum('total'),
        ];

        $exportData = [
            'orders' => $orders,
            'totalOrders' => $stats['total'],
            'pending' => $stats['pending'],
            'processing' => $stats['processing'],
            'shipped' => $stats['shipped'],
            'delivered' => $stats['delivered'],
            'cancelled' => $stats['cancelled'],
            'returned' => $stats['returned'],
            'totalRevenue' => $stats['revenue'],
            'fromDate' => $request->date_range ? $this->getDateRangeLabel($request->date_range) : 'All Time',
            'toDate' => now()->format('d M Y'),
            'reportTitle' => 'Order Report',
            'reportSubtitle' => 'Detailed order report with status and payment information',
            'settings' => $this->settings,
            // ========== লোগো এবং স্টোর নাম যোগ করুন ==========
            'storeLogo' => $this->getStoreLogo(),
            'storeName' => $this->getStoreName(),
        ];

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('reports.order-print', $exportData);
            $pdf->setPaper('a4', 'portrait');
            return $pdf->download('order-report-' . now()->format('Y-m-d') . '.pdf');
        } elseif ($format === 'csv') {
            return $this->exportCSV($exportData);
        }

        return back()->with('error', 'Invalid export format');
    }

    protected function exportCSV($data)
    {
        $filename = 'order-report-' . now()->format('Y-m-d') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($data) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Order ID', 'Customer', 'Phone', 'Items', 'Amount',
                'Payment Method', 'Payment Status', 'Order Status', 'Date'
            ]);

            foreach ($data['orders'] as $order) {
                fputcsv($handle, [
                    $order->order_number ?? '#ORD-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
                    $order->full_name ?? 'Guest',
                    $order->phone ?? 'N/A',
                    $order->total_items ?? 0,
                    number_format($order->total ?? 0, 2),
                    ucfirst(str_replace('_', ' ', $order->payment_method ?? 'Cash')),
                    ucfirst($order->payment_status ?? 'Pending'),
                    ucfirst($order->order_status ?? 'Pending'),
                    $order->created_at ? $order->created_at->format('Y-m-d') : date('Y-m-d')
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['SUMMARY']);
            fputcsv($handle, ['Total Orders', $data['totalOrders']]);
            fputcsv($handle, ['Pending', $data['pending']]);
            fputcsv($handle, ['Processing', $data['processing']]);
            fputcsv($handle, ['Shipped', $data['shipped']]);
            fputcsv($handle, ['Delivered', $data['delivered']]);
            fputcsv($handle, ['Cancelled', $data['cancelled']]);
            fputcsv($handle, ['Returned', $data['returned']]);
            fputcsv($handle, ['Total Revenue', number_format($data['totalRevenue'], 2)]);

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ============= PRODUCT REPORT =============
    public function products(Request $request)
    {
        $search = $request->search ?? '';
        $category = $request->category ?? 'all';
        $brand = $request->brand ?? 'all';
        $productStatus = $request->product_status ?? 'all';
        $stockStatus = $request->stock_status ?? 'all';
        $dateRange = $request->date_range ?? 'all';
        $sortBy = $request->sort_by ?? 'sold_count';
        $sortOrder = $request->sort_order ?? 'desc';
        $perPage = $request->per_page ?? 10;
        
        $query = Product::query();
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('product_name', 'LIKE', "%{$search}%")
                  ->orWhere('barcode', 'LIKE', "%{$search}%")
                  ->orWhere('short_description', 'LIKE', "%{$search}%");
            });
        }
        
        if ($category !== 'all') {
            $query->where('category', $category);
        }
        
        if ($brand !== 'all') {
            $query->where('brand', $brand);
        }
        
        if ($productStatus !== 'all') {
            $query->where('status', $productStatus);
        }
        
        if ($stockStatus !== 'all') {
            if ($stockStatus === 'in_stock') {
                $query->where('stock_quantity', '>', 10);
            } elseif ($stockStatus === 'low_stock') {
                $query->where('stock_quantity', '<=', 10)->where('stock_quantity', '>', 0);
            } elseif ($stockStatus === 'out_of_stock') {
                $query->where('stock_quantity', '<=', 0);
            }
        }
        
        if ($dateRange && $dateRange !== 'all') {
            $dateFilter = $this->getDateFilter($dateRange);
            if ($dateFilter) {
                $query->whereBetween('created_at', $dateFilter);
            }
        }
        
        $orders = Order::query()->get();
        
        $productSales = [];
        foreach ($orders as $order) {
            if ($order->items) {
                $items = is_string($order->items) ? json_decode($order->items, true) : $order->items;
                if (is_string($items)) {
                    $items = json_decode($items, true);
                }
                if (is_array($items)) {
                    foreach ($items as $item) {
                        $productId = $item['id'] ?? $item['product_id'] ?? null;
                        $quantity = $item['qty'] ?? $item['quantity'] ?? 1;
                        $price = $item['price'] ?? 0;
                        if ($productId) {
                            if (!isset($productSales[$productId])) {
                                $productSales[$productId] = ['sold' => 0, 'revenue' => 0];
                            }
                            $productSales[$productId]['sold'] += (int) $quantity;
                            $productSales[$productId]['revenue'] += (float) $price * (int) $quantity;
                        }
                    }
                }
            }
        }
        
        foreach ($productSales as $productId => $data) {
            $product = Product::find($productId);
            if ($product) {
                $product->sold_count = $data['sold'];
                $product->revenue = $data['revenue'];
                $product->save();
            }
        }
        
        $validSortColumns = ['product_name', 'price', 'stock_quantity', 'sold_count', 'revenue', 'created_at'];
        if (in_array($sortBy, $validSortColumns)) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy('sold_count', 'desc');
        }
        
        $stats = [
            'total_products' => Product::count(),
            'active_products' => Product::where('status', 'active')->count(),
            'inactive_products' => Product::where('status', 'inactive')->count(),
            'best_sellers' => Product::where('sold_count', '>', 2)->count(),
            'total_sales' => Product::sum('revenue') ?? 0,
            'average_price' => Product::avg('price') ?? 0,
            'total_units_sold' => Product::sum('sold_count') ?? 0,
        ];
        
        $products = $query->paginate($perPage)
            ->through(function ($product) use ($productSales) {
                $categoryName = 'Uncategorized';
                if ($product->category) {
                    $category = Category::find($product->category);
                    if ($category) {
                        $categoryName = $category->name;
                    }
                }
                
                $stock = (int) ($product->stock_quantity ?? 0);
                $soldData = $productSales[$product->id] ?? ['sold' => 0, 'revenue' => 0];
                
                $avgSalePrice = 0;
                if ($soldData['sold'] > 0) {
                    $avgSalePrice = $soldData['revenue'] / $soldData['sold'];
                }
                
                return [
                    'id' => $product->id,
                    'name' => $product->product_name ?? 'Unknown',
                    'sku' => $product->barcode ?? 'N/A',
                    'category' => $categoryName,
                    'price' => (float) ($product->price ?? 0),
                    'stock' => $stock,
                    'sold' => $soldData['sold'],
                    'revenue' => $soldData['revenue'],
                    'avg_sale_price' => (float) $avgSalePrice,
                    'rating' => (float) ($product->rating ?? 0),
                    'status' => $product->status ?? 'active',
                ];
            });

        $categories = Category::orderBy('name')->get();

        return Inertia::render('ProductReport', [
            'products' => $products,
            'stats' => $stats,
            'categories' => $categories,
            'brands' => [],
            'filters' => [
                'search' => $search,
                'category' => $category,
                'brand' => $brand,
                'product_status' => $productStatus,
                'stock_status' => $stockStatus,
                'date_range' => $dateRange,
                'sort_by' => $sortBy,
                'sort_order' => $sortOrder,
            ],
            // ========== লোগো এবং স্টোর নাম যোগ করুন ==========
            'storeLogo' => $this->getStoreLogo(),
            'storeName' => $this->getStoreName(),
        ]);
    }

    // ============= PRINT PRODUCT REPORT =============
    public function printProductReport(Request $request)
    {
        $search = $request->search ?? '';
        $category = $request->category ?? 'all';
        $brand = $request->brand ?? 'all';
        $productStatus = $request->product_status ?? 'all';
        $stockStatus = $request->stock_status ?? 'all';
        $dateRange = $request->date_range ?? 'all';
        $sortBy = $request->sort_by ?? 'sold_count';
        $sortOrder = $request->sort_order ?? 'desc';
        
        $query = Product::query();
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('product_name', 'LIKE', "%{$search}%")
                  ->orWhere('barcode', 'LIKE', "%{$search}%")
                  ->orWhere('short_description', 'LIKE', "%{$search}%");
            });
        }
        
        if ($category !== 'all') {
            $query->where('category', $category);
        }
        
        if ($brand !== 'all') {
            $query->where('brand', $brand);
        }
        
        if ($productStatus !== 'all') {
            $query->where('status', $productStatus);
        }
        
        if ($stockStatus !== 'all') {
            if ($stockStatus === 'in_stock') {
                $query->where('stock_quantity', '>', 10);
            } elseif ($stockStatus === 'low_stock') {
                $query->where('stock_quantity', '<=', 10)->where('stock_quantity', '>', 0);
            } elseif ($stockStatus === 'out_of_stock') {
                $query->where('stock_quantity', '<=', 0);
            }
        }
        
        if ($dateRange && $dateRange !== 'all') {
            $dateFilter = $this->getDateFilter($dateRange);
            if ($dateFilter) {
                $query->whereBetween('created_at', $dateFilter);
            }
        }
        
        $orders = Order::query()->get();
        
        $productSales = [];
        foreach ($orders as $order) {
            if ($order->items) {
                $items = is_string($order->items) ? json_decode($order->items, true) : $order->items;
                if (is_string($items)) {
                    $items = json_decode($items, true);
                }
                if (is_array($items)) {
                    foreach ($items as $item) {
                        $productId = $item['id'] ?? $item['product_id'] ?? null;
                        $quantity = $item['qty'] ?? $item['quantity'] ?? 1;
                        $price = $item['price'] ?? 0;
                        if ($productId) {
                            if (!isset($productSales[$productId])) {
                                $productSales[$productId] = ['sold' => 0, 'revenue' => 0];
                            }
                            $productSales[$productId]['sold'] += (int) $quantity;
                            $productSales[$productId]['revenue'] += (float) $price * (int) $quantity;
                        }
                    }
                }
            }
        }
        
        foreach ($productSales as $productId => $data) {
            $product = Product::find($productId);
            if ($product) {
                $product->sold_count = $data['sold'];
                $product->revenue = $data['revenue'];
                $product->save();
            }
        }
        
        $validSortColumns = ['product_name', 'price', 'stock_quantity', 'sold_count', 'revenue', 'created_at'];
        if (in_array($sortBy, $validSortColumns)) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy('sold_count', 'desc');
        }
        
        $products = $query->get();
        
        $stats = [
            'total_products' => Product::count(),
            'active_products' => Product::where('status', 'active')->count(),
            'inactive_products' => Product::where('status', 'inactive')->count(),
            'best_sellers' => Product::where('sold_count', '>', 2)->count(),
            'total_sales' => Product::sum('revenue') ?? 0,
            'average_price' => Product::avg('price') ?? 0,
            'total_units_sold' => Product::sum('sold_count') ?? 0,
        ];
        
        $formattedProducts = $products->map(function ($product) use ($productSales) {
            $categoryName = 'Uncategorized';
            if ($product->category) {
                $category = Category::find($product->category);
                if ($category) {
                    $categoryName = $category->name;
                }
            }
            
            $stock = (int) ($product->stock_quantity ?? 0);
            $soldData = $productSales[$product->id] ?? ['sold' => 0, 'revenue' => 0];
            
            $avgSalePrice = 0;
            if ($soldData['sold'] > 0) {
                $avgSalePrice = $soldData['revenue'] / $soldData['sold'];
            }
            
            return (object) [
                'id' => $product->id,
                'name' => $product->product_name ?? 'Unknown',
                'sku' => $product->barcode ?? 'N/A',
                'category' => $categoryName,
                'price' => (float) ($product->price ?? 0),
                'stock' => $stock,
                'sold' => $soldData['sold'],
                'revenue' => $soldData['revenue'],
                'avg_sale_price' => (float) $avgSalePrice,
                'rating' => (float) ($product->rating ?? 0),
                'status' => $product->status ?? 'active',
            ];
        });

        $data = [
            'products' => $formattedProducts,
            'totalProducts' => $stats['total_products'],
            'activeProducts' => $stats['active_products'],
            'inactiveProducts' => $stats['inactive_products'],
            'bestSellers' => $stats['best_sellers'],
            'totalSales' => $stats['total_sales'],
            'totalUnitsSold' => $stats['total_units_sold'],
            'fromDate' => $dateRange ? $this->getDateRangeLabel($dateRange) : 'All Time',
            'toDate' => now()->format('d M Y'),
            'reportTitle' => 'Product Report',
            'reportSubtitle' => 'Product performance and analytics report',
            'settings' => $this->settings,
            // ========== লোগো এবং স্টোর নাম যোগ করুন ==========
            'storeLogo' => $this->getStoreLogo(),
            'storeName' => $this->getStoreName(),
        ];

        return view('reports.product-print', $data);
    }

    // ============= INVENTORY REPORT =============
    public function inventory(Request $request)
    {
        $search = $request->search ?? '';
        $category = $request->category ?? 'all';
        $stockStatus = $request->stock_status ?? 'all';
        $sortBy = $request->sort_by ?? 'product_name';
        $sortOrder = $request->sort_order ?? 'asc';
        $perPage = $request->per_page ?? 10;
        
        $query = Product::query();
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('product_name', 'LIKE', "%{$search}%")
                  ->orWhere('barcode', 'LIKE', "%{$search}%")
                  ->orWhere('short_description', 'LIKE', "%{$search}%");
            });
        }
        
        if ($category !== 'all') {
            $query->where('category', $category);
        }
        
        if ($stockStatus !== 'all') {
            if ($stockStatus === 'in_stock') {
                $query->where('stock_quantity', '>=', 10);
            } elseif ($stockStatus === 'low_stock') {
                $query->where('stock_quantity', '<', 10)->where('stock_quantity', '>', 0);
            } elseif ($stockStatus === 'out_of_stock') {
                $query->where('stock_quantity', '<=', 0);
            }
        }
        
        $query->orderBy($sortBy, $sortOrder);
        
        $products = $query->paginate($perPage);
        $categories = Category::orderBy('name')->get();
        
        $inventory = $products->through(function ($product) {
            $status = 'In Stock';
            $stock = (int) ($product->stock_quantity ?? 0);
            
            if ($stock <= 0) {
                $status = 'Out of Stock';
            } elseif ($stock < 10) {
                $status = 'Low Stock';
            }
            
            $categoryName = 'Uncategorized';
            if ($product->category) {
                $category = Category::find($product->category);
                if ($category) {
                    $categoryName = $category->name;
                }
            }
            
            return [
                'id' => $product->id,
                'product' => $product->product_name ?? 'Unknown',
                'sku' => $product->barcode ?? 'N/A',
                'category' => $categoryName,
                'category_id' => $product->category,
                'stock' => $stock,
                'reorder_level' => (int) ($product->reorder_level ?? 10),
                'status' => $status,
                'price' => (float) ($product->price ?? 0),
                'stock_percentage' => $stock > 0 ? min(($stock / 50) * 100, 100) : 0,
            ];
        });
        
        $stats = [
            'total_items' => (int) (Product::sum('stock_quantity') ?? 0),
            'low_stock' => (int) Product::where('stock_quantity', '<', 10)->where('stock_quantity', '>', 0)->count(),
            'out_of_stock' => (int) Product::where('stock_quantity', '<=', 0)->count(),
            'categories' => (int) Category::count(),
            'total_value' => (float) (Product::sum(DB::raw('price * stock_quantity')) ?? 0),
            'total_products' => (int) Product::count(),
        ];

        return Inertia::render('InventoryReport', [
            'inventory' => $inventory,
            'stats' => $stats,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category' => $category,
                'stock_status' => $stockStatus,
                'sort_by' => $sortBy,
                'sort_order' => $sortOrder,
            ],
            // ========== লোগো এবং স্টোর নাম যোগ করুন ==========
            'storeLogo' => $this->getStoreLogo(),
            'storeName' => $this->getStoreName(),
        ]);
    }

    // ============= PRINT INVENTORY REPORT =============
    public function printInventoryReport(Request $request)
    {
        $search = $request->search ?? '';
        $category = $request->category ?? 'all';
        $stockStatus = $request->stock_status ?? 'all';
        $sortBy = $request->sort_by ?? 'product_name';
        $sortOrder = $request->sort_order ?? 'asc';
        
        $query = Product::query();
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('product_name', 'LIKE', "%{$search}%")
                  ->orWhere('barcode', 'LIKE', "%{$search}%")
                  ->orWhere('short_description', 'LIKE', "%{$search}%");
            });
        }
        
        if ($category !== 'all') {
            $query->where('category', $category);
        }
        
        if ($stockStatus !== 'all') {
            if ($stockStatus === 'in_stock') {
                $query->where('stock_quantity', '>=', 10);
            } elseif ($stockStatus === 'low_stock') {
                $query->where('stock_quantity', '<', 10)->where('stock_quantity', '>', 0);
            } elseif ($stockStatus === 'out_of_stock') {
                $query->where('stock_quantity', '<=', 0);
            }
        }
        
        $query->orderBy($sortBy, $sortOrder);
        
        $products = $query->get();
        
        $inventory = $products->map(function ($product) {
            $status = 'In Stock';
            $stock = (int) ($product->stock_quantity ?? 0);
            
            if ($stock <= 0) {
                $status = 'Out of Stock';
            } elseif ($stock < 10) {
                $status = 'Low Stock';
            }
            
            $categoryName = 'Uncategorized';
            if ($product->category) {
                $category = Category::find($product->category);
                if ($category) {
                    $categoryName = $category->name;
                }
            }
            
            return (object) [
                'id' => $product->id,
                'product' => $product->product_name ?? 'Unknown',
                'sku' => $product->barcode ?? 'N/A',
                'category' => $categoryName,
                'price' => (float) ($product->price ?? 0),
                'stock' => $stock,
                'reorder_level' => (int) ($product->reorder_level ?? 10),
                'status' => $status,
            ];
        });
        
        $stats = [
            'total_items' => (int) (Product::sum('stock_quantity') ?? 0),
            'low_stock' => (int) Product::where('stock_quantity', '<', 10)->where('stock_quantity', '>', 0)->count(),
            'out_of_stock' => (int) Product::where('stock_quantity', '<=', 0)->count(),
            'categories' => (int) Category::count(),
            'total_value' => (float) (Product::sum(DB::raw('price * stock_quantity')) ?? 0),
            'total_products' => (int) Product::count(),
        ];

        $data = [
            'inventory' => $inventory,
            'totalItems' => $stats['total_items'],
            'totalProducts' => $stats['total_products'],
            'lowStock' => $stats['low_stock'],
            'outOfStock' => $stats['out_of_stock'],
            'categories' => $stats['categories'],
            'totalValue' => $stats['total_value'],
            'fromDate' => 'All Time',
            'toDate' => now()->format('d M Y'),
            'reportTitle' => 'Inventory Report',
            'reportSubtitle' => 'Current stock levels and inventory status',
            'settings' => $this->settings,
            // ========== লোগো এবং স্টোর নাম যোগ করুন ==========
            'storeLogo' => $this->getStoreLogo(),
            'storeName' => $this->getStoreName(),
        ];

        return view('reports.inventory-print', $data);
    }

    // ============= CUSTOMER REPORT =============
    public function customers(Request $request)
    {
        $search = $request->search ?? '';
        $customerType = $request->customer_type ?? 'all';
        $status = $request->status ?? 'all';
        $dateRange = $request->date_range ?? 'all';
        $sortBy = $request->sort_by ?? 'spent';
        $sortOrder = $request->sort_order ?? 'desc';
        $perPage = $request->per_page ?? 10;
        
        $query = User::query();
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }
        
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        
        if ($dateRange && $dateRange !== 'all') {
            $dateFilter = $this->getDateFilter($dateRange);
            if ($dateFilter) {
                $query->whereBetween('created_at', $dateFilter);
            }
        }
        
        $users = $query->get();
        
        $customerData = [];
        foreach ($users as $user) {
            $orders = Order::where('user_id', $user->id)->get();
            $totalOrders = $orders->count();
            $totalSpent = $orders->sum('total') ?? 0;
            $lastOrder = $orders->sortByDesc('created_at')->first();
            
            $isTop = $totalSpent > 1000;
            
            $customerData[] = [
                'id' => $user->id,
                'name' => $user->name ?? 'Guest',
                'email' => $user->email ?? 'N/A',
                'orders' => $totalOrders,
                'spent' => $totalSpent,
                'avg_order' => $totalOrders > 0 ? $totalSpent / $totalOrders : 0,
                'last_order' => $lastOrder ? $lastOrder->created_at : null,
                'join_date' => $user->created_at,
                'status' => $user->status ?? 'active',
                'is_top' => $isTop,
            ];
        }
        
        $filteredData = $customerData;
        
        if ($customerType === 'new') {
            $filteredData = array_values(array_filter($customerData, function($c) {
                return $c['orders'] <= 1;
            }));
        } elseif ($customerType === 'repeat') {
            $filteredData = array_values(array_filter($customerData, function($c) {
                return $c['orders'] > 1;
            }));
        } elseif ($customerType === 'top') {
            usort($customerData, function($a, $b) {
                return $b['spent'] <=> $a['spent'];
            });
            $filteredData = array_slice($customerData, 0, 10);
            foreach ($filteredData as $index => &$customer) {
                $customer['rank'] = $index + 1;
            }
        }
        
        if ($customerType !== 'top') {
            usort($filteredData, function($a, $b) use ($sortBy, $sortOrder) {
                if ($sortBy === 'spent') {
                    $comparison = $b['spent'] <=> $a['spent'];
                } elseif ($sortBy === 'orders') {
                    $comparison = $b['orders'] <=> $a['orders'];
                } elseif ($sortBy === 'avg_order') {
                    $comparison = $b['avg_order'] <=> $a['avg_order'];
                } elseif ($sortBy === 'name') {
                    $comparison = strcmp($a['name'], $b['name']);
                } elseif ($sortBy === 'status') {
                    $comparison = strcmp($a['status'], $b['status']);
                } elseif ($sortBy === 'last_order') {
                    $comparison = strtotime($b['last_order']) <=> strtotime($a['last_order']);
                } else {
                    $comparison = strtotime($b['join_date']) <=> strtotime($a['join_date']);
                }
                return $sortOrder === 'asc' ? -$comparison : $comparison;
            });
        }
        
        $stats = [
            'total_customers' => count($filteredData),
            'new_customers' => count(array_filter($filteredData, function($c) {
                return $c['orders'] <= 1;
            })),
            'repeat_customers' => count(array_filter($filteredData, function($c) {
                return $c['orders'] > 1;
            })),
            'top_customers' => count(array_filter($filteredData, function($c) {
                return $c['is_top'] === true;
            })),
            'total_spent' => array_sum(array_column($filteredData, 'spent')),
            'total_orders' => array_sum(array_column($filteredData, 'orders')),
        ];
        
        $currentPage = $request->page ?? 1;
        $offset = ($currentPage - 1) * $perPage;
        $paginatedData = array_slice($filteredData, $offset, $perPage);
        
        $customers = new \Illuminate\Pagination\LengthAwarePaginator(
            $paginatedData,
            count($filteredData),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return Inertia::render('CustomerReport', [
            'customers' => $customers,
            'stats' => $stats,
            'filters' => [
                'search' => $search,
                'customer_type' => $customerType,
                'status' => $status,
                'date_range' => $dateRange,
                'sort_by' => $sortBy,
                'sort_order' => $sortOrder,
            ],
            // ========== লোগো এবং স্টোর নাম যোগ করুন ==========
            'storeLogo' => $this->getStoreLogo(),
            'storeName' => $this->getStoreName(),
        ]);
    }

    // ============= PRINT CUSTOMER REPORT =============
    public function printCustomerReport(Request $request)
    {
        $search = $request->search ?? '';
        $customerType = $request->customer_type ?? 'all';
        $status = $request->status ?? 'all';
        $dateRange = $request->date_range ?? 'all';
        $sortBy = $request->sort_by ?? 'spent';
        $sortOrder = $request->sort_order ?? 'desc';
        
        $query = User::query();
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }
        
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        
        if ($dateRange && $dateRange !== 'all') {
            $dateFilter = $this->getDateFilter($dateRange);
            if ($dateFilter) {
                $query->whereBetween('created_at', $dateFilter);
            }
        }
        
        $users = $query->get();
        
        $customerData = [];
        foreach ($users as $user) {
            $orders = Order::where('user_id', $user->id)->get();
            $totalOrders = $orders->count();
            $totalSpent = $orders->sum('total') ?? 0;
            $lastOrder = $orders->sortByDesc('created_at')->first();
            
            $isTop = $totalSpent > 1000;
            
            $customerData[] = (object) [
                'id' => $user->id,
                'name' => $user->name ?? 'Guest',
                'email' => $user->email ?? 'N/A',
                'orders' => $totalOrders,
                'spent' => $totalSpent,
                'avg_order' => $totalOrders > 0 ? $totalSpent / $totalOrders : 0,
                'last_order' => $lastOrder ? $lastOrder->created_at : null,
                'join_date' => $user->created_at,
                'status' => $user->status ?? 'active',
                'is_top' => $isTop,
            ];
        }
        
        $filteredData = $customerData;
        
        if ($customerType === 'new') {
            $filteredData = array_values(array_filter($customerData, function($c) {
                return $c->orders <= 1;
            }));
        } elseif ($customerType === 'repeat') {
            $filteredData = array_values(array_filter($customerData, function($c) {
                return $c->orders > 1;
            }));
        } elseif ($customerType === 'top') {
            usort($customerData, function($a, $b) {
                return $b->spent <=> $a->spent;
            });
            $filteredData = array_slice($customerData, 0, 10);
            foreach ($filteredData as $index => &$customer) {
                $customer->rank = $index + 1;
            }
        }
        
        if ($customerType !== 'top') {
            usort($filteredData, function($a, $b) use ($sortBy, $sortOrder) {
                if ($sortBy === 'spent') {
                    $comparison = $b->spent <=> $a->spent;
                } elseif ($sortBy === 'orders') {
                    $comparison = $b->orders <=> $a->orders;
                } elseif ($sortBy === 'avg_order') {
                    $comparison = $b->avg_order <=> $a->avg_order;
                } elseif ($sortBy === 'name') {
                    $comparison = strcmp($a->name, $b->name);
                } elseif ($sortBy === 'status') {
                    $comparison = strcmp($a->status, $b->status);
                } elseif ($sortBy === 'last_order') {
                    $comparison = strtotime($b->last_order) <=> strtotime($a->last_order);
                } else {
                    $comparison = strtotime($b->join_date) <=> strtotime($a->join_date);
                }
                return $sortOrder === 'asc' ? -$comparison : $comparison;
            });
        }
        
        $stats = [
            'total_customers' => count($filteredData),
            'new_customers' => count(array_filter($filteredData, function($c) {
                return $c->orders <= 1;
            })),
            'repeat_customers' => count(array_filter($filteredData, function($c) {
                return $c->orders > 1;
            })),
            'top_customers' => count(array_filter($filteredData, function($c) {
                return ($c->is_top ?? false) === true;
            })),
            'total_spent' => array_sum(array_column($filteredData, 'spent')),
            'total_orders' => array_sum(array_column($filteredData, 'orders')),
        ];

        $data = [
            'customers' => $filteredData,
            'totalCustomers' => $stats['total_customers'],
            'newCustomers' => $stats['new_customers'],
            'repeatCustomers' => $stats['repeat_customers'],
            'topCustomers' => $stats['top_customers'],
            'totalSpent' => $stats['total_spent'],
            'totalOrders' => $stats['total_orders'],
            'fromDate' => $dateRange ? $this->getDateRangeLabel($dateRange) : 'All Time',
            'toDate' => now()->format('d M Y'),
            'reportTitle' => 'Customer Report',
            'reportSubtitle' => 'Customer insights and analytics report',
            'settings' => $this->settings,
            // ========== লোগো এবং স্টোর নাম যোগ করুন ==========
            'storeLogo' => $this->getStoreLogo(),
            'storeName' => $this->getStoreName(),
        ];

        return view('reports.customer-print', $data);
    }

   // ============= PAYMENT REPORT =============
public function payments(Request $request)
{
    $search = $request->search ?? '';
    $paymentMethod = $request->payment_method ?? 'all';
    $paymentStatus = $request->payment_status ?? 'all';
    $dateRange = $request->date_range ?? 'all';
    $sortBy = $request->sort_by ?? 'created_at';
    $sortOrder = $request->sort_order ?? 'desc';
    $perPage = $request->per_page ?? 10;
    
    $query = Order::query();
    
    if ($search) {
        $query->where(function($q) use ($search) {
            $q->where('order_number', 'LIKE', "%{$search}%")
              ->orWhere('full_name', 'LIKE', "%{$search}%")
              ->orWhere('email', 'LIKE', "%{$search}%")
              ->orWhere('phone', 'LIKE', "%{$search}%");
        });
    }
    
    if ($paymentMethod !== 'all') {
        $query->where('payment_method', $paymentMethod);
    }
    
    if ($paymentStatus !== 'all') {
        $query->where('payment_status', $paymentStatus);
    }
    
    if ($dateRange && $dateRange !== 'all') {
        $dateFilter = $this->getDateFilter($dateRange);
        if ($dateFilter) {
            $query->whereBetween('created_at', $dateFilter);
        }
    }
    
    $validSortColumns = ['created_at', 'total', 'order_number', 'full_name'];
    if (in_array($sortBy, $validSortColumns)) {
        $query->orderBy($sortBy, $sortOrder);
    } else {
        $query->orderBy('created_at', 'desc');
    }
    
    // ========== STATS QUERY ==========
    $statsQuery = Order::query();
    
    if ($search) {
        $statsQuery->where(function($q) use ($search) {
            $q->where('order_number', 'LIKE', "%{$search}%")
              ->orWhere('full_name', 'LIKE', "%{$search}%")
              ->orWhere('email', 'LIKE', "%{$search}%")
              ->orWhere('phone', 'LIKE', "%{$search}%");
        });
    }
    
    if ($paymentMethod !== 'all') {
        $statsQuery->where('payment_method', $paymentMethod);
    }
    
    if ($paymentStatus !== 'all') {
        $statsQuery->where('payment_status', $paymentStatus);
    }
    
    if ($dateRange && $dateRange !== 'all') {
        $dateFilter = $this->getDateFilter($dateRange);
        if ($dateFilter) {
            $statsQuery->whereBetween('created_at', $dateFilter);
        }
    }
    
    // ========================================
    // REVENUE CALCULATION (Sales Report এর মতো)
    // ========================================
    
    // 1️⃣ শুধুমাত্র payment_status = 'paid' অর্ডারের sum নিন
    $totalRevenue = (float) (clone $statsQuery)
        ->where('payment_status', 'paid')
        ->sum('total') ?? 0;
    
    // 2️⃣ Refunded amount (শুধু রেফারেন্সের জন্য, আলাদা করে minus করবেন না)
    $refundedRevenue = (float) (clone $statsQuery)
        ->whereIn('payment_status', ['refunded', 'cancelled'])
        ->sum('total') ?? 0;
    
    // Total Paid (payment_status = 'paid')
    $totalPaid = $totalRevenue;
    
    // Pending Payment
    $pendingPayment = (float) (clone $statsQuery)
        ->where('payment_status', 'pending')
        ->sum('total') ?? 0;
    
    // Failed Payments count
    $failedPayments = (int) (clone $statsQuery)
        ->where('payment_status', 'failed')
        ->count();
    
    // COD Orders & Collection
    $codOrders = (int) (clone $statsQuery)
        ->where('payment_method', 'cash_on_delivery')
        ->count();
    
    $codCollection = (float) (clone $statsQuery)
        ->where('payment_method', 'cash_on_delivery')
        ->where('payment_status', 'paid')
        ->sum('total') ?? 0;
    
    // Online Payments
    $onlinePayments = (int) (clone $statsQuery)
        ->where('payment_method', '!=', 'cash_on_delivery')
        ->whereNotNull('payment_method')
        ->count();
    
    $onlineAmount = (float) (clone $statsQuery)
        ->where('payment_method', '!=', 'cash_on_delivery')
        ->whereNotNull('payment_method')
        ->where('payment_status', 'paid')
        ->sum('total') ?? 0;
    
    $stats = [
        'total_revenue' => $totalRevenue,
        'total_paid' => $totalPaid,
        'pending_payment' => $pendingPayment,
        'cod_orders' => $codOrders,
        'cod_collection' => $codCollection,
        'online_payments' => $onlinePayments,
        'online_amount' => $onlineAmount,
        'failed_payments' => $failedPayments,
        'total_refund' => $refundedRevenue, // শুধু রেফারেন্সের জন্য
    ];
    
    // ========== GET PAYMENTS FOR TABLE ==========
    $payments = $query->paginate($perPage)
        ->through(function ($order) {
            $invoice = 'INV-' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
            
            $transactionId = '—';
            if ($order->payment_method === 'bkash' && $order->bkash_transaction_id) {
                $transactionId = 'BKSH-' . substr($order->bkash_transaction_id, -8);
            } elseif ($order->payment_method === 'nagad' && $order->bkash_transaction_id) {
                $transactionId = 'NGD-' . substr($order->bkash_transaction_id, -8);
            } elseif ($order->payment_method === 'sslcommerz' && $order->bkash_transaction_id) {
                $transactionId = 'SSL-' . substr($order->bkash_transaction_id, -8);
            } elseif ($order->payment_method !== 'cash_on_delivery' && $order->bkash_transaction_id) {
                $transactionId = 'TXN-' . substr($order->bkash_transaction_id, -8);
            }
            
            $methodLabels = [
                'cash_on_delivery' => 'Cash on Delivery',
                'bkash' => 'bKash',
                'nagad' => 'Nagad',
                'sslcommerz' => 'SSLCommerz',
                'stripe' => 'Stripe',
                'paypal' => 'PayPal',
            ];
            
            return [
                'id' => $order->id,
                'invoice' => $invoice,
                'order_id' => $order->order_number ?? '#ORD-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
                'customer' => $order->full_name ?? 'Guest',
                'method' => $order->payment_method ?? 'cash_on_delivery',
                'method_label' => $methodLabels[$order->payment_method] ?? $order->payment_method,
                'transaction_id' => $transactionId,
                'amount' => (float) ($order->total ?? 0),
                'status' => $order->payment_status ?? 'pending',
                'date' => $order->created_at ? $order->created_at->format('d M Y, h:i A') : date('d M Y, h:i A'),
            ];
        });

    $paymentMethods = Order::query()
        ->select('payment_method')
        ->distinct()
        ->whereNotNull('payment_method')
        ->pluck('payment_method')
        ->toArray();
    
    $paymentStatuses = Order::query()
        ->select('payment_status')
        ->distinct()
        ->whereNotNull('payment_status')
        ->pluck('payment_status')
        ->toArray();

    return Inertia::render('PaymentReport', [
        'payments' => $payments,
        'stats' => $stats,
        'filters' => [
            'search' => $search,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus,
            'date_range' => $dateRange,
            'sort_by' => $sortBy,
            'sort_order' => $sortOrder,
        ],
        'paymentMethods' => $paymentMethods,
        'paymentStatuses' => $paymentStatuses,
        'storeLogo' => $this->getStoreLogo(),
        'storeName' => $this->getStoreName(),
    ]);
}

    // ============= PRINT PAYMENT REPORT =============
    public function printPaymentReport(Request $request)
    {
        $search = $request->search ?? '';
        $paymentMethod = $request->payment_method ?? 'all';
        $paymentStatus = $request->payment_status ?? 'all';
        $dateRange = $request->date_range ?? 'all';
        $sortBy = $request->sort_by ?? 'created_at';
        $sortOrder = $request->sort_order ?? 'desc';
        
        $query = Order::query();
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('order_number', 'LIKE', "%{$search}%")
                  ->orWhere('full_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%");
            });
        }
        
        if ($paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }
        
        if ($paymentStatus !== 'all') {
            $query->where('payment_status', $paymentStatus);
        }
        
        if ($dateRange && $dateRange !== 'all') {
            $dateFilter = $this->getDateFilter($dateRange);
            if ($dateFilter) {
                $query->whereBetween('created_at', $dateFilter);
            }
        }
        
        $validSortColumns = ['created_at', 'total', 'order_number', 'full_name'];
        if (in_array($sortBy, $validSortColumns)) {
            $query->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy('created_at', 'desc');
        }
        
        $orders = $query->get();
        
        // Calculate stats
        $totalRevenue = $orders->sum('total') ?? 0;
        $totalPaid = $orders->where('payment_status', 'paid')->sum('total') ?? 0;
        $pendingPayment = $orders->where('payment_status', 'pending')->sum('total') ?? 0;
        $failedPayments = $orders->where('payment_status', 'failed')->count();
        $codOrders = $orders->where('payment_method', 'cash_on_delivery')->count();
        $codCollection = $orders->where('payment_method', 'cash_on_delivery')->sum('total') ?? 0;
        $onlinePayments = $orders->where('payment_method', '!=', 'cash_on_delivery')
            ->whereNotNull('payment_method')
            ->count();
        $onlineAmount = $orders->where('payment_method', '!=', 'cash_on_delivery')
            ->whereNotNull('payment_method')
            ->sum('total') ?? 0;
        
        $methodLabels = [
            'cash_on_delivery' => 'Cash on Delivery',
            'bkash' => 'bKash',
            'nagad' => 'Nagad',
            'sslcommerz' => 'SSLCommerz',
            'stripe' => 'Stripe',
            'paypal' => 'PayPal',
        ];
        
        $payments = $orders->map(function ($order) use ($methodLabels) {
            $invoice = 'INV-' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT);
            
            $transactionId = '—';
            if ($order->payment_method === 'bkash' && $order->bkash_transaction_id) {
                $transactionId = 'BKSH-' . substr($order->bkash_transaction_id, -8);
            } elseif ($order->payment_method === 'nagad' && $order->bkash_transaction_id) {
                $transactionId = 'NGD-' . substr($order->bkash_transaction_id, -8);
            } elseif ($order->payment_method === 'sslcommerz' && $order->bkash_transaction_id) {
                $transactionId = 'SSL-' . substr($order->bkash_transaction_id, -8);
            } elseif ($order->payment_method !== 'cash_on_delivery' && $order->bkash_transaction_id) {
                $transactionId = 'TXN-' . substr($order->bkash_transaction_id, -8);
            }
            
            return (object) [
                'invoice' => $invoice,
                'order_id' => $order->order_number ?? '#ORD-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
                'customer' => $order->full_name ?? 'Guest',
                'method' => $order->payment_method ?? 'cash_on_delivery',
                'method_label' => $methodLabels[$order->payment_method] ?? $order->payment_method,
                'transaction_id' => $transactionId,
                'amount' => (float) ($order->total ?? 0),
                'status' => $order->payment_status ?? 'pending',
                'date' => $order->created_at ? $order->created_at->format('d M Y, h:i A') : date('d M Y, h:i A'),
            ];
        });

        $data = [
            'payments' => $payments,
            'totalRevenue' => $totalRevenue,
            'totalPaid' => $totalPaid,
            'pendingPayment' => $pendingPayment,
            'codOrders' => $codOrders,
            'codCollection' => $codCollection,
            'onlinePayments' => $onlinePayments,
            'onlineAmount' => $onlineAmount,
            'failedPayments' => $failedPayments,
            'fromDate' => $dateRange ? $this->getDateRangeLabel($dateRange) : 'All Time',
            'toDate' => now()->format('d M Y'),
            'reportTitle' => 'Payment Report',
            'reportSubtitle' => 'Payment transactions and analytics report',
            'settings' => $this->settings,
            // ========== লোগো এবং স্টোর নাম যোগ করুন ==========
            'storeLogo' => $this->getStoreLogo(),
            'storeName' => $this->getStoreName(),
        ];

        return view('reports.payment-print', $data);
    }

    // ============= SHIPPING REPORT =============
    public function shipping(Request $request)
    {
        $shipments = Order::latest('created_at')
            ->take(20)
            ->get()
            ->map(function ($order) {
                return [
                    'id' => '#SHP-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
                    'order' => $order->order_number ?? '#ORD-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
                    'customer' => $order->full_name ?? 'Guest',
                    'carrier' => $order->shipping_carrier ?? 'Steadfast',
                    'status' => $order->order_status ?? 'processing',
                    'date' => $order->created_at ? $order->created_at->format('Y-m-d') : date('Y-m-d'),
                ];
            });

        $stats = [
            'total_shipments' => (int) Order::count(),
            'delivered' => (int) Order::where('order_status', 'delivered')->count(),
            'shipped' => (int) Order::where('order_status', 'shipped')->count(),
            'processing' => (int) Order::where('order_status', 'processing')->count(),
            'pending' => (int) Order::where('order_status', 'pending')->count(),
            'cancelled' => (int) Order::where('order_status', 'cancelled')->count(),
        ];

        return Inertia::render('ShippingReport', [
            'shipments' => $shipments,
            'stats' => $stats,
            // ========== লোগো এবং স্টোর নাম যোগ করুন ==========
            'storeLogo' => $this->getStoreLogo(),
            'storeName' => $this->getStoreName(),
        ]);
    }
}