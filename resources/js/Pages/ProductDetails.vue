<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
    laravelVersion: {
        type: String,
        default: '',
    },
    phpVersion: {
        type: String,
        default: '',
    },
    product: {
        type: Object,
        required: true
    },
    relatedProducts: {
        type: Array,
        default: () => []
    },
    reviews: {
        type: Array,
        default: () => []
    },
    averageRating: {
        type: Number,
        default: 0
    },
    totalReviews: {
        type: Number,
        default: 0
    },
    hasUserReviewed: {
        type: Boolean,
        default: false
    },
    userReview: {
        type: Object,
        default: null
    },
    authUser: {
        type: Object,
        default: null
    }
});

// Cart and Wishlist state
const cartItems = ref([]);
const wishlistItems = ref([]);
const currentImageIndex = ref(0);

// Image Modal state
const imageModalOpen = ref(false);
const modalImage = ref('');

// Review state
const showReviewForm = ref(true);
const newReview = ref({
    rating: 0,
    comment: ''
});
const hoverRating = ref(0);
const isSubmitting = ref(false);
const reviewError = ref('');
const reviewSuccess = ref('');
const isLoggedIn = ref(false);
const hasUserReviewed = ref(props.hasUserReviewed || false);
const currentUserId = ref(null);
const currentUserName = ref('');

// Edit review state
const editingReview = ref(null);
const editReviewData = ref({
    rating: 0,
    comment: ''
});
const isEditing = ref(false);
const editHoverRating = ref(0);

// Toast notification
const toastMessage = ref('');
const toastType = ref('success');
const showToastFlag = ref(false);

// Show toast notification
const showToast = (message, type = 'success') => {
    toastMessage.value = message;
    toastType.value = type;
    showToastFlag.value = true;
    
    setTimeout(() => {
        showToastFlag.value = false;
    }, 3000);
};

// Helper function to get full image URL
const getImageUrl = (imagePath) => {
    if (!imagePath) return null;
    if (imagePath.startsWith('http') || imagePath.startsWith('/storage')) {
        return imagePath;
    }
    return `/storage/${imagePath}`;
};

// Get product main image
const getProductMainImage = (product) => {
    if (product.main_image) {
        return getImageUrl(product.main_image);
    }
    if (product.images && product.images.length > 0) {
        const mainImage = product.images.find(img => img.is_main === 1);
        if (mainImage) {
            return getImageUrl(mainImage.image_path);
        }
        return getImageUrl(product.images[0].image_path);
    }
    return 'https://via.placeholder.com/300x300?text=Product';
};

// Open image modal
const openImageModal = (imageUrl) => {
    modalImage.value = imageUrl;
    imageModalOpen.value = true;
    document.body.style.overflow = 'hidden';
};

// Close image modal
const closeImageModal = () => {
    imageModalOpen.value = false;
    document.body.style.overflow = '';
};

// Load data from localStorage
const loadStoredData = () => {
    const storedCart = localStorage.getItem('cart');
    const storedWishlist = localStorage.getItem('wishlist');
    if (storedCart) {
        try {
            cartItems.value = JSON.parse(storedCart);
            cartItems.value = cartItems.value.map(item => ({
                ...item,
                main_image: item.main_image ? getImageUrl(item.main_image) : 'https://via.placeholder.com/300x300?text=Product'
            }));
        } catch (e) {
            cartItems.value = [];
        }
    }
    if (storedWishlist) {
        try {
            wishlistItems.value = JSON.parse(storedWishlist);
            wishlistItems.value = wishlistItems.value.map(item => ({
                ...item,
                main_image: item.main_image ? getImageUrl(item.main_image) : 'https://via.placeholder.com/300x300?text=Product'
            }));
        } catch (e) {
            wishlistItems.value = [];
        }
    }
};

// Save data to localStorage
const saveCart = () => {
    localStorage.setItem('cart', JSON.stringify(cartItems.value));
};

const saveWishlist = () => {
    localStorage.setItem('wishlist', JSON.stringify(wishlistItems.value));
};

// Check if product is in cart
const isInCart = (productId) => {
    return cartItems.value.some(item => item.id === productId);
};

// Get cart item quantity
const getCartQuantity = (productId) => {
    const item = cartItems.value.find(item => item.id === productId);
    return item ? item.quantity : 0;
};

// Add to cart function
const addToCart = (product) => {
    const productImage = getProductMainImage(product);
    const existingItem = cartItems.value.find(item => item.id === product.id);
    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        cartItems.value.push({
            id: product.id,
            product_name: product.product_name,
            price: product.final_price || product.price,
            main_image: productImage,
            quantity: 1
        });
    }
    saveCart();
    window.dispatchEvent(new Event('storage'));
};

// Get cart count
const getCartCount = computed(() => {
    return cartItems.value.reduce((total, item) => total + item.quantity, 0);
});

// Wishlist functions
const addToWishlist = (product) => {
    const exists = wishlistItems.value.some(item => item.id === product.id);
    if (!exists) {
        const productImage = getProductMainImage(product);
        wishlistItems.value.push({
            id: product.id,
            product_name: product.product_name,
            price: product.final_price || product.price,
            main_image: productImage
        });
        saveWishlist();
        window.dispatchEvent(new Event('storage'));
    }
};

const getWishlistCount = computed(() => {
    return wishlistItems.value.length;
});

// Format price
const formatPrice = (price) => {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'BDT',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(price);
};

// Get all product images
const productImages = computed(() => {
    if (props.product.images && props.product.images.length > 0) {
        return props.product.images;
    }
    return [];
});

// Get current image
const currentImage = computed(() => {
    if (productImages.value.length > 0) {
        return getImageUrl(productImages.value[currentImageIndex.value].image_path);
    }
    return props.product.main_image || 'https://via.placeholder.com/600x600?text=Product Image';
});

// Get thumbnail images
const thumbnailImages = computed(() => {
    return productImages.value.map(img => getImageUrl(img.image_path));
});

// Change image
const changeImage = (index) => {
    currentImageIndex.value = index;
};

// View product details function
const viewDetails = (product) => {
    router.get(`/product/${product.id}`);
};

// Star ratings for reviews - Fix: Priority to hover, then selected rating
const getStarClass = (index, rating) => {
    const currentRating = hoverRating.value > 0 ? hoverRating.value : rating;
    return index <= currentRating ? 'text-yellow-400' : 'text-gray-400';
};

// Star ratings for edit reviews - Fix: Priority to hover, then selected rating
const getEditStarClass = (index, rating) => {
    const currentRating = editHoverRating.value > 0 ? editHoverRating.value : rating;
    return index <= currentRating ? 'text-yellow-400' : 'text-gray-400';
};

// Set rating
const setRating = (value) => {
    newReview.value.rating = value;
};

// Set edit rating
const setEditRating = (value) => {
    editReviewData.value.rating = value;
};

// Check if user is actually logged in (server-side session)
const checkUserStatus = () => {
    console.log('=== Checking User Status ===');
    
    if (props.authUser) {
        isLoggedIn.value = true;
        currentUserId.value = props.authUser.id;
        currentUserName.value = props.authUser.name;
        
        localStorage.setItem('user', JSON.stringify({
            id: props.authUser.id,
            name: props.authUser.name,
            email: props.authUser.email
        }));
        
        if (props.reviews && props.reviews.length > 0) {
            hasUserReviewed.value = props.reviews.some(review => 
                review.user_id === props.authUser.id
            );
        }
        console.log('✅ User logged in (server):', props.authUser);
        console.log('Has user reviewed?', hasUserReviewed.value);
        return;
    }
    
    const hasSession = document.cookie.includes('laravel_session');
    if (hasSession) {
        const localUserData = localStorage.getItem('user');
        if (localUserData) {
            try {
                const currentUser = JSON.parse(localUserData);
                isLoggedIn.value = true;
                currentUserId.value = currentUser.id;
                currentUserName.value = currentUser.name;
                
                if (props.reviews && props.reviews.length > 0) {
                    hasUserReviewed.value = props.reviews.some(review => 
                        review.user_id === currentUser.id
                    );
                }
                console.log('✅ User logged in (session + localStorage):', currentUser);
                console.log('Has user reviewed?', hasUserReviewed.value);
                return;
            } catch (e) {
                console.error('Error parsing user data:', e);
            }
        }
    }
    
    if (hasSession) {
        const localUserData = localStorage.getItem('user');
        if (localUserData) {
            try {
                const currentUser = JSON.parse(localUserData);
                isLoggedIn.value = true;
                currentUserId.value = currentUser.id;
                currentUserName.value = currentUser.name;
                
                if (props.reviews && props.reviews.length > 0) {
                    hasUserReviewed.value = props.reviews.some(review => 
                        review.user_id === currentUser.id
                    );
                }
                console.log('✅ User from localStorage (with session):', currentUser);
                console.log('Has user reviewed?', hasUserReviewed.value);
                return;
            } catch (e) {
                console.error('Error parsing user data:', e);
            }
        }
    }
    
    isLoggedIn.value = false;
    currentUserId.value = null;
    currentUserName.value = '';
    hasUserReviewed.value = false;
    
    if (localStorage.getItem('user')) {
        console.log('⚠️ Clearing stale localStorage user data');
        localStorage.removeItem('user');
    }
    
    console.log('❌ User is NOT logged in (no server session)');
};

// Check if review belongs to current user
const isReviewOwner = (review) => {
    if (!isLoggedIn.value || !currentUserId.value) {
        return false;
    }
    
    if (review.user_id === currentUserId.value) {
        return true;
    }
    
    if (review.user_name === currentUserName.value) {
        return true;
    }
    
    return false;
};

// Start editing review
const startEdit = (review) => {
    editingReview.value = review;
    editReviewData.value = {
        rating: review.rating,
        comment: review.comment
    };
    isEditing.value = true;
    reviewError.value = '';
    reviewSuccess.value = '';
};

// Cancel editing
const cancelEdit = () => {
    editingReview.value = null;
    editReviewData.value = {
        rating: 0,
        comment: ''
    };
    isEditing.value = false;
    editHoverRating.value = 0;
    reviewError.value = '';
};

// Update review
const updateReview = async () => {
    if (editReviewData.value.rating === 0) {
        reviewError.value = 'Please select a rating';
        return;
    }
    if (!editReviewData.value.comment.trim()) {
        reviewError.value = 'Please enter your review comment';
        return;
    }

    isSubmitting.value = true;
    reviewError.value = '';
    reviewSuccess.value = '';

    try {
        await router.put(`/review/${editingReview.value.id}`, {
            rating: editReviewData.value.rating,
            comment: editReviewData.value.comment
        }, {
            onSuccess: () => {
                isSubmitting.value = false;
                reviewSuccess.value = 'Review updated successfully!';
                showToast('✅ Review updated successfully!', 'success');
                reviewError.value = '';
                cancelEdit();
                
                router.reload({ 
                    only: ['reviews', 'averageRating', 'totalReviews']
                });
            },
            onError: (errors) => {
                reviewError.value = errors.message || 'Failed to update review. Please try again.';
                showToast('❌ ' + (errors.message || 'Failed to update review'), 'error');
                reviewSuccess.value = '';
                isSubmitting.value = false;
            }
        });
    } catch (error) {
        reviewError.value = 'Failed to update review. Please try again.';
        showToast('❌ Failed to update review', 'error');
        reviewSuccess.value = '';
        isSubmitting.value = false;
    }
};

// Submit review
const submitReview = async () => {
    if (!isLoggedIn.value) {
        reviewError.value = 'Please login to submit a review.';
        showToast('⚠️ Please login to submit a review', 'error');
        reviewSuccess.value = '';
        return;
    }

    if (hasUserReviewed.value) {
        reviewError.value = 'You have already reviewed this product.';
        showToast('⚠️ You have already reviewed this product', 'error');
        reviewSuccess.value = '';
        return;
    }

    if (newReview.value.rating === 0) {
        reviewError.value = 'Please select a rating';
        showToast('⚠️ Please select a rating', 'error');
        reviewSuccess.value = '';
        return;
    }
    if (!newReview.value.comment.trim()) {
        reviewError.value = 'Please enter your review comment';
        showToast('⚠️ Please enter your review comment', 'error');
        reviewSuccess.value = '';
        return;
    }

    isSubmitting.value = true;
    reviewError.value = '';
    reviewSuccess.value = '';

    try {
        await router.post(`/product/${props.product.id}/review`, {
            rating: newReview.value.rating,
            comment: newReview.value.comment
        }, {
            onSuccess: (page) => {
                newReview.value = { rating: 0, comment: '' };
                isSubmitting.value = false;
                reviewSuccess.value = 'Your review has been submitted successfully!';
                showToast('✅ Your review has been submitted successfully!', 'success');
                reviewError.value = '';
                hasUserReviewed.value = true;
                
                router.reload({ 
                    only: ['reviews', 'averageRating', 'totalReviews'],
                    onSuccess: () => {
                        setTimeout(() => {
                            const reviewsSection = document.querySelector('.mt-12');
                            if (reviewsSection) {
                                reviewsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            }
                        }, 300);
                    }
                });
            },
            onError: (errors) => {
                if (errors.message && errors.message.includes('already reviewed')) {
                    reviewError.value = 'You have already reviewed this product.';
                    showToast('⚠️ You have already reviewed this product', 'error');
                    hasUserReviewed.value = true;
                } else {
                    reviewError.value = errors.message || 'Failed to submit review. Please try again.';
                    showToast('❌ ' + (errors.message || 'Failed to submit review'), 'error');
                }
                reviewSuccess.value = '';
                isSubmitting.value = false;
            }
        });
    } catch (error) {
        reviewError.value = 'Failed to submit review. Please try again.';
        showToast('❌ Failed to submit review', 'error');
        reviewSuccess.value = '';
        isSubmitting.value = false;
    }
};

// Format date
const formatDate = (dateString) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
};

// Get initial for avatar
const getInitial = (name) => {
    if (!name) return 'U';
    return name.charAt(0).toUpperCase();
};

// Get random color for avatar
const getAvatarColor = (name) => {
    const colors = [
        '#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FFEAA7',
        '#DDA0DD', '#98D8C8', '#F7DC6F', '#BB8FCE', '#85C1E9'
    ];
    let hash = 0;
    for (let i = 0; i < name.length; i++) {
        hash = name.charCodeAt(i) + ((hash << 5) - hash);
    }
    return colors[Math.abs(hash) % colors.length];
};

// Handle storage changes
const handleStorageChange = () => {
    loadStoredData();
    checkUserStatus();
};

// Load data on mount
onMounted(() => {
    loadStoredData();
    checkUserStatus();
    window.addEventListener('storage', handleStorageChange);
    
    console.log('=== Component Mounted ===');
    console.log('isLoggedIn:', isLoggedIn.value);
    console.log('currentUserId:', currentUserId.value);
    console.log('currentUserName:', currentUserName.value);
    console.log('hasUserReviewed:', hasUserReviewed.value);
    console.log('authUser from props:', props.authUser);
    console.log('Has session cookie?', document.cookie.includes('laravel_session'));
    
    // Debug - check if brandInfo and categoryInfo are in props
    console.log('Product brandInfo:', props.product.brandInfo);
    console.log('Product brand name:', props.product.brandInfo?.name);
    console.log('Product categoryInfo:', props.product.categoryInfo);
    console.log('Product category name:', props.product.categoryInfo?.name);
    
    // Full product object for debugging
    console.log('Full product object:', props.product);
});

// Clean up event listener
onUnmounted(() => {
    window.removeEventListener('storage', handleStorageChange);
});
</script>

<template>
    <AppLayout 
        :can-login="canLogin" 
        :can-register="canRegister"
        :cart-count="getCartCount"
        :wishlist-count="getWishlistCount"
        :laravel-version="laravelVersion"
        :php-version="phpVersion"
        :products="[product, ...relatedProducts]"
    >
        <Head title="Product Details | SoftNiiq E-commerce" />

        <div class="bg-gray-50 dark:bg-gray-900 min-h-screen w-full">
            <div class="w-full px-3 sm:px-4 md:px-6 lg:px-8 xl:px-10 2xl:px-12 py-4 sm:py-6 md:py-8 lg:py-10">
                
                <!-- Product Details Card -->
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 sm:gap-8 p-4 sm:p-6 md:p-8 lg:p-10 xl:p-12">
                        
                        <!-- Product Image Section -->
                        <div class="space-y-3 sm:space-y-4">
                            <!-- Main Image -->
                            <div class="relative overflow-hidden bg-gray-100 dark:bg-gray-700 rounded-xl aspect-square cursor-pointer" @click="openImageModal(currentImage)">
                                <img 
                                    :src="currentImage"
                                    :alt="product.product_name"
                                    class="w-full h-full object-cover transition-transform duration-300 hover:scale-105"
                                >
                                <div class="absolute inset-0 bg-black/0 hover:bg-black/10 transition-all duration-300 flex items-center justify-center">
                                    <div class="opacity-0 hover:opacity-100 transition-all duration-300 bg-black/60 text-white px-4 py-2 rounded-lg text-sm">
                                        🔍 Click to enlarge
                                    </div>
                                </div>
                                <div v-if="product.discount_percent > 0" class="absolute top-3 sm:top-4 left-3 sm:left-4 bg-blue-500 text-white px-2 sm:px-3 py-1 sm:py-1.5 rounded-lg text-xs sm:text-sm font-bold">
                                    -{{ product.discount_percent }}% OFF
                                </div>
                                <button 
                                    @click.stop="addToWishlist(product)"
                                    class="absolute top-3 sm:top-4 right-3 sm:right-4 bg-white/90 dark:bg-gray-800/90 p-2 sm:p-3 rounded-full hover:bg-blue-500 hover:text-white transition-all duration-300"
                                    :class="{ 'bg-red-500 text-white shadow-lg shadow-red-500/30': wishlistItems.some(item => item.id === product.id) }"
                                >
                                    <svg class="w-5 h-5 sm:w-6 sm:h-6" :fill="wishlistItems.some(item => item.id === product.id) ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                    </svg>
                                </button>
                            </div>

                            <!-- Thumbnail Images -->
                            <div v-if="thumbnailImages.length > 1" class="flex gap-2 overflow-x-auto pb-2">
                                <div 
                                    v-for="(thumb, index) in thumbnailImages" 
                                    :key="index"
                                    @click="changeImage(index)"
                                    class="flex-shrink-0 w-16 h-16 sm:w-20 sm:h-20 rounded-lg overflow-hidden cursor-pointer border-2 transition-all duration-200 hover:opacity-80"
                                    :class="currentImageIndex === index ? 'border-blue-500' : 'border-transparent hover:border-gray-300'"
                                >
                                    <img 
                                        :src="thumb" 
                                        :alt="`Product image ${index + 1}`"
                                        class="w-full h-full object-cover"
                                        @click.stop="openImageModal(thumb)"
                                    >
                                </div>
                            </div>
                        </div>

                        <!-- Product Info -->
                        <div class="flex flex-col">
                            <!-- Brand -->
                            <div class="text-sm sm:text-base md:text-lg text-gray-500 dark:text-gray-400 mb-1 sm:mb-2">
                                <span class="font-extrabold text-gray-700 dark:text-gray-300">Brand:</span> 
                                <span class="font-bold text-gray-800 dark:text-gray-200">{{ product.brandInfo?.name || 'No Brand' }}</span>
                            </div>

                            <!-- Product Name -->
                            <h1 class="text-2xl sm:text-3xl md:text-4xl font-bold text-gray-900 dark:text-white mb-2 sm:mb-3 md:mb-4">
                                {{ product.product_name }}
                            </h1>

                            <!-- Category -->
                            <div class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mb-2 sm:mb-3 md:mb-4">
                                <span class="font-medium">Category:</span> 
                                {{ product.categoryInfo?.name || 'General' }}
                            </div>

                            <!-- Price -->
                            <div class="flex items-center gap-2 sm:gap-3 mb-3 sm:mb-4">
                                <span class="text-2xl sm:text-3xl md:text-4xl font-bold text-blue-600 dark:text-blue-400">
                                    {{ formatPrice(product.final_price || product.price) }}
                                </span>
                                <span v-if="product.discount_percent > 0" class="text-base sm:text-lg md:text-xl text-gray-500 line-through">
                                    {{ formatPrice(product.price) }}
                                </span>
                            </div>

                            <!-- Stock Status -->
                            <div class="mb-3 sm:mb-4">
                                <div v-if="product.stock_quantity > 0" class="inline-flex items-center gap-1 sm:gap-2 px-2 sm:px-3 py-0.5 sm:py-1 bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 rounded-full text-xs sm:text-sm">
                                    <span class="w-1.5 h-1.5 sm:w-2 sm:h-2 bg-green-500 rounded-full"></span>
                                    In Stock ({{ product.stock_quantity }} units available)
                                </div>
                                <div v-else class="inline-flex items-center gap-1 sm:gap-2 px-2 sm:px-3 py-0.5 sm:py-1 bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 rounded-full text-xs sm:text-sm">
                                    <span class="w-1.5 h-1.5 sm:w-2 sm:h-2 bg-red-500 rounded-full"></span>
                                    Out of Stock
                                </div>
                            </div>

                            <!-- Stock Progress Bar -->
                            <div class="mb-3 sm:mb-4 p-2 sm:p-3 bg-gray-100 dark:bg-gray-700 rounded-lg">
                                <div class="flex items-center justify-between text-xs sm:text-sm mb-1">
                                    <span class="text-gray-600 dark:text-gray-400">Available Stock</span>
                                    <span class="font-bold text-blue-600 dark:text-blue-400">{{ product.stock_quantity || 0 }} units</span>
                                </div>
                                <div class="w-full bg-gray-200 dark:bg-gray-600 rounded-full h-1.5 sm:h-2">
                                    <div 
                                        class="bg-gradient-to-r from-blue-500 to-blue-600 h-1.5 sm:h-2 rounded-full transition-all duration-500"
                                        :style="{ width: Math.min((product.stock_quantity / 200) * 100, 100) + '%' }"
                                    ></div>
                                </div>
                            </div>

                            <!-- Description -->
                            <div class="mb-4 sm:mb-5 md:mb-6">
                                <h3 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-white mb-1 sm:mb-2">Description</h3>
                                <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400 leading-relaxed">
                                    {{ product.long_description || product.short_description || 'No description available for this product.' }}
                                </p>
                            </div>

                            <!-- Variants -->
                            <div v-if="product.variants && product.variants.length > 0" class="mb-4 sm:mb-5 md:mb-6">
                                <h3 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-white mb-1 sm:mb-2">Available Variants</h3>
                                <div class="flex flex-wrap gap-1.5 sm:gap-2">
                                    <span v-for="variant in product.variants" :key="variant.id" 
                                        class="px-2 sm:px-3 py-1 sm:py-1.5 bg-gray-100 dark:bg-gray-700 rounded-lg text-xs sm:text-sm text-gray-700 dark:text-gray-300">
                                        {{ variant.color || variant.size || 'Variant' }}
                                    </span>
                                </div>
                            </div>

                            <!-- Product Specifications -->
                            <div class="mb-4 sm:mb-5 md:mb-6 grid grid-cols-2 gap-2 sm:gap-3 md:gap-4">
                                <div v-if="product.color" class="p-2 sm:p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                    <span class="text-xs text-gray-500 dark:text-gray-400">Color</span>
                                    <p class="font-medium text-gray-900 dark:text-white text-sm sm:text-base">{{ product.color }}</p>
                                </div>
                                <div v-if="product.size" class="p-2 sm:p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                    <span class="text-xs text-gray-500 dark:text-gray-400">Size</span>
                                    <p class="font-medium text-gray-900 dark:text-white text-sm sm:text-base">{{ product.size }}</p>
                                </div>
                                <div v-if="product.barcode" class="p-2 sm:p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                    <span class="text-xs text-gray-500 dark:text-gray-400">Barcode</span>
                                    <p class="font-medium text-gray-900 dark:text-white text-sm sm:text-base">{{ product.barcode }}</p>
                                </div>
                                <div v-if="product.return_policy" class="p-2 sm:p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                    <span class="text-xs text-gray-500 dark:text-gray-400">Return Policy</span>
                                    <p class="font-medium text-gray-900 dark:text-white text-sm sm:text-base">{{ product.return_policy }}</p>
                                </div>
                            </div>

                            <!-- Add to Cart Button -->
                            <button 
                                v-if="!isInCart(product.id)"
                                @click="addToCart(product)"
                                :disabled="product.stock_quantity === 0"
                                class="w-full bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-700 hover:to-blue-600 text-white font-semibold py-2.5 sm:py-3 rounded-xl transition-all duration-300 transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-base sm:text-lg"
                            >
                                Add to Cart
                            </button>
                            <button 
                                v-else
                                @click="addToCart(product)"
                                :disabled="product.stock_quantity === 0"
                                class="w-full bg-gradient-to-r from-green-600 to-green-500 hover:from-green-700 hover:to-green-600 text-white font-semibold py-2.5 sm:py-3 rounded-xl transition-all duration-300 transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none flex items-center justify-center gap-2 sm:gap-3 text-base sm:text-lg"
                            >
                                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                Added to Cart ({{ getCartQuantity(product.id) }})
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Reviews Section -->
                <div class="mt-8 sm:mt-10 md:mt-12 bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden p-4 sm:p-6 md:p-8 lg:p-10 xl:p-12">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-6 sm:mb-8">
                        <div>
                            <h2 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white">Customer Reviews</h2>
                            <div class="flex items-center gap-2 sm:gap-3 mt-1 sm:mt-2">
                                <div class="flex items-center gap-0.5 sm:gap-1">
                                    <svg v-for="i in 5" :key="i" class="w-4 h-4 sm:w-5 sm:h-5" :class="i <= Math.round(averageRating) ? 'text-yellow-400' : 'text-gray-400'" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                    </svg>
                                </div>
                                <span class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white">{{ averageRating.toFixed(1) }}</span>
                                <span class="text-sm sm:text-base text-gray-500 dark:text-gray-400">({{ totalReviews }} reviews)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Review Form -->
                    <div class="mb-6 sm:mb-8 p-4 sm:p-5 md:p-6 bg-gray-50 dark:bg-gray-700/50 rounded-xl">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-white mb-3 sm:mb-4">Write Your Review</h3>
                        
                        <div v-if="!isLoggedIn" class="mb-3 sm:mb-4 p-3 sm:p-4 bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-lg text-xs sm:text-sm">
                            Please <a :href="route('login')" class="font-semibold underline hover:text-blue-800 dark:hover:text-blue-300">login</a> to submit a review.
                        </div>

                        <div v-else-if="hasUserReviewed" class="mb-3 sm:mb-4 p-3 sm:p-4 bg-yellow-50 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400 rounded-lg text-xs sm:text-sm">
                            You have already reviewed this product.
                        </div>
                        
                        <div v-if="reviewSuccess" class="mb-3 sm:mb-4 p-2 sm:p-3 bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 rounded-lg text-xs sm:text-sm">
                            {{ reviewSuccess }}
                        </div>

                        <div v-if="reviewError" class="mb-3 sm:mb-4 p-2 sm:p-3 bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 rounded-lg text-xs sm:text-sm">
                            {{ reviewError }}
                        </div>

                        <form v-if="isLoggedIn && !hasUserReviewed" @submit.prevent="submitReview" class="space-y-3 sm:space-y-4">
                            <div>
                                <label class="block text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 mb-1 sm:mb-2">Rating</label>
                                <div class="flex items-center gap-0.5 sm:gap-1">
                                    <button 
                                        v-for="i in 5" 
                                        :key="i"
                                        type="button"
                                        @mouseenter="hoverRating = i"
                                        @mouseleave="hoverRating = 0"
                                        @click="setRating(i)"
                                        class="focus:outline-none transition-colors duration-150"
                                        :disabled="isSubmitting"
                                    >
                                        <svg class="w-6 h-6 sm:w-7 sm:h-7 md:w-8 md:h-8" :class="getStarClass(i, newReview.rating)" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                        </svg>
                                    </button>
                                    <span class="ml-1 sm:ml-2 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                                        {{ newReview.rating > 0 ? `${newReview.rating} stars` : 'Select rating' }}
                                    </span>
                                </div>
                            </div>

                            <div>
                                <label for="review-comment" class="block text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 mb-1 sm:mb-2">Review</label>
                                <textarea 
                                    id="review-comment"
                                    v-model="newReview.comment"
                                    rows="3 sm:rows-4"
                                    placeholder="Share your experience with this product..."
                                    class="w-full px-3 sm:px-4 py-2 sm:py-2.5 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                    required
                                    :disabled="isSubmitting"
                                ></textarea>
                            </div>

                            <button 
                                type="submit"
                                :disabled="isSubmitting"
                                class="px-4 sm:px-6 py-2 sm:py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition-all duration-300 transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-sm sm:text-base"
                            >
                                {{ isSubmitting ? 'Submitting...' : 'Submit Review' }}
                            </button>
                        </form>
                    </div>

                    <!-- Reviews List -->
                    <div v-if="reviews && reviews.length > 0" class="space-y-4 sm:space-y-5 md:space-y-6">
                        <div v-for="review in reviews" :key="review.id" class="border-b border-gray-200 dark:border-gray-700 pb-4 sm:pb-5 md:pb-6 last:border-0">
                            <div class="flex items-start gap-3 sm:gap-4">
                                <div 
                                    class="w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10 rounded-full flex items-center justify-center text-white font-bold text-xs sm:text-sm flex-shrink-0"
                                    :style="{ backgroundColor: getAvatarColor(review.user_name || review.user?.name || 'User') }"
                                >
                                    {{ getInitial(review.user_name || review.user?.name || 'User') }}
                                </div>
                                
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 sm:gap-2 mb-1">
                                        <div>
                                            <h4 class="font-semibold text-gray-900 dark:text-white text-sm sm:text-base">
                                                {{ review.user_name || review.user?.name || 'Anonymous' }}
                                                <span v-if="isReviewOwner(review)" class="ml-1 sm:ml-2 text-xs bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 px-1.5 sm:px-2 py-0.5 rounded-full">You</span>
                                            </h4>
                                            <div class="flex items-center gap-0.5 sm:gap-1 mt-0.5 sm:mt-1">
                                                <!-- Star ratings with gold color for selected, silver for unselected -->
                                                <svg v-for="i in 5" :key="i" class="w-3.5 h-3.5 sm:w-4 sm:h-4" :class="i <= review.rating ? 'text-yellow-400' : 'text-gray-400'" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                </svg>
                                                <span class="ml-0.5 sm:ml-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400">({{ review.rating }})</span>
                                            </div>
                                        </div>
                                        <span class="text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                                            {{ formatDate(review.created_at) }}
                                        </span>
                                    </div>

                                    <div v-if="editingReview && editingReview.id === review.id">
                                        <div class="mt-2 space-y-2 sm:space-y-3">
                                            <div>
                                                <label class="block text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Rating</label>
                                                <div class="flex items-center gap-0.5 sm:gap-1">
                                                    <button 
                                                        v-for="i in 5" 
                                                        :key="i"
                                                        type="button"
                                                        @mouseenter="editHoverRating = i"
                                                        @mouseleave="editHoverRating = 0"
                                                        @click="setEditRating(i)"
                                                        class="focus:outline-none transition-colors duration-150"
                                                        :disabled="isSubmitting"
                                                    >
                                                        <svg class="w-5 h-5 sm:w-6 sm:h-6" :class="getEditStarClass(i, editReviewData.rating)" fill="currentColor" viewBox="0 0 20 20">
                                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                        </svg>
                                                    </button>
                                                    <span class="ml-1 sm:ml-2 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                                                        {{ editReviewData.rating > 0 ? `${editReviewData.rating} stars` : 'Select rating' }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div>
                                                <textarea 
                                                    v-model="editReviewData.comment"
                                                    rows="2 sm:rows-3"
                                                    class="w-full px-2 sm:px-3 py-1.5 sm:py-2 text-sm sm:text-base border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                                    :disabled="isSubmitting"
                                                ></textarea>
                                            </div>
                                            <div class="flex gap-2">
                                                <button 
                                                    @click="updateReview"
                                                    :disabled="isSubmitting"
                                                    class="px-3 sm:px-4 py-1 sm:py-1.5 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed text-xs sm:text-sm"
                                                >
                                                    {{ isSubmitting ? 'Updating...' : 'Update' }}
                                                </button>
                                                <button 
                                                    @click="cancelEdit"
                                                    :disabled="isSubmitting"
                                                    class="px-3 sm:px-4 py-1 sm:py-1.5 bg-gray-600 hover:bg-gray-700 text-white font-semibold rounded-lg transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed text-xs sm:text-sm"
                                                >
                                                    Cancel
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <p v-else class="text-sm sm:text-base text-gray-600 dark:text-gray-400 leading-relaxed">
                                        {{ review.comment }}
                                    </p>

                                    <div v-if="isReviewOwner(review) && !(editingReview && editingReview.id === review.id)" class="mt-2 sm:mt-3">
                                        <button 
                                            @click="startEdit(review)"
                                            class="inline-flex items-center gap-1 text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 text-xs sm:text-sm font-medium transition-colors"
                                        >
                                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                            Edit Review
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="text-center py-6 sm:py-8">
                        <svg class="w-12 h-12 sm:w-16 sm:h-16 mx-auto text-gray-300 dark:text-gray-600 mb-3 sm:mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                        <h3 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-white mb-1 sm:mb-2">No Reviews Yet</h3>
                        <p class="text-sm sm:text-base text-gray-500 dark:text-gray-400">Be the first to review this product!</p>
                    </div>
                </div>

                <!-- Related Products Section - Show all products from same category -->
                <div v-if="relatedProducts && relatedProducts.length > 0" class="mt-8 sm:mt-10 md:mt-12">
                    <h2 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white mb-4 sm:mb-6">Related Products</h2>
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-3 sm:gap-4 md:gap-5 lg:gap-6">
                        <div 
                            v-for="relatedProduct in relatedProducts" 
                            :key="relatedProduct.id"
                            class="group bg-white dark:bg-gray-800 rounded-xl shadow-md hover:shadow-2xl transition-all duration-300 overflow-hidden hover:-translate-y-1 flex flex-col"
                        >
                            <div class="relative overflow-hidden bg-gray-100 dark:bg-gray-700 aspect-square flex-shrink-0 cursor-pointer" @click="viewDetails(relatedProduct)">
                                <img 
                                    :src="getProductMainImage(relatedProduct)" 
                                    :alt="relatedProduct.product_name"
                                    class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                                >
                                <div v-if="relatedProduct.discount_percent > 0" class="absolute top-2 left-2 bg-blue-500 text-white px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-md text-[10px] sm:text-xs font-bold">
                                    -{{ relatedProduct.discount_percent }}%
                                </div>
                                <div v-if="isInCart(relatedProduct.id)" class="absolute top-2 left-2 bg-green-500 text-white px-1.5 sm:px-2 py-0.5 sm:py-1 rounded-md text-[10px] sm:text-xs font-bold flex items-center gap-0.5 sm:gap-1">
                                    <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    Cart ({{ getCartQuantity(relatedProduct.id) }})
                                </div>
                                <button 
                                    @click.stop="addToWishlist(relatedProduct)"
                                    class="absolute top-2 right-2 bg-white/90 dark:bg-gray-800/90 p-1.5 rounded-full opacity-0 group-hover:opacity-100 transition-all duration-300 hover:bg-blue-500 hover:text-white"
                                    :class="{ 'opacity-100 bg-red-500 text-white shadow-lg shadow-red-500/30': wishlistItems.some(item => item.id === relatedProduct.id) }"
                                >
                                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" :fill="wishlistItems.some(item => item.id === relatedProduct.id) ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                    </svg>
                                </button>
                            </div>
                            
                            <div class="p-2.5 sm:p-3 flex flex-col flex-grow">
                                <div class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 mb-0.5 truncate">
                                    {{ relatedProduct.brandInfo?.name || 'General' }}
                                </div>
                                
                                <h3 class="font-semibold text-gray-900 dark:text-white text-xs sm:text-sm mb-1 line-clamp-2 min-h-[2.5rem] cursor-pointer hover:text-blue-600 transition-colors" @click="viewDetails(relatedProduct)">
                                    {{ relatedProduct.product_name }}
                                </h3>
                                
                                <div class="flex items-center justify-between mb-1.5 sm:mb-2">
                                    <div>
                                        <span class="text-sm sm:text-base font-bold text-blue-600 dark:text-blue-400">
                                            {{ formatPrice(relatedProduct.final_price || relatedProduct.price) }}
                                        </span>
                                        <span v-if="relatedProduct.discount_percent > 0" class="text-[10px] sm:text-xs text-gray-500 line-through ml-0.5 sm:ml-1">
                                            {{ formatPrice(relatedProduct.price) }}
                                        </span>
                                    </div>
                                    <div v-if="relatedProduct.stock_quantity > 0" class="text-[10px] sm:text-xs text-green-600 dark:text-green-400 whitespace-nowrap">
                                        In Stock
                                    </div>
                                    <div v-else class="text-[10px] sm:text-xs text-red-600 dark:text-red-400 whitespace-nowrap">
                                        Out of Stock
                                    </div>
                                </div>
                                
                                <div class="flex gap-1.5 sm:gap-2 mt-auto">
                                    <button 
                                        v-if="!isInCart(relatedProduct.id)"
                                        @click="addToCart(relatedProduct)"
                                        :disabled="relatedProduct.stock_quantity === 0"
                                        class="flex-1 bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-700 hover:to-blue-600 text-white font-medium py-1 sm:py-1.5 rounded-lg transition-all duration-300 transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-[10px] sm:text-xs whitespace-nowrap"
                                    >
                                        Add to Cart
                                    </button>
                                    <button 
                                        v-else
                                        @click="addToCart(relatedProduct)"
                                        :disabled="relatedProduct.stock_quantity === 0"
                                        class="flex-1 bg-gradient-to-r from-green-600 to-green-500 hover:from-green-700 hover:to-green-600 text-white font-medium py-1 sm:py-1.5 rounded-lg transition-all duration-300 transform hover:scale-105 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none flex items-center justify-center gap-0.5 sm:gap-1 text-[10px] sm:text-xs whitespace-nowrap"
                                    >
                                        <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                        Added ({{ getCartQuantity(relatedProduct.id) }})
                                    </button>
                                    
                                    <button 
                                        @click="viewDetails(relatedProduct)"
                                        class="px-2 sm:px-3 bg-gray-600 hover:bg-gray-700 text-white font-medium py-1 sm:py-1.5 rounded-lg transition-all duration-300 transform hover:scale-105 text-[10px] sm:text-xs whitespace-nowrap"
                                    >
                                        View
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Image Modal -->
        <div v-if="imageModalOpen" @click="closeImageModal" class="fixed inset-0 bg-black/90 backdrop-blur-md z-50 flex items-center justify-center p-4 transition-opacity duration-300">
            <div @click.stop class="relative max-w-4xl w-full max-h-[90vh]">
                <button 
                    @click="closeImageModal"
                    class="absolute -top-12 right-0 text-white hover:text-gray-300 transition-colors duration-200 text-3xl font-light"
                >
                    ✕
                </button>
                <div class="bg-white dark:bg-gray-800 rounded-2xl overflow-hidden shadow-2xl">
                    <img 
                        :src="modalImage" 
                        alt="Product Image"
                        class="w-full h-auto max-h-[80vh] object-contain"
                    >
                </div>
                <button 
                    @click="closeImageModal"
                    class="absolute -bottom-12 left-1/2 transform -translate-x-1/2 text-white bg-white/10 hover:bg-white/20 px-6 py-2 rounded-full transition-all duration-200 text-sm"
                >
                    Close ✕
                </button>
            </div>
        </div>

        <!-- Toast Notification -->
        <div 
            v-if="showToastFlag"
            class="fixed bottom-4 right-4 z-[9999] animate-slideUp"
            :class="{
                'bg-gradient-to-r from-emerald-500 to-emerald-600': toastType === 'success',
                'bg-gradient-to-r from-red-500 to-red-600': toastType === 'error',
                'bg-gradient-to-r from-blue-500 to-blue-600': toastType === 'info'
            }"
        >
            <div class="flex items-center gap-3 px-4 py-3 rounded-xl shadow-2xl text-white max-w-sm border border-white/10">
                <div class="flex-shrink-0">
                    <svg v-if="toastType === 'success'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <svg v-else-if="toastType === 'error'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="text-sm font-medium flex-1">{{ toastMessage }}</span>
                <button @click="showToastFlag = false" class="text-white/70 hover:text-white transition-colors flex-shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Smooth animations */
.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    transition-duration: 300ms;
}

.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Silver/Gray color for unselected stars */
.text-gray-400 {
    color: #9CA3AF !important;
}

/* Modal backdrop blur */
.backdrop-blur-md {
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
}

/* Image zoom on hover */
.group:hover .group-hover\:scale-105 {
    transform: scale(1.05);
}

/* Toast animation */
@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(20px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.animate-slideUp {
    animation: slideUp 0.3s ease-out forwards;
}
</style>