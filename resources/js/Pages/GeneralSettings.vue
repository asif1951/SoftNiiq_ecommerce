<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { ref, onMounted, computed, watch } from 'vue';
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

// Toast state
const toast = ref({
    show: false,
    message: '',
    type: 'success',
    timeout: null
});

// Form data
const form = ref({
    store_name: '',
    store_tagline: '',
    store_email: '',
    store_phone: '',
    store_address: '',
    store_country: 'United States',
    store_currency: 'USD',
    store_timezone: 'America/New_York',
    store_status: 'active',
    maintenance_mode: false,
    store_logo: null,
    store_favicon: null,
});

// Existing logo and favicon URLs
const existingLogo = ref(null);
const existingFavicon = ref(null);
const loading = ref(false);
const errors = ref({});

// Get settings from props
const props = defineProps({
    settings: {
        type: Object,
        default: () => ({})
    }
});

// Load existing settings
onMounted(() => {
    updateFavicon(); // Update favicon on mount
    console.log('General Settings loaded:', props.settings);
    
    if (props.settings && Object.keys(props.settings).length > 0) {
        form.value.store_name = props.settings.store_name || '';
        form.value.store_tagline = props.settings.store_tagline || '';
        form.value.store_email = props.settings.store_email || '';
        form.value.store_phone = props.settings.store_phone || '';
        form.value.store_address = props.settings.store_address || '';
        form.value.store_country = props.settings.store_country || 'United States';
        form.value.store_currency = props.settings.store_currency || 'USD';
        form.value.store_timezone = props.settings.store_timezone || 'America/New_York';
        form.value.store_status = props.settings.store_status || 'active';
        form.value.maintenance_mode = props.settings.maintenance_mode === '1' || false;
        
        if (props.settings.store_logo) {
            existingLogo.value = '/storage/' + props.settings.store_logo;
        }
        if (props.settings.store_favicon) {
            existingFavicon.value = '/storage/' + props.settings.store_favicon;
        }
    }
});

// Watch for logo changes
watch(storeLogo, () => {
    updateFavicon();
});

// Country list
const countries = [
    'United States', 'United Kingdom', 'Canada', 'Australia', 
    'Germany', 'France', 'Italy', 'Spain', 'Netherlands',
    'Sweden', 'Norway', 'Denmark', 'Finland', 'Switzerland',
    'Austria', 'Belgium', 'Ireland', 'New Zealand', 'Singapore',
    'Bangladesh', 'India', 'Pakistan', 'Sri Lanka', 'Nepal',
    'Malaysia', 'Indonesia', 'Philippines', 'Vietnam', 'Thailand'
];

// Currency list
const currencies = [
    { code: 'USD', symbol: '$', name: 'US Dollar' },
    { code: 'EUR', symbol: '€', name: 'Euro' },
    { code: 'GBP', symbol: '£', name: 'British Pound' },
    { code: 'CAD', symbol: 'C$', name: 'Canadian Dollar' },
    { code: 'AUD', symbol: 'A$', name: 'Australian Dollar' },
    { code: 'JPY', symbol: '¥', name: 'Japanese Yen' },
    { code: 'CNY', symbol: '¥', name: 'Chinese Yuan' },
    { code: 'INR', symbol: '₹', name: 'Indian Rupee' },
    { code: 'BRL', symbol: 'R$', name: 'Brazilian Real' },
    { code: 'ZAR', symbol: 'R', name: 'South African Rand' },
    { code: 'BDT', symbol: '৳', name: 'Bangladeshi Taka' },
    { code: 'PKR', symbol: '₨', name: 'Pakistani Rupee' },
    { code: 'LKR', symbol: 'Rs', name: 'Sri Lankan Rupee' },
    { code: 'NPR', symbol: 'Rs', name: 'Nepalese Rupee' },
    { code: 'MYR', symbol: 'RM', name: 'Malaysian Ringgit' },
    { code: 'IDR', symbol: 'Rp', name: 'Indonesian Rupiah' },
    { code: 'PHP', symbol: '₱', name: 'Philippine Peso' },
    { code: 'VND', symbol: '₫', name: 'Vietnamese Dong' },
    { code: 'THB', symbol: '฿', name: 'Thai Baht' },
    { code: 'SGD', symbol: 'S$', name: 'Singapore Dollar' },
];

// Timezones
const timezones = [
    'America/New_York', 'America/Chicago', 'America/Denver', 
    'America/Los_Angeles', 'America/Toronto', 'Europe/London',
    'Europe/Paris', 'Europe/Berlin', 'Asia/Dubai', 'Asia/Kolkata',
    'Asia/Dhaka', 'Asia/Karachi', 'Asia/Colombo', 'Asia/Kathmandu',
    'Asia/Singapore', 'Asia/Tokyo', 'Asia/Shanghai', 'Asia/Bangkok',
    'Australia/Sydney', 'Pacific/Auckland', 'Pacific/Fiji'
];

// Handle form submission
const submitForm = async () => {
    loading.value = true;
    errors.value = {};
    
    try {
        const formData = new FormData();
        
        formData.append('store_name', form.value.store_name || '');
        formData.append('store_tagline', form.value.store_tagline || '');
        formData.append('store_email', form.value.store_email || '');
        formData.append('store_phone', form.value.store_phone || '');
        formData.append('store_address', form.value.store_address || '');
        formData.append('store_country', form.value.store_country || 'United States');
        formData.append('store_currency', form.value.store_currency || 'USD');
        formData.append('store_timezone', form.value.store_timezone || 'America/New_York');
        formData.append('store_status', form.value.store_status || 'active');
        formData.append('maintenance_mode', form.value.maintenance_mode ? '1' : '0');
        
        if (form.value.store_logo && form.value.store_logo instanceof File) {
            formData.append('store_logo', form.value.store_logo);
        }
        if (form.value.store_favicon && form.value.store_favicon instanceof File) {
            formData.append('store_favicon', form.value.store_favicon);
        }

        const response = await axios.post('/settings/store', formData, {
            headers: {
                'Content-Type': 'multipart/form-data',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Accept': 'application/json'
            }
        });

        if (response.data.type === 'success') {
            showToast(response.data.message, 'success');
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        }

    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors || {};
            const errorMessages = Object.values(errors.value).flat();
            showToast('Validation failed: ' + errorMessages.join(', '), 'error');
        } else if (error.response?.data?.message) {
            showToast(error.response.data.message, 'error');
        } else {
            showToast('Failed to save settings. Please try again.', 'error');
        }
    } finally {
        loading.value = false;
    }
};

// Handle logo upload
const handleLogoUpload = (event) => {
    const file = event.target.files[0];
    if (file) {
        if (file.size > 2 * 1024 * 1024) {
            showToast('Logo file size must be less than 2MB', 'error');
            event.target.value = '';
            return;
        }
        
        const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/svg+xml', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            showToast('Please upload a valid image file', 'error');
            event.target.value = '';
            return;
        }
        
        form.value.store_logo = file;
        const reader = new FileReader();
        reader.onload = (e) => {
            existingLogo.value = e.target.result;
        };
        reader.readAsDataURL(file);
    }
};

// Handle favicon upload
const handleFaviconUpload = (event) => {
    const file = event.target.files[0];
    if (file) {
        if (file.size > 1 * 1024 * 1024) {
            showToast('Favicon file size must be less than 1MB', 'error');
            event.target.value = '';
            return;
        }
        
        const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/svg+xml', 'image/webp', 'image/x-icon'];
        if (!allowedTypes.includes(file.type)) {
            showToast('Please upload a valid image file', 'error');
            event.target.value = '';
            return;
        }
        
        form.value.store_favicon = file;
        const reader = new FileReader();
        reader.onload = (e) => {
            existingFavicon.value = e.target.result;
        };
        reader.readAsDataURL(file);
    }
};

// Toast notification
const showToast = (message, type = 'success') => {
    if (toast.value.timeout) clearTimeout(toast.value.timeout);
    toast.value.message = message;
    toast.value.type = type;
    toast.value.show = true;
    toast.value.timeout = setTimeout(() => {
        toast.value.show = false;
    }, 5000);
};

const hideToast = () => {
    toast.value.show = false;
    if (toast.value.timeout) {
        clearTimeout(toast.value.timeout);
        toast.value.timeout = null;
    }
};
</script>

<template>
    <Head :title="'General Settings | ' + storeName" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg sm:text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                        ⚙️ General Settings
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5">Manage your store configuration and preferences</p>
                </div>
                <div class="flex flex-wrap gap-2 w-full sm:w-auto">
                    <button type="reset"
                        class="flex-1 sm:flex-none px-3 sm:px-4 py-1.5 sm:py-2 text-xs sm:text-sm bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl transition-all duration-200 font-medium">
                        Reset
                    </button>
                    <button @click="submitForm" :disabled="loading"
                        class="flex-1 sm:flex-none px-4 sm:px-6 py-1.5 sm:py-2 text-xs sm:text-sm bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 font-semibold flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg v-if="!loading" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                        </svg>
                        <svg v-else class="w-4 h-4 sm:w-5 sm:h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                        </svg>
                        <span class="hidden xs:inline">{{ loading ? 'Saving...' : 'Save Settings' }}</span>
                        <span class="xs:hidden">{{ loading ? 'Saving...' : 'Save' }}</span>
                    </button>
                </div>
            </div>
        </template>

        <div class="py-4 sm:py-6 lg:py-8">
            <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8">
                <!-- Toast -->
                <div v-if="toast.show" 
                    class="fixed top-16 sm:top-20 right-2 sm:right-4 z-50 max-w-[calc(100%-1rem)] sm:max-w-sm w-full shadow-2xl rounded-xl overflow-hidden"
                    :class="toast.type === 'success' ? 'bg-gradient-to-r from-green-500 to-green-600' : 'bg-gradient-to-r from-red-500 to-red-600'">
                    <div class="p-3 sm:p-4 flex items-start gap-2 sm:gap-3">
                        <span class="text-xl sm:text-2xl">{{ toast.type === 'success' ? '🎉' : '😓' }}</span>
                        <p class="flex-1 text-xs sm:text-sm font-medium text-white">{{ toast.message }}</p>
                        <button @click="hideToast" class="text-white hover:text-gray-200 transition text-lg sm:text-xl">✕</button>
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
                                    ⚙️
                                </div>
                                <div class="min-w-0">
                                    <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-gray-900 dark:text-white truncate">General Settings</h1>
                                    <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 mt-0.5 sm:mt-1 truncate">Configure your store preferences and branding</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Store Information -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700 hover:shadow-2xl transition-shadow duration-300 group">
                        <div class="p-4 sm:p-6 lg:p-8">
                            <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-xl sm:text-2xl text-white shadow-lg group-hover:scale-110 transition-transform duration-300 flex-shrink-0">
                                    🏪
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white truncate">Store Information</h3>
                                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 truncate">Basic information about your store</p>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                                <!-- Store Name -->
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        Store Name <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 text-base sm:text-lg">🏷️</span>
                                        <input v-model="form.store_name" type="text"
                                            class="w-full pl-9 sm:pl-10 pr-3 sm:pr-4 py-2 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200 font-medium"
                                            placeholder="Enter store name" required>
                                    </div>
                                    <p v-if="errors.store_name" class="text-red-500 text-xs mt-1">{{ errors.store_name[0] }}</p>
                                </div>

                                <!-- Store Tagline -->
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        Store Tagline
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 text-base sm:text-lg">💬</span>
                                        <input v-model="form.store_tagline" type="text"
                                            class="w-full pl-9 sm:pl-10 pr-3 sm:pr-4 py-2 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200"
                                            placeholder="Enter store tagline">
                                    </div>
                                </div>

                                <!-- Store Email -->
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        Store Email <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 text-base sm:text-lg">✉️</span>
                                        <input v-model="form.store_email" type="email"
                                            class="w-full pl-9 sm:pl-10 pr-3 sm:pr-4 py-2 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200"
                                            placeholder="store@example.com" required>
                                    </div>
                                    <p v-if="errors.store_email" class="text-red-500 text-xs mt-1">{{ errors.store_email[0] }}</p>
                                </div>

                                <!-- Store Phone -->
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        Store Phone
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 text-base sm:text-lg">📞</span>
                                        <input v-model="form.store_phone" type="tel"
                                            class="w-full pl-9 sm:pl-10 pr-3 sm:pr-4 py-2 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200"
                                            placeholder="+1 (555) 123-4567">
                                    </div>
                                </div>

                                <!-- Store Address -->
                                <div class="sm:col-span-2">
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        Store Address
                                    </label>
                                    <div class="relative">
                                        <span class="absolute top-3 left-3 text-gray-400 text-base sm:text-lg">📍</span>
                                        <textarea v-model="form.store_address" rows="2 sm:rows-3"
                                            class="w-full pl-9 sm:pl-10 pr-3 sm:pr-4 py-2 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200"
                                            placeholder="Enter store address"></textarea>
                                    </div>
                                </div>

                                <!-- Country -->
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        Country <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 text-base sm:text-lg">🌍</span>
                                        <select v-model="form.store_country"
                                            class="w-full pl-9 sm:pl-10 pr-8 sm:pr-10 py-2 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200 appearance-none">
                                            <option v-for="country in countries" :key="country" :value="country">
                                                {{ country }}
                                            </option>
                                        </select>
                                    </div>
                                    <p v-if="errors.store_country" class="text-red-500 text-xs mt-1">{{ errors.store_country[0] }}</p>
                                </div>

                                <!-- Currency -->
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        Currency <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 text-base sm:text-lg">💰</span>
                                        <select v-model="form.store_currency"
                                            class="w-full pl-9 sm:pl-10 pr-8 sm:pr-10 py-2 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200 appearance-none">
                                            <option v-for="currency in currencies" :key="currency.code" :value="currency.code">
                                                {{ currency.symbol }} - {{ currency.code }}
                                            </option>
                                        </select>
                                    </div>
                                    <p v-if="errors.store_currency" class="text-red-500 text-xs mt-1">{{ errors.store_currency[0] }}</p>
                                </div>

                                <!-- Timezone -->
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        Timezone <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 text-base sm:text-lg">🕐</span>
                                        <select v-model="form.store_timezone"
                                            class="w-full pl-9 sm:pl-10 pr-8 sm:pr-10 py-2 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200 appearance-none">
                                            <option v-for="timezone in timezones" :key="timezone" :value="timezone">
                                                {{ timezone.replace('_', ' ') }}
                                            </option>
                                        </select>
                                    </div>
                                    <p v-if="errors.store_timezone" class="text-red-500 text-xs mt-1">{{ errors.store_timezone[0] }}</p>
                                </div>

                                <!-- Store Status -->
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5">
                                        Store Status <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 text-base sm:text-lg">📊</span>
                                        <select v-model="form.store_status"
                                            class="w-full pl-9 sm:pl-10 pr-8 sm:pr-10 py-2 sm:py-3 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-transparent dark:bg-gray-700 dark:text-white transition-all duration-200 appearance-none">
                                            <option value="active">🟢 Active</option>
                                            <option value="inactive">🔴 Inactive</option>
                                            <option value="maintenance">🟡 Maintenance</option>
                                        </select>
                                    </div>
                                    <p v-if="errors.store_status" class="text-red-500 text-xs mt-1">{{ errors.store_status[0] }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Store Branding -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700 hover:shadow-2xl transition-shadow duration-300 group">
                        <div class="p-4 sm:p-6 lg:p-8">
                            <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-br from-purple-500 to-pink-600 flex items-center justify-center text-xl sm:text-2xl text-white shadow-lg group-hover:scale-110 transition-transform duration-300 flex-shrink-0">
                                    🎨
                                </div>
                                <div class="min-w-0">
                                    <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white truncate">Store Branding</h3>
                                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 truncate">Customize your store appearance</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Store Logo -->
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2 sm:mb-3">
                                        Store Logo
                                    </label>
                                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 sm:gap-4">
                                        <div class="relative group w-20 h-20 sm:w-24 sm:h-24 flex-shrink-0">
                                            <div v-if="existingLogo" class="w-full h-full rounded-xl overflow-hidden border-2 border-gray-200 dark:border-gray-600 shadow-lg hover:shadow-xl transition-shadow">
                                                <img :src="existingLogo" alt="Store Logo" class="w-full h-full object-cover">
                                            </div>
                                            <div v-else class="w-full h-full rounded-xl bg-gradient-to-br from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-800 flex items-center justify-center border-2 border-dashed border-gray-300 dark:border-gray-600">
                                                <svg class="w-8 h-8 sm:w-10 sm:h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                </svg>
                                            </div>
                                            <div class="absolute -top-2 -right-2 bg-blue-500 rounded-full p-1 shadow-lg">
                                                <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                                </svg>
                                            </div>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <input type="file" @change="handleLogoUpload" accept="image/*" class="hidden" id="logo-upload">
                                            <label for="logo-upload" 
                                                class="cursor-pointer inline-block px-3 sm:px-4 py-1.5 sm:py-2.5 text-xs sm:text-sm bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white rounded-xl transition-all duration-200 font-semibold shadow-md hover:shadow-lg">
                                                📁 Choose Logo
                                            </label>
                                            <p class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 mt-1 sm:mt-2">Max: 2MB • JPG, PNG, WEBP</p>
                                            <p v-if="errors.store_logo" class="text-red-500 text-xs mt-1">{{ errors.store_logo[0] }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Favicon -->
                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2 sm:mb-3">
                                        Favicon
                                    </label>
                                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 sm:gap-4">
                                        <div class="relative group w-14 h-14 sm:w-16 sm:h-16 flex-shrink-0">
                                            <div v-if="existingFavicon" class="w-full h-full rounded-xl overflow-hidden border-2 border-gray-200 dark:border-gray-600 shadow-lg hover:shadow-xl transition-shadow">
                                                <img :src="existingFavicon" alt="Favicon" class="w-full h-full object-cover">
                                            </div>
                                            <div v-else class="w-full h-full rounded-xl bg-gradient-to-br from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-800 flex items-center justify-center border-2 border-dashed border-gray-300 dark:border-gray-600">
                                                <svg class="w-6 h-6 sm:w-8 sm:h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                </svg>
                                            </div>
                                            <div class="absolute -top-2 -right-2 bg-purple-500 rounded-full p-1 shadow-lg">
                                                <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                                </svg>
                                            </div>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <input type="file" @change="handleFaviconUpload" accept="image/*" class="hidden" id="favicon-upload">
                                            <label for="favicon-upload" 
                                                class="cursor-pointer inline-block px-3 sm:px-4 py-1.5 sm:py-2.5 text-xs sm:text-sm bg-gradient-to-r from-purple-500 to-purple-600 hover:from-purple-600 hover:to-purple-700 text-white rounded-xl transition-all duration-200 font-semibold shadow-md hover:shadow-lg">
                                                📁 Choose Favicon
                                            </label>
                                            <p class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 mt-1 sm:mt-2">Max: 1MB • JPG, PNG, WEBP, ICO</p>
                                            <p v-if="errors.store_favicon" class="text-red-500 text-xs mt-1">{{ errors.store_favicon[0] }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Maintenance Mode -->
                                <div class="md:col-span-2">
                                    <div class="bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-700/30 dark:to-gray-800/30 rounded-xl p-4 sm:p-5 border border-gray-200 dark:border-gray-600">
                                        <label class="flex items-start gap-2 sm:gap-3 cursor-pointer">
                                            <div class="flex items-center h-5 mt-0.5">
                                                <input v-model="form.maintenance_mode" type="checkbox" class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600 rounded-lg focus:ring-2 focus:ring-blue-500">
                                            </div>
                                            <div class="min-w-0">
                                                <span class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 flex items-center gap-2">
                                                    🔧 Enable Maintenance Mode
                                                </span>
                                                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5 sm:mt-1">
                                                    When enabled, only admins can access the store. Customers will see a maintenance page.
                                                </p>
                                                <div class="mt-1.5 sm:mt-2">
                                                    <span v-if="form.maintenance_mode" class="inline-flex items-center px-2 py-0.5 sm:px-2.5 sm:py-0.5 rounded-full text-[10px] sm:text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                                                        ⚠️ Maintenance Mode Active
                                                    </span>
                                                    <span v-else class="inline-flex items-center px-2 py-0.5 sm:px-2.5 sm:py-0.5 rounded-full text-[10px] sm:text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200">
                                                        ✅ Normal Mode
                                                    </span>
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 sm:gap-4 pt-4 sm:pt-6 border-t-2 border-gray-200 dark:border-gray-700">
                        <div class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 flex items-center gap-2">
                            <span class="text-base sm:text-xl">💡</span>
                            <span class="truncate"><span class="font-semibold">Tip:</span> All changes will be applied immediately after saving.</span>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-2 sm:gap-3">
                            <button type="reset"
                                class="px-4 sm:px-6 py-2 sm:py-3 text-sm sm:text-base bg-gray-200 dark:bg-gray-700 hover:bg-gray-300 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl transition-all duration-200 font-semibold shadow-md hover:shadow-lg">
                                Reset
                            </button>
                            <button type="submit" :disabled="loading"
                                class="px-6 sm:px-8 py-2 sm:py-3 text-sm sm:text-base bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 font-bold flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed">
                                <svg v-if="!loading" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                                </svg>
                                <svg v-else class="w-4 h-4 sm:w-5 sm:h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                </svg>
                                {{ loading ? 'Saving...' : 'Save Settings' }}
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

/* Extra small devices (phones, 320px and up) */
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

/* Small devices (phones, 481px and up) */
@media (min-width: 481px) and (max-width: 767px) {
    input, select, textarea {
        font-size: 15px !important;
    }
}

/* Medium devices (tablets, 768px and up) */
@media (min-width: 768px) and (max-width: 1023px) {
    .grid-cols-1 {
        grid-template-columns: repeat(1, 1fr) !important;
    }
}

/* Large devices (laptops, 1024px and up) */
@media (min-width: 1024px) {
    .grid-cols-1 {
        grid-template-columns: repeat(2, 1fr) !important;
    }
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
</style>