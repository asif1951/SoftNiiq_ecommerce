<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, watch, computed, onMounted } from 'vue';

const props = defineProps({
    orders: {
        type: Object,
        default: () => ({ data: [] })
    },
    stats: {
        type: Object,
        default: () => ({
            total: 0,
            pending: 0,
            processing: 0,
            shipped: 0,
            delivered: 0,
            cancelled: 0,
            returned: 0,
            revenue: 0,
        })
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            date_range: 'all',
            status: 'all',
            payment_method: 'all',
            payment_status: 'all',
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

const ordersData = ref(props.orders.data || []);
const ordersMeta = ref({
    from: props.orders.from || 0,
    to: props.orders.to || 0,
    total: props.orders.total || 0,
    links: props.orders.links || [],
});

watch(() => props.orders, (newVal) => {
    ordersData.value = newVal.data || [];
    ordersMeta.value = {
        from: newVal.from || 0,
        to: newVal.to || 0,
        total: newVal.total || 0,
        links: newVal.links || [],
    };
}, { deep: true, immediate: true });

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

const search = ref(props.filters.search || '');
const dateRange = ref(props.filters.date_range || 'all');
const status = ref(props.filters.status || 'all');
const paymentMethod = ref(props.filters.payment_method || 'all');
const paymentStatus = ref(props.filters.payment_status || 'all');
const perPage = ref(10);
const showExportDropdown = ref(false);

const statusOptions = [
    { value: 'all', label: 'All Orders' },
    { value: 'pending', label: '🟡 Pending' },
    { value: 'processing', label: '🔵 Processing' },
    { value: 'shipped', label: '🟣 Shipped' },
    { value: 'delivered', label: '🟢 Delivered' },
    { value: 'cancelled', label: '🔴 Cancelled' },
    { value: 'returned', label: '🔄 Returned' },
];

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

const paymentStatusOptions = [
    { value: 'all', label: 'All Payment Status' },
    { value: 'paid', label: '✅ Paid' },
    { value: 'pending', label: '⏳ Pending' },
    { value: 'failed', label: '❌ Failed' },
    { value: 'refunded', label: '🔄 Refunded' },
];

const dateRangeOptions = [
    { value: 'all', label: 'All Time' },
    { value: 'today', label: 'Today' },
    { value: 'yesterday', label: 'Yesterday' },
    { value: 'this_week', label: 'This Week' },
    { value: 'this_month', label: 'This Month' },
    { value: 'last_month', label: 'Last Month' },
    { value: 'this_year', label: 'This Year' },
];

const perPageOptions = [10, 25, 50, 100];

const getStatusBadge = (status) => {
    const statusMap = {
        'pending': 'bg-yellow-100 text-yellow-800',
        'processing': 'bg-blue-100 text-blue-800',
        'shipped': 'bg-purple-100 text-purple-800',
        'delivered': 'bg-green-100 text-green-800',
        'cancelled': 'bg-red-100 text-red-800',
        'returned': 'bg-orange-100 text-orange-800',
        'completed': 'bg-green-100 text-green-800',
    };
    return statusMap[status?.toLowerCase()] || 'bg-gray-100 text-gray-800';
};

const getStatusIcon = (status) => {
    const iconMap = {
        'pending': '🟡',
        'processing': '🔵',
        'shipped': '🟣',
        'delivered': '🟢',
        'cancelled': '🔴',
        'returned': '🔄',
        'completed': '🟢',
    };
    return iconMap[status?.toLowerCase()] || '⚪';
};

const getPaymentStatusBadge = (status) => {
    const statusMap = {
        'paid': 'bg-green-100 text-green-800',
        'pending': 'bg-yellow-100 text-yellow-800',
        'failed': 'bg-red-100 text-red-800',
        'refunded': 'bg-orange-100 text-orange-800',
    };
    return statusMap[status?.toLowerCase()] || 'bg-gray-100 text-gray-800';
};

const formatCurrency = (amount) => {
    return '৳' + Number(amount || 0).toFixed(2);
};

const applyFilters = () => {
    router.get('/reports/orders', {
        search: search.value,
        date_range: dateRange.value,
        status: status.value,
        payment_method: paymentMethod.value,
        payment_status: paymentStatus.value,
        per_page: perPage.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

let searchTimeout;
const onSearch = () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 500);
};

watch([dateRange, status, paymentMethod, paymentStatus, perPage], () => {
    applyFilters();
});

const viewOrder = (order) => {
    router.visit(`/orders/${order.id}`);
};

const exportPDF = () => {
    const params = new URLSearchParams({
        format: 'pdf',
        search: search.value,
        date_range: dateRange.value,
        status: status.value,
        payment_method: paymentMethod.value,
        payment_status: paymentStatus.value,
    });
    window.open(`/reports/orders/export?${params}`, '_blank');
};

const exportExcel = () => {
    const params = new URLSearchParams({
        format: 'excel',
        search: search.value,
        date_range: dateRange.value,
        status: status.value,
        payment_method: paymentMethod.value,
        payment_status: paymentStatus.value,
    });
    window.open(`/reports/orders/export?${params}`, '_blank');
};

const exportCSV = () => {
    const params = new URLSearchParams({
        format: 'csv',
        search: search.value,
        date_range: dateRange.value,
        status: status.value,
        payment_method: paymentMethod.value,
        payment_status: paymentStatus.value,
    });
    window.open(`/reports/orders/export?${params}`, '_blank');
};

const printReport = () => {
    const params = new URLSearchParams({
        search: search.value,
        date_range: dateRange.value,
        status: status.value,
        payment_method: paymentMethod.value,
        payment_status: paymentStatus.value,
    });
    
    const url = `/reports/orders/print?${params}`;
    
    const printWindow = window.open(
        url,
        'PrintWindow',
        'width=800,height=600,scrollbars=yes,resizable=yes'
    );
    
    if (printWindow) {
        printWindow.focus();
    }
};

onMounted(() => {
    console.log('Order Report Loaded');
    console.log('Orders:', ordersData.value);
    console.log('Stats:', props.stats);
});
</script>

<template>
    <!-- ========== আপডেটেড Head ট্যাগ ========== -->
    <Head>
        <title>Order Report - {{ storeName }}</title>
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
                        📦 Order Report
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Track and manage all orders</p>
                </div>
                <div class="relative">
                    <button @click="showExportDropdown = !showExportDropdown" 
                        class="px-6 py-2.5 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 font-semibold flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                        Export ▼
                    </button>
                    
                    <!-- Export Dropdown - Light & Dark Mode Support -->
                    <div v-if="showExportDropdown" 
                        class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-700 z-10 overflow-hidden">
                        <button @click="exportPDF" 
                            class="w-full px-4 py-2.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700 transition text-sm flex items-center gap-2 text-gray-700 dark:text-gray-200">
                            📄 PDF
                        </button>
                        <button @click="exportExcel" 
                            class="w-full px-4 py-2.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700 transition text-sm flex items-center gap-2 text-gray-700 dark:text-gray-200">
                            📊 Excel
                        </button>
                        <button @click="exportCSV" 
                            class="w-full px-4 py-2.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700 transition text-sm flex items-center gap-2 text-gray-700 dark:text-gray-200">
                            📋 CSV
                        </button>
                        <button @click="printReport" 
                            class="w-full px-4 py-2.5 text-left hover:bg-gray-100 dark:hover:bg-gray-700 transition text-sm flex items-center gap-2 border-t border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200">
                            🖨️ Print
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <div class="py-4 sm:py-6">
            <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8">
                <!-- Summary Cards -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-8 gap-3 mb-6">
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Total Orders</p>
                        <p class="text-xl font-bold text-gray-900 dark:text-white">{{ stats.total || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🟡 Pending</p>
                        <p class="text-xl font-bold text-yellow-600">{{ stats.pending || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🔵 Processing</p>
                        <p class="text-xl font-bold text-blue-600">{{ stats.processing || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🟣 Shipped</p>
                        <p class="text-xl font-bold text-purple-600">{{ stats.shipped || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🟢 Delivered</p>
                        <p class="text-xl font-bold text-green-600">{{ stats.delivered || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🔴 Cancelled</p>
                        <p class="text-xl font-bold text-red-600">{{ stats.cancelled || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🔄 Returned</p>
                        <p class="text-xl font-bold text-orange-600">{{ stats.returned || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border-2 border-emerald-500 dark:border-emerald-400 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">💰 Revenue</p>
                        <p class="text-xl font-bold text-emerald-600 dark:text-emerald-400">{{ formatCurrency(stats.revenue || 0) }}</p>
                    </div>
                </div>

                <!-- Filter Bar -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-4 sm:p-6 mb-6 border border-gray-100 dark:border-gray-700">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Search</label>
                            <input v-model="search" @input="onSearch" type="text"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white text-sm"
                                placeholder="Order ID / Customer / Phone">
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Date Range</label>
                            <select v-model="dateRange" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in dateRangeOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Order Status</label>
                            <select v-model="status" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Payment Method</label>
                            <select v-model="paymentMethod" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in paymentMethodOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Payment Status</label>
                            <select v-model="paymentStatus" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in paymentStatusOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <div class="flex items-end">
                            <button @click="applyFilters" 
                                class="w-full px-4 py-2 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-xl transition-all duration-200 font-medium text-sm">
                                Apply Filter
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700">
                    <div class="p-4 sm:p-6">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Order List</h3>
                            <div class="text-sm text-gray-500 dark:text-gray-400 mt-2 sm:mt-0">
                                Showing {{ ordersMeta.from || 0 }} to {{ ordersMeta.to || 0 }} of {{ ordersMeta.total || 0 }} orders
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Order ID</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Customer</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Phone</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Items</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Total</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Payment</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Payment Status</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Status</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Date</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="ordersData && ordersData.length > 0" 
                                        v-for="order in ordersData" 
                                        :key="order.id" 
                                        class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                                        <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">#{{ order.id }}</td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ order.customer }}</td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ order.phone || 'N/A' }}</td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ order.items || 0 }}</td>
                                        <td class="py-3 px-4 text-gray-900 dark:text-white font-semibold">{{ formatCurrency(order.total) }}</td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ order.payment_method || 'Cash' }}</td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 text-xs rounded-full"
                                                :class="getPaymentStatusBadge(order.payment_status)">
                                                {{ order.payment_status || 'N/A' }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 text-xs rounded-full flex items-center gap-1 w-fit"
                                                :class="getStatusBadge(order.status)">
                                                {{ getStatusIcon(order.status) }} {{ order.status }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-gray-500 dark:text-gray-400 text-xs">{{ order.date }}</td>
                                        <td class="py-3 px-4">
                                            <button @click="viewOrder(order)" 
                                                class="text-blue-500 hover:text-blue-700 transition" 
                                                title="View Order">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr v-else>
                                        <td colspan="10" class="py-6 text-center text-gray-500 dark:text-gray-400">
                                            <span class="text-2xl block mb-2">📭</span>
                                            No orders found
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div v-if="ordersData && ordersData.length > 0" class="flex flex-col sm:flex-row items-center justify-between mt-4 gap-2">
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
                                <button v-for="(link, index) in ordersMeta.links" :key="index"
                                    v-html="link.label"
                                    @click="link.url && router.visit(link.url)"
                                    class="px-3 py-1 rounded-lg text-sm transition-all duration-200"
                                    :class="link.active ? 'bg-blue-500 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600'"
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