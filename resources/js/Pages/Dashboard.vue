<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed, onMounted, watch } from 'vue';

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

// Update favicon when component mounts
onMounted(() => {
    updateFavicon();
});

// Watch for logo changes
watch(storeLogo, () => {
    updateFavicon();
});

const props = defineProps({
    products: {
        type: Array,
        default: () => []
    },
    brands: {
        type: Array,
        default: () => []
    },
    categories: {
        type: Array,
        default: () => []
    },
    reviews: {
        type: Array,
        default: () => []
    },
    users: {
        type: Array,
        default: () => []
    },
    orders: {
        type: Array,
        default: () => []
    },
    stats: {
        type: Object,
        default: () => ({})
    }
});

// Format currency
const formatPrice = (price) => {
    const numPrice = parseFloat(price);
    if (isNaN(numPrice) || numPrice === 0) return 'BDT 0';
    return 'BDT ' + Math.round(numPrice).toLocaleString('en-US');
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
const getStatusColor = (status) => {
    if (!status) return 'bg-gray-100 text-gray-800';
    const colors = {
        active: 'bg-green-100 text-green-800',
        inactive: 'bg-red-100 text-red-800',
        pending: 'bg-yellow-100 text-yellow-800',
        processing: 'bg-blue-100 text-blue-800',
        shipped: 'bg-purple-100 text-purple-800',
        delivered: 'bg-green-100 text-green-800',
        cancelled: 'bg-red-100 text-red-800',
        paid: 'bg-green-100 text-green-800',
        failed: 'bg-red-100 text-red-800'
    };
    return colors[status] || colors.pending;
};

// Get order status icon
const getOrderStatusIcon = (status) => {
    const icons = {
        pending: '⏳',
        processing: '🔄',
        shipped: '🚚',
        delivered: '✅',
        cancelled: '❌'
    };
    return icons[status] || '📦';
};

// Get role badge color
const getRoleColor = (role) => {
    if (role === 'admin') return 'bg-purple-100 text-purple-800';
    if (role === 'user') return 'bg-blue-100 text-blue-800';
    return 'bg-gray-100 text-gray-800';
};

// Stock status
const getStockStatus = (quantity) => {
    const num = parseInt(quantity) || 0;
    if (num === 0) return { text: 'Out of Stock', color: 'bg-red-100 text-red-800' };
    if (num < 10) return { text: 'Low Stock', color: 'bg-yellow-100 text-yellow-800' };
    return { text: 'In Stock', color: 'bg-green-100 text-green-800' };
};

// Get initial for avatar
const getInitial = (name) => {
    if (!name) return 'U';
    return name.charAt(0).toUpperCase();
};

// Get random color for avatar
const getAvatarColor = (name) => {
    const colors = [
        '#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FFEAA7',
        '#DDA0DD', '#98D8C8', '#F7DC6F', '#BB8FCE', '#85C1E9'
    ];
    let hash = 0;
    for (let i = 0; i < (name || '').length; i++) {
        hash = name.charCodeAt(i) + ((hash << 5) - hash);
    }
    return colors[Math.abs(hash) % colors.length];
};

// Parse items from JSON
const parseItems = (items) => {
    if (!items) return [];
    if (typeof items === 'string') {
        try {
            return JSON.parse(items);
        } catch (e) {
            return [];
        }
    }
    return items || [];
};

// Order status counts for chart - only show those with count > 0
const orderStatusData = computed(() => {
    const statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    const labels = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
    const colors = ['#FBBF24', '#60A5FA', '#A78BFA', '#34D399', '#F87171'];
    const icons = ['⏳', '🔄', '🚚', '✅', '❌'];
    
    const data = statuses.map((status, index) => ({
        label: labels[index],
        count: props.orders.filter(order => order.order_status === status).length,
        color: colors[index],
        icon: icons[index]
    }));
    
    // Only return items with count > 0
    return data.filter(item => item.count > 0);
});

// Payment status counts for chart - only show those with count > 0
const paymentStatusData = computed(() => {
    const data = [
        { label: 'Paid', count: props.orders.filter(o => o.payment_status === 'paid').length, color: '#34D399', icon: '✅' },
        { label: 'Pending', count: props.orders.filter(o => o.payment_status === 'pending').length, color: '#FBBF24', icon: '⏳' },
        { label: 'Failed', count: props.orders.filter(o => o.payment_status === 'failed').length, color: '#F87171', icon: '❌' }
    ];
    
    // Only return items with count > 0
    return data.filter(item => item.count > 0);
});

// Monthly revenue data (from orders)
const monthlyRevenueData = computed(() => {
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const currentMonth = new Date().getMonth();
    
    // Generate revenue data from orders
    const revenue = months.map((month, index) => {
        const monthOrders = props.orders.filter(order => {
            const orderDate = new Date(order.created_at);
            return orderDate.getMonth() === index;
        });
        return monthOrders.reduce((sum, order) => sum + parseFloat(order.total || 0), 0);
    });
    
    return { months, revenue };
});

// Calculate total for percentage
const orderTotal = computed(() => {
    return orderStatusData.value.reduce((sum, item) => sum + item.count, 0);
});

const paymentTotal = computed(() => {
    return paymentStatusData.value.reduce((sum, item) => sum + item.count, 0);
});

// Get percentage for donut chart
const getPercentage = (count, total) => {
    if (total === 0) return 0;
    return Math.round((count / total) * 100);
};

// Generate SVG donut chart with cumulative offset
const generateDonutSVG = (data, total) => {
    const circumference = 2 * Math.PI * 45;
    let offset = 0;

    return data.map(item => {
        const percentage = getPercentage(item.count, total);
        const dash = (percentage / 100) * circumference;

        const result = {
            ...item,
            percentage,
            dash,
            offset
        };

        offset += dash;

        return result;
    });
};

// Get max revenue for chart scaling
const maxRevenue = computed(() => {
    const max = Math.max(...monthlyRevenueData.value.revenue, 0);
    return max === 0 ? 100 : max * 1.3;
});

// Generate revenue bar chart with gradient
const generateRevenueBars = () => {
    const { months, revenue } = monthlyRevenueData.value;
    const max = maxRevenue.value;
    
    return months.map((month, index) => ({
        month,
        value: revenue[index] || 0,
        percentage: max > 0 ? (revenue[index] / max) * 100 : 0,
        color: revenue[index] > 0 ? '#3B82F6' : '#E5E7EB',
        gradient: revenue[index] > 0 ? 'url(#barGradient)' : 'none'
    }));
};

// Get highest revenue month
const highestRevenueMonth = computed(() => {
    const { months, revenue } = monthlyRevenueData.value;
    const maxIndex = revenue.indexOf(Math.max(...revenue));
    return maxIndex > -1 ? months[maxIndex] : 'N/A';
});

// Get total revenue
const totalRevenue = computed(() => {
    return monthlyRevenueData.value.revenue.reduce((sum, val) => sum + val, 0);
});

// Current time greeting
const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return 'Good Morning';
    if (hour < 17) return 'Good Afternoon';
    return 'Good Evening';
});

// Get user from page props
const user = computed(() => {
    return window.__INERTIA_INITIAL_PAGE?.props?.auth?.user || null;
});
</script>

<template>
    <Head :title="'Dashboard | ' + storeName" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <h2 class="font-semibold text-lg sm:text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    Dashboard
                </h2>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                    <span class="text-xs sm:text-sm text-gray-600 dark:text-gray-400">
                        {{ greeting }}, {{ user?.name || 'Admin' }} 👋
                    </span>
                    <span class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400">
                        {{ new Date().toLocaleDateString('en-US', { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' }) }}
                    </span>
                </div>
            </div>
        </template>

        <div class="py-4 sm:py-6 md:py-8">
            <div class="max-w-7xl mx-auto px-3 sm:px-4 md:px-6 lg:px-8">
                
                <!-- Statistics Cards - Responsive Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 md:gap-5 mb-6 sm:mb-8">
                    <div class="relative overflow-hidden bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl sm:rounded-2xl shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 p-4 sm:p-5 md:p-6 text-white">
                        <div class="absolute top-0 right-0 w-24 h-24 sm:w-32 sm:h-32 bg-white/10 rounded-full -mt-8 -mr-8 sm:-mt-10 sm:-mr-10"></div>
                        <div class="absolute bottom-0 left-0 w-16 h-16 sm:w-20 sm:h-20 bg-white/5 rounded-full -mb-4 -ml-4 sm:-mb-5 sm:-ml-5"></div>
                        <div class="relative z-10">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-[10px] sm:text-xs md:text-sm font-medium text-white/80">Total Products</p>
                                    <p class="text-xl sm:text-2xl md:text-3xl font-bold mt-0.5 sm:mt-1">{{ stats.totalProducts || 0 }}</p>
                                </div>
                                <div class="p-2 sm:p-2.5 md:p-3 bg-white/20 rounded-lg sm:rounded-xl backdrop-blur-sm">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                    </svg>
                                </div>
                            </div>
                            <div class="mt-2 sm:mt-3 flex items-center gap-1 text-[8px] sm:text-[10px] text-white/70">
                                <svg class="w-2 h-2 sm:w-3 sm:h-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                                <span>{{ stats.recentProducts || 0 }} new</span>
                            </div>
                        </div>
                    </div>

                    <div class="relative overflow-hidden bg-gradient-to-br from-green-500 to-green-600 rounded-xl sm:rounded-2xl shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 p-4 sm:p-5 md:p-6 text-white">
                        <div class="absolute top-0 right-0 w-24 h-24 sm:w-32 sm:h-32 bg-white/10 rounded-full -mt-8 -mr-8 sm:-mt-10 sm:-mr-10"></div>
                        <div class="absolute bottom-0 left-0 w-16 h-16 sm:w-20 sm:h-20 bg-white/5 rounded-full -mb-4 -ml-4 sm:-mb-5 sm:-ml-5"></div>
                        <div class="relative z-10">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-[10px] sm:text-xs md:text-sm font-medium text-white/80">Total Revenue</p>
                                    <p class="text-base sm:text-xl md:text-2xl lg:text-3xl font-bold mt-0.5 sm:mt-1">{{ formatPrice(stats.totalRevenue || 0) }}</p>
                                </div>
                                <div class="p-2 sm:p-2.5 md:p-3 bg-white/20 rounded-lg sm:rounded-xl backdrop-blur-sm">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                            </div>
                            <div class="mt-2 sm:mt-3 flex items-center gap-1 text-[8px] sm:text-[10px] text-white/70">
                                <svg class="w-2 h-2 sm:w-3 sm:h-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                                <span>Total earnings</span>
                            </div>
                        </div>
                    </div>

                    <div class="relative overflow-hidden bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl sm:rounded-2xl shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 p-4 sm:p-5 md:p-6 text-white">
                        <div class="absolute top-0 right-0 w-24 h-24 sm:w-32 sm:h-32 bg-white/10 rounded-full -mt-8 -mr-8 sm:-mt-10 sm:-mr-10"></div>
                        <div class="absolute bottom-0 left-0 w-16 h-16 sm:w-20 sm:h-20 bg-white/5 rounded-full -mb-4 -ml-4 sm:-mb-5 sm:-ml-5"></div>
                        <div class="relative z-10">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-[10px] sm:text-xs md:text-sm font-medium text-white/80">Total Orders</p>
                                    <p class="text-xl sm:text-2xl md:text-3xl font-bold mt-0.5 sm:mt-1">{{ stats.totalOrders || 0 }}</p>
                                </div>
                                <div class="p-2 sm:p-2.5 md:p-3 bg-white/20 rounded-lg sm:rounded-xl backdrop-blur-sm">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                    </svg>
                                </div>
                            </div>
                            <div class="mt-2 sm:mt-3 flex items-center gap-1 text-[8px] sm:text-[10px] text-white/70">
                                <svg class="w-2 h-2 sm:w-3 sm:h-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                                <span>{{ stats.recentOrders || 0 }} new</span>
                            </div>
                        </div>
                    </div>

                    <div class="relative overflow-hidden bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-xl sm:rounded-2xl shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-1 p-4 sm:p-5 md:p-6 text-white">
                        <div class="absolute top-0 right-0 w-24 h-24 sm:w-32 sm:h-32 bg-white/10 rounded-full -mt-8 -mr-8 sm:-mt-10 sm:-mr-10"></div>
                        <div class="absolute bottom-0 left-0 w-16 h-16 sm:w-20 sm:h-20 bg-white/5 rounded-full -mb-4 -ml-4 sm:-mb-5 sm:-ml-5"></div>
                        <div class="relative z-10">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-[10px] sm:text-xs md:text-sm font-medium text-white/80">Total Users</p>
                                    <p class="text-xl sm:text-2xl md:text-3xl font-bold mt-0.5 sm:mt-1">{{ stats.totalUsers || 0 }}</p>
                                </div>
                                <div class="p-2 sm:p-2.5 md:p-3 bg-white/20 rounded-lg sm:rounded-xl backdrop-blur-sm">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                </div>
                            </div>
                            <div class="mt-2 sm:mt-3 flex items-center gap-1 text-[8px] sm:text-[10px] text-white/70">
                                <svg class="w-2 h-2 sm:w-3 sm:h-3" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                </svg>
                                <span>{{ stats.recentUsers || 0 }} new</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Second Row Stats - Responsive -->
                <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 md:gap-5 mb-6 sm:mb-8">
                    <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-xl sm:rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 p-4 sm:p-5 md:p-6 hover:shadow-xl transition-all duration-300">
                        <div class="flex items-center gap-3 sm:gap-4">
                            <div class="p-2 sm:p-2.5 md:p-3 bg-indigo-100 dark:bg-indigo-900/30 rounded-lg sm:rounded-xl">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">Total Brands</p>
                                <p class="text-lg sm:text-xl md:text-2xl font-bold text-gray-900 dark:text-white">{{ stats.totalBrands || 0 }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-xl sm:rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 p-4 sm:p-5 md:p-6 hover:shadow-xl transition-all duration-300">
                        <div class="flex items-center gap-3 sm:gap-4">
                            <div class="p-2 sm:p-2.5 md:p-3 bg-pink-100 dark:bg-pink-900/30 rounded-lg sm:rounded-xl">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6 text-pink-600 dark:text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">Total Categories</p>
                                <p class="text-lg sm:text-xl md:text-2xl font-bold text-gray-900 dark:text-white">{{ stats.totalCategories || 0 }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-xl sm:rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 p-4 sm:p-5 md:p-6 hover:shadow-xl transition-all duration-300">
                        <div class="flex items-center gap-3 sm:gap-4">
                            <div class="p-2 sm:p-2.5 md:p-3 bg-red-100 dark:bg-red-900/30 rounded-lg sm:rounded-xl">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">Low Stock Items</p>
                                <p class="text-lg sm:text-xl md:text-2xl font-bold text-red-600 dark:text-red-400">{{ stats.lowStockProducts || 0 }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-xl sm:rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 p-4 sm:p-5 md:p-6 hover:shadow-xl transition-all duration-300">
                        <div class="flex items-center gap-3 sm:gap-4">
                            <div class="p-2 sm:p-2.5 md:p-3 bg-teal-100 dark:bg-teal-900/30 rounded-lg sm:rounded-xl">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">Recent Activity</p>
                                <div class="text-[10px] sm:text-xs font-medium text-gray-900 dark:text-white">
                                    <span class="text-blue-600">{{ stats.recentProducts || 0 }}</span> P
                                    <span class="text-purple-600">{{ stats.recentUsers || 0 }}</span> U
                                    <span class="text-yellow-600">{{ stats.recentReviews || 0 }}</span> R
                                    <span class="text-green-600">{{ stats.recentOrders || 0 }}</span> O
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row: Responsive -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5 md:gap-6 mb-6 sm:mb-8">
                    <!-- Order Status Donut Chart -->
                    <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 overflow-hidden">
                        <div class="p-3 sm:p-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-blue-50 to-blue-100/30 dark:from-blue-900/10 dark:to-blue-800/5">
                            <h3 class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-1.5 sm:gap-2">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                </svg>
                                Order Status
                            </h3>
                        </div>
                        <div class="p-3 sm:p-4">
                            <div v-if="orderStatusData.length > 0" class="flex flex-col items-center">
                                <div class="relative" style="width: 100px; height: 100px;">
                                    <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90">
                                        <!-- Background circle -->
                                        <circle cx="60" cy="60" r="45" fill="none" stroke="#f3f4f6" stroke-width="18"/>
                                        <!-- Donut segments with cumulative offset -->
                                        <circle
                                            v-for="(item, index) in generateDonutSVG(orderStatusData, orderTotal)"
                                            :key="index"
                                            cx="60"
                                            cy="60"
                                            r="45"
                                            fill="none"
                                            :stroke="item.color"
                                            stroke-width="18"
                                            stroke-linecap="round"
                                            :stroke-dasharray="`${item.dash} ${2 * Math.PI * 45}`"
                                            :stroke-dashoffset="-item.offset"
                                            class="transition-all duration-1000"
                                        />
                                    </svg>
                                    <div class="absolute inset-0 flex items-center justify-center flex-col">
                                        <span class="text-lg sm:text-xl font-bold text-gray-800 dark:text-white">{{ orderTotal }}</span>
                                        <span class="text-[8px] sm:text-[10px] text-gray-500 dark:text-gray-400">Total</span>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-1 sm:gap-2 justify-center mt-2 sm:mt-3">
                                    <div v-for="item in orderStatusData" :key="item.label" class="flex items-center gap-0.5 sm:gap-1 text-[10px] sm:text-xs">
                                        <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full" :style="{ backgroundColor: item.color }"></span>
                                        <span class="text-gray-600 dark:text-gray-300">{{ item.label }}</span>
                                        <span class="text-gray-400">({{ item.count }})</span>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="text-center py-4 sm:py-6 text-gray-500 text-xs sm:text-sm">
                                No order data available
                            </div>
                        </div>
                    </div>

                    <!-- Payment Status Donut Chart -->
                    <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 overflow-hidden">
                        <div class="p-3 sm:p-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-green-50 to-green-100/30 dark:from-green-900/10 dark:to-green-800/5">
                            <h3 class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-1.5 sm:gap-2">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                Payment Status
                            </h3>
                        </div>
                        <div class="p-3 sm:p-4">
                            <div v-if="paymentStatusData.length > 0" class="flex flex-col items-center">
                                <div class="relative" style="width: 100px; height: 100px;">
                                    <svg viewBox="0 0 120 120" class="w-full h-full -rotate-90">
                                        <!-- Background circle -->
                                        <circle cx="60" cy="60" r="45" fill="none" stroke="#f3f4f6" stroke-width="18"/>
                                        <!-- Donut segments with cumulative offset -->
                                        <circle
                                            v-for="(item, index) in generateDonutSVG(paymentStatusData, paymentTotal)"
                                            :key="index"
                                            cx="60"
                                            cy="60"
                                            r="45"
                                            fill="none"
                                            :stroke="item.color"
                                            stroke-width="18"
                                            stroke-linecap="round"
                                            :stroke-dasharray="`${item.dash} ${2 * Math.PI * 45}`"
                                            :stroke-dashoffset="-item.offset"
                                            class="transition-all duration-1000"
                                        />
                                    </svg>
                                    <div class="absolute inset-0 flex items-center justify-center flex-col">
                                        <span class="text-lg sm:text-xl font-bold text-gray-800 dark:text-white">{{ paymentTotal }}</span>
                                        <span class="text-[8px] sm:text-[10px] text-gray-500 dark:text-gray-400">Total</span>
                                    </div>
                                </div>
                                <div class="flex flex-wrap gap-1 sm:gap-2 justify-center mt-2 sm:mt-3">
                                    <div v-for="item in paymentStatusData" :key="item.label" class="flex items-center gap-0.5 sm:gap-1 text-[10px] sm:text-xs">
                                        <span class="w-2 h-2 sm:w-2.5 sm:h-2.5 rounded-full" :style="{ backgroundColor: item.color }"></span>
                                        <span class="text-gray-600 dark:text-gray-300">{{ item.label }}</span>
                                        <span class="text-gray-400">({{ item.count }})</span>
                                    </div>
                                </div>
                            </div>
                            <div v-else class="text-center py-4 sm:py-6 text-gray-500 text-xs sm:text-sm">
                                No payment data available
                            </div>
                        </div>
                    </div>

                    <!-- Revenue Chart -->
                    <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 overflow-hidden">
                        <div class="p-3 sm:p-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-indigo-50 to-indigo-100/30 dark:from-indigo-900/10 dark:to-indigo-800/5">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-1.5 sm:gap-2">
                                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Monthly Revenue
                                </h3>
                                <span class="text-[10px] sm:text-xs font-bold text-indigo-600 dark:text-indigo-400">{{ formatPrice(totalRevenue) }}</span>
                            </div>
                        </div>
                        <div class="p-3 sm:p-4">
                            <div class="h-32 sm:h-40 md:h-48 flex items-end justify-between gap-0.5 sm:gap-1 pt-2">
                                <div v-for="(bar, index) in generateRevenueBars()" :key="index" class="flex-1 flex flex-col items-center gap-0.5 sm:gap-1 group">
                                    <div class="relative w-full max-w-[20px] sm:max-w-[25px] md:max-w-[30px]">
                                        <div 
                                            class="w-full rounded-t transition-all duration-700 ease-out hover:opacity-80"
                                            :style="{ 
                                                height: bar.percentage + '%',
                                                minHeight: bar.value > 0 ? '3px' : '0px',
                                                background: bar.value > 0 ? 'linear-gradient(180deg, #6366F1, #3B82F6)' : '#E5E7EB',
                                                maxHeight: '100px'
                                            }"
                                        >
                                            <div class="absolute -top-5 sm:-top-6 left-1/2 transform -translate-x-1/2 opacity-0 group-hover:opacity-100 transition-opacity duration-200 bg-gray-800 dark:bg-gray-700 text-white text-[8px] sm:text-[10px] px-1 sm:px-1.5 py-0.5 rounded whitespace-nowrap">
                                                {{ formatPrice(bar.value) }}
                                            </div>
                                        </div>
                                    </div>
                                    <span class="text-[8px] sm:text-[10px] text-gray-500 dark:text-gray-400">{{ bar.month }}</span>
                                </div>
                            </div>
                            <div class="mt-2 sm:mt-3 flex flex-wrap justify-between text-[8px] sm:text-[10px] text-gray-400 dark:text-gray-500">
                                <span>Low: {{ formatPrice(Math.min(...monthlyRevenueData.revenue)) }}</span>
                                <span>High: {{ formatPrice(Math.max(...monthlyRevenueData.revenue)) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Orders - Responsive -->
                <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 overflow-hidden mb-6 sm:mb-8">
                    <div class="p-3 sm:p-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-green-50 to-green-100/30 dark:from-green-900/10 dark:to-green-800/5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-1.5 sm:gap-2">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                </svg>
                                Recent Orders
                            </h3>
                            <span class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-700 px-1.5 sm:px-2 py-0.5 rounded-full shadow-sm">
                                {{ orders.length }} orders
                            </span>
                        </div>
                    </div>
                    <div class="p-3 sm:p-4 overflow-x-auto">
                        <table class="w-full text-[10px] sm:text-xs text-left text-gray-500 dark:text-gray-400">
                            <thead class="text-[8px] sm:text-[10px] text-gray-700 uppercase bg-gray-50 dark:bg-gray-700/50 dark:text-gray-400 rounded-lg">
                                <tr>
                                    <th class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-l-lg">Order #</th>
                                    <th class="px-2 sm:px-3 py-1.5 sm:py-2 hidden sm:table-cell">Customer</th>
                                    <th class="px-2 sm:px-3 py-1.5 sm:py-2 hidden md:table-cell">Items</th>
                                    <th class="px-2 sm:px-3 py-1.5 sm:py-2">Total</th>
                                    <th class="px-2 sm:px-3 py-1.5 sm:py-2 hidden lg:table-cell">Payment</th>
                                    <th class="px-2 sm:px-3 py-1.5 sm:py-2">Status</th>
                                    <th class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-r-lg hidden xl:table-cell">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="order in orders" :key="order.id" class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors duration-200">
                                    <td class="px-2 sm:px-3 py-2 sm:py-3 font-medium text-blue-600 dark:text-blue-400">{{ order.order_number }}</td>
                                    <td class="px-2 sm:px-3 py-2 sm:py-3 hidden sm:table-cell">
                                        <div>
                                            <p class="font-medium text-gray-800 dark:text-gray-200">{{ order.full_name }}</p>
                                            <p class="text-[8px] sm:text-[10px] text-gray-500 dark:text-gray-400">{{ order.email }}</p>
                                        </div>
                                    </td>
                                    <td class="px-2 sm:px-3 py-2 sm:py-3 hidden md:table-cell">
                                        <div class="flex flex-col gap-0.5">
                                            <span v-for="(item, index) in parseItems(order.items).slice(0, 2)" :key="index" class="text-[8px] sm:text-[10px] text-gray-600 dark:text-gray-400">
                                                {{ item.product_name }} × {{ item.quantity }}
                                            </span>
                                            <span v-if="parseItems(order.items).length > 2" class="text-[8px] sm:text-[10px] text-gray-400">
                                                +{{ parseItems(order.items).length - 2 }} more
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-2 sm:px-3 py-2 sm:py-3 font-bold text-green-600 dark:text-green-400">{{ formatPrice(order.total) }}</td>
                                    <td class="px-2 sm:px-3 py-2 sm:py-3 hidden lg:table-cell">
                                        <span class="px-1.5 sm:px-2 py-0.5 text-[8px] sm:text-[10px] font-medium rounded-full" :class="getStatusColor(order.payment_status)">
                                            {{ order.payment_status || 'N/A' }}
                                        </span>
                                    </td>
                                    <td class="px-2 sm:px-3 py-2 sm:py-3">
                                        <span class="px-1.5 sm:px-2 py-0.5 text-[8px] sm:text-[10px] font-medium rounded-full inline-flex items-center gap-0.5" :class="getStatusColor(order.order_status)">
                                            {{ getOrderStatusIcon(order.order_status) }} {{ order.order_status || 'N/A' }}
                                        </span>
                                    </td>
                                    <td class="px-2 sm:px-3 py-2 sm:py-3 hidden xl:table-cell text-[8px] sm:text-[10px] text-gray-500 dark:text-gray-400">{{ formatDate(order.created_at) }}</td>
                                </tr>
                                <tr v-if="orders.length === 0">
                                    <td colspan="7" class="px-2 sm:px-3 py-4 sm:py-6 text-center text-gray-500 text-[10px] sm:text-sm">No orders found</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Recent Products - Responsive -->
                <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 overflow-hidden mb-6 sm:mb-8">
                    <div class="p-3 sm:p-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-blue-50 to-blue-100/30 dark:from-blue-900/10 dark:to-blue-800/5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-1.5 sm:gap-2">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                                Recent Products
                            </h3>
                            <span class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-700 px-1.5 sm:px-2 py-0.5 rounded-full shadow-sm">
                                {{ products.length }} items
                            </span>
                        </div>
                    </div>
                    <div class="p-3 sm:p-4 overflow-x-auto">
                        <table class="w-full text-[10px] sm:text-xs text-left text-gray-500 dark:text-gray-400">
                            <thead class="text-[8px] sm:text-[10px] text-gray-700 uppercase bg-gray-50 dark:bg-gray-700/50 dark:text-gray-400 rounded-lg">
                                <tr>
                                    <th class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-l-lg">ID</th>
                                    <th class="px-2 sm:px-3 py-1.5 sm:py-2">Product</th>
                                    <th class="px-2 sm:px-3 py-1.5 sm:py-2 hidden sm:table-cell">Category</th>
                                    <th class="px-2 sm:px-3 py-1.5 sm:py-2">Price</th>
                                    <th class="px-2 sm:px-3 py-1.5 sm:py-2 hidden md:table-cell">Stock</th>
                                    <th class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-r-lg hidden lg:table-cell">Created</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="product in products" :key="product.id" class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors duration-200">
                                    <td class="px-2 sm:px-3 py-2 sm:py-3 font-medium text-gray-900 dark:text-white">#{{ product.id }}</td>
                                    <td class="px-2 sm:px-3 py-2 sm:py-3 font-medium text-gray-800 dark:text-gray-200">{{ product.product_name }}</td>
                                    <td class="px-2 sm:px-3 py-2 sm:py-3 hidden sm:table-cell">
                                        <span class="px-1.5 sm:px-2 py-0.5 text-[8px] sm:text-[10px] rounded-full bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400">
                                            {{ product.category || 'General' }}
                                        </span>
                                    </td>
                                    <td class="px-2 sm:px-3 py-2 sm:py-3 text-blue-600 dark:text-blue-400 font-bold">{{ formatPrice(product.final_price || product.price) }}</td>
                                    <td class="px-2 sm:px-3 py-2 sm:py-3 hidden md:table-cell">
                                        <span class="px-1.5 sm:px-2 py-0.5 text-[8px] sm:text-[10px] font-medium rounded-full" :class="getStockStatus(product.stock_quantity).color">
                                            {{ getStockStatus(product.stock_quantity).text }}
                                        </span>
                                    </td>
                                    <td class="px-2 sm:px-3 py-2 sm:py-3 hidden lg:table-cell text-[8px] sm:text-[10px] text-gray-500 dark:text-gray-400">{{ formatDate(product.created_at) }}</td>
                                </tr>
                                <tr v-if="products.length === 0">
                                    <td colspan="6" class="px-2 sm:px-3 py-4 sm:py-6 text-center text-gray-500 text-[10px] sm:text-sm">No products found</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Two Column Layout: Reviews & Users - Responsive -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 md:gap-6">
                    <!-- Recent Reviews -->
                    <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 overflow-hidden">
                        <div class="p-3 sm:p-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-yellow-50 to-yellow-100/30 dark:from-yellow-900/10 dark:to-yellow-800/5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h3 class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-1.5 sm:gap-2">
                                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                                    </svg>
                                    Recent Reviews
                                </h3>
                                <span class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-700 px-1.5 sm:px-2 py-0.5 rounded-full shadow-sm">
                                    {{ reviews.length }} reviews
                                </span>
                            </div>
                        </div>
                        <div class="p-3 sm:p-4 max-h-60 sm:max-h-72 md:max-h-80 overflow-y-auto">
                            <div v-for="review in reviews" :key="review.id" class="border-b border-gray-100 dark:border-gray-700 pb-2 sm:pb-3 mb-2 sm:mb-3 last:border-0 last:mb-0 last:pb-0">
                                <div class="flex items-start gap-2 sm:gap-3">
                                    <div 
                                        class="w-7 h-7 sm:w-8 sm:h-8 rounded-full flex items-center justify-center text-white font-bold text-[10px] sm:text-xs flex-shrink-0 shadow-md"
                                        :style="{ backgroundColor: getAvatarColor(review.user_name || 'User') }"
                                    >
                                        {{ getInitial(review.user_name || 'User') }}
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex flex-wrap items-start justify-between gap-1">
                                            <div>
                                                <p class="font-semibold text-gray-900 dark:text-white text-[10px] sm:text-xs">{{ review.user_name || 'Anonymous' }}</p>
                                                <div class="flex items-center gap-0.5 mt-0.5">
                                                    <svg v-for="i in 5" :key="i" class="w-2.5 h-2.5 sm:w-3 sm:h-3" :class="i <= review.rating ? 'text-yellow-400' : 'text-gray-300'" fill="currentColor" viewBox="0 0 20 20">
                                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                    </svg>
                                                    <span class="text-[8px] sm:text-[10px] text-gray-500 dark:text-gray-400 ml-0.5">({{ review.rating }})</span>
                                                </div>
                                            </div>
                                            <span class="text-[8px] sm:text-[10px] text-gray-500 dark:text-gray-400">{{ formatDate(review.created_at) }}</span>
                                        </div>
                                        <p class="text-[10px] sm:text-xs text-gray-600 dark:text-gray-400 mt-1 leading-relaxed line-clamp-2">{{ review.comment }}</p>
                                        <p class="text-[8px] sm:text-[10px] text-blue-600 dark:text-blue-400 mt-1 font-medium">
                                            📦 {{ review.product?.product_name || 'N/A' }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <div v-if="reviews.length === 0" class="text-center text-gray-500 py-4 sm:py-6">
                                <svg class="w-8 h-8 sm:w-10 sm:h-10 mx-auto text-gray-300 dark:text-gray-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                </svg>
                                <p class="text-[10px] sm:text-sm">No reviews found</p>
                            </div>
                        </div>
                    </div>

                    <!-- Users & Brands - Responsive -->
                    <div class="space-y-3 sm:space-y-4 md:space-y-5">
                        <!-- Users -->
                        <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 overflow-hidden">
                            <div class="p-3 sm:p-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-purple-50 to-purple-100/30 dark:from-purple-900/10 dark:to-purple-800/5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white flex items-center gap-1.5 sm:gap-2">
                                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                        </svg>
                                        Users
                                    </h3>
                                    <span class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-700 px-1.5 sm:px-2 py-0.5 rounded-full shadow-sm">
                                        {{ users.length }} total
                                    </span>
                                </div>
                            </div>
                            <div class="p-3 sm:p-4 max-h-40 sm:max-h-48 overflow-y-auto">
                                <div v-for="user in users" :key="user.id" class="flex items-center justify-between py-1.5 sm:py-2 border-b border-gray-100 dark:border-gray-700 last:border-0">
                                    <div class="flex items-center gap-2 sm:gap-3">
                                        <div 
                                            class="w-6 h-6 sm:w-7 sm:h-7 rounded-full flex items-center justify-center text-white font-bold text-[8px] sm:text-[10px] shadow-md flex-shrink-0"
                                            :style="{ backgroundColor: getAvatarColor(user.name) }"
                                        >
                                            {{ getInitial(user.name) }}
                                        </div>
                                        <div>
                                            <p class="font-medium text-gray-900 dark:text-white text-[10px] sm:text-xs">{{ user.name }}</p>
                                            <p class="text-[8px] sm:text-[10px] text-gray-500 dark:text-gray-400">{{ user.email }}</p>
                                        </div>
                                    </div>
                                    <span class="px-1.5 sm:px-2 py-0.5 text-[8px] sm:text-[10px] font-medium rounded-full" :class="getRoleColor(user.role)">
                                        {{ user.role || 'user' }}
                                    </span>
                                </div>
                                <div v-if="users.length === 0" class="text-center text-gray-500 py-2 sm:py-3 text-[10px] sm:text-sm">
                                    No users found
                                </div>
                            </div>
                        </div>

                        <!-- Brands & Categories - Responsive -->
                        <div class="grid grid-cols-2 gap-2 sm:gap-3 md:gap-4">
                            <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 overflow-hidden">
                                <div class="p-2 sm:p-3 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-indigo-50 to-indigo-100/30 dark:from-indigo-900/10 dark:to-indigo-800/5">
                                    <h4 class="text-[10px] sm:text-xs font-semibold text-gray-900 dark:text-white flex items-center gap-1 sm:gap-1.5">
                                        <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                        </svg>
                                        Brands
                                    </h4>
                                </div>
                                <div class="p-2 sm:p-3">
                                    <div v-for="brand in brands" :key="brand.id" class="flex items-center justify-between py-1 sm:py-1.5 border-b border-gray-100 dark:border-gray-700 last:border-0">
                                        <span class="text-[10px] sm:text-xs text-gray-700 dark:text-gray-300">{{ brand.name }}</span>
                                        <span class="text-[8px] sm:text-[10px] font-medium text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-1 sm:px-1.5 py-0.5 rounded-full">
                                            {{ brand.products_count || 0 }}
                                        </span>
                                    </div>
                                    <div v-if="brands.length === 0" class="text-center text-gray-500 py-2 sm:py-3 text-[10px] sm:text-sm">
                                        No brands
                                    </div>
                                </div>
                            </div>

                            <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg border border-gray-100 dark:border-gray-700 overflow-hidden">
                                <div class="p-2 sm:p-3 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-pink-50 to-pink-100/30 dark:from-pink-900/10 dark:to-pink-800/5">
                                    <h4 class="text-[10px] sm:text-xs font-semibold text-gray-900 dark:text-white flex items-center gap-1 sm:gap-1.5">
                                        <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5 text-pink-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                        </svg>
                                        Categories
                                    </h4>
                                </div>
                                <div class="p-2 sm:p-3">
                                    <div v-for="category in categories" :key="category.id" class="py-1 sm:py-1.5 border-b border-gray-100 dark:border-gray-700 last:border-0">
                                        <span class="text-[10px] sm:text-xs text-gray-700 dark:text-gray-300 flex items-center gap-1 sm:gap-1.5">
                                            <span class="w-1 h-1 sm:w-1.5 sm:h-1.5 rounded-full bg-pink-500"></span>
                                            {{ category.name }}
                                        </span>
                                    </div>
                                    <div v-if="categories.length === 0" class="text-center text-gray-500 py-2 sm:py-3 text-[10px] sm:text-sm">
                                        No categories
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Scrollbar styles */
.max-h-60::-webkit-scrollbar,
.max-h-72::-webkit-scrollbar,
.max-h-80::-webkit-scrollbar,
.max-h-40::-webkit-scrollbar,
.max-h-48::-webkit-scrollbar {
    width: 3px;
}

.max-h-60::-webkit-scrollbar-track,
.max-h-72::-webkit-scrollbar-track,
.max-h-80::-webkit-scrollbar-track,
.max-h-40::-webkit-scrollbar-track,
.max-h-48::-webkit-scrollbar-track {
    background: transparent;
}

.max-h-60::-webkit-scrollbar-thumb,
.max-h-72::-webkit-scrollbar-thumb,
.max-h-80::-webkit-scrollbar-thumb,
.max-h-40::-webkit-scrollbar-thumb,
.max-h-48::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 9999px;
}

.dark .max-h-60::-webkit-scrollbar-thumb,
.dark .max-h-72::-webkit-scrollbar-thumb,
.dark .max-h-80::-webkit-scrollbar-thumb,
.dark .max-h-40::-webkit-scrollbar-thumb,
.dark .max-h-48::-webkit-scrollbar-thumb {
    background: #475569;
}

/* Smooth hover transitions */
.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 300ms;
}

/* Custom shadow for cards */
.shadow-lg {
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.025);
}

/* Gradient backgrounds for cards */
.bg-gradient-to-r {
    background-size: 200% 200%;
}

/* Animation for stats cards */
.hover\:-translate-y-1:hover {
    transform: translateY(-4px);
}

/* Line clamp for review text */
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Responsive breakpoints */
@media (max-width: 640px) {
    .grid-cols-2 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (min-width: 641px) and (max-width: 768px) {
    .md\:grid-cols-2 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (min-width: 769px) and (max-width: 1024px) {
    .lg\:grid-cols-2 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>