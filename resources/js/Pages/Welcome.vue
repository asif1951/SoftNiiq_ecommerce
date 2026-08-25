<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';

// Get page instance for auth check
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
    flashSaleProducts: {
        type: Array,
        default: () => []
    },
    flashSalePagination: {
        type: Object,
        default: null
    },
    topProducts: {
        type: Array,
        default: () => []
    },
    newArrivalPagination: {
        type: Object,
        default: null
    },
    bestSellerProducts: {
        type: Array,
        default: () => []
    },
    bestSellerPagination: {
        type: Object,
        default: null
    },
    regularProducts: {
        type: Array,
        default: () => []
    },
    featuredPagination: {
        type: Object,
        default: null
    },
    pagination: {
        type: Object,
        default: null
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            category: '',
            price_range: 'all',
            sort_by: 'newest'
        })
    },
    // ✅ যোগ করুন: heroSliders এবং sliderSettings props
    heroSliders: {
        type: Array,
        default: () => []
    },
    sliderSettings: {
        type: Object,
        default: () => ({
            auto_play_enabled: true,
            auto_play_interval: 4000
        })
    }
});

// Toast notification
const toastMessage = ref('');
const toastType = ref('success');
const showToastFlag = ref(false);

// Cart and Wishlist state
const cartItems = ref([]);
const wishlistItems = ref([]);
const compareItems = ref([]);
const addedToCartFeedback = ref({});

// Modal state
const showModal = ref(false);
const selectedProduct = ref(null);
const selectedVariant = ref(null);
const quantity = ref(1);

// Auth check computed
const isLoggedIn = computed(() => {
    return !!page.props.auth?.user;
});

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

// Show toast notification
const showToast = (message, type = 'success') => {
    toastMessage.value = message;
    toastType.value = type;
    showToastFlag.value = true;

    setTimeout(() => {
        showToastFlag.value = false;
    }, 3000);
};

// Load data from localStorage
const loadStoredData = () => {
    const storedCart = localStorage.getItem('cart');
    const storedWishlist = localStorage.getItem('wishlist');
    const storedCompare = localStorage.getItem('compare');
    if (storedCart) {
        cartItems.value = JSON.parse(storedCart);
        updateCartWithLatestStock();
    }
    if (storedWishlist) wishlistItems.value = JSON.parse(storedWishlist);
    if (storedCompare) compareItems.value = JSON.parse(storedCompare);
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

const saveCompare = () => {
    localStorage.setItem('compare', JSON.stringify(compareItems.value));
    window.dispatchEvent(new CustomEvent('compare-updated'));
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

// Cart functions with smooth feedback
const addToCart = (product, variant = null) => {
    const currentStock = getProductStock(product.id);

    if (currentStock === 0) {
        showToast('Sorry, this product is out of stock!', 'error');
        return;
    }

    addedToCartFeedback.value[product.id] = true;

    // Get color and size from variant or product
    const color = variant?.color || product.color || null;
    const size = variant?.size || product.size || null;

    // 🔥 Debug logs
    console.log('🛒 ADD TO CART - Product:', product.product_name);
    console.log('🛒 ADD TO CART - Variant:', variant);
    console.log('🛒 ADD TO CART - Color:', color);
    console.log('🛒 ADD TO CART - Size:', size);

    const existingItem = cartItems.value.find(item =>
        item.id === product.id &&
        item.variant_id === (variant?.id || null)
    );

    if (existingItem) {
        if (existingItem.quantity < currentStock) {
            existingItem.quantity += 1;
            existingItem.stock = currentStock;
            // Update color and size if they changed
            if (color) existingItem.color = color;
            if (size) existingItem.size = size;

            showToast(
                `${product.product_name} quantity updated!`,
                'success'
            );
        } else {
            showToast(
                `Sorry, only ${currentStock} items available in stock.`,
                'error'
            );

            addedToCartFeedback.value[product.id] = false;
            return;
        }
    } else {
        const newItem = {
            id: product.id,
            product_name: product.product_name,
            price: variant?.price ?? product.final_price ?? product.price,
            main_image: product.main_image,

            // Selected variant
            variant_id: variant?.id || null,
            color: color,  // color from variant
            size: size,    // size from variant

            quantity: 1,
            stock: currentStock
        };
        
        console.log('🛒 ADD TO CART - New Item:', newItem);
        
        cartItems.value.push(newItem);

        showToast(
            `✨ ${product.product_name} added to cart!`,
            'success'
        );
    }

    saveCart();

    setTimeout(() => {
        addedToCartFeedback.value[product.id] = false;
    }, 600);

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
        wishlistItems.value.push({
            id: product.id,
            product_name: product.product_name,
            price: product.final_price || product.price,
            main_image: product.main_image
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

// Compare functions
const addToCompare = (product) => {
    const exists = compareItems.value.some(item => item.id === product.id);
    if (!exists) {
        if (compareItems.value.length >= 4) {
            showToast('You can compare up to 4 products only!', 'error');
            return;
        }

        const brandName = product.brandInfo?.name ||
                         product.brand_name ||
                         (typeof product.brand === 'string' ? product.brand : 'No Brand');

        compareItems.value.push({
            id: product.id,
            product_name: product.product_name,
            price: product.final_price || product.price,
            original_price: product.price,
            main_image: product.main_image,
            discount_percent: product.discount_percent || 0,
            brand: brandName,
            brand_id: typeof product.brand === 'number' ? product.brand : null,
            brand_name: brandName,
            category_name: product.categoryInfo?.name || product.category_name || 'Uncategorized',
            stock_quantity: product.stock_quantity || 0,
            average_rating: product.average_rating || 0,
            total_reviews: product.total_reviews || 0,
            description: product.description || ''
        });
        saveCompare();
        showToast(`📊 ${product.product_name} added to compare!`, 'info');
    } else {
        showToast(`Already in compare list!`, 'info');
    }
};

const removeFromCompare = (productId) => {
    compareItems.value = compareItems.value.filter(item => item.id !== productId);
    saveCompare();
    showToast('Product removed from compare list', 'info');
};

const getCompareCount = computed(() => {
    return compareItems.value.length;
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

const removeFromCompareSync = (productId) => {
    compareItems.value = compareItems.value.filter(item => item.id !== productId);
    saveCompare();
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
    if (e.key === 'cart' || e.key === 'wishlist' || e.key === 'compare' || e.key === null) {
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

// =============================================
// FILTER STATE - using props from backend
// =============================================
const searchQuery = ref(props.filters?.search || '');
const selectedCategory = ref(props.filters?.category || '');
const priceRange = ref(props.filters?.price_range || 'all');
const sortBy = ref(props.filters?.sort_by || 'newest');

// Debounce timer for search
let searchTimeout = null;

// Apply filters - backend driven
const applyFilters = () => {
    // Clear any pending timeout
    if (searchTimeout) {
        clearTimeout(searchTimeout);
        searchTimeout = null;
    }
    
    // Use debounce for search to avoid too many requests
    searchTimeout = setTimeout(() => {
        router.get('/', {
            search: searchQuery.value,
            category: selectedCategory.value,
            price_range: priceRange.value,
            sort_by: sortBy.value,
            flash_sale_page: 1,
            new_arrival_page: 1,
            best_seller_page: 1,
            featured_page: 1
        }, {
            preserveScroll: true,
            preserveState: true,
            only: ['products', 'flashSaleProducts', 'flashSalePagination', 'topProducts', 'newArrivalPagination', 'bestSellerProducts', 'bestSellerPagination', 'regularProducts', 'featuredPagination', 'filters']
        });
    }, 300);
};

// Watch for filter changes
watch([searchQuery, selectedCategory, priceRange, sortBy], () => {
    applyFilters();
});

// Categories
const categories = computed(() => {
    return props.categories || [];
});

// =============================================
// Filtered products for each section (using backend filtered data)
// =============================================

// Flash Sale Products (already filtered by backend)
const filteredFlashSaleProducts = computed(() => {
    return props.flashSaleProducts || [];
});

// New Arrival Products (already filtered by backend)
const filteredNewArrivalProducts = computed(() => {
    return props.topProducts || [];
});

// Best Seller Products (already filtered by backend)
const filteredBestSellerProducts = computed(() => {
    return props.bestSellerProducts || [];
});

// Featured Products (already filtered by backend)
const filteredFeaturedProducts = computed(() => {
    return props.regularProducts || [];
});

// All products (already filtered by backend)
const allProducts = computed(() => {
    return props.products || [];
});

// =============================================
// Backend Pagination Functions
// =============================================

// Flash Sale Pagination
const goToFlashSalePage = (page) => {
    if (page < 1 || page > (props.flashSalePagination?.last_page || 1)) return;
    router.get('/', {
        search: searchQuery.value,
        category: selectedCategory.value,
        price_range: priceRange.value,
        sort_by: sortBy.value,
        flash_sale_page: page,
        new_arrival_page: props.newArrivalPagination?.current_page || 1,
        best_seller_page: props.bestSellerPagination?.current_page || 1,
        featured_page: props.featuredPagination?.current_page || 1
    }, {
        preserveScroll: true,
        preserveState: false,
        only: ['flashSaleProducts', 'flashSalePagination']
    });
};

// New Arrival Pagination
const goToNewArrivalPage = (page) => {
    if (page < 1 || page > (props.newArrivalPagination?.last_page || 1)) return;
    router.get('/', {
        search: searchQuery.value,
        category: selectedCategory.value,
        price_range: priceRange.value,
        sort_by: sortBy.value,
        flash_sale_page: props.flashSalePagination?.current_page || 1,
        new_arrival_page: page,
        best_seller_page: props.bestSellerPagination?.current_page || 1,
        featured_page: props.featuredPagination?.current_page || 1
    }, {
        preserveScroll: true,
        preserveState: false,
        only: ['topProducts', 'newArrivalPagination']
    });
};

// Best Seller Pagination
const goToBestSellerPage = (page) => {
    if (page < 1 || page > (props.bestSellerPagination?.last_page || 1)) return;
    router.get('/', {
        search: searchQuery.value,
        category: selectedCategory.value,
        price_range: priceRange.value,
        sort_by: sortBy.value,
        flash_sale_page: props.flashSalePagination?.current_page || 1,
        new_arrival_page: props.newArrivalPagination?.current_page || 1,
        best_seller_page: page,
        featured_page: props.featuredPagination?.current_page || 1
    }, {
        preserveScroll: true,
        preserveState: false,
        only: ['bestSellerProducts', 'bestSellerPagination']
    });
};

// Featured Products Pagination
const goToFeaturedPage = (page) => {
    if (page < 1 || page > (props.featuredPagination?.last_page || 1)) return;
    router.get('/', {
        search: searchQuery.value,
        category: selectedCategory.value,
        price_range: priceRange.value,
        sort_by: sortBy.value,
        flash_sale_page: props.flashSalePagination?.current_page || 1,
        new_arrival_page: props.newArrivalPagination?.current_page || 1,
        best_seller_page: props.bestSellerPagination?.current_page || 1,
        featured_page: page
    }, {
        preserveScroll: true,
        preserveState: false,
        only: ['regularProducts', 'featuredPagination']
    });
};

const formatPrice = (price) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'BDT',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(price);
};

const refreshProducts = () => {
    router.reload({
        preserveScroll: true,
        preserveState: false,
        only: ['products', 'flashSaleProducts', 'flashSalePagination', 'topProducts', 'newArrivalPagination', 'bestSellerProducts', 'bestSellerPagination', 'regularProducts', 'featuredPagination']
    });
};

const viewDetails = (product) => {
    router.get(`/product/${product.id}`);
};

const renderStars = (rating) => {
    const fullStars = Math.floor(rating);
    const hasHalfStar = rating % 1 >= 0.5;
    const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
    return { fullStars, hasHalfStar, emptyStars };
};

// Modal functions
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
    return selectedProduct.value ? getProductStock(selectedProduct.value.id) : 0;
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
    // 🔥 Debug
    console.log('🔍 SELECT VARIANT:', variant);
    console.log('🔍 COLOR:', variant?.color);
    console.log('🔍 SIZE:', variant?.size);
};

const isVariantSelected = (variant) => {
    return selectedVariant.value === variant;
};

const proceedToCheckout = () => {
    if (!isLoggedIn.value) {
        closeModal();
        showToast('Please login to proceed with checkout', 'info');
        router.get('/login');
        return;
    }

    if (!selectedProduct.value) {
        return;
    }

    // User selected variant না থাকলে checkout করতে দেবে না
    if (!selectedVariant.value) {
        showToast('Please select color and size', 'error');
        return;
    }

    // 🔥 Debug
    console.log('🚀 PROCEED TO CHECKOUT - Selected Variant:', selectedVariant.value);
    console.log('🚀 PROCEED TO CHECKOUT - Color:', selectedVariant.value.color);
    console.log('🚀 PROCEED TO CHECKOUT - Size:', selectedVariant.value.size);

    // Add selected variant to cart
    addToCart(
        selectedProduct.value,
        selectedVariant.value
    );

    closeModal();
    router.get('/checkout');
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

// =============================================
// ✅ HERO SLIDER - props থেকে সরাসরি ব্যবহার করুন
// =============================================
const heroSliders = computed(() => props.heroSliders ?? []);
const heroAutoPlayEnabled = ref(props.sliderSettings?.auto_play_enabled ?? true);
const heroAutoPlayInterval = ref(props.sliderSettings?.auto_play_interval ?? 4000);
const currentHeroSlide = ref(0);
let heroSliderInterval = null;

const startHeroSlider = () => {
    stopHeroSlider();
    if (heroAutoPlayEnabled.value && heroSliders.value.length > 1) {
        heroSliderInterval = setInterval(() => {
            nextHeroSlide();
        }, heroAutoPlayInterval.value);
    }
};

const stopHeroSlider = () => {
    if (heroSliderInterval) {
        clearInterval(heroSliderInterval);
        heroSliderInterval = null;
    }
};

const nextHeroSlide = () => {
    if (heroSliders.value.length === 0) return;
    currentHeroSlide.value = (currentHeroSlide.value + 1) % heroSliders.value.length;
};

const prevHeroSlide = () => {
    if (heroSliders.value.length === 0) return;
    currentHeroSlide.value = (currentHeroSlide.value - 1 + heroSliders.value.length) % heroSliders.value.length;
};

const goToHeroSlide = (index) => {
    currentHeroSlide.value = index;
    if (heroAutoPlayEnabled.value) {
        startHeroSlider();
    }
};

// Watch for heroSliders changes (e.g., page navigation)
watch(() => props.heroSliders, (newSliders) => {
    if (newSliders && newSliders.length > 0) {
        currentHeroSlide.value = 0;
        if (heroAutoPlayEnabled.value && newSliders.length > 1) {
            startHeroSlider();
        }
    }
}, { immediate: true });

// Watch for sliderSettings changes
watch(() => props.sliderSettings, (newSettings) => {
    if (newSettings) {
        heroAutoPlayEnabled.value = newSettings.auto_play_enabled ?? true;
        heroAutoPlayInterval.value = newSettings.auto_play_interval ?? 4000;
        if (heroAutoPlayEnabled.value && heroSliders.value.length > 1) {
            startHeroSlider();
        } else {
            stopHeroSlider();
        }
    }
}, { deep: true });

// Handle global search from navbar
const handleGlobalSearch = (event) => {
    searchQuery.value = event.detail;
};

onMounted(() => {
    loadStoredData();
    updateFavicon();
    // ✅ startHeroSlider() ইমিডিয়েট কল করা হচ্ছে (watch ইতিমধ্যে handle করবে)
    // কিন্তু নিশ্চিত করার জন্য:
    if (heroAutoPlayEnabled.value && heroSliders.value.length > 1) {
        startHeroSlider();
    }
    window.addEventListener('storage', handleStorageChange);
    window.addEventListener('cart-updated', handleCustomEvent);
    window.addEventListener('wishlist-updated', handleCustomEvent);
    window.addEventListener('compare-updated', handleCustomEvent);
    window.addEventListener('cart-count-updated', handleCustomEvent);
    window.addEventListener('wishlist-count-updated', handleCustomEvent);
    window.addEventListener('products-updated', () => {
        updateCartWithLatestStock();
    });
    window.addEventListener('global-search', handleGlobalSearch);
});

// Watch for logo changes
watch(storeLogo, () => {
    updateFavicon();
});

onUnmounted(() => {
    window.removeEventListener('storage', handleStorageChange);
    window.removeEventListener('cart-updated', handleCustomEvent);
    window.removeEventListener('wishlist-updated', handleCustomEvent);
    window.removeEventListener('compare-updated', handleCustomEvent);
    window.removeEventListener('cart-count-updated', handleCustomEvent);
    window.removeEventListener('wishlist-count-updated', handleCustomEvent);
    window.removeEventListener('products-updated', handleCustomEvent);
    window.removeEventListener('global-search', handleGlobalSearch);
    stopHeroSlider();
    
    // Clear any pending timeout
    if (searchTimeout) {
        clearTimeout(searchTimeout);
        searchTimeout = null;
    }
});

// Make functions available globally for navbar sync
window.removeFromCartSync = removeFromCartSync;
window.removeFromWishlistSync = removeFromWishlistSync;
window.removeFromCompareSync = removeFromCompareSync;
window.updateQuantitySync = updateQuantitySync;
window.getProductStock = getProductStock;
window.updateCartWithLatestStock = updateCartWithLatestStock;
</script>
<template>
    <AppLayout
        :can-login="canLogin"
        :can-register="canRegister"
        :cart-count="getCartCount"
        :wishlist-count="getWishlistCount"
        :compare-count="getCompareCount"
        :laravel-version="laravelVersion"
        :php-version="phpVersion"
        :products="products"
    >
        <Head :title="'Welcome | ' + storeName" />

        <div class="bg-gray-50 dark:bg-gray-900 min-h-screen w-full">
            <div class="w-full px-3 sm:px-4 md:px-6 lg:px-8 xl:px-10 2xl:px-12 py-2 sm:py-3 md:py-4 lg:py-6">

                <!-- ============================================================ -->
                <!-- HERO SLIDER - FROM sliders TABLE (BACKEND) -->
                <!-- ============================================================ -->
                <div class="relative rounded-2xl overflow-hidden mb-6 sm:mb-8 md:mb-10 w-full h-[250px] sm:h-[320px] md:h-[400px] lg:h-[450px] xl:h-[500px] 2xl:h-[550px] group mt-0 sm:mt-0 md:mt-0 lg:mt-0">
                    <!-- Loading State -->
                   

                    <!-- Slider Content -->
                    <div v-if="heroSliders.length > 0" class="relative w-full h-full overflow-hidden">
                        <div
                            v-for="(slide, index) in heroSliders"
                            :key="slide.id"
                            class="absolute inset-0 transition-all duration-700 ease-in-out"
                            :class="{
                                'opacity-100 translate-x-0': currentHeroSlide === index,
                                'opacity-0 translate-x-full': currentHeroSlide < index,
                                'opacity-0 -translate-x-full': currentHeroSlide > index
                            }"
                        >
                            <div class="absolute inset-0">
                                <img
                                    :src="slide.image.startsWith('data:image') ? slide.image : '/storage/' + slide.image"
                                    :alt="slide.title"
                                    :loading="index === 0 ? 'eager' : 'lazy'"
                                    :fetchpriority="index === 0 ? 'high' : 'auto'"
                                    class="w-full h-full object-cover"
                                    @error="(e) => { e.target.src = 'https://via.placeholder.com/1200x400?text=Slider+Image' }"
                                >
                                <div class="absolute inset-0 bg-gradient-to-r from-black/70 via-black/50 to-transparent"></div>
                            </div>

                            <!-- Parent Container with Flex Alignment -->
                            <div
                                class="relative h-full flex items-center px-4 sm:px-6 md:px-8 lg:px-12 xl:px-16 2xl:px-20"
                                :class="{
                                    'justify-start': slide.position === 'left',
                                    'justify-center': slide.position === 'center',
                                    'justify-end': slide.position === 'right'
                                }"
                            >
                                <!-- Inner Content Container with Text Alignment -->
                                <div
                                    class="max-w-xl text-white animate-fadeInUp"
                                    :class="{
                                        'text-left': slide.position === 'left',
                                        'text-center': slide.position === 'center',
                                        'text-right': slide.position === 'right'
                                    }"
                                >
                                    <!-- Badge Section -->
                                    <div v-if="slide.badge" :class="{
                                        'text-left': slide.position === 'left',
                                        'text-center': slide.position === 'center',
                                        'text-right': slide.position === 'right'
                                    }">
                                        <div class="inline-block bg-gradient-to-r from-yellow-400 to-yellow-500 text-black text-[10px] sm:text-xs md:text-sm font-bold px-3 sm:px-4 md:px-5 py-1 sm:py-1.5 md:py-2 rounded-full mb-2 sm:mb-3 shadow-lg">
                                            <span class="flex items-center gap-1 sm:gap-2">
                                                <span class="text-base sm:text-lg">🏷️</span>
                                                {{ slide.badge }}
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <!-- Default Badge (when no badge exists) -->
                                    <div v-else :class="{
                                        'text-left': slide.position === 'left',
                                        'text-center': slide.position === 'center',
                                        'text-right': slide.position === 'right'
                                    }">
                                        <div class="inline-block bg-gradient-to-r from-yellow-400 to-orange-500 text-black text-[10px] sm:text-xs md:text-sm font-bold px-2 sm:px-3 md:px-4 py-0.5 sm:py-1 md:py-1.5 rounded-full mb-2 sm:mb-3">
                                            🔥 Limited Time Offer
                                        </div>
                                    </div>

                                    <!-- Title -->
                                    <div class="text-2xl sm:text-4xl md:text-5xl lg:text-6xl xl:text-7xl font-bold mb-1 sm:mb-2 md:mb-3">
                                        {{ slide.title }}
                                    </div>

                                    <!-- Subtitle -->
                                    <p class="text-xs sm:text-sm md:text-base lg:text-lg xl:text-xl text-gray-200 mb-2 sm:mb-3 md:mb-4">
                                        {{ slide.subtitle }}
                                    </p>

                                    <!-- Discount Section with Flex Alignment -->
                                    <div
                                        class="flex gap-2 sm:gap-3 md:gap-4 mb-3 sm:mb-4 md:mb-5"
                                        :class="{
                                            'justify-start': slide.position === 'left',
                                            'justify-center': slide.position === 'center',
                                            'justify-end': slide.position === 'right'
                                        }"
                                    >
                                        <span class="text-xl sm:text-3xl md:text-4xl lg:text-5xl font-bold text-yellow-400">
                                            {{ slide.discount || 'Up to 50% OFF' }}
                                        </span>
                                        <span class="text-xs sm:text-sm md:text-base text-gray-300">Off</span>
                                    </div>

                                    <!-- Button -->
                                    <Link
                                        :href="slide.button_link || '/shop'"
                                        class="inline-block bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-700 hover:to-blue-600 text-white font-semibold px-4 sm:px-6 md:px-8 py-1.5 sm:py-2 md:py-2.5 lg:py-3 rounded-full transition-all duration-300 transform hover:scale-105 hover:shadow-xl text-xs sm:text-sm md:text-base"
                                    >
                                        {{ slide.button_text || 'Shop Now' }} →
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- No Slides Message -->
                    <div v-else class="w-full h-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center">
                        <span class="text-gray-400 dark:text-gray-500 text-sm">No slider available</span>
                    </div>

                    <!-- Navigation Buttons -->
                    <button
                        v-if="heroSliders.length > 1"
                        @click="prevHeroSlide"
                        class="absolute left-1 sm:left-2 md:left-4 top-1/2 -translate-y-1/2 bg-black/50 hover:bg-black/70 text-white p-1 sm:p-1.5 md:p-2 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 z-20 backdrop-blur-sm"
                    >
                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <button
                        v-if="heroSliders.length > 1"
                        @click="nextHeroSlide"
                        class="absolute right-1 sm:right-2 md:right-4 top-1/2 -translate-y-1/2 bg-black/50 hover:bg-black/70 text-white p-1 sm:p-1.5 md:p-2 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 z-20 backdrop-blur-sm"
                    >
                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>

                    <!-- Dot Indicators -->
                    <div v-if="heroSliders.length > 1" class="absolute bottom-2 sm:bottom-3 md:bottom-4 left-1/2 -translate-x-1/2 flex gap-1 sm:gap-1.5 md:gap-2 z-20">
                        <button
                            v-for="(slide, index) in heroSliders"
                            :key="'dot-' + slide.id"
                            @click="goToHeroSlide(index)"
                            class="h-1 sm:h-1.5 md:h-2 rounded-full transition-all duration-300"
                            :class="[
                                currentHeroSlide === index
                                    ? 'w-4 sm:w-5 md:w-8 bg-white'
                                    : 'w-1 sm:w-1.5 md:w-2 bg-white/50 hover:bg-white/80'
                            ]"
                        ></button>
                    </div>
                </div>

                <!-- ============================================================
     FULLY RESPONSIVE FILTER BAR
============================================================= -->
<div
    class="w-full
           bg-white dark:bg-gray-800
           rounded-xl
           shadow-md
           border border-gray-200 dark:border-gray-700
           p-3 sm:p-4
           mb-6 sm:mb-8"
>
    <div
        class="
            /* Mobile */
            grid
            grid-cols-2
            gap-2

            /* Tablet */
            sm:grid-cols-4

            /* Laptop / Desktop */
            lg:grid-cols-[minmax(220px,1fr)_auto_auto_auto_40px_auto_36px]
            lg:items-center
            lg:gap-2

            /* Large Desktop */
            xl:grid-cols-[minmax(300px,1fr)_150px_120px_135px_40px_auto_36px]
            xl:gap-2.5
        "
    >

        <!-- ====================================================
             SEARCH
        ===================================================== -->
        <div
            class="
                relative
                col-span-2
                sm:col-span-4
                lg:col-span-1
                w-full
                min-w-0
            "
        >
            <input
                v-model="searchQuery"
                type="text"
                placeholder="Search products by name, brand or category..."
                class="
                    w-full
                    h-10 sm:h-11

                    px-4
                    pl-9
                    pr-9

                    rounded-lg

                    border border-gray-300
                    dark:border-gray-600

                    bg-white
                    dark:bg-gray-700

                    text-gray-900
                    dark:text-white

                    text-xs sm:text-sm

                    placeholder:text-gray-400

                    focus:ring-2
                    focus:ring-blue-500/30

                    focus:border-blue-500

                    outline-none

                    transition-all
                "
            />

            <!-- Search icon -->
            <svg
                class="
                    absolute
                    left-3
                    top-1/2
                    -translate-y-1/2

                    w-4
                    h-4

                    text-gray-400

                    pointer-events-none
                "
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                />
            </svg>

            <!-- Clear search -->
            <button
                v-if="searchQuery"
                @click="searchQuery = ''"
                type="button"
                class="
                    absolute
                    right-2.5
                    top-1/2
                    -translate-y-1/2

                    w-6
                    h-6

                    flex
                    items-center
                    justify-center

                    rounded-full

                    text-gray-400
                    hover:text-gray-700
                    dark:hover:text-white

                    hover:bg-gray-100
                    dark:hover:bg-gray-600

                    transition-all
                "
            >
                <svg
                    class="w-3.5 h-3.5"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M6 18L18 6M6 6l12 12"
                    />
                </svg>
            </button>
        </div>


        <!-- ====================================================
             CATEGORY
        ===================================================== -->
        <select
            v-model="selectedCategory"
            class="
                w-full
                min-w-0

                h-10 sm:h-11

                px-2.5 sm:px-3

                rounded-lg

                border border-gray-300
                dark:border-gray-600

                bg-white
                dark:bg-gray-700

                text-gray-900
                dark:text-white

                text-xs sm:text-sm

                focus:ring-2
                focus:ring-blue-500/30

                focus:border-blue-500

                outline-none

                cursor-pointer
            "
        >
            <option value="">All Categories</option>

            <option
                v-for="category in categories"
                :key="category.id"
                :value="category.name"
                :style="{
                    paddingLeft: (category.level || 0) * 15 + 'px'
                }"
            >
                {{ category.display_name || category.name }}
            </option>
        </select>


        <!-- ====================================================
             PRICE
        ===================================================== -->
        <select
            v-model="priceRange"
            class="
                w-full
                min-w-0

                h-10 sm:h-11

                px-2.5 sm:px-3

                rounded-lg

                border border-gray-300
                dark:border-gray-600

                bg-white
                dark:bg-gray-700

                text-gray-900
                dark:text-white

                text-xs sm:text-sm

                focus:ring-2
                focus:ring-blue-500/30

                focus:border-blue-500

                outline-none

                cursor-pointer
            "
        >
            <option value="all">All Prices</option>
            <option value="0-50">BDT 0 - 50</option>
            <option value="50-100">BDT 50 - 100</option>
            <option value="100-200">BDT 100 - 200</option>
            <option value="200-500">BDT 200 - 500</option>
            <option value="500-999999">BDT 500+</option>
        </select>


        <!-- ====================================================
             SORT
        ===================================================== -->
        <select
            v-model="sortBy"
            class="
                w-full
                min-w-0

                h-10 sm:h-11

                px-2.5 sm:px-3

                rounded-lg

                border border-gray-300
                dark:border-gray-600

                bg-white
                dark:bg-gray-700

                text-gray-900
                dark:text-white

                text-xs sm:text-sm

                focus:ring-2
                focus:ring-blue-500/30

                focus:border-blue-500

                outline-none

                cursor-pointer
            "
        >
            <option value="newest">Newest First</option>
            <option value="price-low">Price: Low to High</option>
            <option value="price-high">Price: High to Low</option>
            <option value="name">Name A-Z</option>
        </select>


        <!-- ====================================================
             CLEAR
        ===================================================== -->
        <button
            @click="
                searchQuery = '';
                selectedCategory = '';
                priceRange = 'all';
                sortBy = 'newest'
            "
            type="button"
            title="Clear all filters"
            class="
                w-full
                lg:w-10

                h-10 sm:h-11

                px-3 lg:px-0

                rounded-lg

                bg-red-500
                hover:bg-red-600
                active:bg-red-700

                text-white

                flex
                items-center
                justify-center

                gap-1.5

                text-xs sm:text-sm
                font-medium

                transition-all

                flex-shrink-0
            "
        >
            <svg
                class="w-4 h-4"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M6 18L18 6M6 6l12 12"
                />
            </svg>

            <span class="lg:hidden">
                Clear
            </span>
        </button>


        <!-- ====================================================
             PRODUCT COUNT
        ===================================================== -->
        <div
            class="
                col-span-1
                sm:col-span-2
                lg:col-span-1

                flex
                items-center
                justify-center
                lg:justify-end

                text-xs sm:text-sm

                text-gray-500
                dark:text-gray-400

                whitespace-nowrap

                min-w-0
            "
        >
            Showing

            <span
                class="
                    mx-1
                    font-semibold

                    text-blue-600
                    dark:text-blue-400
                "
            >
                {{ allProducts.length }}
            </span>

            products
        </div>


        <!-- ====================================================
             REFRESH
        ===================================================== -->
        <button
            @click="refreshProducts"
            type="button"
            title="Refresh products"
            class="
                col-span-1
                sm:col-span-2
                lg:col-span-1

                w-8
                h-8
                lg:w-9
                lg:h-9

                justify-self-end

                flex
                items-center
                justify-center

                rounded-full

                text-gray-500
                dark:text-gray-400

                hover:text-blue-600
                dark:hover:text-blue-400

                hover:bg-gray-100
                dark:hover:bg-gray-700

                transition-all
            "
        >
            <svg
                class="w-4 h-4 sm:w-5 sm:h-5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                />
            </svg>
        </button>

    </div>
</div>

                <!-- ============================================================ -->
                <!-- FLASH SALE SECTION WITH BACKEND PAGINATION -->
                <!-- ============================================================ -->
                <div v-if="filteredFlashSaleProducts.length > 0" class="mb-10 sm:mb-12 md:mb-14">
                    <div class="flex items-center justify-between mb-4 sm:mb-6 flex-wrap gap-2">
                        <div class="flex items-center gap-2 sm:gap-3">
                            <span class="text-xl sm:text-2xl md:text-3xl">⚡</span>
                            <h2 class="text-xl sm:text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">Flash Sale</h2>
                            <span class="bg-red-500 text-white text-[10px] sm:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 rounded-full animate-pulse">LIVE</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">{{ flashSalePagination?.total || 0 }} products</span>
                            <!-- Flash Sale Pagination Controls -->
                            <div v-if="flashSalePagination && flashSalePagination.last_page > 1" class="flex items-center gap-1">
                                <button
                                    @click="goToFlashSalePage(flashSalePagination.current_page - 1)"
                                    :disabled="flashSalePagination.current_page <= 1"
                                    class="p-1 rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                                    </svg>
                                </button>
                                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 px-2">
                                    {{ flashSalePagination.current_page }} / {{ flashSalePagination.last_page }}
                                </span>
                                <button
                                    @click="goToFlashSalePage(flashSalePagination.current_page + 1)"
                                    :disabled="flashSalePagination.current_page >= flashSalePagination.last_page"
                                    class="p-1 rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-4 md:gap-5 lg:gap-6 w-full">
                        <div
                            v-for="product in filteredFlashSaleProducts"
                            :key="'flash-' + product.id"
                            class="group relative bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-sm hover:shadow-2xl transition-all duration-500 overflow-hidden border border-red-200/80 dark:border-red-800/50 hover:border-red-300 dark:hover:border-red-700/50 flex flex-col"
                        >
                            <!-- Product Image -->
                            <div class="relative overflow-hidden bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-700 aspect-square cursor-pointer flex-shrink-0" @click="viewDetails(product)">
                                <img
                                    :src="product.main_image || 'https://via.placeholder.com/400x400?text=Product'"
                                    :alt="product.product_name"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out"
                                    loading="lazy"
                                    @error="(e) => { e.target.src = 'https://via.placeholder.com/400x400?text=No+Image' }"
                                >

                                <div class="absolute top-2 sm:top-3 left-2 sm:left-3 flex flex-col gap-1 sm:gap-1.5 z-10">
                                    <span v-if="product.discount_percent > 0" class="bg-gradient-to-r from-red-500 to-red-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm tracking-wide">
                                        🔥 {{ product.discount_percent }}% OFF
                                    </span>
                                    <span v-if="product.stock_quantity <= 5 && product.stock_quantity > 0" class="bg-gradient-to-r from-amber-500 to-amber-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm animate-pulse tracking-wide">
                                        ⚡ Only {{ product.stock_quantity }} left
                                    </span>
                                </div>

                                <div class="absolute top-2 sm:top-3 right-2 sm:right-3 flex flex-col gap-1.5 sm:gap-2 z-10">
                                    <button @click.stop="addToWishlist(product)" class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-red-50 dark:hover:bg-red-900/20 hover:scale-110 shadow-lg" :class="{ 'opacity-100 bg-red-50 dark:bg-red-900/20 scale-110': wishlistItems.some(item => item.id === product.id) }">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5" :fill="wishlistItems.some(item => item.id === product.id) ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24" :class="{ 'text-red-500': wishlistItems.some(item => item.id === product.id), 'text-gray-600 dark:text-gray-300': !wishlistItems.some(item => item.id === product.id) }">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                        </svg>
                                    </button>
                                    <button @click.stop="addToCompare(product)" class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:scale-110 shadow-lg" :class="{ 'opacity-100 bg-blue-50 dark:bg-blue-900/20 scale-110': compareItems.some(item => item.id === product.id) }">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5" :fill="compareItems.some(item => item.id === product.id) ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24" :class="{ 'text-blue-500': compareItems.some(item => item.id === product.id), 'text-gray-600 dark:text-gray-300': !compareItems.some(item => item.id === product.id) }">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                        </svg>
                                    </button>
                                    <button @click.stop="viewDetails(product)" class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-purple-50 dark:hover:bg-purple-900/20 hover:scale-110 shadow-lg">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-600 dark:text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>
                                </div>

                                <div v-if="isInCart(product.id)" class="absolute bottom-2 sm:bottom-3 left-2 sm:left-3 bg-emerald-500/95 backdrop-blur-sm text-white px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full text-[8px] sm:text-xs font-bold flex items-center gap-1 sm:gap-1.5 shadow-lg z-10">
                                    <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-3.5 md:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                    In Cart ({{ getCartQuantity(product.id) }})
                                </div>

                                <div v-if="addedToCartFeedback[product.id]" class="absolute inset-0 bg-emerald-500/40 flex items-center justify-center animate-pulse z-20 backdrop-blur-[2px]">
                                    <div class="bg-white/90 dark:bg-gray-800/90 rounded-full p-3 sm:p-4 shadow-2xl">
                                        <svg class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-emerald-500 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <div class="p-2.5 sm:p-3 md:p-4 lg:p-5 flex flex-col flex-grow">
                                <div class="flex items-center justify-end mb-1">
                                    <span v-if="product.stock_quantity > 0" class="text-[8px] sm:text-[10px] font-medium text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/30 px-1.5 sm:px-2.5 py-0.5 rounded-full">
                                        ● In Stock
                                    </span>
                                    <span v-else class="text-[8px] sm:text-[10px] font-medium text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/30 px-1.5 sm:px-2.5 py-0.5 rounded-full">
                                        ● Out of Stock
                                    </span>
                                </div>

                                <h3 class="font-semibold text-gray-900 dark:text-white text-xs sm:text-sm md:text-base leading-tight mb-1 sm:mb-2 line-clamp-2 min-h-[2rem] sm:min-h-[2.5rem] hover:text-blue-600 dark:hover:text-blue-400 transition-colors cursor-pointer" @click="viewDetails(product)">
                                    {{ product.product_name }}
                                </h3>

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
                                    </div>
                                </div>

                                <div class="flex gap-2 mt-auto">
                                    <button @click="openOrderModal(product)" :disabled="product.stock_quantity === 0" class="order-now-btn flex-1 relative bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 dark:from-purple-500 dark:to-indigo-500 dark:hover:from-purple-600 dark:hover:to-indigo-600 text-white font-bold py-2.5 sm:py-3 px-2 sm:px-3 md:px-4 rounded-lg transition-all duration-500 transform hover:scale-[1.02] hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-[10px] sm:text-sm md:text-base flex items-center justify-center gap-1 sm:gap-2 overflow-hidden group/order">
                                        <span class="absolute inset-0 bg-gradient-to-r from-cyan-400 via-blue-500 to-purple-600 transform -translate-x-full group-hover/order:translate-x-0 transition-transform duration-700 ease-in-out"></span>
                                        <span class="relative z-10 flex items-center gap-1 sm:gap-2 text-white transition-colors duration-300">
                                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                            </svg>
                                            <span class="text-[10px] sm:text-xs md:text-sm">Order</span>
                                        </span>
                                    </button>

                                    <button @click="addToCart(product)" :disabled="product.stock_quantity === 0" class="relative bg-blue-600 hover:bg-gradient-to-r hover:from-green-500 hover:to-emerald-500 dark:bg-blue-500 dark:hover:bg-gradient-to-r dark:hover:from-green-500 dark:hover:to-emerald-500 text-white p-2 sm:p-2.5 md:p-3 rounded-lg transition-all duration-300 transform hover:scale-110 hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none flex items-center justify-center min-w-[38px] sm:min-w-[44px] md:min-w-[48px] group/cart" title="Add to Cart">
                                        <svg v-if="!isInCart(product.id)" class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                        </svg>
                                        <svg v-else class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span v-if="isInCart(product.id)" class="absolute -top-1 -right-1 w-3 h-3 bg-emerald-500 rounded-full border-2 border-white dark:border-gray-800 animate-pulse"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ============================================================ -->
                <!-- NEW ARRIVAL SECTION WITH BACKEND PAGINATION -->
                <!-- ============================================================ -->
                <div v-if="filteredNewArrivalProducts.length > 0" class="mb-10 sm:mb-12 md:mb-14">
                    <div class="flex items-center justify-between mb-4 sm:mb-6 flex-wrap gap-2">
                        <div class="flex items-center gap-2 sm:gap-3">
                            <span class="text-xl sm:text-2xl md:text-3xl">🆕</span>
                            <h2 class="text-xl sm:text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">New Arrival</h2>
                            <span class="bg-blue-500 text-white text-[10px] sm:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 rounded-full animate-pulse">Just In</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">{{ newArrivalPagination?.total || 0 }} products</span>
                            <!-- New Arrival Pagination Controls -->
                            <div v-if="newArrivalPagination && newArrivalPagination.last_page > 1" class="flex items-center gap-1">
                                <button
                                    @click="goToNewArrivalPage(newArrivalPagination.current_page - 1)"
                                    :disabled="newArrivalPagination.current_page <= 1"
                                    class="p-1 rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                                    </svg>
                                </button>
                                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 px-2">
                                    {{ newArrivalPagination.current_page }} / {{ newArrivalPagination.last_page }}
                                </span>
                                <button
                                    @click="goToNewArrivalPage(newArrivalPagination.current_page + 1)"
                                    :disabled="newArrivalPagination.current_page >= newArrivalPagination.last_page"
                                    class="p-1 rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-4 md:gap-5 lg:gap-6 w-full">
                        <div
                            v-for="product in filteredNewArrivalProducts"
                            :key="'new-' + product.id"
                            class="group relative bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-sm hover:shadow-2xl transition-all duration-500 overflow-hidden border border-blue-200/80 dark:border-blue-800/50 hover:border-blue-300 dark:hover:border-blue-700/50 flex flex-col"
                        >
                            <!-- Product Image -->
                            <div class="relative overflow-hidden bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-700 aspect-square cursor-pointer flex-shrink-0" @click="viewDetails(product)">
                                <img
                                    :src="product.main_image || 'https://via.placeholder.com/400x400?text=Product'"
                                    :alt="product.product_name"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out"
                                    loading="lazy"
                                    @error="(e) => { e.target.src = 'https://via.placeholder.com/400x400?text=No+Image' }"
                                >

                                <div class="absolute top-2 sm:top-3 left-2 sm:left-3 flex flex-col gap-1 sm:gap-1.5 z-10">
                                    <span class="bg-gradient-to-r from-blue-500 to-blue-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm tracking-wide animate-pulse">
                                        🆕 NEW
                                    </span>
                                    <span v-if="product.discount_percent > 0" class="bg-gradient-to-r from-red-500 to-red-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm tracking-wide">
                                        🔥 {{ product.discount_percent }}% OFF
                                    </span>
                                    <span v-if="product.stock_quantity <= 5 && product.stock_quantity > 0" class="bg-gradient-to-r from-amber-500 to-amber-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm animate-pulse tracking-wide">
                                        ⚡ Only {{ product.stock_quantity }} left
                                    </span>
                                </div>

                                <div class="absolute top-2 sm:top-3 right-2 sm:right-3 flex flex-col gap-1.5 sm:gap-2 z-10">
                                    <button @click.stop="addToWishlist(product)" class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-red-50 dark:hover:bg-red-900/20 hover:scale-110 shadow-lg" :class="{ 'opacity-100 bg-red-50 dark:bg-red-900/20 scale-110': wishlistItems.some(item => item.id === product.id) }">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5" :fill="wishlistItems.some(item => item.id === product.id) ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24" :class="{ 'text-red-500': wishlistItems.some(item => item.id === product.id), 'text-gray-600 dark:text-gray-300': !wishlistItems.some(item => item.id === product.id) }">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                        </svg>
                                    </button>
                                    <button @click.stop="addToCompare(product)" class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:scale-110 shadow-lg" :class="{ 'opacity-100 bg-blue-50 dark:bg-blue-900/20 scale-110': compareItems.some(item => item.id === product.id) }">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5" :fill="compareItems.some(item => item.id === product.id) ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24" :class="{ 'text-blue-500': compareItems.some(item => item.id === product.id), 'text-gray-600 dark:text-gray-300': !compareItems.some(item => item.id === product.id) }">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                        </svg>
                                    </button>
                                    <button @click.stop="viewDetails(product)" class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-purple-50 dark:hover:bg-purple-900/20 hover:scale-110 shadow-lg">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-600 dark:text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>
                                </div>

                                <div v-if="isInCart(product.id)" class="absolute bottom-2 sm:bottom-3 left-2 sm:left-3 bg-emerald-500/95 backdrop-blur-sm text-white px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full text-[8px] sm:text-xs font-bold flex items-center gap-1 sm:gap-1.5 shadow-lg z-10">
                                    <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-3.5 md:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                    In Cart ({{ getCartQuantity(product.id) }})
                                </div>

                                <div v-if="addedToCartFeedback[product.id]" class="absolute inset-0 bg-emerald-500/40 flex items-center justify-center animate-pulse z-20 backdrop-blur-[2px]">
                                    <div class="bg-white/90 dark:bg-gray-800/90 rounded-full p-3 sm:p-4 shadow-2xl">
                                        <svg class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-emerald-500 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <div class="p-2.5 sm:p-3 md:p-4 lg:p-5 flex flex-col flex-grow">
                                <div class="flex items-center justify-end mb-1">
                                    <span v-if="product.stock_quantity > 0" class="text-[8px] sm:text-[10px] font-medium text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/30 px-1.5 sm:px-2.5 py-0.5 rounded-full">
                                        ● In Stock
                                    </span>
                                    <span v-else class="text-[8px] sm:text-[10px] font-medium text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/30 px-1.5 sm:px-2.5 py-0.5 rounded-full">
                                        ● Out of Stock
                                    </span>
                                </div>

                                <h3 class="font-semibold text-gray-900 dark:text-white text-xs sm:text-sm md:text-base leading-tight mb-1 sm:mb-2 line-clamp-2 min-h-[2rem] sm:min-h-[2.5rem] hover:text-blue-600 dark:hover:text-blue-400 transition-colors cursor-pointer" @click="viewDetails(product)">
                                    {{ product.product_name }}
                                </h3>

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
                                    </div>
                                </div>

                                <div class="flex gap-2 mt-auto">
                                    <button @click="openOrderModal(product)" :disabled="product.stock_quantity === 0" class="order-now-btn flex-1 relative bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 dark:from-purple-500 dark:to-indigo-500 dark:hover:from-purple-600 dark:hover:to-indigo-600 text-white font-bold py-2.5 sm:py-3 px-2 sm:px-3 md:px-4 rounded-lg transition-all duration-500 transform hover:scale-[1.02] hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-[10px] sm:text-sm md:text-base flex items-center justify-center gap-1 sm:gap-2 overflow-hidden group/order">
                                        <span class="absolute inset-0 bg-gradient-to-r from-cyan-400 via-blue-500 to-purple-600 transform -translate-x-full group-hover/order:translate-x-0 transition-transform duration-700 ease-in-out"></span>
                                        <span class="relative z-10 flex items-center gap-1 sm:gap-2 text-white transition-colors duration-300">
                                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                            </svg>
                                            <span class="text-[10px] sm:text-xs md:text-sm">Order</span>
                                        </span>
                                    </button>

                                    <button @click="addToCart(product)" :disabled="product.stock_quantity === 0" class="relative bg-blue-600 hover:bg-gradient-to-r hover:from-green-500 hover:to-emerald-500 dark:bg-blue-500 dark:hover:bg-gradient-to-r dark:hover:from-green-500 dark:hover:to-emerald-500 text-white p-2 sm:p-2.5 md:p-3 rounded-lg transition-all duration-300 transform hover:scale-110 hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none flex items-center justify-center min-w-[38px] sm:min-w-[44px] md:min-w-[48px] group/cart" title="Add to Cart">
                                        <svg v-if="!isInCart(product.id)" class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                        </svg>
                                        <svg v-else class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span v-if="isInCart(product.id)" class="absolute -top-1 -right-1 w-3 h-3 bg-emerald-500 rounded-full border-2 border-white dark:border-gray-800 animate-pulse"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ============================================================ -->
                <!-- BEST SELLER SECTION WITH BACKEND PAGINATION -->
                <!-- ============================================================ -->
                <div v-if="filteredBestSellerProducts.length > 0" class="mb-10 sm:mb-12 md:mb-14">
                    <div class="flex items-center justify-between mb-4 sm:mb-6 flex-wrap gap-2">
                        <div class="flex items-center gap-2 sm:gap-3">
                            <span class="text-xl sm:text-2xl md:text-3xl">🏆</span>
                            <h2 class="text-xl sm:text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">Best Seller</h2>
                            <span class="bg-amber-500 text-white text-[10px] sm:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 rounded-full animate-pulse">Most Ordered</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">{{ bestSellerPagination?.total || 0 }} products</span>
                            <!-- Best Seller Pagination Controls -->
                            <div v-if="bestSellerPagination && bestSellerPagination.last_page > 1" class="flex items-center gap-1">
                                <button
                                    @click="goToBestSellerPage(bestSellerPagination.current_page - 1)"
                                    :disabled="bestSellerPagination.current_page <= 1"
                                    class="p-1 rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                                    </svg>
                                </button>
                                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 px-2">
                                    {{ bestSellerPagination.current_page }} / {{ bestSellerPagination.last_page }}
                                </span>
                                <button
                                    @click="goToBestSellerPage(bestSellerPagination.current_page + 1)"
                                    :disabled="bestSellerPagination.current_page >= bestSellerPagination.last_page"
                                    class="p-1 rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-4 md:gap-5 lg:gap-6 w-full">
                        <div
                            v-for="product in filteredBestSellerProducts"
                            :key="'best-' + product.id"
                            class="group relative bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-sm hover:shadow-2xl transition-all duration-500 overflow-hidden border border-amber-200/80 dark:border-amber-800/50 hover:border-amber-300 dark:hover:border-amber-700/50 flex flex-col"
                        >
                            <!-- Product Image -->
                            <div class="relative overflow-hidden bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-700 aspect-square cursor-pointer flex-shrink-0" @click="viewDetails(product)">
                                <img
                                    :src="product.main_image || 'https://via.placeholder.com/400x400?text=Product'"
                                    :alt="product.product_name"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out"
                                    loading="lazy"
                                    @error="(e) => { e.target.src = 'https://via.placeholder.com/400x400?text=No+Image' }"
                                >

                                <div class="absolute top-2 sm:top-3 left-2 sm:left-3 flex flex-col gap-1 sm:gap-1.5 z-10">
                                    <span class="bg-gradient-to-r from-amber-500 to-amber-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm tracking-wide animate-pulse">
                                        🏆 Best Seller
                                    </span>
                                    <span v-if="product.discount_percent > 0" class="bg-gradient-to-r from-red-500 to-red-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm tracking-wide">
                                        🔥 {{ product.discount_percent }}% OFF
                                    </span>
                                    <span v-if="product.stock_quantity <= 5 && product.stock_quantity > 0" class="bg-gradient-to-r from-amber-500 to-amber-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm animate-pulse tracking-wide">
                                        ⚡ Only {{ product.stock_quantity }} left
                                    </span>
                                </div>

                                <div class="absolute top-2 sm:top-3 right-2 sm:right-3 flex flex-col gap-1.5 sm:gap-2 z-10">
                                    <button @click.stop="addToWishlist(product)" class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-red-50 dark:hover:bg-red-900/20 hover:scale-110 shadow-lg" :class="{ 'opacity-100 bg-red-50 dark:bg-red-900/20 scale-110': wishlistItems.some(item => item.id === product.id) }">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5" :fill="wishlistItems.some(item => item.id === product.id) ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24" :class="{ 'text-red-500': wishlistItems.some(item => item.id === product.id), 'text-gray-600 dark:text-gray-300': !wishlistItems.some(item => item.id === product.id) }">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                        </svg>
                                    </button>
                                    <button @click.stop="addToCompare(product)" class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:scale-110 shadow-lg" :class="{ 'opacity-100 bg-blue-50 dark:bg-blue-900/20 scale-110': compareItems.some(item => item.id === product.id) }">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5" :fill="compareItems.some(item => item.id === product.id) ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24" :class="{ 'text-blue-500': compareItems.some(item => item.id === product.id), 'text-gray-600 dark:text-gray-300': !compareItems.some(item => item.id === product.id) }">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                        </svg>
                                    </button>
                                    <button @click.stop="viewDetails(product)" class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-purple-50 dark:hover:bg-purple-900/20 hover:scale-110 shadow-lg">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-600 dark:text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>
                                </div>

                                <div v-if="isInCart(product.id)" class="absolute bottom-2 sm:bottom-3 left-2 sm:left-3 bg-emerald-500/95 backdrop-blur-sm text-white px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full text-[8px] sm:text-xs font-bold flex items-center gap-1 sm:gap-1.5 shadow-lg z-10">
                                    <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-3.5 md:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                    In Cart ({{ getCartQuantity(product.id) }})
                                </div>

                                <div v-if="addedToCartFeedback[product.id]" class="absolute inset-0 bg-emerald-500/40 flex items-center justify-center animate-pulse z-20 backdrop-blur-[2px]">
                                    <div class="bg-white/90 dark:bg-gray-800/90 rounded-full p-3 sm:p-4 shadow-2xl">
                                        <svg class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-emerald-500 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <div class="p-2.5 sm:p-3 md:p-4 lg:p-5 flex flex-col flex-grow">
                                <div class="flex items-center justify-end mb-1">
                                    <span v-if="product.stock_quantity > 0" class="text-[8px] sm:text-[10px] font-medium text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/30 px-1.5 sm:px-2.5 py-0.5 rounded-full">
                                        ● In Stock
                                    </span>
                                    <span v-else class="text-[8px] sm:text-[10px] font-medium text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/30 px-1.5 sm:px-2.5 py-0.5 rounded-full">
                                        ● Out of Stock
                                    </span>
                                </div>

                                <h3 class="font-semibold text-gray-900 dark:text-white text-xs sm:text-sm md:text-base leading-tight mb-1 sm:mb-2 line-clamp-2 min-h-[2rem] sm:min-h-[2.5rem] hover:text-blue-600 dark:hover:text-blue-400 transition-colors cursor-pointer" @click="viewDetails(product)">
                                    {{ product.product_name }}
                                </h3>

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
                                    </div>
                                </div>

                                <div class="flex gap-2 mt-auto">
                                    <button @click="openOrderModal(product)" :disabled="product.stock_quantity === 0" class="order-now-btn flex-1 relative bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 dark:from-purple-500 dark:to-indigo-500 dark:hover:from-purple-600 dark:hover:to-indigo-600 text-white font-bold py-2.5 sm:py-3 px-2 sm:px-3 md:px-4 rounded-lg transition-all duration-500 transform hover:scale-[1.02] hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-[10px] sm:text-sm md:text-base flex items-center justify-center gap-1 sm:gap-2 overflow-hidden group/order">
                                        <span class="absolute inset-0 bg-gradient-to-r from-cyan-400 via-blue-500 to-purple-600 transform -translate-x-full group-hover/order:translate-x-0 transition-transform duration-700 ease-in-out"></span>
                                        <span class="relative z-10 flex items-center gap-1 sm:gap-2 text-white transition-colors duration-300">
                                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                            </svg>
                                            <span class="text-[10px] sm:text-xs md:text-sm">Order</span>
                                        </span>
                                    </button>

                                    <button @click="addToCart(product)" :disabled="product.stock_quantity === 0" class="relative bg-blue-600 hover:bg-gradient-to-r hover:from-green-500 hover:to-emerald-500 dark:bg-blue-500 dark:hover:bg-gradient-to-r dark:hover:from-green-500 dark:hover:to-emerald-500 text-white p-2 sm:p-2.5 md:p-3 rounded-lg transition-all duration-300 transform hover:scale-110 hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none flex items-center justify-center min-w-[38px] sm:min-w-[44px] md:min-w-[48px] group/cart" title="Add to Cart">
                                        <svg v-if="!isInCart(product.id)" class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                        </svg>
                                        <svg v-else class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span v-if="isInCart(product.id)" class="absolute -top-1 -right-1 w-3 h-3 bg-emerald-500 rounded-full border-2 border-white dark:border-gray-800 animate-pulse"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ============================================================ -->
                <!-- FEATURED PRODUCTS SECTION WITH BACKEND PAGINATION -->
                <!-- ============================================================ -->
                <div v-if="filteredFeaturedProducts.length > 0">
                    <div class="flex items-center justify-between mb-4 sm:mb-6 flex-wrap gap-2">
                        <div class="flex items-center gap-2 sm:gap-3">
                            <span class="text-xl sm:text-2xl md:text-3xl">✨</span>
                            <h2 class="text-xl sm:text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">Featured Products</h2>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">{{ featuredPagination?.total || 0 }} products</span>
                            <!-- Featured Products Pagination Controls -->
                            <div v-if="featuredPagination && featuredPagination.last_page > 1" class="flex items-center gap-1">
                                <button
                                    @click="goToFeaturedPage(featuredPagination.current_page - 1)"
                                    :disabled="featuredPagination.current_page <= 1"
                                    class="p-1 rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                                    </svg>
                                </button>
                                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 px-2">
                                    {{ featuredPagination.current_page }} / {{ featuredPagination.last_page }}
                                </span>
                                <button
                                    @click="goToFeaturedPage(featuredPagination.current_page + 1)"
                                    :disabled="featuredPagination.current_page >= featuredPagination.last_page"
                                    class="p-1 rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-300 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-4 md:gap-5 lg:gap-6 w-full">
                        <div
                            v-for="product in filteredFeaturedProducts"
                            :key="'feat-' + product.id"
                            class="group relative bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-sm hover:shadow-2xl transition-all duration-500 overflow-hidden border border-gray-200/80 dark:border-gray-700/50 hover:border-blue-200 dark:hover:border-blue-800/50 flex flex-col"
                        >
                            <!-- Product Image -->
                            <div class="relative overflow-hidden bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-700 aspect-square cursor-pointer flex-shrink-0" @click="viewDetails(product)">
                                <img
                                    :src="product.main_image || 'https://via.placeholder.com/400x400?text=Product'"
                                    :alt="product.product_name"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 ease-out"
                                    loading="lazy"
                                    @error="(e) => { e.target.src = 'https://via.placeholder.com/400x400?text=No+Image' }"
                                >

                                <div class="absolute top-2 sm:top-3 left-2 sm:left-3 flex flex-col gap-1 sm:gap-1.5 z-10">
                                    <span v-if="product.discount_percent > 0" class="bg-gradient-to-r from-red-500 to-red-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm tracking-wide">
                                        🔥 {{ product.discount_percent }}% OFF
                                    </span>
                                    <span v-if="product.stock_quantity <= 5 && product.stock_quantity > 0" class="bg-gradient-to-r from-amber-500 to-amber-600 text-white text-[8px] sm:text-[10px] md:text-xs font-bold px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full shadow-lg backdrop-blur-sm animate-pulse tracking-wide">
                                        ⚡ Only {{ product.stock_quantity }} left
                                    </span>
                                </div>

                                <div class="absolute top-2 sm:top-3 right-2 sm:right-3 flex flex-col gap-1.5 sm:gap-2 z-10">
                                    <button @click.stop="addToWishlist(product)" class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-red-50 dark:hover:bg-red-900/20 hover:scale-110 shadow-lg" :class="{ 'opacity-100 bg-red-50 dark:bg-red-900/20 scale-110': wishlistItems.some(item => item.id === product.id) }">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5" :fill="wishlistItems.some(item => item.id === product.id) ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24" :class="{ 'text-red-500': wishlistItems.some(item => item.id === product.id), 'text-gray-600 dark:text-gray-300': !wishlistItems.some(item => item.id === product.id) }">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                        </svg>
                                    </button>
                                    <button @click.stop="addToCompare(product)" class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 hover:scale-110 shadow-lg" :class="{ 'opacity-100 bg-blue-50 dark:bg-blue-900/20 scale-110': compareItems.some(item => item.id === product.id) }">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5" :fill="compareItems.some(item => item.id === product.id) ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24" :class="{ 'text-blue-500': compareItems.some(item => item.id === product.id), 'text-gray-600 dark:text-gray-300': !compareItems.some(item => item.id === product.id) }">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                        </svg>
                                    </button>
                                    <button @click.stop="viewDetails(product)" class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-sm p-1.5 sm:p-2 md:p-2.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-purple-50 dark:hover:bg-purple-900/20 hover:scale-110 shadow-lg">
                                        <svg class="w-3 h-3 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-600 dark:text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>
                                </div>

                                <div v-if="isInCart(product.id)" class="absolute bottom-2 sm:bottom-3 left-2 sm:left-3 bg-emerald-500/95 backdrop-blur-sm text-white px-2 sm:px-3 py-0.5 sm:py-1 md:py-1.5 rounded-full text-[8px] sm:text-xs font-bold flex items-center gap-1 sm:gap-1.5 shadow-lg z-10">
                                    <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-3.5 md:h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                    </svg>
                                    In Cart ({{ getCartQuantity(product.id) }})
                                </div>

                                <div v-if="addedToCartFeedback[product.id]" class="absolute inset-0 bg-emerald-500/40 flex items-center justify-center animate-pulse z-20 backdrop-blur-[2px]">
                                    <div class="bg-white/90 dark:bg-gray-800/90 rounded-full p-3 sm:p-4 shadow-2xl">
                                        <svg class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 text-emerald-500 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>
                            </div>

                            <div class="p-2.5 sm:p-3 md:p-4 lg:p-5 flex flex-col flex-grow">
                                <div class="flex items-center justify-end mb-1">
                                    <span v-if="product.stock_quantity > 0" class="text-[8px] sm:text-[10px] font-medium text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/30 px-1.5 sm:px-2.5 py-0.5 rounded-full">
                                        ● In Stock
                                    </span>
                                    <span v-else class="text-[8px] sm:text-[10px] font-medium text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/30 px-1.5 sm:px-2.5 py-0.5 rounded-full">
                                        ● Out of Stock
                                    </span>
                                </div>

                                <h3 class="font-semibold text-gray-900 dark:text-white text-xs sm:text-sm md:text-base leading-tight mb-1 sm:mb-2 line-clamp-2 min-h-[2rem] sm:min-h-[2.5rem] hover:text-blue-600 dark:hover:text-blue-400 transition-colors cursor-pointer" @click="viewDetails(product)">
                                    {{ product.product_name }}
                                </h3>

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
                                    </div>
                                </div>

                                <div class="flex gap-2 mt-auto">
                                    <button @click="openOrderModal(product)" :disabled="product.stock_quantity === 0" class="order-now-btn flex-1 relative bg-gradient-to-r from-purple-600 to-indigo-600 hover:from-purple-700 hover:to-indigo-700 dark:from-purple-500 dark:to-indigo-500 dark:hover:from-purple-600 dark:hover:to-indigo-600 text-white font-bold py-2.5 sm:py-3 px-2 sm:px-3 md:px-4 rounded-lg transition-all duration-500 transform hover:scale-[1.02] hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-[10px] sm:text-sm md:text-base flex items-center justify-center gap-1 sm:gap-2 overflow-hidden group/order">
                                        <span class="absolute inset-0 bg-gradient-to-r from-cyan-400 via-blue-500 to-purple-600 transform -translate-x-full group-hover/order:translate-x-0 transition-transform duration-700 ease-in-out"></span>
                                        <span class="relative z-10 flex items-center gap-1 sm:gap-2 text-white transition-colors duration-300">
                                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                            </svg>
                                            <span class="text-[10px] sm:text-xs md:text-sm">Order</span>
                                        </span>
                                    </button>

                                    <button @click="addToCart(product)" :disabled="product.stock_quantity === 0" class="relative bg-blue-600 hover:bg-gradient-to-r hover:from-green-500 hover:to-emerald-500 dark:bg-blue-500 dark:hover:bg-gradient-to-r dark:hover:from-green-500 dark:hover:to-emerald-500 text-white p-2 sm:p-2.5 md:p-3 rounded-lg transition-all duration-300 transform hover:scale-110 hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none flex items-center justify-center min-w-[38px] sm:min-w-[44px] md:min-w-[48px] group/cart" title="Add to Cart">
                                        <svg v-if="!isInCart(product.id)" class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                        </svg>
                                        <svg v-else class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                                        </svg>
                                        <span v-if="isInCart(product.id)" class="absolute -top-1 -right-1 w-3 h-3 bg-emerald-500 rounded-full border-2 border-white dark:border-gray-800 animate-pulse"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- No Products Message -->
                <div v-if="filteredFlashSaleProducts.length === 0 && filteredNewArrivalProducts.length === 0 && filteredBestSellerProducts.length === 0 && filteredFeaturedProducts.length === 0" class="text-center py-12 sm:py-16 md:py-20 lg:py-24">
                    <svg class="mx-auto h-16 w-16 sm:h-20 sm:w-20 md:h-24 md:w-24 lg:h-32 lg:w-32 text-gray-400 mb-3 sm:mb-4 md:mb-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2-2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                    </svg>
                    <h3 class="mt-2 sm:mt-3 md:mt-4 text-base sm:text-lg md:text-xl lg:text-2xl font-medium text-gray-900 dark:text-white">No products found</h3>
                    <p class="mt-1 sm:mt-2 text-xs sm:text-sm md:text-base text-gray-500 dark:text-gray-400">Try adjusting your search or filter to find what you're looking for.</p>
                    <button @click="searchQuery = ''; selectedCategory = ''; priceRange = 'all'; sortBy = 'newest'" class="mt-3 sm:mt-4 md:mt-5 px-4 sm:px-5 md:px-6 py-1.5 sm:py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-xs sm:text-sm md:text-base">
                        Clear Filters
                    </button>
                </div>

            </div>
        </div>

        <!-- Order Now Modal -->
        <div v-if="showModal" class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm animate-fadeIn">
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-2xl w-full p-5 animate-slideUp max-h-[80vh] overflow-y-auto">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-xl font-bold text-gray-900 dark:text-white">Choose Variant</h3>
                    <button @click="closeModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div v-if="selectedProduct" class="mb-3">
                    <div class="flex items-center gap-3 mb-3">
                        <img :src="selectedProduct.main_image || 'https://via.placeholder.com/80x80?text=Product'" alt="Product" class="w-16 h-16 rounded-lg object-cover">
                        <div class="flex-1 min-w-0">
                            <h4 class="font-semibold text-gray-900 dark:text-white text-base line-clamp-1">{{ selectedProduct.product_name }}</h4>
                            <p class="text-lg font-bold text-blue-600 dark:text-blue-400">{{ formatPrice(getVariantPrice()) }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 mb-3">
                        <div class="grid md:grid-cols-2 grid-cols-1 justify-between px-3 py-1.5 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Brand</span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">
                                {{ selectedProduct.brandInfo?.name || selectedProduct.brand_name || selectedProduct.brand || 'No Brand' }}
                            </span>
                        </div>
                        <div class="grid md:grid-cols-2 grid-cols-1 justify-between px-3 py-1.5 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Availability</span>
                            <span :class="getVariantStock() > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'" class="text-sm font-medium">
                                {{ getVariantStock() > 0 ? 'In Stock' : 'Out of Stock' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between px-3 py-1.5 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Size</span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">{{ getVariantSize() }}</span>
                        </div>
                        <div class="flex items-center justify-between px-3 py-1.5 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Color</span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">{{ getVariantColor() }}</span>
                        </div>
                    </div>

                    <div v-if="selectedProduct.variants && selectedProduct.variants.length > 0" class="mb-3">
                        <div class="mb-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Select Color</label>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="variant in selectedProduct.variants"
                                    :key="variant.id || variant"
                                    @click="selectVariant(variant)"
                                    class="px-3 py-1.5 rounded-lg border-2 text-sm font-medium transition-all duration-300 transform hover:scale-105"
                                    :class="[
                                        isVariantSelected(variant)
                                            ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 shadow-md'
                                            : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:border-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20'
                                    ]"
                                >
                                    <span class="flex items-center gap-2">
                                        <span
                                            class="w-4 h-4 rounded-full border border-gray-300 dark:border-gray-600 inline-block"
                                            :style="{ backgroundColor: variant.color ? variant.color.toLowerCase() : '#cccccc' }"
                                        ></span>
                                        {{ variant.color || 'Default' }}
                                    </span>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Select Size</label>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="variant in selectedProduct.variants"
                                    :key="variant.id || variant"
                                    @click="selectVariant(variant)"
                                    class="px-3 py-1.5 rounded-lg border-2 text-sm font-medium transition-all duration-300 transform hover:scale-105 min-w-[44px] text-center"
                                    :class="[
                                        isVariantSelected(variant)
                                            ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 shadow-md'
                                            : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:border-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20'
                                    ]"
                                >
                                    {{ variant.size || 'N/A' }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between px-3 py-2 bg-gray-50 dark:bg-gray-700/50 rounded-lg mb-3">
                        <span class="text-sm text-gray-600 dark:text-gray-400">Quantity</span>
                        <div class="flex items-center gap-2">
                            <button @click="decreaseQuantity" :disabled="quantity <= 1" class="w-8 h-8 flex items-center justify-center bg-white dark:bg-gray-600 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-500 disabled:opacity-50 disabled:cursor-not-allowed transition-colors border border-gray-300 dark:border-gray-500">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" />
                                </svg>
                            </button>
                            <span class="w-8 text-center font-semibold text-gray-900 dark:text-white text-base">{{ quantity }}</span>
                            <button @click="increaseQuantity" :disabled="quantity >= getVariantStock()" class="w-8 h-8 flex items-center justify-center bg-white dark:bg-gray-600 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-500 disabled:opacity-50 disabled:cursor-not-allowed transition-colors border border-gray-300 dark:border-gray-500">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-200 dark:border-gray-700 pt-2 mb-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Total</span>
                        <span class="text-xl font-bold text-blue-600 dark:text-blue-400">
                            {{ formatPrice(getVariantPrice() * quantity) }}
                        </span>
                    </div>
                </div>

                <div class="flex gap-2">
                    <button @click="closeModal" class="flex-1 relative bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-800 dark:text-gray-200 font-semibold rounded-lg transition-all duration-500 transform hover:scale-[1.02] hover:shadow-lg text-sm px-4 py-2 overflow-hidden group/cancel">
                        <span class="absolute inset-0 bg-gradient-to-r from-red-400 via-red-500 to-red-600 transform -translate-x-full group-hover/cancel:translate-x-0 transition-transform duration-700 ease-in-out"></span>
                        <span class="relative z-10 flex items-center justify-center gap-2 transition-colors duration-300 group-hover/cancel:text-white">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            Cancel
                        </span>
                    </button>

                    <button @click="proceedToCheckout" :disabled="getVariantStock() === 0" class="flex-1 relative bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition-all duration-500 transform hover:scale-[1.02] hover:shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-sm px-4 py-2 flex items-center justify-center gap-2 overflow-hidden group/buy">
                        <span class="absolute inset-0 bg-gradient-to-r from-green-400 via-emerald-500 to-teal-600 transform -translate-x-full group-hover/buy:translate-x-0 transition-transform duration-700 ease-in-out"></span>
                        <span class="relative z-10 flex items-center justify-center gap-2 transition-colors duration-300">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 9l3 3m0 0l-3 3m3-3H8m13 0a9 9 0 11-18 0 9 9 0 0118 0z" />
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
            <div class="flex items-center gap-3 px-4 py-3 rounded-xl shadow-2xl text-white max-w-sm border border-white/10">
                <div class="flex-shrink-0">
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
                <span class="text-sm font-medium flex-1">{{ toastMessage }}</span>
                <button @click="showToastFlag = false" class="text-white/70 hover:text-white transition-colors flex-shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </AppLayout>
</template>

<style>
.bg-dots-darker {
    background-image: url("data:image/svg+xml,%3Csvg width='30' height='30' viewBox='0 0 30 30' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M1.22676 0C1.91374 0 2.45351 0.539773 2.45351 1.22676C2.45351 1.91374 1.91374 2.45351 1.22676 2.45351C0.539773 2.45351 0 1.91374 0 1.22676C0 0.539773 0.539773 0 1.22676 0Z' fill='rgba(0,0,0,0.07)'/%3E%3C/svg%3E");
}
@media (prefers-color-scheme: dark) {
    .dark\:bg-dots-lighter {
        background-image: url("data:image/svg+xml,%3Csvg width='30' height='30' viewBox='0 0 30 30' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M1.22676 0C1.91374 0 2.45351 0.539773 2.45351 1.22676C2.45351 1.91374 1.91374 2.45351 1.22676 2.45351C0.539773 2.45351 0 1.91374 0 1.22676C0 0.539773 0.539773 0 1.22676 0Z' fill='rgba(255,255,255,0.07)'/%3E%3C/svg%3E");
    }
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

@keyframes bounce {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes slideUp {
    from { opacity: 0; transform: translateY(20px) scale(0.95); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

.animate-bounce {
    animation: bounce 0.5s ease-in-out;
}

.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

.animate-fadeIn {
    animation: fadeIn 0.3s ease-out forwards;
}

.animate-fadeInUp {
    animation: fadeInUp 0.8s ease-out forwards;
}

.animate-slideUp {
    animation: slideUp 0.3s ease-out forwards;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}
</style>