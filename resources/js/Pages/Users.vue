<script setup>
import { ref, onMounted, computed, watch, onUnmounted } from 'vue';
import { usePage, router, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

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

// Props from server
const users = ref(page.props.users?.data || []);
const pagination = ref(page.props.users || {
    current_page: 1,
    last_page: 1,
    per_page: 12,
    total: 0,
    links: []
});
const currentUser = computed(() => page.props.auth.user);

// Responsive state
const isMobile = ref(false);
const isTablet = ref(false);
const isDesktop = ref(true);

// Filter state
const filters = ref({
    search: '',
    role: '',
    sort_by: 'created_at',
    sort_direction: 'desc'
});

// State
const loading = ref(false);
const showModal = ref(false);
const modalTitle = ref('');
const isEditing = ref(false);
const toast = ref({
    show: false,
    message: '',
    type: 'success'
});
const showMobileFilters = ref(false);

// Form data
const form = ref({
    id: null,
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: 'user'
});

// Check responsive breakpoints
const checkResponsive = () => {
    const width = window.innerWidth;
    isMobile.value = width < 640;
    isTablet.value = width >= 640 && width < 1024;
    isDesktop.value = width >= 1024;

    // Auto close mobile filters on resize to desktop
    if (isDesktop.value) {
        showMobileFilters.value = false;
    }
};

// Debounce function for search
let searchTimeout = null;
const debouncedSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 500);
};

// Apply filters and fetch data
const applyFilters = () => {
    const queryParams = new URLSearchParams();

    if (filters.value.search) queryParams.append('search', filters.value.search);
    if (filters.value.role) queryParams.append('role', filters.value.role);
    if (filters.value.sort_by) queryParams.append('sort_by', filters.value.sort_by);
    if (filters.value.sort_direction) queryParams.append('sort_direction', filters.value.sort_direction);

    router.get(`/admin/users?${queryParams.toString()}`, {}, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        only: ['users'],
        onSuccess: () => {
            users.value = page.props.users?.data || [];
            pagination.value = page.props.users || pagination.value;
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
        only: ['users'],
        onSuccess: () => {
            users.value = page.props.users?.data || [];
            pagination.value = page.props.users || pagination.value;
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
        role: '',
        sort_by: 'created_at',
        sort_direction: 'desc'
    };
    applyFilters();
    if (isMobile.value) {
        showMobileFilters.value = false;
    }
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

// Watch for role changes - immediate
watch(() => filters.value.role, () => {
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

// Check for flash messages
onMounted(() => {
    checkResponsive();
    updateFavicon(); // Update favicon on mount
    window.addEventListener('resize', checkResponsive);

    if (page.props.flash?.success) {
        showToast(page.props.flash.success, 'success');
    }
    if (page.props.flash?.error) {
        showToast(page.props.flash.error, 'error');
    }

    // Initialize filters from URL if any
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('search')) filters.value.search = urlParams.get('search');
    if (urlParams.get('role')) filters.value.role = urlParams.get('role');
    if (urlParams.get('sort_by')) filters.value.sort_by = urlParams.get('sort_by');
    if (urlParams.get('sort_direction')) filters.value.sort_direction = urlParams.get('sort_direction');
});

// Watch for logo changes
watch(storeLogo, () => {
    updateFavicon();
});

onUnmounted(() => {
    window.removeEventListener('resize', checkResponsive);
});

// Open create modal
const openCreateModal = () => {
    modalTitle.value = 'Add New User';
    isEditing.value = false;
    form.value = {
        id: null,
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        role: 'user'
    };
    showModal.value = true;
};

// Open edit modal
const openEditModal = (user) => {
    if (user.id === 1 && user.role === 'admin') {
        showToast('Cannot edit the super admin user!', 'error');
        return;
    }

    modalTitle.value = 'Edit User';
    isEditing.value = true;
    form.value = {
        id: user.id,
        name: user.name,
        email: user.email,
        password: '',
        password_confirmation: '',
        role: user.role
    };
    showModal.value = true;
};

// Save user
const saveUser = () => {
    if (!form.value.name || !form.value.email) {
        showToast('Please fill in all required fields', 'error');
        return;
    }

    if (!isEditing.value && !form.value.password) {
        showToast('Please enter a password', 'error');
        return;
    }

    if (isEditing.value && form.value.password) {
        if (form.value.password !== form.value.password_confirmation) {
            showToast('Passwords do not match', 'error');
            return;
        }
    }

    loading.value = true;

    if (isEditing.value) {
        const updateData = {
            name: form.value.name,
            email: form.value.email,
            role: form.value.role,
            _method: 'PUT'
        };

        if (form.value.password) {
            updateData.password = form.value.password;
        }

        router.post(`/admin/users/${form.value.id}`, updateData, {
            preserveScroll: true,
            onSuccess: () => {
                showToast('User updated successfully!', 'success');
                showModal.value = false;
                loading.value = false;
                applyFilters();
            },
            onError: (errors) => {
                showToast(Object.values(errors)[0] || 'Error updating user', 'error');
                loading.value = false;
            }
        });
    } else {
        router.post('/admin/users', {
            name: form.value.name,
            email: form.value.email,
            password: form.value.password,
            password_confirmation: form.value.password_confirmation,
            role: form.value.role
        }, {
            preserveScroll: true,
            onSuccess: () => {
                showToast('User created successfully!', 'success');
                showModal.value = false;
                loading.value = false;
                applyFilters();
            },
            onError: (errors) => {
                showToast(Object.values(errors)[0] || 'Error creating user', 'error');
                loading.value = false;
            }
        });
    }
};

// Delete user
const deleteUser = (user) => {
    if (user.id === 1 && user.role === 'admin') {
        showToast('Cannot delete the super admin user!', 'error');
        return;
    }

    if (confirm(`Are you sure you want to delete ${user.name}?`)) {
        router.delete(`/admin/users/${user.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                showToast('User deleted successfully!', 'success');
                applyFilters();
            },
            onError: () => {
                showToast('Error deleting user', 'error');
            }
        });
    }
};

// Get role badge class
const getRoleBadgeClass = (role) => {
    return role === 'admin'
        ? 'bg-gradient-to-r from-purple-600 to-pink-600 text-white shadow-md'
        : 'bg-gradient-to-r from-blue-500 to-cyan-500 text-white shadow-md';
};

// Close modal
const closeModal = () => {
    showModal.value = false;
    form.value = {
        id: null,
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        role: 'user'
    };
};

// Get avatar color based on name
const getAvatarColor = (name) => {
    const colors = [
        'from-pink-500 to-rose-500',
        'from-purple-500 to-indigo-500',
        'from-blue-500 to-cyan-500',
        'from-emerald-500 to-teal-500',
        'from-orange-500 to-amber-500',
        'from-red-500 to-pink-500'
    ];
    const index = name.length % colors.length;
    return colors[index];
};

// Get initial
const getInitial = (name) => {
    return name.charAt(0).toUpperCase();
};

// Get sort icon
const getSortIcon = (column) => {
    if (filters.value.sort_by !== column) return '↕️';
    return filters.value.sort_direction === 'asc' ? '↑' : '↓';
};
</script>

<template>
    <Head :title="'User Management | ' + storeName" />

    <AuthenticatedLayout>
        <template #header>
            <div
                class="bg-gradient-to-r from-gray-900 via-purple-900 to-gray-900 dark:from-gray-950 dark:via-purple-950 dark:to-gray-950 -mt-6 -mx-4 px-3 sm:px-4 md:px-6 lg:px-8 py-4 sm:py-6 md:py-8 shadow-xl">
                <div class="max-w-7xl mx-auto">
                    <div class="flex flex-col xs:flex-row justify-between items-start xs:items-center gap-3 sm:gap-4">
                        <div class="w-full xs:w-auto">
                            <h2
                                class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold bg-gradient-to-r from-white to-purple-200 bg-clip-text text-transparent">
                                User Management
                            </h2>
                            <p class="text-purple-200 dark:text-purple-300 mt-0.5 sm:mt-1 text-xs sm:text-sm">Manage and
                                control system users</p>
                        </div>
                        <button @click="openCreateModal"
                            class="group relative overflow-hidden bg-gradient-to-r from-purple-500 to-pink-500 text-white px-3 sm:px-4 md:px-5 lg:px-6 py-1.5 sm:py-2 md:py-2.5 lg:py-3 rounded-lg sm:rounded-xl hover:shadow-2xl transition-all duration-300 transform hover:scale-105 shadow-lg text-xs sm:text-sm md:text-base w-full xs:w-auto">
                            <span
                                class="relative z-10 flex items-center justify-center gap-1.5 sm:gap-2 font-semibold whitespace-nowrap">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4"></path>
                                </svg>
                                <span class="hidden xs:inline">Add New User</span>
                                <span class="xs:hidden">Add</span>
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
            class="py-3 sm:py-4 md:py-6 lg:py-12 bg-gradient-to-br from-gray-50 to-purple-50 dark:from-gray-900 dark:to-gray-800 min-h-screen">
            <div class="max-w-7xl mx-auto px-3 sm:px-4 md:px-6 lg:px-8">
                <!-- Stats Cards - Fully Responsive Grid -->
                <div
                    class="grid grid-cols-1 xs:grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-3 md:gap-4 lg:gap-6 mb-4 sm:mb-5 md:mb-6 lg:mb-8">
                    <div
                        class="bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl md:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-3 sm:p-4 md:p-5 lg:p-6 transform hover:scale-105 transition-transform duration-300">
                        <div class="flex items-center justify-between">
                            <div>
                                <p
                                    class="text-gray-500 dark:text-gray-400 text-[11px] sm:text-xs md:text-sm font-medium">
                                    Total
                                    Users</p>
                                <p
                                    class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-gray-800 dark:text-white mt-0.5 sm:mt-1">
                                    {{ pagination.total || users.length }}</p>
                            </div>
                            <div
                                class="bg-gradient-to-r from-purple-500 to-pink-500 rounded-full p-1.5 sm:p-2 md:p-2.5 lg:p-3 shadow-lg">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-5 md:h-5 lg:w-6 lg:h-6 text-white" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z">
                                    </path>
                                </svg>
                            </div>
                        </div>
                    </div>
                    <div
                        class="bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl md:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-3 sm:p-4 md:p-5 lg:p-6 transform hover:scale-105 transition-transform duration-300">
                        <div class="flex items-center justify-between">
                            <div>
                                <p
                                    class="text-gray-500 dark:text-gray-400 text-[11px] sm:text-xs md:text-sm font-medium">
                                    Admin
                                    Users</p>
                                <p
                                    class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-gray-800 dark:text-white mt-0.5 sm:mt-1">
                                    {{users.filter(u => u.role === 'admin').length}}</p>
                            </div>
                            <div
                                class="bg-gradient-to-r from-purple-600 to-pink-600 rounded-full p-1.5 sm:p-2 md:p-2.5 lg:p-3 shadow-lg">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-5 md:h-5 lg:w-6 lg:h-6 text-white" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z">
                                    </path>
                                </svg>
                            </div>
                        </div>
                    </div>
                    <div
                        class="bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl md:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-3 sm:p-4 md:p-5 lg:p-6 transform hover:scale-105 transition-transform duration-300 xs:col-span-2 lg:col-span-1">
                        <div class="flex items-center justify-between">
                            <div>
                                <p
                                    class="text-gray-500 dark:text-gray-400 text-[11px] sm:text-xs md:text-sm font-medium">
                                    Regular Users</p>
                                <p
                                    class="text-lg sm:text-xl md:text-2xl lg:text-3xl font-bold text-gray-800 dark:text-white mt-0.5 sm:mt-1">
                                    {{users.filter(u => u.role === 'user').length}}</p>
                            </div>
                            <div
                                class="bg-gradient-to-r from-blue-500 to-cyan-500 rounded-full p-1.5 sm:p-2 md:p-2.5 lg:p-3 shadow-lg">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-5 md:h-5 lg:w-6 lg:h-6 text-white" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z">
                                    </path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters Section - Mobile Optimized -->
                <div
                    class="bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl md:rounded-2xl shadow-lg dark:shadow-gray-800/30 mb-4 sm:mb-5 md:mb-6 lg:mb-8">
                    <!-- Mobile Filter Toggle -->
                    <div class="lg:hidden p-3 sm:p-4 border-b border-gray-100 dark:border-gray-700">
                        <button @click="showMobileFilters = !showMobileFilters"
                            class="w-full flex items-center justify-between px-3 py-2 bg-gray-50 dark:bg-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-600 transition">
                            <span class="font-semibold text-gray-700 dark:text-gray-300 text-sm">Filters &
                                Sorting</span>
                            <svg class="w-5 h-5 text-gray-500 dark:text-gray-400 transition-transform"
                                :class="{ 'rotate-180': showMobileFilters }" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Filter Content - Responsive -->
                    <div :class="{ 'hidden lg:block': !showMobileFilters, 'block': showMobileFilters }"
                        class="p-3 sm:p-4 md:p-5 lg:p-6">
                        <div
                            class="flex flex-col lg:flex-row gap-3 lg:gap-4 items-stretch lg:items-end justify-between">
                            <div class="flex-1 grid grid-cols-1 xs:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                                <!-- Search Input -->
                                <div>
                                    <label
                                        class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Search</label>
                                    <div class="relative">
                                        <div
                                            class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4 text-gray-400 dark:text-gray-500"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                            </svg>
                                        </div>
                                        <input v-model="filters.search" type="text"
                                            class="w-full pl-8 sm:pl-10 pr-3 py-1.5 sm:py-2 text-sm border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 dark:focus:ring-purple-400 focus:border-transparent transition-all placeholder-gray-400 dark:placeholder-gray-500"
                                            :placeholder="isMobile ? 'Search...' : 'Search by name or email...'" />
                                    </div>
                                </div>

                                <!-- Role Filter -->
                                <div>
                                    <label
                                        class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Role</label>
                                    <div class="relative">
                                        <div
                                            class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4 text-gray-400 dark:text-gray-500"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z">
                                                </path>
                                            </svg>
                                        </div>
                                        <select v-model="filters.role"
                                            class="w-full pl-8 sm:pl-10 pr-3 py-1.5 sm:py-2 text-sm border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 dark:focus:ring-purple-400 focus:border-transparent transition-all appearance-none">
                                            <option value="">All Roles</option>
                                            <option value="admin">Admin</option>
                                            <option value="user">User</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Sort Options -->
                                <div class="xs:col-span-2 lg:col-span-1">
                                    <label
                                        class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Sort
                                        By</label>
                                    <div class="flex gap-2">
                                        <button @click="toggleSort('name')"
                                            class="flex-1 px-2 sm:px-3 py-1.5 text-xs sm:text-sm bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/30 transition-all"
                                            :class="{ 'bg-purple-500 dark:bg-purple-600 text-white': filters.sort_by === 'name' }">
                                            Name {{ getSortIcon('name') }}
                                        </button>
                                        <button @click="toggleSort('created_at')"
                                            class="flex-1 px-2 sm:px-3 py-1.5 text-xs sm:text-sm bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/30 transition-all"
                                            :class="{ 'bg-purple-500 dark:bg-purple-600 text-white': filters.sort_by === 'created_at' }">
                                            Date {{ getSortIcon('created_at') }}
                                        </button>
                                        <button @click="resetFilters"
                                            class="px-2 sm:px-3 py-1.5 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-all text-xs sm:text-sm"
                                            title="Reset filters">
                                            🔄
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Users Grid/Card View - Responsive Grid System -->
                <div
                    class="grid grid-cols-1 xs:grid-cols-2 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-2.5 sm:gap-3 md:gap-4 lg:gap-5 xl:gap-6">
                    <div v-for="user in users" :key="user.id"
                        class="group bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl md:rounded-2xl shadow-lg dark:shadow-gray-800/30 overflow-hidden hover:shadow-2xl dark:hover:shadow-gray-700/40 transition-all duration-300 transform hover:-translate-y-1 sm:hover:-translate-y-2">
                        <!-- Card Header -->
                        <div
                            :class="['bg-gradient-to-r', getAvatarColor(user.name), 'p-3 sm:p-4 md:p-5 lg:p-6 text-white relative overflow-hidden']">
                            <div
                                class="absolute top-0 right-0 -mt-3 -mr-3 sm:-mt-4 sm:-mr-4 w-12 h-12 sm:w-16 sm:h-16 md:w-20 md:h-20 lg:w-24 lg:h-24 bg-white opacity-10 rounded-full">
                            </div>
                            <div
                                class="absolute bottom-0 left-0 -mb-3 -ml-3 sm:-mb-4 sm:-ml-4 w-12 h-12 sm:w-16 sm:h-16 md:w-20 md:h-20 lg:w-24 lg:h-24 bg-white opacity-10 rounded-full">
                            </div>
                            <div class="flex items-center gap-2 sm:gap-3 md:gap-4 relative z-10">
                                <div
                                    class="w-8 h-8 sm:w-10 sm:h-10 md:w-12 md:h-12 lg:w-14 lg:h-14 bg-white bg-opacity-30 rounded-full flex items-center justify-center backdrop-blur-sm shadow-lg">
                                    <span class="text-sm sm:text-base md:text-lg lg:text-xl font-bold">{{
                                        getInitial(user.name)
                                        }}</span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="font-bold text-xs sm:text-sm md:text-base lg:text-lg truncate">{{
                                        user.name }}
                                    </h3>
                                    <p class="text-white text-opacity-90 text-[10px] sm:text-xs truncate">{{ user.email
                                        }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="p-3 sm:p-4 md:p-5 lg:p-6">
                            <div class="space-y-1.5 sm:space-y-2 md:space-y-2.5 lg:space-y-3">
                                <div class="flex justify-between items-center">
                                    <span
                                        class="text-gray-500 dark:text-gray-400 text-[10px] sm:text-xs md:text-sm">Role</span>
                                    <span :class="[
                                        getRoleBadgeClass(user.role),
                                        'px-1.5 sm:px-2 md:px-2.5 lg:px-3 py-0.5 rounded-full text-[9px] sm:text-xs md:text-xs font-semibold'
                                    ]">
                                        <span v-if="user.role === 'admin'">👑 Admin</span>
                                        <span v-else>👤 User</span>
                                    </span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span
                                        class="text-gray-500 dark:text-gray-400 text-[10px] sm:text-xs md:text-sm">ID</span>
                                    <span class="text-gray-700 dark:text-gray-300 font-mono text-[10px] sm:text-xs">#{{
                                        user.id
                                        }}</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span
                                        class="text-gray-500 dark:text-gray-400 text-[10px] sm:text-xs md:text-sm">Joined</span>
                                    <span class="text-gray-700 dark:text-gray-300 text-[10px] sm:text-xs">{{ new
                                        Date(user.created_at).toLocaleDateString() }}</span>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div
                                class="flex gap-1.5 sm:gap-2 md:gap-2.5 lg:gap-3 mt-2.5 sm:mt-3 md:mt-4 lg:mt-5 pt-2 sm:pt-2.5 md:pt-3 border-t border-gray-100 dark:border-gray-700">
                                <button @click="openEditModal(user)" :disabled="user.id === 1 && user.role === 'admin'"
                                    class="flex-1 bg-gradient-to-r from-blue-500 to-blue-600 text-white px-1.5 sm:px-2 md:px-3 py-1 sm:py-1.5 md:py-2 rounded-lg text-[10px] sm:text-xs md:text-sm hover:from-blue-600 hover:to-blue-700 transition-all disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-0.5 sm:gap-1">
                                    <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-3.5 md:h-3.5" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                        </path>
                                    </svg>
                                    <span class="hidden xs:inline">Edit</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Empty State -->
                    <div v-if="users.length === 0" class="col-span-full">
                        <div
                            class="bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl md:rounded-2xl shadow-lg dark:shadow-gray-800/30 p-6 sm:p-8 md:p-10 lg:p-12 text-center">
                            <div
                                class="w-12 h-12 sm:w-16 sm:h-16 md:w-20 md:h-20 lg:w-24 lg:h-24 bg-gradient-to-r from-purple-500 to-pink-500 rounded-full flex items-center justify-center mx-auto mb-3 sm:mb-4 md:mb-5 lg:mb-6 shadow-lg">
                                <svg class="w-6 h-6 sm:w-8 sm:h-8 md:w-10 md:h-10 lg:w-12 lg:h-12 text-white"
                                    fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z">
                                    </path>
                                </svg>
                            </div>
                            <h3
                                class="text-sm sm:text-base md:text-lg lg:text-xl font-semibold text-gray-800 dark:text-white mb-1 sm:mb-2">
                                No users found</h3>
                            <p class="text-gray-500 dark:text-gray-400 text-xs sm:text-sm mb-3 sm:mb-4">Try adjusting
                                your
                                search or filters</p>
                            <button @click="resetFilters"
                                class="px-3 sm:px-4 md:px-5 lg:px-6 py-1.5 sm:py-2 bg-gradient-to-r from-purple-500 to-pink-500 text-white rounded-lg text-xs sm:text-sm hover:shadow-lg transition-all">
                                Clear Filters
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Pagination - Responsive -->
                <div v-if="pagination.last_page > 1" class="mt-4 sm:mt-5 md:mt-6 lg:mt-8 flex justify-center">
                    <div class="flex flex-wrap gap-0.5 sm:gap-1 md:gap-1.5 lg:gap-2 justify-center">
                        <button v-for="(link, index) in pagination.links" :key="index" @click="changePage(link.url)"
                            :disabled="!link.url || link.active" :class="[
                                'px-1.5 sm:px-2 md:px-3 lg:px-4 py-0.5 sm:py-1 md:py-1.5 lg:py-2 text-[10px] sm:text-xs md:text-sm rounded transition-all',
                                link.active
                                    ? 'bg-gradient-to-r from-purple-500 to-pink-500 text-white shadow-md'
                                    : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-purple-100 dark:hover:bg-purple-900/30 hover:text-purple-700 dark:hover:text-purple-300',
                                !link.url && 'opacity-50 cursor-not-allowed'
                            ]" v-html="link.label"></button>
                    </div>
                </div>

                <!-- Pagination Info -->
                <div v-if="pagination.total > 0"
                    class="mt-2 sm:mt-3 md:mt-4 text-center text-[10px] sm:text-xs md:text-sm text-gray-600 dark:text-gray-400">
                    Showing {{ users.length }} of {{ pagination.total }} users
                </div>
            </div>
        </div>

        <!-- Toast Notification -->
        <transition enter-active-class="transform ease-out duration-300 transition"
            enter-from-class="-translate-y-full opacity-0" enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transform ease-in duration-200 transition" leave-from-class="translate-y-0 opacity-100"
            leave-to-class="-translate-y-full opacity-0">
            <div v-if="toast.show" :class="[
                'fixed top-4 right-3 sm:right-4 left-3 sm:left-auto min-w-[calc(100%-1.5rem)] sm:min-w-[320px] max-w-full sm:max-w-md rounded-lg sm:rounded-xl md:rounded-2xl shadow-2xl z-50 overflow-hidden',
                toast.type === 'success' ? 'bg-gradient-to-r from-emerald-500 to-teal-500' : 'bg-gradient-to-r from-red-500 to-pink-500'
            ]" role="alert">
                <div class="px-3 sm:px-4 py-2 sm:py-3 text-white">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 sm:gap-3 flex-1 min-w-0">
                            <div
                                class="w-5 h-5 sm:w-6 sm:h-6 md:w-8 md:h-8 bg-white bg-opacity-30 rounded-full flex items-center justify-center flex-shrink-0">
                                <svg v-if="toast.type === 'success'" class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-4 md:h-4"
                                    fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                        clip-rule="evenodd" />
                                </svg>
                                <svg v-else class="w-2.5 h-2.5 sm:w-3 sm:h-3 md:w-4 md:h-4" fill="currentColor"
                                    viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                        clip-rule="evenodd" />
                                </svg>
                            </div>
                            <span class="font-semibold text-xs sm:text-sm truncate">{{ toast.message }}</span>
                        </div>
                        <button @click="toast.show = false"
                            class="text-white hover:text-white/80 transition flex-shrink-0">
                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="currentColor"
                                viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                    clip-rule="evenodd" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="h-0.5 sm:h-1 bg-white bg-opacity-30 animate-progress"></div>
            </div>
        </transition>

        <!-- Modal -->
        <div v-if="showModal"
            class="fixed inset-0 bg-black bg-opacity-50 dark:bg-black/70 backdrop-blur-sm overflow-y-auto h-full w-full z-50 flex items-center justify-center p-2 sm:p-3 md:p-4">
            <div
                class="relative bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl md:rounded-2xl shadow-2xl dark:shadow-gray-900/50 w-full max-w-[95%] sm:max-w-md transform transition-all duration-300 scale-100 my-4">
                <div
                    class="bg-gradient-to-r from-purple-500 to-pink-500 p-3 sm:p-4 md:p-5 lg:p-6 rounded-t-lg sm:rounded-t-xl md:rounded-t-2xl text-white">
                    <div class="flex justify-between items-center">
                        <h3 class="text-base sm:text-lg md:text-xl font-bold">{{ modalTitle }}</h3>
                        <button @click="closeModal"
                            class="text-white hover:text-white/80 transition text-xl sm:text-2xl md:text-3xl leading-none">&times;</button>
                    </div>
                    <p class="text-purple-100 text-[10px] sm:text-xs md:text-sm mt-0.5 sm:mt-1">Fill in the details
                        below</p>
                </div>

                <form @submit.prevent="saveUser" class="p-3 sm:p-4 md:p-5 lg:p-6">
                    <div class="space-y-2 sm:space-y-3 md:space-y-4">
                        <div>
                            <label
                                class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Full
                                Name *</label>
                            <input v-model="form.name" type="text" required
                                class="w-full px-3 py-1.5 sm:py-2 text-sm border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 dark:focus:ring-purple-400 focus:border-transparent transition-all placeholder-gray-400 dark:placeholder-gray-500"
                                placeholder="Enter full name" />
                        </div>

                        <div>
                            <label
                                class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Email
                                Address *</label>
                            <input v-model="form.email" type="email" required
                                class="w-full px-3 py-1.5 sm:py-2 text-sm border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 dark:focus:ring-purple-400 focus:border-transparent transition-all placeholder-gray-400 dark:placeholder-gray-500"
                                placeholder="Enter email address" />
                        </div>

                        <div>
                            <label
                                class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">
                                {{ isEditing ? 'New Password (optional)' : 'Password *' }}
                            </label>
                            <input v-model="form.password" type="password" :required="!isEditing"
                                class="w-full px-3 py-1.5 sm:py-2 text-sm border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 dark:focus:ring-purple-400 focus:border-transparent transition-all placeholder-gray-400 dark:placeholder-gray-500"
                                :placeholder="isEditing ? 'Enter new password (optional)' : 'Enter password'" />
                            <p v-if="isEditing"
                                class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 sm:mt-1">
                                Leave blank to keep current password
                            </p>
                        </div>

                        <div v-if="form.password">
                            <label
                                class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Confirm
                                Password</label>
                            <input v-model="form.password_confirmation" type="password"
                                class="w-full px-3 py-1.5 sm:py-2 text-sm border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 dark:focus:ring-purple-400 focus:border-transparent transition-all placeholder-gray-400 dark:placeholder-gray-500"
                                placeholder="Confirm password" />
                        </div>

                        <div>
                            <label
                                class="block text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Role</label>
                            <select v-model="form.role"
                                class="w-full px-3 py-1.5 sm:py-2 text-sm border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 dark:focus:ring-purple-400 focus:border-transparent transition-all appearance-none">
                                <option value="user">👤 Regular User</option>
                                <option value="admin">👑 Administrator</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row gap-2 sm:gap-3 mt-4 sm:mt-5 md:mt-6 lg:mt-8">
                        <button type="button" @click="closeModal"
                            class="px-3 sm:px-4 py-1.5 sm:py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-all font-semibold text-xs sm:text-sm w-full sm:w-auto">
                            Cancel
                        </button>
                        <button type="submit" :disabled="loading"
                            class="px-3 sm:px-4 py-1.5 sm:py-2 bg-gradient-to-r from-purple-500 to-pink-500 text-white rounded-lg hover:from-purple-600 hover:to-pink-600 transition-all disabled:opacity-50 font-semibold text-xs sm:text-sm transform hover:scale-105 w-full sm:w-auto">
                            {{ loading ? 'Saving...' : 'Save User' }}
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
    width: 4px;
    height: 4px;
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
    .cursor-pointer {
        min-height: 40px;
    }
}

/* Extra small devices (phones, 480px and down) */
@media (max-width: 480px) {
    .xs\:grid-cols-2 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .xs\:col-span-2 {
        grid-column: span 2 / span 2;
    }

    .xs\:inline {
        display: inline;
    }

    .xs\:hidden {
        display: none;
    }

    .xs\:flex-row {
        flex-direction: row;
    }
}

/* Performance optimizations */
.transform {
    will-change: transform;
}

.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 200ms;
}

/* Reduce motion if preferred */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}
</style>