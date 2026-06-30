<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';

// Get page props
const page = usePage();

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
    return '৳' + parseFloat(amount).toFixed(2);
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

// Get status badge color
const getStatusBadge = (status) => {
    const statusMap = {
        'pending': 'bg-yellow-100 text-yellow-800',
        'processing': 'bg-blue-100 text-blue-800',
        'shipped': 'bg-purple-100 text-purple-800',
        'delivered': 'bg-green-100 text-green-800',
        'cancelled': 'bg-red-100 text-red-800',
        'refunded': 'bg-gray-100 text-gray-800'
    };
    return statusMap[status?.toLowerCase()] || 'bg-gray-100 text-gray-800';
};

// Get payment status badge
const getPaymentBadge = (status) => {
    const statusMap = {
        'pending': 'bg-yellow-100 text-yellow-800',
        'paid': 'bg-green-100 text-green-800',
        'failed': 'bg-red-100 text-red-800',
        'refunded': 'bg-gray-100 text-gray-800'
    };
    return statusMap[status?.toLowerCase()] || 'bg-gray-100 text-gray-800';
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
    currentPage.value = 1; // Reset to first page when filter changes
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

// Update status inline with inline toast
const updateOrderStatus = (order, newStatus) => {
    const oldStatus = order.order_status;
    const formData = {
        id: order.id,
        order_status: newStatus,
        payment_status: order.payment_status,
        payment_method: order.payment_method,
        bkash_transaction_id: order.bkash_transaction_id,
        shipping: order.shipping,
        total: order.total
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

// Update payment status inline with inline toast
const updatePaymentStatus = (order, newStatus) => {
    const oldStatus = order.payment_status;
    const formData = {
        id: order.id,
        order_status: order.order_status,
        payment_status: newStatus,
        payment_method: order.payment_method,
        bkash_transaction_id: order.bkash_transaction_id,
        shipping: order.shipping,
        total: order.total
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
};

// Open delete modal
const openDeleteModal = (order) => {
    selectedOrder.value = order;
    showDeleteModal.value = true;
};

// Close modals
const closeModals = () => {
    showEditModal.value = false;
    showDeleteModal.value = false;
    selectedOrder.value = null;
    isSubmitting.value = false;
};

// Update order with inline toast
const updateOrder = () => {
    isSubmitting.value = true;
    showToast('Updating order...', 'warning');
    
    router.put(`/sales/${editForm.value.id}`, editForm.value, {
        onSuccess: () => {
            closeModals();
            showToast('Order updated successfully!', 'success');
            // Refresh the page data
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

// Delete order with inline toast
const deleteOrder = () => {
    isSubmitting.value = true;
    showToast('Deleting order...', 'warning');
    
    router.delete(`/sales/${selectedOrder.value.id}`, {
        onSuccess: () => {
            closeModals();
            showToast('Order deleted successfully!', 'success');
            // Refresh the page data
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

// View order details
const viewOrder = (order) => {
    alert(`Order #${order.order_number}\nCustomer: ${order.full_name}\nTotal: ${formatCurrency(order.total)}\nStatus: ${order.order_status}`);
};
</script>

<template>
    <Head title="Sales" />

    <AuthenticatedLayout>
        <!-- Toast Notification -->
        <div 
            v-if="toast.show"
            class="fixed top-20 right-4 z-50 transform transition-all duration-500 ease-in-out"
            :class="toast.show ? 'translate-x-0 opacity-100' : 'translate-x-full opacity-0'"
        >
            <div 
                class="flex items-center gap-3 px-6 py-4 rounded-lg shadow-lg min-w-[350px] max-w-[500px]"
                :class="{
                    'bg-green-50 border border-green-200': toast.type === 'success',
                    'bg-red-50 border border-red-200': toast.type === 'error',
                    'bg-yellow-50 border border-yellow-200': toast.type === 'warning'
                }"
            >
                <div 
                    class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0"
                    :class="{
                        'bg-green-100': toast.type === 'success',
                        'bg-red-100': toast.type === 'error',
                        'bg-yellow-100': toast.type === 'warning'
                    }"
                >
                    <span 
                        class="text-xl"
                        :class="{
                            'text-green-600': toast.type === 'success',
                            'text-red-600': toast.type === 'error',
                            'text-yellow-600': toast.type === 'warning'
                        }"
                    >
                        {{ toast.type === 'success' ? '✓' : toast.type === 'error' ? '✕' : '⏳' }}
                    </span>
                </div>
                <div class="flex-1">
                    <p class="text-sm font-medium" :class="{
                        'text-green-800': toast.type === 'success',
                        'text-red-800': toast.type === 'error',
                        'text-yellow-800': toast.type === 'warning'
                    }">
                        {{ toast.message }}
                    </p>
                </div>
                <button @click="hideToast" class="text-gray-400 hover:text-gray-600 flex-shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        </div>

        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Sales Dashboard
                </h2>
                <div class="flex items-center gap-2">
                    <span class="text-sm text-gray-600">Total Orders:</span>
                    <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-semibold">
                        {{ props.pagination.total || 0 }}
                    </span>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Filters -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <!-- Search -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                                <input 
                                    v-model="search"
                                    type="text" 
                                    placeholder="Search by order #, customer, email, transaction ID..."
                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                />
                            </div>

                            <!-- Order Status Filter -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Order Status</label>
                                <select 
                                    v-model="statusFilter"
                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                >
                                    <option value="all">All Status</option>
                                    <option v-for="status in orderStatuses" :key="status" :value="status">
                                        {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                                    </option>
                                </select>
                            </div>

                            <!-- Payment Status Filter -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Payment Status</label>
                                <select 
                                    v-model="paymentFilter"
                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                >
                                    <option value="all">All Payment</option>
                                    <option v-for="status in paymentStatuses" :key="status" :value="status">
                                        {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Order #
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Customer
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Total
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Items
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Payment Status
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Order Status
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Transaction ID
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Date
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-if="orders.length === 0">
                                    <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                                        <div class="text-4xl mb-2">📭</div>
                                        <p class="text-lg font-medium">No orders found</p>
                                        <p class="text-sm">Try adjusting your filters</p>
                                    </td>
                                </tr>
                                <tr v-for="order in orders" :key="order.id" class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-blue-600">
                                            {{ order.order_number }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="text-sm text-gray-900 font-medium">{{ order.full_name }}</div>
                                        <div class="text-sm text-gray-500">{{ order.email }}</div>
                                        <div class="text-sm text-gray-500">{{ order.phone }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-bold text-gray-900">{{ formatCurrency(order.total) }}</div>
                                        <div class="text-xs text-gray-500">Subtotal: {{ formatCurrency(order.subtotal) }}</div>
                                        <div class="text-xs text-gray-500">Shipping: {{ formatCurrency(order.shipping) }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">{{ order.total_items || 0 }} items</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <select 
                                            @change="updatePaymentStatus(order, $event.target.value)"
                                            class="px-2 py-1 text-xs leading-5 font-semibold rounded-full border-0 focus:ring-2 focus:ring-blue-500 cursor-pointer"
                                            :class="[getPaymentBadge(order.payment_status), 'focus:outline-none']"
                                        >
                                            <option v-for="status in paymentStatuses" :key="status" :value="status" 
                                                :selected="order.payment_status === status"
                                                class="bg-white text-gray-900"
                                            >
                                                {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                                            </option>
                                        </select>
                                        <div class="text-xs text-gray-500 mt-1">{{ order.payment_method || 'N/A' }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <select 
                                            @change="updateOrderStatus(order, $event.target.value)"
                                            class="px-2 py-1 text-xs leading-5 font-semibold rounded-full border-0 focus:ring-2 focus:ring-blue-500 cursor-pointer"
                                            :class="[getStatusBadge(order.order_status), 'focus:outline-none']"
                                        >
                                            <option v-for="status in orderStatuses" :key="status" :value="status"
                                                :selected="order.order_status === status"
                                                class="bg-white text-gray-900"
                                            >
                                                {{ status.charAt(0).toUpperCase() + status.slice(1) }}
                                            </option>
                                        </select>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900 font-mono">
                                            {{ order.bkash_transaction_id || 'N/A' }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm text-gray-900">{{ formatDate(order.created_at) }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <button 
                                            @click="viewOrder(order)"
                                            class="text-blue-600 hover:text-blue-900 mr-2"
                                        >
                                            View
                                        </button>
                                        <button 
                                            @click="openEditModal(order)"
                                            class="text-green-600 hover:text-green-900 mr-2"
                                        >
                                            Edit
                                        </button>
                                        <button 
                                            @click="openDeleteModal(order)"
                                            class="text-red-600 hover:text-red-900"
                                        >
                                            Delete
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6" v-if="totalPages > 1">
                        <div class="flex items-center justify-between">
                            <div class="flex-1 flex justify-between sm:hidden">
                                <button 
                                    @click="goToPage(currentPage - 1)"
                                    :disabled="currentPage === 1"
                                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    Previous
                                </button>
                                <button 
                                    @click="goToPage(currentPage + 1)"
                                    :disabled="currentPage === totalPages"
                                    class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50"
                                >
                                    Next
                                </button>
                            </div>
                            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-sm text-gray-700">
                                        Showing 
                                        <span class="font-medium">{{ ((currentPage - 1) * itemsPerPage) + 1 }}</span>
                                        to 
                                        <span class="font-medium">{{ Math.min(currentPage * itemsPerPage, props.pagination.total) }}</span>
                                        of 
                                        <span class="font-medium">{{ props.pagination.total }}</span>
                                        results
                                    </p>
                                </div>
                                <div>
                                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                                        <button 
                                            @click="goToPage(currentPage - 1)"
                                            :disabled="currentPage === 1"
                                            class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50"
                                        >
                                            Previous
                                        </button>
                                        <button 
                                            v-for="page in totalPages" 
                                            :key="page"
                                            @click="goToPage(page)"
                                            class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium"
                                            :class="page === currentPage ? 'bg-blue-50 text-blue-600 border-blue-500' : 'text-gray-700 hover:bg-gray-50'"
                                        >
                                            {{ page }}
                                        </button>
                                        <button 
                                            @click="goToPage(currentPage + 1)"
                                            :disabled="currentPage === totalPages"
                                            class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50"
                                        >
                                            Next
                                        </button>
                                    </nav>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Modal -->
        <div v-if="showEditModal" class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen px-4">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="closeModals"></div>
                
                <div class="relative bg-white rounded-lg max-w-2xl w-full shadow-xl transform transition-all">
                    <div class="flex items-start justify-between p-4 border-b border-gray-200">
                        <h3 class="text-lg font-semibold text-gray-900">
                            Edit Order #{{ selectedOrder?.order_number }}
                        </h3>
                        <button @click="closeModals" class="text-gray-400 hover:text-gray-500">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Payment Method</label>
                            <input 
                                v-model="editForm.payment_method"
                                type="text"
                                placeholder="e.g., bkash, cash_on_delivery"
                                class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Transaction ID</label>
                            <input 
                                v-model="editForm.bkash_transaction_id"
                                type="text"
                                placeholder="Enter transaction ID"
                                class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Shipping Amount</label>
                                <input 
                                    v-model="editForm.shipping"
                                    type="number"
                                    step="0.01"
                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Total Amount</label>
                                <input 
                                    v-model="editForm.total"
                                    type="number"
                                    step="0.01"
                                    class="w-full rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                                />
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end p-4 border-t border-gray-200 space-x-3">
                        <button 
                            @click="closeModals"
                            class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition"
                        >
                            Cancel
                        </button>
                        <button 
                            @click="updateOrder"
                            :disabled="isSubmitting"
                            class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 transition disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span v-if="isSubmitting">Updating...</span>
                            <span v-else>Update Order</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Delete Modal -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen px-4">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="closeModals"></div>
                
                <div class="relative bg-white rounded-lg max-w-md w-full shadow-xl transform transition-all">
                    <div class="p-6">
                        <div class="flex items-center justify-center mb-4">
                            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center">
                                <svg class="w-8 h-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                </svg>
                            </div>
                        </div>
                        
                        <h3 class="text-lg font-semibold text-gray-900 text-center mb-2">
                            Delete Order
                        </h3>
                        <p class="text-sm text-gray-500 text-center">
                            Are you sure you want to delete order #{{ selectedOrder?.order_number }}? 
                            This action cannot be undone.
                        </p>
                        
                        <div class="mt-6 flex justify-center space-x-3">
                            <button 
                                @click="closeModals"
                                class="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition"
                            >
                                Cancel
                            </button>
                            <button 
                                @click="deleteOrder"
                                :disabled="isSubmitting"
                                class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 transition disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <span v-if="isSubmitting">Deleting...</span>
                                <span v-else>Delete Order</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Custom scrollbar for table */
::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
}

::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 3px;
}

::-webkit-scrollbar-thumb:hover {
    background: #555;
}

/* Toast animation */
@keyframes slideIn {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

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
    background-size: 1.5em 1.5em;
    padding-right: 2rem;
}

select:focus {
    outline: none;
    ring: 2px solid #3b82f6;
}
</style>