<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { Link, Head, usePage } from '@inertiajs/vue3'
import axios from 'axios'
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

// Modal state
const showModal = ref(false)
const isEditMode = ref(false)
const editingProductId = ref(null)

const previews = ref([])
const imageFiles = ref([])
const existingImages = ref([])
const deletedImages = ref([])
const isLoading = ref(false)
const toastMessage = ref('')
const toastType = ref('success')
const showToast = ref(false)

// Categories data
const categories = ref([])
const selectedCategoryPath = ref([])
const categoryLevels = ref([])

// Brands data
const brands = ref([])
const brandSearchTerm = ref('')
const filteredBrands = ref([])
const showBrandDropdown = ref(false)
const selectedBrand = ref(null)

// Search functionality for categories
const searchTerms = ref({})
const filteredCategories = ref({})
const showDropdown = ref({})

// Products data for listing
const products = ref([])
const searchTerm = ref('')
const selectedCategoryFilter = ref('')
const selectedBrandFilter = ref('')
const minPrice = ref('')
const maxPrice = ref('')
const itemsPerPage = ref(10)
const currentPage = ref(1)
const deletingProductId = ref(null)
const lowStockFilter = ref('all') // 'all', 'low', 'out', 'in'

// Debounce timer
let searchTimeout = null

// Low stock threshold - can be configured
const LOW_STOCK_THRESHOLD = 10

const form = ref({
    product_name: '',
    category: '',
    price: '',
    discount_percent: '',
    short_description: '',
    long_description: '',
    stock_quantity: '',
    brand: '',
    color: '',
    size: '',
    return_policy: '',
    barcode: ''
})

// Variants array
const variants = ref([
    {
        id: 1,
        color: '',
        size: '',
        stock_quantity: '',
        price: '',
        sku: ''
    }
])

let nextVariantId = 2

// Filter and paginate products
const filteredProducts = computed(() => {
    let filtered = products.value

    // Apply low stock filter
    if (lowStockFilter.value === 'low') {
        filtered = filtered.filter(p => p.stock_quantity > 0 && p.stock_quantity <= LOW_STOCK_THRESHOLD)
    } else if (lowStockFilter.value === 'out') {
        filtered = filtered.filter(p => p.stock_quantity === 0 || p.stock_quantity === '0')
    } else if (lowStockFilter.value === 'in') {
        filtered = filtered.filter(p => p.stock_quantity > 0)
    }

    return filtered
})

const paginatedProducts = computed(() => {
    const start = (currentPage.value - 1) * itemsPerPage.value
    const end = start + itemsPerPage.value
    return filteredProducts.value.slice(start, end)
})

const totalPages = computed(() => {
    return Math.ceil(filteredProducts.value.length / itemsPerPage.value)
})

// Calculate final price after discount
const finalPrice = computed(() => {
    if (!form.value.price || !form.value.discount_percent) {
        return form.value.price || 0
    }
    const discount = (form.value.price * form.value.discount_percent) / 100
    return (form.value.price - discount).toFixed(2)
})

// Low stock statistics
const lowStockStats = computed(() => {
    const total = products.value.length
    const outOfStock = products.value.filter(p => p.stock_quantity === 0 || p.stock_quantity === '0').length
    const lowStock = products.value.filter(p => p.stock_quantity > 0 && p.stock_quantity <= LOW_STOCK_THRESHOLD).length
    const inStock = total - outOfStock

    return {
        total,
        outOfStock,
        lowStock,
        inStock
    }
})

// Fetch all products with backend filters
const fetchProducts = async () => {
    try {
        const params = new URLSearchParams()

        if (searchTerm.value) params.append('search', searchTerm.value)
        if (selectedCategoryFilter.value) params.append('category', selectedCategoryFilter.value)
        if (selectedBrandFilter.value) params.append('brand', selectedBrandFilter.value)
        if (minPrice.value) params.append('min_price', minPrice.value)
        if (maxPrice.value) params.append('max_price', maxPrice.value)

        const response = await axios.get(`/get-products?${params.toString()}`)
        if (response.data.success) {
            products.value = response.data.products
            currentPage.value = 1
        }
    } catch (error) {
        console.error('Error fetching products:', error)
        showToastMessage('Failed to load products', 'error')
    }
}

// Handle filter changes with debounce
const handleFilterChange = () => {
    if (searchTimeout) clearTimeout(searchTimeout)
    searchTimeout = setTimeout(() => {
        fetchProducts()
    }, 500)
}

// Watch for filter changes
watch([searchTerm, selectedCategoryFilter, selectedBrandFilter, minPrice, maxPrice], () => {
    handleFilterChange()
})

// Reset filters
const resetFilters = () => {
    searchTerm.value = ''
    selectedCategoryFilter.value = ''
    selectedBrandFilter.value = ''
    minPrice.value = ''
    maxPrice.value = ''
    lowStockFilter.value = 'all'
    fetchProducts()
}

// Fetch all categories
const fetchAllCategories = async () => {
    try {
        const response = await axios.get('/get-all-categories')
        if (response.data.success) {
            categories.value = response.data.categories
            categoryLevels.value[0] = categories.value.filter(cat => cat.parent_id === null)

            categoryLevels.value.forEach((_, index) => {
                searchTerms.value[index] = ''
                filteredCategories.value[index] = [...categoryLevels.value[index]]
                showDropdown.value[index] = false
            })
        }
    } catch (error) {
        console.error('Error fetching categories:', error)
        showToastMessage('Failed to load categories', 'error')
    }
}

// Fetch all brands
const fetchAllBrands = async () => {
    try {
        const response = await axios.get('/get-all-brands')
        if (response.data.success) {
            brands.value = response.data.brands
            filteredBrands.value = [...brands.value]
        }
    } catch (error) {
        console.error('Error fetching brands:', error)
        showToastMessage('Failed to load brands', 'error')
    }
}

// Filter brands based on search term
const filterBrands = () => {
    const searchTerm = brandSearchTerm.value.toLowerCase()
    if (!searchTerm) {
        filteredBrands.value = [...brands.value]
    } else {
        filteredBrands.value = brands.value.filter(brand =>
            brand.name.toLowerCase().includes(searchTerm)
        )
    }
    showBrandDropdown.value = true
}

// Handle brand search input
const onBrandSearchInput = (event) => {
    brandSearchTerm.value = event.target.value
    filterBrands()
}

// Select brand from filtered list
const selectBrand = (brand) => {
    selectedBrand.value = brand
    form.value.brand = brand.id
    brandSearchTerm.value = brand.name
    showBrandDropdown.value = false
}

// Clear brand selection
const clearBrandSelection = () => {
    selectedBrand.value = null
    form.value.brand = ''
    brandSearchTerm.value = ''
    filteredBrands.value = [...brands.value]
}

// Get children categories
const getChildrenCategories = (parentId) => {
    return categories.value.filter(cat => cat.parent_id === parentId)
}

// Handle category selection
const onCategorySelect = (level, categoryId, categoryName) => {
    selectedCategoryPath.value = selectedCategoryPath.value.slice(0, level)
    selectedCategoryPath.value[level] = categoryId

    for (let i = level + 1; i < categoryLevels.value.length; i++) {
        categoryLevels.value[i] = []
        searchTerms.value[i] = ''
        filteredCategories.value[i] = []
        showDropdown.value[i] = false
    }

    const children = getChildrenCategories(categoryId)

    if (children.length > 0) {
        categoryLevels.value[level + 1] = children
        searchTerms.value[level + 1] = ''
        filteredCategories.value[level + 1] = [...children]
        showDropdown.value[level + 1] = false
    }

    form.value.category = selectedCategoryPath.value[selectedCategoryPath.value.length - 1]

    searchTerms.value[level] = categoryName
    showDropdown.value[level] = false
}

// Remove category level
const removeCategoryLevel = (level) => {
    selectedCategoryPath.value = selectedCategoryPath.value.slice(0, level)
    categoryLevels.value[level + 1] = []
    if (level === 0) {
        form.value.category = ''
        searchTerms.value[0] = ''
        filteredCategories.value[0] = [...categoryLevels.value[0]]
    } else {
        form.value.category = selectedCategoryPath.value[selectedCategoryPath.value.length - 1]
        searchTerms.value[level] = ''
    }
    showDropdown.value[level] = false
}

// Get category name by ID
const getCategoryName = (categoryId) => {
    const category = categories.value.find(cat => cat.id === parseInt(categoryId))
    return category ? category.name : 'Category'
}

// Get brand name by ID
const getBrandName = (brandId) => {
    const brand = brands.value.find(b => b.id === parseInt(brandId))
    return brand ? brand.name : 'Brand'
}

// Filter categories based on search term
const filterCategoriesByLevel = (level) => {
    const searchTerm = searchTerms.value[level]?.toLowerCase() || ''
    if (!searchTerm) {
        filteredCategories.value[level] = [...categoryLevels.value[level]]
    } else {
        filteredCategories.value[level] = categoryLevels.value[level].filter(cat =>
            cat.name.toLowerCase().includes(searchTerm)
        )
    }
    showDropdown.value[level] = true
}

// Handle search input
const onSearchInput = (level, event) => {
    searchTerms.value[level] = event.target.value
    filterCategoriesByLevel(level)
}

// Select category from filtered list
const selectFilteredCategory = (level, category) => {
    onCategorySelect(level, category.id, category.name)
}

// Get full category path
const getFullCategoryPath = () => {
    if (selectedCategoryPath.value.length === 0) return ''
    const names = selectedCategoryPath.value.map(id => getCategoryName(id))
    return names.join(' → ')
}

// Open modal for add
const openModal = () => {
    isEditMode.value = false
    editingProductId.value = null
    showModal.value = true
    document.body.style.overflow = 'hidden'
    fetchAllCategories()
    fetchAllBrands()
}

// Edit product
const editProduct = async (product) => {
    isEditMode.value = true
    editingProductId.value = product.id
    showModal.value = true
    document.body.style.overflow = 'hidden'

    await fetchAllCategories()
    await fetchAllBrands()

    // Fill form with product data
    form.value.product_name = product.product_name
    form.value.price = product.price
    form.value.discount_percent = product.discount_percent
    form.value.short_description = product.short_description || ''
    form.value.long_description = product.long_description || ''
    form.value.stock_quantity = product.stock_quantity
    form.value.return_policy = product.return_policy || ''
    form.value.barcode = product.barcode || ''
    form.value.color = product.color || ''
    form.value.size = product.size || ''

    // Set brand
    if (product.brand) {
        const brand = brands.value.find(b => b.id == product.brand)
        if (brand) {
            selectBrand(brand)
        }
    }

    // Set category
    if (product.category) {
        await setCategoryPath(product.category)
    }

    // Load existing images
    if (product.images && product.images.length > 0) {
        existingImages.value = product.images.map(img => ({
            id: img.id,
            path: `/storage/${img.image_path}`,
            is_main: img.is_main
        }))
    }

    // Load variants
    if (product.variants && product.variants.length > 0) {
        variants.value = product.variants.map((v, index) => ({
            id: index + 1,
            color: v.color || '',
            size: v.size || '',
            stock_quantity: v.stock_quantity || '',
            price: v.price || '',
            sku: v.sku || ''
        }))
        nextVariantId = variants.value.length + 1
    } else {
        resetVariants()
    }
}

// Set category path for editing
const setCategoryPath = async (categoryId) => {
    const buildPath = (catId, path = []) => {
        const category = categories.value.find(c => c.id == catId)
        if (category) {
            path.unshift(category.id)
            if (category.parent_id) {
                buildPath(category.parent_id, path)
            }
        }
        return path
    }

    const path = buildPath(categoryId)
    selectedCategoryPath.value = path

    // Rebuild category levels
    categoryLevels.value = []
    for (let i = 0; i < path.length; i++) {
        if (i === 0) {
            categoryLevels.value[i] = categories.value.filter(cat => cat.parent_id === null)
        } else {
            categoryLevels.value[i] = getChildrenCategories(path[i - 1])
        }

        const category = categories.value.find(c => c.id == path[i])
        if (category) {
            searchTerms.value[i] = category.name
        }

        filteredCategories.value[i] = [...(categoryLevels.value[i] || [])]
    }

    form.value.category = path[path.length - 1]
}

// Close modal
const closeModal = () => {
    if (isLoading.value) return
    showModal.value = false
    document.body.style.overflow = ''
    resetForm()
}

// Show toast notification
const showToastMessage = (message, type = 'success') => {
    toastMessage.value = message
    toastType.value = type
    showToast.value = true

    // Auto hide after 4 seconds
    setTimeout(() => {
        showToast.value = false
    }, 4000)
}

// Compress image with quality preservation
const compressImage = async (file) => {
    return new Promise((resolve) => {
        const reader = new FileReader();
        reader.readAsDataURL(file);
        reader.onload = (event) => {
            const img = new Image();
            img.src = event.target.result;
            img.onload = () => {
                const canvas = document.createElement('canvas');
                let width = img.width;
                let height = img.height;
                const MAX_WIDTH = 800;
                const MAX_HEIGHT = 800;
                
                // Only resize if image is larger than max dimensions
                if (width > MAX_WIDTH || height > MAX_HEIGHT) {
                    if (width > height) {
                        height = Math.round(height * MAX_WIDTH / width);
                        width = MAX_WIDTH;
                    } else {
                        width = Math.round(width * MAX_HEIGHT / height);
                        height = MAX_HEIGHT;
                    }
                }
                
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                
                // High quality rendering
                ctx.imageSmoothingEnabled = true;
                ctx.imageSmoothingQuality = 'high';
                ctx.drawImage(img, 0, 0, width, height);
                
                // Use high quality (95%) to preserve image quality
                const quality = 0.95;
                const mimeType = 'image/webp';
                
                canvas.toBlob((blob) => {
                    const compressedFile = new File([blob], file.name.replace(/\.[^.]+$/, '.webp'), {
                        type: 'image/webp',
                        lastModified: Date.now()
                    });
                    
                    resolve(compressedFile);
                }, mimeType, quality);
            };
        };
    });
};

const handleImages = async (event) => {
    const files = Array.from(event.target.files)
    
    // Compress images while preserving quality
    const compressPromises = files.map(file => compressImage(file))
    const compressedFiles = await Promise.all(compressPromises)
    
    for (const file of compressedFiles) {
        const previewUrl = URL.createObjectURL(file)
        previews.value.push(previewUrl)
        imageFiles.value.push(file)
    }
}

const addVariant = () => {
    variants.value.push({
        id: nextVariantId++,
        color: '',
        size: '',
        stock_quantity: '',
        price: '',
        sku: ''
    })
}

const removeVariant = (index) => {
    if (variants.value.length > 1) {
        variants.value.splice(index, 1)
    }
}

const removeImage = (index) => {
    if (confirm('Remove this image?')) {
        URL.revokeObjectURL(previews.value[index])
        previews.value.splice(index, 1)
        imageFiles.value.splice(index, 1)
    }
}

const removeExistingImage = (index) => {
    if (confirm('Remove this image?')) {
        const image = existingImages.value[index]
        deletedImages.value.push(image.id)
        existingImages.value.splice(index, 1)
    }
}

const setMainImage = (index) => {
    if (index === 0) return
    const [selectedPreview] = previews.value.splice(index, 1)
    const [selectedFile] = imageFiles.value.splice(index, 1)
    previews.value.unshift(selectedPreview)
    imageFiles.value.unshift(selectedFile)
}

const setMainExistingImage = (index) => {
    if (index === 0) return
    const [selectedImage] = existingImages.value.splice(index, 1)
    existingImages.value.unshift(selectedImage)
}

// Updated delete product function
const deleteProduct = async (productId) => {
    if (!confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
        return
    }

    deletingProductId.value = productId

    try {
        const response = await axios.delete(`/delete-product/${productId}`)
        if (response.data.success) {
            const index = products.value.findIndex(p => p.id === productId)
            if (index !== -1) {
                products.value.splice(index, 1)
            }

            showToastMessage(response.data.message, 'success')

            const totalItemsAfterDelete = filteredProducts.value.length
            const maxPage = Math.ceil(totalItemsAfterDelete / itemsPerPage.value)
            if (currentPage.value > maxPage && maxPage > 0) {
                currentPage.value = maxPage
            } else if (totalItemsAfterDelete === 0) {
                currentPage.value = 1
            }
        }
    } catch (error) {
        console.error('Error:', error)
        showToastMessage(error.response?.data?.message || 'Failed to delete product', 'error')
    } finally {
        deletingProductId.value = null
    }
}

const submitForm = async () => {
    isLoading.value = true

    if (!isEditMode.value && imageFiles.value.length === 0 && existingImages.value.length === 0) {
        showToastMessage('Please upload at least one product image', 'error')
        isLoading.value = false
        return
    }

    if (!form.value.category) {
        showToastMessage('Please select a category', 'error')
        isLoading.value = false
        return
    }

    const validVariants = variants.value.filter(v =>
        v.color || v.size || v.stock_quantity || v.price || v.sku
    )

    const formData = new FormData()
    formData.append('product_name', form.value.product_name)
    formData.append('category', form.value.category)
    formData.append('price', form.value.price)
    formData.append('discount_percent', form.value.discount_percent || 0)
    formData.append('short_description', form.value.short_description || '')
    formData.append('long_description', form.value.long_description || '')
    formData.append('stock_quantity', form.value.stock_quantity)
    formData.append('brand', form.value.brand || '')
    formData.append('color', form.value.color || '')
    formData.append('size', form.value.size || '')
    formData.append('return_policy', form.value.return_policy || '')
    formData.append('barcode', form.value.barcode || '')
    formData.append('variants', JSON.stringify(validVariants))
    formData.append('deleted_images', JSON.stringify(deletedImages.value))

    if (isEditMode.value && editingProductId.value) {
        formData.append('_method', 'PUT')
    }

    imageFiles.value.forEach((file, index) => {
        formData.append(`images[${index}]`, file)
    })

    existingImages.value.forEach((image, index) => {
        formData.append(`existing_images[${index}]`, image.id)
        formData.append(`existing_image_main[${index}]`, image.is_main ? '1' : '0')
    })

    try {
        const url = isEditMode.value ? `/update-product/${editingProductId.value}` : '/add-product'
        const response = await axios.post(url, formData, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })

        if (response.data.success) {
            showToastMessage(response.data.message, 'success')

            // Close modal immediately
            showModal.value = false
            document.body.style.overflow = ''

            // Reset form after modal closes
            resetForm()

            // Refresh products
            await fetchProducts()
        }
    } catch (error) {
        console.error('Error:', error)
        showToastMessage(error.response?.data?.message || 'Failed to save product', 'error')
        // Keep modal open on error so user can see the error and fix it
    } finally {
        isLoading.value = false
    }
}

const resetForm = () => {
    form.value = {
        product_name: '', category: '', price: '', discount_percent: '',
        short_description: '', long_description: '', stock_quantity: '',
        brand: '', color: '', size: '', return_policy: '', barcode: ''
    }
    selectedCategoryPath.value = []
    categoryLevels.value = []
    searchTerms.value = {}
    filteredCategories.value = {}
    showDropdown.value = {}

    selectedBrand.value = null
    brandSearchTerm.value = ''
    filteredBrands.value = []
    showBrandDropdown.value = false

    previews.value.forEach(preview => URL.revokeObjectURL(preview))
    previews.value = []
    imageFiles.value = []
    existingImages.value = []
    deletedImages.value = []
    resetVariants()
}

const resetVariants = () => {
    variants.value = [{ id: 1, color: '', size: '', stock_quantity: '', price: '', sku: '' }]
    nextVariantId = 2
}

const handleEscape = (e) => {
    if (e.key === 'Escape' && showModal.value && !isLoading.value) {
        closeModal()
    }
}

const goToPage = (page) => {
    if (page >= 1 && page <= totalPages.value) {
        currentPage.value = page
    }
}

onMounted(() => {
    fetchProducts()
    fetchAllCategories()
    fetchAllBrands()
    updateFavicon() // Update favicon on mount
})

// Watch for logo changes
watch(storeLogo, () => {
    updateFavicon()
})

if (typeof window !== 'undefined') {
    window.addEventListener('keydown', handleEscape)
    document.addEventListener('click', (event) => {
        Object.keys(showDropdown.value).forEach(level => {
            if (!event.target.closest(`.category-search-container-${level}`)) {
                showDropdown.value[level] = false
            }
        })
        if (!event.target.closest('.brand-search-container')) {
            showBrandDropdown.value = false
        }
    })
}
</script>

<template>
    <Head :title="'Product Management | ' + storeName" />

    <AuthenticatedLayout>
        <template #header>
            <div class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 -mt-6 -mx-3 sm:-mx-4 px-3 sm:px-4 lg:px-6 py-3 sm:py-4 lg:py-5 shadow-sm">
                <div class="max-w-7xl mx-auto">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <div>
                            <h2 class="text-lg sm:text-xl lg:text-2xl font-semibold text-gray-800 dark:text-white">
                                Products Management
                            </h2>
                            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5">Manage your product inventory</p>
                        </div>
                        <button
                            @click="openModal"
                            class="w-full sm:w-auto bg-indigo-600 hover:bg-indigo-700 text-white px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg transition-colors duration-200 text-xs sm:text-sm font-medium flex items-center justify-center gap-1.5 shadow-sm"
                        >
                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Add New Product
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <div class="py-4 sm:py-6 bg-gray-100 dark:bg-gray-900 min-h-screen">
            <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-6">

                <!-- Low Stock Statistics Cards - Responsive Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3 md:gap-4 mb-4 sm:mb-6">
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-3 sm:p-4 border-l-4 border-blue-500">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">Total</p>
                                <p class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900 dark:text-white">{{ lowStockStats.total }}</p>
                            </div>
                            <div class="bg-blue-100 dark:bg-blue-900/30 p-2 sm:p-2.5 rounded-full">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-3 sm:p-4 border-l-4 border-green-500">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">In Stock</p>
                                <p class="text-lg sm:text-xl lg:text-2xl font-bold text-gray-900 dark:text-white">{{ lowStockStats.inStock }}</p>
                            </div>
                            <div class="bg-green-100 dark:bg-green-900/30 p-2 sm:p-2.5 rounded-full">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-3 sm:p-4 border-l-4 border-yellow-500 cursor-pointer hover:shadow-md transition-shadow" @click="lowStockFilter = 'low'">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">Low Stock</p>
                                <p class="text-lg sm:text-xl lg:text-2xl font-bold text-yellow-600 dark:text-yellow-400">{{ lowStockStats.lowStock }}</p>
                            </div>
                            <div class="bg-yellow-100 dark:bg-yellow-900/30 p-2 sm:p-2.5 rounded-full">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-yellow-600 dark:text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                </svg>
                            </div>
                        </div>
                        <p class="text-[8px] sm:text-[10px] text-gray-500 dark:text-gray-400 mt-0.5 hidden sm:block">≤ {{ LOW_STOCK_THRESHOLD }} units</p>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm p-3 sm:p-4 border-l-4 border-red-500 cursor-pointer hover:shadow-md transition-shadow" @click="lowStockFilter = 'out'">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">Out of Stock</p>
                                <p class="text-lg sm:text-xl lg:text-2xl font-bold text-red-600 dark:text-red-400">{{ lowStockStats.outOfStock }}</p>
                            </div>
                            <div class="bg-red-100 dark:bg-red-900/30 p-2 sm:p-2.5 rounded-full">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </div>
                        </div>
                        <p class="text-[8px] sm:text-[10px] text-gray-500 dark:text-gray-400 mt-0.5 hidden sm:block">0 units</p>
                    </div>
                </div>

                <!-- Products Table Section - Responsive -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm overflow-hidden">
                    <!-- Filters - Responsive -->
                    <div class="p-2 sm:p-3 md:p-4 border-b border-gray-200 dark:border-gray-700">
                        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-2 sm:gap-3">
                            <div class="col-span-2 sm:col-span-2 md:col-span-1">
                                <input
                                    v-model="searchTerm"
                                    type="text"
                                    placeholder="Search..."
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm"
                                />
                            </div>
                            <div>
                                <select
                                    v-model="selectedCategoryFilter"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm"
                                >
                                    <option value="">All Categories</option>
                                    <option v-for="category in categories" :key="category.id" :value="category.id">
                                        {{ category.name }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <select
                                    v-model="selectedBrandFilter"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm"
                                >
                                    <option value="">All Brands</option>
                                    <option v-for="brand in brands" :key="brand.id" :value="brand.id">
                                        {{ brand.name }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <input
                                    v-model="minPrice"
                                    type="number"
                                    placeholder="Min (৳)"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm"
                                />
                            </div>
                            <div>
                                <input
                                    v-model="maxPrice"
                                    type="number"
                                    placeholder="Max (৳)"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm"
                                />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 gap-2 sm:gap-3 mt-2 sm:mt-3">
                            <div>
                                <select
                                    v-model="itemsPerPage"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm"
                                    @change="currentPage = 1"
                                >
                                    <option :value="10">10 per page</option>
                                    <option :value="25">25</option>
                                    <option :value="50">50</option>
                                    <option :value="100">100</option>
                                </select>
                            </div>
                            <div>
                                <select
                                    v-model="lowStockFilter"
                                    class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm"
                                >
                                    <option value="all">All Products</option>
                                    <option value="in">In Stock</option>
                                    <option value="low">Low Stock</option>
                                    <option value="out">Out of Stock</option>
                                </select>
                            </div>
                            <div class="col-span-2 sm:col-span-1 text-right">
                                <div v-if="searchTerm || selectedCategoryFilter || selectedBrandFilter || minPrice || maxPrice || lowStockFilter !== 'all'" class="mt-1 sm:mt-0">
                                    <button @click="resetFilters" class="text-xs sm:text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300">Clear Filters</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Products Table - Responsive -->
                    <div v-if="filteredProducts.length === 0" class="text-center py-8 sm:py-12 text-gray-500 dark:text-gray-400 text-sm sm:text-base">
                        No products found
                    </div>

                    <div v-else class="overflow-x-auto">
                        <!-- Mobile Card View (hidden on sm and up) -->
                        <div class="sm:hidden divide-y divide-gray-200 dark:divide-gray-700">
                            <div v-for="product in paginatedProducts" :key="product.id" class="p-3 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <div class="flex items-start gap-3">
                                    <img
                                        v-if="product.image_url"
                                        :src="product.image_url"
                                        :alt="product.product_name"
                                        class="w-14 h-14 object-cover rounded"
                                        loading="lazy"
                                    />
                                    <div v-else class="w-14 h-14 bg-gray-100 dark:bg-gray-700 rounded flex items-center justify-center flex-shrink-0">
                                        <svg class="w-6 h-6 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ product.product_name }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ product.short_description?.substring(0, 40) }}</div>
                                        <div class="flex items-center gap-2 mt-1 flex-wrap">
                                            <span class="text-xs text-gray-600 dark:text-gray-400">{{ getCategoryName(product.category) }}</span>
                                            <span class="text-xs text-gray-400 dark:text-gray-500">|</span>
                                            <span class="text-xs text-gray-600 dark:text-gray-400">{{ getBrandName(product.brand) }}</span>
                                        </div>
                                        <div class="flex items-center justify-between mt-1.5">
                                            <div>
                                                <div class="text-sm font-semibold text-indigo-600 dark:text-indigo-400">৳ {{ parseFloat(product.final_price || product.price).toFixed(2) }}</div>
                                                <div v-if="product.discount_percent > 0" class="text-[10px] text-gray-400 dark:text-gray-500 line-through">৳ {{ parseFloat(product.price).toFixed(2) }}</div>
                                            </div>
                                            <div class="flex flex-col items-end gap-1">
                                                <span :class="[
                                                    'inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] font-medium',
                                                    product.stock_quantity === 0 || product.stock_quantity === '0' ? 'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300' :
                                                    product.stock_quantity <= LOW_STOCK_THRESHOLD ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300' :
                                                    'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300'
                                                ]">
                                                    <span v-if="product.stock_quantity === 0 || product.stock_quantity === '0'">🔴</span>
                                                    <span v-else-if="product.stock_quantity <= LOW_STOCK_THRESHOLD">🟡</span>
                                                    <span v-else>🟢</span>
                                                    {{ product.stock_quantity > 0 ? product.stock_quantity : '0' }}
                                                </span>
                                                <div class="flex gap-1.5">
                                                    <button @click="editProduct(product)" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                        </svg>
                                                    </button>
                                                    <button @click="deleteProduct(product.id)" :disabled="deletingProductId === product.id" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300 disabled:opacity-50">
                                                        <svg v-if="deletingProductId === product.id" class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                        </svg>
                                                        <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div v-if="product.stock_quantity > 0 && product.stock_quantity <= LOW_STOCK_THRESHOLD" class="text-[10px] text-yellow-600 dark:text-yellow-400 font-medium mt-0.5 animate-pulse">
                                            ⚠️ Low Stock!
                                        </div>
                                        <div v-if="product.stock_quantity === 0 || product.stock_quantity === '0'" class="text-[10px] text-red-600 dark:text-red-400 font-medium mt-0.5">
                                            ⛔ Out of Stock
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Desktop Table View (hidden on mobile) -->
                        <table class="hidden sm:table min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-3 py-2.5 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Image</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Product Name</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider hidden md:table-cell">Category</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider hidden lg:table-cell">Brand</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Price</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Stock</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider hidden xl:table-cell">Variants</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                <tr v-for="product in paginatedProducts" :key="product.id" class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                    <td class="px-3 py-2.5">
                                        <img
                                            v-if="product.image_url"
                                            :src="product.image_url"
                                            :alt="product.product_name"
                                            class="w-8 h-8 sm:w-10 sm:h-10 object-cover rounded"
                                            loading="lazy"
                                        />
                                        <div v-else class="w-8 h-8 sm:w-10 sm:h-10 bg-gray-100 dark:bg-gray-700 rounded flex items-center justify-center">
                                            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                        </div>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <div class="text-xs sm:text-sm font-medium text-gray-900 dark:text-white truncate max-w-[120px] sm:max-w-[180px]">{{ product.product_name }}</div>
                                        <div class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 truncate max-w-[120px] sm:max-w-[180px]">{{ product.short_description?.substring(0, 40) }}...</div>
                                    </td>
                                    <td class="px-3 py-2.5 text-xs sm:text-sm text-gray-600 dark:text-gray-300 hidden md:table-cell">{{ getCategoryName(product.category) }}</td>
                                    <td class="px-3 py-2.5 text-xs sm:text-sm text-gray-600 dark:text-gray-300 hidden lg:table-cell">{{ getBrandName(product.brand) }}</td>
                                    <td class="px-3 py-2.5">
                                        <div class="text-xs sm:text-sm font-semibold text-indigo-600 dark:text-indigo-400">৳ {{ parseFloat(product.final_price || product.price).toFixed(2) }}</div>
                                        <div v-if="product.discount_percent > 0" class="text-[10px] text-gray-400 dark:text-gray-500 line-through">৳ {{ parseFloat(product.price).toFixed(2) }}</div>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <div class="flex flex-col gap-0.5">
                                            <span :class="[
                                                'inline-flex items-center px-1.5 py-0.5 rounded-full text-[10px] sm:text-xs font-medium',
                                                product.stock_quantity === 0 || product.stock_quantity === '0' ? 'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300' :
                                                product.stock_quantity <= LOW_STOCK_THRESHOLD ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300' :
                                                'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300'
                                            ]">
                                                <span v-if="product.stock_quantity === 0 || product.stock_quantity === '0'" class="mr-0.5">🔴</span>
                                                <span v-else-if="product.stock_quantity <= LOW_STOCK_THRESHOLD" class="mr-0.5">🟡</span>
                                                <span v-else class="mr-0.5">🟢</span>
                                                {{ product.stock_quantity > 0 ? `${product.stock_quantity}` : '0' }}
                                            </span>
                                            <span v-if="product.stock_quantity > 0 && product.stock_quantity <= LOW_STOCK_THRESHOLD" class="text-[10px] text-yellow-600 dark:text-yellow-400 font-medium animate-pulse hidden xl:inline">
                                                Low Stock!
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-3 py-2.5 text-xs text-gray-600 dark:text-gray-400 hidden xl:table-cell">
                                        {{ product.variants?.length || 0 }}
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <div class="flex gap-1.5">
                                            <button @click="editProduct(product)" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">
                                                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </button>
                                            <button
                                                @click="deleteProduct(product.id)"
                                                :disabled="deletingProductId === product.id"
                                                class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300 disabled:opacity-50 disabled:cursor-not-allowed"
                                            >
                                                <svg v-if="deletingProductId === product.id" class="w-4 h-4 sm:w-5 sm:h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                                <svg v-else class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination - Responsive -->
                    <div v-if="filteredProducts.length > 0" class="px-2 sm:px-3 md:px-4 py-2 sm:py-3 border-t border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row items-center justify-between gap-2 sm:gap-3">
                        <div class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 text-center sm:text-left">
                            Showing {{ ((currentPage - 1) * itemsPerPage) + 1 }} to {{ Math.min(currentPage * itemsPerPage, filteredProducts.length) }} of {{ filteredProducts.length }}
                        </div>
                        <div class="flex flex-wrap justify-center gap-1 sm:gap-1.5">
                            <button
                                @click="goToPage(currentPage - 1)"
                                :disabled="currentPage === 1"
                                class="px-2 sm:px-3 py-1 rounded-md text-[10px] sm:text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                Prev
                            </button>
                            <button
                                v-for="page in totalPages"
                                :key="page"
                                @click="goToPage(page)"
                                :class="[
                                    'px-2 sm:px-3 py-1 rounded-md text-[10px] sm:text-sm font-medium',
                                    currentPage === page ? 'bg-indigo-600 text-white' : 'text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600'
                                ]"
                                v-show="page === 1 || page === totalPages || Math.abs(page - currentPage) <= 2"
                            >
                                {{ page }}
                            </button>
                            <span v-if="currentPage > 3 && totalPages > 5" class="px-2 py-1 text-[10px] sm:text-sm text-gray-500 dark:text-gray-400">...</span>
                            <button
                                @click="goToPage(currentPage + 1)"
                                :disabled="currentPage === totalPages"
                                class="px-2 sm:px-3 py-1 rounded-md text-[10px] sm:text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-600 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                Next
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Toast Notification - Responsive -->
        <Teleport to="body">
            <div
                v-if="showToast"
                class="fixed top-4 right-4 z-[9999] w-[90%] sm:w-80 md:w-96"
            >
                <div
                    :class="[
                        'rounded-lg shadow-lg overflow-hidden border-0 transition-all duration-300',
                        toastType === 'success' ? 'bg-green-600 dark:bg-green-700' : 'bg-red-600 dark:bg-red-700'
                    ]"
                >
                    <div class="px-3 sm:px-4 py-2.5 sm:py-3 text-white">
                        <div class="flex items-center justify-between gap-2 sm:gap-3">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg v-if="toastType === 'success'" class="w-4 h-4 sm:w-5 sm:h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                <svg v-else class="w-4 h-4 sm:w-5 sm:h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                                </svg>
                                <span class="text-xs sm:text-sm font-medium break-words">{{ toastMessage }}</span>
                            </div>
                            <button
                                @click="showToast = false"
                                class="text-white hover:text-gray-200 flex-shrink-0"
                            >
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Modal - Responsive -->
        <Teleport to="body">
            <div
                v-if="showModal"
                class="fixed inset-0 z-50 overflow-y-auto"
                @click.self="closeModal"
            >
                <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>

                <div class="flex min-h-full items-center justify-center p-2 sm:p-3 md:p-4">
                    <div class="relative bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-full sm:max-w-[95%] md:max-w-[90%] lg:max-w-6xl max-h-[95vh] sm:max-h-[90vh] overflow-hidden flex flex-col animate-modal-slide">

                        <!-- Modal Header -->
                        <div class="bg-gray-800 dark:bg-gray-900 px-3 sm:px-4 md:px-6 py-2.5 sm:py-3 md:py-4 flex justify-between items-center sticky top-0 z-10 flex-shrink-0">
                            <div class="flex items-center gap-2 sm:gap-3">
                                <div class="w-7 h-7 sm:w-8 sm:h-8 md:w-9 md:h-9 bg-indigo-600 rounded-lg flex items-center justify-center">
                                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                    </svg>
                                </div>
                                <div>
                                    <h2 class="text-sm sm:text-lg md:text-xl font-semibold text-white">
                                        {{ isEditMode ? 'Edit Product' : 'Add New Product' }}
                                    </h2>
                                    <p class="text-gray-300 text-[10px] sm:text-xs mt-0.5 hidden sm:block">{{ isEditMode ? 'Update product details' : 'Fill in the product details below' }}</p>
                                </div>
                            </div>
                            <button
                                @click="closeModal"
                                :disabled="isLoading"
                                class="text-gray-400 hover:text-white bg-gray-700 rounded-full p-1.5 sm:p-2 transition-colors duration-200 disabled:opacity-50"
                            >
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>

                        <!-- Modal Body -->
                        <div class="flex-1 overflow-y-auto p-2 sm:p-3 md:p-4 lg:p-6 bg-gray-50 dark:bg-gray-900">
                            <form @submit.prevent="submitForm">
                                <!-- Mobile: Single Column, Tablet+: Two Columns, Desktop+: Three Columns -->
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2 sm:gap-3 md:gap-4 lg:gap-6">

                                    <!-- LEFT SIDE / COLUMN 1 & 2 -->
                                    <div class="md:col-span-2 space-y-2 sm:space-y-3 md:space-y-4">

                                        <!-- Product Information -->
                                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-2 sm:p-3 md:p-4 lg:p-5">
                                            <h2 class="text-xs sm:text-sm md:text-base font-medium text-gray-800 dark:text-white mb-1.5 sm:mb-2 md:mb-3 flex items-center gap-2">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                Product Information
                                            </h2>
                                            <div class="space-y-1.5 sm:space-y-2 md:space-y-3">
                                                <div>
                                                    <label class="block text-[10px] sm:text-xs md:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Product Name *</label>
                                                    <input v-model="form.product_name" type="text" required class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm" />
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] sm:text-xs md:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Short Description</label>
                                                    <textarea v-model="form.short_description" rows="2" class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm"></textarea>
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] sm:text-xs md:text-sm font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1">Full Description</label>
                                                    <textarea v-model="form.long_description" rows="3" class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm"></textarea>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Images with Quality Preservation Info -->
                                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-2 sm:p-3 md:p-4 lg:p-5">
                                            <h2 class="text-xs sm:text-sm md:text-base font-medium text-gray-800 dark:text-white mb-1.5 sm:mb-2 md:mb-3 flex items-center gap-2">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                </svg>
                                                Product Images
                                                <span class="text-[10px] text-green-600 dark:text-green-400 ml-1">✨ Optimized (High Quality)</span>
                                            </h2>

                                            <!-- Existing Images -->
                                            <div v-if="existingImages.length > 0" class="mb-2 sm:mb-3">
                                                <label class="block text-[10px] sm:text-xs font-medium text-gray-600 dark:text-gray-400 mb-1 sm:mb-1.5">Existing Images</label>
                                                <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-1.5 sm:gap-2">
                                                    <div v-for="(image, index) in existingImages" :key="image.id" class="relative group">
                                                        <img :src="image.path" class="h-12 sm:h-16 w-full object-cover rounded-lg cursor-pointer hover:opacity-90 transition" @click="setMainExistingImage(index)" loading="lazy" />
                                                        <span v-if="index === 0" class="absolute top-0.5 left-0.5 bg-green-500 text-white text-[6px] sm:text-[8px] px-1 py-0.5 rounded">Main</span>
                                                        <button type="button" @click="removeExistingImage(index)" class="absolute -top-1 -right-1 sm:-top-1.5 sm:-right-1.5 bg-red-500 text-white rounded-full w-3.5 h-3.5 sm:w-4 sm:h-4 text-[8px] flex items-center justify-center hover:bg-red-600">✕</button>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- New Images Upload -->
                                            <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-2 sm:p-3 md:p-4 text-center hover:border-indigo-500 dark:hover:border-indigo-400 transition-colors">
                                                <input type="file" multiple accept="image/*" @change="handleImages" class="mx-auto text-[10px] sm:text-sm w-full text-gray-700 dark:text-gray-300" />
                                                <p class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 sm:mt-1">
                                                    📸 Upload JPG, PNG or WEBP 
                                                    <span class="text-green-600 dark:text-green-400">• Auto-optimized to WebP</span>
                                                    <span class="text-blue-600 dark:text-blue-400">• High quality (95%)</span>
                                                    <span class="text-purple-600 dark:text-purple-400">• Smart resizing</span>
                                                </p>
                                            </div>

                                            <!-- New Image Previews -->
                                            <div v-if="previews.length" class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-1.5 sm:gap-2 mt-2 sm:mt-3">
                                                <div v-for="(image, index) in previews" :key="'new-' + index" class="relative group">
                                                    <img :src="image" class="h-12 sm:h-16 w-full object-cover rounded-lg cursor-pointer hover:opacity-90 transition" @click="setMainImage(index)" loading="lazy" />
                                                    <span v-if="index === 0 && existingImages.length === 0" class="absolute top-0.5 left-0.5 bg-green-500 text-white text-[6px] sm:text-[8px] px-1 py-0.5 rounded">Main</span>
                                                    <button type="button" @click="removeImage(index)" class="absolute -top-1 -right-1 sm:-top-1.5 sm:-right-1.5 bg-red-500 text-white rounded-full w-3.5 h-3.5 sm:w-4 sm:h-4 text-[8px] flex items-center justify-center hover:bg-red-600">✕</button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Variants -->
                                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-2 sm:p-3 md:p-4 lg:p-5">
                                            <div class="flex flex-wrap justify-between items-center gap-1.5 sm:gap-2 mb-1.5 sm:mb-2 md:mb-3">
                                                <h2 class="text-xs sm:text-sm md:text-base font-medium text-gray-800 dark:text-white flex items-center gap-2">
                                                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                                                    </svg>
                                                    Variants
                                                </h2>
                                                <button type="button" @click="addVariant" class="bg-indigo-600 hover:bg-indigo-700 text-white px-2 sm:px-3 py-0.5 sm:py-1 rounded text-[10px] sm:text-sm">
                                                    + Add
                                                </button>
                                            </div>
                                            <div class="space-y-1.5 sm:space-y-2">
                                                <div v-for="(variant, index) in variants" :key="variant.id" class="border border-gray-200 dark:border-gray-700 rounded-lg p-1.5 sm:p-2 bg-gray-50 dark:bg-gray-700/50">
                                                    <div class="flex justify-between items-center mb-1 sm:mb-1.5">
                                                        <span class="font-medium text-gray-700 dark:text-gray-300 text-[10px] sm:text-sm">Variant #{{ index + 1 }}</span>
                                                        <button v-if="variants.length > 1" type="button" @click="removeVariant(index)" class="text-red-600 dark:text-red-400 text-[10px] sm:text-sm hover:text-red-700 dark:hover:text-red-300">Remove</button>
                                                    </div>
                                                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-1 sm:gap-1.5">
                                                        <input v-model="variant.color" placeholder="Color" class="rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-xs sm:text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                                        <input v-model="variant.size" placeholder="Size" class="rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-xs sm:text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                                        <input v-model="variant.stock_quantity" type="number" placeholder="Stock" class="rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-xs sm:text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                                        <input v-model="variant.price" type="number" placeholder="Price" class="rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-xs sm:text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                                        <input v-model="variant.sku" placeholder="SKU" class="rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-xs sm:text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Return Policy -->
                                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-2 sm:p-3 md:p-4 lg:p-5">
                                            <h2 class="text-xs sm:text-sm md:text-base font-medium text-gray-800 dark:text-white mb-1.5 sm:mb-2 md:mb-3 flex items-center gap-2">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                Return Policy
                                            </h2>
                                            <textarea v-model="form.return_policy" rows="2" class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm"></textarea>
                                        </div>
                                    </div>

                                    <!-- RIGHT SIDE / COLUMN 3 -->
                                    <div class="space-y-2 sm:space-y-3 md:space-y-4">

                                        <!-- Category Selection -->
                                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-2 sm:p-3 md:p-4 lg:p-5">
                                            <label class="block font-medium text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5 flex items-center gap-2 text-[10px] sm:text-xs md:text-sm">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                                </svg>
                                                Category *
                                            </label>

                                            <div v-if="selectedCategoryPath.length > 0" class="mb-1.5 sm:mb-2 p-1 sm:p-1.5 bg-indigo-50 dark:bg-indigo-900/20 rounded-md">
                                                <div class="flex items-center gap-1 flex-wrap">
                                                    <span class="text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">Selected:</span>
                                                    <span class="text-[10px] sm:text-xs font-medium text-indigo-700 dark:text-indigo-400 break-words">{{ getFullCategoryPath() }}</span>
                                                    <button type="button" @click="removeCategoryLevel(selectedCategoryPath.length - 1)" class="text-red-500 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300">
                                                        <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>

                                            <div v-for="(level, levelIndex) in categoryLevels" :key="levelIndex" class="mb-1.5 sm:mb-2">
                                                <label class="block text-[10px] sm:text-xs font-medium text-gray-600 dark:text-gray-400 mb-0.5 sm:mb-1">
                                                    {{ levelIndex === 0 ? 'Search Category' : 'Sub Category' }}
                                                </label>
                                                <div :class="`category-search-container-${levelIndex} relative`">
                                                    <div class="flex gap-1 sm:gap-1.5">
                                                        <div class="flex-1 relative">
                                                            <input
                                                                type="text"
                                                                :placeholder="`Search...`"
                                                                :value="searchTerms[levelIndex] || ''"
                                                                @input="onSearchInput(levelIndex, $event)"
                                                                @focus="filterCategoriesByLevel(levelIndex)"
                                                                class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm pr-5 sm:pr-6"
                                                            />
                                                            <button
                                                                v-if="searchTerms[levelIndex]"
                                                                type="button"
                                                                @click="searchTerms[levelIndex] = ''; filteredCategories[levelIndex] = [...categoryLevels[levelIndex]]"
                                                                class="absolute right-1 sm:right-1.5 top-1/2 transform -translate-y-1/2 text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300 text-[10px]"
                                                            >✕</button>

                                                            <div v-if="showDropdown[levelIndex] && filteredCategories[levelIndex] && filteredCategories[levelIndex].length > 0"
                                                                 class="absolute z-50 w-full mt-0.5 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md shadow-lg max-h-32 sm:max-h-40 overflow-y-auto">
                                                                <div v-for="category in filteredCategories[levelIndex]"
                                                                     :key="category.id"
                                                                     @click="selectFilteredCategory(levelIndex, category)"
                                                                     class="px-2 sm:px-3 py-1 sm:py-1.5 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 cursor-pointer text-xs sm:text-sm text-gray-900 dark:text-white">
                                                                    {{ category.name }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Brand Selection -->
                                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-2 sm:p-3 md:p-4 lg:p-5">
                                            <label class="block font-medium text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5 flex items-center gap-2 text-[10px] sm:text-xs md:text-sm">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                                </svg>
                                                Brand
                                            </label>

                                            <div class="brand-search-container relative">
                                                <div class="flex gap-1 sm:gap-1.5">
                                                    <div class="flex-1 relative">
                                                        <input
                                                            type="text"
                                                            placeholder="Search brand..."
                                                            :value="brandSearchTerm"
                                                            @input="onBrandSearchInput"
                                                            @focus="filterBrands"
                                                            class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm pr-5 sm:pr-6"
                                                        />
                                                        <button
                                                            v-if="brandSearchTerm"
                                                            type="button"
                                                            @click="clearBrandSelection"
                                                            class="absolute right-1 sm:right-1.5 top-1/2 transform -translate-y-1/2 text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300 text-[10px]"
                                                        >✕</button>

                                                        <div v-if="showBrandDropdown && filteredBrands && filteredBrands.length > 0"
                                                             class="absolute z-50 w-full mt-0.5 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-md shadow-lg max-h-32 sm:max-h-40 overflow-y-auto">
                                                            <div v-for="brand in filteredBrands"
                                                                 :key="brand.id"
                                                                 @click="selectBrand(brand)"
                                                                 class="px-2 sm:px-3 py-1 sm:py-1.5 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 cursor-pointer text-xs sm:text-sm text-gray-900 dark:text-white flex items-center gap-1.5">
                                                                <img v-if="brand.logo" :src="'/storage/brands/' + brand.logo" class="w-4 h-4 sm:w-5 sm:h-5 object-cover rounded" loading="lazy" />
                                                                <span>{{ brand.name }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Color -->
                                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-2 sm:p-3 md:p-4 lg:p-5">
                                            <label class="block font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1 flex items-center gap-2 text-[10px] sm:text-xs md:text-sm">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"></path>
                                                </svg>
                                                Color
                                            </label>
                                            <input v-model="form.color" type="text" class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm" placeholder="e.g., Red" />
                                        </div>

                                        <!-- Size -->
                                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-2 sm:p-3 md:p-4 lg:p-5">
                                            <label class="block font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1 flex items-center gap-2 text-[10px] sm:text-xs md:text-sm">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path>
                                                </svg>
                                                Size
                                            </label>
                                            <input v-model="form.size" type="text" class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm" placeholder="e.g., S, M, L" />
                                        </div>

                                        <!-- Pricing -->
                                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-2 sm:p-3 md:p-4 lg:p-5">
                                            <h2 class="font-medium text-gray-700 dark:text-gray-300 mb-1 sm:mb-1.5 flex items-center gap-2 text-[10px] sm:text-xs md:text-sm">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                Pricing *
                                            </h2>
                                            <div class="space-y-1.5 sm:space-y-2">
                                                <input v-model="form.price" type="number" required placeholder="Regular Price (৳)" class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm" />
                                                <input v-model="form.discount_percent" type="number" placeholder="Discount %" class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm" />
                                                <div class="bg-gray-50 dark:bg-gray-700/50 p-1 sm:p-1.5 rounded-md text-center border border-gray-200 dark:border-gray-600">
                                                    <span class="text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">Final: </span>
                                                    <strong class="text-sm sm:text-base text-indigo-600 dark:text-indigo-400">৳ {{ finalPrice }}</strong>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Inventory -->
                                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-2 sm:p-3 md:p-4 lg:p-5">
                                            <label class="block font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1 flex items-center gap-2 text-[10px] sm:text-xs md:text-sm">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                                </svg>
                                                Stock *
                                            </label>
                                            <input v-model="form.stock_quantity" type="number" required class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm" placeholder="Available stock" />
                                            <p v-if="form.stock_quantity <= LOW_STOCK_THRESHOLD && form.stock_quantity > 0" class="text-[10px] text-yellow-600 dark:text-yellow-400 mt-0.5">
                                                ⚠️ Low stock warning
                                            </p>
                                        </div>

                                        <!-- Barcode -->
                                        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-2 sm:p-3 md:p-4 lg:p-5">
                                            <label class="block font-medium text-gray-700 dark:text-gray-300 mb-0.5 sm:mb-1 flex items-center gap-2 text-[10px] sm:text-xs md:text-sm">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                                </svg>
                                                Barcode
                                            </label>
                                            <input v-model="form.barcode" type="text" class="w-full rounded-md border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-indigo-500 text-xs sm:text-sm" placeholder="Product barcode" />
                                        </div>

                                        <!-- Save Button -->
                                        <button type="submit" :disabled="isLoading" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-1.5 sm:py-2 rounded-md transition-colors duration-200 disabled:opacity-50 font-medium text-xs sm:text-sm">
                                            <span class="flex items-center justify-center gap-1.5">
                                                <svg v-if="isLoading" class="w-3.5 h-3.5 sm:w-4 sm:h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                                <svg v-else class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                                                </svg>
                                                {{ isLoading ? 'Saving...' : (isEditMode ? 'Update' : 'Save') }}
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </AuthenticatedLayout>
</template>

<style scoped>
@keyframes modalSlide {
    from {
        opacity: 0;
        transform: scale(0.95) translateY(-20px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}
.animate-modal-slide {
    animation: modalSlide 0.2s ease-out;
}
.animate-spin {
    animation: spin 1s linear infinite;
}
.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}
@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}
@keyframes pulse {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: 0.5;
    }
}
</style>