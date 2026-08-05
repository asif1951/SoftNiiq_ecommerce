<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed, onMounted, watch } from 'vue';
import axios from 'axios';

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

// Props from Laravel - Direct Model
const props = defineProps({
    settings: {
        type: Object,
        default: () => null
    }
});

// Shipping form data
const form = ref({
    shipping_methods: {
        inside_city: true,
        outside_city: true,
        pickup: false,
        inside_city_label: 'Inside Sylhet',
        outside_city_label: 'Outside Sylhet',
    },
    shipping_charges: {
        inside_city: 60,
        outside_city: 120,
        additional_charge: 0,
        additional_charge_label: '',
    },
    free_shipping: {
        enabled: true,
        minimum_order: 2000,
    },
    delivery_time: {
        inside_city: '1-2',
        outside_city: '2-5',
    },
    courier: {
        name: 'steadfast',
        api_enabled: false,
        api_key: '',
        secret_key: '',
        base_url: '',
        sandbox_mode: false,
    },
    default_zone: 'inside',
    shipping_status: true,
});

// Load settings from database on mount
onMounted(() => {
    updateFavicon(); // Update favicon on mount
    console.log('Settings from Laravel:', props.settings);
    if (!props.settings) return;

    form.value.shipping_methods.inside_city = props.settings.inside_city ?? true;
    form.value.shipping_methods.outside_city = props.settings.outside_city ?? true;
    form.value.shipping_methods.pickup = props.settings.pickup ?? false;
    form.value.shipping_methods.inside_city_label = props.settings.inside_city_label ?? 'Inside Sylhet';
    form.value.shipping_methods.outside_city_label = props.settings.outside_city_label ?? 'Outside Sylhet';

    form.value.shipping_charges.inside_city = props.settings.inside_city_charge ?? 60;
    form.value.shipping_charges.outside_city = props.settings.outside_city_charge ?? 120;
    form.value.shipping_charges.additional_charge = props.settings.additional_charge ?? 0;
    form.value.shipping_charges.additional_charge_label = props.settings.additional_charge_label ?? '';

    form.value.free_shipping.enabled = props.settings.free_shipping_enabled ?? true;
    form.value.free_shipping.minimum_order = props.settings.free_shipping_minimum_order ?? 2000;

    form.value.delivery_time.inside_city = props.settings.inside_city_delivery_time ?? '1-2';
    form.value.delivery_time.outside_city = props.settings.outside_city_delivery_time ?? '2-5';

    form.value.courier.name = props.settings.courier_name ?? 'steadfast';
    form.value.courier.api_enabled = props.settings.courier_api_enabled ?? false;
    form.value.courier.api_key = props.settings.courier_api_key ?? '';
    form.value.courier.secret_key = props.settings.courier_secret_key ?? '';
    form.value.courier.base_url = props.settings.courier_base_url ?? '';
    form.value.courier.sandbox_mode = props.settings.courier_sandbox_mode ?? false;

    form.value.default_zone = props.settings.default_zone ?? 'inside';
    form.value.shipping_status = props.settings.shipping_status ?? true;
});

// Watch for logo changes
watch(storeLogo, () => {
    updateFavicon();
});

// Delivery time options
const deliveryTimeOptions = [
    { value: '1-2', label: '1-2 Days' },
    { value: '2-3', label: '2-3 Days' },
    { value: '2-5', label: '2-5 Days' },
    { value: '3-5', label: '3-5 Days' },
    { value: '5-7', label: '5-7 Days' },
    { value: '7-10', label: '7-10 Days' },
    { value: '10-15', label: '10-15 Days' },
];

// Courier options with gradients
const courierOptions = [
    { id: 'steadfast', name: 'Steadfast', icon: '📦', gradient: 'from-blue-500 to-blue-600' },
    { id: 'pathao', name: 'Pathao', icon: '🏍️', gradient: 'from-red-500 to-red-600' },
    { id: 'redx', name: 'RedX', icon: '🚚', gradient: 'from-orange-500 to-orange-600' },
    { id: 'sundarban', name: 'Sundarban', icon: '🚢', gradient: 'from-green-500 to-green-600' },
    { id: 'sajida', name: 'Sajida', icon: '📮', gradient: 'from-purple-500 to-purple-600' },
    { id: 'korotoa', name: 'Korotoa', icon: '🚛', gradient: 'from-teal-500 to-teal-600' },
    { id: 'dhaka_courier', name: 'Dhaka Courier', icon: '📬', gradient: 'from-indigo-500 to-indigo-600' },
    { id: 'continental', name: 'Continental', icon: '✈️', gradient: 'from-cyan-500 to-cyan-600' },
];

// Toast state
const toast = ref({
    show: false,
    message: '',
    type: 'success',
    loading: false,
    timeout: null
});

const showToast = (message, type = 'success') => {
    if (toast.value.timeout) clearTimeout(toast.value.timeout);
    toast.value.message = message;
    toast.value.type = type;
    toast.value.show = true;
    toast.value.loading = false;
    toast.value.timeout = setTimeout(() => {
        toast.value.show = false;
    }, 5000);
};

const testConnection = () => {
    if (!form.value.courier.api_key || !form.value.courier.base_url) {
        showToast('Please fill in API Key and Base URL first', 'error');
        return;
    }
    toast.value.message = 'Testing API connection...';
    toast.value.type = 'info';
    toast.value.show = true;
    toast.value.loading = true;
    
    axios.post('/shipping-settings/test-connection', {
        api_key: form.value.courier.api_key,
        secret_key: form.value.courier.secret_key,
        base_url: form.value.courier.base_url,
    })
    .then(response => {
        if (response.data.success) {
            showToast('✅ API connection successful!', 'success');
        } else {
            showToast('❌ ' + response.data.message, 'error');
        }
    })
    .catch(error => {
        showToast('❌ Connection failed: ' + (error.response?.data?.message || error.message), 'error');
    });
};

const submitForm = () => {
    toast.value.message = 'Saving shipping settings...';
    toast.value.type = 'info';
    toast.value.show = true;
    toast.value.loading = true;
    
    axios.put('/settings/shipping', form.value)
        .then(response => {
            if (response.data.success) {
                showToast('✅ ' + response.data.message, 'success');
            } else {
                showToast('❌ ' + response.data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error saving settings:', error);
            if (error.response?.data?.errors) {
                const errors = Object.values(error.response.data.errors).flat().join('\n');
                showToast('❌ Validation errors:\n' + errors, 'error');
            } else {
                showToast('❌ Failed to save shipping settings. Please try again.', 'error');
            }
        });
};

// Toast classes
const toastClasses = computed(() => {
    const base = 'fixed top-16 sm:top-20 right-2 sm:right-4 z-50 max-w-[calc(100%-1rem)] sm:max-w-sm w-full shadow-2xl rounded-xl overflow-hidden';
    const types = {
        success: 'bg-gradient-to-r from-green-500 to-green-600',
        error: 'bg-gradient-to-r from-red-500 to-red-600',
        info: 'bg-gradient-to-r from-blue-500 to-blue-600'
    };
    return `${base} ${types[toast.value.type] || types.success}`;
});

const toastIcon = computed(() => ({
    success: '✅',
    error: '❌',
    info: 'ℹ️'
}[toast.value.type] || '✅'));

// Computed stats
const sectionCount = computed(() => 7);
</script>

<template>
    <Head :title="'Shipping Settings | ' + storeName" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg sm:text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                        🚚 Shipping Settings
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5">Manage your shipping methods, charges, and delivery options</p>
                </div>
                <div class="flex flex-wrap gap-2 w-full sm:w-auto">
                    <button type="reset"
                        class="flex-1 sm:flex-none px-3 sm:px-4 py-1.5 sm:py-2 text-xs sm:text-sm bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl transition-all duration-200 font-medium">
                        Reset
                    </button>
                    <button @click="submitForm" 
                        :disabled="toast.loading"
                        class="flex-1 sm:flex-none px-4 sm:px-6 py-1.5 sm:py-2 text-xs sm:text-sm bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 font-semibold flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg v-if="!toast.loading" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                        </svg>
                        <svg v-else class="w-4 h-4 sm:w-5 sm:h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span class="hidden xs:inline">{{ toast.loading ? 'Saving...' : 'Save Changes' }}</span>
                        <span class="xs:hidden">{{ toast.loading ? 'Saving...' : 'Save' }}</span>
                    </button>
                </div>
            </div>
        </template>

        <div class="py-4 sm:py-6 lg:py-8">
            <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
                <!-- Toast -->
                <div v-if="toast.show" :class="toastClasses">
                    <div class="p-3 sm:p-4 flex items-start gap-2 sm:gap-3">
                        <span class="text-xl sm:text-2xl mr-2 sm:mr-3 animate-bounce">{{ toastIcon }}</span>
                        <p class="flex-1 text-xs sm:text-sm font-medium text-white">{{ toast.message }}</p>
                        <button @click="toast.show = false" class="text-white hover:text-gray-200 transition text-lg sm:text-xl">✕</button>
                    </div>
                    <div class="h-1 bg-white/30">
                        <div class="h-full bg-white animate-progress"></div>
                    </div>
                </div>

                <form @submit.prevent="submitForm" class="space-y-4 sm:space-y-6">
                    
                    <!-- Hero Header -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl sm:rounded-3xl shadow-xl sm:shadow-2xl overflow-hidden border border-gray-100 dark:border-gray-700">
                        <div class="relative px-4 sm:px-6 lg:px-8 py-6 sm:py-8 lg:py-10 bg-gradient-to-br from-blue-50 via-purple-50 to-pink-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900">
                            <div class="absolute inset-0 opacity-10">
                                <div class="absolute top-0 right-0 w-32 sm:w-48 lg:w-64 h-32 sm:h-48 lg:h-64 bg-blue-400 rounded-full blur-3xl"></div>
                                <div class="absolute bottom-0 left-0 w-32 sm:w-48 lg:w-64 h-32 sm:h-48 lg:h-64 bg-purple-400 rounded-full blur-3xl"></div>
                            </div>
                            <div class="relative flex items-center gap-3 sm:gap-4 lg:gap-6">
                                <div class="w-14 h-14 sm:w-16 sm:h-16 lg:w-20 lg:h-20 rounded-2xl bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-2xl sm:text-3xl lg:text-4xl shadow-xl sm:shadow-2xl animate-pulse flex-shrink-0">
                                    🚚
                                </div>
                                <div class="min-w-0">
                                    <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-900 dark:text-white truncate">Shipping Settings</h1>
                                    <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 mt-0.5 sm:mt-1 truncate">Configure all your shipping preferences in one place</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 1. Shipping Method -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700 hover:shadow-2xl transition-shadow duration-300 group">
                        <div class="p-4 sm:p-6 lg:p-8">
                            <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-xl sm:text-2xl text-white shadow-lg group-hover:scale-110 transition-transform duration-300 flex-shrink-0">
                                    📦
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white truncate">Shipping Method</h3>
                                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 truncate">Select which shipping methods to offer</p>
                                </div>
                            </div>

                            <!-- Custom Labels -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4 mb-4 sm:mb-6 p-4 sm:p-5 bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-700/30 dark:to-gray-800/30 rounded-xl border border-gray-200 dark:border-gray-600">
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        🏙️ Inside City Label
                                    </label>
                                    <input v-model="form.shipping_methods.inside_city_label" type="text"
                                        class="w-full px-3 sm:px-4 py-2 sm:py-2.5 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200"
                                        placeholder="e.g., Inside Sylhet">
                                </div>
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        🌍 Outside City Label
                                    </label>
                                    <input v-model="form.shipping_methods.outside_city_label" type="text"
                                        class="w-full px-3 sm:px-4 py-2 sm:py-2.5 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200"
                                        placeholder="e.g., Outside Sylhet">
                                </div>
                            </div>

                            <!-- Method Options -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                                <div class="p-4 sm:p-5 rounded-xl border-2 transition-all duration-300 cursor-pointer hover:shadow-lg hover:-translate-y-1"
                                    :class="form.shipping_methods.inside_city ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20 shadow-blue-100' : 'border-gray-200 dark:border-gray-700 hover:border-gray-300'"
                                    @click="form.shipping_methods.inside_city = !form.shipping_methods.inside_city">
                                    <label class="flex items-start gap-2 sm:gap-3 cursor-pointer">
                                        <input v-model="form.shipping_methods.inside_city" type="checkbox" class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600 rounded-lg focus:ring-2 focus:ring-blue-500 mt-0.5">
                                        <div>
                                            <div class="flex items-center gap-1 sm:gap-2">
                                                <span class="text-xl sm:text-2xl">🏙️</span>
                                                <span class="font-semibold text-gray-800 dark:text-gray-200 text-sm sm:text-base">{{ form.shipping_methods.inside_city_label }}</span>
                                            </div>
                                            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5 sm:mt-1">Delivery within city limits</p>
                                            <div v-if="form.shipping_methods.inside_city" class="mt-1 sm:mt-2">
                                                <span class="inline-flex items-center px-1.5 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">✅ Active</span>
                                            </div>
                                        </div>
                                    </label>
                                </div>

                                <div class="p-4 sm:p-5 rounded-xl border-2 transition-all duration-300 cursor-pointer hover:shadow-lg hover:-translate-y-1"
                                    :class="form.shipping_methods.outside_city ? 'border-green-500 bg-green-50 dark:bg-green-900/20 shadow-green-100' : 'border-gray-200 dark:border-gray-700 hover:border-gray-300'"
                                    @click="form.shipping_methods.outside_city = !form.shipping_methods.outside_city">
                                    <label class="flex items-start gap-2 sm:gap-3 cursor-pointer">
                                        <input v-model="form.shipping_methods.outside_city" type="checkbox" class="w-4 h-4 sm:w-5 sm:h-5 text-green-600 rounded-lg focus:ring-2 focus:ring-green-500 mt-0.5">
                                        <div>
                                            <div class="flex items-center gap-1 sm:gap-2">
                                                <span class="text-xl sm:text-2xl">🌍</span>
                                                <span class="font-semibold text-gray-800 dark:text-gray-200 text-sm sm:text-base">{{ form.shipping_methods.outside_city_label }}</span>
                                            </div>
                                            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5 sm:mt-1">Delivery outside city limits</p>
                                            <div v-if="form.shipping_methods.outside_city" class="mt-1 sm:mt-2">
                                                <span class="inline-flex items-center px-1.5 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">✅ Active</span>
                                            </div>
                                        </div>
                                    </label>
                                </div>

                                <div class="p-4 sm:p-5 rounded-xl border-2 transition-all duration-300 cursor-pointer hover:shadow-lg hover:-translate-y-1"
                                    :class="form.shipping_methods.pickup ? 'border-purple-500 bg-purple-50 dark:bg-purple-900/20 shadow-purple-100' : 'border-gray-200 dark:border-gray-700 hover:border-gray-300'"
                                    @click="form.shipping_methods.pickup = !form.shipping_methods.pickup">
                                    <div class="flex items-start gap-2 sm:gap-3">
                                        <div class="relative inline-flex items-center mt-0.5">
                                            <input v-model="form.shipping_methods.pickup" type="checkbox" class="sr-only peer">
                                            <div class="w-9 h-5 sm:w-11 sm:h-6 bg-gray-200 rounded-full peer dark:bg-gray-700 peer-checked:bg-purple-600 after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 sm:after:h-5 sm:after:w-5 after:transition-all peer-checked:after:translate-x-[18px] sm:peer-checked:after:translate-x-5"></div>
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-1 sm:gap-2">
                                                <span class="text-xl sm:text-2xl">🏪</span>
                                                <span class="font-semibold text-gray-800 dark:text-gray-200 text-sm sm:text-base">Pickup</span>
                                            </div>
                                            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5 sm:mt-1">Customer picks up from store</p>
                                            <div class="mt-1 sm:mt-2">
                                                <span v-if="form.shipping_methods.pickup" class="inline-flex items-center px-1.5 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-medium bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200">✅ Enabled</span>
                                                <span v-else class="inline-flex items-center px-1.5 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">❌ Disabled</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Shipping Charge -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700 hover:shadow-2xl transition-shadow duration-300 group">
                        <div class="p-4 sm:p-6 lg:p-8">
                            <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 flex items-center justify-center text-xl sm:text-2xl text-white shadow-lg group-hover:scale-110 transition-transform duration-300 flex-shrink-0">
                                    💰
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white truncate">Shipping Charge</h3>
                                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 truncate">Set shipping costs for different zones</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                                <div class="p-4 sm:p-5 bg-gradient-to-br from-blue-50/50 to-indigo-50/50 dark:from-blue-900/10 dark:to-indigo-900/10 rounded-xl border border-blue-200 dark:border-blue-800">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        🏙️ {{ form.shipping_methods.inside_city_label }} Charge
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-2 sm:pl-3 flex items-center text-gray-400 font-bold text-base sm:text-lg">৳</span>
                                        <input v-model="form.shipping_charges.inside_city" type="number"
                                            class="w-full pl-6 sm:pl-8 pr-3 sm:pr-4 py-2 sm:py-3 text-base sm:text-lg border border-blue-300 dark:border-blue-700 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200 font-semibold">
                                    </div>
                                </div>

                                <div class="p-4 sm:p-5 bg-gradient-to-br from-green-50/50 to-emerald-50/50 dark:from-green-900/10 dark:to-emerald-900/10 rounded-xl border border-green-200 dark:border-green-800">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        🌍 {{ form.shipping_methods.outside_city_label }} Charge
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-2 sm:pl-3 flex items-center text-gray-400 font-bold text-base sm:text-lg">৳</span>
                                        <input v-model="form.shipping_charges.outside_city" type="number"
                                            class="w-full pl-6 sm:pl-8 pr-3 sm:pr-4 py-2 sm:py-3 text-base sm:text-lg border border-green-300 dark:border-green-700 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200 font-semibold">
                                    </div>
                                </div>

                                <div class="sm:col-span-2">
                                    <div class="border-t-2 border-dashed border-gray-200 dark:border-gray-700 pt-4 sm:pt-6">
                                        <p class="text-xs sm:text-sm font-semibold text-gray-600 dark:text-gray-400 mb-3 sm:mb-4 flex items-center gap-1 sm:gap-2">
                                            <span class="text-lg sm:text-xl">➕</span> Additional Charge <span class="text-[10px] sm:text-xs font-normal text-gray-400">(Optional)</span>
                                        </p>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-6">
                                            <div>
                                                <label class="block text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1.5">
                                                    Additional Charge Amount
                                                </label>
                                                <div class="relative">
                                                    <span class="absolute inset-y-0 left-0 pl-2 sm:pl-3 flex items-center text-gray-400 font-bold">৳</span>
                                                    <input v-model="form.shipping_charges.additional_charge" type="number"
                                                        class="w-full pl-6 sm:pl-8 pr-3 sm:pr-4 py-1.5 sm:py-2.5 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200">
                                                </div>
                                            </div>
                                            <div>
                                                <label class="block text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1.5">
                                                    Additional Charge Label
                                                </label>
                                                <input v-model="form.shipping_charges.additional_charge_label" type="text"
                                                    class="w-full px-3 sm:px-4 py-1.5 sm:py-2.5 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200"
                                                    placeholder="e.g., Remote Area Charge">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Free Shipping -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700 hover:shadow-2xl transition-shadow duration-300 group">
                        <div class="p-4 sm:p-6 lg:p-8">
                            <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-green-500 to-emerald-600 flex items-center justify-center text-xl sm:text-2xl text-white shadow-lg group-hover:scale-110 transition-transform duration-300 flex-shrink-0">
                                    🎁
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white truncate">Free Shipping</h3>
                                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 truncate">Configure free shipping conditions</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                                <div class="p-4 sm:p-5 bg-gradient-to-br from-green-50/50 to-emerald-50/50 dark:from-green-900/10 dark:to-emerald-900/10 rounded-xl border border-green-200 dark:border-green-800">
                                    <label class="flex items-center gap-2 sm:gap-3 cursor-pointer">
                                        <div class="relative inline-flex items-center">
                                            <input v-model="form.free_shipping.enabled" type="checkbox" class="sr-only peer">
                                            <div class="w-9 h-5 sm:w-11 sm:h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-green-300 dark:peer-focus:ring-green-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-[18px] sm:peer-checked:after:translate-x-5 peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 sm:after:h-5 sm:after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-green-600"></div>
                                            <span class="ml-2 sm:ml-3 text-xs sm:text-sm font-semibold text-gray-900 dark:text-gray-300">
                                                {{ form.free_shipping.enabled ? '✅ Enabled' : '❌ Disabled' }}
                                            </span>
                                        </div>
                                    </label>
                                </div>

                                <div class="p-4 sm:p-5 bg-gradient-to-br from-blue-50/50 to-indigo-50/50 dark:from-blue-900/10 dark:to-indigo-900/10 rounded-xl border border-blue-200 dark:border-blue-800">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        Minimum Order Amount
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-2 sm:pl-3 flex items-center text-gray-400 font-bold text-base sm:text-lg">৳</span>
                                        <input v-model="form.free_shipping.minimum_order" type="number"
                                            class="w-full pl-6 sm:pl-8 pr-3 sm:pr-4 py-2 sm:py-3 text-base sm:text-lg border border-blue-300 dark:border-blue-700 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200 font-semibold">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Delivery Time -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700 hover:shadow-2xl transition-shadow duration-300 group">
                        <div class="p-4 sm:p-6 lg:p-8">
                            <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-purple-500 to-pink-600 flex items-center justify-center text-xl sm:text-2xl text-white shadow-lg group-hover:scale-110 transition-transform duration-300 flex-shrink-0">
                                    ⏱️
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white truncate">Delivery Time</h3>
                                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 truncate">Set expected delivery times</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                                <div class="p-4 sm:p-5 bg-gradient-to-br from-purple-50/50 to-pink-50/50 dark:from-purple-900/10 dark:to-pink-900/10 rounded-xl border border-purple-200 dark:border-purple-800">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        🏙️ {{ form.shipping_methods.inside_city_label }} Delivery Time
                                    </label>
                                    <select v-model="form.delivery_time.inside_city"
                                        class="w-full px-3 sm:px-4 py-2 sm:py-3 text-sm sm:text-base border border-purple-300 dark:border-purple-700 rounded-xl focus:ring-2 focus:ring-purple-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200 appearance-none bg-white">
                                        <option v-for="option in deliveryTimeOptions" :key="option.value" :value="option.value">
                                            {{ option.label }}
                                        </option>
                                    </select>
                                </div>

                                <div class="p-4 sm:p-5 bg-gradient-to-br from-indigo-50/50 to-blue-50/50 dark:from-indigo-900/10 dark:to-blue-900/10 rounded-xl border border-indigo-200 dark:border-indigo-800">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        🌍 {{ form.shipping_methods.outside_city_label }} Delivery Time
                                    </label>
                                    <select v-model="form.delivery_time.outside_city"
                                        class="w-full px-3 sm:px-4 py-2 sm:py-3 text-sm sm:text-base border border-indigo-300 dark:border-indigo-700 rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200 appearance-none bg-white">
                                        <option v-for="option in deliveryTimeOptions" :key="option.value" :value="option.value">
                                            {{ option.label }}
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 5. Courier -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700 hover:shadow-2xl transition-shadow duration-300 group">
                        <div class="p-4 sm:p-6 lg:p-8">
                            <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-cyan-500 to-blue-600 flex items-center justify-center text-xl sm:text-2xl text-white shadow-lg group-hover:scale-110 transition-transform duration-300 flex-shrink-0">
                                    🚚
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white truncate">Courier</h3>
                                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 truncate">Select your preferred courier service</p>
                                </div>
                            </div>

                            <div class="space-y-4 sm:space-y-6">
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2 sm:mb-3">
                                        Courier Name
                                    </label>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 sm:gap-3">
                                        <div v-for="courier in courierOptions" :key="courier.id"
                                            class="p-3 sm:p-4 rounded-xl border-2 transition-all duration-300 cursor-pointer hover:shadow-lg hover:-translate-y-1"
                                            :class="form.courier.name === courier.id ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20 shadow-blue-100' : 'border-gray-200 dark:border-gray-700 hover:border-gray-300'"
                                            @click="form.courier.name = courier.id">
                                            <div class="flex items-center gap-2 sm:gap-3">
                                                <span class="text-2xl sm:text-3xl">{{ courier.icon }}</span>
                                                <div>
                                                    <span class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300">{{ courier.name }}</span>
                                                    <div v-if="form.courier.name === courier.id" class="text-[10px] sm:text-xs text-blue-500 font-bold mt-0.5">✓ Selected</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-700/30 dark:to-gray-800/30 rounded-xl p-4 sm:p-5 border border-gray-200 dark:border-gray-600">
                                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 sm:gap-4 mb-3 sm:mb-4">
                                        <label class="flex items-center gap-2 sm:gap-3 cursor-pointer">
                                            <div class="relative inline-flex items-center">
                                                <input v-model="form.courier.api_enabled" type="checkbox" class="sr-only peer">
                                                <div class="w-9 h-5 sm:w-11 sm:h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-[18px] sm:peer-checked:after:translate-x-5 peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 sm:after:h-5 sm:after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-blue-600"></div>
                                                <span class="ml-2 sm:ml-3 text-xs sm:text-sm font-semibold text-gray-900 dark:text-gray-300">🔌 API Enabled</span>
                                            </div>
                                        </label>
                                        <span class="text-[10px] sm:text-xs text-gray-500">(যদি API ব্যবহার করেন)</span>
                                    </div>

                                    <div v-if="form.courier.api_enabled" class="space-y-3 sm:space-y-4 mt-3 sm:mt-4">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                            <div>
                                                <label class="block text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1.5">API Key</label>
                                                <input v-model="form.courier.api_key" type="text"
                                                    class="w-full px-3 sm:px-4 py-1.5 sm:py-2.5 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200"
                                                    placeholder="Enter your API key">
                                            </div>
                                            <div>
                                                <label class="block text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1.5">Secret Key</label>
                                                <input v-model="form.courier.secret_key" type="password"
                                                    class="w-full px-3 sm:px-4 py-1.5 sm:py-2.5 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200"
                                                    placeholder="Enter your secret key">
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                            <div>
                                                <label class="block text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1.5">Base URL</label>
                                                <input v-model="form.courier.base_url" type="url"
                                                    class="w-full px-3 sm:px-4 py-1.5 sm:py-2.5 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200"
                                                    placeholder="https://api.courier.com/v1">
                                            </div>
                                            <div class="flex items-center">
                                                <label class="flex items-center gap-2 sm:gap-3 cursor-pointer">
                                                    <div class="relative inline-flex items-center">
                                                        <input v-model="form.courier.sandbox_mode" type="checkbox" class="sr-only peer">
                                                        <div class="w-9 h-5 sm:w-11 sm:h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-yellow-300 dark:peer-focus:ring-yellow-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-[18px] sm:peer-checked:after:translate-x-5 peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 sm:after:h-5 sm:after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-yellow-500"></div>
                                                        <span class="ml-2 sm:ml-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-gray-300">🧪 Sandbox Mode</span>
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                        <div>
                                            <button type="button" @click="testConnection"
                                                class="px-4 sm:px-6 py-1.5 sm:py-2.5 text-sm sm:text-base bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white rounded-xl transition-all duration-200 font-semibold flex items-center gap-2 shadow-lg hover:shadow-xl">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                                </svg>
                                                Test Connection
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 6. Default Shipping Zone -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700 hover:shadow-2xl transition-shadow duration-300 group">
                        <div class="p-4 sm:p-6 lg:p-8">
                            <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-xl sm:text-2xl text-white shadow-lg group-hover:scale-110 transition-transform duration-300 flex-shrink-0">
                                    📍
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white truncate">Default Shipping Zone</h3>
                                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 truncate">Set the default shipping zone for new orders</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                <div class="p-4 sm:p-5 rounded-xl border-2 transition-all duration-300 cursor-pointer hover:shadow-lg hover:-translate-y-1"
                                    :class="form.default_zone === 'inside' ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20 shadow-blue-100' : 'border-gray-200 dark:border-gray-700 hover:border-gray-300'"
                                    @click="form.default_zone = 'inside'">
                                    <label class="flex items-center gap-2 sm:gap-3 cursor-pointer">
                                        <input v-model="form.default_zone" type="radio" value="inside" class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600 focus:ring-2 focus:ring-blue-500">
                                        <div>
                                            <div class="flex items-center gap-1 sm:gap-2">
                                                <span class="text-xl sm:text-2xl">🏙️</span>
                                                <span class="font-semibold text-gray-800 dark:text-gray-200 text-sm sm:text-base">{{ form.shipping_methods.inside_city_label }}</span>
                                            </div>
                                            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5">Default to inside city shipping</p>
                                            <div v-if="form.default_zone === 'inside'" class="mt-1 sm:mt-2">
                                                <span class="inline-flex items-center px-1.5 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">✅ Default</span>
                                            </div>
                                        </div>
                                    </label>
                                </div>

                                <div class="p-4 sm:p-5 rounded-xl border-2 transition-all duration-300 cursor-pointer hover:shadow-lg hover:-translate-y-1"
                                    :class="form.default_zone === 'outside' ? 'border-green-500 bg-green-50 dark:bg-green-900/20 shadow-green-100' : 'border-gray-200 dark:border-gray-700 hover:border-gray-300'"
                                    @click="form.default_zone = 'outside'">
                                    <label class="flex items-center gap-2 sm:gap-3 cursor-pointer">
                                        <input v-model="form.default_zone" type="radio" value="outside" class="w-4 h-4 sm:w-5 sm:h-5 text-green-600 focus:ring-2 focus:ring-green-500">
                                        <div>
                                            <div class="flex items-center gap-1 sm:gap-2">
                                                <span class="text-xl sm:text-2xl">🌍</span>
                                                <span class="font-semibold text-gray-800 dark:text-gray-200 text-sm sm:text-base">{{ form.shipping_methods.outside_city_label }}</span>
                                            </div>
                                            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5">Default to outside city shipping</p>
                                            <div v-if="form.default_zone === 'outside'" class="mt-1 sm:mt-2">
                                                <span class="inline-flex items-center px-1.5 sm:px-2.5 py-0.5 rounded-full text-[10px] sm:text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">✅ Default</span>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 7. Shipping Status -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700 hover:shadow-2xl transition-shadow duration-300 group">
                        <div class="p-4 sm:p-6 lg:p-8">
                            <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-red-500 to-rose-600 flex items-center justify-center text-xl sm:text-2xl text-white shadow-lg group-hover:scale-110 transition-transform duration-300 flex-shrink-0">
                                    ⚡
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white truncate">Shipping Status</h3>
                                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 truncate">Enable or disable shipping entirely</p>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center gap-2 sm:gap-4">
                                    <label class="flex items-center gap-2 sm:gap-3 cursor-pointer">
                                        <div class="relative inline-flex items-center">
                                            <input v-model="form.shipping_status" type="checkbox" class="sr-only peer">
                                            <div class="w-9 h-5 sm:w-11 sm:h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-300 dark:peer-focus:ring-blue-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-[18px] sm:peer-checked:after:translate-x-5 peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 sm:after:h-5 sm:after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-blue-600"></div>
                                            <span class="ml-2 sm:ml-3 text-xs sm:text-sm font-semibold text-gray-900 dark:text-gray-300">✅ Enable Shipping</span>
                                        </div>
                                    </label>
                                </div>
                                
                                <div class="mt-3 sm:mt-4 p-4 sm:p-5 rounded-xl transition-all duration-300"
                                    :class="form.shipping_status ? 'bg-gradient-to-r from-green-50 to-emerald-50 dark:from-green-900/20 dark:to-emerald-900/20 border-2 border-green-500 shadow-green-100' : 'bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-700/30 dark:to-gray-800/30 border-2 border-gray-300 dark:border-gray-600'">
                                    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                                        <span class="text-2xl sm:text-3xl">{{ form.shipping_status ? '🟢' : '🔴' }}</span>
                                        <span class="text-base sm:text-lg font-bold" :class="form.shipping_status ? 'text-green-600 dark:text-green-400' : 'text-gray-500 dark:text-gray-400'">
                                            {{ form.shipping_status ? '✅ Shipping is Active' : '❌ Shipping is Disabled' }}
                                        </span>
                                        <span v-if="form.shipping_status" class="px-2 sm:px-3 py-0.5 sm:py-1 text-[10px] sm:text-xs font-bold bg-green-200 dark:bg-green-800 text-green-800 dark:text-green-200 rounded-full animate-pulse">● Live</span>
                                        <span v-else class="px-2 sm:px-3 py-0.5 sm:py-1 text-[10px] sm:text-xs font-bold bg-gray-200 dark:bg-gray-600 text-gray-800 dark:text-gray-200 rounded-full">Inactive</span>
                                    </div>
                                    <p v-if="form.shipping_status" class="text-xs sm:text-sm text-green-600 dark:text-green-400 mt-2 sm:mt-3 ml-10 sm:ml-14">✅ Customers can place orders with shipping</p>
                                    <p v-else class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-2 sm:mt-3 ml-10 sm:ml-14">⛔ Shipping is currently disabled. Customers will not be able to select shipping options.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 sm:gap-4 pt-4 sm:pt-6 border-t-2 border-gray-200 dark:border-gray-700">
                        <div class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 flex items-center gap-1 sm:gap-2">
                            <span class="text-base sm:text-xl">💡</span>
                            <span class="truncate"><span class="font-semibold">Tip:</span> All changes will be applied immediately after saving.</span>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-2 sm:gap-3">
                            <button type="reset"
                                class="px-4 sm:px-6 py-2 sm:py-3 text-sm sm:text-base bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl transition-all duration-200 font-semibold shadow-md hover:shadow-lg">
                                Reset
                            </button>
                            <button type="submit"
                                :disabled="toast.loading"
                                class="px-6 sm:px-8 py-2 sm:py-3 text-sm sm:text-base bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 font-bold flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                                <svg v-if="!toast.loading" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                                </svg>
                                <svg v-else class="w-4 h-4 sm:w-5 sm:h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                {{ toast.loading ? 'Saving...' : 'Save Changes' }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
input:focus, select:focus, textarea:focus {
    outline: none;
}

.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
}

select {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
    background-position: right 0.5rem center;
    background-repeat: no-repeat;
    background-size: 1.2em 1.2em;
    padding-right: 2rem;
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
}

.dark select {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%239ca3af' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
}

.animate-progress {
    animation: progress 5s linear forwards;
}

.animate-spin {
    animation: spin 1s linear infinite;
}

.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

.animate-bounce {
    animation: bounce 1s ease infinite;
}

@keyframes progress {
    from { width: 100%; }
    to { width: 0%; }
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: .5; }
}

@keyframes bounce {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

/* Extra small devices */
@media (max-width: 480px) {
    input, select, textarea {
        font-size: 14px !important;
    }
    .rounded-2xl {
        border-radius: 0.75rem !important;
    }
    .rounded-3xl {
        border-radius: 1rem !important;
    }
}

/* Small devices */
@media (min-width: 481px) and (max-width: 767px) {
    input, select, textarea {
        font-size: 15px !important;
    }
}

/* Medium devices */
@media (min-width: 768px) and (max-width: 1023px) {
    .grid-cols-1 {
        grid-template-columns: repeat(2, 1fr) !important;
    }
}

/* Large devices */
@media (min-width: 1024px) {
    .grid-cols-1 {
        grid-template-columns: repeat(2, 1fr) !important;
    }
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
    background: #c1c1c1;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

.dark ::-webkit-scrollbar-track {
    background: #374151;
}

.dark ::-webkit-scrollbar-thumb {
    background: #4b5563;
}

.dark ::-webkit-scrollbar-thumb:hover {
    background: #6b7280;
}

/* Fix for very small screens */
@media (max-width: 360px) {
    .grid-cols-2 {
        grid-template-columns: repeat(1, 1fr) !important;
    }
}
</style>