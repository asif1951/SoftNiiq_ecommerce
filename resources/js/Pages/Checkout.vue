<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, usePage, router } from '@inertiajs/vue3';
import { ref, onMounted, computed } from 'vue';
import axios from 'axios';

const page = usePage();

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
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
        default: () => []
    },
    paymentMethods: {
        type: Array,
        default: () => []
    },
    shippingSetting: {
        type: Object,
        default: () => ({})
    }
});

// ========== ব্যাকএন্ড থেকে লোগো এবং স্টোর নাম ==========
const storeLogo = computed(() => {
    if (page.props.generalSettings?.store_logo) {
        if (page.props.generalSettings.store_logo.startsWith('storage/')) {
            return '/' + page.props.generalSettings.store_logo;
        }
        return '/storage/' + page.props.generalSettings.store_logo;
    }
    return page.props.storeLogo || '/logo.jpeg';
});

const storeName = computed(() => {
    return page.props.generalSettings?.store_name || page.props.storeName || 'SoftNiiq';
});

const cartItems = ref([]);
const cartTotal = ref(0);
const isSubmitting = ref(false);
const orderPlaced = ref(false);
const orderNumber = ref('');
const showSuccessModal = ref(false);

// Get user data from Inertia
const user = computed(() => page.props.auth?.user);

// Form data
const formData = ref({
    fullName: '',
    email: '',
    phone: '',
    address: '',
    city: '',
    state: '',
    zipCode: '',
    deliveryZone: '',
    paymentMethod: 'cash_on_delivery',
    bkashTransactionId: '',
});

// Delivery charges from shipping settings
const deliveryCharges = computed(() => ({
    inside: Number(props.shippingSetting?.inside_city_charge ?? 0),
    outside: Number(props.shippingSetting?.outside_city_charge ?? 0),
}));

// Bkash number
const bkashNumber = '01319513025';

// Check if free shipping is active
const isFreeShipping = computed(() => {
    return props.shippingSetting?.free_shipping_enabled &&
        cartTotal.value >= Number(props.shippingSetting?.free_shipping_minimum_order ?? 0);
});

// Calculate shipping cost based on delivery zone
const shippingCost = computed(() => {
    if (formData.value.deliveryZone === 'pickup') {
        return 0;
    }
    if (isFreeShipping.value) {
        return 0;
    }
    return formData.value.deliveryZone === 'inside'
        ? deliveryCharges.value.inside
        : deliveryCharges.value.outside;
});

// Calculate total with shipping
const grandTotal = computed(() => {
    return cartTotal.value + shippingCost.value;
});

// Get delivery time based on zone
const deliveryTime = computed(() => {
    if (formData.value.deliveryZone === 'pickup') {
        return '📦 Ready for pickup at store';
    }
    return formData.value.deliveryZone === 'inside'
        ? `🚚 Delivery within ${props.shippingSetting?.inside_city_delivery_time} days`
        : `🚚 Delivery within ${props.shippingSetting?.outside_city_delivery_time} days`;
});

// Get delivery zone label
const deliveryZoneLabel = computed(() => {
    if (formData.value.deliveryZone === 'pickup') {
        return 'Store Pickup';
    }
    return formData.value.deliveryZone === 'inside'
        ? props.shippingSetting?.inside_city_label
        : props.shippingSetting?.outside_city_label;
});

// Check if Bkash is selected
const isBkashSelected = computed(() => {
    return formData.value.paymentMethod === 'bkash';
});

// Copy Bkash number to clipboard
const copyBkashNumber = () => {
    navigator.clipboard.writeText(bkashNumber).then(() => {
        alert('✅ Bkash number copied to clipboard!');
    }).catch(() => {
        alert('❌ Failed to copy. Please copy manually: ' + bkashNumber);
    });
};

// Calculate total items in cart
const totalCartItems = computed(() => {
    return cartItems.value.reduce((total, item) => total + item.quantity, 0);
});

onMounted(() => {
    const storedCart = localStorage.getItem('cart');
    if (storedCart) {
        cartItems.value = JSON.parse(storedCart);
        cartTotal.value = cartItems.value.reduce((total, item) => total + (item.price * item.quantity), 0);
    }

    // Auto-fill email if user is logged in
    if (user.value?.email) {
        formData.value.email = user.value.email;
    }
    
    // Auto-fill full name if user is logged in
    if (user.value?.name) {
        formData.value.fullName = user.value.name;
    }

    // Set default delivery zone from shipping settings
    if (props.shippingSetting?.default_zone) {
        formData.value.deliveryZone = props.shippingSetting.default_zone;
    }
});

const formatPrice = (price) => {
    return 'BDT ' + parseFloat(price).toFixed(2);
};

const placeOrder = async () => {
    // Validate form
    if (!formData.value.fullName || !formData.value.email || 
        !formData.value.phone || !formData.value.address || !formData.value.city || 
        !formData.value.state || !formData.value.zipCode) {
        alert('Please fill in all required fields');
        return;
    }

    // Validate Bkash transaction ID if Bkash is selected
    if (formData.value.paymentMethod === 'bkash' && !formData.value.bkashTransactionId) {
        alert('Please enter your Bkash transaction ID');
        return;
    }

    // Check if cart is empty
    if (cartItems.value.length === 0) {
        alert('Your cart is empty!');
        return;
    }

    isSubmitting.value = true;

    // ============================================
    // 🔥 DEBUG: দেখুন cart items এ color এবং size আছে কিনা
    // ============================================
    console.log('🛒 Cart Items:', cartItems.value);
    console.log('🛒 Cart Items with details:', cartItems.value.map(item => ({
        id: item.id,
        name: item.product_name,
        color: item.color,
        size: item.size,
        hasColor: !!item.color,
        hasSize: !!item.size
    })));

    // প্রথম item থেকে color এবং size নিন (যদি সব item এর same color/size থাকে)
    const firstItem = cartItems.value[0];
    const orderColor = firstItem?.color || null;
    const orderSize = firstItem?.size || null;

    // Prepare order data with color and size
    const orderData = {
        fullName: formData.value.fullName,
        email: formData.value.email,
        phone: formData.value.phone,
        address: formData.value.address,
        city: formData.value.city,
        state: formData.value.state,
        zipCode: formData.value.zipCode,
        deliveryZone: formData.value.deliveryZone,
        paymentMethod: formData.value.paymentMethod,
        bkashTransactionId: formData.value.bkashTransactionId,
        items: cartItems.value.map(item => ({
            id: item.id,
            product_name: item.product_name,
            price: item.price,
            quantity: item.quantity,
            main_image: item.main_image,
            color: item.color || null,
            size: item.size || null,
        })),
        subtotal: cartTotal.value,
        shipping: shippingCost.value,
        total: grandTotal.value,
        deliveryTime: deliveryTime.value,
        // ✅ এখানে color এবং size পাঠান
        color: orderColor,   // Order level color
        size: orderSize,     // Order level size
    };

    // ============================================
    // 🔥 DEBUG: দেখুন orderData তে color এবং size আছে কিনা
    // ============================================
    console.log('📦 Order Data:', orderData);
    console.log('📦 Order Items with color/size:', orderData.items.map(item => ({
        name: item.product_name,
        color: item.color,
        size: item.size
    })));

    try {
        // Send order to backend
        const response = await axios.post('/place-order', orderData);
        
        if (response.data.success) {
            orderNumber.value = response.data.order.order_number;
            orderPlaced.value = true;
            
            // Clear cart
            localStorage.removeItem('cart');
            
            // Show success modal
            showSuccessModal.value = true;
            
            // Update cart count in navbar
            window.dispatchEvent(new Event('storage'));
        }
    } catch (error) {
        console.error('❌ Order placement error:', error);
        alert('❌ Failed to place order. Please try again.');
    } finally {
        isSubmitting.value = false;
    }
};

const closeModal = () => {
    showSuccessModal.value = false;
    window.location.href = '/orders';
};
</script>

<template>
    <AppLayout 
        :can-login="canLogin" 
        :can-register="canRegister"
        :laravel-version="laravelVersion"
        :php-version="phpVersion"
        :products="products"
    >
        <Head :title="'Checkout | ' + storeName" />

        <div class="bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-800 min-h-screen w-full">
            <div class="w-full px-3 sm:px-4 md:px-6 lg:px-8 xl:px-10 2xl:px-12 py-4 sm:py-6 md:py-8 lg:py-10">
                
                <!-- Empty Cart -->
                <div v-if="cartItems.length === 0 && !orderPlaced" class="text-center py-12 sm:py-16 md:py-20 bg-white dark:bg-gray-800 rounded-2xl shadow-lg">
                    <div class="flex justify-center mb-4">
                        <svg class="w-20 h-20 sm:w-24 sm:h-24 md:w-28 md:h-28 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 text-base sm:text-lg md:text-xl">Your cart is empty</p>
                    <Link href="/" class="mt-4 inline-block px-6 sm:px-8 py-2.5 sm:py-3 bg-gradient-to-r from-blue-600 to-blue-500 text-white text-sm sm:text-base rounded-lg hover:from-blue-700 hover:to-blue-600 transition transform hover:scale-105 shadow-md">
                        🛍️ Continue Shopping
                    </Link>
                </div>

                <!-- Checkout Content -->
                <div v-else class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 lg:gap-8">
                    <!-- Left Column - Forms -->
                    <div class="lg:col-span-2 space-y-4 sm:space-y-5 md:space-y-6">
                        
                        <!-- Delivery Zone -->
                        <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300 overflow-hidden">
                            <div class="p-4 sm:p-5 md:p-6 border-b border-gray-100 dark:border-gray-700">
                                <h2 class="text-base sm:text-lg md:text-xl font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                    <svg class="w-5 h-5 sm:w-6 sm:h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    Delivery Zone
                                </h2>
                            </div>
                            <div class="p-4 sm:p-5 md:p-6">
                                <!-- Free Shipping Banner -->
                                <div
                                    v-if="shippingSetting.free_shipping_enabled"
                                    class="mb-4 rounded-xl border border-green-200 bg-green-50 dark:bg-green-900/20 dark:border-green-800 p-4"
                                >
                                    <div class="font-semibold text-green-700 dark:text-green-300">
                                        🚚 Free Shipping Available
                                    </div>

                                    <p class="text-sm text-green-600 dark:text-green-400 mt-1">
                                        Minimum order: {{ formatPrice(shippingSetting.free_shipping_minimum_order) }}
                                    </p>

                                    <p
                                        v-if="isFreeShipping"
                                        class="mt-2 font-semibold text-green-700 dark:text-green-300"
                                    >
                                        🎉 Congratulations! Your order qualifies for FREE Shipping.
                                    </p>

                                    <p
                                        v-else
                                        class="mt-2 text-sm text-gray-600 dark:text-gray-400"
                                    >
                                        Add
                                        <strong class="text-green-600 dark:text-green-400">
                                            {{ formatPrice(shippingSetting.free_shipping_minimum_order - cartTotal) }}
                                        </strong>
                                        more to get Free Shipping.
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                    <!-- Inside City Card -->
                                    <div 
                                        v-if="shippingSetting.inside_city"
                                        @click="formData.deliveryZone = 'inside'"
                                        class="p-3 sm:p-4 border-2 rounded-xl cursor-pointer transition-all duration-300 hover:shadow-md"
                                        :class="formData.deliveryZone === 'inside' 
                                            ? 'border-blue-500 bg-gradient-to-br from-blue-50 to-blue-100/50 dark:from-blue-900/20 dark:to-blue-900/10 shadow-md' 
                                            : 'border-gray-200 dark:border-gray-700 hover:border-blue-300 hover:bg-gray-50 dark:hover:bg-gray-700/50'"
                                    >
                                        <div class="flex items-start space-x-2 sm:space-x-3">
                                            <div class="flex-shrink-0 mt-0.5">
                                                <div class="w-4 h-4 sm:w-5 sm:h-5 rounded-full border-2 flex items-center justify-center transition-all duration-300"
                                                    :class="formData.deliveryZone === 'inside' 
                                                        ? 'border-blue-500 bg-blue-500 shadow-md shadow-blue-500/30' 
                                                        : 'border-gray-400'"
                                                >
                                                    <div v-if="formData.deliveryZone === 'inside'" class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-white animate-pulse"></div>
                                                </div>
                                            </div>
                                            <div class="flex-1">
                                                <h3 class="font-semibold text-gray-900 dark:text-white text-sm sm:text-base">📍 {{ shippingSetting.inside_city_label }}</h3>
                                                <p class="text-xs sm:text-sm text-green-600 dark:text-green-400 mt-0.5">🚚 Delivery within {{ shippingSetting.inside_city_delivery_time }} days</p>
                                                <p class="text-xs sm:text-sm font-semibold text-blue-600 dark:text-blue-400 mt-0.5">Shipping: {{ formatPrice(shippingSetting.inside_city_charge) }}</p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Outside City Card -->
                                    <div 
                                        v-if="shippingSetting.outside_city"
                                        @click="formData.deliveryZone = 'outside'"
                                        class="p-3 sm:p-4 border-2 rounded-xl cursor-pointer transition-all duration-300 hover:shadow-md"
                                        :class="formData.deliveryZone === 'outside' 
                                            ? 'border-blue-500 bg-gradient-to-br from-blue-50 to-blue-100/50 dark:from-blue-900/20 dark:to-blue-900/10 shadow-md' 
                                            : 'border-gray-200 dark:border-gray-700 hover:border-blue-300 hover:bg-gray-50 dark:hover:bg-gray-700/50'"
                                    >
                                        <div class="flex items-start space-x-2 sm:space-x-3">
                                            <div class="flex-shrink-0 mt-0.5">
                                                <div class="w-4 h-4 sm:w-5 sm:h-5 rounded-full border-2 flex items-center justify-center transition-all duration-300"
                                                    :class="formData.deliveryZone === 'outside' 
                                                        ? 'border-blue-500 bg-blue-500 shadow-md shadow-blue-500/30' 
                                                        : 'border-gray-400'"
                                                >
                                                    <div v-if="formData.deliveryZone === 'outside'" class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-white animate-pulse"></div>
                                                </div>
                                            </div>
                                            <div class="flex-1">
                                                <h3 class="font-semibold text-gray-900 dark:text-white text-sm sm:text-base">📍 {{ shippingSetting.outside_city_label }}</h3>
                                                <p class="text-xs sm:text-sm text-blue-600 dark:text-blue-400 mt-0.5">🚚 Delivery within {{ shippingSetting.outside_city_delivery_time }} days</p>
                                                <p class="text-xs sm:text-sm font-semibold text-blue-600 dark:text-blue-400 mt-0.5">Shipping: {{ formatPrice(shippingSetting.outside_city_charge) }}</p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Pickup Card (Optional) -->
                                    <div 
                                        v-if="shippingSetting.pickup"
                                        @click="formData.deliveryZone = 'pickup'"
                                        class="p-3 sm:p-4 border-2 rounded-xl cursor-pointer transition-all duration-300 hover:shadow-md"
                                        :class="formData.deliveryZone === 'pickup' 
                                            ? 'border-blue-500 bg-gradient-to-br from-blue-50 to-blue-100/50 dark:from-blue-900/20 dark:to-blue-900/10 shadow-md' 
                                            : 'border-gray-200 dark:border-gray-700 hover:border-blue-300 hover:bg-gray-50 dark:hover:bg-gray-700/50'"
                                    >
                                        <div class="flex items-start space-x-2 sm:space-x-3">
                                            <div class="flex-shrink-0 mt-0.5">
                                                <div class="w-4 h-4 sm:w-5 sm:h-5 rounded-full border-2 flex items-center justify-center transition-all duration-300"
                                                    :class="formData.deliveryZone === 'pickup' 
                                                        ? 'border-blue-500 bg-blue-500 shadow-md shadow-blue-500/30' 
                                                        : 'border-gray-400'"
                                                >
                                                    <div v-if="formData.deliveryZone === 'pickup'" class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-white animate-pulse"></div>
                                                </div>
                                            </div>
                                            <div class="flex-1">
                                                <h3 class="font-semibold text-gray-900 dark:text-white text-sm sm:text-base">📦 Pickup</h3>
                                                <p class="text-xs sm:text-sm text-purple-600 dark:text-purple-400 mt-0.5">Free pickup from store</p>
                                                <p class="text-xs sm:text-sm font-semibold text-blue-600 dark:text-blue-400 mt-0.5">Shipping: Free</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Shipping Information -->
                        <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300 overflow-hidden">
                            <div class="p-4 sm:p-5 md:p-6 border-b border-gray-100 dark:border-gray-700">
                                <h2 class="text-base sm:text-lg md:text-xl font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                    <svg class="w-5 h-5 sm:w-6 sm:h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    Shipping Information
                                </h2>
                            </div>
                            <div class="p-4 sm:p-5 md:p-6">
                                <form @submit.prevent="placeOrder" class="space-y-3 sm:space-y-4">
                                    <div>
                                        <label class="block text-sm sm:text-base font-medium text-gray-700 dark:text-gray-300 mb-1.5">Full Name <span class="text-red-500">*</span></label>
                                        <input 
                                            v-model="formData.fullName"
                                            type="text" 
                                            class="w-full px-3 sm:px-4 py-2.5 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300" 
                                            placeholder="John Doe"
                                            required
                                        >
                                    </div>
                                    <div>
                                        <label class="block text-sm sm:text-base font-medium text-gray-700 dark:text-gray-300 mb-1.5">Email Address <span class="text-red-500">*</span></label>
                                        <input 
                                            v-model="formData.email"
                                            type="email" 
                                            class="w-full px-3 sm:px-4 py-2.5 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300" 
                                            placeholder="john@example.com"
                                            required
                                        >
                                    </div>
                                    <div>
                                        <label class="block text-sm sm:text-base font-medium text-gray-700 dark:text-gray-300 mb-1.5">Phone Number <span class="text-red-500">*</span></label>
                                        <input 
                                            v-model="formData.phone"
                                            type="tel" 
                                            class="w-full px-3 sm:px-4 py-2.5 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300" 
                                            placeholder="+880 1XXX-XXXXXX"
                                            required
                                        >
                                    </div>
                                    <div>
                                        <label class="block text-sm sm:text-base font-medium text-gray-700 dark:text-gray-300 mb-1.5">Full Address <span class="text-red-500">*</span></label>
                                        <textarea 
                                            v-model="formData.address"
                                            rows="2"
                                            class="w-full px-3 sm:px-4 py-2.5 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 resize-none" 
                                            placeholder="123 Main St, Apartment 4B"
                                            required
                                        ></textarea>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                                        <div>
                                            <label class="block text-sm sm:text-base font-medium text-gray-700 dark:text-gray-300 mb-1.5">City <span class="text-red-500">*</span></label>
                                            <input 
                                                v-model="formData.city"
                                                type="text" 
                                                class="w-full px-3 sm:px-4 py-2.5 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300" 
                                                placeholder="Sylhet"
                                                required
                                            >
                                        </div>
                                        <div>
                                            <label class="block text-sm sm:text-base font-medium text-gray-700 dark:text-gray-300 mb-1.5">State <span class="text-red-500">*</span></label>
                                            <input 
                                                v-model="formData.state"
                                                type="text" 
                                                class="w-full px-3 sm:px-4 py-2.5 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300" 
                                                placeholder="Sylhet"
                                                required
                                            >
                                        </div>
                                        <div>
                                            <label class="block text-sm sm:text-base font-medium text-gray-700 dark:text-gray-300 mb-1.5">ZIP Code <span class="text-red-500">*</span></label>
                                            <input 
                                                v-model="formData.zipCode"
                                                type="text" 
                                                class="w-full px-3 sm:px-4 py-2.5 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300" 
                                                placeholder="3100"
                                                required
                                            >
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Payment Method -->
                        <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300 overflow-hidden">
                            <div class="p-4 sm:p-5 md:p-6 border-b border-gray-100 dark:border-gray-700">
                                <h2 class="text-base sm:text-lg md:text-xl font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                    <svg class="w-5 h-5 sm:w-6 sm:h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                    </svg>
                                    Payment Method
                                </h2>
                            </div>
                            <div class="p-4 sm:p-5 md:p-6">
                                <div class="space-y-2.5 sm:space-y-3">
                                    <!-- Cash on Delivery - First -->
                                    <div 
                                        @click="formData.paymentMethod = 'cash_on_delivery'"
                                        class="flex items-center space-x-3 p-3 sm:p-3.5 border-2 rounded-xl cursor-pointer transition-all duration-300"
                                        :class="formData.paymentMethod === 'cash_on_delivery' 
                                            ? 'border-blue-500 bg-gradient-to-br from-blue-50 to-blue-100/50 dark:from-blue-900/20 dark:to-blue-900/10 shadow-md' 
                                            : 'border-gray-200 dark:border-gray-700 hover:border-blue-300 hover:bg-gray-50 dark:hover:bg-gray-700/50'"
                                    >
                                        <input 
                                            type="radio" 
                                            value="cash_on_delivery"
                                            v-model="formData.paymentMethod"
                                            class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600"
                                        >
                                        <span class="text-sm sm:text-base text-gray-700 dark:text-gray-300 font-medium">💵 Cash on Delivery</span>
                                    </div>

                                    <!-- Bkash - Second -->
                                    <div 
                                        @click="formData.paymentMethod = 'bkash'"
                                        class="flex items-center space-x-3 p-3 sm:p-3.5 border-2 rounded-xl cursor-pointer transition-all duration-300"
                                        :class="formData.paymentMethod === 'bkash' 
                                            ? 'border-blue-500 bg-gradient-to-br from-blue-50 to-blue-100/50 dark:from-blue-900/20 dark:to-blue-900/10 shadow-md' 
                                            : 'border-gray-200 dark:border-gray-700 hover:border-blue-300 hover:bg-gray-50 dark:hover:bg-gray-700/50'"
                                    >
                                        <input 
                                            type="radio" 
                                            value="bkash"
                                            v-model="formData.paymentMethod"
                                            class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600"
                                        >
                                        <span class="text-sm sm:text-base text-gray-700 dark:text-gray-300 font-medium">📱 bKash</span>
                                    </div>

                                    <!-- Bkash Details - Shows when Bkash is selected -->
                                    <div v-if="isBkashSelected" class="ml-8 sm:ml-10 p-4 bg-gray-50 dark:bg-gray-700/50 rounded-xl border border-gray-200 dark:border-gray-600">
                                        <div class="space-y-3">
                                            <!-- How to pay with bKash -->
                                            <div class="bg-blue-50 dark:bg-blue-900/20 p-3 rounded-lg border border-blue-200 dark:border-blue-800">
                                                <h4 class="text-sm font-semibold text-blue-700 dark:text-blue-300 mb-2">📝 How to pay with bKash:</h4>
                                                <ol class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 space-y-1.5 list-decimal pl-4">
                                                    <li>Open your bKash app or dial *247#</li>
                                                    <li>Select "Send Money" option</li>
                                                    <li>Enter bKash number: <span class="font-bold text-blue-600 dark:text-blue-400">{{ bkashNumber }}</span></li>
                                                    <li>Enter the exact amount: <span class="font-bold text-blue-600 dark:text-blue-400">{{ formatPrice(grandTotal) }}</span></li>
                                                    <li>Enter your bKash PIN to confirm</li>
                                                    <li>Copy the Transaction ID from SMS or app</li>
                                                    <li>Paste the Transaction ID in the field below</li>
                                                </ol>
                                            </div>

                                            <!-- Bkash Number with Copy -->
                                            <div class="flex items-center gap-3 p-3 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">
                                                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                                </svg>
                                                <span class="text-base sm:text-lg font-bold text-green-700 dark:text-green-300">{{ bkashNumber }}</span>
                                                <button 
                                                    @click="copyBkashNumber"
                                                    class="ml-auto px-3 py-1.5 text-sm bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors shadow-md hover:shadow-lg"
                                                >
                                                    📋 Copy
                                                </button>
                                            </div>
                                            
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Transaction ID <span class="text-red-500">*</span></label>
                                                <input 
                                                    v-model="formData.bkashTransactionId"
                                                    type="text" 
                                                    class="w-full px-3 sm:px-4 py-2.5 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300" 
                                                    placeholder="Enter your bKash transaction ID (e.g., 8YH7X9N5P2)"
                                                    required
                                                >
                                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">💡 Find Transaction ID in your bKash SMS or app history</p>
                                            </div>
                                            
                                            <div class="text-sm text-gray-600 dark:text-gray-300 bg-yellow-50 dark:bg-yellow-900/10 p-3 rounded-lg border border-yellow-200 dark:border-yellow-800">
                                                <p class="font-medium">⚠️ Important:</p>
                                                <p class="text-xs">Please send the exact amount of <span class="font-bold text-blue-600">{{ formatPrice(grandTotal) }}</span> to the bKash number above and enter the transaction ID to complete your order. Your order will be processed after payment confirmation.</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column - Order Summary -->
                    <div class="lg:col-span-1">
                        <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg hover:shadow-xl transition-shadow duration-300 sticky top-20 md:top-24 overflow-hidden">
                            <div class="p-4 sm:p-5 md:p-6 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-blue-50 to-blue-100/30 dark:from-blue-900/10 dark:to-blue-800/5">
                                <h2 class="text-base sm:text-lg md:text-xl font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                    <svg class="w-5 h-5 sm:w-6 sm:h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                    </svg>
                                    Order Summary
                                </h2>
                            </div>
                            
                            <div class="p-4 sm:p-5 md:p-6">
                                <!-- Selected Delivery Zone Info -->
                                <div class="mb-3 sm:mb-4 p-3 sm:p-3.5 bg-gradient-to-br from-gray-50 to-gray-100/50 dark:from-gray-700/50 dark:to-gray-800/50 rounded-xl">
                                    <div class="flex items-center gap-2 text-sm sm:text-base text-gray-600 dark:text-gray-400">
                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span class="font-semibold">Delivery:</span> 
                                        {{ deliveryZoneLabel }}
                                    </div>
                                    <p class="text-xs sm:text-sm text-green-600 dark:text-green-400 mt-1 flex items-center gap-1">
                                        {{ deliveryTime }}
                                    </p>
                                </div>

                                <!-- Total Items Count -->
                                <div class="mb-3 p-2 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                                    <div class="flex justify-between items-center">
                                        <span class="text-sm text-gray-600 dark:text-gray-400">📦 Total Items</span>
                                        <span class="text-sm font-bold text-blue-600 dark:text-blue-400">{{ totalCartItems }} items</span>
                                    </div>
                                </div>

                                <!-- Cart Items with Color and Size Display -->
                                <div class="space-y-2.5 sm:space-y-3 max-h-48 sm:max-h-56 md:max-h-60 overflow-y-auto custom-scrollbar pr-1">
                                    <div v-for="item in cartItems" :key="item.id" class="flex gap-2 sm:gap-3 py-2 border-b border-gray-100 dark:border-gray-700 last:border-0">
                                        <img :src="item.main_image || 'https://via.placeholder.com/50x50?text=Product'" class="w-10 h-10 sm:w-12 sm:h-12 object-cover rounded-lg shadow-sm">
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs sm:text-sm font-medium text-gray-900 dark:text-white truncate">{{ item.product_name }}</p>
                                            <div class="flex flex-wrap gap-1 mt-0.5">
                                                <span v-if="item.color" class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-1.5 py-0.5 rounded">
                                                    🎨 {{ item.color }}
                                                </span>
                                                <span v-if="item.size" class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-1.5 py-0.5 rounded">
                                                    📏 {{ item.size }}
                                                </span>
                                            </div>
                                            <p class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400">Qty: {{ item.quantity }}</p>
                                        </div>
                                        <p class="text-xs sm:text-sm font-bold text-blue-600 dark:text-blue-400 whitespace-nowrap">{{ formatPrice(item.price * item.quantity) }}</p>
                                    </div>
                                </div>
                                
                                <!-- Totals -->
                                <div class="border-t border-gray-200 dark:border-gray-700 mt-4 pt-4 space-y-2">
                                    <div class="flex justify-between text-sm sm:text-base">
                                        <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
                                        <span class="text-gray-900 dark:text-white font-medium">{{ formatPrice(cartTotal) }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm sm:text-base">
                                        <span class="text-gray-600 dark:text-gray-400">Shipping</span>
                                        <span
                                            v-if="isFreeShipping"
                                            class="font-bold text-green-600 dark:text-green-400"
                                        >
                                            FREE 🎉
                                        </span>
                                        <span
                                            v-else
                                            class="text-gray-900 dark:text-white font-medium"
                                        >
                                            {{ formatPrice(shippingCost) }}
                                        </span>
                                    </div>
                                    <div class="flex justify-between text-base sm:text-lg md:text-xl font-bold pt-2 border-t-2 border-gray-200 dark:border-gray-700">
                                        <span class="text-gray-900 dark:text-white">Total</span>
                                        <span class="text-blue-600 dark:text-blue-400">{{ formatPrice(grandTotal) }}</span>
                                    </div>
                                </div>

                                <button 
                                    @click="placeOrder"
                                    :disabled="isSubmitting"
                                    class="w-full mt-4 sm:mt-5 md:mt-6 px-4 sm:px-6 py-2.5 sm:py-3 md:py-3.5 bg-gradient-to-r from-blue-600 to-blue-500 text-white font-semibold text-sm sm:text-base rounded-xl hover:from-blue-700 hover:to-blue-600 transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-blue-500/25 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none"
                                >
                                    <span class="flex items-center justify-center gap-2">
                                        <svg v-if="isSubmitting" class="w-4 h-4 sm:w-5 sm:h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <svg v-else class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        {{ isSubmitting ? 'Processing...' : 'Place Order' }}
                                    </span>
                                </button>
                                
                                <p class="text-xs text-center text-gray-400 dark:text-gray-500 mt-3">
                                    🔒 Your payment is secure and encrypted
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Success Modal -->
        <div v-if="showSuccessModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-md w-full animate-scaleIn overflow-hidden">
                <!-- Modal Header -->
                <div class="relative p-6 text-center">
                    <div class="flex justify-center mb-4">
                        <div class="w-20 h-20 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                            <svg class="w-12 h-12 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                    
                    <h2 class="text-2xl sm:text-3xl font-bold text-gray-900 dark:text-white mb-2">🎉 Order Placed!</h2>
                    <p class="text-gray-600 dark:text-gray-400 text-sm sm:text-base">Your order has been placed successfully.</p>
                </div>

                <!-- Modal Body -->
                <div class="px-6 pb-6">
                    <div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl p-4 mb-4">
                        <div class="flex justify-between items-center py-2 border-b border-gray-200 dark:border-gray-600">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Order Number</span>
                            <span class="text-sm font-bold text-blue-600 dark:text-blue-400">{{ orderNumber }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-200 dark:border-gray-600">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Total Items</span>
                            <span class="text-sm font-bold text-blue-600 dark:text-blue-400">{{ totalCartItems }} items</span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-gray-200 dark:border-gray-600">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Total Amount</span>
                            <span class="text-sm font-bold text-blue-600 dark:text-blue-400">{{ formatPrice(grandTotal) }}</span>
                        </div>
                        <div class="flex justify-between items-center py-2">
                            <span class="text-sm text-gray-600 dark:text-gray-400">Payment Method</span>
                            <span class="text-sm font-medium text-gray-900 dark:text-white">
                                {{ formData.paymentMethod === 'cash_on_delivery' ? '💵 Cash on Delivery' : '📱 bKash' }}
                            </span>
                        </div>
                    </div>

                    <div class="bg-blue-50 dark:bg-blue-900/20 p-3 rounded-lg border border-blue-200 dark:border-blue-800 mb-4">
                        <p class="text-xs text-gray-600 dark:text-gray-300 text-center">
                            📧 A confirmation email has been sent to your email address.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3">
                        <button 
                            @click="closeModal"
                            class="flex-1 px-4 py-2.5 bg-gradient-to-r from-blue-600 to-blue-500 text-white font-medium rounded-lg hover:from-blue-700 hover:to-blue-600 transition-all duration-300 shadow-md hover:shadow-lg"
                        >
                            📦 View My Orders
                        </button>
                        <Link 
                            href="/"
                            class="flex-1 px-4 py-2.5 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 font-medium rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition-all duration-300 text-center"
                        >
                            🏠 Continue Shopping
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 3px;
}

.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}

.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 9999px;
}

.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

.dark .custom-scrollbar::-webkit-scrollbar-thumb {
    background: #475569;
}

.dark .custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #64748b;
}

/* Smooth transitions for all interactive elements */
* {
    transition: all 0.2s ease-in-out;
}

/* Input focus styles */
input:focus, textarea:focus {
    outline: none;
}

/* Radio button custom styles */
input[type="radio"] {
    accent-color: #2563eb;
}

/* Loading spinner animation */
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

/* Modal scale animation */
@keyframes scaleIn {
    from {
        opacity: 0;
        transform: scale(0.9);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

.animate-scaleIn {
    animation: scaleIn 0.3s ease-out;
}

/* Responsive font sizes */
@media (max-width: 640px) {
    .text-base {
        font-size: 0.9375rem;
    }
}
</style>