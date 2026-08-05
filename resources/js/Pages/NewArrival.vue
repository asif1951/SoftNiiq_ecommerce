<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router, Link, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';

// Get page instance for auth check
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

// Cart and Wishlist state
const cartItems = ref([]);
const wishlistItems = ref([]);
const addedToCartFeedback = ref({});

// Modal state for Order Now
const showModal = ref(false);
const selectedProduct = ref(null);
const selectedVariant = ref(null);
const quantity = ref(1);

// Toast notification
const toastMessage = ref('');
const toastType = ref('success');
const showToastFlag = ref(false);

// Auth check computed
const isLoggedIn = computed(() => {
    return !!page.props.auth?.user;
});

// Show toast notification
const showToast = (message, type = 'success') => {
    toastMessage.value = message;
    toastType.value = type;
    showToastFlag.value = true;

    setTimeout(() => {
        showToastFlag.value = false;
    }, 3000);
};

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
    saveCart(false);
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
const saveCart = (notify = true) => {
    localStorage.setItem('cart', JSON.stringify(cartItems.value));
    if (notify) {
        window.dispatchEvent(new CustomEvent('cart-updated'));
    }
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
        showToast('Sorry, this product is out of stock!', 'error');
        return false;
    }

    addedToCartFeedback.value[product.id] = true;

    const existingItem = cartItems.value.find(item => item.id === product.id);
    if (existingItem) {
        if (existingItem.quantity < currentStock) {
            existingItem.quantity += 1;
            existingItem.stock = currentStock;
            showToast(`${product.product_name} quantity updated!`, 'success');
        } else {
            showToast(`Sorry, only ${currentStock} items available in stock.`, 'error');
            addedToCartFeedback.value[product.id] = false;
            return false;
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
        showToast(`✨ ${product.product_name} added to cart!`, 'success');
    }

    saveCart();

    setTimeout(() => {
        addedToCartFeedback.value[product.id] = false;
    }, 600);

    updateCartCount();
    return true;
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
        showToast(`❤️ ${product.product_name} added to wishlist!`, 'info');
    } else {
        showToast(`Already in wishlist!`, 'info');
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
    }
}, { deep: true });

onMounted(() => {
    loadStoredData();
    updateFavicon(); // Update favicon on mount
    window.addEventListener('storage', handleStorageChange);
    window.addEventListener('cart-updated', handleCustomEvent);
    window.addEventListener('wishlist-updated', handleCustomEvent);
    window.addEventListener('cart-count-updated', handleCustomEvent);
    window.addEventListener('wishlist-count-updated', handleCustomEvent);
    window.addEventListener('products-updated', () => {
        updateCartWithLatestStock();
    });
});

// Watch for logo changes
watch(storeLogo, () => {
    updateFavicon();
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

// Modal functions for Order Now
const openOrderModal = (product) => {
    selectedProduct.value = product;
    if (product.variants && product.variants.length > 0) {
        selectedVariant.value = product.variants[0];
    } else {
        selectedVariant.value = null;
    }
    quantity.value = 1;
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    selectedProduct.value = null;
    selectedVariant.value = null;
    quantity.value = 1;
};

const getVariantStock = () => {
    if (selectedVariant.value && selectedVariant.value.stock_quantity !== undefined) {
        return selectedVariant.value.stock_quantity;
    }
    return selectedProduct.value ? (selectedProduct.value.stock_quantity || 0) : 0;
};

const getVariantPrice = () => {
    if (selectedVariant.value && selectedVariant.value.price) {
        return selectedVariant.value.price;
    }
    return selectedProduct.value ? (selectedProduct.value.final_price || selectedProduct.value.price) : 0;
};

const getVariantSize = () => {
    if (selectedVariant.value && selectedVariant.value.size) {
        return selectedVariant.value.size;
    }
    return 'N/A';
};

const getVariantColor = () => {
    if (selectedVariant.value && selectedVariant.value.color) {
        return selectedVariant.value.color;
    }
    return 'N/A';
};

const selectVariant = (variant) => {
    selectedVariant.value = variant;
};

const isVariantSelected = (variant) => {
    return selectedVariant.value === variant;
};

// Updated proceedToCheckout with authentication check
const proceedToCheckout = () => {
    // Check if user is logged in
    if (!isLoggedIn.value) {
        // Close the modal
        closeModal();
        // Show toast message
        showToast('Please login to proceed with checkout', 'info');
        // Redirect to login page
        router.get('/login');
        return;
    }

    // User is logged in, proceed with checkout
    if (selectedProduct.value) {
        // Create a product object with the selected variant quantity
        const productToAdd = {
            ...selectedProduct.value,
            quantity: quantity.value
        };

        // Add to cart with the selected quantity
        const added = addToCart(selectedProduct.value);

        if (added) {
            // Close modal and navigate to checkout
            closeModal();
            router.get('/checkout');
        }
    } else {
        closeModal();
        router.get('/checkout');
    }
};

const increaseQuantity = () => {
    const maxStock = getVariantStock();
    if (quantity.value < maxStock) {
        quantity.value++;
    } else {
        showToast('Maximum stock limit reached!', 'error');
    }
};

const decreaseQuantity = () => {
    if (quantity.value > 1) {
        quantity.value--;
    }
};
</script>

<template>
    <AppLayout :can-login="canLogin" :can-register="canRegister" :cart-count="getCartCount"
        :wishlist-count="getWishlistCount" :laravel-version="laravelVersion" :php-version="phpVersion"
        :products="products">

        <Head :title="'New Arrivals | ' + storeName" />

        <div class="bg-gray-50 dark:bg-gray-900 min-h-screen w-full">
            <div class="w-full px-3 sm:px-4 md:px-6 lg:px-8 xl:px-10 2xl:px-12 py-4 sm:py-6 md:py-8 lg:py-10">

                <!-- New Arrivals Header -->
                <div class="mb-6 sm:mb-8 md:mb-10">
                    <div class="flex flex-col sm:flex-row items-center gap-2 sm:gap-3 mb-2">
                        <div class="flex items-center gap-2 sm:gap-3">
                            <span class="text-3xl sm:text-4xl md:text-5xl animate-bounce">🆕</span>
                            <h1
                                class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-extrabold bg-gradient-to-r from-blue-500 via-purple-500 to-pink-500 bg-clip-text text-transparent">
                                New Arrivals
                            </h1>
                        </div>
                        <span class="hidden sm:inline text-gray-300 dark:text-gray-600">|</span>
                        <span
                            class="inline-flex items-center gap-1 sm:gap-2 bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 px-2 sm:px-3 py-0.5 sm:py-1 rounded-full text-xs sm:text-sm font-semibold">
                            <span class="w-1.5 h-1.5 sm:w-2 sm:h-2 bg-blue-500 rounded-full animate-pulse"></span>
                            {{ filteredProducts.length }} new items
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm md:text-base text-gray-600 dark:text-gray-400 mt-1">
                        Discover our latest products added this week!
                        <span class="font-semibold text-blue-500">Be the first to shop!</span>
                    </p>
                </div>

                <!-- Filters Bar -->
                <div
                    class="bg-white dark:bg-gray-800 rounded-xl shadow-md p-3 sm:p-4 md:p-5 mb-6 sm:mb-8 md:mb-10 w-full">
                    <div
                        class="flex flex-col lg:flex-row gap-3 sm:gap-4 lg:gap-6 items-stretch lg:items-center justify-between">
                        <div class="flex flex-wrap gap-2 sm:gap-3 items-center">
                            <select v-model="selectedCategory" @change="applyFilters"
                                class="px-2 sm:px-3 md:px-4 py-1.5 sm:py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 cursor-pointer">
                                <option value="">All Categories</option>
                                <option v-for="category in categories" :key="category.id" :value="category.id"
                                    :style="{ paddingLeft: (category.level || 0) * 15 + 'px' }">
                                    {{ category.display_name || category.name }}
                                </option>
                            </select>

                            <select v-model="priceRange" @change="applyFilters"
                                class="px-2 sm:px-3 md:px-4 py-1.5 sm:py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 cursor-pointer">
                                <option value="all">All Prices</option>
                                <option value="0-50">BDT 0 - 50</option>
                                <option value="50-100">BDT 50 - 100</option>
                                <option value="100-200">BDT 100 - 200</option>
                                <option value="200-500">BDT 200 - 500</option>
                                <option value="500-999999">BDT 500+</option>
                            </select>

                            <select v-model="sortBy" @change="applyFilters"
                                class="px-2 sm:px-3 md:px-4 py-1.5 sm:py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 cursor-pointer">
                                <option value="newest">Newest First</option>
                                <option value="oldest">Oldest First</option>
                                <option value="price-low">Price: Low to High</option>
                                <option value="price-high">Price: High to Low</option>
                                <option value="name">Name A-Z</option>
                            </select>

                            <div class="relative">
                                <input v-model="searchQuery" @keyup.enter="applyFilters" type="text"
                                    placeholder="Search new arrivals..."
                                    class="px-2 sm:px-3 md:px-4 py-1.5 sm:py-2 pl-7 sm:pl-8 md:pl-10 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white text-xs sm:text-sm focus:ring-2 focus:ring-blue-500 w-full min-w-[150px] sm:min-w-[200px] md:w-auto" />
                                <svg class="absolute left-2 sm:left-3 md:left-3.5 top-1/2 transform -translate-y-1/2 w-3.5 h-3.5 sm:w-4 sm:h-4 text-gray-400 pointer-events-none"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>

                            <!-- Clear Filters Button -->
                            <button
                                @click="selectedCategory = ''; priceRange = 'all'; sortBy = 'newest'; searchQuery = ''; applyFilters();"
                                class="px-3 sm:px-4 py-1.5 sm:py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg transition-colors duration-300 text-xs sm:text-sm font-medium whitespace-nowrap flex items-center gap-1.5"
                                title="Clear all filters">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span class="hidden xs:inline">Clear</span>
                            </button>
                        </div>

                        <div class="flex gap-2 sm:gap-3 items-center justify-between lg:justify-end">
                            <div class="text-xs sm:text-sm text-gray-600 dark:text-gray-400">
                                Showing <span class="font-semibold text-blue-600 dark:text-blue-400">{{
                                    filteredProducts.length }}</span> products
                            </div>
                            <button @click="refreshProducts"
                                class="p-1.5 sm:p-2 text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors rounded-full hover:bg-blue-50 dark:hover:bg-blue-900/20"
                                title="Refresh products">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- New Arrivals Products Grid - 5 per row -->
                <div v-if="filteredProducts.length > 0"
                    class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-5 2xl:grid-cols-5 gap-4 sm:gap-5 md:gap-6 w-full">
                    <div v-for="product in filteredProducts" :key="product.id"
                        class="group relative bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-sm hover:shadow-2xl transition-all duration-500 overflow-hidden border border-gray-100/80 dark:border-gray-700/50 hover:border-blue-200 dark:hover:border-blue-800/50 flex flex-col">
                        <!-- Product Image -->
                        <div class="relative overflow-hidden bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-700 aspect-square cursor-pointer flex-shrink-0"
                            @click="viewDetails(product)">
                            <img :src="getProductMainImage(product)" :alt="product.product_name"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out"
                                loading="lazy"
                                @error="(e) => { e.target.src = 'https://via.placeholder.com/400x400?text=No+Image' }">

                            <!-- Badges -->
                            <div class="absolute top-2 sm:top-3 left-2 sm:left-3 flex flex-col gap-1 sm:gap-1.5 z-10">
                                <span
                                    class="bg-gradient-to-r from-blue-500 to-purple-500 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm tracking-wide">
                                    🆕 Just Added
                                </span>
                                <span v-if="product.discount_percent > 0"
                                    class="bg-gradient-to-r from-red-500 to-red-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm tracking-wide">
                                    🔥 {{ product.discount_percent }}% OFF
                                </span>
                                <span v-if="product.stock_quantity <= 5 && product.stock_quantity > 0"
                                    class="bg-gradient-to-r from-amber-500 to-amber-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm animate-pulse tracking-wide">
                                    ⚡ Only {{ product.stock_quantity }} left
                                </span>
                            </div>

                            <!-- Quick Action Buttons -->
                            <div class="absolute top-2 sm:top-3 right-2 sm:right-3 flex flex-col gap-1.5 sm:gap-2 z-10">
                                <button @click.stop="addToWishlist(product)"
                                    class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-red-50 dark:hover:bg-red-900/20 hover:scale-110 shadow-lg"
                                    :class="{ 'opacity-100 bg-red-50 dark:bg-red-900/20 scale-110': wishlistItems.some(item => item.id === product.id) }">
                                    <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5"
                                        :fill="wishlistItems.some(item => item.id === product.id) ? 'currentColor' : 'none'"
                                        stroke="currentColor" viewBox="0 0 24 24"
                                        :class="{ 'text-red-500': wishlistItems.some(item => item.id === product.id), 'text-gray-600 dark:text-gray-300': !wishlistItems.some(item => item.id === product.id) }">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                    </svg>
                                </button>
                                <button @click.stop="viewDetails(product)"
                                    class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:scale-110 shadow-lg">
                                    <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-600 dark:text-gray-300"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>
                            </div>

                            <!-- In Cart Badge -->
                            <div v-if="isInCart(product.id)"
                                class="absolute bottom-2 sm:bottom-3 left-2 sm:left-3 bg-emerald-500/95 backdrop-blur-sm text-white px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full text-[8px] sm:text-xs font-bold flex items-center gap-1 sm:gap-1.5 shadow-lg z-10">
                                <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-3.5 md:h-3.5" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                In Cart ({{ getCartQuantity(product.id) }})
                            </div>

                            <!-- Add to Cart Feedback Animation -->
                            <div v-if="addedToCartFeedback[product.id]"
                                class="absolute inset-0 bg-emerald-500/40 flex items-center justify-center animate-pulse z-20 backdrop-blur-[2px]">
                                <div class="bg-white/90 dark:bg-gray-800/90 rounded-full p-3 sm:p-4 shadow-2xl">
                                    <svg class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-emerald-500 animate-bounce"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                            d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                            </div>
                        </div>

                        <!-- Product Information -->
                        <div class="p-2.5 sm:p-3 md:p-4 lg:p-5 flex flex-col flex-grow">
                            <!-- Added Date -->
                            <div class="flex items-center justify-end mb-1">
                                <span
                                    class="text-[8px] sm:text-[10px] font-medium text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/30 px-1.5 sm:px-2.5 py-0.5 rounded-full flex items-center gap-1">
                                    <svg class="w-2 h-2 sm:w-2.5 sm:h-2.5" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    {{ getTimeAgo(product.created_at) }}
                                </span>
                            </div>

                            <!-- Product Name -->
                            <h3 class="font-semibold text-gray-900 dark:text-white text-xs sm:text-sm md:text-base leading-tight mb-1 sm:mb-2 line-clamp-2 min-h-[2rem] sm:min-h-[2.5rem] hover:text-blue-600 dark:hover:text-blue-400 transition-colors cursor-pointer"
                                @click="viewDetails(product)">
                                {{ product.product_name }}
                            </h3>

                            <!-- Rating -->
                            <div class="flex items-center gap-1 sm:gap-2 mb-2 sm:mb-3">
                                <div class="flex items-center gap-0.5">
                                    <template v-for="i in 5" :key="i">
                                        <svg v-if="i <= renderStars(product.average_rating || 0).fullStars"
                                            class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-3.5 md:h-3.5 text-yellow-400"
                                            fill="currentColor" viewBox="0 0 20 20">
                                            <path
                                                d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                        </svg>
                                        <svg v-else-if="i === renderStars(product.average_rating || 0).fullStars + 1 && renderStars(product.average_rating || 0).hasHalfStar"
                                            class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-3.5 md:h-3.5 text-yellow-400"
                                            fill="currentColor" viewBox="0 0 20 20">
                                            <path
                                                d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                        </svg>
                                        <svg v-else
                                            class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-3.5 md:h-3.5 text-gray-300 dark:text-gray-600"
                                            fill="currentColor" viewBox="0 0 20 20">
                                            <path
                                                d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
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

                            <!-- Price -->
                            <div class="flex items-end justify-between mb-2 sm:mb-3">
                                <div class="flex flex-col">
                                    <div class="flex items-center gap-1 sm:gap-2">
                                        <span
                                            class="text-sm sm:text-lg md:text-xl lg:text-2xl font-bold text-blue-600 dark:text-blue-400">
                                            {{ formatPrice(product.final_price || product.price) }}
                                        </span>
                                        <span v-if="product.discount_percent > 0"
                                            class="text-[8px] sm:text-xs text-gray-400 line-through">
                                            {{ formatPrice(product.price) }}
                                        </span>
                                    </div>
                                    <span v-if="product.discount_percent > 0"
                                        class="text-[8px] sm:text-[10px] text-green-600 dark:text-green-400 font-medium">
                                        Save {{ product.discount_percent }}%
                                    </span>
                                </div>
                            </div>

                            <!-- Action Buttons - Order Now with Cart Icon -->
                            <div class="flex gap-2 mt-auto">
                                <button @click="openOrderModal(product)" :disabled="product.stock_quantity === 0"
                                    class="order-now-btn flex-1 relative bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 dark:from-purple-500 dark:to-indigo-500 dark:hover:from-purple-600 dark:hover:to-indigo-600 text-white font-bold py-2.5 sm:py-3 px-2 sm:px-3 md:px-4 rounded-lg transition-all duration-500 transform hover:scale-[1.02] hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-[10px] sm:text-sm md:text-base flex items-center justify-center gap-1 sm:gap-2 overflow-hidden group/order">
                                    <!-- Gradient Slide Background -->
                                    <span
                                        class="absolute inset-0 bg-gradient-to-r from-cyan-400 via-blue-500 to-purple-600 transform -translate-x-full group-hover/order:translate-x-0 transition-transform duration-700 ease-in-out"></span>

                                    <!-- Button Content -->
                                    <span
                                        class="relative z-10 flex items-center gap-1 sm:gap-2 text-white transition-colors duration-300">
                                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-5" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                        </svg>
                                        <span class="text-[10px] sm:text-xs md:text-sm">Order</span>
                                    </span>
                                </button>

                                <!-- Add to Cart Icon Button -->
                                <button @click="addToCart(product)" :disabled="product.stock_quantity === 0"
                                    class="relative bg-blue-600 hover:bg-gradient-to-r hover:from-green-500 hover:to-emerald-500 dark:bg-blue-500 dark:hover:bg-gradient-to-r dark:hover:from-green-500 dark:hover:to-emerald-500 text-white p-2 sm:p-2.5 md:p-3 rounded-lg transition-all duration-300 transform hover:scale-110 hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none flex items-center justify-center min-w-[38px] sm:min-w-[44px] md:min-w-[48px] group/cart"
                                    title="Add to Cart">
                                    <!-- Cart Icon -->
                                    <svg v-if="!isInCart(product.id)" class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>

                                    <!-- Checkmark when in cart -->
                                    <svg v-else class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-white" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                            d="M5 13l4 4L19 7" />
                                    </svg>

                                    <!-- Added badge ring -->
                                    <span v-if="isInCart(product.id)"
                                        class="absolute -top-1 -right-1 w-3 h-3 bg-emerald-500 rounded-full border-2 border-white dark:border-gray-800 animate-pulse"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- No New Arrivals Found -->
                <div v-else class="text-center py-12 sm:py-16 md:py-20 lg:py-24">
                    <svg class="mx-auto h-16 w-16 sm:h-20 sm:w-20 md:h-24 md:w-24 lg:h-32 lg:w-32 text-gray-400 mb-3 sm:mb-4 md:mb-5"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <h3
                        class="mt-2 sm:mt-3 md:mt-4 text-base sm:text-lg md:text-xl lg:text-2xl font-medium text-gray-900 dark:text-white">
                        No New Arrivals</h3>
                    <p class="mt-1 sm:mt-2 text-xs sm:text-sm md:text-base text-gray-500 dark:text-gray-400">We're
                        adding new products
                        soon. Stay tuned!</p>
                    <button
                        @click="selectedCategory = ''; priceRange = 'all'; sortBy = 'newest'; searchQuery = ''; applyFilters();"
                        class="mt-3 sm:mt-4 md:mt-5 px-4 sm:px-5 md:px-6 py-1.5 sm:py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-xs sm:text-sm md:text-base">
                        Clear All
                    </button>
                </div>
            </div>
        </div>

        <!-- Order Now Modal -->
        <div v-if="showModal"
            class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm animate-fadeIn">
            <div
                class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-2xl w-full p-5 animate-slideUp max-h-[80vh] overflow-y-auto">
                <!-- Modal Header -->
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white">Choose Variant</h3>
                    <button @click="closeModal"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Product Info -->
                <div v-if="selectedProduct" class="mb-3">
                    <div class="flex items-center gap-3 mb-3">
                        <img :src="getProductMainImage(selectedProduct)" alt="Product"
                            class="w-16 h-16 rounded-lg object-cover">
                        <div class="flex-1 min-w-0">
                            <h4 class="font-semibold text-gray-900 dark:text-white text-base line-clamp-1">{{
                                selectedProduct.product_name }}</h4>
                            <p class="text-lg font-bold text-blue-600 dark:text-blue-400">{{
                                formatPrice(getVariantPrice()) }}
                            </p>
                        </div>
                    </div>

                    <!-- Product Details -->
                    <div class="grid grid-cols-2 gap-2 mb-3">
                        <div
                            class="flex items-center justify-between px-3 py-1.5 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Brand</span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">{{
                                selectedProduct.brandInfo?.name
                                || 'No Brand' }}</span>
                        </div>

                        <div
                            class="grid grid-cols-1 md:grid-cols-2 justify-between px-3 py-1.5 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Availability</span>
                            <span
                                :class="getVariantStock() > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'"
                                class="text-sm font-medium">
                                {{ getVariantStock() > 0 ? 'In Stock' : 'Out of Stock' }}
                            </span>
                        </div>

                        <div
                            class="flex items-center justify-between px-3 py-1.5 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Size</span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">{{ getVariantSize()
                            }}</span>
                        </div>

                        <div
                            class="flex items-center justify-between px-3 py-1.5 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Color</span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">{{ getVariantColor()
                            }}</span>
                        </div>
                    </div>

                    <!-- Variant Selection -->
                    <div v-if="selectedProduct.variants && selectedProduct.variants.length > 0" class="mb-3">
                        <div class="mb-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Select
                                Color</label>
                            <div class="flex flex-wrap gap-2">
                                <button v-for="variant in selectedProduct.variants" :key="variant.id || variant"
                                    @click="selectVariant(variant)"
                                    class="px-3 py-1.5 rounded-lg border-2 text-sm font-medium transition-all duration-300 transform hover:scale-105"
                                    :class="[
                                        isVariantSelected(variant)
                                            ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 shadow-md'
                                            : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:border-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20'
                                    ]">
                                    <span class="flex items-center gap-2">
                                        <span
                                            class="w-4 h-4 rounded-full border border-gray-300 dark:border-gray-600 inline-block"
                                            :style="{ backgroundColor: variant.color ? variant.color.toLowerCase() : '#cccccc' }"></span>
                                        {{ variant.color || 'Default' }}
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Select
                                Size</label>
                            <div class="flex flex-wrap gap-2">
                                <button v-for="variant in selectedProduct.variants" :key="variant.id || variant"
                                    @click="selectVariant(variant)"
                                    class="px-3 py-1.5 rounded-lg border-2 text-sm font-medium transition-all duration-300 transform hover:scale-105 min-w-[44px] text-center"
                                    :class="[
                                        isVariantSelected(variant)
                                            ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 shadow-md'
                                            : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:border-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20'
                                    ]">
                                    {{ variant.size || 'N/A' }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Quantity -->
                    <div
                        class="flex items-center justify-between px-3 py-2 bg-gray-50 dark:bg-gray-700/50 rounded-lg mb-3">
                        <span class="text-sm text-gray-600 dark:text-gray-400">Quantity</span>
                        <div class="flex items-center gap-2">
                            <button @click="decreaseQuantity" :disabled="quantity <= 1"
                                class="w-8 h-8 flex items-center justify-center bg-white dark:bg-gray-600 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-500 disabled:opacity-50 disabled:cursor-not-allowed transition-colors border border-gray-300 dark:border-gray-500">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M20 12H4" />
                                </svg>
                            </button>
                            <span class="w-8 text-center font-semibold text-gray-900 dark:text-white text-base">{{
                                quantity
                            }}</span>
                            <button @click="increaseQuantity" :disabled="quantity >= getVariantStock()"
                                class="w-8 h-8 flex items-center justify-center bg-white dark:bg-gray-600 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-500 disabled:opacity-50 disabled:cursor-not-allowed transition-colors border border-gray-300 dark:border-gray-500">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Total Price -->
                <div class="border-t border-gray-200 dark:border-gray-700 pt-2 mb-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Total</span>
                        <span class="text-xl font-bold text-blue-600 dark:text-blue-400">
                            {{ formatPrice(getVariantPrice() * quantity) }}
                        </span>
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="flex gap-2">
                    <button @click="closeModal"
                        class="flex-1 relative bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-200 font-semibold rounded-lg transition-all duration-500 transform hover:scale-[1.02] hover:shadow-lg text-sm px-4 py-2 overflow-hidden group/cancel">
                        <span
                            class="absolute inset-0 bg-gradient-to-r from-red-400 via-red-500 to-red-600 transform -translate-x-full group-hover/cancel:translate-x-0 transition-transform duration-700 ease-in-out"></span>
                        <span
                            class="relative z-10 flex items-center justify-center gap-2 transition-colors duration-300 group-hover/cancel:text-white">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            Cancel
                        </span>
                    </button>

                    <button @click="proceedToCheckout" :disabled="getVariantStock() === 0"
                        class="flex-1 relative bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition-all duration-500 transform hover:scale-[1.02] hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-sm px-4 py-2 flex items-center justify-center gap-2 overflow-hidden group/buy">
                        <span
                            class="absolute inset-0 bg-gradient-to-r from-green-400 via-emerald-500 to-teal-600 transform -translate-x-full group-hover/buy:translate-x-0 transition-transform duration-700 ease-in-out"></span>
                        <span
                            class="relative z-10 flex items-center justify-center gap-2 transition-colors duration-300">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 9l3 3m0 0l-3 3m3-3H8m13 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Buy Now
                        </span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Toast Notification -->
        <div v-if="showToastFlag" class="fixed bottom-4 right-4 z-[9999] animate-slideUp" :class="{
            'bg-gradient-to-r from-emerald-500 to-emerald-600': toastType === 'success',
            'bg-gradient-to-r from-red-500 to-red-600': toastType === 'error',
            'bg-gradient-to-r from-blue-500 to-blue-600': toastType === 'info'
        }">
            <div
                class="flex items-center gap-3 px-4 py-3 rounded-xl shadow-2xl text-white max-w-sm border border-white/10">
                <div class="flex-shrink-0">
                    <svg v-if="toastType === 'success'" class="w-5 h-5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <svg v-else-if="toastType === 'error'" class="w-5 h-5" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="text-sm font-medium flex-1">{{ toastMessage }}</span>
                <button @click="showToastFlag = false"
                    class="text-white/70 hover:text-white transition-colors flex-shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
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

    0%,
    100% {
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

    0%,
    100% {
        opacity: 1;
    }

    50% {
        opacity: 0.7;
    }
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(20px) scale(0.95);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.animate-slideUp {
    animation: slideUp 0.3s ease-out forwards;
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }

    to {
        opacity: 1;
    }
}

.animate-fadeIn {
    animation: fadeIn 0.3s ease-out forwards;
}

/* Gradient text */
.bg-gradient-to-r {
    background-size: 200% auto;
    animation: shimmer 3s ease-in-out infinite;
}

@keyframes shimmer {

    0%,
    100% {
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