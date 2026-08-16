<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    orders: {
        type: Array,
        default: () => []
    }
});

// Delete modal state
const showDeleteModal = ref(false);
const selectedOrder = ref(null);
const isDeleting = ref(false);

// Print modal state
const showPrintModal = ref(false);
const printOrder = ref(null);

const formatPrice = (price) => {
    // Convert to number first
    const numPrice = parseFloat(price);
    if (isNaN(numPrice) || numPrice === 0) return 'BDT 0';
    return 'BDT ' + Math.round(numPrice).toLocaleString('en-US');
};

const formatDate = (date) => {
    if (!date) return 'N/A';
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const getStatusColor = (status) => {
    const colors = {
        pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
        processing: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300',
        shipped: 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300',
        delivered: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
        cancelled: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300'
    };
    return colors[status] || colors.pending;
};

const getPaymentStatusColor = (status) => {
    const colors = {
        pending: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300',
        paid: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300',
        failed: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300'
    };
    return colors[status] || colors.pending;
};

const getStatusIcon = (status) => {
    const icons = {
        pending: '⏳',
        processing: '🔄',
        shipped: '🚚',
        delivered: '✅',
        cancelled: '❌'
    };
    return icons[status] || '📦';
};

// Check if order can be hidden (only delivered or cancelled)
const canHideOrder = (order) => {
    return order.order_status === 'delivered' || order.order_status === 'cancelled' || order.order_status === 'refunded';
};

// Parse items from JSON
const parseItems = (items) => {
    if (typeof items === 'string') {
        try {
            return JSON.parse(items);
        } catch (e) {
            return [];
        }
    }
    return items || [];
};

const totalOrders = computed(() => {
    return props.orders.length;
});

const totalSpent = computed(() => {
    // Properly calculate total with number conversion
    // ✅ Total Spent সব অর্ডারের থেকে ক্যালকুলেট হবে (hidden হলেও)
    let total = 0;
    props.orders.forEach(order => {
        // Convert to number and add
        const orderTotal = parseFloat(order.total) || 0;
        total += orderTotal;
    });
    return total;
});

// Open delete modal
const openDeleteModal = (order) => {
    selectedOrder.value = order;
    showDeleteModal.value = true;
};

// Close delete modal
const closeDeleteModal = () => {
    showDeleteModal.value = false;
    selectedOrder.value = null;
    isDeleting.value = false;
};

// Hide order - Soft delete (শুধু পেজ থেকে রিমুভ হবে)
const hideOrder = () => {
    if (!selectedOrder.value) return;
    
    isDeleting.value = true;
    
    router.delete(`/orders/${selectedOrder.value.id}`, {
        onSuccess: () => {
            closeDeleteModal();
            // পেজ রিলোড না করেই অর্ডারটি লিস্ট থেকে রিমুভ করুন
            const index = props.orders.findIndex(o => o.id === selectedOrder.value.id);
            if (index !== -1) {
                props.orders.splice(index, 1);
            }
        },
        onError: (errors) => {
            console.error('Hide failed:', errors);
            isDeleting.value = false;
        },
        onFinish: () => {
            isDeleting.value = false;
        }
    });
};

// Open print modal
const openPrintModal = (order) => {
    printOrder.value = order;
    showPrintModal.value = true;
};

// Close print modal
const closePrintModal = () => {
    showPrintModal.value = false;
    printOrder.value = null;
};

// Print invoice
const printInvoice = () => {
    const printContent = document.getElementById('invoice-print-area');
    if (!printContent) return;
    
    const originalContents = document.body.innerHTML;
    const printWindow = window.open('', '_blank', 'width=800,height=600');
    
    if (!printWindow) {
        alert('Please allow popups to print the invoice.');
        return;
    }
    
    printWindow.document.write(`
        <html>
            <head>
                <title>Invoice - ${printOrder.value?.order_number || 'Order'}</title>
                <style>
                    * { margin: 0; padding: 0; box-sizing: border-box; }
                    body { 
                        font-family: Arial, sans-serif; 
                        padding: 40px; 
                        background: #fff;
                        color: #1a202c;
                    }
                    .invoice-container {
                        max-width: 800px;
                        margin: 0 auto;
                        background: #fff;
                        padding: 40px;
                        border: 1px solid #e2e8f0;
                        border-radius: 8px;
                    }
                    .invoice-header {
                        display: flex;
                        justify-content: space-between;
                        align-items: center;
                        border-bottom: 2px solid #3182ce;
                        padding-bottom: 20px;
                        margin-bottom: 30px;
                    }
                    .invoice-logo {
                        display: flex;
                        align-items: center;
                        gap: 15px;
                    }
                    .invoice-logo img {
                        height: 60px;
                        width: auto;
                    }
                    .invoice-logo h1 {
                        font-size: 28px;
                        font-weight: bold;
                        color: #3182ce;
                        margin: 0;
                    }
                    .invoice-logo p {
                        color: #718096;
                        font-size: 14px;
                        margin: 5px 0 0 0;
                    }
                    .invoice-number {
                        text-align: right;
                    }
                    .invoice-number p {
                        font-size: 14px;
                        color: #718096;
                        margin: 2px 0;
                    }
                    .invoice-number h2 {
                        font-size: 18px;
                        color: #2d3748;
                        margin: 5px 0 0 0;
                    }
                    .invoice-details {
                        display: grid;
                        grid-template-columns: 1fr 1fr;
                        gap: 30px;
                        margin-bottom: 30px;
                        padding: 20px;
                        background: #f7fafc;
                        border-radius: 8px;
                    }
                    .invoice-details div p {
                        font-size: 14px;
                        color: #4a5568;
                        margin: 4px 0;
                    }
                    .invoice-details div p strong {
                        color: #2d3748;
                    }
                    .invoice-table {
                        width: 100%;
                        border-collapse: collapse;
                        margin-bottom: 30px;
                    }
                    .invoice-table th {
                        background: #3182ce;
                        color: #fff;
                        padding: 12px 15px;
                        text-align: left;
                        font-size: 14px;
                    }
                    .invoice-table td {
                        padding: 12px 15px;
                        border-bottom: 1px solid #e2e8f0;
                        font-size: 14px;
                    }
                    .invoice-table tr:last-child td {
                        border-bottom: none;
                    }
                    .invoice-total {
                        text-align: right;
                        padding-top: 20px;
                        border-top: 2px solid #e2e8f0;
                    }
                    .invoice-total p {
                        font-size: 16px;
                        margin: 5px 0;
                    }
                    .invoice-total .grand-total {
                        font-size: 24px;
                        font-weight: bold;
                        color: #3182ce;
                    }
                    .invoice-footer {
                        margin-top: 30px;
                        padding-top: 20px;
                        border-top: 1px solid #e2e8f0;
                        text-align: center;
                        font-size: 14px;
                        color: #718096;
                    }
                    .status-badge {
                        display: inline-block;
                        padding: 4px 12px;
                        border-radius: 20px;
                        font-size: 12px;
                        font-weight: 600;
                    }
                    .status-badge.delivered { background: #c6f6d5; color: #276749; }
                    .status-badge.processing { background: #bee3f8; color: #2a69ac; }
                    .status-badge.shipped { background: #e9d8fd; color: #6b46c1; }
                    .status-badge.pending { background: #fefcbf; color: #975a16; }
                    .status-badge.cancelled { background: #fed7d7; color: #9b2c2c; }
                    @media print {
                        body { padding: 0; }
                        .invoice-container { border: none; padding: 20px; }
                        .no-print { display: none; }
                    }
                </style>
            </head>
            <body>
                ${printContent.innerHTML}
                <div class="no-print" style="text-align:center;margin-top:20px;">
                    <button onclick="window.print()" style="padding:10px 30px;background:#3182ce;color:#fff;border:none;border-radius:6px;font-size:16px;cursor:pointer;">
                        🖨️ Print Invoice
                    </button>
                    <button onclick="window.close()" style="padding:10px 30px;background:#e2e8f0;color:#2d3748;border:none;border-radius:6px;font-size:16px;cursor:pointer;margin-left:10px;">
                        Close
                    </button>
                </div>
                <script>
                    // Auto print after load
                    window.onload = function() {
                        setTimeout(function() {
                            window.print();
                        }, 500);
                    };
                <\/script>
            </body>
        </html>
    `);
    
    printWindow.document.close();
};
</script>

<template>
    <AppLayout title="My Orders | SoftNiiq">
        <Head title="My Orders" />

        <div class="py-6 sm:py-8 md:py-10">
            <div class="w-full px-3 sm:px-4 md:px-6 lg:px-8 xl:px-10 2xl:px-12">
                
                <!-- Page Header -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-8 sm:mb-10">
                    <div>
                        <h1 class="text-2xl sm:text-3xl md:text-4xl font-bold bg-gradient-to-r from-blue-600 via-blue-500 to-cyan-500 bg-clip-text text-transparent dark:from-blue-400 dark:via-blue-300 dark:to-cyan-300">
                            📦 My Orders
                        </h1>
                        <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 mt-1 flex items-center gap-2">
                            <span class="w-8 h-0.5 bg-gradient-to-r from-blue-600 to-cyan-500 rounded-full"></span>
                            View and track all your orders
                        </p>
                    </div>
                    <div class="flex items-center gap-4 mt-3 sm:mt-0">
                        <div class="bg-gradient-to-br from-blue-50 to-blue-100/50 dark:from-blue-900/20 dark:to-blue-800/10 px-4 py-2 rounded-xl shadow-sm border border-blue-200/50 dark:border-blue-800/30">
                            <p class="text-xs text-gray-500 dark:text-gray-400">Total Orders</p>
                            <p class="text-lg font-bold text-blue-600 dark:text-blue-400">{{ totalOrders }}</p>
                        </div>
                        <div class="bg-gradient-to-br from-green-50 to-green-100/50 dark:from-green-900/20 dark:to-green-800/10 px-4 py-2 rounded-xl shadow-sm border border-green-200/50 dark:border-green-800/30">
                            <p class="text-xs text-gray-500 dark:text-gray-400">Total Spent</p>
                            <p class="text-lg font-bold text-green-600 dark:text-green-400">{{ formatPrice(totalSpent) }}</p>
                        </div>
                    </div>
                </div>

                <!-- No Orders -->
                <div v-if="orders.length === 0" class="text-center py-16 sm:py-20 bg-gradient-to-br from-white to-blue-50/30 dark:from-gray-800 dark:to-blue-900/10 rounded-2xl shadow-xl border border-gray-200/50 dark:border-gray-700/50">
                    <div class="flex justify-center mb-4">
                        <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-full bg-gradient-to-br from-blue-100 to-cyan-100 dark:from-blue-900/30 dark:to-cyan-900/30 flex items-center justify-center">
                            <svg class="w-16 h-16 sm:w-20 sm:h-20 text-blue-500 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        </div>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mb-2">No Orders Yet</h2>
                    <p class="text-gray-500 dark:text-gray-400 text-sm sm:text-base max-w-md mx-auto">You haven't placed any orders yet. Start shopping and explore our amazing collection!</p>
                    <Link href="/" class="mt-6 inline-block px-8 sm:px-10 py-3 sm:py-3.5 bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-700 hover:to-blue-600 text-white text-sm sm:text-base rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-blue-500/25 font-medium">
                        🛍️ Start Shopping
                    </Link>
                </div>

                <!-- Orders List -->
                <div v-else class="space-y-4 sm:space-y-5">
                    <div 
                        v-for="order in orders" 
                        :key="order.id"
                        class="group bg-white dark:bg-gray-800 rounded-2xl shadow-md hover:shadow-2xl transition-all duration-500 overflow-hidden border border-gray-100/50 dark:border-gray-700/50 hover:border-blue-200/50 dark:hover:border-blue-800/30 hover:-translate-y-1"
                    >
                        <!-- Order Header -->
                        <div class="p-4 sm:p-5 bg-gradient-to-r from-gray-50 via-white to-gray-50/50 dark:from-gray-800 dark:via-gray-800/80 dark:to-gray-800/50 border-b border-gray-200/50 dark:border-gray-700/50">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-4">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs sm:text-sm font-medium text-gray-500 dark:text-gray-400">Order</span>
                                        <span class="text-sm sm:text-base font-bold text-blue-600 dark:text-blue-400">{{ order.order_number }}</span>
                                    </div>
                                    <span class="hidden sm:block w-px h-6 bg-gray-300 dark:bg-gray-600"></span>
                                    <span class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        {{ formatDate(order.created_at) }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span 
                                        class="px-3 py-1.5 rounded-full text-xs font-medium shadow-sm transition-all duration-300"
                                        :class="getStatusColor(order.order_status)"
                                    >
                                        {{ getStatusIcon(order.order_status) }} {{ order.order_status }}
                                    </span>
                                    <span 
                                        class="px-3 py-1.5 rounded-full text-xs font-medium shadow-sm transition-all duration-300"
                                        :class="getPaymentStatusColor(order.payment_status)"
                                    >
                                        💳 {{ order.payment_status }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Order Body -->
                        <div class="p-4 sm:p-5">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
                                <!-- Items -->
                                <div class="md:col-span-2">
                                    <div class="space-y-2">
                                        <div 
                                            v-for="item in parseItems(order.items)" 
                                            :key="item.id"
                                            class="flex items-center gap-3 py-2.5 px-2 rounded-xl hover:bg-blue-50/30 dark:hover:bg-blue-900/10 transition-all duration-300 border-b border-gray-100/50 dark:border-gray-700/50 last:border-0"
                                        >
                                            <div class="relative flex-shrink-0">
                                                <img 
                                                    :src="item.main_image || 'https://via.placeholder.com/50x50?text=Product'" 
                                                    :alt="item.product_name"
                                                    class="w-12 h-12 sm:w-14 sm:h-14 object-cover rounded-xl shadow-sm border border-gray-200/50 dark:border-gray-700/50"
                                                >
                                                <span class="absolute -top-1 -right-1 bg-blue-600 text-white text-[10px] font-bold w-5 h-5 rounded-full flex items-center justify-center shadow-md">
                                                    {{ item.quantity || 0 }}
                                                </span>
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ item.product_name }}</p>
                                                
                                                <!-- ✅ Color & Size - বড় ও Highlighted -->
                                                <div class="flex flex-wrap items-center gap-3 mt-1.5">
                                                    <!-- Color - বড় ও Highlighted -->
                                                    <span v-if="item.color" 
                                                          class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gradient-to-r from-blue-500 to-blue-600 text-white text-sm font-bold shadow-md shadow-blue-500/30 hover:shadow-lg hover:scale-105 transition-all duration-300 border border-blue-400/30">
                                                        <span class="w-3 h-3 rounded-full inline-block border-2 border-white/50" 
                                                              :style="{ backgroundColor: item.color.toLowerCase() }"></span>
                                                        🎨 {{ item.color }}
                                                    </span>
                                                    <span v-else class="text-sm text-gray-400 dark:text-gray-500 px-2 py-1 bg-gray-100 dark:bg-gray-700 rounded-lg">🎨 Color: N/A</span>
                                                    
                                                    <!-- Size - বড় ও Highlighted -->
                                                    <span v-if="item.size" 
                                                          class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-gradient-to-r from-purple-500 to-purple-600 text-white text-sm font-bold shadow-md shadow-purple-500/30 hover:shadow-lg hover:scale-105 transition-all duration-300 border border-purple-400/30">
                                                        📏 {{ item.size }}
                                                    </span>
                                                    <span v-else class="text-sm text-gray-400 dark:text-gray-500 px-2 py-1 bg-gray-100 dark:bg-gray-700 rounded-lg">📏 Size: N/A</span>
                                                </div>
                                                
                                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Unit Price: {{ formatPrice(item.price || 0) }}</p>
                                            </div>
                                            <p class="text-sm font-bold text-blue-600 dark:text-blue-400 whitespace-nowrap">
                                                {{ formatPrice((item.price || 0) * (item.quantity || 0)) }}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Order Summary -->
                                <div class="bg-gradient-to-br from-gray-50 to-blue-50/30 dark:from-gray-700/30 dark:to-blue-900/10 rounded-xl p-4 sm:p-5 border border-gray-200/50 dark:border-gray-700/50">
                                    <h4 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-3">Order Summary</h4>
                                    <div class="space-y-2 text-sm">
                                        <div class="flex justify-between py-1 border-b border-gray-200/50 dark:border-gray-600/50">
                                            <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
                                            <span class="text-gray-900 dark:text-white font-medium">{{ formatPrice(order.subtotal) }}</span>
                                        </div>
                                        <div class="flex justify-between py-1 border-b border-gray-200/50 dark:border-gray-600/50">
                                            <span class="text-gray-600 dark:text-gray-400 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                                                </svg>
                                                Shipping
                                            </span>
                                            <span class="text-gray-900 dark:text-white font-medium">{{ formatPrice(order.shipping) }}</span>
                                        </div>
                                        <div class="flex justify-between py-1 border-b border-gray-200/50 dark:border-gray-600/50">
                                            <span class="text-gray-600 dark:text-gray-400 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                                </svg>
                                                Items
                                            </span>
                                            <span class="text-gray-900 dark:text-white font-medium">{{ order.total_items || 0 }}</span>
                                        </div>
                                        <div class="flex justify-between pt-2 mt-2 border-t-2 border-blue-200 dark:border-blue-800/50">
                                            <span class="font-bold text-gray-900 dark:text-white">Total</span>
                                            <span class="font-bold text-lg bg-gradient-to-r from-blue-600 to-blue-500 bg-clip-text text-transparent">
                                                {{ formatPrice(order.total) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="mt-3 pt-3 border-t border-gray-200/50 dark:border-gray-600/50">
                                        <div class="text-xs text-gray-500 dark:text-gray-400 space-y-0.5">
                                            <p class="flex items-center gap-1">
                                                <span>🚚</span> {{ order.delivery_time || 'N/A' }}
                                            </p>
                                            <p class="flex items-center gap-1">
                                                <span>💳</span> {{ order.payment_method ? order.payment_method.replace('_', ' ') : 'N/A' }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Order Footer -->
                        <div class="px-4 sm:px-5 py-3 bg-gradient-to-r from-gray-50/50 to-white dark:from-gray-800/50 dark:to-gray-800/30 border-t border-gray-200/50 dark:border-gray-700/50 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-3 text-xs text-gray-500 dark:text-gray-400">
                                <span class="flex items-center gap-1.5 bg-blue-50 dark:bg-blue-900/20 px-2.5 py-1 rounded-full">
                                    <span>📍</span>
                                    {{ order.delivery_zone === 'inside' ? 'Inside Sylhet' : 'Outside Sylhet' }}
                                </span>
                                <span class="w-px h-4 bg-gray-300 dark:bg-gray-600"></span>
                                <span class="flex items-center gap-1.5">
                                    <span>📦</span>
                                    {{ order.order_status }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <!-- Print Invoice Button -->
                                <button 
                                    @click="openPrintModal(order)"
                                    class="px-4 py-1.5 text-sm bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-700 hover:to-blue-600 text-white rounded-xl transition-all duration-300 shadow-md hover:shadow-lg flex items-center gap-2 font-medium"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                    </svg>
                                    Print Invoice
                                </button>
                                
                                <!-- Hide Order button - only show for delivered or cancelled orders -->
                                <button 
                                    v-if="canHideOrder(order)"
                                    @click="openDeleteModal(order)"
                                    class="px-4 py-1.5 text-sm bg-gradient-to-r from-gray-600 to-gray-500 hover:from-gray-700 hover:to-gray-600 text-white rounded-xl transition-all duration-300 shadow-md hover:shadow-lg flex items-center gap-2 font-medium"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                    </svg>
                                    Hide Order
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Hide Confirmation Modal -->
        <div v-if="showDeleteModal" class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen px-4">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 dark:bg-gray-900/80 transition-opacity" @click="closeDeleteModal"></div>
                
                <div class="relative bg-white dark:bg-gray-800 rounded-2xl max-w-md w-full shadow-2xl transform transition-all">
                    <div class="p-6">
                        <div class="flex items-center justify-center mb-4">
                            <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700/50 rounded-full flex items-center justify-center">
                                <svg class="w-8 h-8 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </div>
                        </div>
                        
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white text-center mb-2">
                            Hide This Order?
                        </h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 text-center">
                            This order will be removed from your order history. 
                            <span class="block mt-1 text-xs text-gray-400 dark:text-gray-500">
                                Your order and payment records will remain preserved.
                            </span>
                        </p>
                        
                        <div class="mt-6 flex justify-center space-x-3">
                            <button 
                                @click="closeDeleteModal"
                                :disabled="isDeleting"
                                class="px-5 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded-xl transition"
                            >
                                Cancel
                            </button>
                            <button 
                                @click="hideOrder"
                                :disabled="isDeleting"
                                class="px-5 py-2.5 text-sm font-medium text-white bg-gradient-to-r from-gray-700 to-gray-600 hover:from-gray-800 hover:to-gray-700 rounded-xl transition disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
                            >
                                <svg v-if="isDeleting" class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span v-if="isDeleting">Hiding...</span>
                                <span v-else>Hide Order</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Print Invoice Modal -->
        <div v-if="showPrintModal && printOrder" class="fixed inset-0 z-50 overflow-y-auto">
            <div class="flex items-center justify-center min-h-screen px-4 py-8">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 dark:bg-gray-900/80 transition-opacity" @click="closePrintModal"></div>
                
                <div class="relative bg-white dark:bg-gray-800 rounded-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto shadow-2xl transform transition-all">
                    <div class="sticky top-0 z-10 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 p-4 flex justify-between items-center">
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Invoice Preview</h3>
                        <div class="flex gap-2">
                            <button 
                                @click="printInvoice"
                                class="px-4 py-2 bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-700 hover:to-blue-600 text-white rounded-xl transition-all duration-300 shadow-md hover:shadow-lg flex items-center gap-2 text-sm font-medium"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                </svg>
                                Print
                            </button>
                            <button 
                                @click="closePrintModal"
                                class="px-4 py-2 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl transition text-sm font-medium"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                    
                    <div class="p-6">
                        <!-- Invoice Print Area -->
                        <div id="invoice-print-area">
                            <div class="invoice-container">
                                <!-- Header with Logo -->
                                <div class="invoice-header">
                                    <div class="invoice-logo">
                                        <img src="/Logo.jpeg" alt="SoftNiiq Logo">
                                        <div>
                                            <h1>SoftNiiq</h1>
                                            <p>E-commerce Store</p>
                                        </div>
                                    </div>
                                    <div class="invoice-number">
                                        <p>Invoice #</p>
                                        <h2>{{ printOrder.order_number }}</h2>
                                    </div>
                                </div>

                                <!-- Details -->
                                <div class="invoice-details">
                                    <div>
                                        <p><strong>Order Date:</strong> {{ formatDate(printOrder.created_at) }}</p>
                                        <p><strong>Order Status:</strong> 
                                            <span class="status-badge" :class="printOrder.order_status">
                                                {{ printOrder.order_status }}
                                            </span>
                                        </p>
                                        <p><strong>Payment Status:</strong> {{ printOrder.payment_status }}</p>
                                    </div>
                                    <div>
                                        <p><strong>Payment Method:</strong> {{ printOrder.payment_method ? printOrder.payment_method.replace('_', ' ') : 'N/A' }}</p>
                                        <p><strong>Delivery Zone:</strong> {{ printOrder.delivery_zone === 'inside' ? 'Inside Sylhet' : 'Outside Sylhet' }}</p>
                                        <p><strong>Delivery Time:</strong> {{ printOrder.delivery_time || 'N/A' }}</p>
                                    </div>
                                </div>

                                <!-- Items Table with Color & Size -->
                                <table class="invoice-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Product</th>
                                            <th>Color</th>
                                            <th>Size</th>
                                            <th>Price</th>
                                            <th>Qty</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(item, index) in parseItems(printOrder.items)" :key="item.id">
                                            <td>{{ index + 1 }}</td>
                                            <td>{{ item.product_name }}</td>
                                            <td>
                                                <span v-if="item.color" style="display:inline-flex;align-items:center;gap:4px;font-weight:bold;background:#dbeafe;padding:2px 10px;border-radius:6px;color:#1d4ed8;">
                                                    <span style="display:inline-block;width:14px;height:14px;border-radius:50%;border:2px solid white;box-shadow:0 1px 3px rgba(0,0,0,0.2);" 
                                                          :style="{ backgroundColor: item.color.toLowerCase() }"></span>
                                                    {{ item.color }}
                                                </span>
                                                <span v-else style="color:#9ca3af;">N/A</span>
                                            </td>
                                            <td>
                                                <span v-if="item.size" style="font-weight:bold;background:#f3e8ff;padding:2px 10px;border-radius:6px;color:#7c3aed;">{{ item.size }}</span>
                                                <span v-else style="color:#9ca3af;">N/A</span>
                                            </td>
                                            <td>{{ formatPrice(item.price || 0) }}</td>
                                            <td>{{ item.quantity || 0 }}</td>
                                            <td>{{ formatPrice((item.price || 0) * (item.quantity || 0)) }}</td>
                                        </tr>
                                    </tbody>
                                </table>

                                <!-- Total -->
                                <div class="invoice-total">
                                    <p>Subtotal: <strong>{{ formatPrice(printOrder.subtotal) }}</strong></p>
                                    <p>Shipping: <strong>{{ formatPrice(printOrder.shipping) }}</strong></p>
                                    <p class="grand-total">Grand Total: {{ formatPrice(printOrder.total) }}</p>
                                </div>

                                <!-- Footer -->
                                <div class="invoice-footer">
                                    <p>Thank you for shopping with SoftNiiq!</p>
                                    <p style="font-size:12px;margin-top:5px;">For any queries, contact us at support@softniiq.com</p>
                                    <p style="font-size:12px;margin-top:5px;color:#a0aec0;">📍 Sylhet, Bangladesh</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Smooth transitions */
* {
    transition: all 0.2s ease-in-out;
}

/* Custom scrollbar */
::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

::-webkit-scrollbar-track {
    background: transparent;
}

::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 9999px;
}

::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

.dark ::-webkit-scrollbar-thumb {
    background: #475569;
}

.dark ::-webkit-scrollbar-thumb:hover {
    background: #64748b;
}

/* Gradient text animation */
@keyframes shimmer {
    0% {
        background-position: -200% center;
    }
    100% {
        background-position: 200% center;
    }
}

.bg-gradient-to-r {
    background-size: 200% auto;
    animation: shimmer 3s ease-in-out infinite;
}

/* Spinner animation */
@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

.animate-spin {
    animation: spin 1s linear infinite;
}

/* Color & Size Badge Styles */
.invoice-table td span {
    font-size: 14px;
}

/* Invoice styles */
.invoice-container {
    max-width: 800px;
    margin: 0 auto;
    background: #fff;
    padding: 40px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
}

.invoice-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 2px solid #3182ce;
    padding-bottom: 20px;
    margin-bottom: 30px;
}

.invoice-logo {
    display: flex;
    align-items: center;
    gap: 15px;
}

.invoice-logo img {
    height: 60px;
    width: auto;
}

.invoice-logo h1 {
    font-size: 28px;
    font-weight: bold;
    color: #3182ce;
    margin: 0;
}

.invoice-logo p {
    color: #718096;
    font-size: 14px;
    margin: 5px 0 0 0;
}

.invoice-number {
    text-align: right;
}

.invoice-number p {
    font-size: 14px;
    color: #718096;
    margin: 2px 0;
}

.invoice-number h2 {
    font-size: 18px;
    color: #2d3748;
    margin: 5px 0 0 0;
}

.invoice-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin-bottom: 30px;
    padding: 20px;
    background: #f7fafc;
    border-radius: 8px;
}

.invoice-details div p {
    font-size: 14px;
    color: #4a5568;
    margin: 4px 0;
}

.invoice-details div p strong {
    color: #2d3748;
}

.invoice-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 30px;
}

.invoice-table th {
    background: #3182ce;
    color: #fff;
    padding: 12px 15px;
    text-align: left;
    font-size: 14px;
}

.invoice-table td {
    padding: 12px 15px;
    border-bottom: 1px solid #e2e8f0;
    font-size: 14px;
}

.invoice-table tr:last-child td {
    border-bottom: none;
}

.invoice-total {
    text-align: right;
    padding-top: 20px;
    border-top: 2px solid #e2e8f0;
}

.invoice-total p {
    font-size: 16px;
    margin: 5px 0;
}

.invoice-total .grand-total {
    font-size: 24px;
    font-weight: bold;
    color: #3182ce;
}

.invoice-footer {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 1px solid #e2e8f0;
    text-align: center;
    font-size: 14px;
    color: #718096;
}

.status-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.status-badge.delivered { background: #c6f6d5; color: #276749; }
.status-badge.processing { background: #bee3f8; color: #2a69ac; }
.status-badge.shipped { background: #e9d8fd; color: #6b46c1; }
.status-badge.pending { background: #fefcbf; color: #975a16; }
.status-badge.cancelled { background: #fed7d7; color: #9b2c2c; }

/* Print styles */
@media print {
    .no-print {
        display: none !important;
    }
}
</style>