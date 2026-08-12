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
    cost_price: '',
    discount_percent: '',
    short_description: '',
    long_description: '',
    stock_quantity: '',
    brand: '',
    color: '',
    size: '',
    return_policy: '',
    barcode: '',
    sku: ''
})

// Variants array
const variants = ref([
    {
        id: 1,
        color: '',
        size: '',
        stock_quantity: '',
        price: '',
        sku: '',
        barcode: '' // Barcode যোগ করা হয়েছে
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

// Calculate Profit after Discount
const profitAmount = computed(() => {
    const costPrice = parseFloat(form.value.cost_price) || 0
    const finalSellingPrice = parseFloat(finalPrice.value) || 0

    if (costPrice > 0 && finalSellingPrice > 0) {
        return (finalSellingPrice - costPrice).toFixed(2)
    }

    return '0.00'
})


// Calculate Profit Margin after Discount
const profitMargin = computed(() => {
    const costPrice = parseFloat(form.value.cost_price) || 0
    const profit = parseFloat(profitAmount.value) || 0

    if (costPrice > 0) {
        return ((profit / costPrice) * 100).toFixed(2)
    }

    return '0.00'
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

// Generate SKU for Product
const generateSKU = () => {
    if (!form.value.product_name) {
        showToastMessage('Please enter product name first to generate SKU', 'error');
        return;
    }
    
    // Product name থেকে 3-4 অক্ষর নিন
    const namePrefix = form.value.product_name
        .replace(/[^a-zA-Z0-9]/g, '')
        .substring(0, 4)
        .toUpperCase();
    
    // Category code
    const categoryCode = form.value.category 
        ? String(form.value.category).padStart(2, '0').substring(0, 2)
        : '00';
    
    // Random 4 characters (alphanumeric)
    const random = Math.random().toString(36).substring(2, 6).toUpperCase();
    
    // Combine to create SKU
    const sku = namePrefix + categoryCode + random;
    
    form.value.sku = sku;
    
    showToastMessage('SKU generated successfully!', 'success');
};

// Generate SKU for Variant
const generateVariantSKU = (index) => {
    if (!form.value.sku) {
        showToastMessage('Please generate product SKU first', 'error');
        return;
    }
    
    const variant = variants.value[index];
    const colorCode = variant.color 
        ? variant.color.replace(/[^a-zA-Z0-9]/g, '').substring(0, 2).toUpperCase() 
        : 'XX';
    const sizeCode = variant.size 
        ? variant.size.replace(/[^a-zA-Z0-9]/g, '').substring(0, 2).toUpperCase() 
        : 'XX';
    const random = Math.random().toString(36).substring(2, 5).toUpperCase();
    
    variant.sku = form.value.sku + '-' + colorCode + sizeCode + random;
    showToastMessage('Variant SKU generated successfully!', 'success');
};

// Generate Barcode for Variant
const generateVariantBarcode = (index) => {
    const variant = variants.value[index];
    const productId = editingProductId.value || Math.floor(1000 + Math.random() * 9000);
    const variantId = String(index + 1).padStart(4, '0');
    const random = Math.floor(100 + Math.random() * 900);
    
    variant.barcode = 'VAR' + String(productId).padStart(4, '0') + variantId + random;
    showToastMessage('Variant Barcode generated successfully!', 'success');
};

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
    form.value.cost_price = product.cost_price || ''
    form.value.discount_percent = product.discount_percent
    form.value.short_description = product.short_description || ''
    form.value.long_description = product.long_description || ''
    form.value.stock_quantity = product.stock_quantity
    form.value.return_policy = product.return_policy || ''
    form.value.barcode = product.barcode || ''
    form.value.color = product.color || ''
    form.value.size = product.size || ''
    form.value.sku = product.sku || ''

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

    // Load variants with barcode
    if (product.variants && product.variants.length > 0) {
        variants.value = product.variants.map((v, index) => ({
            id: index + 1,
            color: v.color || '',
            size: v.size || '',
            stock_quantity: v.stock_quantity || '',
            price: v.price || '',
            sku: v.sku || '',
            barcode: v.barcode || ''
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
        sku: '',
        barcode: '' // Barcode যোগ করা হয়েছে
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
        v.color || v.size || v.stock_quantity || v.price || v.sku || v.barcode
    )

    const formData = new FormData()
    formData.append('product_name', form.value.product_name)
    formData.append('category', form.value.category)
    formData.append('price', form.value.price)
    formData.append('cost_price', form.value.cost_price || 0)
    formData.append('discount_percent', form.value.discount_percent || 0)
    formData.append('short_description', form.value.short_description || '')
    formData.append('long_description', form.value.long_description || '')
    formData.append('stock_quantity', form.value.stock_quantity)
    formData.append('brand', form.value.brand || '')
    formData.append('color', form.value.color || '')
    formData.append('size', form.value.size || '')
    formData.append('return_policy', form.value.return_policy || '')
    formData.append('barcode', form.value.barcode || '')
    formData.append('sku', form.value.sku || '')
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
        product_name: '', category: '', price: '', cost_price: '', discount_percent: '',
        short_description: '', long_description: '', stock_quantity: '',
        brand: '', color: '', size: '', return_policy: '', barcode: '', sku: ''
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
    variants.value = [{ id: 1, color: '', size: '', stock_quantity: '', price: '', sku: '', barcode: '' }]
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
                                        <!-- SKU, Cost Price and Profit in Mobile View -->
                                        <div class="flex items-center gap-2 mt-1 flex-wrap">
                                            <span v-if="product.sku" class="text-[10px] font-mono text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700/50 px-1.5 py-0.5 rounded">
                                                SKU: {{ product.sku }}
                                            </span>
                                            <span v-if="product.cost_price" class="text-[10px] text-gray-500 dark:text-gray-400">
                                                Cost: ৳{{ parseFloat(product.cost_price).toFixed(2) }}
                                            </span>
                                            <span v-if="product.cost_price && product.final_price" :class="[
                                                'text-[10px] font-semibold',
                                                (parseFloat(product.final_price) - parseFloat(product.cost_price)) > 0 ? 'text-green-600 dark:text-green-400' : 
                                                (parseFloat(product.final_price) - parseFloat(product.cost_price)) < 0 ? 'text-red-600 dark:text-red-400' : 
                                                'text-gray-500 dark:text-gray-400'
                                            ]">
                                                Profit: ৳{{ (parseFloat(product.final_price) - parseFloat(product.cost_price)).toFixed(2) }}
                                            </span>
                                        </div>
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
                                    <th class="px-3 py-2.5 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider hidden xl:table-cell">SKU</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider hidden xl:table-cell">Cost</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider hidden xl:table-cell">Profit</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Stock</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider hidden 2xl:table-cell">Variants</th>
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
                                    <td class="px-3 py-2.5 hidden xl:table-cell">
                                        <span v-if="product.sku" class="text-xs font-mono text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700/50 px-2 py-1 rounded">
                                            {{ product.sku }}
                                        </span>
                                        <span v-else class="text-xs text-gray-400 dark:text-gray-500">-</span>
                                    </td>
                                    <td class="px-3 py-2.5 hidden xl:table-cell">
                                        <span class="text-xs text-gray-600 dark:text-gray-300">
                                            {{ product.cost_price ? '৳ ' + parseFloat(product.cost_price).toFixed(2) : '-' }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 hidden xl:table-cell">
                                        <span v-if="product.cost_price && product.final_price" :class="[
                                            'text-xs font-semibold',
                                            (parseFloat(product.final_price) - parseFloat(product.cost_price)) > 0 ? 'text-green-600 dark:text-green-400' : 
                                            (parseFloat(product.final_price) - parseFloat(product.cost_price)) < 0 ? 'text-red-600 dark:text-red-400' : 
                                            'text-gray-600 dark:text-gray-400'
                                        ]">
                                            ৳ {{ (parseFloat(product.final_price) - parseFloat(product.cost_price)).toFixed(2) }}
                                        </span>
                                        <span v-else class="text-xs text-gray-400 dark:text-gray-500">-</span>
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
                                    <td class="px-3 py-2.5 text-xs text-gray-600 dark:text-gray-400 hidden 2xl:table-cell">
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
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-95"
            >
                <div
                    v-if="showModal"
                    class="fixed inset-0 z-50 overflow-y-auto"
                    @click.self="closeModal"
                >
                    <!-- Backdrop with blur effect -->
                    <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity"></div>

                    <div class="flex min-h-full items-center justify-center p-2 sm:p-3 md:p-4">
                        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-full sm:max-w-[95%] md:max-w-[90%] lg:max-w-7xl max-h-[95vh] sm:max-h-[90vh] overflow-hidden flex flex-col animate-modal-slide border border-gray-100 dark:border-gray-700">

                            <!-- ==================== MODAL HEADER ==================== -->
                            <div class="bg-gradient-to-r from-indigo-600 to-purple-600 dark:from-indigo-700 dark:to-purple-700 px-4 sm:px-6 md:px-8 py-3 sm:py-4 md:py-5 flex justify-between items-center sticky top-0 z-20 flex-shrink-0">
                                <div class="flex items-center gap-3 sm:gap-4">
                                    <div class="w-9 h-9 sm:w-10 sm:h-10 md:w-12 md:h-12 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center shadow-lg">
                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-6 md:h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                        </svg>
                                    </div>
                                    <div>
                                        <h2 class="text-base sm:text-lg md:text-2xl font-bold text-white tracking-tight">
                                            {{ isEditMode ? '✏️ Edit Product' : '✨ Add New Product' }}
                                        </h2>
                                        <p class="text-indigo-100 text-[10px] sm:text-xs md:text-sm mt-0.5 hidden sm:block">
                                            {{ isEditMode ? 'Update your product details' : 'Fill in the details to create a new product' }}
                                        </p>
                                    </div>
                                </div>
                                <button
                                    @click="closeModal"
                                    :disabled="isLoading"
                                    class="text-white/80 hover:text-white bg-white/10 hover:bg-white/20 rounded-xl p-2 sm:p-2.5 transition-all duration-200 disabled:opacity-50 hover:scale-110 transform"
                                    title="Close"
                                >
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>

                            <!-- ==================== MODAL BODY ==================== -->
                            <div class="flex-1 overflow-y-auto p-3 sm:p-4 md:p-6 lg:p-8 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-800">
                                <form @submit.prevent="submitForm" class="space-y-4 sm:space-y-6">
                                    
                                    <!-- ========== GRID LAYOUT ========== -->
                                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-5 md:gap-6">

                                        <!-- ===== LEFT COLUMN (2/3) ===== -->
                                        <div class="lg:col-span-2 space-y-4 sm:space-y-5">

                                            <!-- Product Information Card -->
                                            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition-shadow p-4 sm:p-5 md:p-6">
                                                <div class="flex items-center gap-2 mb-3 sm:mb-4">
                                                    <div class="p-1.5 bg-indigo-100 dark:bg-indigo-900/30 rounded-lg">
                                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                        </svg>
                                                    </div>
                                                    <h3 class="text-sm sm:text-base font-semibold text-gray-800 dark:text-white">Product Information</h3>
                                                    <span class="ml-auto text-[10px] text-gray-400 dark:text-gray-500">Required *</span>
                                                </div>
                                                <div class="space-y-3 sm:space-y-4">
                                                    <div>
                                                        <label class="block text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Product Name <span class="text-red-500">*</span></label>
                                                        <input v-model="form.product_name" type="text" required 
                                                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5" 
                                                            placeholder="Enter product name..."
                                                        />
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Short Description</label>
                                                        <textarea v-model="form.short_description" rows="2" 
                                                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5" 
                                                            placeholder="Brief description..."></textarea>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Full Description</label>
                                                        <textarea v-model="form.long_description" rows="3" 
                                                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5" 
                                                            placeholder="Detailed product description..."></textarea>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Images Card -->
                                            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition-shadow p-4 sm:p-5 md:p-6">
                                                <div class="flex items-center gap-2 mb-3 sm:mb-4">
                                                    <div class="p-1.5 bg-green-100 dark:bg-green-900/30 rounded-lg">
                                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                        </svg>
                                                    </div>
                                                    <h3 class="text-sm sm:text-base font-semibold text-gray-800 dark:text-white">Product Images</h3>
                                                    <span class="ml-auto text-[10px] text-green-600 dark:text-green-400">✨ Auto-optimized</span>
                                                </div>

                                                <!-- Existing Images -->
                                                <div v-if="existingImages.length > 0" class="mb-4">
                                                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-2">Existing Images</label>
                                                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-2 sm:gap-3">
                                                        <div v-for="(image, index) in existingImages" :key="image.id" class="relative group">
                                                            <div class="relative rounded-xl overflow-hidden shadow-md hover:shadow-xl transition-shadow">
                                                                <img :src="image.path" class="h-16 sm:h-20 w-full object-cover cursor-pointer group-hover:scale-105 transition-transform duration-300" @click="setMainExistingImage(index)" loading="lazy" />
                                                                <div v-if="index === 0" class="absolute top-1 left-1 bg-gradient-to-r from-green-500 to-emerald-500 text-white text-[8px] sm:text-[10px] px-2 py-0.5 rounded-full font-medium shadow-lg">Main</div>
                                                            </div>
                                                            <button type="button" @click="removeExistingImage(index)" 
                                                                class="absolute -top-1.5 -right-1.5 bg-red-500 hover:bg-red-600 text-white rounded-full w-5 h-5 sm:w-6 sm:h-6 text-xs flex items-center justify-center shadow-lg transition-colors hover:scale-110 transform">
                                                                ✕
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Upload Area -->
                                                <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-xl p-4 sm:p-6 text-center hover:border-indigo-500 dark:hover:border-indigo-400 transition-all duration-300 bg-gray-50/50 dark:bg-gray-700/30 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                                    <input type="file" multiple accept="image/*" @change="handleImages" 
                                                        class="w-full text-sm text-gray-700 dark:text-gray-300 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 dark:file:bg-indigo-900/30 file:text-indigo-700 dark:file:text-indigo-400 hover:file:bg-indigo-100 dark:hover:file:bg-indigo-900/50 cursor-pointer" 
                                                    />
                                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                                                        📸 JPG, PNG or WEBP • High Quality • Auto-optimized
                                                    </p>
                                                </div>

                                                <!-- New Image Previews -->
                                                <div v-if="previews.length" class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-2 sm:gap-3 mt-4">
                                                    <div v-for="(image, index) in previews" :key="'new-' + index" class="relative group">
                                                        <div class="relative rounded-xl overflow-hidden shadow-md hover:shadow-xl transition-shadow">
                                                            <img :src="image" class="h-16 sm:h-20 w-full object-cover cursor-pointer group-hover:scale-105 transition-transform duration-300" @click="setMainImage(index)" loading="lazy" />
                                                            <div v-if="index === 0 && existingImages.length === 0" class="absolute top-1 left-1 bg-gradient-to-r from-green-500 to-emerald-500 text-white text-[8px] sm:text-[10px] px-2 py-0.5 rounded-full font-medium shadow-lg">Main</div>
                                                        </div>
                                                        <button type="button" @click="removeImage(index)" 
                                                            class="absolute -top-1.5 -right-1.5 bg-red-500 hover:bg-red-600 text-white rounded-full w-5 h-5 sm:w-6 sm:h-6 text-xs flex items-center justify-center shadow-lg transition-colors hover:scale-110 transform">
                                                            ✕
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>

                                           <!-- Variants Card - আপডেটেড (SKU এবং Barcode Auto-Generate) -->
<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition-shadow p-4 sm:p-5 md:p-6">
    <div class="flex flex-wrap justify-between items-center gap-2 mb-3 sm:mb-4">
        <div class="flex items-center gap-2">
            <div class="p-1.5 bg-purple-100 dark:bg-purple-900/30 rounded-lg">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </div>
            <h3 class="text-sm sm:text-base font-semibold text-gray-800 dark:text-white">Variants</h3>
        </div>
        <button type="button" @click="addVariant" 
            class="bg-gradient-to-r from-indigo-500 to-purple-600 hover:from-indigo-600 hover:to-purple-700 text-white px-3 sm:px-4 py-1.5 sm:py-2 rounded-lg text-xs sm:text-sm font-medium shadow-md hover:shadow-lg transition-all hover:scale-105 transform">
            + Add Variant
        </button>
    </div>
    <div class="space-y-3 sm:space-y-4">
        <div v-for="(variant, index) in variants" :key="variant.id" 
            class="border border-gray-200 dark:border-gray-700 rounded-xl p-3 sm:p-4 bg-gray-50/80 dark:bg-gray-700/30 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
            <div class="flex justify-between items-center mb-2 sm:mb-3">
                <span class="font-semibold text-gray-700 dark:text-gray-300 text-xs sm:text-sm">
                    <span class="bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 px-2 py-0.5 rounded-full text-[10px] sm:text-xs">#{{ index + 1 }}</span>
                </span>
                <div class="flex items-center gap-2">
                    <!-- SKU Generate Button -->
                    <button type="button" @click="generateVariantSKU(index)" 
                        class="text-blue-500 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 text-[10px] sm:text-xs font-medium hover:bg-blue-50 dark:hover:bg-blue-900/20 px-2 py-1 rounded-lg transition-colors" 
                        title="Auto-generate SKU">
                        🔑 SKU
                    </button>
                    <!-- Barcode Generate Button -->
                    <button type="button" @click="generateVariantBarcode(index)" 
                        class="text-green-500 hover:text-green-700 dark:text-green-400 dark:hover:text-green-300 text-[10px] sm:text-xs font-medium hover:bg-green-50 dark:hover:bg-green-900/20 px-2 py-1 rounded-lg transition-colors" 
                        title="Auto-generate Barcode">
                        📊 Barcode
                    </button>
                    <!-- Remove Button -->
                    <button v-if="variants.length > 1" type="button" @click="removeVariant(index)" 
                        class="text-red-500 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 text-xs sm:text-sm font-medium hover:bg-red-50 dark:hover:bg-red-900/20 px-2 py-1 rounded-lg transition-colors">
                        Remove
                    </button>
                </div>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-2 sm:gap-3">
                <input v-model="variant.color" placeholder="Color" 
                    class="rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow px-3 py-2" />
                <input v-model="variant.size" placeholder="Size" 
                    class="rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow px-3 py-2" />
                <input v-model="variant.stock_quantity" type="number" placeholder="Stock" 
                    class="rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow px-3 py-2" />
                <input v-model="variant.sku" placeholder="SKU" 
                    class="rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow px-3 py-2 font-mono" />
                <input v-model="variant.barcode" placeholder="Barcode" 
                    class="rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow px-3 py-2 font-mono" />
            </div>
            <!-- Variant Auto-Generate Info -->
            <div v-if="!isEditMode && !variant.sku && !variant.barcode" class="text-[10px] text-gray-400 dark:text-gray-500 mt-2 flex items-center gap-1">
                💡 Click "SKU" or "Barcode" to auto-generate or leave empty for auto-generation on save
            </div>
            <div v-if="variant.sku && !variant.barcode" class="text-[10px] text-blue-400 dark:text-blue-500 mt-1 flex items-center gap-1">
                📌 SKU: <span class="font-mono bg-blue-50 dark:bg-blue-900/20 px-1.5 py-0.5 rounded">{{ variant.sku }}</span>
                <span class="text-gray-400">|</span>
                <button type="button" @click="generateVariantBarcode(index)" class="text-green-500 hover:text-green-700 text-[10px] font-medium">Generate Barcode</button>
            </div>
            <div v-if="variant.barcode && !variant.sku" class="text-[10px] text-green-400 dark:text-green-500 mt-1 flex items-center gap-1">
                📊 Barcode: <span class="font-mono bg-green-50 dark:bg-green-900/20 px-1.5 py-0.5 rounded">{{ variant.barcode }}</span>
                <span class="text-gray-400">|</span>
                <button type="button" @click="generateVariantSKU(index)" class="text-blue-500 hover:text-blue-700 text-[10px] font-medium">Generate SKU</button>
            </div>
            <div v-if="variant.sku && variant.barcode" class="text-[10px] text-gray-500 dark:text-gray-400 mt-1 flex items-center gap-2 flex-wrap">
                <span>📌 SKU: <span class="font-mono bg-gray-100 dark:bg-gray-700/50 px-1.5 py-0.5 rounded">{{ variant.sku }}</span></span>
                <span>|</span>
                <span>📊 Barcode: <span class="font-mono bg-gray-100 dark:bg-gray-700/50 px-1.5 py-0.5 rounded">{{ variant.barcode }}</span></span>
            </div>
        </div>
    </div>
</div>






                                            <!-- Return Policy Card -->
                                            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition-shadow p-4 sm:p-5 md:p-6">
                                                <div class="flex items-center gap-2 mb-3 sm:mb-4">
                                                    <div class="p-1.5 bg-orange-100 dark:bg-orange-900/30 rounded-lg">
                                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-orange-600 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                        </svg>
                                                    </div>
                                                    <h3 class="text-sm sm:text-base font-semibold text-gray-800 dark:text-white">Return Policy</h3>
                                                </div>
                                                <textarea v-model="form.return_policy" rows="2" 
                                                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5" 
                                                    placeholder="Enter return policy..."></textarea>
                                            </div>
                                        </div>

                                        <!-- ===== RIGHT COLUMN (1/3) ===== -->
                                        <div class="space-y-4 sm:space-y-5">

                                            <!-- Category Card -->
                                            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition-shadow p-4 sm:p-5 md:p-6">
                                                <div class="flex items-center gap-2 mb-3">
                                                    <div class="p-1.5 bg-cyan-100 dark:bg-cyan-900/30 rounded-lg">
                                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-cyan-600 dark:text-cyan-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                                        </svg>
                                                    </div>
                                                    <h3 class="text-sm sm:text-base font-semibold text-gray-800 dark:text-white">Category</h3>
                                                    <span class="ml-auto text-red-500 text-xs">*</span>
                                                </div>

                                                <div v-if="selectedCategoryPath.length > 0" class="mb-3 p-2 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span class="text-xs text-gray-600 dark:text-gray-400">Selected:</span>
                                                        <span class="text-xs font-medium text-indigo-700 dark:text-indigo-400 break-words">{{ getFullCategoryPath() }}</span>
                                                        <button type="button" @click="removeCategoryLevel(selectedCategoryPath.length - 1)" 
                                                            class="text-red-500 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300 hover:bg-red-50 dark:hover:bg-red-900/20 p-1 rounded-lg transition-colors">
                                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </div>

                                                <div v-for="(level, levelIndex) in categoryLevels" :key="levelIndex" class="mb-3 last:mb-0">
                                                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1.5">
                                                        {{ levelIndex === 0 ? 'Search Category' : 'Sub Category' }}
                                                    </label>
                                                    <div :class="`category-search-container-${levelIndex} relative`">
                                                        <div class="flex gap-2">
                                                            <div class="flex-1 relative">
                                                                <input
                                                                    type="text"
                                                                    :placeholder="`Search...`"
                                                                    :value="searchTerms[levelIndex] || ''"
                                                                    @input="onSearchInput(levelIndex, $event)"
                                                                    @focus="filterCategoriesByLevel(levelIndex)"
                                                                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5 pr-8"
                                                                />
                                                                <button
                                                                    v-if="searchTerms[levelIndex]"
                                                                    type="button"
                                                                    @click="searchTerms[levelIndex] = ''; filteredCategories[levelIndex] = [...categoryLevels[levelIndex]]"
                                                                    class="absolute right-2 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300 text-xs"
                                                                >✕</button>

                                                                <div v-if="showDropdown[levelIndex] && filteredCategories[levelIndex] && filteredCategories[levelIndex].length > 0"
                                                                     class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl shadow-lg max-h-48 overflow-y-auto">
                                                                    <div v-for="category in filteredCategories[levelIndex]"
                                                                         :key="category.id"
                                                                         @click="selectFilteredCategory(levelIndex, category)"
                                                                         class="px-4 py-2.5 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 cursor-pointer text-sm text-gray-900 dark:text-white transition-colors hover:pl-5">
                                                                        {{ category.name }}
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Brand Card -->
                                            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition-shadow p-4 sm:p-5 md:p-6">
                                                <div class="flex items-center gap-2 mb-3">
                                                    <div class="p-1.5 bg-pink-100 dark:bg-pink-900/30 rounded-lg">
                                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-pink-600 dark:text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                                        </svg>
                                                    </div>
                                                    <h3 class="text-sm sm:text-base font-semibold text-gray-800 dark:text-white">Brand</h3>
                                                </div>

                                                <div class="brand-search-container relative">
                                                    <div class="flex gap-2">
                                                        <div class="flex-1 relative">
                                                            <input
                                                                type="text"
                                                                placeholder="Search brand..."
                                                                :value="brandSearchTerm"
                                                                @input="onBrandSearchInput"
                                                                @focus="filterBrands"
                                                                class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5 pr-8"
                                                            />
                                                            <button
                                                                v-if="brandSearchTerm"
                                                                type="button"
                                                                @click="clearBrandSelection"
                                                                class="absolute right-2 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300 text-xs"
                                                            >✕</button>

                                                            <div v-if="showBrandDropdown && filteredBrands && filteredBrands.length > 0"
                                                                 class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-xl shadow-lg max-h-48 overflow-y-auto">
                                                                <div v-for="brand in filteredBrands"
                                                                     :key="brand.id"
                                                                     @click="selectBrand(brand)"
                                                                     class="px-4 py-2.5 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 cursor-pointer text-sm text-gray-900 dark:text-white flex items-center gap-2.5 transition-colors hover:pl-5">
                                                                    <img v-if="brand.logo" :src="'/storage/brands/' + brand.logo" class="w-6 h-6 object-cover rounded-full" loading="lazy" />
                                                                    <span>{{ brand.name }}</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Color & Size Card -->
                                            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition-shadow p-4 sm:p-5 md:p-6">
                                                <div class="grid grid-cols-2 gap-3">
                                                    <div>
                                                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                                            <span class="w-3 h-3 rounded-full bg-red-500 inline-block"></span>
                                                            Color
                                                        </label>
                                                        <input v-model="form.color" type="text" 
                                                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5" 
                                                            placeholder="e.g., Red" />
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5 flex items-center gap-1.5">
                                                            <span class="w-3 h-3 rounded-full bg-blue-500 inline-block"></span>
                                                            Size
                                                        </label>
                                                        <input v-model="form.size" type="text" 
                                                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5" 
                                                            placeholder="e.g., S, M, L" />
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- SKU Card -->
                                            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition-shadow p-4 sm:p-5 md:p-6">
                                                <div class="flex items-center gap-2 mb-3">
                                                    <div class="p-1.5 bg-blue-100 dark:bg-blue-900/30 rounded-lg">
                                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"></path>
                                                        </svg>
                                                    </div>
                                                    <h3 class="text-sm sm:text-base font-semibold text-gray-800 dark:text-white">SKU</h3>
                                                    <span class="ml-auto text-[10px] text-gray-400 dark:text-gray-500">Optional</span>
                                                </div>
                                                <div class="flex gap-2">
                                                    <div class="flex-1">
                                                        <input 
                                                            v-model="form.sku" 
                                                            type="text" 
                                                            class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5 font-mono" 
                                                            placeholder="Enter SKU..." 
                                                        />
                                                    </div>
                                                    <button 
                                                        type="button" 
                                                        @click="generateSKU" 
                                                        class="bg-gradient-to-r from-blue-500 to-cyan-600 hover:from-blue-600 hover:to-cyan-700 text-white px-4 py-2.5 rounded-lg text-sm font-medium shadow-md hover:shadow-lg transition-all hover:scale-105 transform whitespace-nowrap"
                                                        title="Auto-generate SKU"
                                                    >
                                                        <span class="flex items-center gap-1.5">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                                                            </svg>
                                                            Generate
                                                        </span>
                                                    </button>
                                                </div>
                                                <div v-if="!isEditMode && !form.sku" class="text-[10px] text-gray-400 dark:text-gray-500 mt-2 flex items-center gap-1">
                                                    💡 Click "Generate" for auto SKU or leave empty for auto-generation on save
                                                </div>
                                                <div v-if="form.sku" class="text-xs text-blue-600 dark:text-blue-400 mt-2 font-medium flex items-center gap-1">
                                                    📌 SKU: <span class="font-mono bg-blue-50 dark:bg-blue-900/20 px-2 py-0.5 rounded">{{ form.sku }}</span>
                                                </div>
                                            </div>

                                            <!-- Pricing Card -->
                                            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition-shadow p-4 sm:p-5 md:p-6">
                                                <div class="flex items-center gap-2 mb-3">
                                                    <div class="p-1.5 bg-amber-100 dark:bg-amber-900/30 rounded-lg">
                                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                        </svg>
                                                    </div>
                                                    <h3 class="text-sm sm:text-base font-semibold text-gray-800 dark:text-white">Pricing</h3>
                                                    <span class="ml-auto text-red-500 text-xs">*</span>
                                                </div>
                                                <div class="space-y-3">
                                                    <!-- Cost Price -->
                                                    <div>
                                                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1.5">Cost Price</label>
                                                        <div class="relative">
                                                            <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-500 dark:text-gray-400 text-sm font-medium">৳</span>
                                                            <input 
                                                                v-model="form.cost_price" 
                                                                type="number" 
                                                                step="0.01"
                                                                min="0"
                                                                class="w-full pl-8 rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5" 
                                                                placeholder="0.00" 
                                                            />
                                                        </div>
                                                    </div>

                                                    <!-- Selling Price -->
                                                    <div>
                                                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1.5">Selling Price <span class="text-red-500">*</span></label>
                                                        <div class="relative">
                                                            <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-500 dark:text-gray-400 text-sm font-medium">৳</span>
                                                            <input 
                                                                v-model="form.price" 
                                                                type="number" 
                                                                required 
                                                                step="0.01"
                                                                min="0"
                                                                class="w-full pl-8 rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5" 
                                                                placeholder="0.00" 
                                                            />
                                                        </div>
                                                    </div>

                                                    <!-- Discount -->
                                                    <div>
                                                        <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1.5">Discount %</label>
                                                        <div class="relative">
                                                            <input 
                                                                v-model="form.discount_percent" 
                                                                type="number" 
                                                                step="0.01"
                                                                min="0"
                                                                max="100"
                                                                class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5 pr-8" 
                                                                placeholder="0" 
                                                            />
                                                            <span class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 dark:text-gray-500 text-sm">%</span>
                                                        </div>
                                                    </div>

                                                    <!-- Profit/Loss Information -->
                                                    <div v-if="form.cost_price && form.price" 
                                                        class="grid grid-cols-2 gap-3 p-3 bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-700/50 dark:to-gray-700/30 rounded-xl border border-gray-200 dark:border-gray-600">
                                                        <div class="text-center">
                                                            <p class="text-[10px] text-gray-500 dark:text-gray-400 font-medium uppercase tracking-wider">Profit</p>
                                                            <p :class="[
                                                                'text-sm font-bold',
                                                                parseFloat(profitAmount) > 0 ? 'text-green-600 dark:text-green-400' : 
                                                                parseFloat(profitAmount) < 0 ? 'text-red-600 dark:text-red-400' : 
                                                                'text-gray-600 dark:text-gray-400'
                                                            ]">
                                                                ৳ {{ profitAmount }}
                                                            </p>
                                                            <p class="text-[8px] text-gray-400 dark:text-gray-500 mt-0.5">
                                                                (Final Price - Cost Price)
                                                            </p>
                                                        </div>
                                                        <div class="text-center">
                                                            <p class="text-[10px] text-gray-500 dark:text-gray-400 font-medium uppercase tracking-wider">Margin</p>
                                                            <p :class="[
                                                                'text-sm font-bold',
                                                                parseFloat(profitMargin) > 0 ? 'text-green-600 dark:text-green-400' : 
                                                                parseFloat(profitMargin) < 0 ? 'text-red-600 dark:text-red-400' : 
                                                                'text-gray-600 dark:text-gray-400'
                                                            ]">
                                                                {{ profitMargin }}%
                                                            </p>
                                                            <p class="text-[8px] text-gray-400 dark:text-gray-500 mt-0.5">
                                                                (Profit / Cost Price) × 100
                                                            </p>
                                                        </div>
                                                    </div>

                                                    <!-- Final Price -->
                                                    <div class="bg-gradient-to-r from-indigo-50 to-purple-50 dark:from-indigo-900/20 dark:to-purple-900/20 p-3 rounded-xl text-center border border-indigo-200 dark:border-indigo-800">
                                                        <span class="text-xs text-gray-600 dark:text-gray-400">Final Selling Price</span>
                                                        <strong class="block text-xl sm:text-2xl text-indigo-600 dark:text-indigo-400 mt-1">৳ {{ finalPrice }}</strong>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Stock Card -->
                                            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition-shadow p-4 sm:p-5 md:p-6">
                                                <div class="flex items-center gap-2 mb-3">
                                                    <div class="p-1.5 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg">
                                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                                        </svg>
                                                    </div>
                                                    <h3 class="text-sm sm:text-base font-semibold text-gray-800 dark:text-white">Stock</h3>
                                                    <span class="ml-auto text-red-500 text-xs">*</span>
                                                </div>
                                                <input v-model="form.stock_quantity" type="number" required 
                                                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5" 
                                                    placeholder="Available stock" />
                                                <div v-if="form.stock_quantity <= LOW_STOCK_THRESHOLD && form.stock_quantity > 0" 
                                                    class="mt-2 text-xs text-yellow-600 dark:text-yellow-400 flex items-center gap-1.5 bg-yellow-50 dark:bg-yellow-900/20 px-3 py-2 rounded-lg border border-yellow-200 dark:border-yellow-800">
                                                    ⚠️ Low stock warning - Only {{ form.stock_quantity }} units left
                                                </div>
                                                <div v-if="form.stock_quantity === 0 || form.stock_quantity === '0'" 
                                                    class="mt-2 text-xs text-red-600 dark:text-red-400 flex items-center gap-1.5 bg-red-50 dark:bg-red-900/20 px-3 py-2 rounded-lg border border-red-200 dark:border-red-800">
                                                    ⛔ Out of stock - Product will be marked as unavailable
                                                </div>
                                            </div>

                                            <!-- Barcode Card -->
                                            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm hover:shadow-md transition-shadow p-4 sm:p-5 md:p-6">
                                                <div class="flex items-center gap-2 mb-3">
                                                    <div class="p-1.5 bg-gray-100 dark:bg-gray-700 rounded-lg">
                                                        <svg class="w-4 h-4 sm:w-5 sm:h-5 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                                        </svg>
                                                    </div>
                                                    <h3 class="text-sm sm:text-base font-semibold text-gray-800 dark:text-white">Barcode</h3>
                                                    <span class="ml-auto text-[10px] text-gray-400 dark:text-gray-500">Optional</span>
                                                </div>
                                                <input v-model="form.barcode" type="text" 
                                                    class="w-full rounded-lg border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-shadow text-sm px-4 py-2.5 font-mono" 
                                                    placeholder="Enter barcode..." />
                                            </div>

                                            <!-- Save Button -->
                                            <button type="submit" :disabled="isLoading" 
                                                class="w-full bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 text-white py-3 sm:py-4 rounded-xl transition-all duration-200 disabled:opacity-50 font-semibold text-sm sm:text-base shadow-lg hover:shadow-xl hover:scale-[1.02] transform">
                                                <span class="flex items-center justify-center gap-2">
                                                    <svg v-if="isLoading" class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                    </svg>
                                                    <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                                                    </svg>
                                                    {{ isLoading ? 'Saving...' : (isEditMode ? 'Update Product' : 'Save Product') }}
                                                </span>
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </Transition>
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