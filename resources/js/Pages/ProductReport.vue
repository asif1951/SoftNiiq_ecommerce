<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

// Receive data from controller
const props = defineProps({
    products: {
        type: Object,
        default: () => ({ data: [] })
    },
    stats: {
        type: Object,
        default: () => ({
            total_products: 0,
            active_products: 0,
            inactive_products: 0,
            best_sellers: 0,
            total_sales: 0,
            average_price: 0,
            total_units_sold: 0,
        })
    },
    categories: {
        type: Array,
        default: () => []
    },
    brands: {
        type: Array,
        default: () => []
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            category: 'all',
            brand: 'all',
            product_status: 'all',
            stock_status: 'all',
            date_range: 'all',
            sort_by: 'sold_count',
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
const productsData = ref(props.products.data || []);
const productsMeta = ref({
    from: props.products.from || 0,
    to: props.products.to || 0,
    total: props.products.total || 0,
    links: props.products.links || [],
});

// Update local data when props change
watch(() => props.products, (newVal) => {
    productsData.value = newVal.data || [];
    productsMeta.value = {
        from: newVal.from || 0,
        to: newVal.to || 0,
        total: newVal.total || 0,
        links: newVal.links || [],
    };
}, { deep: true, immediate: true });

// Filter state
const search = ref(props.filters.search || '');
const category = ref(props.filters.category || 'all');
const brand = ref(props.filters.brand || 'all');
const productStatus = ref(props.filters.product_status || 'all');
const stockStatus = ref(props.filters.stock_status || 'all');
const dateRange = ref(props.filters.date_range || 'all');
const sortBy = ref(props.filters.sort_by || 'sold_count');
const sortOrder = ref(props.filters.sort_order || 'desc');
const perPage = ref(10);

// Export dropdown
const showExportDropdown = ref(false);

// Status options
const productStatusOptions = [
    { value: 'all', label: 'All Status' },
    { value: 'active', label: '🟢 Active' },
    { value: 'inactive', label: '🔴 Inactive' },
];

const stockStatusOptions = [
    { value: 'all', label: 'All Stock' },
    { value: 'in_stock', label: '🟢 In Stock' },
    { value: 'low_stock', label: '🟡 Low Stock' },
    { value: 'out_of_stock', label: '🔴 Out of Stock' },
];

const sortOptions = [
    { value: 'product_name', label: 'Product Name' },
    { value: 'price', label: 'Current Price' },
    { value: 'stock_quantity', label: 'Stock' },
    { value: 'sold_count', label: 'Sold' },
    { value: 'revenue', label: 'Revenue' },
    { value: 'avg_sale_price', label: 'Avg. Sale Price' },
    { value: 'rating', label: 'Rating' },
    { value: 'created_at', label: 'Date Added' },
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

// Category options
const categoryOptions = computed(() => {
    const options = [{ value: 'all', label: 'All Categories' }];
    if (props.categories && props.categories.length > 0) {
        props.categories.forEach(cat => {
            options.push({ value: cat.id, label: cat.name });
        });
    }
    return options;
});

// Brand options
const brandOptions = computed(() => {
    const options = [{ value: 'all', label: 'All Brands' }];
    if (props.brands && props.brands.length > 0) {
        props.brands.forEach(b => {
            options.push({ value: b.id, label: b.name });
        });
    }
    return options;
});

// Format currency
const formatCurrency = (amount) => {
    if (amount >= 1000000) {
        return '৳' + (amount / 1000000).toFixed(1) + 'M';
    } else if (amount >= 1000) {
        return '৳' + (amount / 1000).toFixed(1) + 'K';
    }
    return '৳' + Number(amount || 0).toFixed(2);
};

// Truncate text
const truncateText = (text, length = 25) => {
    if (!text) return '';
    return text.length > length ? text.substring(0, length) + '...' : text;
};

// Get status badge with emoji - with dark mode support
const getProductStatusBadge = (status) => {
    const statusMap = {
        'active': { bg: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400', icon: '🟢', label: 'Active' },
        'inactive': { bg: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400', icon: '🔴', label: 'Inactive' },
        'draft': { bg: 'bg-gray-100 text-gray-800 dark:bg-gray-700/30 dark:text-gray-400', icon: '⚪', label: 'Draft' },
    };
    const result = statusMap[status?.toLowerCase()] || statusMap['draft'];
    return result;
};

const getStockStatusBadge = (stock) => {
    if (stock <= 0) return 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400';
    if (stock < 10) return 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400';
    return 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400';
};

const getStockStatusIcon = (stock) => {
    if (stock <= 0) return '🔴';
    if (stock < 10) return '🟡';
    return '🟢';
};

// Get sale price badge - with dark mode support
const getSalePriceBadge = (currentPrice, avgSalePrice) => {
    if (!avgSalePrice || avgSalePrice === 0) return 'text-gray-500 dark:text-gray-400';
    if (avgSalePrice < currentPrice) return 'text-red-500 dark:text-red-400';
    if (avgSalePrice > currentPrice) return 'text-green-500 dark:text-green-400';
    return 'text-gray-500 dark:text-gray-400';
};

// Get sale price label
const getSalePriceLabel = (currentPrice, avgSalePrice) => {
    if (!avgSalePrice || avgSalePrice === 0) return '';
    if (avgSalePrice < currentPrice) return '📉 Discounted';
    if (avgSalePrice > currentPrice) return '📈 Premium';
    return '✓ Same as current';
};

// Apply filters
const applyFilters = () => {
    router.get('/reports/products', {
        search: search.value,
        category: category.value,
        brand: brand.value,
        product_status: productStatus.value,
        stock_status: stockStatus.value,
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
    category.value = 'all';
    brand.value = 'all';
    productStatus.value = 'all';
    stockStatus.value = 'all';
    dateRange.value = 'all';
    sortBy.value = 'sold_count';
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
watch([category, brand, productStatus, stockStatus, dateRange, sortBy, sortOrder, perPage], () => {
    applyFilters();
});

// Export functions
const exportPDF = () => {
    window.open('/reports/products/export?format=pdf&' + new URLSearchParams({
        search: search.value,
        category: category.value,
        brand: brand.value,
        product_status: productStatus.value,
        stock_status: stockStatus.value,
        date_range: dateRange.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    }), '_blank');
};

const exportExcel = () => {
    window.open('/reports/products/export?format=excel&' + new URLSearchParams({
        search: search.value,
        category: category.value,
        brand: brand.value,
        product_status: productStatus.value,
        stock_status: stockStatus.value,
        date_range: dateRange.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    }), '_blank');
};

const exportCSV = () => {
    window.open('/reports/products/export?format=csv&' + new URLSearchParams({
        search: search.value,
        category: category.value,
        brand: brand.value,
        product_status: productStatus.value,
        stock_status: stockStatus.value,
        date_range: dateRange.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    }), '_blank');
};

// ========== PRINT FUNCTION - PRODUCT REPORT ==========
const printReport = () => {
    const params = new URLSearchParams({
        search: search.value,
        category: category.value,
        brand: brand.value,
        product_status: productStatus.value,
        stock_status: stockStatus.value,
        date_range: dateRange.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    });
    
    const url = `/reports/products/print?${params}`;
    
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

// View product
const viewProduct = (product) => {
    console.log('View product:', product);
};
</script>

<template>
    <!-- ========== আপডেটেড Head ট্যাগ ========== -->
    <Head>
        <title>Product Report - {{ storeName }}</title>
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
                        🛍️ Product Report
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Product performance and analytics</p>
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
                        <p class="text-xs text-gray-500 dark:text-gray-400">Total Products</p>
                        <p class="text-xl font-bold text-gray-900 dark:text-white">{{ stats.total_products || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🟢 Active</p>
                        <p class="text-xl font-bold text-green-600 dark:text-green-400">{{ stats.active_products || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🔴 Inactive</p>
                        <p class="text-xl font-bold text-red-600 dark:text-red-400">{{ stats.inactive_products || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🏆 Top Selling</p>
                        <p class="text-xl font-bold text-purple-600 dark:text-purple-400">{{ stats.best_sellers || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">📦 Total Units Sold</p>
                        <p class="text-xl font-bold text-blue-600 dark:text-blue-400">{{ stats.total_units_sold || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">💰 Total Revenue</p>
                        <p class="text-xl font-bold text-gray-900 dark:text-white">{{ formatCurrency(stats.total_sales || 0) }}</p>
                    </div>
                </div>

                <!-- Filter Bar -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-4 sm:p-6 mb-6 border border-gray-100 dark:border-gray-700">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <!-- Search -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Search Product</label>
                            <input v-model="search" @input="onSearch" type="text"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white text-sm"
                                placeholder="Product Name or SKU">
                        </div>

                        <!-- Category -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Category</label>
                            <select v-model="category" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in categoryOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <!-- Brand -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Brand</label>
                            <select v-model="brand" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in brandOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <!-- Product Status -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Product Status</label>
                            <select v-model="productStatus" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in productStatusOptions" :key="option.value" :value="option.value">
                                    {{ option.label }}
                                </option>
                            </select>
                        </div>

                        <!-- Stock Status -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Stock Status</label>
                            <select v-model="stockStatus" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option v-for="option in stockStatusOptions" :key="option.value" :value="option.value">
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

                <!-- Product Table -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700">
                    <div class="p-4 sm:p-6">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Product Performance</h3>
                            <div class="text-sm text-gray-500 dark:text-gray-400 mt-2 sm:mt-0">
                                Showing {{ productsMeta.from || 0 }} to {{ productsMeta.to || 0 }} of {{ productsMeta.total || 0 }} products
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Product</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">SKU</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Category</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Current Price</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Stock</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Sold</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Avg. Sale Price</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Revenue</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Status</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="productsData && productsData.length > 0" 
                                        v-for="product in productsData" 
                                        :key="product.id" 
                                        class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                                        <td class="py-3 px-4">
                                            <span class="font-medium text-gray-900 dark:text-white" :title="product.name">
                                                {{ truncateText(product.name, 25) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400 text-xs">{{ product.sku || 'N/A' }}</td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ product.category }}</td>
                                        <td class="py-3 px-4 text-gray-900 dark:text-white font-semibold">
                                            {{ formatCurrency(product.price) }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 text-xs rounded-full"
                                                :class="getStockStatusBadge(product.stock)">
                                                {{ getStockStatusIcon(product.stock) }} {{ product.stock }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-gray-900 dark:text-white font-semibold">{{ product.sold || 0 }}</td>
                                        <td class="py-3 px-4">
                                            <div>
                                                <span class="font-semibold" 
                                                    :class="getSalePriceBadge(product.price, product.avg_sale_price)">
                                                    {{ formatCurrency(product.avg_sale_price || product.price) }}
                                                </span>
                                                <span v-if="product.avg_sale_price && product.avg_sale_price !== product.price" 
                                                    class="text-xs block" 
                                                    :class="product.avg_sale_price < product.price ? 'text-red-500 dark:text-red-400' : 'text-green-500 dark:text-green-400'">
                                                    {{ getSalePriceLabel(product.price, product.avg_sale_price) }}
                                                </span>
                                                <span v-else class="text-xs text-gray-400 dark:text-gray-500 block">(Order Price)</span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-gray-900 dark:text-white">
                                            {{ product.revenue && product.revenue > 0 ? formatCurrency(product.revenue) : '—' }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 text-xs rounded-full flex items-center gap-1 w-fit"
                                                :class="getProductStatusBadge(product.status).bg">
                                                {{ getProductStatusBadge(product.status).icon }} {{ getProductStatusBadge(product.status).label }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2">
                                                <button @click="viewProduct(product)" 
                                                    class="text-blue-500 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 transition" 
                                                    title="View Product">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                    </svg>
                                                </button>
                                                <button @click="viewProduct(product)" 
                                                    class="text-purple-500 hover:text-purple-700 dark:text-purple-400 dark:hover:text-purple-300 transition" 
                                                    title="Sales History">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-else>
                                        <td colspan="10" class="py-6 text-center text-gray-500 dark:text-gray-400">
                                            <span class="text-2xl block mb-2">📭</span>
                                            No products found
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div v-if="productsData && productsData.length > 0" class="flex flex-col sm:flex-row items-center justify-between mt-4 gap-2">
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
                                <button v-for="(link, index) in productsMeta.links" :key="index"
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