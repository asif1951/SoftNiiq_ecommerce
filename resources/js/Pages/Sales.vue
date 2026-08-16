<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';

// Get page instance for general settings
const page = usePage();

// ========== ব্যাকএন্ড থেকে লোগো এবং স্টোর নাম ==========
const storeLogo = computed(() => {
    // Check if logo exists from backend (generalSettings)
    if (page.props.generalSettings?.store_logo) {
        // Check if it already has 'storage/' prefix
        if (page.props.generalSettings.store_logo.startsWith('storage/')) {
            return '/' + page.props.generalSettings.store_logo;
        }
        return '/storage/' + page.props.generalSettings.store_logo;
    }
    // Fallback to old prop or default
    return page.props.storeLogo || '/logo.jpeg';
});

const storeName = computed(() => {
    return page.props.generalSettings?.store_name || page.props.storeName || 'SoftNiiq';
});

// ========== DYNAMIC FAVICON ==========
const updateFavicon = () => {
    let favicon = document.querySelector("link[rel='icon']");
    
    if (!favicon) {
        favicon = document.createElement('link');
        favicon.rel = 'icon';
        document.head.appendChild(favicon);
    }
    
    // Set the favicon URL
    favicon.href = storeLogo.value;
};

// Props from controller
const props = defineProps({
    orders: {
        type: Array,
        default: () => []
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            status: 'all',
            payment: 'all'
        })
    },
    pagination: {
        type: Object,
        default: () => ({
            current_page: 1,
            last_page: 1,
            per_page: 10,
            total: 0
        })
    },
    statistics: {
        type: Object,
        default: () => ({
            total_orders: 0,
            total_order_value: 0,
            total_pending_amount: 0,
            total_revenue: 0,
            paid_total: 0,
            refunded_total: 0,
            payment_stats: {
                pending: 0,
                paid: 0,
                failed: 0,
                refunded: 0
            },
            order_stats: {
                pending: 0,
                processing: 0,
                shipped: 0,
                delivered: 0,
                cancelled: 0,
                refunded: 0
            }
        })
    }
});

// Toast state
const toast = ref({
    show: false,
    message: '',
    type: 'success'
});

// Toast timer
let toastTimer = null;

// Toast functions
const showToast = (message, type = 'success') => {
    if (toastTimer) {
        clearTimeout(toastTimer);
        toastTimer = null;
    }

    toast.value = {
        show: true,
        message: message,
        type: type
    };

    toastTimer = setTimeout(() => {
        toast.value.show = false;
        toastTimer = null;
    }, 3000);
};

const hideToast = () => {
    if (toastTimer) {
        clearTimeout(toastTimer);
        toastTimer = null;
    }
    toast.value.show = false;
};

// Watch for flash messages from Inertia
watch(() => page.props.flash, (flash) => {
    if (flash?.success) {
        showToast(flash.success, 'success');
    }
    if (flash?.error) {
        showToast(flash.error, 'error');
    }
}, { deep: true });

// Search and filter states (synced with backend)
const search = ref(props.filters.search || '');
const statusFilter = ref(props.filters.status || 'all');
const paymentFilter = ref(props.filters.payment || 'all');
const currentPage = ref(props.pagination.current_page || 1);
const itemsPerPage = ref(props.pagination.per_page || 10);

// Modal states
const showEditModal = ref(false);
const showDeleteModal = ref(false);
const showRestoreModal = ref(false);
const showViewModal = ref(false);
const showForceDeleteModal = ref(false);
const selectedOrder = ref(null);
const isSubmitting = ref(false);

// Edit form data
const editForm = ref({
    id: null,
    order_status: '',
    payment_status: '',
    payment_method: '',
    bkash_transaction_id: '',
    shipping: 0,
    total: 0
});

// Debounce timer for search
let searchTimer = null;

// Format currency
const formatCurrency = (amount) => {
    return 'BDT ' + parseFloat(amount).toFixed(2);
};

// Format date
const formatDate = (date) => {
    if (!date) return 'N/A';
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

// Get product names from items JSON with color and size
const getProductNames = (items) => {
    if (!items) return 'N/A';
    try {
        const parsedItems = typeof items === 'string' ? JSON.parse(items) : items;
        if (Array.isArray(parsedItems) && parsedItems.length > 0) {
            return parsedItems.map(item => {
                let name = item.product_name || 'Product';
                // ✅ Color এবং Size যোগ করুন
                if (item.color || item.size) {
                    const details = [];
                    if (item.color) details.push(`🎨${item.color}`);
                    if (item.size) details.push(`📏${item.size}`);
                    name += ` (${details.join(' | ')})`;
                }
                return name;
            }).join(', ');
        }
        return 'N/A';
    } catch (e) {
        return 'N/A';
    }
};

// Get product count from items
const getProductCount = (items) => {
    if (!items) return 0;
    try {
        const parsedItems = typeof items === 'string' ? JSON.parse(items) : items;
        return Array.isArray(parsedItems) ? parsedItems.length : 0;
    } catch (e) {
        return 0;
    }
};

// Get status badge color
const getStatusBadge = (status) => {
    const statusMap = {
        'pending': 'bg-yellow-100 text-yellow-800 border-yellow-200 dark:bg-yellow-900/30 dark:text-yellow-300 dark:border-yellow-700',
        'processing': 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-900/30 dark:text-blue-300 dark:border-blue-700',
        'shipped': 'bg-purple-100 text-purple-800 border-purple-200 dark:bg-purple-900/30 dark:text-purple-300 dark:border-purple-700',
        'delivered': 'bg-green-100 text-green-800 border-green-200 dark:bg-green-900/30 dark:text-green-300 dark:border-green-700',
        'cancelled': 'bg-red-100 text-red-800 border-red-200 dark:bg-red-900/30 dark:text-red-300 dark:border-red-700',
        'refunded': 'bg-gray-100 text-gray-800 border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600'
    };
    return statusMap[status?.toLowerCase()] || 'bg-gray-100 text-gray-800 border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600';
};

// Get payment status badge
const getPaymentBadge = (status) => {
    const statusMap = {
        'pending': 'bg-yellow-100 text-yellow-800 border-yellow-200 dark:bg-yellow-900/30 dark:text-yellow-300 dark:border-yellow-700',
        'paid': 'bg-green-100 text-green-800 border-green-200 dark:bg-green-900/30 dark:text-green-300 dark:border-green-700',
        'failed': 'bg-red-100 text-red-800 border-red-200 dark:bg-red-900/30 dark:text-red-300 dark:border-red-700',
        'refunded': 'bg-gray-100 text-gray-800 border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600'
    };
    return statusMap[status?.toLowerCase()] || 'bg-gray-100 text-gray-800 border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600';
};

// Check if order is soft deleted
const isTrashed = (order) => {
    return order.deleted_at !== null;
};

// All available statuses
const orderStatuses = [
    'pending',
    'processing',
    'shipped',
    'delivered',
    'cancelled',
    'refunded'
];

const paymentStatuses = [
    'pending',
    'paid',
    'failed',
    'refunded'
];

// ===== STATISTICS (Backend থেকে) =====
const totalOrders = computed(() => props.statistics.total_orders || 0);
const totalOrderValue = computed(() => props.statistics.total_order_value || 0);
const totalPendingAmount = computed(() => props.statistics.total_pending_amount || 0);
const totalRevenue = computed(() => props.statistics.total_revenue || 0);
const paidTotal = computed(() => props.statistics.paid_total || 0);
const refundedTotal = computed(() => props.statistics.refunded_total || 0);

// Payment Status Statistics
const paymentStatusStats = computed(() => props.statistics.payment_stats || {
    pending: 0,
    paid: 0,
    failed: 0,
    refunded: 0
});

// Order Status Statistics
const orderStatusStats = computed(() => props.statistics.order_stats || {
    pending: 0,
    processing: 0,
    shipped: 0,
    delivered: 0,
    cancelled: 0,
    refunded: 0
});

// Watch for filter changes and fetch from backend
const applyFilters = () => {
    if (searchTimer) {
        clearTimeout(searchTimer);
        searchTimer = null;
    }

    searchTimer = setTimeout(() => {
        router.get('/sales', {
            search: search.value,
            status: statusFilter.value,
            payment: paymentFilter.value,
            page: currentPage.value,
            per_page: itemsPerPage.value
        }, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }, 300);
};

// Watch filters
watch([search, statusFilter, paymentFilter], () => {
    currentPage.value = 1;
    applyFilters();
});

// Watch page changes
watch(currentPage, (newPage) => {
    if (newPage !== props.pagination.current_page) {
        router.get('/sales', {
            search: search.value,
            status: statusFilter.value,
            payment: paymentFilter.value,
            page: newPage,
            per_page: itemsPerPage.value
        }, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    }
});

// Total pages from backend
const totalPages = computed(() => props.pagination.last_page || 1);

// Change page
const goToPage = (page) => {
    if (page >= 1 && page <= totalPages.value) {
        currentPage.value = page;
    }
};

// Update status inline with inline toast - with email notification
const updateOrderStatus = (order, newStatus) => {
    const oldStatus = order.order_status;
    const formData = {
        id: order.id,
        order_status: newStatus,
        payment_status: order.payment_status,
        payment_method: order.payment_method,
        bkash_transaction_id: order.bkash_transaction_id,
        shipping: order.shipping,
        total: order.total,
        send_email: true,
        notification_type: 'order_status'
    };

    showToast('Updating order status...', 'warning');

    router.put(`/sales/${order.id}`, formData, {
        onSuccess: () => {
            order.order_status = newStatus;
            showToast(`Order status updated to ${newStatus}`, 'success');
        },
        onError: (errors) => {
            order.order_status = oldStatus;
            showToast('Failed to update order status', 'error');
        }
    });
};

// Update payment status inline with inline toast - with email notification
const updatePaymentStatus = (order, newStatus) => {
    const oldStatus = order.payment_status;
    const formData = {
        id: order.id,
        order_status: order.order_status,
        payment_status: newStatus,
        payment_method: order.payment_method,
        bkash_transaction_id: order.bkash_transaction_id,
        shipping: order.shipping,
        total: order.total,
        send_email: true,
        notification_type: 'payment_status'
    };

    showToast('Updating payment status...', 'warning');

    router.put(`/sales/${order.id}`, formData, {
        onSuccess: () => {
            order.payment_status = newStatus;
            showToast(`Payment status updated to ${newStatus}`, 'success');
        },
        onError: (errors) => {
            order.payment_status = oldStatus;
            showToast('Failed to update payment status', 'error');
        }
    });
};

// Open edit modal
const openEditModal = (order) => {
    selectedOrder.value = order;
    editForm.value = {
        id: order.id,
        order_status: order.order_status || 'pending',
        payment_status: order.payment_status || 'pending',
        payment_method: order.payment_method || '',
        bkash_transaction_id: order.bkash_transaction_id || '',
        shipping: order.shipping || 0,
        total: order.total || 0
    };
    showEditModal.value = true;
    document.body.style.overflow = 'hidden';
};

// Open delete modal
const openDeleteModal = (order) => {
    selectedOrder.value = order;
    showDeleteModal.value = true;
    document.body.style.overflow = 'hidden';
};

// Open restore modal
const openRestoreModal = (order) => {
    selectedOrder.value = order;
    showRestoreModal.value = true;
    document.body.style.overflow = 'hidden';
};

// Open force delete modal (permanent delete)
const openForceDeleteModal = (order) => {
    selectedOrder.value = order;
    showForceDeleteModal.value = true;
    document.body.style.overflow = 'hidden';
};

// Open view modal
const openViewModal = (order) => {
    selectedOrder.value = order;
    showViewModal.value = true;
    document.body.style.overflow = 'hidden';
};

// Close modals
const closeModals = () => {
    showEditModal.value = false;
    showDeleteModal.value = false;
    showRestoreModal.value = false;
    showViewModal.value = false;
    showForceDeleteModal.value = false;
    selectedOrder.value = null;
    isSubmitting.value = false;
    document.body.style.overflow = '';
};

// Update order with inline toast - with email notification
const updateOrder = () => {
    isSubmitting.value = true;
    showToast('Updating order...', 'warning');

    const formData = {
        ...editForm.value,
        send_email: true,
        notification_type: 'order_update'
    };

    router.put(`/sales/${editForm.value.id}`, formData, {
        onSuccess: () => {
            closeModals();
            showToast('Order updated successfully!', 'success');
            router.reload();
        },
        onError: (errors) => {
            showToast('Failed to update order', 'error');
            isSubmitting.value = false;
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};

// Soft delete order (move to trash)
const deleteOrder = () => {
    isSubmitting.value = true;
    showToast('Moving order to trash...', 'warning');

    router.delete(`/sales/${selectedOrder.value.id}`, {
        onSuccess: () => {
            closeModals();
            showToast('Order moved to trash successfully!', 'success');
            router.reload();
        },
        onError: (errors) => {
            showToast('Failed to delete order', 'error');
            isSubmitting.value = false;
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};

// Force delete order (permanent delete)
const forceDeleteOrder = () => {
    isSubmitting.value = true;
    showToast('Permanently deleting order...', 'warning');

    router.delete(`/sales/${selectedOrder.value.id}/force`, {
        onSuccess: () => {
            closeModals();
            showToast('Order permanently deleted!', 'success');
            router.reload();
        },
        onError: (errors) => {
            showToast('Failed to permanently delete order', 'error');
            isSubmitting.value = false;
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};

// Restore order
const restoreOrder = () => {
    isSubmitting.value = true;
    showToast('Restoring order...', 'warning');

    router.patch(`/sales/${selectedOrder.value.id}/restore`, {}, {
        onSuccess: () => {
            closeModals();
            showToast('Order restored successfully!', 'success');
            router.reload();
        },
        onError: (errors) => {
            showToast('Failed to restore order', 'error');
            isSubmitting.value = false;
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};

// ✅ Items থেকে color এবং size বের করার ফাংশন
const getItemColor = (item) => {
    return item?.color || 'N/A';
};

const getItemSize = (item) => {
    return item?.size || 'N/A';
};

onMounted(() => {
    updateFavicon(); // Update favicon on mount
});

// Watch for logo changes
watch(storeLogo, () => {
    updateFavicon();
});
</script>

<template>
    <Head :title="'Sales Dashboard | ' + storeName" />

    <AuthenticatedLayout>
        <!-- Toast Notification -->
        <div v-if="toast.show"
            class="fixed top-20 right-2 sm:right-4 z-50 transform transition-all duration-500 ease-in-out w-[calc(100%-1rem)] sm:w-auto sm:max-w-md"
            :class="toast.show ? 'translate-x-0 opacity-100' : 'translate-x-full opacity-0'">
            <div class="flex items-center gap-3 px-4 py-3 sm:px-6 sm:py-4 rounded-lg shadow-lg border" :class="{
                'bg-green-50 border-green-200 dark:bg-green-900/30 dark:border-green-700': toast.type === 'success',
                'bg-red-50 border-red-200 dark:bg-red-900/30 dark:border-red-700': toast.type === 'error',
                'bg-yellow-50 border-yellow-200 dark:bg-yellow-900/30 dark:border-yellow-700': toast.type === 'warning'
            }">
                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-full flex items-center justify-center flex-shrink-0" :class="{
                    'bg-green-100 dark:bg-green-800/50': toast.type === 'success',
                    'bg-red-100 dark:bg-red-800/50': toast.type === 'error',
                    'bg-yellow-100 dark:bg-yellow-800/50': toast.type === 'warning'
                }">
                    <span class="text-base sm:text-xl" :class="{
                        'text-green-600 dark:text-green-400': toast.type === 'success',
                        'text-red-600 dark:text-red-400': toast.type === 'error',
                        'text-yellow-600 dark:text-yellow-400': toast.type === 'warning'
                    }">
                        {{ toast.type === 'success' ? '✓' : toast.type === 'error' ? '✕' : '⏳' }}
                    </span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-xs sm:text-sm font-medium break-words" :class="{
                        'text-green-800 dark:text-green-200': toast.type === 'success',
                        'text-red-800 dark:text-red-200': toast.type === 'error',
                        'text-yellow-800 dark:text-yellow-200': toast.type === 'warning'
                    }">
                        {{ toast.message }}
                    </p>
                </div>
                <button @click="hideToast"
                    class="text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300 flex-shrink-0">
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                        </path>
                    </svg>
                </button>
            </div>
        </div>

        <template #header>
            <div
                class="bg-gradient-to-r from-gray-900 via-purple-900 to-gray-900 dark:from-gray-950 dark:via-purple-950 dark:to-gray-950 -mt-6 -mx-4 px-4 sm:px-6 lg:px-8 py-6 sm:py-8 shadow-xl overflow-x-hidden">
                <div class="max-w-7xl mx-auto min-w-0">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                        <div class="min-w-0">
                            <h2
                                class="text-2xl sm:text-3xl font-bold bg-gradient-to-r from-white to-purple-200 bg-clip-text text-transparent">
                                Sales Dashboard
                            </h2>
                            <p class="text-purple-200 dark:text-purple-300 mt-1 text-xs sm:text-sm">Manage and track all
                                your orders</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-xs sm:text-sm text-purple-200 dark:text-purple-300">Total Orders:</span>
                            <span
                                class="px-2.5 py-1 sm:px-3 sm:py-1 bg-gradient-to-r from-blue-500 to-cyan-500 text-white rounded-full text-xs sm:text-sm font-semibold shadow-md">
                                {{ totalOrders }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <div class="py-4 sm:py-6 lg:py-8 bg-gray-50 dark:bg-gray-900 min-h-screen overflow-x-hidden w-full">
            <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-6 min-w-0">

                <!-- ===== STATISTICS CARDS - Responsive 3x2 Layout ===== -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 md:gap-5 mb-4 sm:mb-6">

                    <!-- Total Orders -->
                    <div
                        class="bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl lg:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-5 md:p-6 transform hover:scale-[1.02] transition-transform duration-300 border-l-4 border-blue-500">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                                    Total Orders
                                </p>
                                <p class="text-xl sm:text-2xl md:text-3xl font-bold text-gray-800 dark:text-white mt-1">
                                    {{ totalOrders }}
                                </p>
                            </div>

                            <div class="bg-gradient-to-r from-blue-500 to-cyan-500 rounded-full p-2 sm:p-2.5 md:p-3 shadow-lg shrink-0">
                                <svg class="w-5 h-5 sm:w-5 sm:h-5 md:w-6 md:h-6 text-white" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z">
                                    </path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Total Order Value -->
                    <div
                        class="bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl lg:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-5 md:p-6 transform hover:scale-[1.02] transition-transform duration-300 border-l-4 border-indigo-500">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                                    Total Order Value
                                </p>
                                <p class="text-lg sm:text-xl md:text-2xl font-bold text-indigo-600 dark:text-indigo-400 mt-1 whitespace-nowrap">
                                    {{ formatCurrency(totalOrderValue) }}
                                </p>
                            </div>

                            <div class="bg-gradient-to-r from-indigo-500 to-purple-500 rounded-full p-2 sm:p-2.5 md:p-3 shadow-lg shrink-0">
                                <svg class="w-5 h-5 sm:w-5 sm:h-5 md:w-6 md:h-6 text-white" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                                    </path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Pending Amount -->
                    <div
                        class="bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl lg:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-5 md:p-6 transform hover:scale-[1.02] transition-transform duration-300 border-l-4 border-yellow-500">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                                    Pending Amount
                                </p>
                                <p class="text-lg sm:text-xl md:text-2xl font-bold text-yellow-600 dark:text-yellow-400 mt-1 whitespace-nowrap">
                                    {{ formatCurrency(totalPendingAmount) }}
                                </p>
                            </div>

                            <div class="bg-gradient-to-r from-yellow-500 to-amber-500 rounded-full p-2 sm:p-2.5 md:p-3 shadow-lg shrink-0">
                                <svg class="w-5 h-5 sm:w-5 sm:h-5 md:w-6 md:h-6 text-white" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8c-1.657 0-3 .895-3 2s1.343 3 3 2 3 0 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                                    </path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Total Revenue -->
                    <div
                        class="bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl lg:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-5 md:p-6 transform hover:scale-[1.02] transition-transform duration-300 border-l-4 border-purple-500">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                                    Total Revenue
                                </p>
                                <p class="text-lg sm:text-xl md:text-2xl font-bold text-purple-600 dark:text-purple-400 mt-1 whitespace-nowrap">
                                    {{ formatCurrency(totalRevenue) }}
                                </p>
                            </div>

                            <div class="bg-gradient-to-r from-purple-500 to-pink-500 rounded-full p-2 sm:p-2.5 md:p-3 shadow-lg shrink-0">
                                <svg class="w-5 h-5 sm:w-5 sm:h-5 md:w-6 md:h-6 text-white" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                                    </path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Paid Total -->
                    <div
                        class="bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl lg:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-5 md:p-6 transform hover:scale-[1.02] transition-transform duration-300 border-l-4 border-emerald-500">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                                    Paid Total
                                </p>
                                <p class="text-lg sm:text-xl md:text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1 whitespace-nowrap">
                                    {{ formatCurrency(paidTotal) }}
                                </p>
                            </div>

                            <div class="bg-gradient-to-r from-emerald-500 to-teal-500 rounded-full p-2 sm:p-2.5 md:p-3 shadow-lg shrink-0">
                                <svg class="w-5 h-5 sm:w-5 sm:h-5 md:w-6 md:h-6 text-white" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8c-1.657 0-3 .895-3 2s1.343 3 3 2 3 0 3 2-1.343 2-3 2m0-8c1.11 0 2.08 0.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                                    </path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Refunded Total -->
                    <div
                        class="bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl lg:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-5 md:p-6 transform hover:scale-[1.02] transition-transform duration-300 border-l-4 border-rose-500">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">
                                    Refunded Total
                                </p>
                                <p class="text-lg sm:text-xl md:text-2xl font-bold text-rose-600 dark:text-rose-400 mt-1 whitespace-nowrap">
                                    {{ formatCurrency(refundedTotal) }}
                                </p>
                            </div>

                            <div class="bg-gradient-to-r from-rose-500 to-pink-500 rounded-full p-2 sm:p-2.5 md:p-3 shadow-lg shrink-0">
                                <svg class="w-5 h-5 sm:w-5 sm:h-5 md:w-6 md:h-6 text-white" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 14l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z">
                                    </path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ===== PAYMENT STATUS STATISTICS - Responsive ===== -->
                <div
                    class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg dark:shadow-gray-800/30 mb-4 sm:mb-6">
                    <div class="p-2 sm:p-4 lg:p-6">
                        <h3
                            class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2 sm:mb-3 flex items-center gap-2 flex-wrap">
                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-blue-600 dark:text-blue-400 shrink-0" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                                </path>
                            </svg>
                            Payment Status Overview                            <span class="text-[10px] sm:text-xs font-normal text-gray-400 dark:text-gray-500 ml-1">(Active Orders)</span>
                        </h3>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3">
                            <div
                                class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-700 rounded-lg p-2 sm:p-3">
                                <div class="flex items-center justify-between gap-1">
                                    <span
                                        class="text-[10px] sm:text-xs font-medium text-yellow-800 dark:text-yellow-300 truncate">Pending</span>
                                    <span
                                        class="text-base sm:text-lg md:text-xl font-bold text-yellow-600 dark:text-yellow-400 shrink-0">{{ paymentStatusStats.pending || 0 }}</span>
                                </div>
                            </div>
                            <div
                                class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-700 rounded-lg p-2 sm:p-3">
                                <div class="flex items-center justify-between gap-1">
                                    <span
                                        class="text-[10px] sm:text-xs font-medium text-green-800 dark:text-green-300 truncate">Paid</span>
                                    <span
                                        class="text-base sm:text-lg md:text-xl font-bold text-green-600 dark:text-green-400 shrink-0">{{ paymentStatusStats.paid || 0 }}</span>
                                </div>
                            </div>
                            <div
                                class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700 rounded-lg p-2 sm:p-3">
                                <div class="flex items-center justify-between gap-1">
                                    <span
                                        class="text-[10px] sm:text-xs font-medium text-red-800 dark:text-red-300 truncate">Failed</span>
                                    <span
                                        class="text-base sm:text-lg md:text-xl font-bold text-red-600 dark:text-red-400 shrink-0">{{ paymentStatusStats.failed || 0 }}</span>
                                </div>
                            </div>
                            <div
                                class="bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg p-2 sm:p-3">
                                <div class="flex items-center justify-between gap-1">
                                    <span
                                        class="text-[10px] sm:text-xs font-medium text-gray-700 dark:text-gray-300 truncate">Refunded</span>
                                    <span
                                        class="text-base sm:text-lg md:text-xl font-bold text-gray-600 dark:text-gray-400 shrink-0">{{ paymentStatusStats.refunded || 0 }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ===== ORDER STATUS STATISTICS - Responsive ===== -->
                <div
                    class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg dark:shadow-gray-800/30 mb-4 sm:mb-6">
                    <div class="p-2 sm:p-4 lg:p-6">
                        <h3
                            class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2 sm:mb-3 flex items-center gap-2 flex-wrap">
                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-indigo-600 dark:text-indigo-400 shrink-0"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4">
                                </path>
                            </svg>
                            Order Status Overview
                            <span class="text-[10px] sm:text-xs font-normal text-gray-400 dark:text-gray-500 ml-1">(Active Orders)</span>
                        </h3>

                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 sm:gap-3">
                            <div
                                class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-700 rounded-lg p-2 sm:p-3">
                                <div class="flex items-center justify-between gap-1">
                                    <span
                                        class="text-[10px] sm:text-xs font-medium text-yellow-800 dark:text-yellow-300 truncate">Pending</span>
                                    <span
                                        class="text-base sm:text-lg md:text-xl font-bold text-yellow-600 dark:text-yellow-400 shrink-0">{{ orderStatusStats.pending || 0 }}</span>
                                </div>
                            </div>
                            <div
                                class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-700 rounded-lg p-2 sm:p-3">
                                <div class="flex items-center justify-between gap-1">
                                    <span
                                        class="text-[10px] sm:text-xs font-medium text-blue-800 dark:text-blue-300 truncate">Processing</span>
                                    <span
                                        class="text-base sm:text-lg md:text-xl font-bold text-blue-600 dark:text-blue-400 shrink-0">{{ orderStatusStats.processing || 0 }}</span>
                                </div>
                            </div>
                            <div class="bg-purple-50 dark:bg-purple-900/20 border border-purple-200 dark:border-purple-700 rounded-lg p-2 sm:p-3">
                                <div class="flex items-center justify-between gap-1">
                                    <span
                                        class="text-[10px] sm:text-xs font-medium text-purple-800 dark:text-purple-300 truncate">Shipped</span>
                                    <span
                                        class="text-base sm:text-lg md:text-xl font-bold text-purple-600 dark:text-purple-400 shrink-0">{{ orderStatusStats.shipped || 0 }}</span>
                                </div>
                            </div>
                            <div
                                class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-700 rounded-lg p-2 sm:p-3">
                                <div class="flex items-center justify-between gap-1">
                                    <span
                                        class="text-[10px] sm:text-xs font-medium text-green-800 dark:text-green-300 truncate">Delivered</span>
                                    <span
                                        class="text-base sm:text-lg md:text-xl font-bold text-green-600 dark:text-green-400 shrink-0">{{ orderStatusStats.delivered || 0 }}</span>
                                </div>
                            </div>
                            <div
                                class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700 rounded-lg p-2 sm:p-3">
                                <div class="flex items-center justify-between gap-1">
                                    <span
                                        class="text-[10px] sm:text-xs font-medium text-red-800 dark:text-red-300 truncate">Cancelled</span>
                                    <span
                                        class="text-base sm:text-lg md:text-xl font-bold text-red-600 dark:text-red-400 shrink-0">{{ orderStatusStats.cancelled || 0 }}</span>
                                </div>
                            </div>
                            <div
                                class="bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg p-2 sm:p-3">
                                <div class="flex items-center justify-between gap-1">
                                    <span
                                        class="text-[10px] sm:text-xs font-medium text-gray-700 dark:text-gray-300 truncate">Refunded</span>
                                    <span
                                        class="text-base sm:text-lg md:text-xl font-bold text-gray-600 dark:text-gray-400 shrink-0">{{ orderStatusStats.refunded || 0 }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters - Fully Responsive -->
                <div
                    class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg dark:shadow-gray-800/30 mb-4 sm:mb-6">
                    <div class="p-2 sm:p-4 lg:p-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 sm:gap-3">
                            <!-- Search -->
                            <div class="col-span-1 sm:col-span-2 lg:col-span-1">
                                <label
                                    class="block text-[10px] sm:text-xs md:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Search</label>
                                <div class="relative">
                                    <input v-model="search" type="text" placeholder="Search orders..."
                                        class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs sm:text-sm pl-7 sm:pl-8" />
                                    <svg class="absolute left-2 sm:left-2.5 top-1/2 transform -translate-y-1/2 w-3 h-3 sm:w-3.5 sm:h-3.5 text-gray-400 dark:text-gray-500"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>
                            </div>

                            <!-- Order Status Filter -->
                            <div>
                                <label
                                    class="block text-[10px] sm:text-xs md:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Order
                                    Status</label>
                                <select v-model="statusFilter"
                                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs sm:text-sm">
                                    <option value="all">All Status</option>
                                    <option v-for="status in orderStatuses" :key="status" :value="status">
                                        {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                                    </option>
                                </select>
                            </div>

                            <!-- Payment Status Filter -->
                            <div>
                                <label
                                    class="block text-[10px] sm:text-xs md:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Payment
                                    Status</label>
                                <select v-model="paymentFilter"
                                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs sm:text-sm">
                                    <option value="all">All Payment</option>
                                    <option v-for="status in paymentStatuses" :key="status" :value="status">
                                        {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Orders Table - Fully Responsive -->
                <div
                    class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg dark:shadow-gray-800/30 min-w-0 w-full">
                    <!-- Mobile Card View - সব তথ্য সহ -->
                    <div class="block sm:hidden">
                        <div v-if="orders.length === 0" class="px-4 py-12 text-center text-gray-500 dark:text-gray-400">
                            <div class="text-4xl mb-2">📭</div>
                            <p class="text-sm font-medium">No orders found</p>
                            <p class="text-xs">Try adjusting your filters</p>
                        </div>
                        <div v-for="order in orders" :key="order.id"
                            class="border-b border-gray-200 dark:border-gray-700 p-4 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition"
                            :class="{ 'opacity-60 bg-gray-50 dark:bg-gray-700/30': isTrashed(order) }">
                            
                            <!-- Order Header -->
                            <div class="flex items-start justify-between mb-2 gap-2">
                                <div class="min-w-0 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                    <span class="text-sm font-bold text-blue-600 dark:text-blue-400 truncate">{{ order.order_number }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ formatDate(order.created_at) }}</span>
                                </div>
                                <span v-if="isTrashed(order)" class="shrink-0 px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300">Deleted</span>
                            </div>

                            <!-- Customer Info -->
                            <div class="mb-2 min-w-0">
                                <div class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ order.full_name }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ order.email }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ order.phone }}</div>
                            </div>

                            <!-- ✅ Products with Color & Size - Mobile View -->
                            <div class="mb-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg p-2">
                                <div v-for="(item, index) in (typeof order.items === 'string' ? JSON.parse(order.items) : order.items)" 
                                     :key="index" 
                                     class="border-b border-gray-200 dark:border-gray-600 last:border-0 py-1.5">
                                    <div class="text-xs font-medium text-gray-900 dark:text-white truncate">{{ item.product_name || 'Product' }}</div>
                                    <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                        <!-- ✅ Color - Mobile এ বড় -->
                                        <span v-if="item.color" 
                                              class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gradient-to-r from-blue-500 to-blue-600 text-white text-xs font-bold shadow-sm">
                                            <span class="w-2.5 h-2.5 rounded-full inline-block border border-white/50" 
                                                  :style="{ backgroundColor: item.color.toLowerCase() }"></span>
                                            🎨 {{ item.color }}
                                        </span>
                                        <span v-else class="text-xs text-gray-400 dark:text-gray-500">🎨 N/A</span>
                                        
                                        <!-- ✅ Size - Mobile এ বড় -->
                                        <span v-if="item.size" 
                                              class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gradient-to-r from-purple-500 to-purple-600 text-white text-xs font-bold shadow-sm">
                                            📏 {{ item.size }}
                                        </span>
                                        <span v-else class="text-xs text-gray-400 dark:text-gray-500">📏 N/A</span>
                                        
                                        <span class="text-xs text-gray-500 dark:text-gray-400">× {{ item.quantity || 1 }}</span>
                                        <span class="text-xs font-semibold text-blue-600 dark:text-blue-400">{{ formatCurrency((item.price || 0) * (item.quantity || 1)) }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Total & Subtotal -->
                            <div class="flex items-center justify-between mb-2 gap-2">
                                <div class="min-w-0">
                                    <div class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ formatCurrency(order.total) }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">Items: {{ getProductCount(order.items) }}</div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-xs text-gray-500 dark:text-gray-400">Sub: {{ formatCurrency(order.subtotal) }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">Ship: {{ formatCurrency(order.shipping) }}</div>
                                </div>
                            </div>

                            <!-- Status Badges -->
                            <div class="flex flex-wrap items-center gap-2 mb-3">
                                <div class="flex items-center gap-1 min-w-0">
                                    <span class="text-xs text-gray-500 dark:text-gray-400 shrink-0">Payment:</span>
                                    <select @change="updatePaymentStatus(order, $event.target.value)"
                                        class="px-1.5 py-0.5 text-[10px] leading-5 font-semibold rounded-full border-0 focus:ring-2 focus:ring-blue-500 cursor-pointer max-w-full"
                                        :class="[getPaymentBadge(order.payment_status), 'focus:outline-none']"
                                        :disabled="isTrashed(order)">
                                        <option v-for="status in paymentStatuses" :key="status" :value="status"
                                            :selected="order.payment_status === status"
                                            class="bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                                            {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                                        </option>
                                    </select>
                                </div>
                                <div class="flex items-center gap-1 min-w-0">
                                    <span class="text-xs text-gray-500 dark:text-gray-400 shrink-0">Order:</span>
                                    <select @change="updateOrderStatus(order, $event.target.value)"
                                        class="px-1.5 py-0.5 text-[10px] leading-5 font-semibold rounded-full border-0 focus:ring-2 focus:ring-blue-500 cursor-pointer max-w-full"
                                        :class="[getStatusBadge(order.order_status), 'focus:outline-none']"
                                        :disabled="isTrashed(order)">
                                        <option v-for="status in orderStatuses" :key="status" :value="status"
                                            :selected="order.order_status === status"
                                            class="bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                                            {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex flex-wrap items-center gap-1">
                                <button @click="openViewModal(order)" class="px-2 py-1 text-xs font-medium text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded transition">View</button>
                                <template v-if="!isTrashed(order)">
                                    <button @click="openEditModal(order)" class="px-2 py-1 text-xs font-medium text-green-600 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/20 rounded transition">Edit</button>
                                    <button @click="openDeleteModal(order)" class="px-2 py-1 text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 rounded transition">Delete</button>
                                </template>
                                <template v-else>
                                    <button @click="openRestoreModal(order)" class="px-2 py-1 text-xs font-medium text-green-600 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/20 rounded transition">Restore</button>
                                    <button @click="openForceDeleteModal(order)" class="px-2 py-1 text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 rounded transition">P. Delete</button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Desktop Table View -->
                    <div class="hidden sm:block overflow-x-auto min-w-0 max-w-full">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col"
                                        class="px-3 py-2 lg:px-6 lg:py-3 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Order #
                                    </th>
                                    <th scope="col"
                                        class="px-3 py-2 lg:px-6 lg:py-3 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider hidden md:table-cell">
                                        Customer
                                    </th>
                                    <th scope="col"
                                        class="px-3 py-2 lg:px-6 lg:py-3 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Total
                                    </th>
                                    <!-- ✅ Products Column with Color & Size - বড় ও Highlighted -->
                                    <th scope="col"
                                        class="px-3 py-2 lg:px-6 lg:py-3 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider hidden lg:table-cell min-w-[300px]">
                                        Products (🎨 Color & 📏 Size)
                                    </th>
                                    <th scope="col"
                                        class="px-3 py-2 lg:px-6 lg:py-3 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider hidden xl:table-cell">
                                        Payment
                                    </th>
                                    <th scope="col"
                                        class="px-3 py-2 lg:px-6 lg:py-3 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Order Status
                                    </th>
                                    <th scope="col"
                                        class="px-3 py-2 lg:px-6 lg:py-3 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider hidden 2xl:table-cell">
                                        Transaction
                                    </th>
                                    <th scope="col"
                                        class="px-3 py-2 lg:px-6 lg:py-3 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider hidden xl:table-cell">
                                        Date
                                    </th>
                                    <th scope="col"
                                        class="px-3 py-2 lg:px-6 lg:py-3 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Status
                                    </th>
                                    <th scope="col"
                                        class="px-3 py-2 lg:px-6 lg:py-3 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-if="orders.length === 0">
                                    <td colspan="10" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                        <div class="text-4xl mb-2">📭</div>
                                        <p class="text-base font-medium">No orders found</p>
                                        <p class="text-sm">Try adjusting your filters</p>
                                    </td>
                                </tr>
                                <tr v-for="order in orders" :key="order.id"
                                    class="hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                                    :class="{ 'opacity-60 bg-gray-50 dark:bg-gray-700/30': isTrashed(order) }">
                                    <td class="px-3 py-2 lg:px-6 lg:py-4 whitespace-nowrap">
                                        <div
                                            class="text-xs sm:text-sm font-medium text-blue-600 dark:text-blue-400 truncate max-w-[90px] lg:max-w-none">
                                            {{ order.order_number }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-2 lg:px-6 lg:py-4 hidden md:table-cell">
                                        <div
                                            class="text-xs sm:text-sm text-gray-900 dark:text-white font-medium truncate max-w-[140px] lg:max-w-[200px]">
                                            {{ order.full_name }}</div>
                                        <div
                                            class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-[140px] lg:max-w-[200px]">
                                            {{ order.email }}</div>
                                        <div
                                            class="text-xs text-gray-500 dark:text-gray-400 hidden lg:block truncate max-w-[200px]">
                                            {{ order.phone }}</div>
                                    </td>
                                    <td class="px-3 py-2 lg:px-6 lg:py-4 whitespace-nowrap">
                                        <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">{{
                                            formatCurrency(order.total) }}</div>
                                        <div class="text-[10px] text-gray-500 dark:text-gray-400 hidden sm:block">Sub:
                                            {{ formatCurrency(order.subtotal) }}</div>
                                        <div class="text-[10px] text-gray-500 dark:text-gray-400 hidden sm:block">Ship:
                                            {{ formatCurrency(order.shipping) }}</div>
                                    </td>
                                    <!-- ✅ Products Column with Color & Size - বড় ও Highlighted -->
                                    <td class="px-3 py-2 lg:px-6 lg:py-4 hidden lg:table-cell">
                                        <div class="space-y-2">
                                            <div v-for="(item, index) in (typeof order.items === 'string' ? JSON.parse(order.items) : order.items)" 
                                                 :key="index" 
                                                 class="text-xs text-gray-900 dark:text-white border-b border-gray-100 dark:border-gray-700 last:border-0 pb-2 last:pb-0">
                                                <div class="font-medium truncate max-w-[200px]" :title="item.product_name">
                                                    {{ item.product_name || 'Product' }}
                                                </div>
                                                <div class="flex items-center gap-3 mt-1 flex-wrap">
                                                    <!-- ✅ Color - বড় ও Highlighted -->
                                                    <span v-if="item.color" 
                                                          class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gradient-to-r from-blue-500 to-blue-600 text-white text-sm font-bold shadow-md shadow-blue-500/30 border border-blue-400/30">
                                                        <span class="w-3 h-3 rounded-full inline-block border-2 border-white/50" 
                                                              :style="{ backgroundColor: item.color.toLowerCase() }"></span>
                                                        🎨 {{ item.color }}
                                                    </span>
                                                    <span v-else class="text-sm text-gray-400 dark:text-gray-500 px-2 py-1 bg-gray-100 dark:bg-gray-700 rounded-lg">🎨 Color: N/A</span>
                                                    
                                                    <!-- ✅ Size - বড় ও Highlighted -->
                                                    <span v-if="item.size" 
                                                          class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gradient-to-r from-purple-500 to-purple-600 text-white text-sm font-bold shadow-md shadow-purple-500/30 border border-purple-400/30">
                                                        📏 {{ item.size }}
                                                    </span>
                                                    <span v-else class="text-sm text-gray-400 dark:text-gray-500 px-2 py-1 bg-gray-100 dark:bg-gray-700 rounded-lg">📏 Size: N/A</span>
                                                    
                                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                                        × {{ item.quantity || 1 }}
                                                    </span>
                                                    <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                                        {{ formatCurrency((item.price || 0) * (item.quantity || 1)) }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-2 lg:px-6 lg:py-4 whitespace-nowrap hidden xl:table-cell">
                                        <select @change="updatePaymentStatus(order, $event.target.value)"
                                            class="px-1.5 py-0.5 text-[10px] leading-5 font-semibold rounded-full border-0 focus:ring-2 focus:ring-blue-500 cursor-pointer max-w-[70px] sm:max-w-[80px]"
                                            :class="[getPaymentBadge(order.payment_status), 'focus:outline-none']"
                                            :disabled="isTrashed(order)">
                                            <option v-for="status in paymentStatuses" :key="status" :value="status"
                                                :selected="order.payment_status === status"
                                                class="bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                                                {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                                            </option>
                                        </select>
                                        <div
                                            class="text-[10px] text-gray-500 dark:text-gray-400 mt-0.5 truncate max-w-[80px]">
                                            {{ order.payment_method || 'N/A' }}</div>
                                    </td>
                                    <td class="px-3 py-2 lg:px-6 lg:py-4 whitespace-nowrap">
                                        <select @change="updateOrderStatus(order, $event.target.value)"
                                            class="px-1.5 py-0.5 text-[10px] leading-5 font-semibold rounded-full border-0 focus:ring-2 focus:ring-blue-500 cursor-pointer max-w-[70px] sm:max-w-[90px]"
                                            :class="[getStatusBadge(order.order_status), 'focus:outline-none']"
                                            :disabled="isTrashed(order)">
                                            <option v-for="status in orderStatuses" :key="status" :value="status"
                                                :selected="order.order_status === status"
                                                class="bg-white dark:bg-gray-800 text-gray-900 dark:text-white">
                                                {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                                            </option>
                                        </select>
                                    </td>
                                    <td class="px-3 py-2 lg:px-6 lg:py-4 whitespace-nowrap hidden 2xl:table-cell">
                                        <div
                                            class="text-[10px] text-gray-900 dark:text-gray-300 font-mono truncate max-w-[80px] lg:max-w-[100px]">
                                            {{ order.bkash_transaction_id || 'N/A' }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-2 lg:px-6 lg:py-4 whitespace-nowrap hidden xl:table-cell">
                                        <div class="text-[10px] text-gray-900 dark:text-gray-300">{{
                                            formatDate(order.created_at) }}</div>
                                        <div v-if="isTrashed(order)" class="text-[10px] text-red-500 dark:text-red-400">
                                            Del: {{ formatDate(order.deleted_at) }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-2 lg:px-6 lg:py-4 whitespace-nowrap">
                                        <span v-if="isTrashed(order)"
                                            class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300">
                                            Deleted
                                        </span>
                                        <span v-else
                                            class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300">
                                            Active
                                        </span>
                                    </td>
                                    <td
                                        class="px-3 py-2 lg:px-6 lg:py-4 whitespace-nowrap text-[10px] sm:text-xs font-medium">
                                        <template v-if="!isTrashed(order)">
                                            <button @click="openViewModal(order)"
                                                class="text-blue-600 dark:text-blue-400 hover:text-blue-900 dark:hover:text-blue-300 mr-1 sm:mr-2">
                                                View
                                            </button>
                                            <button @click="openEditModal(order)"
                                                class="text-green-600 dark:text-green-400 hover:text-green-900 dark:hover:text-green-300 mr-1 sm:mr-2">
                                                Edit
                                            </button>
                                            <button @click="openDeleteModal(order)"
                                                class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">
                                                Delete
                                            </button>
                                        </template>
                                        <template v-else>
                                            <button @click="openRestoreModal(order)"
                                                class="text-green-600 dark:text-green-400 hover:text-green-900 dark:hover:text-green-300 mr-1 sm:mr-2">
                                                Restore
                                            </button>
                                            <button @click="openForceDeleteModal(order)"
                                                class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">
                                                P. Delete
                                            </button>
                                        </template>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination - Responsive -->
                    <div class="bg-white dark:bg-gray-800 px-3 py-2.5 sm:px-4 sm:py-3 border-t border-gray-200 dark:border-gray-700"
                        v-if="totalPages > 1">
                        <div class="flex flex-col sm:flex-row items-center justify-between gap-2 sm:gap-3">
                            <div
                                class="text-[10px] sm:text-xs text-gray-700 dark:text-gray-300 text-center sm:text-left">
                                Showing
                                <span class="font-medium">{{ ((currentPage - 1) * itemsPerPage) + 1 }}</span>
                                to
                                <span class="font-medium">{{ Math.min(currentPage * itemsPerPage,
                                    props.pagination.total)
                                    }}</span>
                                of
                                <span class="font-medium">{{ props.pagination.total }}</span>
                                results
                            </div>
                            <div class="flex flex-wrap justify-center gap-1 max-w-full">
                                <button @click="goToPage(currentPage - 1)" :disabled="currentPage === 1"
                                    class="px-2 sm:px-2.5 py-1 text-[10px] sm:text-xs rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed">
                                    Prev
                                </button>
                                <button v-for="page in totalPages" :key="page" @click="goToPage(page)"
                                    class="px-2.5 sm:px-3 py-1 text-[10px] sm:text-xs rounded-md border"
                                    :class="page === currentPage ? 'bg-blue-600 text-white border-blue-600' : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600'"
                                    v-show="page === 1 || page === totalPages || Math.abs(page - currentPage) <= 2">
                                    {{ page }}
                                </button>
                                <span v-if="currentPage > 3 && totalPages > 5"
                                    class="px-2 py-1 text-[10px] sm:text-xs text-gray-500 dark:text-gray-400">...</span>
                                <button @click="goToPage(currentPage + 1)" :disabled="currentPage === totalPages"
                                    class="px-2 sm:px-2.5 py-1 text-[10px] sm:text-xs rounded-md border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed">
                                    Next
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- View Modal -->
        <div v-if="showViewModal" class="fixed inset-0 z-50 overflow-y-auto" @click.self="closeModals">
            <div class="flex items-center justify-center min-h-screen px-2 sm:px-4 py-4 sm:py-0">
                <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>

                <div
                    class="relative bg-white dark:bg-gray-800 rounded-lg max-w-2xl w-full shadow-xl dark:shadow-gray-900/50 transform transition-all max-h-[95vh] sm:max-h-[90vh] overflow-y-auto mx-2 sm:mx-0">
                    <div
                        class="sticky top-0 bg-white dark:bg-gray-800 z-10 flex items-start justify-between p-3 sm:p-4 border-b border-gray-200 dark:border-gray-700 gap-2">
                        <h3
                            class="text-sm sm:text-base md:text-lg font-semibold text-gray-900 dark:text-white truncate min-w-0">
                            Order Details #{{ selectedOrder?.order_number }}
                        </h3>
                        <button @click="closeModals"
                            class="text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-300 shrink-0">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12">
                                </path>
                            </svg>
                        </button>
                    </div>

                    <div class="p-3 sm:p-4 md:p-6 space-y-3 sm:space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                            <div class="min-w-0">
                                <label
                                    class="text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-400">Customer</label>
                                <p class="text-sm font-medium text-gray-900 dark:text-white break-words">{{
                                    selectedOrder?.full_name }}</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400 break-words">{{ selectedOrder?.email
                                    }}</p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">{{ selectedOrder?.phone }}</p>
                            </div>
                            <div class="min-w-0">
                                <label class="text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-400">Order
                                    Date</label>
                                <p class="text-sm text-gray-900 dark:text-white">{{
                                    formatDate(selectedOrder?.created_at) }}</p>
                                <label
                                    class="text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-400 mt-1 block">Order
                                    Status</label>
                                <span class="inline-block px-2 py-0.5 text-[10px] sm:text-xs font-semibold rounded-full"
                                    :class="getStatusBadge(selectedOrder?.order_status)">
                                    {{ selectedOrder?.order_status?.charAt(0).toUpperCase() +
                                    selectedOrder?.order_status?.slice(1) }}
                                </span>
                            </div>
                        </div>

                        <!-- ✅ Products Section with Color & Size - বড় ও Highlighted -->
                        <div class="border-t border-gray-200 dark:border-gray-700 pt-3 sm:pt-4">
                            <h4 class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Products</h4>
                            <div class="space-y-2">
                                <div v-if="selectedOrder?.items">
                                    <div v-for="(item, index) in (typeof selectedOrder.items === 'string' ? JSON.parse(selectedOrder.items) : selectedOrder.items)" 
                                         :key="index"
                                        class="flex flex-col sm:flex-row sm:items-center justify-between py-2 border-b border-gray-100 dark:border-gray-700 last:border-0 gap-1 sm:gap-2">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs sm:text-sm font-medium text-gray-900 dark:text-white truncate">
                                                {{ item.product_name || 'Product' }}
                                            </p>
                                            <div class="flex flex-wrap items-center gap-3 mt-1">
                                                <!-- ✅ Color - বড় ও Highlighted -->
                                                <span v-if="item.color" 
                                                      class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gradient-to-r from-blue-500 to-blue-600 text-white text-sm font-bold shadow-md shadow-blue-500/30 border border-blue-400/30">
                                                    <span class="w-3 h-3 rounded-full inline-block border-2 border-white/50" 
                                                          :style="{ backgroundColor: item.color.toLowerCase() }"></span>
                                                    🎨 {{ item.color }}
                                                </span>
                                                <span v-else class="text-sm text-gray-400 dark:text-gray-500 px-2 py-1 bg-gray-100 dark:bg-gray-700 rounded-lg">🎨 Color: N/A</span>
                                                
                                                <!-- ✅ Size - বড় ও Highlighted -->
                                                <span v-if="item.size" 
                                                      class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gradient-to-r from-purple-500 to-purple-600 text-white text-sm font-bold shadow-md shadow-purple-500/30 border border-purple-400/30">
                                                    📏 {{ item.size }}
                                                </span>
                                                <span v-else class="text-sm text-gray-400 dark:text-gray-500 px-2 py-1 bg-gray-100 dark:bg-gray-700 rounded-lg">📏 Size: N/A</span>
                                                
                                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                                    × {{ item.quantity || 0 }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="text-xs sm:text-sm font-medium text-gray-900 dark:text-white shrink-0">
                                            {{ formatCurrency((item.price || 0) * (item.quantity || 0)) }}
                                        </div>
                                    </div>
                                </div>
                                <div v-else>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">No products found in this order</p>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-gray-200 dark:border-gray-700 pt-3 sm:pt-4">
                            <h4 class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Order
                                Summary
                            </h4>
                            <div class="space-y-1.5 text-sm">
                                <div class="flex justify-between text-xs sm:text-sm gap-2">
                                    <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
                                    <span class="font-medium text-gray-900 dark:text-white">{{
                                        formatCurrency(selectedOrder?.subtotal) }}</span>
                                </div>
                                <div class="flex justify-between text-xs sm:text-sm gap-2">
                                    <span class="text-gray-600 dark:text-gray-400">Shipping</span>
                                    <span class="font-medium text-gray-900 dark:text-white">{{
                                        formatCurrency(selectedOrder?.shipping) }}</span>
                                </div>
                                <div
                                    class="flex justify-between border-t border-gray-200 dark:border-gray-700 pt-1.5 text-xs sm:text-sm gap-2">
                                    <span class="font-semibold text-gray-900 dark:text-white">Total</span>
                                    <span class="font-bold text-blue-600 dark:text-blue-400">{{
                                        formatCurrency(selectedOrder?.total) }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-gray-200 dark:border-gray-700 pt-3 sm:pt-4">
                            <h4 class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Payment
                                Details
                            </h4>
                            <div class="space-y-1.5 text-xs sm:text-sm">
                                <div class="flex justify-between gap-2">
                                    <span class="text-gray-600 dark:text-gray-400 shrink-0">Method</span>
                                    <span class="font-medium text-gray-900 dark:text-white text-right break-words">{{
                                        selectedOrder?.payment_method || 'N/A' }}</span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span class="text-gray-600 dark:text-gray-400 shrink-0">Transaction ID</span>
                                    <span
                                        class="font-mono text-xs text-gray-900 dark:text-white text-right break-all">{{
                                        selectedOrder?.bkash_transaction_id || 'N/A' }}</span>
                                </div>
                                <div class="flex justify-between gap-2">
                                    <span class="text-gray-600 dark:text-gray-400 shrink-0">Payment Status</span>
                                    <span
                                        class="inline-block px-2 py-0.5 text-[10px] sm:text-xs font-semibold rounded-full"
                                        :class="getPaymentBadge(selectedOrder?.payment_status)">
                                        {{ selectedOrder?.payment_status?.charAt(0).toUpperCase() +
                                        selectedOrder?.payment_status?.slice(1) }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-gray-200 dark:border-gray-700 pt-3 sm:pt-4">
                            <h4 class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Shipping
                                Address
                            </h4>
                            <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 break-words">{{
                                selectedOrder?.shipping_address || 'N/A' }}</p>
                            <div class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 mt-1 break-words">
                                <span>{{ selectedOrder?.city }}, {{ selectedOrder?.state }}</span>
                                <span v-if="selectedOrder?.postal_code" class="ml-1">- {{ selectedOrder?.postal_code
                                    }}</span>
                            </div>
                            <div class="text-xs sm:text-sm text-gray-600 dark:text-gray-400">{{ selectedOrder?.country
                                ||
                                'Bangladesh' }}</div>
                        </div>
                    </div>

                    <div
                        class="sticky bottom-0 bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 p-3 sm:p-4">
                        <button @click="closeModals"
                            class="w-full px-4 py-2 text-xs sm:text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Modal -->
        <div v-if="showEditModal" class="fixed inset-0 z-50 overflow-y-auto" @click.self="closeModals">
            <div class="flex items-center justify-center min-h-screen px-2 sm:px-4 py-4 sm:py-0">
                <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>

                <div
                    class="relative bg-white dark:bg-gray-800 rounded-lg max-w-2xl w-full shadow-xl dark:shadow-gray-900/50 transform transition-all max-h-[95vh] sm:max-h-[90vh] overflow-y-auto mx-2 sm:mx-0">
                    <div
                        class="sticky top-0 bg-white dark:bg-gray-800 z-10 flex items-start justify-between p-3 sm:p-4 border-b border-gray-200 dark:border-gray-700 gap-2">
                        <h3
                            class="text-sm sm:text-base md:text-lg font-semibold text-gray-900 dark:text-white truncate min-w-0">
                            Edit Order #{{ selectedOrder?.order_number }}
                        </h3>
                        <button @click="closeModals"
                            class="text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-300 shrink-0">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12">
                                </path>
                            </svg>
                        </button>
                    </div>

                    <div class="p-3 sm:p-4 md:p-6 space-y-3 sm:space-y-4">
                        <div>
                            <label
                                class="block text-[10px] sm:text-xs md:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Payment
                                Method</label>
                            <input v-model="editForm.payment_method" type="text"
                                placeholder="e.g., bkash, cash_on_delivery"
                                class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs sm:text-sm" />
                        </div>

                        <div>
                            <label
                                class="block text-[10px] sm:text-xs md:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Transaction
                                ID</label>
                            <input v-model="editForm.bkash_transaction_id" type="text"
                                placeholder="Enter transaction ID"
                                class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs sm:text-sm" />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                            <div>
                                <label
                                    class="block text-[10px] sm:text-xs md:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Shipping
                                    Amount</label>
                                <input v-model="editForm.shipping" type="number" step="0.01"
                                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs sm:text-sm" />
                            </div>
                            <div>
                                <label
                                    class="block text-[10px] sm:text-xs md:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Total
                                    Amount</label>
                                <input v-model="editForm.total" type="number" step="0.01"
                                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs sm:text-sm" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                            <div>
                                <label
                                    class="block text-[10px] sm:text-xs md:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Order
                                    Status</label>
                                <select v-model="editForm.order_status"
                                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs sm:text-sm">
                                    <option v-for="status in orderStatuses" :key="status" :value="status">
                                        {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label
                                    class="block text-[10px] sm:text-xs md:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Payment
                                    Status</label>
                                <select v-model="editForm.payment_status"
                                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs sm:text-sm">
                                    <option v-for="status in paymentStatuses" :key="status" :value="status">
                                        {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div
                        class="sticky bottom-0 bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 p-3 sm:p-4 flex flex-col sm:flex-row items-center justify-end gap-2 sm:gap-3">
                        <button @click="closeModals"
                            class="w-full sm:w-auto px-4 py-2 text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition">
                            Cancel
                        </button>
                        <button @click="updateOrder" :disabled="isSubmitting"
                            class="w-full sm:w-auto px-4 py-2 text-xs sm:text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                            <span v-if="isSubmitting">Updating...</span>
                            <span v-else>Update Order</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Modal -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 overflow-y-auto" @click.self="closeModals">
            <div class="flex items-center justify-center min-h-screen px-2 sm:px-4 py-4 sm:py-0">
                <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>

                <div
                    class="relative bg-white dark:bg-gray-800 rounded-lg max-w-md w-full shadow-xl dark:shadow-gray-900/50 transform transition-all mx-2 sm:mx-0">
                    <div class="p-4 sm:p-6">
                        <div class="flex items-center justify-center mb-4">
                            <div
                                class="w-12 h-12 sm:w-16 sm:h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 sm:w-8 sm:h-8 text-red-600 dark:text-red-400" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                    </path>
                                </svg>
                            </div>
                        </div>

                        <h3 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-white text-center mb-2">
                            Move to Trash
                        </h3>
                        <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 text-center break-words">
                            Are you sure you want to delete order #{{ selectedOrder?.order_number }}?
                            This will move it to trash. You can restore it later.
                        </p>

                        <div class="mt-4 sm:mt-6 flex flex-col sm:flex-row justify-center gap-2 sm:gap-3">
                            <button @click="closeModals"
                                class="px-4 py-2 text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition w-full sm:w-auto">
                                Cancel
                            </button>
                            <button @click="deleteOrder" :disabled="isSubmitting"
                                class="px-4 py-2 text-xs sm:text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 transition disabled:opacity-50 disabled:cursor-not-allowed w-full sm:w-auto">
                                <span v-if="isSubmitting">Deleting...</span>
                                <span v-else>Move to Trash</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Restore Modal -->
        <div v-if="showRestoreModal" class="fixed inset-0 z-50 overflow-y-auto" @click.self="closeModals">
            <div class="flex items-center justify-center min-h-screen px-2 sm:px-4 py-4 sm:py-0">
                <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>

                <div
                    class="relative bg-white dark:bg-gray-800 rounded-lg max-w-md w-full shadow-xl dark:shadow-gray-900/50 transform transition-all mx-2 sm:mx-0">
                    <div class="p-4 sm:p-6">
                        <div class="flex items-center justify-center mb-4">
                            <div
                                class="w-12 h-12 sm:w-16 sm:h-16 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 sm:w-8 sm:h-8 text-green-600 dark:text-green-400" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                                    </path>
                                </svg>
                            </div>
                        </div>

                        <h3 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-white text-center mb-2">
                            Restore Order
                        </h3>
                        <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 text-center break-words">
                            Are you sure you want to restore order #{{ selectedOrder?.order_number }}?
                            This will make it visible again.
                        </p>

                        <div class="mt-4 sm:mt-6 flex flex-col sm:flex-row justify-center gap-2 sm:gap-3">
                            <button @click="closeModals"
                                class="px-4 py-2 text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition w-full sm:w-auto">
                                Cancel
                            </button>
                            <button @click="restoreOrder" :disabled="isSubmitting"
                                class="px-4 py-2 text-xs sm:text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition disabled:opacity-50 disabled:cursor-not-allowed w-full sm:w-auto">
                                <span v-if="isSubmitting">Restoring...</span>
                                <span v-else>Restore Order</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Force Delete Modal -->
        <div v-if="showForceDeleteModal" class="fixed inset-0 z-50 overflow-y-auto" @click.self="closeModals">
            <div class="flex items-center justify-center min-h-screen px-2 sm:px-4 py-4 sm:py-0">
                <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>

                <div
                    class="relative bg-white dark:bg-gray-800 rounded-lg max-w-md w-full shadow-xl dark:shadow-gray-900/50 transform transition-all mx-2 sm:mx-0">
                    <div class="p-4 sm:p-6">
                        <div class="flex items-center justify-center mb-4">
                            <div
                                class="w-12 h-12 sm:w-16 sm:h-16 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 sm:w-8 sm:h-8 text-red-600 dark:text-red-400" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                    </path>
                                </svg>
                            </div>
                        </div>

                        <h3 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-white text-center mb-2">
                            Permanently Delete Order
                        </h3>
                        <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 text-center break-words">
                            Are you sure you want to permanently delete order #{{ selectedOrder?.order_number }}?
                            <span class="text-red-600 dark:text-red-400 font-medium">This action cannot be
                                undone!</span>
                        </p>

                        <div class="mt-4 sm:mt-6 flex flex-col sm:flex-row justify-center gap-2 sm:gap-3">
                            <button @click="closeModals"
                                class="px-4 py-2 text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition w-full sm:w-auto">
                                Cancel
                            </button>
                            <button @click="forceDeleteOrder" :disabled="isSubmitting"
                                class="px-4 py-2 text-xs sm:text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 transition disabled:opacity-50 disabled:cursor-not-allowed w-full sm:w-auto">
                                <span v-if="isSubmitting">Deleting...</span>
                                <span v-else>Permanently Delete</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Custom scrollbar */
::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 3px;
}

::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

/* Dark mode scrollbar */
@media (prefers-color-scheme: dark) {
    ::-webkit-scrollbar-track {
        background: #1f2937;
    }

    ::-webkit-scrollbar-thumb {
        background: #4b5563;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: #6b7280;
    }
}

/* Toast animation */
.transition-all {
    transition: all 0.3s ease-in-out;
}

/* Dropdown select styling */
select {
    appearance: none;
    -webkit-appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%236B7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
    background-position: right 0.5rem center;
    background-repeat: no-repeat;
    background-size: 1.25em 1.25em;
    padding-right: 2rem;
}

select:focus {
    outline: none;
    ring: 2px solid #3b82f6;
}

select:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* Modal backdrop */
.fixed.inset-0.bg-black\/50 {
    backdrop-filter: blur(4px);
}

/* Smooth modal transitions */
.relative.bg-white.rounded-lg {
    animation: modalSlideIn 0.2s ease-out;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: scale(0.95) translateY(-10px);
    }

    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

/* Mobile card hover effect */
.block.sm\:hidden .border-b {
    transition: background-color 0.2s ease;
}

/* Responsive table improvements */
@media (max-width: 640px) {
    .overflow-x-auto {
        -webkit-overflow-scrolling: touch;
    }
}

/* Status badge improvements */
select[class*="bg-"] {
    padding: 0.125rem 0.5rem;
    font-size: 0.6875rem;
}

/* Better touch targets on mobile */
@media (max-width: 640px) {

    button,
    select {
        min-height: 36px;
    }
}

/* Extra small devices */
@media (max-width: 360px) {
    .text-[10px] {
        font-size: 8px;
    }

    .text-xs {
        font-size: 10px;
    }

    .p-2 {
        padding: 0.375rem;
    }

    .gap-2 {
        gap: 0.375rem;
    }
}

/* Landscape phone support */
@media (max-height: 500px) and (orientation: landscape) {
    .min-h-screen {
        min-height: auto;
    }

    .py-4 {
        padding-top: 0.5rem;
        padding-bottom: 0.5rem;
    }
}
</style>