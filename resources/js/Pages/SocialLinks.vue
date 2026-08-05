<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';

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

const props = defineProps({
    socialLinks: {
        type: Object,
        default: () => ({})
    },
    flash: {
        type: Object,
        default: () => ({})
    }
});

// Toast state
const toast = ref({
    show: false,
    message: '',
    type: 'success',
    timeout: null
});

// Watch for flash messages
watch(() => props.flash, (newFlash) => {
    if (newFlash && newFlash.success) {
        showToast(newFlash.success, 'success');
    } else if (newFlash && newFlash.error) {
        showToast(newFlash.error, 'error');
    } else if (newFlash && newFlash.warning) {
        showToast(newFlash.warning, 'warning');
    } else if (newFlash && newFlash.info) {
        showToast(newFlash.info, 'info');
    }
}, { deep: true, immediate: true });

const showToast = (message, type = 'success', duration = 5000) => {
    if (toast.value.timeout) clearTimeout(toast.value.timeout);
    toast.value.message = message;
    toast.value.type = type;
    toast.value.show = true;
    toast.value.timeout = setTimeout(() => {
        toast.value.show = false;
    }, duration);
};

const hideToast = () => {
    toast.value.show = false;
    if (toast.value.timeout) {
        clearTimeout(toast.value.timeout);
        toast.value.timeout = null;
    }
};

const toastClasses = computed(() => {
    const base = 'fixed top-4 right-4 z-50 max-w-md w-full p-4 rounded-2xl shadow-2xl transition-all duration-500 transform';
    const types = {
        success: 'bg-gradient-to-r from-green-50 to-emerald-50 dark:from-green-900/90 dark:to-emerald-900/90 border-l-4 border-green-500 text-green-800 dark:text-green-200',
        error: 'bg-gradient-to-r from-red-50 to-rose-50 dark:from-red-900/90 dark:to-rose-900/90 border-l-4 border-red-500 text-red-800 dark:text-red-200',
        warning: 'bg-gradient-to-r from-yellow-50 to-amber-50 dark:from-yellow-900/90 dark:to-amber-900/90 border-l-4 border-yellow-500 text-yellow-800 dark:text-yellow-200',
        info: 'bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/90 dark:to-indigo-900/90 border-l-4 border-blue-500 text-blue-800 dark:text-blue-200'
    };
    return `${base} ${types[toast.value.type] || types.success}`;
});

const toastIcon = computed(() => ({
    success: '🎉',
    error: '😓',
    warning: '⚠️',
    info: '💡'
}[toast.value.type] || '✅'));

// Modal states
const showCreateModal = ref(false);
const showEditModal = ref(false);
const showDeleteModal = ref(false);

const editingLink = ref(null);
const deletingLink = ref(null);

// Platforms with gradients
const platforms = [
    { id: 'facebook', name: 'Facebook', icon: '📘', gradient: 'from-[#1877f2] to-[#0a5b9e]', color: '#1877f2' },
    { id: 'twitter', name: 'Twitter', icon: '🐦', gradient: 'from-[#000000] to-[#333333]', color: '#000000' },
    { id: 'instagram', name: 'Instagram', icon: '📸', gradient: 'from-[#e4405f] to-[#c13584]', color: '#e4405f' },
    { id: 'youtube', name: 'YouTube', icon: '▶️', gradient: 'from-[#ff0000] to-[#cc0000]', color: '#ff0000' },
    { id: 'linkedin', name: 'LinkedIn', icon: '💼', gradient: 'from-[#0a66c2] to-[#004182]', color: '#0a66c2' },
    { id: 'pinterest', name: 'Pinterest', icon: '📌', gradient: 'from-[#e60023] to-[#b3001a]', color: '#e60023' },
    { id: 'tiktok', name: 'TikTok', icon: '🎵', gradient: 'from-[#000000] to-[#333333]', color: '#000000' },
    { id: 'github', name: 'GitHub', icon: '🐙', gradient: 'from-[#333333] to-[#1a1a1a]', color: '#333333' },
    { id: 'discord', name: 'Discord', icon: '💬', gradient: 'from-[#5865f2] to-[#4752c4]', color: '#5865f2' },
    { id: 'whatsapp', name: 'WhatsApp', icon: '💚', gradient: 'from-[#25d366] to-[#128C7E]', color: '#25d366' },
];

const createForm = useForm({
    platform: '',
    url: '',
    is_active: true,
});

const editForm = useForm({
    platform: '',
    url: '',
    is_active: true,
});

const getPlatform = (id) => platforms.find(p => p.id === id);
const getPlatformIcon = (id) => getPlatform(id)?.icon || '🔗';
const getPlatformColor = (id) => getPlatform(id)?.color || '#6b7280';
const getPlatformGradient = (id) => getPlatform(id)?.gradient || 'from-gray-500 to-gray-600';
const getPlatformName = (id) => getPlatform(id)?.name || id;

const createSocialLink = () => {
    createForm.post(route('social-links.store'), {
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
            showCreateModal.value = false;
        },
        onError: (errors) => {
            showToast(errors?.platform || 'Failed to add link.', 'error');
        }
    });
};

const openEditModal = (link) => {
    editingLink.value = link;
    editForm.platform = link.platform;
    editForm.url = link.url;
    editForm.is_active = link.is_active;
    showEditModal.value = true;
};

const updateSocialLink = () => {
    editForm.put(route('social-links.update', editingLink.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            editForm.reset();
            showEditModal.value = false;
            editingLink.value = null;
        },
        onError: (errors) => {
            showToast(errors?.platform || 'Failed to update link.', 'error');
        }
    });
};

const deleteSocialLink = () => {
    router.delete(route('social-links.destroy', deletingLink.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false;
            deletingLink.value = null;
        },
        onError: () => {
            showToast('Failed to delete link.', 'error');
        }
    });
};

const toggleActiveStatus = (link) => {
    router.patch(route('social-links.toggle', link.id), {}, {
        preserveScroll: true,
        onError: () => {
            showToast('Failed to toggle status.', 'error');
        }
    });
};

const closeCreateModal = () => {
    showCreateModal.value = false;
    createForm.reset();
    createForm.clearErrors();
};

const closeEditModal = () => {
    showEditModal.value = false;
    editForm.reset();
    editForm.clearErrors();
    editingLink.value = null;
};

const closeDeleteModal = () => {
    showDeleteModal.value = false;
    deletingLink.value = null;
};

const isPlatformAdded = (platformId) => {
    return props.socialLinks && props.socialLinks[platformId];
};

const linkCount = computed(() => {
    return props.socialLinks ? Object.keys(props.socialLinks).length : 0;
});

const activeCount = computed(() => {
    return props.socialLinks ? Object.values(props.socialLinks).filter(l => l.is_active == 1).length : 0;
});

onMounted(() => {
    updateFavicon(); // Update favicon on mount
    console.log('Social Links loaded:', props.socialLinks);
});

// Watch for logo changes
watch(storeLogo, () => {
    updateFavicon();
});
</script>

<template>
    <Head :title="'Social Links | ' + storeName" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                    Social Links
                </h2>
                <PrimaryButton @click="showCreateModal = true" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 shadow-lg hover:shadow-xl transition-all duration-300">
                    <span class="mr-2">➕</span> Add New
                </PrimaryButton>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Toast -->
                <div v-if="toast.show" :class="toastClasses">
                    <div class="flex items-start">
                        <span class="text-3xl mr-3 animate-bounce">{{ toastIcon }}</span>
                        <p class="flex-1 text-sm font-medium">{{ toast.message }}</p>
                        <button @click="hideToast" class="text-gray-400 hover:text-gray-600 transition-colors text-xl leading-none">✕</button>
                    </div>
                </div>

                <!-- Main Card -->
                <div class="bg-white dark:bg-gray-800 rounded-3xl shadow-2xl overflow-hidden border border-gray-100 dark:border-gray-700">
                    <!-- Hero Header -->
                    <div class="relative px-8 py-10 bg-gradient-to-br from-blue-50 via-purple-50 to-pink-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900">
                        <div class="absolute inset-0 opacity-10">
                            <div class="absolute top-0 right-0 w-64 h-64 bg-blue-400 rounded-full blur-3xl"></div>
                            <div class="absolute bottom-0 left-0 w-64 h-64 bg-purple-400 rounded-full blur-3xl"></div>
                        </div>
                        <div class="relative flex flex-wrap items-center gap-6">
                            <div class="w-20 h-20 rounded-2xl bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-4xl shadow-2xl animate-pulse flex-shrink-0">
                                🔗
                            </div>
                            <div>
                                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Social Links</h1>
                                <p class="text-gray-600 dark:text-gray-400 mt-1">Connect and manage all your social media presence</p>
                            </div>
                        </div>
                    </div>

                    <!-- Stats Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 px-8 py-6 bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-900/50 dark:to-gray-800/50">
                        <div class="group bg-white dark:bg-gray-800 rounded-2xl p-5 shadow-md hover:shadow-xl transition-all duration-300 hover:scale-105">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Total Links</div>
                                    <div class="text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ linkCount }}</div>
                                </div>
                                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center text-2xl shadow-lg">
                                    📊
                                </div>
                            </div>
                        </div>
                        <div class="group bg-white dark:bg-gray-800 rounded-2xl p-5 shadow-md hover:shadow-xl transition-all duration-300 hover:scale-105">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Active</div>
                                    <div class="text-3xl font-bold text-green-600 dark:text-green-400 mt-1">{{ activeCount }}</div>
                                </div>
                                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-green-400 to-emerald-600 flex items-center justify-center text-2xl shadow-lg">
                                    ✅
                                </div>
                            </div>
                        </div>
                        <div class="group bg-white dark:bg-gray-800 rounded-2xl p-5 shadow-md hover:shadow-xl transition-all duration-300 hover:scale-105">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-sm text-gray-500 dark:text-gray-400">Inactive</div>
                                    <div class="text-3xl font-bold text-gray-500 dark:text-gray-400 mt-1">{{ linkCount - activeCount }}</div>
                                </div>
                                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-gray-400 to-gray-600 flex items-center justify-center text-2xl shadow-lg">
                                    ⏸️
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Add -->
                    <div class="px-8 py-5 border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3 flex items-center gap-2">
                            <span class="text-xl">⚡</span> Quick Add Popular Platforms
                        </p>
                        <div class="flex flex-wrap gap-3">
                            <button
                                v-for="p in ['facebook', 'instagram', 'youtube', 'linkedin', 'twitter']"
                                :key="p"
                                @click="() => { createForm.platform = p; showCreateModal = true; }"
                                :disabled="isPlatformAdded(p)"
                                class="px-5 py-2.5 rounded-xl text-sm font-medium transition-all duration-300 flex items-center gap-2 shadow-sm hover:shadow-md"
                                :class="isPlatformAdded(p)
                                    ? 'bg-gray-100 text-gray-400 cursor-not-allowed dark:bg-gray-700 dark:text-gray-500'
                                    : 'bg-gradient-to-r from-gray-50 to-gray-100 hover:from-gray-100 hover:to-gray-200 dark:from-gray-700 dark:to-gray-600 text-gray-700 dark:text-gray-300 hover:scale-105'
                                "
                            >
                                <span class="text-xl">{{ getPlatformIcon(p) }}</span>
                                {{ getPlatformName(p) }}
                                <span v-if="isPlatformAdded(p)" class="text-xs bg-green-500 text-white px-2 py-0.5 rounded-full">✓</span>
                            </button>
                        </div>
                    </div>

                    <!-- Links Grid -->
                    <div class="p-8 bg-gray-50/50 dark:bg-gray-900/30">
                        <div v-if="linkCount > 0" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                            <div
                                v-for="(link, platform) in socialLinks"
                                :key="platform"
                                class="group bg-white dark:bg-gray-800 rounded-2xl p-6 shadow-lg hover:shadow-2xl transition-all duration-300 hover:-translate-y-2 border border-gray-100 dark:border-gray-700"
                            >
                                <!-- Platform Info Row -->
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-4 min-w-0 flex-1">
                                        <div
                                            class="w-14 h-14 rounded-2xl bg-gradient-to-br flex items-center justify-center text-3xl text-white shadow-lg flex-shrink-0 group-hover:scale-110 transition-transform duration-300"
                                            :class="getPlatformGradient(platform)"
                                        >
                                            {{ getPlatformIcon(platform) }}
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <h3 class="font-bold text-gray-900 dark:text-white text-lg group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors truncate">
                                                {{ getPlatformName(platform) }}
                                            </h3>
                                            <a
                                                :href="link.url"
                                                target="_blank"
                                                class="text-sm text-blue-600 dark:text-blue-400 hover:underline truncate block"
                                                :title="link.url"
                                            >
                                                {{ link.url }}
                                            </a>
                                        </div>
                                    </div>
                                    <span
                                        :class="[
                                            'px-3 py-1 text-xs rounded-full font-semibold shadow-sm whitespace-nowrap flex-shrink-0',
                                            link.is_active == 1
                                                ? 'bg-gradient-to-r from-green-100 to-emerald-100 text-green-700 dark:from-green-900/50 dark:to-emerald-900/50 dark:text-green-300'
                                                : 'bg-gradient-to-r from-gray-100 to-gray-200 text-gray-600 dark:from-gray-700 dark:to-gray-600 dark:text-gray-300'
                                        ]"
                                    >
                                        {{ link.is_active == 1 ? '🟢 Active' : '🔴 Inactive' }}
                                    </span>
                                </div>

                                <!-- Action Buttons Row -->
                                <div class="flex flex-wrap items-center justify-end gap-2 mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                                    <button
                                        @click="toggleActiveStatus(link)"
                                        :class="[
                                            'px-4 py-2 text-xs rounded-xl font-semibold transition-all duration-300 shadow-sm hover:shadow-md whitespace-nowrap',
                                            link.is_active == 1
                                                ? 'bg-gradient-to-r from-yellow-100 to-amber-100 text-yellow-700 hover:from-yellow-200 hover:to-amber-200 dark:from-yellow-900/50 dark:to-amber-900/50 dark:text-yellow-300 hover:scale-105'
                                                : 'bg-gradient-to-r from-green-100 to-emerald-100 text-green-700 hover:from-green-200 hover:to-emerald-200 dark:from-green-900/50 dark:to-emerald-900/50 dark:text-green-300 hover:scale-105'
                                        ]"
                                    >
                                        {{ link.is_active == 1 ? '⏸ Deactivate' : '▶ Activate' }}
                                    </button>
                                    <button
                                        @click="openEditModal(link)"
                                        class="px-4 py-2 text-xs bg-gradient-to-r from-blue-100 to-indigo-100 text-blue-700 hover:from-blue-200 hover:to-indigo-200 dark:from-blue-900/50 dark:to-indigo-900/50 dark:text-blue-300 rounded-xl font-semibold transition-all duration-300 shadow-sm hover:shadow-md hover:scale-105 whitespace-nowrap"
                                    >
                                        ✏️ Edit
                                    </button>
                                    <button
                                        @click="openDeleteModal(link)"
                                        class="px-4 py-2 text-xs bg-gradient-to-r from-red-100 to-rose-100 text-red-700 hover:from-red-200 hover:to-rose-200 dark:from-red-900/50 dark:to-rose-900/50 dark:text-red-300 rounded-xl font-semibold transition-all duration-300 shadow-sm hover:shadow-md hover:scale-105 whitespace-nowrap"
                                    >
                                        🗑️ Delete
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Empty State -->
                        <div v-else class="text-center py-20">
                            <div class="text-8xl mb-6 animate-bounce">🔗</div>
                            <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-3">No Social Links Yet</h3>
                            <p class="text-gray-600 dark:text-gray-400 mb-8 max-w-md mx-auto">
                                Start building your online presence by adding your first social media link.
                            </p>
                            <PrimaryButton @click="showCreateModal = true" class="bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 shadow-lg hover:shadow-xl transition-all duration-300 text-lg px-8 py-4">
                                <span class="mr-3 text-xl">🚀</span> Add Your First Link
                            </PrimaryButton>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <!-- Create Modal -->
    <Modal :show="showCreateModal" @close="closeCreateModal">
        <div class="p-8">
            <div class="flex items-center gap-4 mb-6">
                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-2xl shadow-lg">
                    ➕
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Add Social Link</h2>
                    <p class="text-gray-600 dark:text-gray-400 text-sm">Connect your social media accounts</p>
                </div>
            </div>
            <form @submit.prevent="createSocialLink" class="space-y-6">
                <div>
                    <InputLabel for="platform" value="Platform" class="font-semibold" />
                    <select
                        id="platform"
                        v-model="createForm.platform"
                        class="mt-2 w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm"
                    >
                        <option value="">Select a platform</option>
                        <option v-for="p in platforms" :key="p.id" :value="p.id" :disabled="isPlatformAdded(p.id)">
                            {{ p.icon }} {{ p.name }} {{ isPlatformAdded(p.id) ? '(Added)' : '' }}
                        </option>
                    </select>
                    <InputError :message="createForm.errors.platform" class="mt-1" />
                </div>

                <div>
                    <InputLabel for="url" value="Profile URL" class="font-semibold" />
                    <TextInput
                        id="url"
                        v-model="createForm.url"
                        type="url"
                        class="mt-2 w-full rounded-xl shadow-sm"
                        placeholder="https://facebook.com/your-profile"
                    />
                    <InputError :message="createForm.errors.url" class="mt-1" />
                </div>

                <div class="flex items-center gap-3 bg-gray-50 dark:bg-gray-800 p-4 rounded-xl">
                    <input
                        id="is_active"
                        v-model="createForm.is_active"
                        type="checkbox"
                        class="w-5 h-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
                    <label for="is_active" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                        ✅ Active (visible to visitors)
                    </label>
                </div>

                <div class="flex flex-wrap justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <SecondaryButton type="button" @click="closeCreateModal" class="px-6 py-2.5 rounded-xl">
                        Cancel
                    </SecondaryButton>
                    <PrimaryButton :disabled="createForm.processing" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 shadow-lg hover:shadow-xl transition-all duration-300">
                        <span v-if="createForm.processing" class="inline-block animate-spin mr-2">⏳</span>
                        Add Link
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </Modal>

    <!-- Edit Modal -->
    <Modal :show="showEditModal" @close="closeEditModal">
        <div class="p-8">
            <div class="flex items-center gap-4 mb-6">
                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-2xl shadow-lg">
                    ✏️
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Edit Social Link</h2>
                    <p class="text-gray-600 dark:text-gray-400 text-sm">Update your social media details</p>
                </div>
            </div>
            <form @submit.prevent="updateSocialLink" class="space-y-6">
                <div>
                    <InputLabel for="edit_platform" value="Platform" class="font-semibold" />
                    <select
                        id="edit_platform"
                        v-model="editForm.platform"
                        class="mt-2 w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm"
                        disabled
                    >
                        <option v-for="p in platforms" :key="p.id" :value="p.id">
                            {{ p.icon }} {{ p.name }}
                        </option>
                    </select>
                </div>

                <div>
                    <InputLabel for="edit_url" value="URL" class="font-semibold" />
                    <TextInput
                        id="edit_url"
                        v-model="editForm.url"
                        type="url"
                        class="mt-2 w-full rounded-xl shadow-sm"
                        placeholder="https://..."
                    />
                    <InputError :message="editForm.errors.url" class="mt-1" />
                </div>

                <div class="flex items-center gap-3 bg-gray-50 dark:bg-gray-800 p-4 rounded-xl">
                    <input
                        id="edit_is_active"
                        v-model="editForm.is_active"
                        type="checkbox"
                        class="w-5 h-5 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                    />
                    <label for="edit_is_active" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                        ✅ Active (visible to visitors)
                    </label>
                </div>

                <div class="flex flex-wrap justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <SecondaryButton type="button" @click="closeEditModal" class="px-6 py-2.5 rounded-xl">
                        Cancel
                    </SecondaryButton>
                    <PrimaryButton :disabled="editForm.processing" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 shadow-lg hover:shadow-xl transition-all duration-300">
                        <span v-if="editForm.processing" class="inline-block animate-spin mr-2">⏳</span>
                        Update Link
                    </PrimaryButton>
                </div>
            </form>
        </div>
    </Modal>

    <!-- Delete Modal -->
    <Modal :show="showDeleteModal" @close="closeDeleteModal">
        <div class="p-8">
            <div class="flex items-center gap-5 mb-8">
                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-red-100 to-rose-100 dark:from-red-900/30 dark:to-rose-900/30 flex items-center justify-center text-4xl animate-pulse">
                    ⚠️
                </div>
                <div>
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Delete Link</h2>
                    <p class="text-gray-600 dark:text-gray-400">This action cannot be undone</p>
                </div>
            </div>

            <div class="bg-red-50 dark:bg-red-900/20 rounded-2xl p-6 mb-6">
                <p class="text-gray-700 dark:text-gray-300 text-lg">
                    Are you sure you want to delete the link for
                    <span class="font-bold text-red-600 dark:text-red-400">
                        {{ deletingLink ? getPlatformName(deletingLink.platform) : '' }}
                    </span>?
                </p>
            </div>

            <div class="flex flex-wrap justify-end gap-3">
                <SecondaryButton type="button" @click="closeDeleteModal" class="px-6 py-2.5 rounded-xl">
                    Cancel
                </SecondaryButton>
                <DangerButton @click="deleteSocialLink" :disabled="!deletingLink" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-red-600 to-rose-600 hover:from-red-700 hover:to-rose-700 shadow-lg hover:shadow-xl transition-all duration-300">
                    <span v-if="deletingLink" class="inline-block animate-spin mr-2">⏳</span>
                    Yes, Delete
                </DangerButton>
            </div>
        </div>
    </Modal>
</template>

<style scoped>
input:focus, select:focus, textarea:focus {
    outline: none;
}

.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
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

select {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
    background-position: right 0.5rem center;
    background-repeat: no-repeat;
    background-size: 1.5em 1.5em;
    padding-right: 2.5rem;
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
}

.dark select {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%239ca3af' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
}

::-webkit-scrollbar {
    width: 8px;
    height: 8px;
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