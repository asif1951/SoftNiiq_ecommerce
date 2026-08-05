<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

// Receive data from controller
const props = defineProps({
    customers: {
        type: Object,
        default: () => ({ data: [] })
    },
    stats: {
        type: Object,
        default: () => ({
            total_customers: 0,
            new_customers: 0,
            repeat_customers: 0,
            top_customers: 0,
            total_spent: 0,
            total_orders: 0,
        })
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            customer_type: 'all',
            status: 'all',
            date_range: 'all',
            sort_by: 'spent',
            sort_order: 'desc',
        })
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
const customersData = ref(props.customers.data || []);
const customersMeta = ref({
    from: props.customers.from || 0,
    to: props.customers.to || 0,
    total: props.customers.total || 0,
    links: props.customers.links || [],
});

// Update local data when props change
watch(() => props.customers, (newVal) => {
    customersData.value = newVal.data || [];
    customersMeta.value = {
        from: newVal.from || 0,
        to: newVal.to || 0,
        total: newVal.total || 0,
        links: newVal.links || [],
    };
}, { deep: true, immediate: true });

// Filter state
const search = ref(props.filters.search || '');
const customerType = ref(props.filters.customer_type || 'all');
const status = ref(props.filters.status || 'all');
const dateRange = ref(props.filters.date_range || 'all');
const sortBy = ref(props.filters.sort_by || 'spent');
const sortOrder = ref(props.filters.sort_order || 'desc');
const perPage = ref(10);

// Export dropdown
const showExportDropdown = ref(false);

// Customer type options
const customerTypeOptions = [
    { value: 'all', label: 'All Customers' },
    { value: 'new', label: '🆕 New Customers' },
    { value: 'repeat', label: '🔄 Repeat Customers' },
    { value: 'top', label: '⭐ Top Customers' },
];

// Status options
const statusOptions = [
    { value: 'all', label: 'All Status' },
    { value: 'active', label: '🟢 Active' },
    { value: 'inactive', label: '🔴 Inactive' },
    { value: 'suspended', label: '🟠 Suspended' },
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
    { value: 'spent', label: 'Total Spent' },
    { value: 'orders', label: 'Total Orders' },
    { value: 'avg_order', label: 'Average Order' },
    { value: 'last_order', label: 'Last Order' },
    { value: 'created_at', label: 'Join Date' },
    { value: 'name', label: 'Customer Name' },
    { value: 'status', label: 'Status' },
];

const perPageOptions = [10, 25, 50, 100];

// Find top customer (highest spender)
const topCustomerId = computed(() => {
    if (!customersData.value || customersData.value.length === 0) return null;
    let maxSpent = 0;
    let topId = null;
    customersData.value.forEach(customer => {
        const spent = parseFloat(customer.spent) || 0;
        if (spent > maxSpent) {
            maxSpent = spent;
            topId = customer.id;
        }
    });
    return topId;
});

// Format currency with hover support
const formatCurrency = (amount) => {
    const num = parseFloat(amount) || 0;
    if (num >= 1000000) {
        return { display: '৳' + (num / 1000000).toFixed(1) + 'M', full: '৳' + num.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",") };
    } else if (num >= 1000) {
        return { display: '৳' + (num / 1000).toFixed(1) + 'K', full: '৳' + num.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",") };
    }
    return { display: '৳' + num.toFixed(2), full: '৳' + num.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",") };
};

// Get status badge
const getStatusBadge = (status) => {
    const statusMap = {
        'active': 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
        'inactive': 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
        'pending': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
        'suspended': 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-400',
    };
    return statusMap[status?.toLowerCase()] || 'bg-gray-100 text-gray-800 dark:bg-gray-700/30 dark:text-gray-400';
};

const getStatusIcon = (status) => {
    const iconMap = {
        'active': '🟢',
        'inactive': '🔴',
        'pending': '🟡',
        'suspended': '🟠',
    };
    return iconMap[status?.toLowerCase()] || '⚪';
};

// Get customer type badge
const getCustomerTypeBadge = (customer) => {
    const orders = parseInt(customer.orders) || 0;
    const spent = parseFloat(customer.spent) || 0;
    
    if (orders === 0) {
        return { label: '🆕 New', class: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400' };
    } else if (orders > 0) {
        return { label: '🔄 Repeat', class: 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400' };
    }
    return { label: 'N/A', class: 'bg-gray-100 text-gray-800 dark:bg-gray-700/30 dark:text-gray-400' };
};

// Get initials for avatar
const getInitials = (name) => {
    if (!name) return '?';
    const parts = name.split(' ');
    if (parts.length === 1) return parts[0].charAt(0).toUpperCase();
    return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
};

// Truncate text
const truncateText = (text, length = 25) => {
    if (!text) return '';
    return text.length > length ? text.substring(0, length) + '...' : text;
};

// Format date - "Jul 06, 2026" format
const formatDate = (date) => {
    if (!date) return 'N/A';
    try {
        const d = new Date(date);
        if (isNaN(d.getTime())) return 'N/A';
        return d.toLocaleDateString('en-US', { 
            month: 'short', 
            day: '2-digit', 
            year: 'numeric' 
        });
    } catch (e) {
        return 'N/A';
    }
};

// Format date for Last Order column
const formatLastOrderDate = (date) => {
    if (!date) return 'N/A';
    try {
        const d = new Date(date);
        if (isNaN(d.getTime())) return 'N/A';
        return d.toLocaleDateString('en-US', { 
            day: '2-digit', 
            month: 'short', 
            year: 'numeric' 
        });
    } catch (e) {
        return 'N/A';
    }
};

// Check if customer has zero orders
const hasZeroOrders = (customer) => {
    return parseInt(customer.orders) === 0;
};

// Apply filters
const applyFilters = () => {
    router.get('/reports/customers', {
        search: search.value,
        customer_type: customerType.value,
        status: status.value,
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
    customerType.value = 'all';
    status.value = 'all';
    dateRange.value = 'all';
    sortBy.value = 'spent';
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
watch([customerType, status, dateRange, sortBy, sortOrder, perPage], () => {
    applyFilters();
});

// ========== EXPORT FUNCTIONS ==========
const exportPDF = () => {
    const params = new URLSearchParams({
        format: 'pdf',
        search: search.value,
        customer_type: customerType.value,
        status: status.value,
        date_range: dateRange.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    });
    window.open(`/reports/customers/export?${params}`, '_blank');
};

const exportExcel = () => {
    const params = new URLSearchParams({
        format: 'excel',
        search: search.value,
        customer_type: customerType.value,
        status: status.value,
        date_range: dateRange.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    });
    window.open(`/reports/customers/export?${params}`, '_blank');
};

const exportCSV = () => {
    const params = new URLSearchParams({
        format: 'csv',
        search: search.value,
        customer_type: customerType.value,
        status: status.value,
        date_range: dateRange.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    });
    window.open(`/reports/customers/export?${params}`, '_blank');
};

// ========== PRINT FUNCTION - POPUP WINDOW ==========
const printReport = () => {
    const params = new URLSearchParams({
        search: search.value,
        customer_type: customerType.value,
        status: status.value,
        date_range: dateRange.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    });
    
    const url = `/reports/customers/print?${params}`;
    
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

// View customer
const viewCustomer = (customer) => {
    router.get(`/reports/customers/${customer.id}`);
};

// View orders
const viewOrders = (customer) => {
    router.get(`/reports/customers/${customer.id}/orders`);
};
</script>

<template>
    <!-- ========== আপডেটেড Head ট্যাগ ========== -->
    <Head>
        <title>Customer Report - {{ storeName }}</title>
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
                        👥 Customer Report
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Customer insights and analytics</p>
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
                        <p class="text-xs text-gray-500 dark:text-gray-400">👥 Total Customers</p>
                        <p class="text-xl font-bold text-gray-900 dark:text-white">{{ stats.total_customers || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🆕 New Customers</p>
                        <p class="text-xl font-bold text-blue-600 dark:text-blue-400">{{ stats.new_customers || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🔄 Repeat Customers</p>
                        <p class="text-xl font-bold text-purple-600 dark:text-purple-400">{{ stats.repeat_customers || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">⭐ Top Customers</p>
                        <p class="text-xl font-bold text-yellow-600 dark:text-yellow-400">{{ stats.top_customers || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">💰 Total Spend</p>
                        <p class="text-xl font-bold text-gray-900 dark:text-white">{{ formatCurrency(stats.total_spent || 0).display }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">📦 Total Orders</p>
                        <p class="text-xl font-bold text-gray-900 dark:text-white">{{ stats.total_orders || 0 }}</p>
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
                                placeholder="Name / Email">
                        </div>

                        <!-- Customer Type -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Customer Type</label>
                            <select v-model="customerType" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in customerTypeOptions" :key="option.value" :value="option.value">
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

                <!-- Customer Table -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700">
                    <div class="p-4 sm:p-6">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Customer List</h3>
                            <div class="text-sm text-gray-500 dark:text-gray-400 mt-2 sm:mt-0">
                                Showing {{ customersMeta.from || 0 }} to {{ customersMeta.to || 0 }} of {{ customersMeta.total || 0 }} customers
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Customer</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Email</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Type</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Orders</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Total Spent</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Avg. Order</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Last Order</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Joined</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Status</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="customersData && customersData.length > 0" 
                                        v-for="customer in customersData" 
                                        :key="customer.id" 
                                        class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/30 transition"
                                        :class="[
                                            hasZeroOrders(customer) ? 'bg-gray-50 dark:bg-gray-800/50' : '',
                                            topCustomerId === customer.id ? 'bg-gradient-to-r from-yellow-50 to-orange-50 dark:from-yellow-900/10 dark:to-orange-900/10' : ''
                                        ]">
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2">
                                                <div class="w-8 h-8 rounded-full bg-gradient-to-r from-blue-500 to-purple-600 flex items-center justify-center text-white text-xs font-bold">
                                                    {{ getInitials(customer.name) }}
                                                </div>
                                                <span class="font-medium text-gray-900 dark:text-white" :title="customer.name">
                                                    {{ truncateText(customer.name, 20) }}
                                                </span>
                                                <!-- Top Customer Badge -->
                                                <span v-if="topCustomerId === customer.id" 
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-bold bg-yellow-400 text-yellow-900 rounded-full shadow-md animate-pulse">
                                                    🏆 Top
                                                </span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ truncateText(customer.email, 25) || 'N/A' }}</td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 text-xs rounded-full flex items-center gap-1 w-fit"
                                                :class="getCustomerTypeBadge(customer).class">
                                                {{ getCustomerTypeBadge(customer).label }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-gray-900 dark:text-white font-semibold">
                                            {{ customer.orders || 0 }}
                                            <span v-if="hasZeroOrders(customer)" class="text-xs text-gray-500 dark:text-gray-400 block">
                                                🟡 No Orders Yet
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="text-gray-900 dark:text-white font-semibold relative group cursor-help">
                                                {{ formatCurrency(customer.spent || 0).display }}
                                                <span class="absolute bottom-full left-1/2 transform -translate-x-1/2 mb-2 hidden group-hover:block bg-gray-900 dark:bg-gray-700 text-white text-xs px-3 py-2 rounded-lg shadow-xl whitespace-nowrap z-10">
                                                    {{ formatCurrency(customer.spent || 0).full }}
                                                    <span class="absolute top-full left-1/2 transform -translate-x-1/2 -mt-1 border-4 border-transparent border-t-gray-900 dark:border-t-gray-700"></span>
                                                </span>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ formatCurrency(customer.avg_order || 0).display }}</td>
                                        <td class="py-3 px-4 text-gray-500 dark:text-gray-400 text-xs">{{ formatLastOrderDate(customer.last_order) }}</td>
                                        <td class="py-3 px-4 text-gray-500 dark:text-gray-400 text-xs">
                                            {{ formatDate(customer.join_date || customer.created_at) }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 text-xs rounded-full flex items-center gap-1 w-fit"
                                                :class="getStatusBadge(customer.status)">
                                                {{ getStatusIcon(customer.status) }} {{ customer.status || 'Active' }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2">
                                                <button @click="viewCustomer(customer)" 
                                                    class="text-blue-500 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 transition p-1 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg" 
                                                    title="View Customer">
                                                    👁
                                                </button>
                                                <button @click="viewOrders(customer)" 
                                                    class="text-green-500 hover:text-green-700 dark:text-green-400 dark:hover:text-green-300 transition p-1 hover:bg-green-50 dark:hover:bg-green-900/20 rounded-lg" 
                                                    title="View Orders">
                                                    📦
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-else>
                                        <td colspan="10" class="py-6 text-center text-gray-500 dark:text-gray-400">
                                            <span class="text-2xl block mb-2">📭</span>
                                            No customers found
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div v-if="customersData && customersData.length > 0" class="flex flex-col sm:flex-row items-center justify-between mt-4 gap-2">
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
                                <button v-for="(link, index) in customersMeta.links" :key="index"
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
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}
.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}
</style>