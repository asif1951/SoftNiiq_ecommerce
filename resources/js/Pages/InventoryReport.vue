<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';
import axios from 'axios';

// Receive data from controller
const props = defineProps({
    inventory: {
        type: Object,
        default: () => ({ data: [] })
    },
    stats: {
        type: Object,
        default: () => ({
            total_items: 0,
            low_stock: 0,
            out_of_stock: 0,
            categories: 0,
            total_value: 0,
            total_products: 0,
        })
    },
    categories: {
        type: Array,
        default: () => []
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            category: 'all',
            stock_status: 'all',
            sort_by: 'product_name',
            sort_order: 'asc',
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

// Filter state
const search = ref(props.filters.search || '');
const category = ref(props.filters.category || 'all');
const stockStatus = ref(props.filters.stock_status || 'all');
const sortBy = ref(props.filters.sort_by || 'product_name');
const sortOrder = ref(props.filters.sort_order || 'asc');

// Stock status options
const stockStatusOptions = [
    { value: 'all', label: 'All Stock' },
    { value: 'in_stock', label: '🟢 In Stock' },
    { value: 'low_stock', label: '🟡 Low Stock' },
    { value: 'out_of_stock', label: '🔴 Out of Stock' },
];

// Sort options
const sortOptions = [
    { value: 'product_name', label: 'Product Name' },
    { value: 'stock_quantity', label: 'Stock' },
    { value: 'price', label: 'Price' },
    { value: 'created_at', label: 'Date Added' },
];

// Export dropdown
const showExportDropdown = ref(false);

// Modal state
const showModal = ref(false);
const editingProduct = ref(null);
const modalLoading = ref(false);

// Form data for modal
const modalForm = ref({
    id: null,
    product_name: '',
    stock_quantity: 0,
    reorder_level: 10,
});

// Toast notification
const toast = ref({
    show: false,
    message: '',
    type: 'success'
});

// Format currency
const formatCurrency = (amount) => {
    if (amount >= 1000000) {
        return '৳' + (amount / 1000000).toFixed(1) + 'M';
    } else if (amount >= 1000) {
        return '৳' + (amount / 1000).toFixed(1) + 'K';
    }
    return '৳' + Number(amount).toFixed(2);
};

// Get status badge class - with dark mode support
const getStatusBadge = (status) => {
    const statusMap = {
        'In Stock': 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
        'Low Stock': 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
        'Out of Stock': 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
    };
    return statusMap[status] || 'bg-gray-100 text-gray-800 dark:bg-gray-700/30 dark:text-gray-400';
};

// Get status icon
const getStatusIcon = (status) => {
    const iconMap = {
        'In Stock': '🟢',
        'Low Stock': '🟡',
        'Out of Stock': '🔴',
    };
    return iconMap[status] || '⚪';
};

// Truncate text
const truncateText = (text, length = 30) => {
    if (!text) return '';
    return text.length > length ? text.substring(0, length) + '...' : text;
};

// Apply filters
const applyFilters = () => {
    router.get('/reports/inventory', {
        search: search.value,
        category: category.value,
        stock_status: stockStatus.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

// Clear all filters
const clearFilters = () => {
    search.value = '';
    category.value = 'all';
    stockStatus.value = 'all';
    sortBy.value = 'product_name';
    sortOrder.value = 'asc';
    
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
watch([category, stockStatus, sortBy, sortOrder], () => {
    applyFilters();
});

// Open modal for editing reorder level
const openEditModal = (item) => {
    editingProduct.value = item;
    modalForm.value = {
        id: item.id,
        product_name: item.product,
        stock_quantity: item.stock,
        reorder_level: item.reorder_level || 10,
    };
    showModal.value = true;
};

// Close modal
const closeModal = () => {
    showModal.value = false;
    editingProduct.value = null;
    modalForm.value = {
        id: null,
        product_name: '',
        stock_quantity: 0,
        reorder_level: 10,
    };
};

// Save reorder level
const saveReorderLevel = async () => {
    modalLoading.value = true;
    
    try {
        const response = await axios.post('/inventory/update-reorder', {
            id: modalForm.value.id,
            reorder_level: modalForm.value.reorder_level,
        }, {
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
            }
        });

        if (response.data.success) {
            showToast('Reorder level updated successfully!', 'success');
            closeModal();
            // Reload page to show updated data
            setTimeout(() => {
                window.location.reload();
            }, 800);
        } else {
            showToast(response.data.message || 'Failed to update reorder level', 'error');
        }
    } catch (error) {
        showToast(error.response?.data?.message || 'Failed to update reorder level', 'error');
    } finally {
        modalLoading.value = false;
    }
};

// Toast notification
const showToast = (message, type = 'success') => {
    toast.value.message = message;
    toast.value.type = type;
    toast.value.show = true;
    
    setTimeout(() => {
        toast.value.show = false;
    }, 5000);
};

// ========== EXPORT FUNCTIONS ==========
const exportPDF = () => {
    const params = new URLSearchParams({
        format: 'pdf',
        search: search.value,
        category: category.value,
        stock_status: stockStatus.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    });
    window.open(`/reports/inventory/export?${params}`, '_blank');
};

const exportExcel = () => {
    const params = new URLSearchParams({
        format: 'excel',
        search: search.value,
        category: category.value,
        stock_status: stockStatus.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    });
    window.open(`/reports/inventory/export?${params}`, '_blank');
};

const exportCSV = () => {
    const params = new URLSearchParams({
        format: 'csv',
        search: search.value,
        category: category.value,
        stock_status: stockStatus.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    });
    window.open(`/reports/inventory/export?${params}`, '_blank');
};

// ========== PRINT FUNCTION - POPUP WINDOW ==========
const printReport = () => {
    const params = new URLSearchParams({
        search: search.value,
        category: category.value,
        stock_status: stockStatus.value,
        sort_by: sortBy.value,
        sort_order: sortOrder.value,
    });
    
    const url = `/reports/inventory/print?${params}`;
    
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
</script>

<template>
    <!-- ========== আপডেটেড Head ট্যাগ ========== -->
    <Head>
        <title>Inventory Report - {{ storeName }}</title>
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
                        📊 Inventory Report
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Track stock levels and inventory status</p>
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
                <!-- Stats Cards -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Total Items</p>
                        <p class="text-xl font-bold text-gray-900 dark:text-white">{{ stats.total_items?.toLocaleString() || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Total Products</p>
                        <p class="text-xl font-bold text-gray-900 dark:text-white">{{ stats.total_products || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🟡 Low Stock</p>
                        <p class="text-xl font-bold text-yellow-600 dark:text-yellow-400">{{ stats.low_stock || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">🔴 Out of Stock</p>
                        <p class="text-xl font-bold text-red-600 dark:text-red-400">{{ stats.out_of_stock || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Categories</p>
                        <p class="text-xl font-bold text-gray-900 dark:text-white">{{ stats.categories || 0 }}</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-3 sm:p-4 border border-gray-100 dark:border-gray-700 hover:shadow-xl transition-all duration-200">
                        <p class="text-xs text-gray-500 dark:text-gray-400">💰 Total Value</p>
                        <p class="text-xl font-bold text-gray-900 dark:text-white">{{ formatCurrency(stats.total_value || 0) }}</p>
                    </div>
                </div>

                <!-- Filter Bar -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-4 sm:p-6 mb-6 border border-gray-100 dark:border-gray-700">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        <!-- Search -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Search Product</label>
                            <input v-model="search" @input="onSearch" type="text"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white text-sm"
                                placeholder="Search by name, SKU...">
                        </div>

                        <!-- Category Filter -->
                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Category</label>
                            <select v-model="category" 
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white text-sm">
                                <option value="all">All Categories</option>
                                <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                    {{ cat.name }}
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

                <!-- Inventory Table -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700">
                    <div class="p-4 sm:p-6">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Inventory Status</h3>
                            <div class="text-sm text-gray-500 dark:text-gray-400 mt-2 sm:mt-0">
                                Showing {{ inventory.from || 0 }} to {{ inventory.to || 0 }} of {{ inventory.total || 0 }} products
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Product</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">SKU</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Category</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Price</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Stock</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Progress</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Reorder</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Status</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400 font-medium">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-if="inventory.data && inventory.data.length > 0" 
                                        v-for="item in inventory.data" 
                                        :key="item.sku || item.product" 
                                        class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                                        <td class="py-3 px-4">
                                            <span class="font-medium text-gray-900 dark:text-white" :title="item.product">
                                                {{ truncateText(item.product, 25) }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400 text-xs">{{ item.sku }}</td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ item.category }}</td>
                                        <td class="py-3 px-4 text-gray-900 dark:text-white">৳{{ item.price?.toFixed(2) || '0.00' }}</td>
                                        <td class="py-3 px-4">
                                            <span class="font-semibold" :class="{
                                                'text-red-600 dark:text-red-400': item.stock <= 0,
                                                'text-yellow-600 dark:text-yellow-400': item.stock > 0 && item.stock < 10,
                                                'text-green-600 dark:text-green-400': item.stock >= 10,
                                            }">
                                                {{ item.stock }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="w-24 sm:w-32 bg-gray-200 dark:bg-gray-700 rounded-full h-2.5">
                                                <div class="h-2.5 rounded-full transition-all duration-500"
                                                    :class="{
                                                        'bg-red-500 dark:bg-red-600': item.stock <= 0,
                                                        'bg-yellow-500 dark:bg-yellow-600': item.stock > 0 && item.stock < 10,
                                                        'bg-green-500 dark:bg-green-600': item.stock >= 10,
                                                    }"
                                                    :style="{ width: Math.min((item.stock / 50) * 100, 100) + '%' }">
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <button @click="openEditModal(item)" 
                                                class="text-blue-500 hover:text-blue-600 dark:text-blue-400 dark:hover:text-blue-300 transition flex items-center gap-1">
                                                {{ item.reorder_level || 10 }}
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                                                </svg>
                                            </button>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 text-xs rounded-full flex items-center gap-1 w-fit"
                                                :class="getStatusBadge(item.status)">
                                                {{ getStatusIcon(item.status) }} {{ item.status }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2">
                                                <button class="text-blue-500 hover:text-blue-600 dark:text-blue-400 dark:hover:text-blue-300 transition" title="View">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                    </svg>
                                                </button>
                                                <button class="text-green-500 hover:text-green-600 dark:text-green-400 dark:hover:text-green-300 transition" title="Edit">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                    </svg>
                                                </button>
                                                <button v-if="item.stock < (item.reorder_level || 10)" 
                                                    class="text-yellow-500 hover:text-yellow-600 dark:text-yellow-400 dark:hover:text-yellow-300 transition" 
                                                    title="Add Stock">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr v-else>
                                        <td colspan="9" class="py-6 text-center text-gray-500 dark:text-gray-400">
                                            <span class="text-2xl block mb-2">📭</span>
                                            No products found in inventory
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div v-if="inventory.data && inventory.data.length > 0" class="flex flex-col sm:flex-row items-center justify-between mt-4 gap-2">
                            <div class="text-sm text-gray-500 dark:text-gray-400">
                                Showing {{ inventory.from || 0 }} to {{ inventory.to || 0 }} of {{ inventory.total || 0 }} results
                            </div>
                            <div class="flex gap-2 flex-wrap justify-center">
                                <button v-for="(link, index) in inventory.links" :key="index"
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

        <!-- Edit Reorder Level Modal -->
        <div v-if="showModal" class="fixed inset-0 z-50 overflow-y-auto" @click.self="closeModal">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-black/50 backdrop-blur-sm dark:bg-black/70"></div>

            <!-- Modal -->
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-md bg-white dark:bg-gray-800 rounded-2xl shadow-2xl overflow-hidden modal-enter">
                    <!-- Modal Header -->
                    <div class="sticky top-0 z-10 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 px-6 py-4 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="text-2xl">⚙️</span>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white">Adjust Inventory</h3>
                        </div>
                        <button @click="closeModal" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-xl transition">
                            <svg class="w-5 h-5 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Modal Body -->
                    <div class="p-6">
                        <!-- Product Info -->
                        <div class="mb-6 p-4 bg-gray-50 dark:bg-gray-700/30 rounded-xl">
                            <p class="text-sm text-gray-500 dark:text-gray-400">Product</p>
                            <p class="font-semibold text-gray-900 dark:text-white">{{ modalForm.product_name }}</p>
                            <div class="flex items-center gap-4 mt-2">
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Current Stock</p>
                                    <p class="font-bold text-lg" :class="{
                                        'text-red-600 dark:text-red-400': modalForm.stock_quantity <= 0,
                                        'text-yellow-600 dark:text-yellow-400': modalForm.stock_quantity > 0 && modalForm.stock_quantity < 10,
                                        'text-green-600 dark:text-green-400': modalForm.stock_quantity >= 10,
                                    }">
                                        {{ modalForm.stock_quantity }}
                                    </p>
                                </div>
                                <div class="h-10 w-px bg-gray-300 dark:bg-gray-600"></div>
                                <div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Current Reorder Level</p>
                                    <p class="font-bold text-lg text-blue-600 dark:text-blue-400">{{ modalForm.reorder_level }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Reorder Level Input -->
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                Reorder Level
                            </label>
                            <div class="flex items-center gap-3">
                                <button @click="modalForm.reorder_level = Math.max(1, modalForm.reorder_level - 1)" 
                                    class="w-10 h-10 rounded-xl border border-gray-300 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition flex items-center justify-center text-xl font-bold text-gray-700 dark:text-gray-300">
                                    -
                                </button>
                                <input v-model.number="modalForm.reorder_level" type="number" min="1"
                                    class="flex-1 px-4 py-2 text-center text-xl font-bold border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200">
                                <button @click="modalForm.reorder_level = modalForm.reorder_level + 1" 
                                    class="w-10 h-10 rounded-xl border border-gray-300 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition flex items-center justify-center text-xl font-bold text-gray-700 dark:text-gray-300">
                                    +
                                </button>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                                When stock falls below this level, it will be marked as "Low Stock"
                            </p>
                        </div>

                        <!-- Tips -->
                        <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800">
                            <p class="text-xs text-blue-600 dark:text-blue-400">
                                💡 <span class="font-medium">Tip:</span> Set reorder level based on your daily sales and supplier delivery time. 
                                For fast-moving products, keep higher reorder levels.
                            </p>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="border-t border-gray-200 dark:border-gray-700 px-6 py-4 flex flex-col sm:flex-row items-center justify-end gap-3">
                        <button @click="closeModal" 
                            class="w-full sm:w-auto px-6 py-2 bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl transition-all duration-200 font-medium">
                            Cancel
                        </button>
                        <button @click="saveReorderLevel" :disabled="modalLoading"
                            class="w-full sm:w-auto px-8 py-2.5 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 font-semibold flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                            <svg v-if="!modalLoading" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                            </svg>
                            <svg v-else class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                            {{ modalLoading ? 'Saving...' : 'Save Changes' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Toast Notification -->
        <Transition
            enter-active-class="transition ease-out duration-300"
            enter-from-class="transform translate-x-full opacity-0"
            enter-to-class="transform translate-x-0 opacity-100"
            leave-active-class="transition ease-in duration-300"
            leave-from-class="transform translate-x-0 opacity-100"
            leave-to-class="transform translate-x-full opacity-0"
        >
            <div v-if="toast.show" 
                class="fixed top-20 right-4 z-50 max-w-sm w-full shadow-2xl rounded-xl overflow-hidden"
                :class="toast.type === 'success' ? 'bg-gradient-to-r from-green-500 to-green-600 dark:from-green-600 dark:to-green-700' : 'bg-gradient-to-r from-red-500 to-red-600 dark:from-red-600 dark:to-red-700'">
                <div class="p-4 flex items-start gap-3">
                    <div class="flex-shrink-0">
                        <svg v-if="toast.type === 'success'" class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <svg v-else class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-white">{{ toast.message }}</p>
                    </div>
                    <button @click="toast.show = false" class="flex-shrink-0 text-white hover:text-gray-200 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                <div class="h-1 bg-white/30">
                    <div class="h-full bg-white animate-progress"></div>
                </div>
            </div>
        </Transition>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Modal animation */
.modal-enter {
    animation: modalSlideIn 0.3s ease-out;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: scale(0.95) translateY(-20px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

@keyframes progress {
    from { width: 100%; }
    to { width: 0%; }
}

.animate-progress {
    animation: progress 5s linear forwards;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.animate-spin {
    animation: spin 1s linear infinite;
}

/* Input number arrows hide */
input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

input[type="number"] {
    -moz-appearance: textfield;
}
</style>