<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

// Receive data from controller
const props = defineProps({
    payments: {
        type: Object,
        default: () => ({ data: [] })
    },
    stats: {
        type: Object,
        default: () => ({
            total_revenue: 0,
            total_paid: 0,
            pending_payment: 0,
            cod_orders: 0,
            cod_collection: 0,
            online_payments: 0,
            online_amount: 0,
            failed_payments: 0,
        })
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            payment_method: 'all',
            payment_status: 'all',
            date_range: 'all',
            sort_by: 'created_at',
            sort_order: 'desc',
        })
    },
    paymentMethods: {
        type: Array,
        default: () => []
    },
    paymentStatuses: {
        type: Array,
        default: () => []
    },
    // ========== লোগো এবং নামের জন্য props যোগ করা হয়েছে ==========
    storeLogo: {
        type: String,
        default: null
    },
    storeName: {
        type: String,
        default: 'Store'
    }
});

// ========== লোগো URL তৈরি করা হয়েছে ==========
const logoUrl = computed(() => {
    if (props.storeLogo) {
        return props.storeLogo;
    }
    return null;
});

// ========== স্টোর নাম ==========
const storeName = computed(() => {
    return props.storeName || 'Store';
});

// Local reactive data
const paymentsData = ref(props.payments.data || []);
const paymentsMeta = ref({
    from: props.payments.from || 0,
    to: props.payments.to || 0,
    total: props.payments.total || 0,
    links: props.payments.links || [],
});

// Update local data when props change
watch(() => props.payments, (newVal) => {
    paymentsData.value = newVal.data || [];
    paymentsMeta.value = {
        from: newVal.from || 0,
        to: newVal.to || 0,
        total: newVal.total || 0,
        links: newVal.links || [],
    };
}, { deep: true, immediate: true });

// Filter state
const search = ref(props.filters.search || '');
const paymentMethod = ref(props.filters.payment_method || 'all');
const paymentStatus = ref(props.filters.payment_status || 'all');
const dateRange = ref(props.filters.date_range || 'all');
const sortBy = ref(props.filters.sort_by || 'created_at');
const sortOrder = ref(props.filters.sort_order || 'desc');
const perPage = ref(10);

// Export dropdown
const showExportDropdown = ref(false);

// Payment method options
const paymentMethodOptions = computed(() => {
    const options = [{ value: 'all', label: 'All Payment Methods' }];
    if (props.paymentMethods && props.paymentMethods.length > 0) {
        props.paymentMethods.forEach(method => {
            const label = method.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
            options.push({ value: method, label: label });
        });
    }
    return options;
});

// Payment status options with proper icons
const paymentStatusOptions = [
    { value: 'all', label: 'All Payment Status' },
    { value: 'paid', label: '🟢 Paid' },
    { value: 'pending', label: '🟡 Pending' },
    { value: 'failed', label: '🔴 Failed' },
    { value: 'refunded', label: '🔵 Refunded' },
];

// Date range options
const dateRangeOptions = [
    { value: 'all', label: 'All Time' },
    { value: 'today', label: 'Today' },
    { value: 'yesterday', label: 'Yesterday' },
    { value: 'this_week', label: 'This Week' },
    { value: 'this_month', label: 'This Month' },
    { value: 'last_month', label: 'Last Month' },
    { value: 'this_year', label: 'This Year' },
];

// Sort options
const sortOptions = [
    { value: 'created_at', label: 'Payment Date' },
    { value: 'total', label: 'Amount' },
    { value: 'order_number', label: 'Order ID' },
    { value: 'full_name', label: 'Customer' },
];

const perPageOptions = [10, 25, 50, 100];

// Format currency
const formatCurrency = (amount) => {
    if (amount >= 1000000) {
        return '৳' + (amount / 1000000).toFixed(1) + 'M';
    } else if (amount >= 1000) {
        return '৳' + (amount / 1000).toFixed(1) + 'K';
    }
    return '৳' + Number(amount || 0).toFixed(2);
};

// Get status badge with proper colors
const getPaymentStatusBadge = (status) => {
    const statusMap = {
        'paid': 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
        'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
        'failed': 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
        'refunded': 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
    };
    return statusMap[status?.toLowerCase()] || 'bg-gray-100 text-gray-800 dark:bg-gray-700/30 dark:text-gray-400';
};

const getPaymentStatusIcon = (status) => {
    const iconMap = {
        'paid': '🟢',
        'pending': '🟡',
        'failed': '🔴',
        'refunded': '🔵',
    };
    return iconMap[status?.toLowerCase()] || '⚪';
};

// Get payment method icon
const getPaymentMethodIcon = (method) => {
    const iconMap = {
        'cash_on_delivery': '💵',
        'bkash': '🏦',
        'nagad': '📱',
        'sslcommerz': '🔒',
        'stripe': '💳',
        'paypal': '🌐',
    };
    return iconMap[method?.toLowerCase()] || '💳';
};

// Apply filters
const applyFilters = () => {
    router.get('/reports/payments', {
        search: search.value,
        payment_method: paymentMethod.value,
        payment_status: paymentStatus.value,
        date_range: dateRange.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
        per_page: perPage.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

// Clear all filters
const clearFilters = () => {
    search.value = '';
    paymentMethod.value = 'all';
    paymentStatus.value = 'all';
    dateRange.value = 'all';
    sortBy.value = 'created_at';
    sortOrder.value = 'desc';
    perPage.value = 10;
    
    // Apply the cleared filters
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
watch([paymentMethod, paymentStatus, dateRange, sortBy, sortOrder, perPage], () => {
    applyFilters();
});

// ========== EXPORT FUNCTIONS ==========
const exportPDF = () => {
    const params = new URLSearchParams({
        format: 'pdf',
        search: search.value,
        payment_method: paymentMethod.value,
        payment_status: paymentStatus.value,
        date_range: dateRange.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    });
    window.open(`/reports/payments/export?${params}`, '_blank');
};

const exportExcel = () => {
    const params = new URLSearchParams({
        format: 'excel',
        search: search.value,
        payment_method: paymentMethod.value,
        payment_status: paymentStatus.value,
        date_range: dateRange.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    });
    window.open(`/reports/payments/export?${params}`, '_blank');
};

const exportCSV = () => {
    const params = new URLSearchParams({
        format: 'csv',
        search: search.value,
        payment_method: paymentMethod.value,
        payment_status: paymentStatus.value,
        date_range: dateRange.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    });
    window.open(`/reports/payments/export?${params}`, '_blank');
};

// ========== PRINT FUNCTION - POPUP WINDOW ==========
const printReport = () => {
    const params = new URLSearchParams({
        search: search.value,
        payment_method: paymentMethod.value,
        payment_status: paymentStatus.value,
        date_range: dateRange.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    });
    
    const url = `/reports/payments/print?${params}`;
    
    const printWindow = window.open(
        url,
        'PrintWindow',
        'width=800,height=600,scrollbars=yes,resizable=yes'
    );
    
    if (printWindow) {
        printWindow.focus();
    }
};
// ========== PRINT FUNCTION END ==========

// View payment
const viewPayment = (payment) => {
    console.log('View payment:', payment);
};

// View invoice
const viewInvoice = (payment) => {
    console.log('View invoice:', payment);
};
</script>

<template>
    <!-- ========== আপডেটেড Head ট্যাগ ========== -->
    <Head>
        <title>Payment Report - {{ storeName }}</title>
        <!-- Favicon হিসেবে লোগো -->
        <link 
            v-if="logoUrl" 
            rel="icon" 
            :href="logoUrl" 
            type="image/png"
        />
        <link 
            v-if="logoUrl" 
            rel="shortcut icon" 
            :href="logoUrl" 
            type="image/png"
        />
        <link 
            v-if="logoUrl" 
            rel="apple-touch-icon" 
            :href="logoUrl"
        />
    </Head>

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold leading-tight text-gray-800 dark:text-gray-200">
                        💳 Payment Report
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Payment transactions and analytics</p>
                </div>
                <div class="relative">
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
                <!-- Summary Cards -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">💰 Total Revenue</p>
                        <p class="text-xl font-bold text-gray-900 dark:text-white">{{ formatCurrency(stats.total_revenue || 0) }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">✅ Paid Amount</p>
                        <p class="text-xl font-bold text-green-600 dark:text-green-400">{{ formatCurrency(stats.total_paid || 0) }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">⏳ Pending Amount</p>
                        <p class="text-xl font-bold text-yellow-600 dark:text-yellow-400">{{ formatCurrency(stats.pending_payment || 0) }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">💵 COD Orders</p>
                        <p class="text-xl font-bold text-blue-600 dark:text-blue-400">
                            {{ stats.cod_orders || 0 }} 
                            <span class="text-xs font-normal text-gray-500 dark:text-gray-400">Orders</span>
                            <span v-if="stats.cod_collection > 0" class="text-xs block font-normal text-gray-500 dark:text-gray-400">
                                ({{ formatCurrency(stats.cod_collection) }})
                            </span>
                        </p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🌐 Online Payments</p>
                        <p class="text-xl font-bold text-purple-600 dark:text-purple-400">
                            {{ stats.online_payments || 0 }}
                            <span class="text-xs font-normal text-gray-500 dark:text-gray-400">Orders</span>
                            <span v-if="stats.online_amount > 0" class="text-xs block font-normal text-gray-500 dark:text-gray-400">
                                ({{ formatCurrency(stats.online_amount) }})
                            </span>
                        </p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">❌ Failed Payments</p>
                        <p class="text-xl font-bold text-red-600 dark:text-red-400">{{ stats.failed_payments || 0 }}</p>
                    </div>
                </div>

                <!-- Filter Bar -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-4 sm:p-6 mb-6 border border-gray-100 dark:border-gray-700">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                        <!-- Search -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Search</label>
                            <input v-model="search" @input="onSearch" type="text"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white text-sm"
                                placeholder="Order ID / Invoice / Customer">
                        </div>

                        <!-- Payment Method -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Payment Method</label>
                            <select v-model="paymentMethod" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in paymentMethodOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <!-- Payment Status -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Payment Status</label>
                            <select v-model="paymentStatus" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in paymentStatusOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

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

                        <!-- Sort By -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Sort By</label>
                            <div class="flex gap-2">
                                <select v-model="sortBy" 
                                    class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                    <option v-for="option in sortOptions" :key="option.value" :value="option.value">
                                        {{ option.label }}
                                    </option>
                                </select>
                                <button @click="sortOrder = sortOrder === 'asc' ? 'desc' : 'asc'" 
                                    class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition bg-gray-50 dark:bg-gray-700"
                                    :title="sortOrder === 'asc' ? 'Ascending' : 'Descending'">
                                    <span class="text-lg font-bold text-gray-700 dark:text-white">
                                        {{ sortOrder === 'asc' ? '↑' : '↓' }}
                                    </span>
                                </button>
                            </div>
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

                <!-- Payment Table -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700">
                    <div class="p-4 sm:p-6">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Payment Transactions</h3>
                            <div class="text-sm text-gray-500 dark:text-gray-400 mt-2 sm:mt-0">
                                Showing {{ paymentsMeta.from || 0 }} to {{ paymentsMeta.to || 0 }} of {{ paymentsMeta.total || 0 }} payments
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Invoice</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Order ID</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Customer</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Method</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Transaction ID</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Amount</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Status</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Date</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="paymentsData && paymentsData.length > 0" 
                                        v-for="payment in paymentsData" 
                                        :key="payment.id" 
                                        class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                                        <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">{{ payment.invoice || 'N/A' }}</td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ payment.order_id }}</td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ payment.customer }}</td>
                                        <td class="py-3 px-4">
                                            <span class="flex items-center gap-1 text-gray-700 dark:text-gray-300">
                                                {{ getPaymentMethodIcon(payment.method) }}
                                                {{ payment.method_label || payment.method }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400 text-xs">{{ payment.transaction_id || '—' }}</td>
                                        <td class="py-3 px-4 text-gray-900 dark:text-white font-semibold">{{ formatCurrency(payment.amount) }}</td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 text-xs rounded-full flex items-center gap-1 w-fit"
                                                :class="getPaymentStatusBadge(payment.status)">
                                                {{ getPaymentStatusIcon(payment.status) }} {{ payment.status }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-gray-500 dark:text-gray-400 text-xs">{{ payment.date }}</td>
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2">
                                                <button @click="viewPayment(payment)" 
                                                    class="text-blue-500 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 transition" 
                                                    title="View Payment">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                    </svg>
                                                </button>
                                                <button @click="viewInvoice(payment)" 
                                                    class="text-purple-500 hover:text-purple-700 dark:text-purple-400 dark:hover:text-purple-300 transition" 
                                                    title="View Invoice">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-else>
                                        <td colspan="9" class="py-6 text-center text-gray-500 dark:text-gray-400">
                                            <span class="text-2xl block mb-2">📭</span>
                                            No payments found
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div v-if="paymentsData && paymentsData.length > 0" class="flex flex-col sm:flex-row items-center justify-between mt-4 gap-2">
                            <div class="flex items-center gap-2">
                                <span class="text-sm text-gray-500 dark:text-gray-400">Rows per page:</span>
                                <select v-model="perPage" 
                                    class="px-2 py-1 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                    <option v-for="option in perPageOptions" :key="option" :value="option">
                                        {{ option }}
                                    </option>
                                </select>
                            </div>
                            <div class="flex gap-2 flex-wrap justify-center">
                                <button v-for="(link, index) in paymentsMeta.links" :key="index"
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