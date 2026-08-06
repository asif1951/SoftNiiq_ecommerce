<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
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

// Props from controller
const props = defineProps({
    sliders: {
        type: Array,
        default: () => []
    },
    settings: {
        type: Object,
        default: () => ({})
    }
});

// Toast notification system
const toastMessage = ref('');
const toastType = ref('success');
const showToast = ref(false);
let toastTimeout = null;

const showToastNotification = (message, type = 'success') => {
    if (toastTimeout) {
        clearTimeout(toastTimeout);
    }
    toastMessage.value = message;
    toastType.value = type;
    showToast.value = true;
    
    toastTimeout = setTimeout(() => {
        showToast.value = false;
    }, 3000);
};

// Slider items data
const slides = ref(props.sliders ?? []);
const loading = ref(false);

// Maximum active slides limit
const MAX_ACTIVE_SLIDES = 3;

// Preview device view
const previewDevice = ref('desktop');

// Auto-play settings - Load from props (from backend)
const autoPlayEnabled = ref(props.settings?.auto_play_enabled ?? true);
const autoPlayInterval = ref(props.settings?.auto_play_interval ?? 4000);
const autoPlaySpeedOptions = [
    { label: '2s', value: 2000 },
    { label: '3s', value: 3000 },
    { label: '4s', value: 4000 },
    { label: '5s', value: 5000 },
    { label: '7s', value: 7000 },
    { label: '10s', value: 10000 }
];
const savingSettings = ref(false);

// Form data
const showForm = ref(false);
const isEditing = ref(false);
const currentSlideId = ref(null);
const formData = ref({
    title: '',
    subtitle: '',
    image: '',
    buttonText: '',
    buttonLink: '',
    discount: '',
    badge: '',
    position: 'center',
    order: 1,
    status: 'active'
});

// Summary stats
const totalSlides = computed(() => slides.value.length);
const activeSlides = computed(() => slides.value.filter(s => s.status === 'active'));
const inactiveSlides = computed(() => slides.value.filter(s => s.status === 'inactive'));
const canActivate = computed(() => activeSlides.value.length < MAX_ACTIVE_SLIDES);

// CSRF Token
const getCsrfToken = () => {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
};

// Save slider settings to backend
const saveSettings = async () => {
    savingSettings.value = true;
    try {
        const headers = {
            'X-CSRF-TOKEN': getCsrfToken(),
            'Content-Type': 'application/json'
        };
        
        await axios.put('/slider-settings', {
            auto_play_enabled: autoPlayEnabled.value,
            auto_play_interval: autoPlayInterval.value
        }, { headers });
        
        showToastNotification('Settings saved successfully!', 'success');
    } catch (error) {
        showToastNotification('Failed to save settings', 'error');
        console.error('Error saving settings:', error);
    } finally {
        savingSettings.value = false;
    }
};

// Image upload handler
const handleImageUpload = (event) => {
    const file = event.target.files[0];
    if (file) {
        // Check file size (max 5MB)
        if (file.size > 5 * 1024 * 1024) {
            showToastNotification('Image size should be less than 5MB', 'error');
            return;
        }
        
        const reader = new FileReader();
        reader.onload = (e) => {
            formData.value.image = e.target.result;
        };
        reader.readAsDataURL(file);
    }
};

// Open add form
const openAddForm = () => {
    isEditing.value = false;
    currentSlideId.value = null;
    formData.value = {
        title: '',
        subtitle: '',
        image: '',
        buttonText: '',
        buttonLink: '',
        discount: '',
        badge: '',
        position: 'center',
        order: slides.value.length + 1,
        status: 'active'
    };
    showForm.value = true;
};

// Open edit form
const openEditForm = (slide) => {
    isEditing.value = true;
    currentSlideId.value = slide.id;
    formData.value = {
        title: slide.title,
        subtitle: slide.subtitle,
        image: slide.image,
        buttonText: slide.button_text,
        buttonLink: slide.button_link,
        discount: slide.discount,
        badge: slide.badge,
        position: slide.position,
        order: slide.order,
        status: slide.status
    };
    showForm.value = true;
};

// Save slide
const saveSlide = async () => {
    if (!formData.value.title || !formData.value.image) {
        showToastNotification('Title and Image are required!', 'error');
        return;
    }

    loading.value = true;
    try {
        const headers = {
            'X-CSRF-TOKEN': getCsrfToken(),
            'Content-Type': 'application/json'
        };

        const payload = {
            title: formData.value.title,
            subtitle: formData.value.subtitle,
            image: formData.value.image,
            button_text: formData.value.buttonText,
            button_link: formData.value.buttonLink,
            discount: formData.value.discount,
            badge: formData.value.badge,
            position: formData.value.position,
            status: formData.value.status,
            order: formData.value.order
        };

        let response;
        if (isEditing.value) {
            response = await axios.put(`/sliders/${currentSlideId.value}`, payload, { headers });
            const index = slides.value.findIndex(s => s.id === currentSlideId.value);
            if (index !== -1) {
                slides.value[index] = response.data.slider;
            }
            showToastNotification('Slider updated successfully!', 'success');
        } else {
            response = await axios.post('/sliders', payload, { headers });
            slides.value.push(response.data.slider);
            showToastNotification('Slider created successfully!', 'success');
        }
        
        reorderSlides();
        showForm.value = false;
    } catch (error) {
        if (error.response && error.response.data.errors) {
            const errors = error.response.data.errors;
            Object.values(errors).forEach(errorMsg => {
                showToastNotification(errorMsg[0], 'error');
            });
        } else {
            showToastNotification('Failed to save slider', 'error');
        }
        console.error('Error saving slider:', error);
    } finally {
        loading.value = false;
    }
};

// Toggle status
const toggleStatus = async (slideId) => {
    const slide = slides.value.find(s => s.id === slideId);
    if (!slide) return;

    if (slide.status === 'inactive' && !canActivate.value) {
        showToastNotification(`You can activate only ${MAX_ACTIVE_SLIDES} sliders.`, 'error');
        return;
    }

    const newStatus = slide.status === 'active' ? 'inactive' : 'active';
    try {
        const headers = {
            'X-CSRF-TOKEN': getCsrfToken(),
            'Content-Type': 'application/json'
        };
        
        const payload = {
            title: slide.title,
            subtitle: slide.subtitle,
            image: slide.image,
            button_text: slide.button_text,
            button_link: slide.button_link,
            discount: slide.discount,
            badge: slide.badge,
            position: slide.position,
            status: newStatus,
            order: slide.order
        };
        
        await axios.put(`/sliders/${slideId}`, payload, { headers });
        slide.status = newStatus;
        reorderSlides();
        showToastNotification(`Slider ${newStatus === 'active' ? 'activated' : 'deactivated'} successfully!`, 'success');
    } catch (error) {
        showToastNotification('Failed to update slider status', 'error');
        console.error('Error toggling status:', error);
    }
};

// Delete slide
const deleteSlide = async (slideId) => {
    if (!confirm('Are you sure you want to delete this slide?')) return;
    
    loading.value = true;
    try {
        const headers = {
            'X-CSRF-TOKEN': getCsrfToken()
        };
        await axios.delete(`/sliders/${slideId}`, { headers });
        slides.value = slides.value.filter(s => s.id !== slideId);
        reorderSlides();
        showToastNotification('Slider deleted successfully!', 'success');
    } catch (error) {
        showToastNotification('Failed to delete slider', 'error');
        console.error('Error deleting slider:', error);
    } finally {
        loading.value = false;
    }
};

// Reorder slides
const reorderSlides = () => {
    slides.value.sort((a, b) => a.order - b.order);
    slides.value.forEach((slide, index) => {
        slide.order = index + 1;
    });
};

// Move slide
const moveSlide = async (slideId, direction) => {
    const index = slides.value.findIndex(s => s.id === slideId);
    if (index === -1) return;
    
    const newIndex = direction === 'up' ? index - 1 : index + 1;
    if (newIndex < 0 || newIndex >= slides.value.length) return;
    
    const tempOrder = slides.value[index].order;
    slides.value[index].order = slides.value[newIndex].order;
    slides.value[newIndex].order = tempOrder;
    
    reorderSlides();
    
    try {
        const headers = {
            'X-CSRF-TOKEN': getCsrfToken(),
            'Content-Type': 'application/json'
        };
        const orders = slides.value.map(s => ({ id: s.id, order: s.order }));
        await axios.post('/sliders/reorder', { orders }, { headers });
    } catch (error) {
        showToastNotification('Failed to reorder sliders', 'error');
        console.error('Error reordering:', error);
    }
};

// Position class for preview
const positionClass = (position) => {
    const positions = {
        left: 'items-start text-left',
        center: 'items-center text-center',
        right: 'items-end text-right'
    };
    return positions[position] || 'items-center text-center';
};

// Get active slides sorted
const activeSlidesSorted = computed(() => {
    return [...activeSlides.value].sort((a, b) => a.order - b.order);
});

// Preview
const currentPreviewIndex = ref(0);

const nextPreview = () => {
    if (activeSlidesSorted.value.length === 0) return;
    currentPreviewIndex.value = (currentPreviewIndex.value + 1) % activeSlidesSorted.value.length;
};

const prevPreview = () => {
    if (activeSlidesSorted.value.length === 0) return;
    currentPreviewIndex.value = currentPreviewIndex.value - 1;
    if (currentPreviewIndex.value < 0) {
        currentPreviewIndex.value = activeSlidesSorted.value.length - 1;
    }
};

// Auto-play
let previewInterval = null;

const startAutoPlay = () => {
    if (previewInterval) {
        clearInterval(previewInterval);
        previewInterval = null;
    }
    
    if (autoPlayEnabled.value && activeSlidesSorted.value.length > 1) {
        previewInterval = setInterval(() => {
            nextPreview();
        }, autoPlayInterval.value);
    }
};

const stopAutoPlay = () => {
    if (previewInterval) {
        clearInterval(previewInterval);
        previewInterval = null;
    }
};

// Toggle auto-play with backend save
const toggleAutoPlay = async () => {
    autoPlayEnabled.value = !autoPlayEnabled.value;
    await saveSettings();
    if (autoPlayEnabled.value) {
        startAutoPlay();
    } else {
        stopAutoPlay();
    }
};

// Change auto-play speed with backend save
const changeAutoPlaySpeed = async (speed) => {
    autoPlayInterval.value = speed;
    await saveSettings();
    if (autoPlayEnabled.value) {
        startAutoPlay();
    }
};

// Watch for changes in active slides
watch(activeSlidesSorted, () => {
    if (activeSlidesSorted.value.length > 0) {
        currentPreviewIndex.value = 0;
        if (autoPlayEnabled.value) {
            startAutoPlay();
        }
    } else {
        stopAutoPlay();
    }
}, { deep: true });

// Watch for logo changes
watch(storeLogo, () => {
    updateFavicon();
});

// Lifecycle
onMounted(() => {
    updateFavicon(); // Update favicon on mount
    if (activeSlidesSorted.value.length > 0 && autoPlayEnabled.value) {
        startAutoPlay();
    }
});

onUnmounted(() => {
    stopAutoPlay();
    if (toastTimeout) {
        clearTimeout(toastTimeout);
    }
});

// Get preview dimensions based on device
const previewDimensions = computed(() => {
    switch(previewDevice.value) {
        case 'mobile':
            return 'max-w-sm mx-auto h-64 sm:h-72 md:h-80';
        case 'tablet':
            return 'max-w-2xl mx-auto h-64 sm:h-72 md:h-80';
        default:
            return 'w-full h-56 sm:h-64 md:h-72';
    }
});

// Get formatted auto-play speed display
const getAutoPlaySpeedLabel = computed(() => {
    const option = autoPlaySpeedOptions.find(opt => opt.value === autoPlayInterval.value);
    return option ? option.label : '4s';
});

// Responsive grid columns
const gridCols = computed(() => {
    return 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 xl:grid-cols-2';
});
</script>

<template>
    <Head :title="'Slider Management | ' + storeName" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-lg sm:text-xl font-semibold leading-tight text-gray-800">
                Slider Management
            </h2>
        </template>

        <div class="py-6 sm:py-8 md:py-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Toast Notification -->
                <div 
                    v-if="showToast"
                    class="fixed top-4 right-4 z-50 max-w-xs sm:max-w-sm w-full transform transition-all duration-300 ease-in-out"
                    :class="showToast ? 'translate-x-0 opacity-100' : 'translate-x-full opacity-0'"
                >
                    <div 
                        class="rounded-xl shadow-2xl p-4 backdrop-blur-sm flex items-start gap-3 border"
                        :class="toastType === 'success' ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800'"
                    >
                        <div class="flex-shrink-0 mt-0.5">
                            <i 
                                class="text-xl"
                                :class="toastType === 'success' ? 'fas fa-check-circle text-green-500' : 'fas fa-exclamation-circle text-red-500'"
                            ></i>
                        </div>
                        <div class="flex-1 text-sm font-medium">
                            {{ toastMessage }}
                        </div>
                        <button 
                            @click="showToast = false"
                            class="flex-shrink-0 text-gray-400 hover:text-gray-600 transition"
                        >
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-4 sm:p-6">
                        <!-- Loading Spinner -->
                        <div v-if="loading" class="flex justify-center items-center py-12">
                            <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600"></div>
                        </div>

                        <div v-else>
                            <!-- Modern Summary Cards -->
                            <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-6">
                                <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl p-3 sm:p-5 border border-blue-200">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="text-xs sm:text-sm text-blue-600 font-medium">Total Slides</p>
                                            <p class="text-xl sm:text-2xl md:text-3xl font-bold text-blue-700 mt-1">{{ totalSlides }}</p>
                                        </div>
                                        <div class="w-10 h-10 sm:w-12 sm:h-12 bg-blue-200 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-layer-group text-blue-600 text-base sm:text-xl"></i>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl p-3 sm:p-5 border border-green-200">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="text-xs sm:text-sm text-green-600 font-medium">Active Slides</p>
                                            <p class="text-xl sm:text-2xl md:text-3xl font-bold text-green-700 mt-1">{{ activeSlides.length }} / {{ MAX_ACTIVE_SLIDES }}</p>
                                        </div>
                                        <div class="w-10 h-10 sm:w-12 sm:h-12 bg-green-200 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-check-circle text-green-600 text-base sm:text-xl"></i>
                                        </div>
                                    </div>
                                    <div class="mt-2 w-full bg-green-200 rounded-full h-1.5">
                                        <div class="bg-green-600 h-1.5 rounded-full" :style="{ width: (activeSlides.length / MAX_ACTIVE_SLIDES * 100) + '%' }"></div>
                                    </div>
                                </div>
                                
                                <div class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl p-3 sm:p-5 border border-gray-200">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="text-xs sm:text-sm text-gray-600 font-medium">Inactive Slides</p>
                                            <p class="text-xl sm:text-2xl md:text-3xl font-bold text-gray-700 mt-1">{{ inactiveSlides.length }}</p>
                                        </div>
                                        <div class="w-10 h-10 sm:w-12 sm:h-12 bg-gray-200 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-pause-circle text-gray-600 text-base sm:text-xl"></i>
                                        </div>
                                    </div>
                                </div>

                                <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-xl p-3 sm:p-5 border border-purple-200">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="text-xs sm:text-sm text-purple-600 font-medium">Auto-Play</p>
                                            <p class="text-lg sm:text-2xl font-bold text-purple-700 mt-1">{{ getAutoPlaySpeedLabel }}</p>
                                        </div>
                                        <div class="w-10 h-10 sm:w-12 sm:h-12 bg-purple-200 rounded-lg flex items-center justify-center">
                                            <i class="fas fa-play-circle text-purple-600 text-base sm:text-xl"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Header with Add Button -->
                            <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-4 mb-4 sm:mb-6">
                                <div>
                                    <h3 class="text-base sm:text-lg font-semibold text-gray-800">Slider List</h3>
                                    <p class="text-xs sm:text-sm text-gray-500">Manage your hero slider slides</p>
                                </div>
                                <button 
                                    @click="openAddForm"
                                    class="px-4 py-2 sm:px-5 sm:py-2.5 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-xl text-xs sm:text-sm font-medium transition flex items-center shadow-lg shadow-blue-100"
                                >
                                    <i class="fas fa-plus mr-2"></i> Add New Slide
                                </button>
                            </div>

                            <!-- Slider Cards -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                                <div 
                                    v-for="slide in slides" 
                                    :key="slide.id"
                                    class="bg-white border border-gray-200 rounded-xl overflow-hidden hover:shadow-lg transition duration-200 group"
                                >
                                    <div class="flex flex-col sm:flex-row">
                                        <!-- Image Preview -->
                                        <div class="w-full sm:w-32 h-48 sm:h-32 bg-gray-100 flex-shrink-0 relative">
                                            <img 
                                                :src="slide.image.startsWith('data:image') ? slide.image : '/storage/' + slide.image" 
                                                :alt="slide.title"
                                                class="w-full h-full object-cover"
                                            />
                                            <div class="absolute top-1 right-1">
                                                <span 
                                                    class="px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold"
                                                    :class="slide.status === 'active' ? 'bg-green-500 text-white' : 'bg-gray-400 text-white'"
                                                >
                                                    {{ slide.status === 'active' ? 'Active' : 'Inactive' }}
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Content -->
                                        <div class="flex-1 p-3">
                                            <div class="flex items-start justify-between">
                                                <div class="flex-1 min-w-0">
                                                    <h4 class="font-semibold text-gray-800 text-xs sm:text-sm truncate">{{ slide.title }}</h4>
                                                    <p class="text-xs text-gray-500 truncate">{{ slide.subtitle }}</p>
                                                </div>
                                                <div class="flex items-center gap-1 ml-2 flex-shrink-0">
                                                    <button 
                                                        @click="moveSlide(slide.id, 'up')"
                                                        class="p-1 text-gray-400 hover:text-gray-600 transition"
                                                        :disabled="slide.order === 1"
                                                    >
                                                        <i class="fas fa-chevron-up text-xs"></i>
                                                    </button>
                                                    <span class="text-xs text-gray-400 font-medium">{{ slide.order }}</span>
                                                    <button 
                                                        @click="moveSlide(slide.id, 'down')"
                                                        class="p-1 text-gray-400 hover:text-gray-600 transition"
                                                        :disabled="slide.order === slides.length"
                                                    >
                                                        <i class="fas fa-chevron-down text-xs"></i>
                                                    </button>
                                                </div>
                                            </div>

                                            <!-- Tags -->
                                            <div class="flex flex-wrap gap-1 mt-1.5">
                                                <span v-if="slide.badge" class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-red-100 text-red-700">
                                                    🏷 {{ slide.badge }}
                                                </span>
                                                <span v-if="slide.discount" class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-yellow-100 text-yellow-700">
                                                    💸 {{ slide.discount }}
                                                </span>
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-blue-100 text-blue-700">
                                                    📍 {{ slide.position }}
                                                </span>
                                            </div>

                                            <!-- Button Info -->
                                            <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs text-gray-500">
                                                <span class="truncate">🔘 {{ slide.button_text }}</span>
                                                <span class="text-blue-500 truncate">🔗 {{ slide.button_link }}</span>
                                            </div>

                                            <!-- Actions -->
                                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                                <button 
                                                    @click="toggleStatus(slide.id)"
                                                    class="px-2 py-1 rounded-lg text-[10px] sm:text-xs font-medium transition"
                                                    :class="slide.status === 'active' ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'"
                                                >
                                                    {{ slide.status === 'active' ? '🟢 Active' : '⏸ Inactive' }}
                                                </button>
                                                <button 
                                                    @click="openEditForm(slide)"
                                                    class="px-2 py-1 bg-blue-100 text-blue-700 rounded-lg text-[10px] sm:text-xs font-medium hover:bg-blue-200 transition"
                                                >
                                                    <i class="fas fa-edit mr-1"></i> Edit
                                                </button>
                                                <button 
                                                    @click="deleteSlide(slide.id)"
                                                    class="px-2 py-1 bg-red-100 text-red-700 rounded-lg text-[10px] sm:text-xs font-medium hover:bg-red-200 transition"
                                                >
                                                    <i class="fas fa-trash mr-1"></i> Delete
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- No slides message -->
                            <div v-if="slides.length === 0" class="text-center py-12 sm:py-16">
                                <i class="fas fa-sliders-h text-4xl sm:text-5xl text-gray-300 mb-4 block"></i>
                                <p class="text-gray-500 text-sm sm:text-base">No slides found. Click "Add New Slide" to create one.</p>
                            </div>

                            <!-- Live Preview Section -->
                            <div v-if="activeSlidesSorted.length > 0" class="mt-8 sm:mt-10 border-t border-gray-200 pt-6 sm:pt-8">
                                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 sm:gap-4 mb-4">
                                    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                                        <h4 class="text-base sm:text-lg font-semibold text-gray-800 flex items-center gap-2">
                                            <i class="fas fa-eye text-blue-500"></i> Live Preview
                                        </h4>
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-[10px] sm:text-xs font-medium bg-green-100 text-green-700">
                                            <span class="w-1.5 h-1.5 bg-green-500 rounded-full mr-1.5"></span>
                                            {{ activeSlidesSorted.length }} Active
                                        </span>
                                    </div>
                                    
                                    <div class="flex flex-wrap items-center gap-2">
                                        <!-- Auto-Play Controls -->
                                        <div class="flex items-center gap-1 bg-gray-100 rounded-lg p-1">
                                            <button 
                                                @click="toggleAutoPlay"
                                                class="px-2 py-1.5 sm:px-3 rounded-md text-[10px] sm:text-xs font-medium transition flex items-center gap-1"
                                                :class="autoPlayEnabled ? 'bg-green-500 text-white' : 'bg-gray-200 text-gray-600 hover:bg-gray-300'"
                                                :disabled="savingSettings"
                                            >
                                                <i :class="autoPlayEnabled ? 'fas fa-pause' : 'fas fa-play'"></i>
                                                <span class="hidden xs:inline">{{ autoPlayEnabled ? 'Pause' : 'Play' }}</span>
                                            </button>
                                            
                                            <select 
                                                v-model="autoPlayInterval"
                                                @change="changeAutoPlaySpeed(autoPlayInterval)"
                                                class="px-1.5 py-1 sm:px-2 rounded-md text-[10px] sm:text-xs font-medium bg-white border-0 focus:ring-2 focus:ring-blue-500 outline-none"
                                                :disabled="savingSettings"
                                            >
                                                <option v-for="option in autoPlaySpeedOptions" :key="option.value" :value="option.value">
                                                    {{ option.label }}
                                                </option>
                                            </select>
                                        </div>

                                        <!-- Device View Toggle -->
                                        <div class="flex items-center gap-1 bg-gray-100 rounded-lg p-1">
                                            <button 
                                                @click="previewDevice = 'desktop'"
                                                class="px-2 py-1.5 sm:px-3 rounded-md text-[10px] sm:text-xs font-medium transition"
                                                :class="previewDevice === 'desktop' ? 'bg-white shadow text-gray-800' : 'text-gray-500 hover:text-gray-700'"
                                            >
                                                <i class="fas fa-desktop"></i>
                                            </button>
                                            <button 
                                                @click="previewDevice = 'tablet'"
                                                class="px-2 py-1.5 sm:px-3 rounded-md text-[10px] sm:text-xs font-medium transition"
                                                :class="previewDevice === 'tablet' ? 'bg-white shadow text-gray-800' : 'text-gray-500 hover:text-gray-700'"
                                            >
                                                <i class="fas fa-tablet-alt"></i>
                                            </button>
                                            <button 
                                                @click="previewDevice = 'mobile'"
                                                class="px-2 py-1.5 sm:px-3 rounded-md text-[10px] sm:text-xs font-medium transition"
                                                :class="previewDevice === 'mobile' ? 'bg-white shadow text-gray-800' : 'text-gray-500 hover:text-gray-700'"
                                            >
                                                <i class="fas fa-mobile-alt"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Preview Container -->
                                <div class="bg-gradient-to-br from-gray-900 to-gray-800 rounded-2xl p-3 sm:p-4 shadow-2xl">
                                    <div :class="previewDimensions" class="relative rounded-xl overflow-hidden">
                                        <div class="relative w-full h-full">
                                            <div 
                                                v-for="(slide, index) in activeSlidesSorted" 
                                                :key="slide.id"
                                                class="absolute inset-0 transition-opacity duration-1000"
                                                :class="index === currentPreviewIndex ? 'opacity-100' : 'opacity-0'"
                                            >
                                                <img 
                                                    :src="slide.image.startsWith('data:image') ? slide.image : '/storage/' + slide.image" 
                                                    :alt="slide.title"
                                                    class="w-full h-full object-cover"
                                                />
                                                <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
                                                <div class="absolute inset-0 flex flex-col justify-center p-4 sm:p-8 md:p-12" :class="positionClass(slide.position)">
                                                    <span v-if="slide.badge" class="bg-red-500 text-white text-[10px] sm:text-xs font-bold px-2 py-0.5 sm:px-3 sm:py-1 rounded-full uppercase tracking-wider mb-1 sm:mb-2 inline-block shadow-lg">
                                                        {{ slide.badge }}
                                                    </span>
                                                    <h2 class="text-white text-lg sm:text-2xl md:text-4xl lg:text-5xl font-bold drop-shadow-lg mb-0.5 sm:mb-1">{{ slide.title }}</h2>
                                                    <p class="text-white text-xs sm:text-sm md:text-lg opacity-90 drop-shadow">{{ slide.subtitle }}</p>
                                                    <span v-if="slide.discount" class="bg-yellow-500 text-gray-900 text-[10px] sm:text-sm font-extrabold px-2 py-0.5 sm:px-4 sm:py-1.5 rounded-full mt-1 sm:mt-2 inline-block shadow-lg">
                                                        {{ slide.discount }}
                                                    </span>
                                                    <a 
                                                        :href="slide.button_link" 
                                                        class="mt-2 sm:mt-4 px-4 py-1.5 sm:px-6 sm:py-2.5 bg-white text-gray-800 font-semibold rounded-full shadow-lg hover:bg-gray-100 transition text-xs sm:text-sm inline-block"
                                                    >
                                                        {{ slide.button_text }}
                                                    </a>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Navigation Buttons -->
                                        <button 
                                            @click="prevPreview"
                                            class="absolute left-1 sm:left-2 top-1/2 -translate-y-1/2 bg-black/40 hover:bg-black/60 text-white w-7 h-7 sm:w-9 sm:h-9 rounded-full transition flex items-center justify-center backdrop-blur-sm text-xs sm:text-base"
                                        >
                                            <i class="fas fa-chevron-left"></i>
                                        </button>
                                        <button 
                                            @click="nextPreview"
                                            class="absolute right-1 sm:right-2 top-1/2 -translate-y-1/2 bg-black/40 hover:bg-black/60 text-white w-7 h-7 sm:w-9 sm:h-9 rounded-full transition flex items-center justify-center backdrop-blur-sm text-xs sm:text-base"
                                        >
                                            <i class="fas fa-chevron-right"></i>
                                        </button>

                                        <!-- Dot Indicators -->
                                        <div class="absolute bottom-2 sm:bottom-4 left-1/2 -translate-x-1/2 flex gap-1.5 sm:gap-2">
                                            <button 
                                                v-for="(slide, idx) in activeSlidesSorted" 
                                                :key="'dot-'+slide.id"
                                                @click="currentPreviewIndex = idx"
                                                class="w-1.5 h-1.5 sm:w-2.5 sm:h-2.5 rounded-full transition-all"
                                                :class="idx === currentPreviewIndex ? 'bg-white w-4 sm:w-6' : 'bg-white/40 hover:bg-white/60'"
                                            ></button>
                                        </div>

                                        <!-- Auto-Play Status Badge -->
                                        <div class="absolute top-2 right-2 sm:top-3 sm:right-3 bg-black/50 backdrop-blur-sm px-2 py-0.5 sm:px-3 sm:py-1 rounded-full text-white text-[8px] sm:text-xs flex items-center gap-1 sm:gap-2">
                                            <span :class="autoPlayEnabled ? 'text-green-400' : 'text-gray-400'">
                                                <i :class="autoPlayEnabled ? 'fas fa-circle' : 'fas fa-circle'"></i>
                                            </span>
                                            <span class="hidden xs:inline">{{ autoPlayEnabled ? 'Auto' : 'Paused' }}</span>
                                            <span v-if="autoPlayEnabled" class="text-gray-300 hidden xs:inline">| {{ getAutoPlaySpeedLabel }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-col xs:flex-row items-start xs:items-center justify-between gap-2 mt-3">
                                    <div class="flex flex-wrap items-center gap-2 sm:gap-4 text-[10px] sm:text-xs text-gray-400">
                                        <span>🖼 {{ activeSlidesSorted.length }} slides</span>
                                        <span v-if="autoPlayEnabled">⏱ {{ getAutoPlaySpeedLabel }} interval</span>
                                        <span v-else>⏸ Paused</span>
                                        <span class="hidden xs:inline">🔄 {{ autoPlayEnabled ? 'Auto-play' : 'Manual' }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 sm:gap-3 text-[10px] sm:text-xs text-gray-400">
                                        <span>Slide {{ currentPreviewIndex + 1 }} of {{ activeSlidesSorted.length }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add/Edit Form Modal -->
        <div v-if="showForm" class="fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 p-3 sm:p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <div class="p-4 sm:p-6">
                    <div class="flex justify-between items-center mb-4 sm:mb-6">
                        <h3 class="text-lg sm:text-xl font-bold text-gray-800">
                            {{ isEditing ? '✏️ Edit Slide' : '➕ Add New Slide' }}
                        </h3>
                        <button @click="showForm = false" class="text-gray-400 hover:text-gray-600 transition">
                            <i class="fas fa-times text-lg sm:text-xl"></i>
                        </button>
                    </div>

                    <form @submit.prevent="saveSlide" class="space-y-4 sm:space-y-5">
                        <!-- Title -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Title *</label>
                            <input 
                                v-model="formData.title" 
                                type="text" 
                                class="w-full border border-gray-300 rounded-xl px-3 py-2 sm:px-4 sm:py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"
                                placeholder="Enter slide title"
                                required
                                :disabled="loading"
                            />
                        </div>

                        <!-- Subtitle -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Subtitle</label>
                            <input 
                                v-model="formData.subtitle" 
                                type="text" 
                                class="w-full border border-gray-300 rounded-xl px-3 py-2 sm:px-4 sm:py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"
                                placeholder="Enter subtitle"
                                :disabled="loading"
                            />
                        </div>

                        <!-- Image Upload -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1.5">Image Upload *</label>
                            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 sm:gap-4">
                                <div v-if="formData.image" class="w-20 h-20 sm:w-28 sm:h-28 rounded-xl overflow-hidden border-2 border-gray-200 flex-shrink-0">
                                    <img :src="formData.image.startsWith('data:image') ? formData.image : '/storage/' + formData.image" alt="Preview" class="w-full h-full object-cover" />
                                </div>
                                <div v-else class="w-20 h-20 sm:w-28 sm:h-28 rounded-xl border-2 border-dashed border-gray-300 flex-shrink-0 flex items-center justify-center bg-gray-50">
                                    <i class="fas fa-image text-2xl sm:text-3xl text-gray-400"></i>
                                </div>
                                <label class="cursor-pointer flex-1 w-full">
                                    <span class="block border border-gray-300 rounded-xl px-3 py-2 sm:px-4 sm:py-2.5 text-sm text-gray-600 hover:bg-gray-50 transition text-center">
                                        <i class="fas fa-upload mr-2"></i> Choose Image
                                    </span>
                                    <input 
                                        type="file" 
                                        accept="image/*" 
                                        @change="handleImageUpload"
                                        class="hidden"
                                        :disabled="loading"
                                    />
                                </label>
                            </div>
                            <p class="text-xs text-gray-400 mt-1">Max size: 5MB. Recommended: 1920x1080</p>
                        </div>

                        <!-- Button Text & Link -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Button Text</label>
                                <input 
                                    v-model="formData.buttonText" 
                                    type="text" 
                                    class="w-full border border-gray-300 rounded-xl px-3 py-2 sm:px-4 sm:py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"
                                    placeholder="Shop Now"
                                    :disabled="loading"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Button Link</label>
                                <input 
                                    v-model="formData.buttonLink" 
                                    type="text" 
                                    class="w-full border border-gray-300 rounded-xl px-3 py-2 sm:px-4 sm:py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"
                                    placeholder="/shop"
                                    :disabled="loading"
                                />
                            </div>
                        </div>

                        <!-- Discount & Badge -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Discount</label>
                                <input 
                                    v-model="formData.discount" 
                                    type="text" 
                                    class="w-full border border-gray-300 rounded-xl px-3 py-2 sm:px-4 sm:py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"
                                    placeholder="50% OFF"
                                    :disabled="loading"
                                />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Badge</label>
                                <input 
                                    v-model="formData.badge" 
                                    type="text" 
                                    class="w-full border border-gray-300 rounded-xl px-3 py-2 sm:px-4 sm:py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"
                                    placeholder="HOT / NEW"
                                    :disabled="loading"
                                />
                            </div>
                        </div>

                        <!-- Position & Order -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Text Position</label>
                                <div class="flex gap-3 sm:gap-4">
                                    <label class="flex items-center gap-1.5 cursor-pointer">
                                        <input type="radio" v-model="formData.position" value="left" class="w-4 h-4" :disabled="loading" />
                                        <span class="text-sm">Left</span>
                                    </label>
                                    <label class="flex items-center gap-1.5 cursor-pointer">
                                        <input type="radio" v-model="formData.position" value="center" class="w-4 h-4" :disabled="loading" />
                                        <span class="text-sm">Center</span>
                                    </label>
                                    <label class="flex items-center gap-1.5 cursor-pointer">
                                        <input type="radio" v-model="formData.position" value="right" class="w-4 h-4" :disabled="loading" />
                                        <span class="text-sm">Right</span>
                                    </label>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Display Order</label>
                                <input 
                                    v-model.number="formData.order" 
                                    type="number" 
                                    class="w-full border border-gray-300 rounded-xl px-3 py-2 sm:px-4 sm:py-2.5 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition"
                                    min="1"
                                    :disabled="loading"
                                />
                            </div>
                        </div>

                        <!-- Status -->
                        <div>
                            <label class="flex items-center gap-2.5 cursor-pointer">
                                <input type="checkbox" v-model="formData.status" true-value="active" false-value="inactive" class="w-5 h-5" :disabled="loading" />
                                <span class="text-sm font-medium text-gray-700">Active</span>
                            </label>
                            <p v-if="formData.status === 'active' && activeSlides.length >= MAX_ACTIVE_SLIDES && !isEditing" class="text-xs text-yellow-600 mt-1.5">
                                ⚠️ Maximum active slides limit ({{ MAX_ACTIVE_SLIDES }}) reached.
                            </p>
                        </div>

                        <!-- Form Actions -->
                        <div class="flex flex-col sm:flex-row justify-end gap-2 sm:gap-3 pt-4 border-t border-gray-200">
                            <button 
                                type="button" 
                                @click="showForm = false"
                                class="px-4 py-2 sm:px-5 sm:py-2.5 border border-gray-300 rounded-xl text-sm font-medium text-gray-700 hover:bg-gray-50 transition order-2 sm:order-1"
                                :disabled="loading"
                            >
                                Cancel
                            </button>
                            <button 
                                type="submit"
                                class="px-4 py-2 sm:px-6 sm:py-2.5 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-xl text-sm font-medium transition shadow-lg shadow-blue-100 flex items-center justify-center gap-2 order-1 sm:order-2"
                                :disabled="loading"
                            >
                                <span v-if="loading" class="animate-spin inline-block w-4 h-4 border-2 border-white border-t-transparent rounded-full"></span>
                                {{ isEditing ? 'Update' : 'Save' }} Slide
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Smooth transitions */
.transition-opacity {
    transition: opacity 1s ease-in-out;
}

.transition-all {
    transition: all 0.2s ease;
}

/* Custom scrollbar for modal */
.overflow-y-auto::-webkit-scrollbar {
    width: 6px;
}

.overflow-y-auto::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.overflow-y-auto::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 10px;
}

.overflow-y-auto::-webkit-scrollbar-thumb:hover {
    background: #555;
}

/* Toast animation */
@keyframes slideIn {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.fixed.top-4.right-4 {
    animation: slideIn 0.3s ease-out;
}

/* Responsive text truncation */
.truncate {
    max-width: 100%;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Hide scrollbar on mobile */
@media (max-width: 640px) {
    .overflow-y-auto::-webkit-scrollbar {
        width: 4px;
    }
}

/* Extra small devices */
@media (max-width: 480px) {
    .xs\:inline {
        display: inline !important;
    }
    .xs\:hidden {
        display: none !important;
    }
}
</style>