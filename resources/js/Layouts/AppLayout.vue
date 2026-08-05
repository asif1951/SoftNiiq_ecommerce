<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';
import { useThemeStore } from '@/stores/theme';

// Get the page instance for reactive data
const page = usePage();

const props = defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
    cartCount: {
        type: Number,
        default: 0
    },
    wishlistCount: {
        type: Number,
        default: 0
    },
    compareCount: {
        type: Number,
        default: 0
    },
    laravelVersion: {
        type: String,
        default: '',
    },
    phpVersion: {
        type: String,
        default: '',
    },
    products: {
        type: Array,
        default: () => [],
    },
    title: {
        type: String,
        default: 'SoftNiiq E-commerce',
    },
});

// ========== ব্যাকএন্ড থেকে লোগো এবং স্টোর নাম ==========
const storeLogo = computed(() => {
    return page.props.storeLogo || '/logo.jpeg';
});

const storeName = computed(() => {
    return page.props.storeName || 'SoftNiiq';
});

// ========== ব্যাকএন্ড থেকে ট্যাগলাইন, ইমেইল, ফোন, এড্রেস, সোশ্যাল লিংক ==========
const storeTagline = computed(() => {
    return page.props.storeTagline || 'Your trusted e-commerce destination for quality products at affordable prices. Shop with confidence and experience the best online shopping.';
});

const storeEmail = computed(() => {
    return page.props.storeEmail || 'support@softniiq.com';
});

const storePhone = computed(() => {
    return page.props.storePhone || '+880 1319-513026';
});

const storeAddress = computed(() => {
    return page.props.storeAddress || 'Sylhet';
});

const storeCountry = computed(() => {
    return page.props.storeCountry || 'Bangladesh';
});

// ========== সোশ্যাল লিংক (ব্যাকএন্ড থেকে) ==========
const socialLinks = computed(() => {
    return page.props.socialLinks || [];
});

// ========== Active সোশ্যাল লিংক (ফিল্টার করা) - এইটাই সমাধান! ==========
const activeSocialLinks = computed(() => {
    const links = socialLinks.value || [];
    return links.filter(link => link && link.is_active && link.url);
});

// ========== সোশ্যাল আইকন ফাংশন ==========
const getSocialIcon = (platform) => {
    if (!platform) return '';
    const icons = {
        'facebook': 'M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.99h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z',
        'youtube': 'M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.937 4.937 0 004.604 3.417 9.868 9.868 0 01-6.102 2.104c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 0021.647-4.506 13.944 13.944 0 001.952-5.143c.95-3.45 1.477-6.95 1.477-10.632 0-.688-.021-1.372-.063-2.052A9.935 9.935 0 0024 4.59z',
        'instagram': 'M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z',
        'linkedin': 'M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.162-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.12.112.225.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.393.165-1.47-.681-2.389-2.818-2.389-4.537 0-3.692 2.684-7.083 7.736-7.083 4.061 0 7.217 2.891 7.217 6.757 0 4.033-2.537 7.281-6.061 7.281-1.183 0-2.295-.617-2.675-1.349 0 0-.584 2.223-.727 2.768-.264 1.014-.976 2.283-1.456 3.057 1.094.333 2.257.517 3.468.517 6.62 0 11.988-5.367 11.988-11.987C24 5.369 18.623 0 12.017 0z',
        'twitter': 'M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.937 4.937 0 004.604 3.417 9.868 9.868 0 01-6.102 2.104c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 0021.647-4.506 13.944 13.944 0 001.952-5.143c.95-3.45 1.477-6.95 1.477-10.632 0-.688-.021-1.372-.063-2.052A9.935 9.935 0 0024 4.59z',
    };
    return icons[platform.toLowerCase()] || icons['facebook'];
};

const getSocialLabel = (platform) => {
    if (!platform) return 'Social';
    const labels = {
        'facebook': 'Facebook',
        'youtube': 'YouTube',
        'instagram': 'Instagram',
        'linkedin': 'LinkedIn',
        'twitter': 'Twitter',
    };
    return labels[platform.toLowerCase()] || platform;
};

const themeStore = useThemeStore()
const isDark = computed(() => themeStore.isDark)

const toggleDarkMode = () => {
    themeStore.toggleTheme()
}

// Initialize theme when component mounts
onMounted(() => {
    themeStore.init()
})

// Global search state
const globalSearch = ref('');

// Watch globalSearch and dispatch event
watch(globalSearch, (value) => {
    window.dispatchEvent(
        new CustomEvent('global-search', {
            detail: value
        })
    );
});

// Computed properties for user data
const isLoggedIn = computed(() => {
    return !!page.props.auth?.user;
});

const user = computed(() => {
    return page.props.auth?.user || null;
});

const logout = () => {
    console.log('🔴 Logout clicked');
    axios.post(route('logout')).then(() => {
        console.log('✅ Logout successful');
        router.visit('/');
    }).catch(error => {
        console.error('❌ Logout error:', error);
    });
};

const mobileMenuOpen = ref(false);
const searchOpen = ref(false);
const cartModalOpen = ref(false);
const wishlistModalOpen = ref(false);

const cartItems = ref([]);
const wishlistItems = ref([]);
const compareItems = ref([]);

const loadCartData = () => {
    console.log('🔄 Loading cart data from localStorage');
    const storedCart = localStorage.getItem('cart');
    if (storedCart) {
        cartItems.value = JSON.parse(storedCart);
        console.log('📦 Cart items loaded:', cartItems.value.length);
    }
    const storedWishlist = localStorage.getItem('wishlist');
    if (storedWishlist) {
        wishlistItems.value = JSON.parse(storedWishlist);
        console.log('❤️ Wishlist items loaded:', wishlistItems.value.length);
    }
    const storedCompare = localStorage.getItem('compare');
    if (storedCompare) {
        compareItems.value = JSON.parse(storedCompare);
        console.log('📊 Compare items loaded:', compareItems.value.length);
    }
};

const saveCart = () => {
    localStorage.setItem('cart', JSON.stringify(cartItems.value));
    window.dispatchEvent(new CustomEvent('cart-updated'));
    window.dispatchEvent(new Event('storage'));
};

const saveWishlist = () => {
    localStorage.setItem('wishlist', JSON.stringify(wishlistItems.value));
    window.dispatchEvent(new CustomEvent('wishlist-updated'));
    window.dispatchEvent(new Event('storage'));
};

const saveCompare = () => {
    localStorage.setItem('compare', JSON.stringify(compareItems.value));
    window.dispatchEvent(new CustomEvent('compare-updated'));
    window.dispatchEvent(new Event('storage'));
};

const removeFromCart = (productId) => {
    cartItems.value = cartItems.value.filter(item => item.id !== productId);
    saveCart();
    if (window.removeFromCartSync) {
        window.removeFromCartSync(productId);
    }
};

const updateQuantity = (productId, newQuantity) => {
    if (newQuantity < 1) {
        removeFromCart(productId);
        return;
    }
    const item = cartItems.value.find(item => item.id === productId);
    if (item) {
        if (newQuantity > item.stock) {
            item.quantity = item.stock;
        } else {
            item.quantity = newQuantity;
        }
        saveCart();
        if (window.updateQuantitySync) {
            window.updateQuantitySync(productId, item.quantity);
        }
    }
};

const cartTotal = computed(() => {
    return cartItems.value.reduce((total, item) => total + (item.price * item.quantity), 0);
});

const getCartCount = computed(() => {
    return cartItems.value.length;
});

const removeFromWishlist = (productId) => {
    wishlistItems.value = wishlistItems.value.filter(item => item.id !== productId);
    saveWishlist();
    if (window.removeFromWishlistSync) {
        window.removeFromWishlistSync(productId);
    }
};

const removeFromCompare = (productId) => {
    compareItems.value = compareItems.value.filter(item => item.id !== productId);
    saveCompare();
    if (window.removeFromCompareSync) {
        window.removeFromCompareSync(productId);
    }
};

const formatPrice = (price) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'BDT',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(price);
};

const moveToCart = (item) => {
    const existingItem = cartItems.value.find(cartItem => cartItem.id === item.id);
    if (existingItem) {
        if (existingItem.quantity < existingItem.stock) {
            existingItem.quantity += 1;
        } else {
            alert(`Sorry, only ${existingItem.stock} items available in stock.`);
        }
    } else {
        cartItems.value.push({
            id: item.id,
            product_name: item.product_name,
            price: item.price,
            main_image: item.main_image,
            quantity: 1,
            stock: item.stock || 10
        });
    }
    saveCart();
    removeFromWishlist(item.id);
};

const handleStorageChange = () => {
    loadCartData();
};

const handleCheckout = () => {
    console.log('🛒 Checkout button clicked');
    console.log('🔍 Is user logged in?', isLoggedIn.value);
    console.log('🔍 User data:', user.value);

    if (!isLoggedIn.value) {
        console.log('❌ User not logged in - redirecting to login');
        cartModalOpen.value = false;
        sessionStorage.setItem('redirectAfterLogin', '/checkout');
        console.log('💾 Stored redirect URL:', sessionStorage.getItem('redirectAfterLogin'));
        router.visit(route('login'));
    } else {
        console.log('✅ User logged in - redirecting to checkout');
        cartModalOpen.value = false;
        router.visit(route('checkout'));
    }
};

// Navigate to Compare Page
const navigateToCompare = () => {
    router.visit('/compare');
};

onMounted(() => {
    console.log('🚀 Navigation component mounted');
    console.log('🔍 Is logged in:', isLoggedIn.value);
    console.log('🔍 User:', user.value);

    loadCartData();
    window.addEventListener('storage', handleStorageChange);
    window.addEventListener('cart-updated', handleStorageChange);
    window.addEventListener('wishlist-updated', handleStorageChange);
    window.addEventListener('compare-updated', handleStorageChange);

    const redirectUrl = sessionStorage.getItem('redirectAfterLogin');
    if (redirectUrl && isLoggedIn.value) {
        console.log('🔄 User logged in, redirecting to:', redirectUrl);
        sessionStorage.removeItem('redirectAfterLogin');
        router.visit(redirectUrl);
    }
});

onUnmounted(() => {
    window.removeEventListener('storage', handleStorageChange);
    window.removeEventListener('cart-updated', handleStorageChange);
    window.removeEventListener('wishlist-updated', handleStorageChange);
    window.removeEventListener('compare-updated', handleStorageChange);
});

const userInitials = computed(() => {
    if (user.value?.name) {
        return user.value.name.charAt(0).toUpperCase();
    }
    return 'U';
});

const userName = computed(() => {
    if (user.value?.name) {
        return user.value.name.split(' ')[0];
    }
    return '';
});

const userEmail = computed(() => {
    return user.value?.email || '';
});

const isAdmin = computed(() => {
    return user.value?.role === 'admin';
});

const closeModalOnOutsideClick = (event, modalName) => {
    if (event.target === event.currentTarget) {
        if (modalName === 'cart') cartModalOpen.value = false;
        if (modalName === 'wishlist') wishlistModalOpen.value = false;
    }
};

watch(() => page.props.auth?.user, (newUser, oldUser) => {
    console.log('👤 Authentication state changed:');
    console.log('   Old:', oldUser?.name || 'Not logged in');
    console.log('   New:', newUser?.name || 'Not logged in');

    const redirectUrl = sessionStorage.getItem('redirectAfterLogin');
    if (newUser && redirectUrl) {
        console.log('🔄 Redirecting to:', redirectUrl);
        sessionStorage.removeItem('redirectAfterLogin');
        router.visit(redirectUrl);
    }
}, { deep: true });
</script>

<template>
    <!-- Navbar - Premium Professional Design -->
    <nav
        class="bg-white dark:bg-gray-900 border-b border-gray-100 dark:border-gray-800 fixed top-0 w-full z-50 shadow-sm hover:shadow-md transition-shadow duration-300">
        <div class="max-w-full mx-auto px-2 xs:px-3 sm:px-4 md:px-6 lg:px-8 xl:px-12 2xl:px-16">
            <div class="flex justify-between items-center h-14 xs:h-16 sm:h-18 md:h-20 lg:h-20 xl:h-20">

                <!-- Logo Section - Fully Responsive (ব্যাকএন্ড থেকে লোগো) -->
                <Link href="/"
                    class="flex items-center space-x-1.5 xs:space-x-2 sm:space-x-2.5 md:space-x-3 flex-shrink-0 group">
                    <div class="relative">
                        <div
                            class="relative bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-gray-800 dark:to-gray-700 rounded-lg xs:rounded-xl p-0.5 xs:p-1 sm:p-1.5 shadow-md group-hover:shadow-xl transition-all duration-500 group-hover:scale-105 border border-blue-100 dark:border-gray-700">
                            <img :src="storeLogo" :alt="storeName"
                                class="h-5 xs:h-6 sm:h-7 md:h-8 lg:h-9 xl:h-10 w-auto rounded object-cover">
                        </div>
                        <div
                            class="absolute -inset-0.5 rounded-lg xs:rounded-xl bg-gradient-to-r from-blue-400/20 to-indigo-400/20 blur-sm group-hover:blur-md transition-all duration-500">
                        </div>
                    </div>

                    <div class="flex flex-col">
                        <span
                            class="text-xs xs:text-sm sm:text-base md:text-xl lg:text-2xl xl:text-2xl font-bold tracking-tight">
                            <span
                                class="bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-600 bg-clip-text text-transparent dark:from-blue-400 dark:via-indigo-400 dark:to-blue-400">
                                {{ storeName }}
                            </span>
                        </span>
                    </div>
                </Link>

                <!-- Navigation Links - Responsive Breakpoints -->
                <div class="hidden lg:flex xl:flex 2xl:flex items-center space-x-0.5 xl:space-x-1 2xl:space-x-0 ml-9 text-[8px]">
                    <Link href="/"
                        class="px-1.5 xl:px-3 2xl:px-4 py-1 xl:py-1.5 2xl:py-2 text-xs xl:text-sm 2xl:text-lg font-medium text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-300 relative group rounded-lg">
                        <span class="relative z-10">Home</span>
                        <span
                            class="absolute inset-0 bg-blue-50 dark:bg-blue-900/20 rounded-lg scale-0 group-hover:scale-100 transition-transform duration-300"></span>
                        <span
                            class="absolute -bottom-0.5 left-1/2 transform -translate-x-1/2 w-0 h-0.5 bg-gradient-to-r from-blue-500 to-indigo-500 group-hover:w-1/2 transition-all duration-300 rounded-full"></span>
                    </Link>

                    <Link href="/deals"
                        class="px-1.5 xl:px-3 2xl:px-4 py-1 xl:py-1.5 2xl:py-2 text-xs xl:text-sm 2xl:text-lg font-medium text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-300 relative group rounded-lg">
                        <span class="relative z-10 flex items-center gap-0.5 xl:gap-1">
                            Deals
                            <span
                                class="text-[8px] xl:text-[10px] 2xl:text-[11px] bg-red-500 text-white px-1 xl:px-1.5 2xl:px-2 py-0.5 rounded-full animate-pulse">Hot</span>
                        </span>
                        <span
                            class="absolute inset-0 bg-blue-50 dark:bg-blue-900/20 rounded-lg scale-0 group-hover:scale-100 transition-transform duration-300"></span>
                        <span
                            class="absolute -bottom-0.5 left-1/2 transform -translate-x-1/2 w-0 h-0.5 bg-gradient-to-r from-blue-500 to-indigo-500 group-hover:w-1/2 transition-all duration-300 rounded-full"></span>
                    </Link>

                    <Link :href="route('new-arrivals')"
                        class="px-1.5 xl:px-3 2xl:px-4 py-1 xl:py-1.5 2xl:py-2 text-xs xl:text-sm 2xl:text-lg font-medium text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-300 relative group rounded-lg">
                        <span class="relative z-10">New Arrivals</span>
                        <span
                            class="absolute inset-0 bg-blue-50 dark:bg-blue-900/20 rounded-lg scale-0 group-hover:scale-100 transition-transform duration-300"></span>
                        <span
                            class="absolute -bottom-0.5 left-1/2 transform -translate-x-1/2 w-0 h-0.5 bg-gradient-to-r from-blue-500 to-indigo-500 group-hover:w-1/2 transition-all duration-300 rounded-full"></span>
                    </Link>

                    <Link :href="route('contact')"
                        class="px-1.5 xl:px-3 2xl:px-4 py-1 xl:py-1.5 2xl:py-2 text-xs xl:text-sm 2xl:text-lg font-medium text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-300 relative group rounded-lg">
                        <span class="relative z-10">Contact</span>
                        <span
                            class="absolute inset-0 bg-blue-50 dark:bg-blue-900/20 rounded-lg scale-0 group-hover:scale-100 transition-transform duration-300"></span>
                        <span
                            class="absolute -bottom-0.5 left-1/2 transform -translate-x-1/2 w-0 h-0.5 bg-gradient-to-r from-blue-500 to-indigo-500 group-hover:w-1/2 transition-all duration-300 rounded-full"></span>
                    </Link>
                </div>

                <!-- Search Bar - Fully Responsive (Desktop) -->
                <div
                    class="hidden md:flex flex-1 max-w-[120px] sm:max-w-[140px] md:max-w-[180px] lg:max-w-[220px] xl:max-w-[260px] 2xl:max-w-sm mx-0.5 xs:mx-1 sm:mx-1 md:mx-2 lg:mx-2.5 xl:mx-3">
                    <div class="relative w-full">
                        <div
                            class="absolute inset-0 bg-gradient-to-r from-blue-400/5 to-indigo-400/5 rounded-full blur-2xl">
                        </div>
                        <div
                            class="relative flex items-center bg-gray-50 dark:bg-gray-800 rounded-full border border-gray-200 dark:border-gray-700 focus-within:border-blue-400 dark:focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-400/20 dark:focus-within:ring-blue-500/20 transition-all duration-300 hover:shadow-md">
                            <input v-model="globalSearch" type="text" placeholder="Search..."
                                class="w-full px-2 xs:px-2.5 sm:px-3 md:px-3.5 lg:px-4 py-1 xs:py-1.5 sm:py-2 md:py-2.5 bg-transparent text-gray-900 dark:text-white text-[10px] xs:text-xs sm:text-sm md:text-base placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none rounded-full">

                            <button
                                class="absolute right-0.5 xs:right-1 p-0.5 xs:p-1 sm:p-1.5 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors duration-300 rounded-full hover:bg-blue-50 dark:hover:bg-blue-900/20">
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="h-3 w-3 xs:h-3.5 xs:w-3.5 sm:h-4 sm:w-4 md:h-5 md:w-5" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons - Fully Responsive -->
                <div
                    class="flex items-center space-x-0.5 xs:space-x-1 sm:space-x-1 md:space-x-1.5 lg:space-x-2 xl:space-x-2.5">

                    <button @click="searchOpen = !searchOpen"
                        class="md:hidden p-1 xs:p-1.5 sm:p-2 rounded-lg text-gray-500 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-all duration-300">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="h-4 w-4 xs:h-5 xs:w-5 sm:h-5.5 sm:w-5.5" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </button>

                    <button @click="toggleDarkMode"
                        class="p-1 xs:p-1.5 sm:p-1.5 md:p-2 rounded-lg text-gray-500 dark:text-gray-400 hover:text-yellow-500 dark:hover:text-yellow-400 hover:bg-yellow-50 dark:hover:bg-yellow-900/20 transition-all duration-300 group relative"
                        :title="isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode'">
                        <svg v-if="isDark" xmlns="http://www.w3.org/2000/svg"
                            class="h-4 w-4 xs:h-4.5 xs:w-4.5 sm:h-5 sm:w-5 md:h-5.5 md:w-5.5 lg:h-6 lg:w-6" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <svg v-else xmlns="http://www.w3.org/2000/svg"
                            class="h-4 w-4 xs:h-4.5 xs:w-4.5 sm:h-5 sm:w-5 md:h-5.5 md:w-5.5 lg:h-6 lg:w-6" fill="none"
                            viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                        <span
                            class="absolute inset-0 rounded-lg bg-yellow-400/0 group-hover:bg-yellow-400/10 dark:group-hover:bg-yellow-400/5 transition-all duration-300 scale-0 group-hover:scale-100"></span>
                    </button>

                    <button @click="navigateToCompare" title="Compare"
                        class="relative p-1 xs:p-1.5 sm:p-1.5 md:p-2 text-gray-500 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-300 rounded-lg hover:bg-blue-50 dark:hover:bg-blue-900/20 group">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="h-3.5 w-3.5 xs:h-4 xs:w-4 sm:h-4.5 sm:w-4.5 md:h-5 md:w-5 lg:h-5.5 lg:w-5.5 xl:h-6 xl:w-6"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                        <span v-if="compareItems.length > 0"
                            class="absolute -top-0.5 -right-0.5 bg-gradient-to-r from-purple-500 to-indigo-500 text-white text-[8px] xs:text-[9px] sm:text-[10px] md:text-[11px] font-bold rounded-full h-3 w-3 xs:h-3.5 xs:w-3.5 sm:h-4 sm:w-4 md:h-5 md:w-5 flex items-center justify-center shadow-lg border-2 border-white dark:border-gray-900 transform group-hover:scale-110 transition-transform duration-300">
                            {{ compareItems.length }}
                        </span>
                    </button>

                    <button @click="wishlistModalOpen = true" title="Wishlist"
                        class="relative p-1 xs:p-1.5 sm:p-1.5 md:p-2 text-gray-500 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-300 rounded-lg hover:bg-blue-50 dark:hover:bg-blue-900/20 group">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="h-3.5 w-3.5 xs:h-4 xs:w-4 sm:h-4.5 sm:w-4.5 md:h-5 md:w-5 lg:h-5.5 lg:w-5.5 xl:h-6 xl:w-6"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                        </svg>
                        <span v-if="wishlistItems.length > 0"
                            class="absolute -top-0.5 -right-0.5 bg-gradient-to-r from-blue-500 to-indigo-500 text-white text-[8px] xs:text-[9px] sm:text-[10px] md:text-[11px] font-bold rounded-full h-3 w-3 xs:h-3.5 xs:w-3.5 sm:h-4 sm:w-4 md:h-5 md:w-5 flex items-center justify-center shadow-lg border-2 border-white dark:border-gray-900 transform group-hover:scale-110 transition-transform duration-300">
                            {{ wishlistItems.length }}
                        </span>
                    </button>

                    <button @click="cartModalOpen = true" title="Cart"
                        class="relative p-1 xs:p-1.5 sm:p-1.5 md:p-2 text-gray-500 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-300 rounded-lg hover:bg-blue-50 dark:hover:bg-blue-900/20 group">
                        <svg xmlns="http://www.w3.org/2000/svg"
                            class="h-3.5 w-3.5 xs:h-4 xs:w-4 sm:h-4.5 sm:w-4.5 md:h-5 md:w-5 lg:h-5.5 lg:w-5.5 xl:h-6 xl:w-6"
                            fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <span v-if="getCartCount > 0"
                            class="absolute -top-0.5 -right-0.5 bg-gradient-to-r from-blue-500 to-indigo-500 text-white text-[8px] xs:text-[9px] sm:text-[10px] md:text-[11px] font-bold rounded-full h-3 w-3 xs:h-3.5 xs:w-3.5 sm:h-4 sm:w-4 md:h-5 md:w-5 flex items-center justify-center shadow-lg border-2 border-white dark:border-gray-900 transform group-hover:scale-110 transition-transform duration-300">
                            {{ getCartCount }}
                        </span>
                    </button>

                    <div v-if="isLoggedIn" class="relative group ml-0.5 xs:ml-0.5 sm:ml-1">
                        <button
                            class="flex items-center space-x-0.5 xs:space-x-1 sm:space-x-1.5 p-0.5 xs:p-1 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-all duration-300 border border-transparent hover:border-gray-200 dark:hover:border-gray-700">
                            <div
                                class="w-5 h-5 xs:w-6 xs:h-6 sm:w-7 sm:h-7 md:w-8 md:h-8 lg:w-9 lg:h-9 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center shadow-md group-hover:shadow-lg transition-all duration-300">
                                <span
                                    class="text-white font-semibold text-[8px] xs:text-[10px] sm:text-xs md:text-sm lg:text-base">{{
                                        userInitials }}</span>
                            </div>
                            <span
                                class="hidden xs:hidden sm:inline-block text-[10px] xs:text-xs sm:text-sm md:text-base font-medium text-gray-700 dark:text-gray-300">{{
                                    userName }}</span>
                            <svg class="hidden xs:hidden sm:block w-2 h-2 xs:w-2.5 xs:h-2.5 sm:w-3 sm:h-3 md:w-4 md:h-4 text-gray-400 transition-transform duration-300 group-hover:rotate-180"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div
                            class="absolute right-0 mt-2 w-44 xs:w-48 sm:w-52 md:w-56 lg:w-60 xl:w-64 bg-white dark:bg-gray-800 rounded-xl shadow-2xl border border-gray-100 dark:border-gray-700 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 transform origin-top-right scale-95 group-hover:scale-100 z-50 overflow-hidden">
                            <div
                                class="px-2.5 xs:px-3 sm:px-3.5 md:px-4 py-2 xs:py-2.5 sm:py-3 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-gray-700 dark:to-gray-700/50 border-b border-gray-100 dark:border-gray-700">
                                <p
                                    class="text-xs xs:text-sm sm:text-base font-semibold text-gray-900 dark:text-white truncate">
                                    {{ user?.name }}</p>
                                <p
                                    class="text-[10px] xs:text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                    {{ user?.email }}</p>
                            </div>

                            <div class="p-1 xs:p-1.5 space-y-0.5">
                                <Link :href="route('profile.edit')"
                                    class="flex items-center space-x-2 xs:space-x-2.5 sm:space-x-3 px-2 xs:px-2.5 sm:px-3 py-1.5 xs:py-2 sm:py-2.5 text-[10px] xs:text-xs sm:text-sm md:text-base text-gray-700 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-all duration-200 group">
                                    <svg class="w-3 h-3 xs:w-3.5 xs:h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-400 group-hover:text-blue-500 transition-colors"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    <span>My Profile</span>
                                </Link>

                                <Link href="/orders"
                                    class="flex items-center space-x-2 xs:space-x-2.5 sm:space-x-3 px-2 xs:px-2.5 sm:px-3 py-1.5 xs:py-2 sm:py-2.5 text-[10px] xs:text-xs sm:text-sm md:text-base text-gray-700 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-all duration-200 group">
                                    <svg class="w-3 h-3 xs:w-3.5 xs:h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-400 group-hover:text-blue-500 transition-colors"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                    </svg>
                                    <span>My Orders</span>
                                </Link>

                                <Link v-if="isAdmin" :href="route('dashboard')"
                                    class="flex items-center space-x-2 xs:space-x-2.5 sm:space-x-3 px-2 xs:px-2.5 sm:px-3 py-1.5 xs:py-2 sm:py-2.5 text-[10px] xs:text-xs sm:text-sm md:text-base text-gray-700 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-all duration-200 group">
                                    <svg class="w-3 h-3 xs:w-3.5 xs:h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-400 group-hover:text-blue-500 transition-colors"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                    </svg>
                                    <span>Admin Dashboard</span>
                                    <span
                                        class="ml-auto text-[7px] xs:text-[8px] sm:text-[9px] md:text-[10px] lg:text-[11px] bg-purple-100 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 px-1 xs:px-1.5 sm:px-2 py-0.5 rounded-full">Admin</span>
                                </Link>
                            </div>

                            <div class="border-t border-gray-100 dark:border-gray-700 my-0.5 xs:my-1"></div>

                            <div class="p-1 xs:p-1.5">
                                <button @click="logout"
                                    class="flex items-center space-x-2 xs:space-x-2.5 sm:space-x-3 w-full text-left px-2 xs:px-2.5 sm:px-3 py-1.5 xs:py-2 sm:py-2.5 text-[10px] xs:text-xs sm:text-sm md:text-base text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-all duration-200 group">
                                    <svg class="w-3 h-3 xs:w-3.5 xs:h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-red-400 group-hover:text-red-500 transition-colors"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    <span>Logout</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div v-else class="flex items-center space-x-0.5 xs:space-x-1 sm:space-x-1.5 md:space-x-2">
                        <Link v-if="canLogin" :href="route('login')"
                            class="px-1.5 xs:px-2 sm:px-2.5 md:px-3 lg:px-4 py-0.5 xs:py-1 sm:py-1.5 md:py-2 text-[9px] xs:text-[10px] sm:text-xs md:text-sm lg:text-base font-medium text-gray-700 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-300 rounded-lg hover:bg-blue-50 dark:hover:bg-blue-900/20 whitespace-nowrap">
                            Sign In
                        </Link>
                        <Link v-if="canRegister" :href="route('register')"
                            class="px-2 xs:px-2.5 sm:px-3 md:px-4 lg:px-5 py-0.5 xs:py-1 sm:py-1.5 md:py-2 text-[9px] xs:text-[10px] sm:text-xs md:text-sm lg:text-base font-medium bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-lg transition-all duration-300 shadow-md hover:shadow-lg transform hover:-translate-y-0.5 whitespace-nowrap relative overflow-hidden group">
                            <span class="relative z-10">Get Started</span>
                            <div
                                class="absolute inset-0 bg-gradient-to-r from-blue-500 to-indigo-500 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                            </div>
                        </Link>
                    </div>

                    <button @click="mobileMenuOpen = !mobileMenuOpen"
                        class="lg:hidden xl:hidden 2xl:hidden p-1 xs:p-1.5 sm:p-2 rounded-lg text-gray-500 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-all duration-300 ml-0.5">
                        <svg v-if="!mobileMenuOpen" class="h-4 w-4 xs:h-5 xs:w-5 sm:h-5.5 sm:w-5.5 md:h-6 md:w-6"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <svg v-else class="h-4 w-4 xs:h-5 xs:w-5 sm:h-5.5 sm:w-5.5 md:h-6 md:w-6" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div v-show="searchOpen"
                class="md:hidden py-1.5 xs:py-2 border-t border-gray-100 dark:border-gray-800">
                <div class="relative w-full">
                    <input v-model="globalSearch" type="text" placeholder="Search products..."
                        class="w-full px-3 xs:px-4 py-1.5 xs:py-2 sm:py-2.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-xs xs:text-sm sm:text-base focus:outline-none focus:ring-2 focus:ring-blue-400 focus:border-transparent transition-all">
                    <button @click="searchOpen = false"
                        class="absolute right-2 xs:right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                        <svg class="w-4 h-4 xs:w-5 xs:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div v-show="mobileMenuOpen"
                class="lg:hidden xl:hidden 2xl:hidden py-2 xs:py-3 border-t border-gray-100 dark:border-gray-800">
                <div class="space-y-0.5 xs:space-y-1">
                    <Link href="/"
                        class="block px-2.5 xs:px-3 py-2 xs:py-2.5 sm:py-3 text-xs xs:text-sm sm:text-base text-gray-700 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors">
                        Home</Link>
                    <Link href="/deals"
                        class="block px-2.5 xs:px-3 py-2 xs:py-2.5 sm:py-3 text-xs xs:text-sm sm:text-base text-gray-700 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors flex items-center gap-1.5 xs:gap-2">
                        Deals
                        <span
                            class="text-[8px] xs:text-[9px] sm:text-[10px] lg:text-[11px] bg-red-500 text-white px-1.5 xs:px-2 py-0.5 rounded-full animate-pulse">Hot</span>
                    </Link>
                    <Link :href="route('new-arrivals')"
                        class="block px-2.5 xs:px-3 py-2 xs:py-2.5 sm:py-3 text-xs xs:text-sm sm:text-base text-gray-700 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors">
                        New Arrivals</Link>
                    <Link :href="route('contact')"
                        class="block px-2.5 xs:px-3 py-2 xs:py-2.5 sm:py-3 text-xs xs:text-sm sm:text-base text-gray-700 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors">
                        Contact</Link>
                    <button @click="navigateToCompare"
                        class="block w-full text-left px-2.5 xs:px-3 py-2 xs:py-2.5 sm:py-3 text-xs xs:text-sm sm:text-base text-gray-700 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors flex items-center justify-between">
                        <span>Compare</span>
                        <span v-if="compareItems.length > 0"
                            class="bg-gradient-to-r from-purple-500 to-indigo-500 text-white text-[8px] xs:text-[9px] sm:text-[10px] lg:text-[11px] font-bold rounded-full h-4 w-4 xs:h-4.5 xs:w-4.5 sm:h-5 sm:w-5 flex items-center justify-center">
                            {{ compareItems.length }}
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content - Full Width -->
    <div class="bg-gray-50 dark:bg-gray-900 min-h-screen pt-16 lg:pt-20">
        <div class="w-full px-3 sm:px-4 md:px-6 lg:px-8 xl:px-10 2xl:px-12 py-4 sm:py-6 md:py-8 lg:py-10">
            <slot />
        </div>
    </div>

    <!-- Footer - Professional & Premium (সব ব্যাকএন্ড থেকে) -->
    <footer class="w-full bg-white dark:bg-gray-900 border-t border-gray-100 dark:border-gray-800">
        <div class="w-full px-3 sm:px-4 md:px-6 lg:px-8 xl:px-10 2xl:px-12 py-8 sm:py-10 md:py-12 lg:py-14">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 sm:gap-10 lg:gap-12">

                <!-- Company Info - ব্যাকএন্ড থেকে -->
                <div class="col-span-1 sm:col-span-2 lg:col-span-1">
                    <div class="flex items-center space-x-3 mb-4 group">
                        <div class="relative">
                            <div
                                class="relative bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-gray-800 dark:to-gray-700 rounded-xl p-2 shadow-md group-hover:shadow-xl transition-all duration-500 group-hover:scale-105 border border-blue-100 dark:border-gray-700">
                                <img :src="storeLogo" :alt="storeName" class="h-10 w-auto rounded-lg object-cover">
                            </div>
                            <div
                                class="absolute -inset-0.5 rounded-xl bg-gradient-to-r from-blue-400/30 to-indigo-400/30 blur-md group-hover:blur-lg transition-all duration-500 opacity-0 group-hover:opacity-100">
                            </div>
                        </div>
                        <div class="flex flex-col">
                            <span class="text-xl font-bold tracking-tight">
                                <span
                                    class="bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-600 bg-clip-text text-transparent dark:from-blue-400 dark:via-indigo-400 dark:to-blue-400">
                                    {{ storeName }}
                                </span>
                            </span>
                        </div>
                    </div>

                    <p class="text-gray-600 dark:text-gray-400 text-sm leading-relaxed mb-4">
                        {{ storeTagline }}
                    </p>

                    <!-- ========== সোশ্যাল লিংক - সমাধানকৃত (v-for এবং v-if আলাদা) ========== -->
                    <div class="flex space-x-3">
                        <template v-if="activeSocialLinks.length > 0">
                            <a 
                                v-for="link in activeSocialLinks" 
                                :key="link.id"
                                :href="link.url" 
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-9 h-9 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 hover:bg-blue-500 hover:text-white transition-all duration-300 flex items-center justify-center transform hover:scale-110 hover:-translate-y-0.5 shadow-sm hover:shadow-lg"
                                :title="getSocialLabel(link.platform)">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                    <path :d="getSocialIcon(link.platform)" />
                                </svg>
                            </a>
                        </template>
                        <div v-else class="text-gray-400 dark:text-gray-500 text-sm">
                            Connect with us
                        </div>
                    </div>
                </div>

                <!-- Quick Links -->
                <div>
                    <h3 class="text-gray-900 dark:text-white font-semibold text-sm mb-4">Quick Links</h3>
                    <ul class="space-y-2">
                        <li>
                            <Link href="/"
                                class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-sm transition-all duration-300 hover:translate-x-1 inline-block">
                                Home</Link>
                        </li>
                        <li>
                            <Link href="/deals"
                                class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-sm transition-all duration-300 hover:translate-x-1 inline-block">
                                Deals</Link>
                        </li>
                        <li>
                            <Link :href="route('new-arrivals')"
                                class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-sm transition-all duration-300 hover:translate-x-1 inline-block">
                                New Arrivals</Link>
                        </li>
                        <li>
                            <Link :href="route('contact')"
                                class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-sm transition-all duration-300 hover:translate-x-1 inline-block">
                                Contact Us</Link>
                        </li>
                    </ul>
                </div>

                <!-- Customer Service -->
                <div>
                    <h3 class="text-gray-900 dark:text-white font-semibold text-sm mb-4">Customer Service</h3>
                    <ul class="space-y-2">
                        <li>
                            <Link :href="route('contact')"
                                class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-sm transition-all duration-300 hover:translate-x-1 inline-block">
                                Contact Us</Link>
                        </li>
                        <li><a href="#"
                                class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-sm transition-all duration-300 hover:translate-x-1 inline-block">FAQs</a>
                        </li>
                        <li><a href="#"
                                class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-sm transition-all duration-300 hover:translate-x-1 inline-block">Shipping
                                Policy</a></li>
                        <li><a href="#"
                                class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-sm transition-all duration-300 hover:translate-x-1 inline-block">Returns
                                & Refunds</a></li>
                    </ul>
                </div>

                <!-- Contact Info - ব্যাকএন্ড থেকে -->
                <div>
                    <h3 class="text-gray-900 dark:text-white font-semibold text-sm mb-4">Contact Info</h3>
                    <ul class="space-y-3">
                        <li class="flex items-start space-x-3 text-gray-600 dark:text-gray-400 text-sm">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span class="break-words">{{ storeAddress }}, {{ storeCountry }}</span>
                        </li>
                        <li class="flex items-center space-x-3 text-gray-600 dark:text-gray-400 text-sm">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <span>{{ storePhone }}</span>
                        </li>
                        <li class="flex items-center space-x-3 text-gray-600 dark:text-gray-400 text-sm">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span class="break-words">{{ storeEmail }}</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Bottom Bar -->
            <div
                class="border-t border-gray-200 dark:border-gray-800 mt-8 pt-6 flex flex-col sm:flex-row items-center justify-between gap-3">
                <p class="text-gray-600 dark:text-gray-400 text-sm text-center sm:text-left">
                    &copy; {{ new Date().getFullYear() }} <span class="font-semibold text-gray-800 dark:text-gray-200">{{ storeName }}</span>. All rights
                    reserved. Made with ❤️ in Bangladesh
                </p>
                <div class="flex flex-wrap items-center justify-center gap-3">
                    <span class="text-[10px] text-gray-500 dark:text-gray-500 flex items-center gap-1">
                        <svg class="w-4 h-4 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 1.944A11.954 11.954 0 012.166 5C2.056 5.649 2 6.319 2 7c0 5.225 3.34 9.67 8 11.317C14.66 16.67 18 12.225 18 7c0-.681-.057-1.35-.166-2A11.954 11.954 0 0110 1.944zM11 14a1 1 0 11-2 0 1 1 0 012 0zm0-7a1 1 0 10-2 0v3a1 1 0 102 0V7z"
                                clip-rule="evenodd" />
                        </svg>
                        Secured by SSL
                    </span>
                    <span class="text-gray-300 dark:text-gray-600 hidden sm:inline">|</span>
                    <span v-if="laravelVersion" class="text-[10px] text-gray-500 dark:text-gray-500">
                        Laravel v{{ laravelVersion }} (PHP v{{ phpVersion }})
                    </span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Cart Modal -->
    <div v-if="cartModalOpen" @click="closeModalOnOutsideClick($event, 'cart')"
        class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-2 sm:p-4">
        <div
            class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-2xl max-w-2xl w-full max-h-[95vh] sm:max-h-[90vh] overflow-hidden animate-scaleIn">

            <div class="flex items-center justify-between p-3 sm:p-4 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center gap-1.5 sm:gap-2 min-w-0">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <h2 class="text-base sm:text-xl font-bold text-gray-900 dark:text-white truncate">Your Cart</h2>
                    <span
                        class="bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 px-1.5 sm:px-2 py-0.5 rounded-full text-[10px] sm:text-sm flex-shrink-0">
                        {{ cartItems.length }}
                    </span>
                </div>
                <button @click="cartModalOpen = false"
                    class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors p-1 -m-1 flex-shrink-0">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-2 sm:p-4 space-y-2 sm:space-y-3 max-h-[50vh] sm:max-h-[60vh]">
                <div v-if="cartItems.length === 0" class="text-center py-8 sm:py-12">
                    <svg class="w-16 h-16 sm:w-24 sm:h-24 mx-auto text-gray-400 mb-3 sm:mb-4" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <p class="text-gray-500 dark:text-gray-400 text-base sm:text-lg">Your cart is empty</p>
                    <button @click="cartModalOpen = false"
                        class="mt-3 sm:mt-4 px-4 sm:px-6 py-1.5 sm:py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm sm:text-base">
                        Start Shopping
                    </button>
                </div>

                <div v-for="item in cartItems" :key="item.id"
                    class="flex flex-col sm:flex-row gap-2 sm:gap-4 p-2.5 sm:p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl hover:shadow-md transition-all">
                    <div class="flex gap-2 sm:gap-4 flex-1 min-w-0">
                        <img :src="item.main_image || 'https://via.placeholder.com/80x80?text=Product'"
                            :alt="item.product_name"
                            class="w-16 h-16 sm:w-20 sm:h-20 object-cover rounded-lg flex-shrink-0" />
                        <div class="flex-1 min-w-0">
                            <h3
                                class="font-semibold text-gray-900 dark:text-white text-xs sm:text-sm md:text-base truncate">
                                {{ item.product_name }}
                            </h3>
                            <p class="text-blue-600 dark:text-blue-400 font-bold text-sm sm:text-base mt-0.5 sm:mt-1">
                                {{ formatPrice(item.price) }}
                            </p>
                            <p class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5">Stock: {{
                                item.stock || 0 }}</p>
                            <div class="flex items-center gap-1.5 sm:gap-2 mt-1.5 sm:mt-2">
                                <button @click="updateQuantity(item.id, item.quantity - 1)"
                                    class="w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-gray-200 dark:bg-gray-600 hover:bg-blue-500 hover:text-white transition-colors flex items-center justify-center text-xs sm:text-sm">
                                    −
                                </button>
                                <span
                                    class="text-gray-900 dark:text-white font-medium text-sm sm:text-base w-6 sm:w-8 text-center">
                                    {{ item.quantity }}
                                </span>
                                <button @click="updateQuantity(item.id, item.quantity + 1)"
                                    :disabled="item.quantity >= item.stock"
                                    class="w-6 h-6 sm:w-7 sm:h-7 rounded-full bg-gray-200 dark:bg-gray-600 hover:bg-blue-500 hover:text-white transition-colors flex items-center justify-center text-xs sm:text-sm disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-gray-200 dark:disabled:hover:bg-gray-600">
                                    +
                                </button>
                            </div>
                            <p v-if="item.quantity >= item.stock" class="text-[10px] sm:text-xs text-red-500 mt-0.5">
                                Max stock reached
                            </p>
                        </div>
                    </div>
                    <div
                        class="flex sm:flex-col items-center sm:items-end justify-between sm:justify-start gap-2 sm:gap-1 pt-1 sm:pt-0 border-t sm:border-t-0 border-gray-200 dark:border-gray-600 sm:border-none">
                        <p class="font-bold text-gray-900 dark:text-white text-sm sm:text-base">
                            {{ formatPrice(item.price * item.quantity) }}
                        </p>
                        <button @click="removeFromCart(item.id)"
                            class="text-red-500 hover:text-red-700 text-[10px] sm:text-sm font-medium">
                            Remove
                        </button>
                    </div>
                </div>
            </div>

            <div v-if="cartItems.length > 0"
                class="border-t border-gray-200 dark:border-gray-700 p-3 sm:p-4 space-y-2 sm:space-y-3">
                <div class="flex justify-between items-center">
                    <span class="text-sm sm:text-base font-medium text-gray-600 dark:text-gray-400">Total:</span>
                    <span class="text-lg sm:text-xl md:text-2xl font-bold text-blue-600 dark:text-blue-400">
                        {{ formatPrice(cartTotal) }}
                    </span>
                </div>
                <div class="flex flex-col-reverse sm:flex-row gap-2 sm:gap-3">
                    <button @click="cartModalOpen = false"
                        class="w-full sm:flex-1 px-3 sm:px-4 py-1.5 sm:py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition text-sm sm:text-base order-2 sm:order-1">
                        Continue Shopping
                    </button>
                    <button @click="handleCheckout"
                        class="w-full sm:flex-1 px-3 sm:px-4 py-1.5 sm:py-2 bg-gradient-to-r from-blue-600 to-blue-500 text-white rounded-lg hover:from-blue-700 hover:to-blue-600 transition text-center text-sm sm:text-base order-1 sm:order-2">
                        Proceed to Checkout
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Wishlist Modal -->
    <div v-if="wishlistModalOpen" @click="closeModalOnOutsideClick($event, 'wishlist')"
        class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-hidden animate-scaleIn">
            <div class="flex items-center justify-between p-4 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center space-x-2">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                    </svg>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Your Wishlist</h2>
                    <span
                        class="bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 px-2 py-0.5 rounded-full text-sm">{{
                            wishlistItems.length }} items</span>
                </div>
                <button @click="wishlistModalOpen = false"
                    class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 space-y-3 max-h-[60vh]">
                <div v-if="wishlistItems.length === 0" class="text-center py-12">
                    <svg class="w-24 h-24 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                    </svg>
                    <p class="text-gray-500 dark:text-gray-400 text-lg">Your wishlist is empty</p>
                    <button @click="wishlistModalOpen = false"
                        class="mt-4 px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">Start
                        Shopping</button>
                </div>

                <div v-for="item in wishlistItems" :key="item.id"
                    class="flex gap-4 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl hover:shadow-md transition-all">
                    <img :src="item.main_image || 'https://via.placeholder.com/80x80?text=Product'"
                        :alt="item.product_name" class="w-20 h-20 object-cover rounded-lg">
                    <div class="flex-1">
                        <h3 class="font-semibold text-gray-900 dark:text-white">{{ item.product_name }}</h3>
                        <p class="text-blue-600 dark:text-blue-400 font-bold mt-1">{{ formatPrice(item.price) }}</p>
                    </div>
                    <div class="text-right space-y-2">
                        <button @click="moveToCart(item)"
                            class="bg-gradient-to-r from-blue-600 to-blue-500 text-white px-3 py-1 rounded-lg text-sm hover:from-blue-700 hover:to-blue-600 transition">Add
                            to Cart</button>
                        <div>
                            <button @click="removeFromWishlist(item.id)"
                                class="text-red-500 hover:text-red-700 text-sm">Remove</button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="wishlistItems.length > 0" class="border-t border-gray-200 dark:border-gray-700 p-4">
                <button @click="wishlistModalOpen = false"
                    class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">Continue
                    Shopping</button>
            </div>
        </div>
    </div>

</template>

<style scoped>
@keyframes pulse {

    0%,
    100% {
        opacity: 1;
    }

    50% {
        opacity: 0.7;
    }
}

@keyframes scaleIn {
    from {
        opacity: 0;
        transform: scale(0.95);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }
}

.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

.animate-scaleIn {
    animation: scaleIn 0.2s ease-out;
}

.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 300ms;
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

.dark ::-webkit-scrollbar-track {
    background: #1f2937;
}

.dark ::-webkit-scrollbar-thumb {
    background: #4b5563;
}

.dark ::-webkit-scrollbar-thumb:hover {
    background: #6b7280;
}
</style>