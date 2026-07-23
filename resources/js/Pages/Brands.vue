<script setup>
import { ref, onMounted, watch } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

// Props from server
const page = usePage();
const brands = ref(page.props.brands?.data || []);
const pagination = ref(page.props.brands || {
    current_page: 1,
    last_page: 1,
    per_page: 12,
    total: 0,
    links: []
});

// Filter state
const filters = ref({
    search: '',
    status: '',
    sort_by: 'created_at',
    sort_direction: 'desc'
});

// State
const showModal = ref(false);
const isEditing = ref(false);
const loading = ref(false);
const toast = ref({
    show: false,
    message: '',
    type: 'success'
});

// Image preview
const logoPreview = ref(null);
const logoFile = ref(null);

// Form data
const form = ref({
    id: null,
    name: '',
    slug: '',
    logo: '',
    description: '',
    website: '',
    status: 'active'
});

// Debounce function for search
let searchTimeout = null;
const debouncedSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 300);
};

// Apply filters and fetch data (NO LOADING INDICATOR)
const applyFilters = () => {
    const queryParams = new URLSearchParams();

    if (filters.value.search) queryParams.append('search', filters.value.search);
    if (filters.value.status) queryParams.append('status', filters.value.status);
    if (filters.value.sort_by) queryParams.append('sort_by', filters.value.sort_by);
    if (filters.value.sort_direction) queryParams.append('sort_direction', filters.value.sort_direction);

    router.get(`/brands?${queryParams.toString()}`, {}, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        only: ['brands'],
        onSuccess: () => {
            brands.value = page.props.brands?.data || [];
            pagination.value = page.props.brands || pagination.value;
        },
        onError: () => {
            showToast('Error applying filters', 'error');
        }
    });
};

// Change page
const changePage = (url) => {
    if (!url || url === '#') return;

    router.get(url, {}, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        only: ['brands'],
        onSuccess: () => {
            brands.value = page.props.brands?.data || [];
            pagination.value = page.props.brands || pagination.value;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        onError: () => {
            showToast('Error loading page', 'error');
        }
    });
};

// Reset filters
const resetFilters = () => {
    filters.value = {
        search: '',
        status: '',
        sort_by: 'created_at',
        sort_direction: 'desc'
    };
    applyFilters();
};

// Toggle sort
const toggleSort = (column) => {
    if (filters.value.sort_by === column) {
        filters.value.sort_direction = filters.value.sort_direction === 'asc' ? 'desc' : 'asc';
    } else {
        filters.value.sort_by = column;
        filters.value.sort_direction = 'asc';
    }
    applyFilters();
};

// Watch for search changes with debounce
watch(() => filters.value.search, () => {
    debouncedSearch();
});

// Watch for status changes - immediate
watch(() => filters.value.status, () => {
    applyFilters();
});

// Show toast notification
const showToast = (message, type = 'success') => {
    toast.value = {
        show: true,
        message: message,
        type: type
    };
    setTimeout(() => {
        toast.value.show = false;
    }, 3000);
};

// Generate slug from name
const generateSlug = () => {
    if (form.value.name) {
        form.value.slug = form.value.name
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '');
    }
};

// Handle logo file selection
const handleLogoUpload = (event) => {
    const file = event.target.files[0];
    if (file) {
        const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
        if (!allowedTypes.includes(file.type)) {
            showToast('Please upload JPG, PNG, or WebP image', 'error');
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            showToast('Image size must be less than 2MB', 'error');
            return;
        }

        logoFile.value = file;

        const reader = new FileReader();
        reader.onload = (e) => {
            logoPreview.value = e.target.result;
        };
        reader.readAsDataURL(file);
    }
};

// Remove logo
const removeLogo = () => {
    logoFile.value = null;
    logoPreview.value = null;
    form.value.logo = '';
};

// Open create modal
const openCreateModal = () => {
    isEditing.value = false;
    form.value = {
        id: null,
        name: '',
        slug: '',
        logo: '',
        description: '',
        website: '',
        status: 'active'
    };
    logoPreview.value = null;
    logoFile.value = null;
    showModal.value = true;
};

// Open edit modal
const openEditModal = (brand) => {
    isEditing.value = true;
    form.value = { ...brand };
    if (brand.logo) {
        logoPreview.value = `/storage/brands/${brand.logo}`;
    } else {
        logoPreview.value = null;
    }
    logoFile.value = null;
    showModal.value = true;
};

// Save brand
const saveBrand = () => {
    if (!form.value.name) {
        showToast('Please enter brand name', 'error');
        return;
    }

    loading.value = true;

    const formData = new FormData();
    formData.append('name', form.value.name);
    formData.append('slug', form.value.slug);
    formData.append('description', form.value.description || '');
    formData.append('website', form.value.website || '');
    formData.append('status', form.value.status);

    if (logoFile.value) {
        formData.append('logo', logoFile.value);
    }

    if (isEditing.value) {
        formData.append('_method', 'PUT');
        router.post(`/admin/brands/${form.value.id}`, formData, {
            preserveScroll: true,
            headers: {
                'Content-Type': 'multipart/form-data'
            },
            onSuccess: () => {
                showToast('Brand updated successfully!', 'success');
                showModal.value = false;
                loading.value = false;
                applyFilters();
            },
            onError: (errors) => {
                showToast(Object.values(errors)[0] || 'Error updating brand', 'error');
                loading.value = false;
            }
        });
    } else {
        router.post('/admin/brands', formData, {
            preserveScroll: true,
            headers: {
                'Content-Type': 'multipart/form-data'
            },
            onSuccess: () => {
                showToast('Brand created successfully!', 'success');
                showModal.value = false;
                loading.value = false;
                applyFilters();
            },
            onError: (errors) => {
                showToast(Object.values(errors)[0] || 'Error creating brand', 'error');
                loading.value = false;
            }
        });
    }
};

// Delete brand
const deleteBrand = (brand) => {
    if (confirm(`Are you sure you want to delete ${brand.name}?`)) {
        router.delete(`/admin/brands/${brand.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                showToast('Brand deleted successfully!', 'success');
                applyFilters();
            },
            onError: () => {
                showToast('Error deleting brand', 'error');
            }
        });
    }
};

// Get sort icon
const getSortIcon = (column) => {
    if (filters.value.sort_by !== column) return '↕️';
    return filters.value.sort_direction === 'asc' ? '↑' : '↓';
};

// Check for flash messages
onMounted(() => {
    if (page.props.flash?.success) {
        showToast(page.props.flash.success, 'success');
    }
    if (page.props.flash?.error) {
        showToast(page.props.flash.error, 'error');
    }

    // Initialize filters from URL if any
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('search')) filters.value.search = urlParams.get('search');
    if (urlParams.get('status')) filters.value.status = urlParams.get('status');
    if (urlParams.get('sort_by')) filters.value.sort_by = urlParams.get('sort_by');
    if (urlParams.get('sort_direction')) filters.value.sort_direction = urlParams.get('sort_direction');
});

// Get status badge class
const getStatusBadgeClass = (status) => {
    return status === 'active'
        ? 'bg-gradient-to-r from-emerald-500 to-teal-500 dark:from-emerald-600 dark:to-teal-600 text-white'
        : 'bg-gradient-to-r from-gray-500 to-gray-600 dark:from-gray-600 dark:to-gray-700 text-white';
};

// Get logo background color
const getLogoBgColor = (name) => {
    const colors = [
        'from-pink-500 to-rose-500',
        'from-purple-500 to-indigo-500',
        'from-blue-500 to-cyan-500',
        'from-emerald-500 to-teal-500',
        'from-orange-500 to-amber-500',
        'from-red-500 to-pink-500'
    ];
    const index = name ? name.length % colors.length : 0;
    return colors[index];
};
</script>

<template>
    <AuthenticatedLayout>
        <template #header>
            <div
                class="bg-gradient-to-r from-gray-900 via-purple-900 to-gray-900 dark:from-gray-950 dark:via-purple-950 dark:to-gray-950 -mt-6 -mx-4 px-4 sm:px-6 lg:px-8 py-6 sm:py-8 shadow-xl">
                <div class="max-w-7xl mx-auto">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                        <div>
                            <h2
                                class="text-2xl sm:text-3xl font-bold bg-gradient-to-r from-white to-purple-200 bg-clip-text text-transparent">
                                Brand Management
                            </h2>
                            <p class="text-purple-200 dark:text-purple-300 mt-1 text-xs sm:text-sm">Manage your product
                                brands and categories</p>
                        </div>
                        <button @click="openCreateModal"
                            class="group relative overflow-hidden bg-gradient-to-r from-purple-500 to-pink-500 text-white px-4 sm:px-6 py-2 sm:py-3 rounded-xl hover:shadow-2xl transition-all duration-300 transform hover:scale-105 shadow-lg text-sm sm:text-base w-full sm:w-auto">
                            <span class="relative z-10 flex items-center justify-center gap-2 font-semibold">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4"></path>
                                </svg>
                                Add New Brand
                            </span>
                            <div
                                class="absolute inset-0 bg-gradient-to-r from-purple-600 to-pink-600 transform translate-y-full group-hover:translate-y-0 transition-transform duration-300">
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <div
            class="py-6 sm:py-12 bg-gradient-to-br from-gray-50 to-purple-50 dark:from-gray-900 dark:to-gray-800 min-h-screen">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-6 sm:mb-8">
                    <div
                        class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-6 transform hover:scale-105 transition-transform duration-300">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-xs sm:text-sm font-medium">Total Brands
                                </p>
                                <p class="text-2xl sm:text-3xl font-bold text-gray-800 dark:text-white mt-1">{{
                                    pagination.total
                                    || brands.length }}</p>
                            </div>
                            <div class="bg-gradient-to-r from-purple-500 to-pink-500 rounded-full p-2 sm:p-3 shadow-lg">
                                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                    <div
                        class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-6 transform hover:scale-105 transition-transform duration-300">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-xs sm:text-sm font-medium">Active Brands
                                </p>
                                <p class="text-2xl sm:text-3xl font-bold text-gray-800 dark:text-white mt-1">{{
                                    brands.filter(b => b.status === 'active').length }}</p>
                            </div>
                            <div
                                class="bg-gradient-to-r from-emerald-500 to-teal-500 rounded-full p-2 sm:p-3 shadow-lg">
                                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                    <div
                        class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-6 transform hover:scale-105 transition-transform duration-300">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-xs sm:text-sm font-medium">Total
                                    Products</p>
                                <p class="text-2xl sm:text-3xl font-bold text-gray-800 dark:text-white mt-1">{{
                                    brands.reduce((sum, b) => sum + (b.products_count || 0), 0) }}</p>
                            </div>
                            <div class="bg-gradient-to-r from-blue-500 to-cyan-500 rounded-full p-2 sm:p-3 shadow-lg">
                                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                    <div
                        class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-6 transform hover:scale-105 transition-transform duration-300">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-xs sm:text-sm font-medium">Inactive
                                    Brands</p>
                                <p class="text-2xl sm:text-3xl font-bold text-gray-800 dark:text-white mt-1">{{
                                    brands.filter(b=> b.status === 'inactive').length }}</p>
                            </div>
                            <div
                                class="bg-gradient-to-r from-gray-500 to-gray-600 dark:from-gray-600 dark:to-gray-700 rounded-full p-2 sm:p-3 shadow-lg">
                                <svg class="w-5 h-5 sm:w-6 sm:h-6 text-white" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636">
                                    </path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters Section -->
                <div
                    class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-6 mb-6 sm:mb-8">
                    <div class="flex flex-col lg:flex-row gap-4 items-start lg:items-end justify-between">
                        <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <!-- Search Input -->
                            <div>
                                <label
                                    class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-2">Search</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <svg class="h-4 w-4 sm:h-5 sm:w-5 text-gray-400 dark:text-gray-500" fill="none"
                                            stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                        </svg>
                                    </div>
                                    <input v-model="filters.search" type="text"
                                        class="w-full pl-8 sm:pl-10 pr-3 py-1.5 sm:py-2 text-sm sm:text-base border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all"
                                        placeholder="Search by name or slug..." />
                                </div>
                            </div>

                            <!-- Status Filter -->
                            <div>
                                <label
                                    class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-2">Status</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <svg class="h-4 w-4 sm:h-5 sm:w-5 text-gray-400 dark:text-gray-500" fill="none"
                                            stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                    </div>
                                    <select v-model="filters.status"
                                        class="w-full pl-8 sm:pl-10 pr-3 py-1.5 sm:py-2 text-sm sm:text-base border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all appearance-none">
                                        <option value="">All Status</option>
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Sort Options -->
                            <div>
                                <label
                                    class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-2">Sort
                                    By</label>
                                <div class="flex gap-2 flex-wrap">
                                    <button @click="toggleSort('name')"
                                        class="px-3 py-1.5 text-xs sm:text-sm bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/30 transition-all"
                                        :class="{ 'bg-purple-500 dark:bg-purple-600 text-white': filters.sort_by === 'name' }">
                                        Name {{ getSortIcon('name') }}
                                    </button>
                                    <button @click="toggleSort('products_count')"
                                        class="px-3 py-1.5 text-xs sm:text-sm bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/30 transition-all"
                                        :class="{ 'bg-purple-500 dark:bg-purple-600 text-white': filters.sort_by === 'products_count' }">
                                        Products {{ getSortIcon('products_count') }}
                                    </button>
                                    <button @click="toggleSort('created_at')"
                                        class="px-3 py-1.5 text-xs sm:text-sm bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/30 transition-all"
                                        :class="{ 'bg-purple-500 dark:bg-purple-600 text-white': filters.sort_by === 'created_at' }">
                                        Date {{ getSortIcon('created_at') }}
                                    </button>
                                    <button @click="resetFilters"
                                        class="px-3 py-1.5 text-xs sm:text-sm bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-all"
                                        title="Reset filters">
                                        🔄
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Brands Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-6">
                    <div v-for="brand in brands" :key="brand.id"
                        class="group bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg dark:shadow-gray-800/30 overflow-hidden hover:shadow-2xl dark:hover:shadow-gray-700/40 transition-all duration-300 transform hover:-translate-y-2">
                        <!-- Brand Header -->
                        <div
                            :class="['bg-gradient-to-r', getLogoBgColor(brand.name), 'p-4 sm:p-6 text-white relative overflow-hidden']">
                            <div
                                class="absolute top-0 right-0 -mt-4 -mr-4 w-20 h-20 sm:w-24 sm:h-24 bg-white opacity-10 rounded-full">
                            </div>
                            <div
                                class="absolute bottom-0 left-0 -mb-4 -ml-4 w-20 h-20 sm:w-24 sm:h-24 bg-white opacity-10 rounded-full">
                            </div>
                            <div class="flex items-center gap-3 sm:gap-4 relative z-10">
                                <div
                                    class="w-14 h-14 sm:w-16 sm:h-16 bg-white bg-opacity-30 rounded-xl flex items-center justify-center backdrop-blur-sm shadow-lg overflow-hidden">
                                    <img v-if="brand.logo" :src="`/storage/brands/${brand.logo}`" :alt="brand.name"
                                        class="w-full h-full object-cover" loading="lazy" />
                                    <span v-else class="text-3xl sm:text-4xl">🏷️</span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="font-bold text-lg sm:text-xl truncate">{{ brand.name }}</h3>
                                    <p class="text-white text-opacity-90 text-xs truncate">{{ brand.slug }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Brand Body -->
                        <div class="p-4 sm:p-6">
                            <div class="space-y-2 sm:space-y-3">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-500 dark:text-gray-400 text-xs sm:text-sm">Status</span>
                                    <span :class="[
                                        getStatusBadgeClass(brand.status),
                                        'px-2 sm:px-3 py-1 rounded-full text-xs font-semibold shadow-sm'
                                    ]">
                                        {{ brand.status === 'active' ? '🟢 Active' : '⚫ Inactive' }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-500 dark:text-gray-400 text-xs sm:text-sm">Products</span>
                                    <span class="text-gray-700 dark:text-gray-300 font-semibold text-sm sm:text-base">{{
                                        brand.products_count || 0 }} items</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-500 dark:text-gray-400 text-xs sm:text-sm">Created</span>
                                    <span class="text-gray-700 dark:text-gray-300 text-xs">{{ new
                                        Date(brand.created_at).toLocaleDateString() }}</span>
                                </div>
                                <div v-if="brand.website" class="flex justify-between items-center">
                                    <span class="text-gray-500 dark:text-gray-400 text-xs sm:text-sm">Website</span>
                                    <a :href="brand.website" target="_blank"
                                        class="text-purple-600 dark:text-purple-400 hover:text-purple-700 dark:hover:text-purple-300 text-xs truncate max-w-[150px]">
                                        {{ brand.website }}
                                    </a>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div
                                class="flex gap-2 sm:gap-3 mt-4 sm:mt-6 pt-3 sm:pt-4 border-t border-gray-100 dark:border-gray-700">
                                <button @click="openEditModal(brand)"
                                    class="flex-1 bg-gradient-to-r from-blue-500 to-blue-600 text-white px-3 sm:px-4 py-2 rounded-lg sm:rounded-xl hover:from-blue-600 hover:to-blue-700 transition-all duration-200 flex items-center justify-center gap-2 transform hover:scale-105 text-xs sm:text-sm">
                                    <svg class="w-3 h-3 sm:w-4 sm:h-4" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                        </path>
                                    </svg>
                                    Edit
                                </button>
                                <!-- <button
                                    @click="deleteBrand(brand)"
                                    class="flex-1 bg-gradient-to-r from-red-500 to-pink-500 text-white px-3 sm:px-4 py-2 rounded-lg sm:rounded-xl hover:from-red-600 hover:to-pink-600 transition-all duration-200 flex items-center justify-center gap-2 transform hover:scale-105 text-xs sm:text-sm"
                                >
                                    <svg class="w-3 h-3 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                    Delete
                                </button> -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="brands.length === 0" class="text-center py-12">
                    <div
                        class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-8 sm:p-12">
                        <div
                            class="w-20 h-20 sm:w-24 sm:h-24 bg-gradient-to-r from-purple-500 to-pink-500 rounded-full flex items-center justify-center mx-auto mb-4 sm:mb-6 shadow-lg">
                            <svg class="w-10 h-10 sm:w-12 sm:h-12 text-white" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                            </svg>
                        </div>
                        <h3 class="text-lg sm:text-xl font-semibold text-gray-800 dark:text-white mb-2">No brands found
                        </h3>
                        <p class="text-gray-500 dark:text-gray-400 text-sm sm:text-base mb-4 sm:mb-6">Try adjusting your
                            search
                            or filters</p>
                        <button @click="resetFilters"
                            class="px-6 py-2 bg-gradient-to-r from-purple-500 to-pink-500 text-white rounded-lg hover:shadow-lg transition-all">
                            Clear Filters
                        </button>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="pagination.last_page > 1" class="mt-6 sm:mt-8 flex justify-center">
                    <div class="flex flex-wrap gap-1 sm:gap-2 justify-center">
                        <button v-for="(link, index) in pagination.links" :key="index" @click="changePage(link.url)"
                            :disabled="!link.url || link.active" :class="[
                                'px-3 sm:px-4 py-1.5 sm:py-2 text-xs sm:text-sm rounded-lg transition-all',
                                link.active
                                    ? 'bg-gradient-to-r from-purple-500 to-pink-500 text-white shadow-md'
                                    : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-purple-100 dark:hover:bg-purple-900/30 hover:text-purple-700 dark:hover:text-purple-300',
                                !link.url && 'opacity-50 cursor-not-allowed'
                            ]" v-html="link.label"></button>
                    </div>
                </div>

                <!-- Pagination Info -->
                <div v-if="pagination.total > 0" class="mt-4 text-center text-sm text-gray-600 dark:text-gray-400">
                    Showing {{ brands.length }} of {{ pagination.total }} brands
                </div>
            </div>
        </div>

        <!-- Toast Notification -->
        <transition enter-active-class="transform ease-out duration-300 transition"
            enter-from-class="-translate-y-full opacity-0" enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transform ease-in duration-200 transition" leave-from-class="translate-y-0 opacity-100"
            leave-to-class="-translate-y-full opacity-0">
            <div v-if="toast.show" :class="[
                'fixed top-4 right-4 left-4 sm:left-auto sm:right-4 min-w-[calc(100%-2rem)] sm:min-w-[320px] max-w-full sm:max-w-md rounded-xl sm:rounded-2xl shadow-2xl z-50 overflow-hidden',
                toast.type === 'success' ? 'bg-gradient-to-r from-emerald-500 to-teal-500' : 'bg-gradient-to-r from-red-500 to-pink-500'
            ]" role="alert">
                <div class="px-3 sm:px-4 py-2 sm:py-3 text-white">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 sm:gap-3 flex-1 min-w-0">
                            <div
                                class="w-6 h-6 sm:w-8 sm:h-8 bg-white bg-opacity-30 rounded-full flex items-center justify-center flex-shrink-0">
                                <svg v-if="toast.type === 'success'" class="w-3 h-3 sm:w-4 sm:h-4" fill="currentColor"
                                    viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                        clip-rule="evenodd" />
                                </svg>
                                <svg v-else class="w-3 h-3 sm:w-4 sm:h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                        clip-rule="evenodd" />
                                </svg>
                            </div>
                            <span class="font-semibold text-xs sm:text-sm truncate">{{ toast.message }}</span>
                        </div>
                        <button @click="toast.show = false"
                            class="text-white hover:text-white/80 transition flex-shrink-0">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                    clip-rule="evenodd" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="h-1 bg-white bg-opacity-30 animate-progress"></div>
            </div>
        </transition>

        <!-- Create/Edit Modal -->
        <div v-if="showModal"
            class="fixed inset-0 bg-black bg-opacity-50 dark:bg-black/70 backdrop-blur-sm overflow-y-auto h-full w-full z-50 flex items-center justify-center p-3 sm:p-4">
            <div
                class="relative bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-2xl dark:shadow-gray-900/50 w-full max-w-[95%] sm:max-w-lg transform transition-all duration-300 scale-100 my-4">
                <!-- Modal Header -->
                <div
                    class="bg-gradient-to-r from-purple-500 to-pink-500 p-4 sm:p-6 rounded-t-xl sm:rounded-t-2xl text-white">
                    <div class="flex justify-between items-center">
                        <h3 class="text-lg sm:text-xl font-bold">{{ isEditing ? 'Edit Brand' : 'Add New Brand' }}</h3>
                        <button @click="showModal = false"
                            class="text-white hover:text-white/80 transition text-2xl sm:text-3xl leading-none">&times;</button>
                    </div>
                    <p class="text-purple-100 text-xs sm:text-sm mt-1">Fill in the brand details below</p>
                </div>

                <!-- Modal Body -->
                <form @submit.prevent="saveBrand" class="p-4 sm:p-6">
                    <div class="space-y-3 sm:space-y-4">
                        <!-- Brand Name -->
                        <div>
                            <label
                                class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-2">Brand
                                Name *</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-4 w-4 sm:h-5 sm:w-5 text-gray-400 dark:text-gray-500" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                    </svg>
                                </div>
                                <input v-model="form.name" type="text" required @input="generateSlug"
                                    class="w-full pl-8 sm:pl-10 pr-3 py-1.5 sm:py-2 text-sm sm:text-base border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all"
                                    placeholder="Enter brand name" />
                            </div>
                        </div>

                        <!-- Slug -->
                        <div>
                            <label
                                class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-2">Slug</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-4 w-4 sm:h-5 sm:w-5 text-gray-400 dark:text-gray-500" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                    </svg>
                                </div>
                                <input v-model="form.slug" type="text"
                                    class="w-full pl-8 sm:pl-10 pr-3 py-1.5 sm:py-2 text-sm sm:text-base border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all"
                                    placeholder="auto-generated" readonly />
                            </div>
                        </div>

                        <!-- Logo Upload -->
                        <div>
                            <label
                                class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-2">Brand
                                Logo</label>
                            <div
                                class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 dark:border-gray-600 border-dashed rounded-lg hover:border-purple-500 dark:hover:border-purple-400 transition-colors">
                                <div class="space-y-1 text-center">
                                    <div v-if="logoPreview" class="mb-3">
                                        <img :src="logoPreview"
                                            class="mx-auto h-24 w-24 object-cover rounded-lg shadow-md"
                                            alt="Logo preview" />
                                        <button type="button" @click="removeLogo"
                                            class="mt-2 text-xs text-red-600 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300">
                                            Remove Logo
                                        </button>
                                    </div>
                                    <div v-else class="flex flex-col items-center">
                                        <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500"
                                            stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                            <path
                                                d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02"
                                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        <div class="flex text-sm text-gray-600 dark:text-gray-400">
                                            <label for="logo-upload"
                                                class="relative cursor-pointer bg-white dark:bg-gray-800 rounded-md font-medium text-purple-600 dark:text-purple-400 hover:text-purple-500 dark:hover:text-purple-300 focus-within:outline-none">
                                                <span>Upload a file</span>
                                                <input id="logo-upload" type="file" class="sr-only"
                                                    accept="image/jpeg,image/png,image/jpg,image/webp"
                                                    @change="handleLogoUpload" />
                                            </label>
                                            <p class="pl-1">or drag and drop</p>
                                        </div>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">PNG, JPG, WebP up to 2MB</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Website -->
                        <div>
                            <label
                                class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-2">Website
                                (Optional)</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-4 w-4 sm:h-5 sm:w-5 text-gray-400 dark:text-gray-500" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.66 0 3-4 3-9s-1.34-9-3-9m0 18c-1.66 0-3-4-3-9s1.34-9 3-9m-9 9a9 9 0 019-9">
                                        </path>
                                    </svg>
                                </div>
                                <input v-model="form.website" type="url"
                                    class="w-full pl-8 sm:pl-10 pr-3 py-1.5 sm:py-2 text-sm sm:text-base border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all"
                                    placeholder="https://example.com" />
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label
                                class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-2">Description
                                (Optional)</label>
                            <textarea v-model="form.description" rows="3"
                                class="w-full px-3 py-1.5 sm:py-2 text-sm sm:text-base border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all resize-none"
                                placeholder="Enter brand description"></textarea>
                        </div>

                        <!-- Status -->
                        <div>
                            <label
                                class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1 sm:mb-2">Status</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-4 w-4 sm:h-5 sm:w-5 text-gray-400 dark:text-gray-500" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <select v-model="form.status"
                                    class="w-full pl-8 sm:pl-10 pr-3 py-1.5 sm:py-2 text-sm sm:text-base border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all appearance-none">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Actions -->
                    <div class="flex flex-col-reverse sm:flex-row gap-2 sm:gap-3 mt-5 sm:mt-8">
                        <button type="button" @click="showModal = false"
                            class="px-4 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-lg sm:rounded-xl hover:bg-gray-300 dark:hover:bg-gray-500 transition-all font-semibold text-sm sm:text-base w-full sm:w-auto">
                            Cancel
                        </button>
                        <button type="submit" :disabled="loading"
                            class="px-4 py-2 bg-gradient-to-r from-purple-500 to-pink-500 text-white rounded-lg sm:rounded-xl hover:from-purple-600 hover:to-pink-600 transition-all disabled:opacity-50 font-semibold text-sm sm:text-base transform hover:scale-105 w-full sm:w-auto">
                            {{ loading ? 'Saving...' : (isEditing ? 'Update Brand' : 'Create Brand') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
@keyframes progress {
    from {
        width: 100%;
    }

    to {
        width: 0%;
    }
}

.animate-progress {
    animation: progress 3s linear forwards;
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
    background: linear-gradient(to bottom, #a855f7, #ec4899);
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(to bottom, #9333ea, #db2777);
}

/* Dark mode scrollbar */
@media (prefers-color-scheme: dark) {
    ::-webkit-scrollbar-track {
        background: #1f2937;
    }
}

/* Responsive touch targets */
@media (max-width: 640px) {

    button,
    [type="button"],
    [type="submit"],
    select,
    textarea {
        min-height: 40px;
    }
}
</style>
