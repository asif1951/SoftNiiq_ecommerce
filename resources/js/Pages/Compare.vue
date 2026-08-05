<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router, Link, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';

const page = usePage();

const props = defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
    laravelVersion: {
        type: String,
        required: true,
    },
    phpVersion: {
        type: String,
        required: true,
    },
});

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

// Compare items state
const compareItems = ref([]);

// Toast notification
const toastMessage = ref('');
const toastType = ref('success');
const showToastFlag = ref(false);

// Show toast notification
const showToast = (message, type = 'success') => {
    toastMessage.value = message;
    toastType.value = type;
    showToastFlag.value = true;
    
    setTimeout(() => {
        showToastFlag.value = false;
    }, 3000);
};

// Load compare data from localStorage
const loadCompareData = () => {
    const storedCompare = localStorage.getItem('compare');
    if (storedCompare) {
        try {
            compareItems.value = JSON.parse(storedCompare);
        } catch (e) {
            compareItems.value = [];
        }
    }
};

// Save compare data to localStorage
const saveCompare = () => {
    localStorage.setItem('compare', JSON.stringify(compareItems.value));
    window.dispatchEvent(new CustomEvent('compare-updated'));
    window.dispatchEvent(new Event('storage'));
};

// Remove from compare
const removeFromCompare = (productId) => {
    compareItems.value = compareItems.value.filter(item => item.id !== productId);
    saveCompare();
    showToast('Removed from compare list', 'info');
};

// Clear all compare items
const clearAllCompare = () => {
    if (compareItems.value.length === 0) return;
    compareItems.value = [];
    saveCompare();
    showToast('All items removed from compare', 'info');
};

// View product details
const viewDetails = (product) => {
    router.get(`/product/${product.id}`);
};

// Add to cart from compare page
const addToCart = (product) => {
    const storedCart = localStorage.getItem('cart');
    let cartItems = [];
    if (storedCart) {
        try {
            cartItems = JSON.parse(storedCart);
        } catch (e) {
            cartItems = [];
        }
    }
    
    const existingItem = cartItems.find(item => item.id === product.id);
    if (existingItem) {
        if (existingItem.quantity < (existingItem.stock || 10)) {
            existingItem.quantity += 1;
            showToast(`${product.product_name} quantity updated!`, 'success');
        } else {
            showToast(`Sorry, only ${existingItem.stock} items available in stock.`, 'error');
            return;
        }
    } else {
        cartItems.push({
            id: product.id,
            product_name: product.product_name,
            price: product.price,
            main_image: product.main_image,
            quantity: 1,
            stock: product.stock_quantity || 10
        });
        showToast(`✨ ${product.product_name} added to cart!`, 'success');
    }
    
    localStorage.setItem('cart', JSON.stringify(cartItems));
    window.dispatchEvent(new CustomEvent('cart-updated'));
    window.dispatchEvent(new Event('storage'));
};

// Format price
const formatPrice = (price) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'BDT',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(price);
};

// Check if any items to compare
const hasItems = computed(() => {
    return compareItems.value.length > 0;
});

// Get compare count
const getCompareCount = computed(() => {
    return compareItems.value.length;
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

// Handle storage events
const handleStorageChange = () => {
    loadCompareData();
};

onMounted(() => {
    loadCompareData();
    updateFavicon(); // Update favicon on mount
    window.addEventListener('storage', handleStorageChange);
    window.addEventListener('compare-updated', handleStorageChange);
});

// Watch for logo changes
import { watch } from 'vue';
watch(storeLogo, () => {
    updateFavicon();
});

onUnmounted(() => {
    window.removeEventListener('storage', handleStorageChange);
    window.removeEventListener('compare-updated', handleStorageChange);
});

// Make functions available globally
window.removeFromCompare = removeFromCompare;
</script>

<template>
    <AppLayout 
        :can-login="canLogin" 
        :can-register="canRegister"
        :laravel-version="laravelVersion"
        :php-version="phpVersion"
        :compare-count="getCompareCount"
    >
        <Head :title="'Compare Products | ' + storeName" />

        <div class="min-h-screen w-full bg-gradient-to-br from-slate-50 via-white to-purple-50/50 dark:from-gray-900 dark:via-gray-900 dark:to-purple-950/30">
            <div class="w-full px-3 xs:px-4 sm:px-5 md:px-7 lg:px-9 xl:px-11 2xl:px-14 py-4 xs:py-5 sm:py-7 md:py-9 lg:py-11">
                
                <!-- Premium Hero Header -->
                <div class="relative mb-6 xs:mb-8 sm:mb-10 md:mb-12 overflow-hidden rounded-3xl">
                    <!-- Animated Gradient Background -->
                    <div class="absolute inset-0 bg-gradient-to-br from-purple-600 via-indigo-600 to-blue-600 dark:from-purple-800 dark:via-indigo-800 dark:to-blue-800">
                        <!-- Animated Orbs -->
                        <div class="absolute -top-32 -right-32 w-96 h-96 bg-purple-400/30 rounded-full blur-3xl animate-pulse"></div>
                        <div class="absolute -bottom-32 -left-32 w-96 h-96 bg-indigo-400/30 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s;"></div>
                        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[500px] h-[500px] bg-blue-400/20 rounded-full blur-3xl animate-pulse" style="animation-delay: 2s;"></div>
                        
                        <!-- Floating Shapes -->
                        <div class="absolute top-8 left-12 text-white/20 text-6xl animate-float">✦</div>
                        <div class="absolute bottom-8 right-12 text-white/20 text-6xl animate-float-delayed">✦</div>
                        <div class="absolute top-1/4 right-20 text-white/15 text-5xl animate-float" style="animation-delay: 0.5s;">◈</div>
                        <div class="absolute bottom-1/4 left-20 text-white/15 text-5xl animate-float-delayed">◈</div>
                        
                        <!-- Grid Pattern Overlay -->
                        <div class="absolute inset-0 bg-[url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjAiIGhlaWdodD0iNjAiIHZpZXdCb3g9IjAgMCA2MCA2MCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48ZyBmaWxsPSJub25lIiBmaWxsLXJ1bGU9ImV2ZW5vZGQiPjxnIGZpbGw9IiNmZmZmZmYiIGZpbGwtb3BhY2l0eT0iMC4wNSI+PHBhdGggZD0iTTM2IDM0djItSDI0di0yaDEyek0zNiAyNHYySDI0di0yaDEyeiIvPjwvZz48L2c+PC9zdmc+')] opacity-20"></div>
                    </div>
                    
                    <!-- Content -->
                    <div class="relative z-10 px-5 xs:px-6 sm:px-8 md:px-10 lg:px-12 py-6 xs:py-8 sm:py-10 md:py-12 lg:py-14">
                        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6 lg:gap-8">
                            <!-- Left Side -->
                            <div class="space-y-3 xs:space-y-4">
                                <div class="flex items-center gap-3 xs:gap-4">
                                    <div class="relative">
                                        <div class="absolute -inset-2 bg-white/20 rounded-full blur-xl animate-pulse"></div>
                                        <div class="relative bg-white/20 backdrop-blur-sm p-3 xs:p-4 rounded-2xl border border-white/30 shadow-2xl">
                                            <span class="text-2xl xs:text-3xl sm:text-4xl md:text-5xl">📊</span>
                                        </div>
                                    </div>
                                    <div>
                                        <h1 class="text-2xl xs:text-3xl sm:text-4xl md:text-5xl lg:text-6xl font-black text-white tracking-tight">
                                            Compare Products
                                        </h1>
                                        <p class="text-white/80 text-xs xs:text-sm sm:text-base md:text-lg font-medium flex items-center gap-2 mt-1">
                                            <span class="inline-block w-2 h-2 bg-white/60 rounded-full animate-pulse"></span>
                                            Find your perfect match with side-by-side comparison
                                            <span class="inline-block w-2 h-2 bg-white/60 rounded-full animate-pulse" style="animation-delay: 0.5s;"></span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Right Side - Stats & Actions -->
                            <div v-if="hasItems" class="flex flex-wrap items-center gap-3 xs:gap-4">
                                <div class="bg-white/20 backdrop-blur-md rounded-2xl px-4 xs:px-5 sm:px-6 py-2 xs:py-2.5 sm:py-3 border border-white/30 shadow-lg flex items-center gap-2 xs:gap-3">
                                    <svg class="w-5 h-5 xs:w-6 xs:h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    <span class="text-white font-bold text-lg xs:text-xl sm:text-2xl">{{ compareItems.length }}</span>
                                    <span class="text-white/80 text-xs xs:text-sm sm:text-base font-medium">/ 4 Products</span>
                                </div>
                                
                                <button 
                                    @click="clearAllCompare"
                                    class="group relative px-3 xs:px-3.5 sm:px-4 py-2 xs:py-2.5 sm:py-3 bg-white/20 backdrop-blur-md hover:bg-white/30 text-white font-semibold rounded-2xl transition-all duration-300 transform hover:scale-105 hover:shadow-2xl border border-white/30 overflow-hidden text-sm"
                                >
                                    <span class="absolute inset-0 bg-gradient-to-r from-white/20 to-white/10 transform -translate-x-full group-hover:translate-x-0 transition-transform duration-700 ease-in-out"></span>
                                    <span class="relative z-10 flex items-center gap-1.5 xs:gap-2">
                                        <svg class="w-4 h-4 xs:w-5 xs:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                        Clear All
                                    </span>
                                </button>

                                <!-- Add More Products Button (when less than 4) -->
                                <Link 
                                    v-if="compareItems.length < 4"
                                    href="/"
                                    class="group relative px-3 xs:px-3.5 sm:px-4 py-2 xs:py-2.5 sm:py-3 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-white font-semibold rounded-2xl transition-all duration-300 transform hover:scale-105 hover:shadow-2xl border border-white/30 overflow-hidden shadow-lg text-sm"
                                >
                                    <span class="absolute inset-0 bg-gradient-to-r from-emerald-400 via-teal-400 to-emerald-500 transform -translate-x-full group-hover:translate-x-0 transition-transform duration-700 ease-in-out"></span>
                                    <span class="relative z-10 flex items-center gap-1.5 xs:gap-2">
                                        <svg class="w-4 h-4 xs:w-5 xs:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                                        </svg>
                                        Add More
                                    </span>
                                </Link>

                                <!-- Maximum Limit Message -->
                                <div v-else class="bg-yellow-500/30 backdrop-blur-md rounded-2xl px-4 xs:px-5 sm:px-6 py-2 xs:py-2.5 sm:py-3 border border-yellow-400/30 shadow-lg flex items-center gap-2 xs:gap-3">
                                    <span class="text-2xl xs:text-3xl">⚠️</span>
                                    <span class="text-white font-semibold text-xs xs:text-sm sm:text-base">Maximum 4 products reached</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Decorative Bottom Glow -->
                        <div class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r from-transparent via-white/40 to-transparent"></div>
                    </div>
                </div>

                <!-- Compare Table - Premium Design -->
                <div v-if="hasItems" class="bg-white dark:bg-gray-800/90 backdrop-blur-sm rounded-3xl shadow-2xl border border-gray-200/50 dark:border-gray-700/30 overflow-hidden hover:shadow-purple-500/10 transition-shadow duration-500">
                    <!-- Limit Info Banner (when 4 products) -->
                    <div v-if="compareItems.length === 4" class="bg-gradient-to-r from-yellow-50 to-amber-50 dark:from-yellow-900/20 dark:to-amber-900/20 border-b border-yellow-200/50 dark:border-yellow-700/30 px-4 xs:px-5 sm:px-6 md:px-8 py-2.5 xs:py-3 sm:py-4">
                        <div class="flex items-center justify-center gap-2 xs:gap-3 text-yellow-700 dark:text-yellow-400">
                            <svg class="w-5 h-5 xs:w-6 xs:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span class="text-xs xs:text-sm sm:text-base font-semibold">Maximum limit reached! Remove a product to add a new one.</span>
                        </div>
                    </div>

                    <div class="overflow-x-auto overflow-y-visible">
                        <table class="w-full text-[10px] xs:text-xs sm:text-sm md:text-base">
                            <thead>
                                <tr class="bg-gradient-to-r from-purple-100/80 via-indigo-100/80 to-blue-100/80 dark:from-purple-900/40 dark:via-indigo-900/40 dark:to-blue-900/40 border-b-2 border-purple-200/50 dark:border-purple-700/30">
                                    <th class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-left text-xs xs:text-sm font-bold text-purple-700 dark:text-purple-300 uppercase tracking-wider sticky left-0 bg-gradient-to-r from-purple-100/80 to-indigo-100/80 dark:from-purple-900/40 dark:to-indigo-900/40 z-10 min-w-[100px] xs:min-w-[120px] sm:min-w-[140px] md:min-w-[160px] lg:min-w-[200px]">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 xs:w-5 xs:h-5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                            </svg>
                                            Features
                                        </span>
                                    </th>
                                    <th v-for="(item, index) in compareItems" :key="'header-' + item.id" class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-center min-w-[120px] xs:min-w-[140px] sm:min-w-[160px] md:min-w-[180px] lg:min-w-[220px]">
                                        <div class="flex flex-col items-center gap-1 xs:gap-1.5 sm:gap-2">
                                            <span class="text-gray-900 dark:text-white font-bold text-xs xs:text-sm sm:text-base md:text-lg lg:text-xl line-clamp-2">{{ item.product_name }}</span>
                                            <span class="inline-flex items-center gap-1.5 text-[8px] xs:text-[9px] sm:text-[10px] md:text-xs text-purple-600 dark:text-purple-400 font-medium bg-purple-100/50 dark:bg-purple-900/30 px-2 py-0.5 rounded-full">
                                                <span class="w-1.5 h-1.5 bg-purple-500 rounded-full"></span>
                                                Product {{ index + 1 }}
                                            </span>
                                        </div>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Image Row -->
                                <tr class="border-b border-gray-200/70 dark:border-gray-700/30 hover:bg-purple-50/30 dark:hover:bg-purple-900/10 transition-all duration-300 group">
                                    <td class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-xs xs:text-sm font-semibold text-gray-700 dark:text-gray-300 bg-gray-50/50 dark:bg-gray-700/20 sticky left-0 z-10 border-r border-gray-200/50 dark:border-gray-700/20">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 xs:w-5 xs:h-5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            Image
                                        </span>
                                    </td>
                                    <td v-for="item in compareItems" :key="'image-' + item.id" class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-center">
                                        <div class="relative inline-block group/image">
                                            <div class="absolute -inset-1 bg-gradient-to-r from-purple-400 to-indigo-400 rounded-2xl blur opacity-0 group-hover/image:opacity-60 transition-opacity duration-500"></div>
                                            <img 
                                                :src="item.main_image || 'https://via.placeholder.com/80x80?text=Product'" 
                                                :alt="item.product_name"
                                                class="relative w-14 h-14 xs:w-16 xs:h-16 sm:w-20 sm:h-20 md:w-24 md:h-24 lg:w-28 lg:h-28 object-cover rounded-2xl border-2 border-purple-200/50 dark:border-purple-700/30 cursor-pointer hover:scale-110 transition-all duration-500 hover:shadow-2xl"
                                                @click="viewDetails(item)"
                                            >
                                            <div class="absolute inset-0 bg-black/0 hover:bg-black/20 rounded-2xl transition-all duration-300 flex items-center justify-center">
                                                <span class="opacity-0 group-hover/image:opacity-100 text-white text-[8px] xs:text-[9px] sm:text-xs font-bold bg-black/60 backdrop-blur-sm px-3 py-1.5 rounded-full transition-all duration-300 transform scale-90 group-hover/image:scale-100">
                                                    View Details
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Price Row -->
                                <tr class="border-b border-gray-200/70 dark:border-gray-700/30 hover:bg-purple-50/30 dark:hover:bg-purple-900/10 transition-all duration-300">
                                    <td class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-xs xs:text-sm font-semibold text-gray-700 dark:text-gray-300 bg-gray-50/50 dark:bg-gray-700/20 sticky left-0 z-10 border-r border-gray-200/50 dark:border-gray-700/20">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 xs:w-5 xs:h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            Price
                                        </span>
                                    </td>
                                    <td v-for="item in compareItems" :key="'price-' + item.id" class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-center">
                                        <div class="flex flex-col items-center">
                                            <span class="font-black bg-gradient-to-r from-emerald-600 to-teal-600 dark:from-emerald-400 dark:to-teal-400 bg-clip-text text-transparent text-xs xs:text-sm sm:text-base md:text-lg lg:text-2xl">
                                                {{ formatPrice(item.price) }}
                                            </span>
                                            <span v-if="item.original_price && item.discount_percent > 0" class="text-[7px] xs:text-[8px] sm:text-[9px] md:text-xs text-gray-400 line-through">
                                                {{ formatPrice(item.original_price) }}
                                            </span>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Availability Row -->
                                <tr class="border-b border-gray-200/70 dark:border-gray-700/30 hover:bg-purple-50/30 dark:hover:bg-purple-900/10 transition-all duration-300">
                                    <td class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-xs xs:text-sm font-semibold text-gray-700 dark:text-gray-300 bg-gray-50/50 dark:bg-gray-700/20 sticky left-0 z-10 border-r border-gray-200/50 dark:border-gray-700/20">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 xs:w-5 xs:h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                            </svg>
                                            Availability
                                        </span>
                                    </td>
                                    <td v-for="item in compareItems" :key="'stock-' + item.id" class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-center">
                                        <span :class="item.stock_quantity > 0 ? 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400' : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400'" class="inline-flex items-center gap-1.5 px-3 xs:px-4 sm:px-5 py-1 xs:py-1.5 sm:py-2 rounded-full text-[8px] xs:text-[9px] sm:text-[10px] md:text-xs font-bold">
                                            <span v-if="item.stock_quantity > 0" class="w-2 h-2 bg-emerald-500 rounded-full animate-pulse"></span>
                                            <span v-else class="w-2 h-2 bg-red-500 rounded-full"></span>
                                            {{ item.stock_quantity > 0 ? 'In Stock' : 'Out of Stock' }}
                                        </span>
                                    </td>
                                </tr>

                                <!-- Category Row -->
                                <tr class="border-b border-gray-200/70 dark:border-gray-700/30 hover:bg-purple-50/30 dark:hover:bg-purple-900/10 transition-all duration-300">
                                    <td class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-xs xs:text-sm font-semibold text-gray-700 dark:text-gray-300 bg-gray-50/50 dark:bg-gray-700/20 sticky left-0 z-10 border-r border-gray-200/50 dark:border-gray-700/20">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 xs:w-5 xs:h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                            </svg>
                                            Category
                                        </span>
                                    </td>
                                    <td v-for="item in compareItems" :key="'category-' + item.id" class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-center">
                                        <span class="inline-block bg-gradient-to-r from-indigo-100 to-purple-100 dark:from-indigo-900/30 dark:to-purple-900/30 text-indigo-700 dark:text-indigo-300 px-3 xs:px-4 sm:px-5 py-1 xs:py-1.5 rounded-full text-[8px] xs:text-[9px] sm:text-[10px] md:text-xs font-medium">
                                            {{ item.category_name || 'N/A' }}
                                        </span>
                                    </td>
                                </tr>

                                <!-- Brand Row -->
                                <tr class="border-b border-gray-200/70 dark:border-gray-700/30 hover:bg-purple-50/30 dark:hover:bg-purple-900/10 transition-all duration-300">
                                    <td class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-xs xs:text-sm font-semibold text-gray-700 dark:text-gray-300 bg-gray-50/50 dark:bg-gray-700/20 sticky left-0 z-10 border-r border-gray-200/50 dark:border-gray-700/20">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 xs:w-5 xs:h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                            </svg>
                                            Brand
                                        </span>
                                    </td>
                                    <td v-for="item in compareItems" :key="'brand-' + item.id" class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-center">
                                        <span class="text-gray-800 dark:text-gray-200 font-semibold text-[8px] xs:text-[9px] sm:text-[10px] md:text-sm">
                                            {{ item.brand || 'N/A' }}
                                        </span>
                                    </td>
                                </tr>

                                <!-- Rating Row -->
                                <tr class="border-b border-gray-200/70 dark:border-gray-700/30 hover:bg-purple-50/30 dark:hover:bg-purple-900/10 transition-all duration-300">
                                    <td class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-xs xs:text-sm font-semibold text-gray-700 dark:text-gray-300 bg-gray-50/50 dark:bg-gray-700/20 sticky left-0 z-10 border-r border-gray-200/50 dark:border-gray-700/20">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 xs:w-5 xs:h-5 text-yellow-500" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                            </svg>
                                            Rating
                                        </span>
                                    </td>
                                    <td v-for="item in compareItems" :key="'rating-' + item.id" class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-center">
                                        <div class="flex flex-col items-center">
                                            <div class="flex items-center gap-1">
                                                <span class="text-yellow-400 text-xs xs:text-sm sm:text-base md:text-lg lg:text-2xl">⭐</span>
                                                <span class="font-bold text-gray-900 dark:text-white text-xs xs:text-sm sm:text-base md:text-lg lg:text-xl">
                                                    {{ (item.average_rating || 0).toFixed(1) }}
                                                </span>
                                            </div>
                                            <span class="text-[7px] xs:text-[8px] sm:text-[9px] md:text-xs text-gray-400">
                                                {{ item.total_reviews || 0 }} reviews
                                            </span>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Discount Row -->
                                <tr class="border-b border-gray-200/70 dark:border-gray-700/30 hover:bg-purple-50/30 dark:hover:bg-purple-900/10 transition-all duration-300">
                                    <td class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-xs xs:text-sm font-semibold text-gray-700 dark:text-gray-300 bg-gray-50/50 dark:bg-gray-700/20 sticky left-0 z-10 border-r border-gray-200/50 dark:border-gray-700/20">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 xs:w-5 xs:h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                            </svg>
                                            Discount
                                        </span>
                                    </td>
                                    <td v-for="item in compareItems" :key="'discount-' + item.id" class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-center">
                                        <span v-if="item.discount_percent > 0" class="inline-flex items-center gap-1.5 bg-gradient-to-r from-rose-100 to-red-100 dark:from-rose-900/30 dark:to-red-900/30 text-rose-700 dark:text-rose-300 px-3 xs:px-4 sm:px-5 py-1 xs:py-1.5 sm:py-2 rounded-full text-[8px] xs:text-[9px] sm:text-[10px] md:text-xs font-bold">
                                            <span class="text-rose-500 text-xs xs:text-sm sm:text-base">🔥</span>
                                            {{ item.discount_percent }}% OFF
                                        </span>
                                        <span v-else class="text-gray-400 text-[7px] xs:text-[8px] sm:text-[9px] md:text-xs">No discount</span>
                                    </td>
                                </tr>

                                <!-- Action Row -->
                                <tr class="bg-gradient-to-r from-purple-50/30 to-indigo-50/30 dark:from-purple-900/10 dark:to-indigo-900/10 hover:bg-purple-100/40 dark:hover:bg-purple-800/20 transition-all duration-300">
                                    <td class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-xs xs:text-sm font-semibold text-gray-700 dark:text-gray-300 bg-gray-50/50 dark:bg-gray-700/20 sticky left-0 z-10 border-r border-gray-200/50 dark:border-gray-700/20">
                                        <span class="flex items-center gap-2">
                                            <svg class="w-4 h-4 xs:w-5 xs:h-5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M12 5l7 7-7 7" />
                                            </svg>
                                            Actions
                                        </span>
                                    </td>
                                    <td v-for="item in compareItems" :key="'action-' + item.id" class="px-3 xs:px-4 sm:px-5 md:px-6 lg:px-8 py-3 xs:py-4 sm:py-5 text-center">
                                        <div class="flex flex-row items-center justify-center gap-1.5 xs:gap-2 sm:gap-2.5">
                                            <!-- Add to Cart Button -->
                                            <button 
                                                @click="addToCart(item)"
                                                :disabled="item.stock_quantity === 0"
                                                class="group relative bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold rounded-xl transition-all duration-500 transform hover:scale-105 hover:shadow-xl hover:shadow-blue-500/30 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-[8px] xs:text-[9px] sm:text-[10px] md:text-xs overflow-hidden shadow-lg"
                                            >
                                                <span class="absolute inset-0 bg-gradient-to-r from-cyan-400 via-blue-500 to-indigo-600 transform -translate-x-full group-hover:translate-x-0 transition-transform duration-700 ease-in-out"></span>
                                                <span class="relative z-10 flex items-center justify-center gap-1 px-2 xs:px-2.5 sm:px-3 md:px-4 py-1.5 xs:py-2 sm:py-2.5 transition-colors duration-300">
                                                    <svg class="w-3 h-3 xs:w-3.5 xs:h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                                    </svg>
                                                    <span>Add</span>
                                                </span>
                                            </button>
                                            
                                            <!-- Delete Button -->
                                            <button 
                                                @click="removeFromCompare(item.id)"
                                                class="group relative bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white font-bold rounded-xl transition-all duration-500 transform hover:scale-105 hover:shadow-xl hover:shadow-red-500/30 overflow-hidden shadow-lg"
                                            >
                                                <span class="absolute inset-0 bg-gradient-to-r from-red-400 via-red-500 to-red-600 transform -translate-x-full group-hover:translate-x-0 transition-transform duration-700 ease-in-out"></span>
                                                <span class="relative z-10 flex items-center justify-center p-1.5 xs:p-2 sm:p-2.5 transition-colors duration-300">
                                                    <svg class="w-3 h-3 xs:w-3.5 xs:h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </span>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Empty State - Premium Design -->
                <div v-else class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-purple-50/50 to-indigo-50/50 dark:from-gray-800/90 dark:via-purple-900/20 dark:to-indigo-900/20 backdrop-blur-sm border border-purple-200/30 dark:border-purple-700/30 shadow-2xl p-8 xs:p-12 sm:p-16 md:p-20 lg:p-24 text-center">
                    <!-- Animated Background -->
                    <div class="absolute -top-40 -right-40 w-80 h-80 bg-purple-400/10 dark:bg-purple-400/5 rounded-full blur-3xl animate-pulse"></div>
                    <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-indigo-400/10 dark:bg-indigo-400/5 rounded-full blur-3xl animate-pulse" style="animation-delay: 1s;"></div>
                    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[400px] h-[400px] bg-blue-400/5 dark:bg-blue-400/5 rounded-full blur-3xl animate-pulse" style="animation-delay: 2s;"></div>
                    
                    <div class="relative">
                        <div class="relative inline-block mb-6 xs:mb-8">
                            <div class="absolute -inset-6 bg-gradient-to-r from-purple-400 to-indigo-400 rounded-full blur-2xl opacity-30 animate-pulse"></div>
                            <div class="relative bg-gradient-to-br from-purple-100 to-indigo-100 dark:from-purple-900/40 dark:to-indigo-900/40 p-6 xs:p-8 rounded-full border-4 border-purple-200/50 dark:border-purple-700/30">
                                <svg class="h-20 w-20 xs:h-24 xs:w-24 sm:h-28 sm:w-28 md:h-32 md:w-32 text-purple-500 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                </svg>
                            </div>
                            <div class="absolute -top-3 -right-3 animate-bounce text-3xl xs:text-4xl">📦</div>
                        </div>
                        
                        <h3 class="text-2xl xs:text-3xl sm:text-4xl md:text-5xl font-black bg-gradient-to-r from-purple-600 via-indigo-600 to-blue-600 dark:from-purple-400 dark:via-indigo-400 dark:to-blue-400 bg-clip-text text-transparent">
                            No Products to Compare
                        </h3>
                        <p class="mt-3 xs:mt-4 text-xs xs:text-sm sm:text-base md:text-lg text-gray-500 dark:text-gray-400 max-w-md mx-auto">
                            Start comparing products by clicking the compare button on any product card
                        </p>
                        
                        <Link 
                            href="/"
                            class="inline-flex items-center gap-2 xs:gap-3 mt-6 xs:mt-8 px-6 xs:px-8 sm:px-10 md:px-12 py-3 xs:py-3.5 sm:py-4 bg-gradient-to-r from-purple-600 via-indigo-600 to-blue-600 hover:from-purple-700 hover:via-indigo-700 hover:to-blue-700 text-white font-bold rounded-full transition-all duration-300 transform hover:scale-105 hover:shadow-2xl hover:shadow-purple-500/30 shadow-lg text-xs xs:text-sm sm:text-base md:text-lg"
                        >
                            <svg class="w-5 h-5 xs:w-6 xs:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1h-2z" />
                            </svg>
                            Start Shopping Now
                            <span class="text-white/60 text-sm">→</span>
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- Premium Toast Notification -->
        <div 
            v-if="showToastFlag"
            class="fixed bottom-6 right-6 z-[9999] animate-slideUp"
        >
            <div :class="{
                'bg-gradient-to-r from-emerald-500 to-emerald-600': toastType === 'success',
                'bg-gradient-to-r from-red-500 to-red-600': toastType === 'error',
                'bg-gradient-to-r from-blue-500 to-blue-600': toastType === 'info'
            }" class="relative overflow-hidden rounded-2xl shadow-2xl border border-white/20 backdrop-blur-sm">
                <!-- Animated Background -->
                <div class="absolute inset-0 bg-gradient-to-r from-white/10 to-transparent"></div>
                
                <div class="relative flex items-center gap-3 px-5 py-3.5 text-white min-w-[280px] max-w-sm">
                    <div class="flex-shrink-0">
                        <div class="w-10 h-10 bg-white/20 rounded-full flex items-center justify-center backdrop-blur-sm">
                            <svg v-if="toastType === 'success'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                            </svg>
                            <svg v-else-if="toastType === 'error'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    <span class="text-sm font-semibold flex-1">{{ toastMessage }}</span>
                    <button @click="showToastFlag = false" class="text-white/60 hover:text-white transition-colors flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Smooth animations */
.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 300ms;
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

@keyframes bounce {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-10px);
    }
}

.animate-bounce {
    animation: bounce 0.5s ease-in-out;
}

@keyframes float {
    0%, 100% {
        transform: translateY(0px) rotate(0deg) scale(1);
    }
    50% {
        transform: translateY(-15px) rotate(5deg) scale(1.1);
    }
}

.animate-float {
    animation: float 4s ease-in-out infinite;
}

.animate-float-delayed {
    animation: float 4s ease-in-out infinite;
    animation-delay: 2s;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(30px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.animate-slideUp {
    animation: slideUp 0.4s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
}

/* Custom scrollbar */
::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: linear-gradient(to bottom, #8b5cf6, #6366f1);
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(to bottom, #7c3aed, #4f46e5);
}

.dark ::-webkit-scrollbar-track {
    background: #1f2937;
}

.dark ::-webkit-scrollbar-thumb {
    background: linear-gradient(to bottom, #7c3aed, #4f46e5);
}

/* Table hover effect */
tbody tr:hover td {
    background-color: rgba(139, 92, 246, 0.05);
}

.dark tbody tr:hover td {
    background-color: rgba(139, 92, 246, 0.08);
}

/* Sticky left column */
.sticky {
    position: sticky;
}

/* Extra small devices */
@media (max-width: 360px) {
    .xs\:grid-cols-2 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

/* Mobile responsiveness */
@media (max-width: 640px) {
    .overflow-x-auto {
        -webkit-overflow-scrolling: touch;
    }
    
    table {
        min-width: 100%;
    }
}

/* Glassmorphism effect */
.backdrop-blur-sm {
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
}

.backdrop-blur-md {
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
}
</style>