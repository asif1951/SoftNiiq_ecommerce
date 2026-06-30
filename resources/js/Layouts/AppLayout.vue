<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted, watch } from 'vue';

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
    // নতুন props যোগ করা হলো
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

const formatPrice = (price) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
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

onMounted(() => {
    console.log('🚀 Navigation component mounted');
    console.log('🔍 Is logged in:', isLoggedIn.value);
    console.log('🔍 User:', user.value);
    
    loadCartData();
    window.addEventListener('storage', handleStorageChange);
    window.addEventListener('cart-updated', handleStorageChange);
    window.addEventListener('wishlist-updated', handleStorageChange);
    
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
    <!-- Navbar -->
    <nav class="bg-white/95 dark:bg-gray-900/95 backdrop-blur-md shadow-lg fixed top-0 w-full z-50 border-b border-gray-200/50 dark:border-gray-700/50">
        <div class="max-w-full mx-auto px-3 sm:px-4 md:px-6 lg:px-8 xl:px-12 2xl:px-16">
            <div class="flex justify-between items-center h-14 sm:h-16 lg:h-20">
                
                <!-- Logo and Brand Name -->
                <Link href="/" class="flex items-center space-x-1.5 sm:space-x-2 flex-shrink-0 group">
                    <div class="relative">
                        <img 
                            src="/logo.jpeg" 
                            alt="SoftNiiq" 
                            class="h-8 w-auto sm:h-9 md:h-10 lg:h-12 transition-transform duration-300 group-hover:scale-105"
                        >
                        <div class="absolute -inset-1 bg-blue-500/20 blur-xl rounded-full opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
                    </div>
                    <span class="text-base sm:text-lg md:text-xl lg:text-2xl xl:text-3xl font-extrabold bg-gradient-to-r from-blue-600 via-blue-500 to-cyan-500 bg-clip-text text-transparent dark:from-blue-400 dark:via-blue-300 dark:to-cyan-300 whitespace-nowrap">
                        SoftNiiq
                    </span>
                </Link>

                <!-- Navigation Links -->
                <div class="hidden lg:flex items-center space-x-1 xl:space-x-2 2xl:space-x-3">
                    <Link href="/" class="px-3 xl:px-4 py-2 text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 font-medium transition-colors relative group text-sm xl:text-base">
                        Home
                        <span class="absolute bottom-0 left-1/2 transform -translate-x-1/2 w-0 h-0.5 bg-blue-600 group-hover:w-full transition-all duration-300"></span>
                    </Link>
                    <Link href="/deals" class="px-3 xl:px-4 py-2 text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 font-medium transition-colors relative group text-sm xl:text-base">
                        Deals
                        <span class="absolute bottom-0 left-1/2 transform -translate-x-1/2 w-0 h-0.5 bg-blue-600 group-hover:w-full transition-all duration-300"></span>
                    </Link>
                    <Link :href="route('new-arrivals')" class="px-3 xl:px-4 py-2 text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 font-medium transition-colors relative group text-sm xl:text-base">
                        New Arrivals
                        <span class="absolute bottom-0 left-1/2 transform -translate-x-1/2 w-0 h-0.5 bg-blue-600 group-hover:w-full transition-all duration-300"></span>
                    </Link>
                    <Link :href="route('contact')" class="px-3 xl:px-4 py-2 text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 font-medium transition-colors relative group text-sm xl:text-base">
                        Contact Us
                        <span class="absolute bottom-0 left-1/2 transform -translate-x-1/2 w-0 h-0.5 bg-blue-600 group-hover:w-full transition-all duration-300"></span>
                    </Link>
                </div>

                <!-- Search Bar -->
                <div class="hidden md:flex flex-1 max-w-xs sm:max-w-sm md:max-w-md lg:max-w-lg xl:max-w-xl mx-2 md:mx-3 lg:mx-4">
                    <div class="relative w-full group">
                        <input 
                            type="text" 
                            placeholder="Search products..." 
                            class="w-full px-3 sm:px-4 py-1.5 sm:py-2 rounded-full border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm sm:text-base focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 group-hover:shadow-md"
                        >
                        <button class="absolute right-2 sm:right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-blue-500 transition-colors duration-300">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 sm:h-5 sm:w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </button>
                    </div>
                </div>

                <button @click="searchOpen = !searchOpen" class="md:hidden p-1.5 sm:p-2 text-gray-600 dark:text-gray-300 hover:text-blue-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </button>

                <!-- Right Side Icons -->
                <div class="flex items-center space-x-0.5 sm:space-x-1 md:space-x-2 lg:space-x-3">
                    
                    <Link href="/compare" class="hidden lg:flex p-1.5 md:p-2 text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-300 hover:scale-110">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 md:h-5 md:w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                    </Link>

                    <button @click="wishlistModalOpen = true" class="relative p-1.5 sm:p-2 text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-300 hover:scale-110">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 sm:h-5 sm:w-5 md:h-5 md:w-5 lg:h-6 lg:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                        </svg>
                        <span v-if="wishlistItems.length > 0" class="absolute -top-0.5 -right-0.5 sm:-top-1 sm:-right-1 bg-gradient-to-r from-blue-500 to-blue-600 text-white text-[10px] sm:text-xs rounded-full h-3.5 w-3.5 sm:h-5 sm:w-5 flex items-center justify-center shadow-lg">{{ wishlistItems.length }}</span>
                    </button>

                    <button @click="cartModalOpen = true" class="relative p-1.5 sm:p-2 text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-300 hover:scale-110">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 sm:h-5 sm:w-5 md:h-5 md:w-5 lg:h-6 lg:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <span v-if="getCartCount > 0" class="absolute -top-0.5 -right-0.5 sm:-top-1 sm:-right-1 bg-gradient-to-r from-blue-500 to-blue-600 text-white text-[10px] sm:text-xs rounded-full h-3.5 w-3.5 sm:h-5 sm:w-5 flex items-center justify-center shadow-lg">{{ getCartCount }}</span>
                    </button>

                    <div v-if="isLoggedIn" class="relative group ml-0 sm:ml-1">
                        <button class="flex items-center space-x-1 sm:space-x-2 p-1 rounded-full hover:bg-gray-100 dark:hover:bg-gray-800 transition-all duration-300">
                            <div class="w-6 h-6 sm:w-7 sm:h-7 md:w-8 md:h-8 lg:w-9 lg:h-9 rounded-full bg-gradient-to-br from-blue-500 to-blue-600 flex items-center justify-center shadow-md group-hover:shadow-lg transition-all duration-300">
                                <span class="text-white font-semibold text-xs sm:text-sm">
                                    {{ userInitials }}
                                </span>
                            </div>
                            <span class="hidden md:inline-block text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300">
                                {{ userName }}
                            </span>
                            <svg class="hidden md:block w-3 h-3 sm:w-4 sm:h-4 text-gray-500 transition-transform duration-300 group-hover:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        
                        <div class="absolute right-0 mt-2 sm:mt-3 w-56 sm:w-64 bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl shadow-2xl py-2 border border-gray-100 dark:border-gray-700 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 transform origin-top-right scale-95 group-hover:scale-100 z-50">
                            <div class="px-3 sm:px-4 py-2 sm:py-3 border-b border-gray-100 dark:border-gray-700">
                                <p class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white truncate">{{ user?.name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 sm:mt-1 truncate">{{ user?.email }}</p>
                            </div>
                            <Link :href="route('profile.edit')" class="flex items-center space-x-2 sm:space-x-3 px-3 sm:px-4 py-2 sm:py-2.5 text-xs sm:text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                                <span>My Profile</span>
                            </Link>
                            <Link href="/orders" class="flex items-center space-x-2 sm:space-x-3 px-3 sm:px-4 py-2 sm:py-2.5 text-xs sm:text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                </svg>
                                <span>My Orders</span>
                            </Link>
                            <Link v-if="isAdmin" :href="route('dashboard')" class="flex items-center space-x-2 sm:space-x-3 px-3 sm:px-4 py-2 sm:py-2.5 text-xs sm:text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                </svg>
                                <span>Admin Dashboard</span>
                            </Link>
                            <hr class="my-1 sm:my-2 border-gray-100 dark:border-gray-700">
                            <button @click="logout" class="flex items-center space-x-2 sm:space-x-3 w-full text-left px-3 sm:px-4 py-2 sm:py-2.5 text-xs sm:text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                <span>Logout</span>
                            </button>
                        </div>
                    </div>

                    <div v-else class="flex items-center space-x-1 sm:space-x-2 md:space-x-3">
                        <Link
                            v-if="canLogin"
                            :href="route('login')"
                            class="px-2 sm:px-3 md:px-4 py-1 sm:py-1.5 md:py-2 text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 hover:text-blue-600 dark:hover:text-blue-400 transition-all duration-300 whitespace-nowrap"
                        >
                            Sign In
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="px-3 sm:px-4 md:px-5 py-1 sm:py-1.5 md:py-2 text-xs sm:text-sm font-medium bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-700 hover:to-blue-600 text-white rounded-full transition-all duration-300 shadow-md hover:shadow-lg transform hover:scale-105 whitespace-nowrap"
                        >
                            Sign Up
                        </Link>
                    </div>

                    <button @click="mobileMenuOpen = !mobileMenuOpen" class="lg:hidden p-1.5 sm:p-2 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition-all duration-300 ml-0.5 sm:ml-1">
                        <svg v-if="!mobileMenuOpen" class="h-5 w-5 sm:h-6 sm:w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <svg v-else class="h-5 w-5 sm:h-6 sm:w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div v-show="searchOpen" class="md:hidden py-2 sm:py-3 border-t border-gray-100 dark:border-gray-800">
                <div class="relative w-full">
                    <input 
                        type="text" 
                        placeholder="Search products..." 
                        class="w-full px-3 sm:px-4 py-1.5 sm:py-2 rounded-full border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800 text-gray-900 dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    >
                    <button class="absolute right-2 sm:right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-blue-500">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 sm:h-5 sm:w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </button>
                </div>
            </div>

            <div v-show="mobileMenuOpen" class="lg:hidden py-3 sm:py-4 border-t border-gray-100 dark:border-gray-800 space-y-1 sm:space-y-2">
                <Link href="/" class="block px-3 py-2 text-sm sm:text-base text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 rounded-lg transition-colors">Home</Link>
                <Link href="/deals" class="block px-3 py-2 text-sm sm:text-base text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 rounded-lg transition-colors">Deals</Link>
                <Link :href="route('new-arrivals')" class="block px-3 py-2 text-sm sm:text-base text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 rounded-lg transition-colors">New Arrivals</Link>
                <Link :href="route('contact')" class="block px-3 py-2 text-sm sm:text-base text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 rounded-lg transition-colors">Contact Us</Link>
                <Link href="/compare" class="block px-3 py-2 text-sm sm:text-base text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-800 rounded-lg transition-colors">Compare</Link>
            </div>
        </div>
    </nav>

    <!-- Main Content - Full Width (removed max-w-7xl) -->
    <div class="bg-gray-50 dark:bg-gray-900 min-h-screen pt-16 lg:pt-20">
        <div class="w-full px-3 sm:px-4 md:px-6 lg:px-8 xl:px-10 2xl:px-12 py-4 sm:py-6 md:py-8 lg:py-10">
            <slot />
        </div>
    </div>

    <!-- Footer - Full Width and Responsive -->
    <footer class="w-full bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800">
        <div class="w-full px-3 sm:px-4 md:px-6 lg:px-8 xl:px-10 2xl:px-12 py-6 sm:py-8 md:py-10 lg:py-12">
            <!-- Main Footer Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-8 md:gap-10 lg:gap-12">
                
                <!-- Company Info -->
                <div class="col-span-1 sm:col-span-2 lg:col-span-1">
                    <div class="flex items-center space-x-2 mb-3 sm:mb-4">
                        <img 
                            src="/logo.jpeg" 
                            alt="SoftNiiq" 
                            class="h-8 w-auto sm:h-9 md:h-10"
                        >
                        <span class="text-base sm:text-lg md:text-xl font-bold bg-gradient-to-r from-blue-600 to-cyan-500 bg-clip-text text-transparent">
                            SoftNiiq
                        </span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-400 text-xs sm:text-sm leading-relaxed mb-3 sm:mb-4">
                        Your trusted e-commerce destination for quality products at affordable prices. Shop with confidence and experience the best online shopping.
                    </p>
                    <div class="flex space-x-3 sm:space-x-4">
                        <a href="#" class="text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors transform hover:scale-110 duration-300">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.99h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"/>
                            </svg>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors transform hover:scale-110 duration-300">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.937 4.937 0 004.604 3.417 9.868 9.868 0 01-6.102 2.104c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 0021.647-4.506 13.944 13.944 0 001.952-5.143c.95-3.45 1.477-6.95 1.477-10.632 0-.688-.021-1.372-.063-2.052A9.935 9.935 0 0024 4.59z"/>
                            </svg>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors transform hover:scale-110 duration-300">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.162-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.12.112.225.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.393.165-1.47-.681-2.389-2.818-2.389-4.537 0-3.692 2.684-7.083 7.736-7.083 4.061 0 7.217 2.891 7.217 6.757 0 4.033-2.537 7.281-6.061 7.281-1.183 0-2.295-.617-2.675-1.349 0 0-.584 2.223-.727 2.768-.264 1.014-.976 2.283-1.456 3.057 1.094.333 2.257.517 3.468.517 6.62 0 11.988-5.367 11.988-11.987C24 5.369 18.623 0 12.017 0z"/>
                            </svg>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors transform hover:scale-110 duration-300">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- Quick Links -->
                <div>
                    <h3 class="text-gray-900 dark:text-white font-semibold text-sm sm:text-base mb-3 sm:mb-4">Quick Links</h3>
                    <ul class="space-y-1.5 sm:space-y-2">
                        <li><Link href="/" class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-xs sm:text-sm transition-colors hover:translate-x-1 transform duration-300 inline-block">Home</Link></li>
                        <li><Link href="/deals" class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-xs sm:text-sm transition-colors hover:translate-x-1 transform duration-300 inline-block">Deals</Link></li>
                        <li><Link :href="route('new-arrivals')" class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-xs sm:text-sm transition-colors hover:translate-x-1 transform duration-300 inline-block">New Arrivals</Link></li>
                        <li><Link :href="route('contact')" class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-xs sm:text-sm transition-colors hover:translate-x-1 transform duration-300 inline-block">Contact Us</Link></li>
                        <li><Link href="/compare" class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-xs sm:text-sm transition-colors hover:translate-x-1 transform duration-300 inline-block">Compare</Link></li>
                    </ul>
                </div>

                <!-- Customer Service -->
                <div>
                    <h3 class="text-gray-900 dark:text-white font-semibold text-sm sm:text-base mb-3 sm:mb-4">Customer Service</h3>
                    <ul class="space-y-1.5 sm:space-y-2">
                        <li><Link :href="route('contact')" class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-xs sm:text-sm transition-colors hover:translate-x-1 transform duration-300 inline-block">Contact Us</Link></li>
                        <li><a href="#" class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-xs sm:text-sm transition-colors hover:translate-x-1 transform duration-300 inline-block">FAQs</a></li>
                        <li><a href="#" class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-xs sm:text-sm transition-colors hover:translate-x-1 transform duration-300 inline-block">Shipping Policy</a></li>
                        <li><a href="#" class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-xs sm:text-sm transition-colors hover:translate-x-1 transform duration-300 inline-block">Returns & Refunds</a></li>
                        <li><a href="#" class="text-gray-600 dark:text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 text-xs sm:text-sm transition-colors hover:translate-x-1 transform duration-300 inline-block">Privacy Policy</a></li>
                    </ul>
                </div>

                <!-- Contact Info - Bangladesh Related -->
                <div>
                    <h3 class="text-gray-900 dark:text-white font-semibold text-sm sm:text-base mb-3 sm:mb-4">Contact Info</h3>
                    <ul class="space-y-2 sm:space-y-2.5">
                        <li class="flex items-start space-x-2 sm:space-x-3 text-gray-600 dark:text-gray-400 text-xs sm:text-sm">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span class="break-words">Sylhet, Bangladesh</span>
                        </li>
                        <li class="flex items-center space-x-2 sm:space-x-3 text-gray-600 dark:text-gray-400 text-xs sm:text-sm">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                            <span>+880 1319-513026</span>
                        </li>
                        <li class="flex items-center space-x-2 sm:space-x-3 text-gray-600 dark:text-gray-400 text-xs sm:text-sm">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span class="break-words">support@softniiq.com</span>
                        </li>
                        <li class="flex items-center space-x-2 sm:space-x-3 text-gray-600 dark:text-gray-400 text-xs sm:text-sm">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Sat-Thu: 9:00 AM - 8:00 PM (BST)</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Bottom Bar -->
            <div class="border-t border-gray-200 dark:border-gray-800 mt-6 sm:mt-8 md:mt-10 pt-4 sm:pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 sm:gap-4">
                <p class="text-gray-600 dark:text-gray-400 text-xs sm:text-sm text-center sm:text-left">
                    &copy; 2026 SoftNiiq. All rights reserved. Made with ❤️ in Bangladesh
                </p>
                <div class="flex flex-wrap items-center justify-center gap-2 sm:gap-4">
                    <div class="flex items-center space-x-1.5 sm:space-x-2 text-gray-500 dark:text-gray-400">
                        <span class="text-[10px] sm:text-xs">Secured by</span>
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 1.944A11.954 11.954 0 012.166 5C2.056 5.649 2 6.319 2 7c0 5.225 3.34 9.67 8 11.317C14.66 16.67 18 12.225 18 7c0-.681-.057-1.35-.166-2A11.954 11.954 0 0110 1.944zM11 14a1 1 0 11-2 0 1 1 0 012 0zm0-7a1 1 0 10-2 0v3a1 1 0 102 0V7z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <span class="text-gray-300 dark:text-gray-600 hidden sm:inline">|</span>
                    <span v-if="laravelVersion" class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-500">
                        Laravel v{{ laravelVersion }} (PHP v{{ phpVersion }})
                    </span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Cart Modal -->
    <div v-if="cartModalOpen" @click="closeModalOnOutsideClick($event, 'cart')" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-hidden animate-scaleIn">
            <div class="flex items-center justify-between p-4 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center space-x-2">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Your Cart</h2>
                    <span class="bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 px-2 py-0.5 rounded-full text-sm">{{ cartItems.length }} items</span>
                </div>
                <button @click="cartModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 space-y-3 max-h-[60vh]">
                <div v-if="cartItems.length === 0" class="text-center py-12">
                    <svg class="w-24 h-24 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <p class="text-gray-500 dark:text-gray-400 text-lg">Your cart is empty</p>
                    <button @click="cartModalOpen = false" class="mt-4 px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">Start Shopping</button>
                </div>

                <div v-for="item in cartItems" :key="item.id" class="flex gap-4 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl hover:shadow-md transition-all">
                    <img :src="item.main_image || 'https://via.placeholder.com/80x80?text=Product'" :alt="item.product_name" class="w-20 h-20 object-cover rounded-lg">
                    
                    <div class="flex-1">
                        <h3 class="font-semibold text-gray-900 dark:text-white">{{ item.product_name }}</h3>
                        <p class="text-blue-600 dark:text-blue-400 font-bold mt-1">{{ formatPrice(item.price) }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Stock: {{ item.stock || 0 }} available</p>
                        
                        <div class="flex items-center space-x-2 mt-2">
                            <button @click="updateQuantity(item.id, item.quantity - 1)" class="w-7 h-7 rounded-full bg-gray-200 dark:bg-gray-600 hover:bg-blue-500 hover:text-white transition-colors flex items-center justify-center">-</button>
                            <span class="text-gray-900 dark:text-white font-medium w-8 text-center">{{ item.quantity }}</span>
                            <button 
                                @click="updateQuantity(item.id, item.quantity + 1)" 
                                :disabled="item.quantity >= item.stock"
                                class="w-7 h-7 rounded-full bg-gray-200 dark:bg-gray-600 hover:bg-blue-500 hover:text-white transition-colors flex items-center justify-center disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-gray-200 dark:disabled:hover:bg-gray-600"
                            >+</button>
                        </div>
                        <p v-if="item.quantity >= item.stock" class="text-xs text-red-500 mt-1">Maximum stock reached</p>
                    </div>
                    
                    <div class="text-right">
                        <p class="font-bold text-gray-900 dark:text-white">{{ formatPrice(item.price * item.quantity) }}</p>
                        <button @click="removeFromCart(item.id)" class="text-red-500 hover:text-red-700 text-sm mt-2">Remove</button>
                    </div>
                </div>
            </div>

            <div v-if="cartItems.length > 0" class="border-t border-gray-200 dark:border-gray-700 p-4 space-y-3">
                <div class="flex justify-between items-center text-lg font-bold">
                    <span class="text-gray-900 dark:text-white">Total:</span>
                    <span class="text-blue-600 dark:text-blue-400">{{ formatPrice(cartTotal) }}</span>
                </div>
                <div class="flex gap-3">
                    <button @click="cartModalOpen = false" class="flex-1 px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">Continue Shopping</button>
                    <button @click="handleCheckout" class="flex-1 px-4 py-2 bg-gradient-to-r from-blue-600 to-blue-500 text-white rounded-lg hover:from-blue-700 hover:to-blue-600 transition text-center">Checkout</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Wishlist Modal -->
    <div v-if="wishlistModalOpen" @click="closeModalOnOutsideClick($event, 'wishlist')" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-hidden animate-scaleIn">
            <div class="flex items-center justify-between p-4 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center space-x-2">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                    </svg>
                    <h2 class="text-xl font-bold text-gray-900 dark:text-white">Your Wishlist</h2>
                    <span class="bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 px-2 py-0.5 rounded-full text-sm">{{ wishlistItems.length }} items</span>
                </div>
                <button @click="wishlistModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 space-y-3 max-h-[60vh]">
                <div v-if="wishlistItems.length === 0" class="text-center py-12">
                    <svg class="w-24 h-24 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                    </svg>
                    <p class="text-gray-500 dark:text-gray-400 text-lg">Your wishlist is empty</p>
                    <button @click="wishlistModalOpen = false" class="mt-4 px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">Start Shopping</button>
                </div>

                <div v-for="item in wishlistItems" :key="item.id" class="flex gap-4 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-xl hover:shadow-md transition-all">
                    <img :src="item.main_image || 'https://via.placeholder.com/80x80?text=Product'" :alt="item.product_name" class="w-20 h-20 object-cover rounded-lg">
                    
                    <div class="flex-1">
                        <h3 class="font-semibold text-gray-900 dark:text-white">{{ item.product_name }}</h3>
                        <p class="text-blue-600 dark:text-blue-400 font-bold mt-1">{{ formatPrice(item.price) }}</p>
                    </div>
                    
                    <div class="text-right space-y-2">
                        <button @click="moveToCart(item)" class="bg-gradient-to-r from-blue-600 to-blue-500 text-white px-3 py-1 rounded-lg text-sm hover:from-blue-700 hover:to-blue-600 transition">Add to Cart</button>
                        <div>
                            <button @click="removeFromWishlist(item.id)" class="text-red-500 hover:text-red-700 text-sm">Remove</button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="wishlistItems.length > 0" class="border-t border-gray-200 dark:border-gray-700 p-4">
                <button @click="wishlistModalOpen = false" class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">Continue Shopping</button>
            </div>
        </div>
    </div>
</template>

<style scoped>
@keyframes pulse {
    0%, 100% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.1);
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

@media (max-width: 640px) {
    button, a {
        min-height: 36px;
        min-width: 36px;
    }
}

.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 300ms;
}
</style>