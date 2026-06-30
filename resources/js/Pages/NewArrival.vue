<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';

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
    products: {
        type: Array,
        default: () => []
    },
    categories: {
        type: Array,
        default: () => []
    },
    selectedCategory: {
        type: String,
        default: ''
    },
    selectedPriceRange: {
        type: String,
        default: 'all'
    },
    selectedSort: {
        type: String,
        default: 'newest'
    }
});

// Cart and Wishlist state
const cartItems = ref([]);
const wishlistItems = ref([]);
const addedToCartFeedback = ref({});

// Helper function to get full image URL
const getImageUrl = (imagePath) => {
    if (!imagePath) return null;
    
    if (imagePath.startsWith('http://') || imagePath.startsWith('https://') || imagePath.startsWith('/storage')) {
        return imagePath;
    }
    
    if (imagePath.startsWith('storage/')) {
        return '/' + imagePath;
    }
    
    return `/storage/${imagePath}`;
};

// Get product main image
const getProductMainImage = (product) => {
    if (product.main_image) {
        return product.main_image;
    }
    
    if (product.images && product.images.length > 0) {
        const mainImage = product.images.find(img => img.is_main === 1);
        if (mainImage) {
            return mainImage.image_path;
        }
        return product.images[0].image_path;
    }
    
    return 'https://via.placeholder.com/400x400?text=New+Arrival';
};

// Get product stock from products prop
const getProductStock = (productId) => {
    const product = props.products.find(p => p.id === productId);
    return product ? product.stock_quantity || 0 : 0;
};

// Update cart items with latest stock from products
const updateCartWithLatestStock = () => {
    cartItems.value = cartItems.value.map(item => {
        const currentStock = getProductStock(item.id);
        const newQuantity = item.quantity > currentStock ? currentStock : item.quantity;
        return {
            ...item,
            stock: currentStock,
            quantity: newQuantity
        };
    });
    saveCart();
};

// Load data from localStorage
const loadStoredData = () => {
    const storedCart = localStorage.getItem('cart');
    const storedWishlist = localStorage.getItem('wishlist');
    if (storedCart) {
        cartItems.value = JSON.parse(storedCart);
        cartItems.value = cartItems.value.map(item => ({
            ...item,
            main_image: item.main_image ? getImageUrl(item.main_image) : 'https://via.placeholder.com/300x300?text=Product'
        }));
        updateCartWithLatestStock();
    }
    if (storedWishlist) {
        wishlistItems.value = JSON.parse(storedWishlist);
        wishlistItems.value = wishlistItems.value.map(item => ({
            ...item,
            main_image: item.main_image ? getImageUrl(item.main_image) : 'https://via.placeholder.com/300x300?text=Product'
        }));
    }
};

// Save data to localStorage
const saveCart = () => {
    localStorage.setItem('cart', JSON.stringify(cartItems.value));
    window.dispatchEvent(new CustomEvent('cart-updated'));
};

const saveWishlist = () => {
    localStorage.setItem('wishlist', JSON.stringify(wishlistItems.value));
    window.dispatchEvent(new CustomEvent('wishlist-updated'));
};

// Check if product is in cart
const isInCart = (productId) => {
    return cartItems.value.some(item => item.id === productId);
};

// Get cart item quantity
const getCartQuantity = (productId) => {
    const item = cartItems.value.find(item => item.id === productId);
    return item ? item.quantity : 0;
};

// Add to cart function with smooth animation
const addToCart = (product) => {
    const currentStock = getProductStock(product.id);
    
    if (currentStock === 0) {
        alert('Sorry, this product is out of stock!');
        return;
    }
    
    // Add visual feedback with animation
    addedToCartFeedback.value[product.id] = true;
    
    const existingItem = cartItems.value.find(item => item.id === product.id);
    if (existingItem) {
        if (existingItem.quantity < currentStock) {
            existingItem.quantity += 1;
            existingItem.stock = currentStock;
        } else {
            alert(`Sorry, only ${currentStock} items available in stock.`);
            addedToCartFeedback.value[product.id] = false;
            return;
        }
    } else {
        const productImage = getProductMainImage(product);
        cartItems.value.push({
            id: product.id,
            product_name: product.product_name,
            price: product.final_price || product.price,
            main_image: productImage,
            quantity: 1,
            stock: currentStock
        });
    }
    
    saveCart();
    window.dispatchEvent(new Event('storage'));
    
    // Hide feedback after animation
    setTimeout(() => {
        addedToCartFeedback.value[product.id] = false;
    }, 600);
    
    // Update cart count
    updateCartCount();
};

// Update cart count in navbar
const updateCartCount = () => {
    const count = cartItems.value.reduce((total, item) => total + item.quantity, 0);
    window.dispatchEvent(new CustomEvent('cart-count-updated', { detail: { count } }));
};

const getCartCount = computed(() => {
    return cartItems.value.reduce((total, item) => total + item.quantity, 0);
});

// Wishlist functions
const addToWishlist = (product) => {
    const exists = wishlistItems.value.some(item => item.id === product.id);
    if (!exists) {
        const productImage = getProductMainImage(product);
        wishlistItems.value.push({
            id: product.id,
            product_name: product.product_name,
            price: product.final_price || product.price,
            main_image: productImage
        });
        saveWishlist();
        window.dispatchEvent(new Event('storage'));
    }
};

const getWishlistCount = computed(() => {
    return wishlistItems.value.length;
});

// Remove from cart (for sync from navbar)
const removeFromCartSync = (productId) => {
    cartItems.value = cartItems.value.filter(item => item.id !== productId);
    saveCart();
};

const removeFromWishlistSync = (productId) => {
    wishlistItems.value = wishlistItems.value.filter(item => item.id !== productId);
    saveWishlist();
};

// Update quantity sync
const updateQuantitySync = (productId, newQuantity) => {
    const item = cartItems.value.find(item => item.id === productId);
    if (item) {
        if (newQuantity < 1) {
            removeFromCartSync(productId);
        } else {
            const currentStock = getProductStock(productId);
            if (newQuantity > currentStock) {
                item.quantity = currentStock;
                item.stock = currentStock;
            } else {
                item.quantity = newQuantity;
                item.stock = currentStock;
            }
            saveCart();
        }
    }
};

// Listen for storage events
const handleStorageChange = (e) => {
    if (e.key === 'cart' || e.key === 'wishlist' || e.key === null) {
        loadStoredData();
    }
};

const handleCustomEvent = () => {
    loadStoredData();
};

// Watch for products changes from backend
watch(() => props.products, (newProducts) => {
    if (newProducts) {
        updateCartWithLatestStock();
        window.dispatchEvent(new Event('storage'));
    }
}, { deep: true });

onMounted(() => {
    loadStoredData();
    window.addEventListener('storage', handleStorageChange);
    window.addEventListener('cart-updated', handleCustomEvent);
    window.addEventListener('wishlist-updated', handleCustomEvent);
    window.addEventListener('cart-count-updated', handleCustomEvent);
    window.addEventListener('wishlist-count-updated', handleCustomEvent);
    window.addEventListener('products-updated', () => {
        updateCartWithLatestStock();
    });
});

onUnmounted(() => {
    window.removeEventListener('storage', handleStorageChange);
    window.removeEventListener('cart-updated', handleCustomEvent);
    window.removeEventListener('wishlist-updated', handleCustomEvent);
    window.removeEventListener('cart-count-updated', handleCustomEvent);
    window.removeEventListener('wishlist-count-updated', handleCustomEvent);
    window.removeEventListener('products-updated', handleCustomEvent);
});

// Make functions available globally for navbar sync
window.removeFromCartSync = removeFromCartSync;
window.removeFromWishlistSync = removeFromWishlistSync;
window.updateQuantitySync = updateQuantitySync;
window.getProductStock = getProductStock;
window.updateCartWithLatestStock = updateCartWithLatestStock;

// Search and filter functionality
const searchQuery = ref('');
const selectedCategory = ref(props.selectedCategory || '');
const priceRange = ref(props.selectedPriceRange || 'all');
const sortBy = ref(props.selectedSort || 'newest');

// Build query string for backend filtering
const buildFilterQuery = () => {
    const params = new URLSearchParams();
    if (searchQuery.value) params.append('search', searchQuery.value);
    if (selectedCategory.value) params.append('category', selectedCategory.value);
    if (priceRange.value !== 'all') params.append('price_range', priceRange.value);
    if (sortBy.value) params.append('sort', sortBy.value);
    return params.toString();
};

// Apply filters - Navigate to filtered URL
const applyFilters = () => {
    const query = buildFilterQuery();
    const url = query ? `/new-arrivals?${query}` : '/new-arrivals';
    router.get(url);
};

// Get categories with hierarchy
const categories = computed(() => {
    return props.categories || [];
});

// Format price
const formatPrice = (price) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'BDT',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(price);
};

// View product details function
const viewDetails = (product) => {
    router.get(`/product/${product.id}`);
};

// Helper function to render stars
const renderStars = (rating) => {
    const fullStars = Math.floor(rating);
    const hasHalfStar = rating % 1 >= 0.5;
    const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
    return { fullStars, hasHalfStar, emptyStars };
};

// Get time ago
const getTimeAgo = (date) => {
    if (!date) return 'Just now';
    const now = new Date();
    const created = new Date(date);
    const diff = Math.floor((now - created) / 1000);
    
    const intervals = [
        { label: 'year', seconds: 31536000 },
        { label: 'month', seconds: 2592000 },
        { label: 'week', seconds: 604800 },
        { label: 'day', seconds: 86400 },
        { label: 'hour', seconds: 3600 },
        { label: 'minute', seconds: 60 },
        { label: 'second', seconds: 1 }
    ];
    
    for (const interval of intervals) {
        const count = Math.floor(diff / interval.seconds);
        if (count > 0) {
            return `${count} ${interval.label}${count > 1 ? 's' : ''} ago`;
        }
    }
    return 'Just now';
};

// Products are already filtered from backend
const filteredProducts = computed(() => {
    return props.products || [];
});

const refreshProducts = () => {
    router.reload({
        preserveScroll: true,
        preserveState: false,
        only: ['products']
    });
};
</script>

<template>
    <AppLayout 
        :can-login="canLogin" 
        :can-register="canRegister"
        :cart-count="getCartCount"
        :wishlist-count="getWishlistCount"
        :laravel-version="laravelVersion"
        :php-version="phpVersion"
        :products="products"
    >
        <Head title="New Arrivals | SoftNiiq E-commerce" />

        <div class="bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-800 min-h-screen w-full">
            <div class="w-full px-2 xs:px-3 sm:px-4 md:px-6 lg:px-8 xl:px-10 2xl:px-12 py-3 xs:py-4 sm:py-6 md:py-8 lg:py-10">
                
                <!-- New Arrivals Header -->
                <div class="mb-4 xs:mb-6 sm:mb-8 md:mb-10 text-center sm:text-left">
                    <div class="flex flex-col sm:flex-row items-center gap-2 xs:gap-3 mb-2">
                        <div class="flex items-center gap-2 xs:gap-3">
                            <span class="text-3xl xs:text-4xl sm:text-5xl md:text-6xl animate-bounce">🆕</span>
                            <h1 class="text-2xl xs:text-3xl sm:text-4xl md:text-5xl font-extrabold bg-gradient-to-r from-blue-500 via-purple-500 to-pink-500 bg-clip-text text-transparent">
                                New Arrivals
                            </h1>
                        </div>
                        <span class="hidden sm:inline text-gray-300 dark:text-gray-600">|</span>
                        <span class="inline-flex items-center gap-1 xs:gap-2 bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 px-2 xs:px-3 py-0.5 xs:py-1 rounded-full text-[10px] xs:text-xs sm:text-sm font-semibold">
                            <span class="w-1.5 h-1.5 xs:w-2 xs:h-2 bg-blue-500 rounded-full animate-pulse"></span>
                            {{ filteredProducts.length }} new items
                        </span>
                    </div>
                    <p class="text-xs xs:text-sm sm:text-base text-gray-600 dark:text-gray-400 mt-0.5 xs:mt-1">
                        Discover our latest products added this week! 
                        <span class="font-semibold text-blue-500">Be the first to shop!</span>
                    </p>
                </div>

                <!-- Filters Bar -->
                <div class="bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm rounded-xl xs:rounded-2xl shadow-lg border border-gray-200/50 dark:border-gray-700/50 p-2 xs:p-3 sm:p-4 md:p-5 mb-4 xs:mb-6 sm:mb-8 md:mb-10 w-full transition-all duration-300 hover:shadow-xl">
                    <div class="flex flex-col lg:flex-row gap-2 xs:gap-3 sm:gap-4 lg:gap-6 items-stretch lg:items-center justify-between">
                        <div class="flex flex-wrap gap-1.5 xs:gap-2 sm:gap-3">
                            <!-- Category Filter Dropdown -->
                            <div class="relative min-w-[120px] xs:min-w-[140px] sm:min-w-[160px]">
                                <select 
                                    v-model="selectedCategory"
                                    @change="applyFilters"
                                    class="appearance-none w-full px-2 xs:px-3 sm:px-4 py-1.5 xs:py-2 pr-6 xs:pr-8 rounded-lg xs:rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-[10px] xs:text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent cursor-pointer hover:border-blue-300 transition-all duration-300"
                                >
                                    <option value="">📂 All Categories</option>
                                    <option 
                                        v-for="category in categories" 
                                        :key="category.id" 
                                        :value="category.id"
                                        :style="{ paddingLeft: (category.level || 0) * 15 + 'px' }"
                                    >
                                        {{ category.display_name || category.name }}
                                    </option>
                                </select>
                                <div class="absolute right-2 xs:right-3 top-1/2 transform -translate-y-1/2 pointer-events-none text-gray-400">
                                    <svg class="w-3 h-3 xs:w-4 xs:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>
                            
                            <!-- Price Filter -->
                            <div class="relative min-w-[100px] xs:min-w-[110px] sm:min-w-[130px]">
                                <select 
                                    v-model="priceRange"
                                    @change="applyFilters"
                                    class="appearance-none w-full px-2 xs:px-3 sm:px-4 py-1.5 xs:py-2 pr-6 xs:pr-8 rounded-lg xs:rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-[10px] xs:text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent cursor-pointer hover:border-blue-300 transition-all duration-300"
                                >
                                    <option value="all">💰 All</option>
                                    <option value="0-50">BDT 0-50</option>
                                    <option value="50-100">BDT 50-100</option>
                                    <option value="100-200">BDT 100-200</option>
                                    <option value="200-500">BDT 200-500</option>
                                    <option value="500-999999">BDT 500+</option>
                                </select>
                                <div class="absolute right-2 xs:right-3 top-1/2 transform -translate-y-1/2 pointer-events-none text-gray-400">
                                    <svg class="w-3 h-3 xs:w-4 xs:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>
                            
                            <!-- Sort Filter -->
                            <div class="relative min-w-[120px] xs:min-w-[130px] sm:min-w-[140px]">
                                <select 
                                    v-model="sortBy"
                                    @change="applyFilters"
                                    class="appearance-none w-full px-2 xs:px-3 sm:px-4 py-1.5 xs:py-2 pr-6 xs:pr-8 rounded-lg xs:rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-[10px] xs:text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent cursor-pointer hover:border-blue-300 transition-all duration-300"
                                >
                                    <option value="newest">🆕 Newest First</option>
                                    <option value="oldest">📅 Oldest First</option>
                                    <option value="price-low">⬆️ Price Low</option>
                                    <option value="price-high">⬇️ Price High</option>
                                    <option value="name">🔤 A-Z</option>
                                </select>
                                <div class="absolute right-2 xs:right-3 top-1/2 transform -translate-y-1/2 pointer-events-none text-gray-400">
                                    <svg class="w-3 h-3 xs:w-4 xs:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </div>
                            </div>
                            
                            <!-- Search Input -->
                            <div class="relative flex-1 min-w-[120px] sm:min-w-[150px] md:min-w-[180px]">
                                <input 
                                    v-model="searchQuery"
                                    @keyup.enter="applyFilters"
                                    type="text"
                                    placeholder="🔍 Search new arrivals..."
                                    class="w-full px-2 xs:px-3 sm:px-4 py-1.5 xs:py-2 pl-7 xs:pl-8 sm:pl-9 rounded-lg xs:rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-[10px] xs:text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300"
                                />
                                <svg class="absolute left-2 xs:left-3 top-1/2 transform -translate-y-1/2 w-3 h-3 xs:w-3.5 xs:h-3.5 sm:w-4 sm:h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                <button 
                                    @click="applyFilters"
                                    class="absolute right-0.5 xs:right-1 top-1/2 transform -translate-y-1/2 px-2 xs:px-2.5 sm:px-3 py-0.5 xs:py-1 bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white text-[8px] xs:text-[10px] sm:text-xs rounded-lg transition-all duration-300 shadow-md hover:shadow-lg"
                                >
                                    Search
                                </button>
                            </div>
                        </div>
                        
                        <div class="flex gap-1.5 xs:gap-2 sm:gap-3 items-center justify-between lg:justify-end">
                            <div class="text-[8px] xs:text-[10px] sm:text-xs md:text-sm text-gray-600 dark:text-gray-400 bg-gray-100 dark:bg-gray-700/50 px-2 xs:px-3 py-0.5 xs:py-1 rounded-full whitespace-nowrap">
                                Showing <span class="font-bold text-blue-500">{{ filteredProducts.length }}</span>
                            </div>
                            <button 
                                @click="refreshProducts"
                                class="p-1 xs:p-1.5 sm:p-2 text-gray-500 hover:text-blue-500 transition-all duration-300 rounded-full hover:bg-blue-50 dark:hover:bg-blue-900/20 group"
                                title="Refresh products"
                            >
                                <svg class="w-3 h-3 xs:w-3.5 xs:h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 group-hover:rotate-180 transition-transform duration-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- New Arrivals Products Grid -->
                <div v-if="filteredProducts.length > 0" class="grid grid-cols-1 xs:grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6 gap-3 sm:gap-4 md:gap-5 lg:gap-6 xl:gap-7 w-full">
                    <div 
                        v-for="product in filteredProducts" 
                        :key="product.id"
                        class="group relative bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-sm hover:shadow-2xl transition-all duration-500 overflow-hidden border border-gray-100/80 dark:border-gray-700/50 hover:border-blue-200 dark:hover:border-blue-800/50 flex flex-col"
                    >
                        <!-- Product Image -->
                        <div class="relative overflow-hidden bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-700 aspect-square cursor-pointer flex-shrink-0" @click="viewDetails(product)">
                            <img 
                                :src="getProductMainImage(product)" 
                                :alt="product.product_name"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out"
                                loading="lazy"
                                @error="(e) => { e.target.src = 'https://via.placeholder.com/400x400?text=No+Image' }"
                            >
                            
                            <!-- Badge System -->
                            <div class="absolute top-2 sm:top-3 left-2 sm:left-3 flex flex-col gap-1 sm:gap-1.5 z-10">
                                <span class="bg-gradient-to-r from-blue-500 to-purple-500 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm tracking-wide animate-pulse">
                                    🆕 Just Added
                                </span>
                                <span v-if="product.discount_percent > 0" class="bg-gradient-to-r from-red-500 to-red-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm tracking-wide">
                                    🔥 {{ product.discount_percent }}% OFF
                                </span>
                                <span v-if="product.stock_quantity <= 5 && product.stock_quantity > 0" class="bg-gradient-to-r from-amber-500 to-amber-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm animate-pulse tracking-wide">
                                    ⚡ Only {{ product.stock_quantity }} left
                                </span>
                            </div>
                            
                            <!-- Quick Action Buttons -->
                            <div class="absolute top-2 sm:top-3 right-2 sm:right-3 flex flex-col gap-1.5 sm:gap-2 z-10">
                                <button 
                                    @click.stop="addToWishlist(product)"
                                    class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-red-50 dark:hover:bg-red-900/20 hover:scale-110 shadow-lg"
                                    :class="{ 'opacity-100 bg-red-50 dark:bg-red-900/20 scale-110': wishlistItems.some(item => item.id === product.id) }"
                                >
                                    <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5" :fill="wishlistItems.some(item => item.id === product.id) ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24" :class="{ 'text-red-500': wishlistItems.some(item => item.id === product.id), 'text-gray-600 dark:text-gray-300': !wishlistItems.some(item => item.id === product.id) }">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                    </svg>
                                </button>
                                <button 
                                    @click.stop="viewDetails(product)"
                                    class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:scale-110 shadow-lg"
                                >
                                    <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-600 dark:text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>
                            </div>
                            
                            <!-- In Cart Badge -->
                            <div v-if="isInCart(product.id)" class="absolute bottom-2 sm:bottom-3 left-2 sm:left-3 bg-emerald-500/95 backdrop-blur-sm text-white px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full text-[8px] sm:text-xs font-bold flex items-center gap-1 sm:gap-1.5 shadow-lg z-10">
                                <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-3.5 md:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                </svg>
                                In Cart ({{ getCartQuantity(product.id) }})
                            </div>
                            
                            <!-- Add to Cart Feedback Animation -->
                            <div v-if="addedToCartFeedback[product.id]" class="absolute inset-0 bg-emerald-500/40 flex items-center justify-center animate-pulse z-20 backdrop-blur-[2px]">
                                <div class="bg-white/90 dark:bg-gray-800/90 rounded-full p-3 sm:p-4 shadow-2xl">
                                    <svg class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-emerald-500 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Product Information -->
                        <div class="p-2.5 sm:p-3 md:p-4 lg:p-5 flex flex-col flex-grow">
                            <!-- Added Date -->
                            <div class="flex items-center justify-end mb-1">
                                <span class="text-[8px] sm:text-[10px] font-medium text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/30 px-1.5 sm:px-2.5 py-0.5 rounded-full flex items-center gap-1">
                                    <svg class="w-2 h-2 sm:w-2.5 sm:h-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    {{ getTimeAgo(product.created_at) }}
                                </span>
                            </div>
                            
                            <!-- Product Name -->
                            <h3 class="font-semibold text-gray-900 dark:text-white text-xs sm:text-sm md:text-base leading-tight mb-1 sm:mb-2 line-clamp-2 min-h-[2rem] sm:min-h-[2.5rem] hover:text-blue-600 dark:hover:text-blue-400 transition-colors cursor-pointer" @click="viewDetails(product)">
                                {{ product.product_name }}
                            </h3>
                            
                            <!-- Rating Stars with Count -->
                            <div class="flex items-center gap-1 sm:gap-2 mb-2 sm:mb-3">
                                <div class="flex items-center gap-0.5">
                                    <template v-for="i in 5" :key="i">
                                        <svg v-if="i <= renderStars(product.average_rating || 0).fullStars" class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-3.5 md:h-3.5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                        </svg>
                                        <svg v-else-if="i === renderStars(product.average_rating || 0).fullStars + 1 && renderStars(product.average_rating || 0).hasHalfStar" class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-3.5 md:h-3.5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                        </svg>
                                        <svg v-else class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-3.5 md:h-3.5 text-gray-300 dark:text-gray-600" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                        </svg>
                                    </template>
                                </div>
                                <span class="text-[10px] sm:text-xs font-semibold text-gray-700 dark:text-gray-300">
                                    {{ (product.average_rating || 0).toFixed(1) }}
                                </span>
                                <span class="text-[9px] sm:text-xs text-gray-400 dark:text-gray-500">
                                    ({{ product.total_reviews || 0 }})
                                </span>
                            </div>
                            
                            <!-- Price Section -->
                            <div class="flex items-end justify-between mb-2 sm:mb-3">
                                <div class="flex flex-col">
                                    <div class="flex items-center gap-1 sm:gap-2">
                                        <span class="text-sm sm:text-lg md:text-xl lg:text-2xl font-bold text-blue-600 dark:text-blue-400">
                                            {{ formatPrice(product.final_price || product.price) }}
                                        </span>
                                        <span v-if="product.discount_percent > 0" class="text-[8px] sm:text-xs text-gray-400 line-through">
                                            {{ formatPrice(product.price) }}
                                        </span>
                                    </div>
                                    <span v-if="product.discount_percent > 0" class="text-[8px] sm:text-[10px] text-green-600 dark:text-green-400 font-medium">
                                        Save {{ product.discount_percent }}% 
                                    </span>
                                </div>
                            </div>
                            
                            <!-- Professional Stock Indicator -->
                            <div class="mb-2 sm:mb-3.5">
                                <div class="flex items-center justify-between mb-0.5 sm:mb-1">
                                    <span class="text-[8px] sm:text-[10px] text-gray-500 dark:text-gray-400 font-medium">Availability</span>
                                    <span class="text-[8px] sm:text-[10px] font-bold text-blue-600 dark:text-blue-400">{{ product.stock_quantity || 0 }} units</span>
                                </div>
                                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-1 sm:h-1.5 overflow-hidden">
                                    <div 
                                        class="h-full rounded-full transition-all duration-700 ease-out"
                                        :class="{
                                            'bg-gradient-to-r from-emerald-400 to-emerald-600': (product.stock_quantity / 200) > 0.5,
                                            'bg-gradient-to-r from-amber-400 to-amber-600': (product.stock_quantity / 200) <= 0.5 && (product.stock_quantity / 200) > 0.2,
                                            'bg-gradient-to-r from-red-400 to-red-600': (product.stock_quantity / 200) <= 0.2 && product.stock_quantity > 0,
                                            'bg-gradient-to-r from-gray-400 to-gray-500': product.stock_quantity === 0
                                        }"
                                        :style="{ width: Math.min((product.stock_quantity / 200) * 100, 100) + '%' }"
                                    ></div>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="flex gap-1.5 sm:gap-2 mt-auto">
                                <button 
                                    v-if="!isInCart(product.id)"
                                    @click="addToCart(product)"
                                    :disabled="product.stock_quantity === 0"
                                    class="flex-1 bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-700 hover:to-blue-600 text-white font-medium py-1.5 sm:py-2 md:py-2.5 px-2 sm:px-3 md:px-4 rounded-lg sm:rounded-xl transition-all duration-300 transform hover:scale-[1.02] hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-[10px] sm:text-xs md:text-sm flex items-center justify-center gap-1 sm:gap-2"
                                >
                                    <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                    Add
                                </button>
                                <button 
                                    v-else
                                    @click="addToCart(product)"
                                    :disabled="product.stock_quantity === 0"
                                    class="flex-1 bg-gradient-to-r from-emerald-600 to-emerald-500 hover:from-emerald-700 hover:to-emerald-600 text-white font-medium py-1.5 sm:py-2 md:py-2.5 px-2 sm:px-3 md:px-4 rounded-lg sm:rounded-xl transition-all duration-300 transform hover:scale-[1.02] hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-[10px] sm:text-xs md:text-sm flex items-center justify-center gap-1 sm:gap-2"
                                >
                                    <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                    Added
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- No New Arrivals Found -->
                <div v-else class="text-center py-8 xs:py-12 sm:py-16 md:py-20 lg:py-24">
                    <div class="relative inline-block">
                        <svg class="mx-auto h-16 w-16 xs:h-20 xs:w-20 sm:h-24 sm:w-24 md:h-32 md:w-32 text-gray-300 dark:text-gray-600 mb-3 xs:mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="absolute top-0 right-0 text-2xl xs:text-3xl sm:text-4xl animate-bounce">🔍</span>
                    </div>
                    <h3 class="mt-2 xs:mt-3 sm:mt-4 text-xl xs:text-2xl sm:text-3xl md:text-4xl font-bold text-gray-800 dark:text-white">No New Arrivals</h3>
                    <p class="mt-1 xs:mt-2 text-xs xs:text-sm sm:text-base text-gray-500 dark:text-gray-400">We're adding new products soon. Stay tuned!</p>
                    <button 
                        @click="selectedCategory = ''; priceRange = 'all'; sortBy = 'newest'; searchQuery = ''; applyFilters();" 
                        class="mt-3 xs:mt-4 sm:mt-5 inline-flex items-center gap-1 xs:gap-2 px-4 xs:px-5 sm:px-6 md:px-8 py-1.5 xs:py-2 sm:py-2.5 md:py-3 bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white rounded-lg xs:rounded-xl transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-blue-500/25 text-xs xs:text-sm sm:text-base"
                    >
                        <svg class="w-3 h-3 xs:w-4 xs:h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        Clear All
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

.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

@keyframes pulse {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: 0.7;
    }
}

/* Gradient text */
.bg-gradient-to-r {
    background-size: 200% auto;
    animation: shimmer 3s ease-in-out infinite;
}

@keyframes shimmer {
    0%, 100% {
        background-position: 0% center;
    }
    50% {
        background-position: 100% center;
    }
}

/* Custom scrollbar */
::-webkit-scrollbar {
    width: 4px;
    height: 4px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: linear-gradient(to bottom, #3b82f6, #2563eb);
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(to bottom, #2563eb, #1d4ed8);
}

/* Extra small devices */
@media (max-width: 480px) {
    .xs\:grid-cols-2 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>