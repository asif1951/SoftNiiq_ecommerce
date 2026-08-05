<script setup>
import { ref, onMounted, watch, computed } from 'vue';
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
const categories = ref(page.props.categories?.data || []);
const pagination = ref(page.props.categories || {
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
    sort_by: 'name',
    sort_direction: 'asc'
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

// Form data
const form = ref({
    id: null,
    name: '',
    parent_id: null,
    description: '',
    status: 'active'
});

// Searchable dropdown state
const parentSearchQuery = ref('');
const showParentDropdown = ref(false);
const selectedParentName = ref('');

// Get all categories with hierarchy indentation
const getAllCategoriesWithHierarchy = computed(() => {
    if (!categories.value || categories.value.length === 0) return [];

    const buildHierarchy = (items, parentId = null, level = 0) => {
        let result = [];
        const filtered = items.filter(item => item.parent_id === parentId);

        for (const item of filtered) {
            result.push({
                ...item,
                level: level,
                display_name: '—'.repeat(level) + ' ' + item.name,
                search_text: item.name.toLowerCase()
            });
            result.push(...buildHierarchy(items, item.id, level + 1));
        }
        return result;
    };

    return buildHierarchy(categories.value);
});

// Filtered parent categories based on search query
const filteredParentCategories = computed(() => {
    if (!parentSearchQuery.value.trim()) {
        return getAllCategoriesWithHierarchy.value;
    }
    const query = parentSearchQuery.value.toLowerCase();
    return getAllCategoriesWithHierarchy.value.filter(cat =>
        cat.name.toLowerCase().includes(query) ||
        cat.display_name.toLowerCase().includes(query)
    );
});

// Get child categories based on selected parent
const childCategories = computed(() => {
    if (!categories.value || !form.value.parent_id) return [];
    return categories.value.filter(c => c.parent_id === form.value.parent_id && c.id !== form.value.id);
});

// Get category hierarchy display
const getCategoryHierarchy = (category) => {
    let level = 0;
    let current = category;
    while (current.parent_id) {
        level++;
        const parent = categories.value.find(c => c.id === current.parent_id);
        if (!parent) break;
        current = parent;
    }

    if (level === 0) return '📁 Main Category';
    if (level === 1) return '📂 Sub Category';
    if (level === 2) return '📄 Child Category';
    return '📌 ' + '─'.repeat(level) + ' Category';
};

// Get category level for styling
const getCategoryLevel = (category, allCats = categories.value) => {
    let level = 0;
    let current = category;
    while (current.parent_id) {
        level++;
        const parent = allCats.find(c => c.id === current.parent_id);
        if (!parent) break;
        current = parent;
    }
    return level;
};

// Get parent chain for display
const getParentChain = (category) => {
    const chain = [];
    let current = category;
    while (current.parent_id) {
        const parent = categories.value.find(c => c.id === current.parent_id);
        if (!parent) break;
        chain.unshift(parent.name);
        current = parent;
    }
    return chain.join(' → ');
};

// Select parent category
const selectParentCategory = (category) => {
    form.value.parent_id = category.id;
    selectedParentName.value = category.display_name;
    parentSearchQuery.value = category.name;
    showParentDropdown.value = false;
};

// Clear parent selection
const clearParentSelection = () => {
    form.value.parent_id = null;
    selectedParentName.value = '';
    parentSearchQuery.value = '';
};

// Debounce function
let searchTimeout = null;
const debouncedSearch = () => {
    if (searchTimeout) clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 300);
};

// Apply filters
const applyFilters = () => {
    const queryParams = new URLSearchParams();

    if (filters.value.search) queryParams.append('search', filters.value.search);
    if (filters.value.status) queryParams.append('status', filters.value.status);
    if (filters.value.sort_by) queryParams.append('sort_by', filters.value.sort_by);
    if (filters.value.sort_direction) queryParams.append('sort_direction', filters.value.sort_direction);

    router.get(`/categories?${queryParams.toString()}`, {}, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        only: ['categories'],
        onSuccess: () => {
            categories.value = page.props.categories?.data || [];
            pagination.value = page.props.categories || pagination.value;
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
        only: ['categories'],
        onSuccess: () => {
            categories.value = page.props.categories?.data || [];
            pagination.value = page.props.categories || pagination.value;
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
        sort_by: 'name',
        sort_direction: 'asc'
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

// Watch for search changes
watch(() => filters.value.search, () => {
    debouncedSearch();
});

watch(() => filters.value.status, () => {
    applyFilters();
});

// Watch for categories prop changes
watch(() => page.props.categories, (newVal) => {
    if (newVal) {
        categories.value = newVal.data || [];
        pagination.value = newVal;
    }
}, { immediate: true, deep: true });

// Show toast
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

// Open create modal
const openCreateModal = () => {
    isEditing.value = false;
    form.value = {
        id: null,
        name: '',
        parent_id: null,
        description: '',
        status: 'active'
    };
    parentSearchQuery.value = '';
    selectedParentName.value = '';
    showParentDropdown.value = false;
    showModal.value = true;
};

// Open edit modal
const openEditModal = (category) => {
    isEditing.value = true;
    form.value = {
        id: category.id,
        name: category.name,
        parent_id: category.parent_id,
        description: category.description || '',
        status: category.status
    };

    // Set parent search query for editing
    if (category.parent_id) {
        const parent = getAllCategoriesWithHierarchy.value.find(c => c.id === category.parent_id);
        if (parent) {
            parentSearchQuery.value = parent.name;
            selectedParentName.value = parent.display_name;
        }
    } else {
        parentSearchQuery.value = '';
        selectedParentName.value = '';
    }

    showParentDropdown.value = false;
    showModal.value = true;
};

// Close modal
const closeModal = () => {
    showModal.value = false;
    parentSearchQuery.value = '';
    selectedParentName.value = '';
    showParentDropdown.value = false;
};

// Save category
const saveCategory = () => {
    if (!form.value.name || !form.value.name.trim()) {
        showToast('Please enter category name', 'error');
        return;
    }

    loading.value = true;

    if (isEditing.value) {
        router.put(`/admin/categories/${form.value.id}`, {
            name: form.value.name,
            parent_id: form.value.parent_id,
            description: form.value.description,
            status: form.value.status
        }, {
            preserveScroll: true,
            onSuccess: () => {
                showToast('Category updated successfully!', 'success');
                closeModal();
                loading.value = false;
                applyFilters();
            },
            onError: (errors) => {
                const errorMsg = errors?.response?.data?.message || errors?.message || 'Error updating category';
                showToast(errorMsg, 'error');
                loading.value = false;
            }
        });
    } else {
        router.post('/admin/categories', {
            name: form.value.name,
            parent_id: form.value.parent_id,
            description: form.value.description,
            status: form.value.status
        }, {
            preserveScroll: true,
            onSuccess: () => {
                showToast('Category created successfully!', 'success');
                closeModal();
                loading.value = false;
                applyFilters();
            },
            onError: (errors) => {
                const errorMsg = errors?.response?.data?.message || errors?.message || 'Error creating category';
                showToast(errorMsg, 'error');
                loading.value = false;
            }
        });
    }
};

// Delete category
const deleteCategory = (category) => {
    if (confirm(`Are you sure you want to delete "${category.name}"?`)) {
        router.delete(`/admin/categories/${category.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                showToast('Category deleted successfully!', 'success');
                applyFilters();
            },
            onError: (errors) => {
                console.error('Delete error:', errors);
                showToast('Error deleting category', 'error');
            }
        });
    }
};

// Get sort icon
const getSortIcon = (column) => {
    if (filters.value.sort_by !== column) return '↕️';
    return filters.value.sort_direction === 'asc' ? '↑' : '↓';
};

// Get status badge class
const getStatusBadgeClass = (status) => {
    return status === 'active'
        ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300'
        : 'bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-300';
};

// Get background color for category cards
const getCardColor = (level) => {
    const colors = [
        'from-purple-500 to-indigo-600',
        'from-blue-500 to-cyan-600',
        'from-emerald-500 to-teal-600',
        'from-orange-500 to-amber-600'
    ];
    return colors[Math.min(level, colors.length - 1)];
};

// Truncate description
const truncateText = (text, length = 80) => {
    if (!text) return '';
    return text.length > length ? text.substring(0, length) + '...' : text;
};

// Close dropdown on click outside
const handleClickOutside = (event) => {
    const dropdown = document.getElementById('parent-dropdown');
    if (dropdown && !dropdown.contains(event.target)) {
        showParentDropdown.value = false;
    }
};

onMounted(() => {
    updateFavicon(); // Update favicon on mount
    if (page.props.flash?.success) {
        showToast(page.props.flash.success, 'success');
    }
    if (page.props.flash?.error) {
        showToast(page.props.flash.error, 'error');
    }

    document.addEventListener('click', handleClickOutside);
});

// Watch for logo changes
watch(storeLogo, () => {
    updateFavicon();
});
</script>

<template>
    <Head :title="'Category Management | ' + storeName" />

    <AuthenticatedLayout>
        <template #header>
            <div class="bg-gradient-to-r from-gray-900 via-purple-900 to-gray-900 dark:from-gray-950 dark:via-purple-950 dark:to-gray-950 -mt-6 -mx-4 px-4 sm:px-6 lg:px-8 py-6 sm:py-8 shadow-xl">
                <div class="max-w-7xl mx-auto">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                        <div>
                            <h2 class="text-2xl sm:text-3xl font-bold text-white">
                                Category Management
                            </h2>
                            <p class="text-purple-200 dark:text-purple-300 mt-1 text-sm">
                                Electronics → Mobile → Smartphone (Multi-level hierarchy)
                            </p>
                        </div>
                        <button
                            @click="openCreateModal"
                            class="bg-white dark:bg-gray-800 text-purple-600 dark:text-purple-400 px-4 sm:px-6 py-2 sm:py-3 rounded-xl hover:shadow-2xl transition-all duration-300 transform hover:scale-105 font-semibold text-sm sm:text-base border border-gray-200 dark:border-gray-700"
                        >
                            + Add New Category
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <div class="py-6 sm:py-12 bg-gray-50 dark:bg-gray-900 min-h-screen">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Stats Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-6 sm:mb-8">
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-sm font-medium">Total Categories</p>
                                <p class="text-2xl sm:text-3xl font-bold text-gray-800 dark:text-white mt-1">{{ pagination.total || categories.length }}</p>
                            </div>
                            <div class="bg-purple-100 dark:bg-purple-900/30 rounded-full p-3">
                                <svg class="w-6 h-6 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l5 5a2 2 0 01.586 1.414V19a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-sm font-medium">Main Categories</p>
                                <p class="text-2xl sm:text-3xl font-bold text-gray-800 dark:text-white mt-1">{{ categories.filter(c => !c.parent_id).length }}</p>
                            </div>
                            <div class="bg-blue-100 dark:bg-blue-900/30 rounded-full p-3">
                                <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-sm font-medium">Sub Categories</p>
                                <p class="text-2xl sm:text-3xl font-bold text-gray-800 dark:text-white mt-1">{{ categories.filter(c => c.parent_id && !categories.find(p => p.id === c.parent_id)?.parent_id).length }}</p>
                            </div>
                            <div class="bg-green-100 dark:bg-green-900/30 rounded-full p-3">
                                <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-gray-500 dark:text-gray-400 text-sm font-medium">Child Categories</p>
                                <p class="text-2xl sm:text-3xl font-bold text-gray-800 dark:text-white mt-1">{{ categories.filter(c => c.parent_id && categories.find(p => p.id === c.parent_id)?.parent_id).length }}</p>
                            </div>
                            <div class="bg-orange-100 dark:bg-orange-900/30 rounded-full p-3">
                                <svg class="w-6 h-6 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters Section -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg dark:shadow-gray-800/30 p-4 sm:p-6 mb-6 sm:mb-8">
                    <div class="flex flex-col lg:flex-row gap-4">
                        <div class="flex-1">
                            <input
                                v-model="filters.search"
                                type="text"
                                class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                placeholder="Search categories (parent + children will show)..."
                            />
                        </div>

                        <div class="w-full lg:w-48">
                            <select
                                v-model="filters.status"
                                class="w-full px-4 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                            >
                                <option value="">All Status</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>

                        <div class="flex gap-2">
                            <button
                                @click="toggleSort('name')"
                                class="px-4 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/30 transition-all text-sm text-gray-700 dark:text-gray-300"
                                :class="{'bg-purple-500 dark:bg-purple-600 text-white': filters.sort_by === 'name'}"
                            >
                                Name {{ getSortIcon('name') }}
                            </button>
                            <button
                                @click="toggleSort('created_at')"
                                class="px-4 py-2 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/30 transition-all text-sm text-gray-700 dark:text-gray-300"
                                :class="{'bg-purple-500 dark:bg-purple-600 text-white': filters.sort_by === 'created_at'}"
                            >
                                Date {{ getSortIcon('created_at') }}
                            </button>
                            <button
                                @click="resetFilters"
                                class="px-4 py-2 bg-gray-200 dark:bg-gray-600 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-all text-sm text-gray-700 dark:text-gray-300"
                            >
                                Reset
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Categories Grid -->
                <div v-if="categories.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                    <div
                        v-for="category in categories"
                        :key="category.id"
                        class="group bg-white dark:bg-gray-800 rounded-xl shadow-lg dark:shadow-gray-800/30 overflow-hidden hover:shadow-xl dark:hover:shadow-gray-700/40 transition-all duration-300"
                    >
                        <!-- Category Header with Hierarchy Badge -->
                        <div :class="['bg-gradient-to-r', getCardColor(getCategoryLevel(category)), 'p-4 text-white']">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-white bg-opacity-20 rounded-lg flex items-center justify-center">
                                    <span class="text-xl">
                                        {{ getCategoryLevel(category) === 0 ? '📁' : (getCategoryLevel(category) === 1 ? '📂' : '📄') }}
                                    </span>
                                </div>
                                <div class="flex-1">
                                    <h3 class="font-bold text-lg truncate" :title="category.name">{{ category.name }}</h3>
                                    <p class="text-xs text-white text-opacity-90">
                                        {{ getCategoryHierarchy(category) }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Category Body - All data in one line -->
                        <div class="p-4">
                            <!-- Path in one line -->
                            <div v-if="getParentChain(category)" class="text-sm mb-2">
                                <span class="font-medium text-gray-600 dark:text-gray-400">Path:</span>
                                <span class="text-xs text-gray-500 dark:text-gray-400">{{ getParentChain(category) }}</span>
                            </div>

                            <!-- Description in one line with ellipsis for long text (max 50 characters) -->
                            <div v-if="category.description" class="text-sm mb-2">
                                <span class="font-medium text-gray-600 dark:text-gray-400">Description:</span>
                                <span class="text-xs text-gray-500 dark:text-gray-400" :title="category.description">
                                    {{ category.description.length > 50 ? category.description.substring(0, 50) + '...' : category.description }}
                                </span>
                            </div>

                            <!-- Status in one line -->
                            <div class="text-sm">
                                <span class="font-medium text-gray-600 dark:text-gray-400">Status:</span>
                                <span :class="[
                                    getStatusBadgeClass(category.status),
                                    'px-2 py-0.5 rounded-full text-xs font-semibold inline-block ml-2'
                                ]">
                                    {{ category.status === 'active' ? 'Active' : 'Inactive' }}
                                </span>
                            </div>

                            <!-- Action Buttons - Side by side -->
                            <div class="flex gap-2 mt-4 pt-3 border-t border-gray-100 dark:border-gray-700">
                                <button
                                    @click="openEditModal(category)"
                                    class="flex-1 bg-gradient-to-r from-blue-500 to-blue-600 text-white px-3 py-2 rounded-lg hover:from-blue-600 hover:to-blue-700 transition-all text-sm font-semibold"
                                >
                                    ✏️ Edit
                                </button>
                                <!-- <button
                                    @click="deleteCategory(category)"
                                    class="flex-1 bg-gradient-to-r from-red-500 to-pink-500 text-white px-3 py-2 rounded-lg hover:from-red-600 hover:to-pink-600 transition-all text-sm font-semibold"
                                >
                                    🗑️ Delete
                                </button> -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="text-center py-12">
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg dark:shadow-gray-800/30 p-8">
                        <div class="text-6xl mb-4">📂</div>
                        <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-2">No categories found</h3>
                        <p class="text-gray-500 dark:text-gray-400 mb-4">Click the button above to create your first category</p>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="pagination.last_page > 1" class="mt-6 flex justify-center">
                    <div class="flex gap-2">
                        <button
                            v-for="(link, index) in pagination.links"
                            :key="index"
                            @click="changePage(link.url)"
                            :disabled="!link.url || link.active"
                            :class="[
                                'px-3 py-1 rounded-lg transition-all text-sm',
                                link.active
                                    ? 'bg-purple-500 dark:bg-purple-600 text-white'
                                    : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-purple-100 dark:hover:bg-purple-900/30',
                                (!link.url || link.active) && 'cursor-not-allowed opacity-50'
                            ]"
                            v-html="link.label"
                        ></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Toast Notification -->
        <transition
            enter-active-class="transform ease-out duration-300 transition"
            enter-from-class="-translate-y-full opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transform ease-in duration-200 transition"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="-translate-y-full opacity-0"
        >
            <div
                v-if="toast.show"
                :class="[
                    'fixed top-4 right-4 left-4 sm:left-auto sm:right-4 min-w-[calc(100%-2rem)] sm:min-w-[320px] rounded-xl shadow-2xl z-50',
                    toast.type === 'success' ? 'bg-green-500 dark:bg-green-600' : 'bg-red-500 dark:bg-red-600'
                ]"
            >
                <div class="px-4 py-3 text-white">
                    <div class="flex items-center justify-between">
                        <span class="font-semibold">{{ toast.message }}</span>
                        <button @click="toast.show = false" class="text-white hover:text-white/80 text-xl">&times;</button>
                    </div>
                </div>
            </div>
        </transition>

        <!-- Create/Edit Modal -->
        <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 dark:bg-black/70 backdrop-blur-sm overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4" @click.self="closeModal">
            <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-2xl dark:shadow-gray-900/50 w-full max-w-md transform transition-all">
                <div class="bg-gradient-to-r from-purple-500 to-indigo-600 p-4 rounded-t-xl text-white">
                    <div class="flex justify-between items-center">
                        <h3 class="text-xl font-bold">{{ isEditing ? 'Edit Category' : 'Add New Category' }}</h3>
                        <button @click="closeModal" class="text-white hover:text-white/80 text-2xl">&times;</button>
                    </div>
                </div>

                <form @submit.prevent="saveCategory" class="p-6">
                    <div class="space-y-4">
                        <!-- Category Name -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Category Name <span class="text-red-500">*</span></label>
                            <input
                                v-model="form.name"
                                type="text"
                                required
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                placeholder="Enter category name"
                                autocomplete="off"
                            />
                        </div>

                        <!-- Parent Category - Searchable Dropdown -->
                        <div class="relative" id="parent-dropdown">
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Parent Category</label>

                            <div class="relative">
                                <input
                                    type="text"
                                    v-model="parentSearchQuery"
                                    @focus="showParentDropdown = true"
                                    @input="showParentDropdown = true"
                                    placeholder="Search or select parent category..."
                                    class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                                />

                                <button
                                    v-if="parentSearchQuery"
                                    type="button"
                                    @click="clearParentSelection"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300"
                                >
                                    ✕
                                </button>
                            </div>

                            <div
                                v-if="showParentDropdown && filteredParentCategories.length > 0"
                                class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-lg max-h-60 overflow-y-auto"
                            >
                                <div class="sticky top-0 bg-gray-50 dark:bg-gray-600 px-3 py-2 text-xs text-gray-500 dark:text-gray-300 border-b dark:border-gray-600">
                                    {{ filteredParentCategories.length }} categories found
                                </div>
                                <div
                                    v-for="cat in filteredParentCategories"
                                    :key="cat.id"
                                    @click="selectParentCategory(cat)"
                                    class="px-3 py-2 hover:bg-purple-50 dark:hover:bg-purple-900/30 cursor-pointer transition-colors border-b border-gray-100 dark:border-gray-600 last:border-0"
                                    :class="{ 'bg-purple-100 dark:bg-purple-900/50': form.parent_id === cat.id }"
                                >
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <span class="text-sm text-gray-900 dark:text-white">
                                                <span v-for="i in cat.level" :key="i" class="text-gray-400 dark:text-gray-500">—</span>
                                                {{ cat.name }}
                                            </span>
                                            <span class="text-xs text-gray-400 dark:text-gray-500 ml-2">
                                                (Level {{ cat.level + 1 }})
                                            </span>
                                        </div>
                                        <span class="text-xs text-gray-400 dark:text-gray-500">
                                            {{ cat.parent_id ? '📂 Sub' : '📁 Main' }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div
                                v-if="showParentDropdown && filteredParentCategories.length === 0 && parentSearchQuery"
                                class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg shadow-lg p-4 text-center text-gray-500 dark:text-gray-400"
                            >
                                No categories found matching "{{ parentSearchQuery }}"
                            </div>

                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                💡 Type to search categories. Select from dropdown to set as parent.
                            </p>
                        </div>

                        <!-- Selected Parent Preview -->
                        <div v-if="form.parent_id" class="p-2 bg-purple-50 dark:bg-purple-900/20 rounded-lg text-sm">
                            <span class="font-semibold text-purple-700 dark:text-purple-400">Selected Parent:</span>
                            <span class="ml-2 text-gray-700 dark:text-gray-300">{{ selectedParentName || parentSearchQuery }}</span>
                            <button
                                type="button"
                                @click="clearParentSelection"
                                class="ml-2 text-red-500 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300 text-xs"
                            >
                                Remove
                            </button>
                        </div>

                        <!-- Description -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Description</label>
                            <textarea
                                v-model="form.description"
                                rows="3"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent resize-none"
                                placeholder="Enter category description (optional)"
                            ></textarea>
                        </div>

                        <!-- Status -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Status</label>
                            <select
                                v-model="form.status"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent"
                            >
                                <option value="active">✅ Active</option>
                                <option value="inactive">⛔ Inactive</option>
                            </select>
                        </div>

                        <!-- Hierarchy Preview -->
                        <div v-if="form.parent_id || form.name" class="mt-2 p-3 bg-gradient-to-r from-purple-50 to-indigo-50 dark:from-purple-900/20 dark:to-indigo-900/20 rounded-lg">
                            <p class="text-xs font-semibold text-purple-700 dark:text-purple-400 mb-1">📌 Hierarchy Preview:</p>
                            <p class="text-sm text-gray-700 dark:text-gray-300">
                                <span v-if="form.parent_id" class="font-medium">
                                    {{ selectedParentName || parentSearchQuery }}
                                    <span class="text-purple-500 dark:text-purple-400"> → </span>
                                </span>
                                <span class="font-bold text-purple-700 dark:text-purple-400">{{ form.name || 'New Category' }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex gap-3 mt-6">
                        <button
                            type="button"
                            @click="closeModal"
                            class="flex-1 px-4 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-all font-semibold"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="loading"
                            class="flex-1 px-4 py-2 bg-gradient-to-r from-purple-500 to-indigo-600 text-white rounded-lg hover:from-purple-600 hover:to-indigo-700 transition-all disabled:opacity-50 font-semibold"
                        >
                            {{ loading ? 'Saving...' : (isEditing ? 'Update' : 'Create') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.backdrop-blur-sm {
    backdrop-filter: blur(4px);
}
</style>