<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

// Receive data from controller
const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            total_revenue: 0,
            total_orders: 0,
            average_order: 0,
            net_revenue: 0,
            total_refund: 0,
        })
    },
    orders: {
        type: Object,
        default: () => ({ data: [] })
    },
    chartData: {
        type: Array,
        default: () => []
    },
    filters: {
        type: Object,
        default: () => ({
            date_range: 'this_month',
            status: 'all',
            payment_method: 'all',
            search: '',
            chart_view: 'monthly',
        })
    },
    paymentMethods: {
        type: Array,
        default: () => []
    },
    statuses: {
        type: Array,
        default: () => []
    },
    storeLogo: {
        type: String,
        default: null
    },
    storeName: {
        type: String,
        default: 'Store'
    }
});

const page = usePage();

// ========== লোগো সম্পূর্ণ রিমুভ করা হয়েছে ==========
// const logoUrl = computed(() => { ... }) // সরানো হয়েছে

// স্টোর নাম (প্রপস থেকে অথবা গ্লোবাল থেকে)
const storeName = computed(() => {
    return props.storeName || page.props.storeName || 'Store';
});

// Filter state
const dateRange = ref(props.filters.date_range || 'this_month');
const status = ref(props.filters.status || 'all');
const paymentMethod = ref(props.filters.payment_method || 'all');
const search = ref(props.filters.search || '');
const chartView = ref(props.filters.chart_view || 'monthly');

// Date range options
const dateRangeOptions = [
    { value: 'today', label: 'Today' },
    { value: 'yesterday', label: 'Yesterday' },
    { value: 'this_week', label: 'This Week' },
    { value: 'this_month', label: 'This Month' },
    { value: 'last_month', label: 'Last Month' },
    { value: 'this_year', label: 'This Year' },
];

// Chart view options
const chartViewOptions = [
    { value: 'daily', label: 'Daily' },
    { value: 'weekly', label: 'Weekly' },
    { value: 'monthly', label: 'Monthly' },
    { value: 'yearly', label: 'Yearly' },
];

// Status options with icons
const statusOptions = [
    { value: 'all', label: 'All Status' },
    { value: 'pending', label: '🟡 Pending' },
    { value: 'processing', label: '🔵 Processing' },
    { value: 'shipped', label: '🟣 Shipped' },
    { value: 'delivered', label: '🟢 Delivered' },
    { value: 'cancelled', label: '🔴 Cancelled' },
];

// Payment method options
const paymentOptions = computed(() => {
    const options = [{ value: 'all', label: 'All Payment' }];
    if (props.paymentMethods && props.paymentMethods.length > 0) {
        props.paymentMethods.forEach(method => {
            const label = method.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
            options.push({ value: method, label: label });
        });
    }
    return options;
});

// Apply filters
const applyFilters = () => {
    router.get('/reports/sales', {
        date_range: dateRange.value,
        status: status.value,
        payment_method: paymentMethod.value,
        search: search.value,
        chart_view: chartView.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

// Clear all filters
const clearFilters = () => {
    dateRange.value = 'this_month';
    status.value = 'all';
    paymentMethod.value = 'all';
    search.value = '';
    chartView.value = 'monthly';
    
    applyFilters();
};

// Debounce search
let searchTimeout;
const onSearch = () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 500);
};

// Watch for filter changes
watch([dateRange, status, paymentMethod, chartView], () => {
    applyFilters();
});

// Get status badge class
const getStatusBadge = (status) => {
    const statusMap = {
        'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
        'processing': 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
        'shipped': 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400',
        'delivered': 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
        'cancelled': 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
        'completed': 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
    };
    return statusMap[status?.toLowerCase()] || 'bg-gray-100 text-gray-800 dark:bg-gray-700/30 dark:text-gray-400';
};

// Get status icon
const getStatusIcon = (status) => {
    const iconMap = {
        'pending': '🟡',
        'processing': '🔵',
        'shipped': '🟣',
        'delivered': '🟢',
        'cancelled': '🔴',
        'completed': '🟢',
    };
    return iconMap[status?.toLowerCase()] || '⚪';
};

// Check if order is deleted
const isDeleted = (order) => {
    return order.deleted_at === true;
};

// ========== EXPORT FUNCTIONS ==========
const exportPDF = () => {
    const params = new URLSearchParams({
        format: 'pdf',
        date_range: dateRange.value,
        status: status.value,
        payment_method: paymentMethod.value,
        search: search.value,
    });
    window.open(`/reports/sales/export?${params}`, '_blank');
};

const exportExcel = () => {
    const params = new URLSearchParams({
        format: 'excel',
        date_range: dateRange.value,
        status: status.value,
        payment_method: paymentMethod.value,
        search: search.value,
    });
    window.open(`/reports/sales/export?${params}`, '_blank');
};

const exportCSV = () => {
    const params = new URLSearchParams({
        format: 'csv',
        date_range: dateRange.value,
        status: status.value,
        payment_method: paymentMethod.value,
        search: search.value,
    });
    window.open(`/reports/sales/export?${params}`, '_blank');
};

// ========== PRINT FUNCTION - POPUP WINDOW ==========
const printReport = () => {
    const params = new URLSearchParams({
        date_range: dateRange.value,
        status: status.value,
        payment_method: paymentMethod.value,
        search: search.value,
        chart_view: chartView.value,
    });
    
    const url = `/reports/sales/print?${params}`;
    
    const printWindow = window.open(
        url,
        'PrintWindow',
        'width=800,height=600,scrollbars=yes,resizable=yes'
    );
    
    if (printWindow) {
        printWindow.focus();
    }
};

// Show export dropdown
const showExportDropdown = ref(false);

// Get max sales for chart
const maxSales = computed(() => {
    if (!props.chartData || props.chartData.length === 0) return 1;
    const max = Math.max(...props.chartData.map(d => d.sales));
    return max > 0 ? max : 1;
});

// Format currency
const formatCurrency = (amount) => {
    return '৳' + Number(amount || 0).toLocaleString();
};

// View order
const viewOrder = (order) => {
    console.log('View order:', order);
};
</script>

<template>
    <!-- ========== Head ট্যাগ - লোগো সরানো হয়েছে ========== -->
    <Head>
        <title>Sales Report - {{ storeName }}</title>
        <!-- লোগো সম্পূর্ণ রিমুভ করা হয়েছে -->
    </Head>

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <!-- ========== লোগো img ট্যাগ সরানো হয়েছে ========== -->
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold leading-tight text-gray-800 dark:text-gray-200">
                        📈 Sales Report
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">View and analyze your sales performance</p>
                </div>
                <div class="relative no-print">
                    <button @click="showExportDropdown = !showExportDropdown" 
                        class="px-6 py-2.5 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 font-semibold flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                        Export ▼
                    </button>
                    
                    <!-- Export Dropdown -->
                    <div v-if="showExportDropdown" 
                        class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-700 z-10 overflow-hidden">
                        <button @click="exportPDF" class="w-full px-4 py-2.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700 transition text-sm flex items-center gap-2 text-gray-700 dark:text-gray-200">
                            📄 PDF
                        </button>
                        <button @click="exportExcel" class="w-full px-4 py-2.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700 transition text-sm flex items-center gap-2 text-gray-700 dark:text-gray-200">
                            📊 Excel
                        </button>
                        <button @click="exportCSV" class="w-full px-4 py-2.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700 transition text-sm flex items-center gap-2 text-gray-700 dark:text-gray-200">
                            📋 CSV
                        </button>
                        <button @click="printReport" class="w-full px-4 py-2.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700 transition text-sm flex items-center gap-2 text-gray-700 dark:text-gray-200 border-t border-gray-200 dark:border-gray-700">
                            🖨️ Print
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <div class="py-4 sm:py-6">
            <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8">
                <!-- Stats Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-4 sm:p-6 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total Revenue</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ formatCurrency(stats.total_revenue) }}</p>
                        <span class="text-xs text-green-500 dark:text-green-400">↑ 12.5%</span>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-4 sm:p-6 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total Orders</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ stats.total_orders }}</p>
                        <span class="text-xs text-green-500 dark:text-green-400">↑ 8.3%</span>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-4 sm:p-6 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Average Order</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ formatCurrency(stats.average_order) }}</p>
                        <span class="text-xs text-green-500 dark:text-green-400">↑ 5.2%</span>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-4 sm:p-6 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Net Revenue</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ formatCurrency(stats.net_revenue) }}</p>
                        <span class="text-xs text-green-500 dark:text-green-400">↑ 9.7%</span>
                    </div>
                </div>

                <!-- Filter Bar -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-4 sm:p-6 mb-6 border border-gray-100 dark:border-gray-700 no-print">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        <!-- Date Range -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Date Range</label>
                            <select v-model="dateRange" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in dateRangeOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <!-- Status -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Status</label>
                            <select v-model="status" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <!-- Payment Method -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Payment</label>
                            <select v-model="paymentMethod" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in paymentOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <!-- Search -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Search</label>
                            <input v-model="search" @input="onSearch" type="text"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white text-sm"
                                placeholder="Search by order, customer, email...">
                        </div>

                        <!-- Filter & Clear Buttons -->
                        <div class="flex items-end gap-2">
                            <button @click="applyFilters" 
                                class="flex-1 px-4 py-2 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-xl transition-all duration-200 font-medium text-sm">
                                Apply Filter
                            </button>
                            <button @click="clearFilters" 
                                class="px-4 py-2 bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl transition-all duration-200 font-medium text-sm flex items-center gap-1">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                                Clear
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Chart Section -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700 p-4 sm:p-6 mb-6">
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-6">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Sales Overview</h3>
                        <div class="flex gap-2 mt-2 sm:mt-0">
                            <button v-for="option in chartViewOptions" :key="option.value"
                                @click="chartView = option.value"
                                class="px-3 py-1 text-sm rounded-lg transition-all duration-200"
                                :class="chartView === option.value ? 'bg-blue-500 text-white dark:bg-blue-600' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600'">
                                {{ option.label }}
                            </button>
                        </div>
                    </div>
                    
                    <!-- Chart Display -->
                    <div class="h-64 flex items-center justify-center bg-gray-50 dark:bg-gray-700/30 rounded-xl">
                        <div v-if="chartData && chartData.length > 0" class="w-full h-full p-4">
                            <div class="flex items-end justify-around h-full gap-2">
                                <div v-for="item in chartData" :key="item.label" class="flex flex-col items-center gap-2 w-full h-full justify-end">
                                    <div class="w-full bg-gradient-to-t from-blue-500 to-blue-400 hover:from-blue-600 hover:to-blue-500 transition-all duration-200 rounded-t-lg min-h-[4px]" 
                                         :style="{ 
                                             height: Math.max((item.sales / maxSales) * 90, 4) + '%' 
                                         }">
                                        <div class="text-center text-xs text-white font-medium pt-1 opacity-0 hover:opacity-100 transition-opacity">
                                            ৳{{ item.sales.toFixed(0) }}
                                        </div>
                                    </div>
                                    <span class="text-xs text-gray-600 dark:text-gray-400">{{ item.label }}</span>
                                </div>
                            </div>
                        </div>
                        <div v-else class="text-gray-400 dark:text-gray-500 text-center">
                            <span class="text-4xl">📊</span>
                            <p class="mt-2">No sales data available</p>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders Table -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700">
                    <div class="p-4 sm:p-6">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Recent Orders</h3>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Order ID</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Customer</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Items</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Payment</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Status</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Total</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Date</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="orders.data && orders.data.length > 0" 
                                        v-for="order in orders.data" :key="order.id" 
                                        class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/30 transition"
                                        :class="{ 'opacity-60 bg-red-50 dark:bg-red-900/10': order.deleted_at }">
                                        <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">
                                            {{ order.id }}
                                            <span v-if="order.deleted_at" class="ml-2 text-xs text-red-500 dark:text-red-400">🗑️</span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="text-gray-900 dark:text-white">{{ order.customer }}</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ order.email }}</div>
                                        </td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ order.items }}</td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ order.payment_method }}</td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 text-xs rounded-full flex items-center gap-1 w-fit"
                                                :class="getStatusBadge(order.status)">
                                                {{ getStatusIcon(order.status) }} {{ order.status }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-gray-900 dark:text-white font-semibold">{{ formatCurrency(order.amount) }}</td>
                                        <td class="py-3 px-4 text-gray-500 dark:text-gray-400 text-xs">{{ order.date }}</td>
                                        <td class="py-3 px-4">
                                            <button @click="viewOrder(order)" 
                                                class="text-blue-500 hover:text-blue-600 dark:text-blue-400 dark:hover:text-blue-300 transition" 
                                                title="View Order">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr v-else>
                                        <td colspan="8" class="py-6 text-center text-gray-500 dark:text-gray-400">
                                            <span class="text-2xl block mb-2">📭</span>
                                            No orders found
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div v-if="orders.data && orders.data.length > 0" class="flex flex-col sm:flex-row items-center justify-between mt-4 gap-2">
                            <div class="text-sm text-gray-500 dark:text-gray-400">
                                Showing {{ orders.from || 0 }} to {{ orders.to || 0 }} of {{ orders.total || 0 }} results
                                <span v-if="orders.total > 0" class="ml-2 text-xs text-gray-400 dark:text-gray-500">
                                    (including deleted orders)
                                </span>
                            </div>
                            <div class="flex gap-2 flex-wrap justify-center">
                                <button v-for="(link, index) in orders.links" :key="index"
                                    v-html="link.label"
                                    @click="link.url && router.visit(link.url)"
                                    class="px-3 py-1 rounded-lg text-sm transition-all duration-200"
                                    :class="link.active ? 'bg-blue-500 text-white dark:bg-blue-600' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600'"
                                    :disabled="!link.url">
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Print styles */
@media print {
    .no-print {
        display: none !important;
    }
}

/* Row highlight for deleted orders */
.bg-red-50 {
    background-color: #fef2f2;
}
.dark .bg-red-50 {
    background-color: rgba(239, 68, 68, 0.1);
}
</style>