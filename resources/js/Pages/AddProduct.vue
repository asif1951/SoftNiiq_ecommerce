<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { Link } from '@inertiajs/vue3'
import axios from 'axios'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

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

// Debounce timer
let searchTimeout = null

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
    return products.value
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

// Fetch all products with backend filters (without loading indicator)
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
    setTimeout(() => {
        showToast.value = false
    }, 3000)
}

const handleImages = async (event) => {
    const files = Array.from(event.target.files)
    for (const file of files) {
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
    <AuthenticatedLayout>
        <template #header>
            <div class="bg-white border-b border-gray-200 -mt-6 -mx-4 px-4 sm:px-6 lg:px-8 py-4 sm:py-5 shadow-sm">
                <div class="max-w-7xl mx-auto">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                        <div>
                            <h2 class="text-xl sm:text-2xl font-semibold text-gray-800">
                                Products Management
                            </h2>
                            <p class="text-gray-500 text-xs sm:text-sm mt-0.5">Manage your product inventory</p>
                        </div>
                        <button
                            @click="openModal"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg transition-colors duration-200 text-sm font-medium flex items-center gap-2 shadow-sm"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            Add New Product
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <div class="py-6 bg-gray-100 min-h-screen">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                
                <!-- Products Table Section -->
                <div class="bg-white rounded-lg shadow-sm">
                    <!-- Filters -->
                    <div class="p-4 border-b border-gray-200">
                        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
                            <div>
                                <input 
                                    v-model="searchTerm"
                                    type="text" 
                                    placeholder="Search products..."
                                    class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                                />
                            </div>
                            <div>
                                <select 
                                    v-model="selectedCategoryFilter"
                                    class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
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
                                    class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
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
                                    placeholder="Min Price (৳)"
                                    class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                                />
                            </div>
                            <div>
                                <input 
                                    v-model="maxPrice"
                                    type="number" 
                                    placeholder="Max Price (৳)"
                                    class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                                />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mt-3">
                            <div>
                                <select 
                                    v-model="itemsPerPage"
                                    class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                                    @change="currentPage = 1"
                                >
                                    <option :value="10">10 per page</option>
                                    <option :value="25">25 per page</option>
                                    <option :value="50">50 per page</option>
                                    <option :value="100">100 per page</option>
                                </select>
                            </div>
                        </div>
                        <div v-if="searchTerm || selectedCategoryFilter || selectedBrandFilter || minPrice || maxPrice" class="mt-3 text-right">
                            <button @click="resetFilters" class="text-sm text-indigo-600 hover:text-indigo-700">Clear Filters</button>
                        </div>
                    </div>
                    
                    <!-- Products Table (No Loading Indicator) -->
                    <div v-if="filteredProducts.length === 0" class="text-center py-12 text-gray-500">
                        No products found
                    </div>
                    
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product Name</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Brand</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Variants</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="product in paginatedProducts" :key="product.id" class="hover:bg-gray-50">
                                    <td class="px-4 py-3">
                                        <img 
                                            v-if="product.image_url" 
                                            :src="product.image_url" 
                                            :alt="product.product_name"
                                            class="w-10 h-10 object-cover rounded"
                                        />
                                        <div v-else class="w-10 h-10 bg-gray-100 rounded flex items-center justify-center">
                                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="text-sm font-medium text-gray-900">{{ product.product_name }}</div>
                                        <div class="text-xs text-gray-500">{{ product.short_description?.substring(0, 50) }}...</div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ getCategoryName(product.category) }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ getBrandName(product.brand) }}</td>
                                    <td class="px-4 py-3">
                                        <div class="text-sm font-semibold text-indigo-600">৳ {{ parseFloat(product.final_price || product.price).toFixed(2) }}</div>
                                        <div v-if="product.discount_percent > 0" class="text-xs text-gray-400 line-through">৳ {{ parseFloat(product.price).toFixed(2) }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span :class="[
                                            'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium',
                                            product.stock_quantity > 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                        ]">
                                            {{ product.stock_quantity > 0 ? `In Stock (${product.stock_quantity})` : 'Out of Stock' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span v-if="product.variants && product.variants.length > 0" class="text-xs text-gray-600">
                                            {{ product.variants.length }} variants
                                        </span>
                                        <span v-else class="text-xs text-gray-400">No variants</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex gap-2">
                                            <button @click="editProduct(product)" class="text-indigo-600 hover:text-indigo-900">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </button>
                                            <button 
                                                @click="deleteProduct(product.id)" 
                                                :disabled="deletingProductId === product.id"
                                                class="text-red-600 hover:text-red-900 disabled:opacity-50 disabled:cursor-not-allowed"
                                            >
                                                <svg v-if="deletingProductId === product.id" class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                                <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <div v-if="filteredProducts.length > 0" class="px-4 py-3 border-t border-gray-200 flex items-center justify-between">
                        <div class="text-sm text-gray-500">
                            Showing {{ ((currentPage - 1) * itemsPerPage) + 1 }} to {{ Math.min(currentPage * itemsPerPage, filteredProducts.length) }} of {{ filteredProducts.length }} results
                        </div>
                        <div class="flex gap-2">
                            <button 
                                @click="goToPage(currentPage - 1)" 
                                :disabled="currentPage === 1"
                                class="px-3 py-1 rounded-md text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                Previous
                            </button>
                            <button 
                                v-for="page in totalPages" 
                                :key="page"
                                @click="goToPage(page)"
                                :class="[
                                    'px-3 py-1 rounded-md text-sm font-medium',
                                    currentPage === page ? 'bg-indigo-600 text-white' : 'text-gray-700 bg-white border border-gray-300 hover:bg-gray-50'
                                ]"
                            >
                                {{ page }}
                            </button>
                            <button 
                                @click="goToPage(currentPage + 1)" 
                                :disabled="currentPage === totalPages"
                                class="px-3 py-1 rounded-md text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                Next
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal -->
        <Teleport to="body">
            <div 
                v-if="showModal" 
                class="fixed inset-0 z-50 overflow-y-auto"
                @click.self="closeModal"
            >
                <div class="fixed inset-0 bg-black/50 backdrop-blur-sm transition-opacity"></div>
                
                <div class="flex min-h-full items-center justify-center p-3 sm:p-4 md:p-6">
                    <div class="relative bg-white rounded-lg shadow-xl w-full max-w-full sm:max-w-[95%] md:max-w-[90%] lg:max-w-7xl max-h-[95vh] sm:max-h-[90vh] overflow-hidden flex flex-col animate-modal-slide">
                        
                        <!-- Modal Header -->
                        <div class="bg-gray-800 px-4 sm:px-6 py-3 sm:py-4 flex justify-between items-center sticky top-0 z-10 flex-shrink-0">
                            <div class="flex items-center gap-2 sm:gap-3">
                                <div class="w-8 h-8 sm:w-9 sm:h-9 bg-indigo-600 rounded-lg flex items-center justify-center">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                    </svg>
                                </div>
                                <div>
                                    <h2 class="text-lg sm:text-xl font-semibold text-white">
                                        {{ isEditMode ? 'Edit Product' : 'Add New Product' }}
                                    </h2>
                                    <p class="text-gray-300 text-xs mt-0.5 hidden sm:block">{{ isEditMode ? 'Update product details' : 'Fill in the product details below' }}</p>
                                </div>
                            </div>
                            <button 
                                @click="closeModal" 
                                :disabled="isLoading"
                                class="text-gray-400 hover:text-white bg-gray-700 rounded-full p-1.5 sm:p-2 transition-colors duration-200 disabled:opacity-50"
                            >
                                <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>

                        <!-- Modal Body -->
                        <div class="flex-1 overflow-y-auto p-4 sm:p-6 bg-gray-50">
                            <form @submit.prevent="submitForm">
                                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
                                    
                                    <!-- LEFT SIDE -->
                                    <div class="lg:col-span-2 space-y-4 sm:space-y-6">
                                        
                                        <!-- Product Information -->
                                        <div class="bg-white rounded-lg border border-gray-200 p-3 sm:p-4 md:p-5">
                                            <h2 class="text-base font-medium text-gray-800 mb-3 sm:mb-4 flex items-center gap-2">
                                                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                Product Information
                                            </h2>
                                            <div class="space-y-3 sm:space-y-4">
                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 mb-1">Product Name *</label>
                                                    <input v-model="form.product_name" type="text" required class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                                                </div>
                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 mb-1">Short Description</label>
                                                    <textarea v-model="form.short_description" rows="3" class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"></textarea>
                                                </div>
                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 mb-1">Full Description</label>
                                                    <textarea v-model="form.long_description" rows="5" class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"></textarea>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Images -->
                                        <div class="bg-white rounded-lg border border-gray-200 p-3 sm:p-4 md:p-5">
                                            <h2 class="text-base font-medium text-gray-800 mb-3 sm:mb-4 flex items-center gap-2">
                                                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                                </svg>
                                                Product Images
                                            </h2>
                                            
                                            <!-- Existing Images -->
                                            <div v-if="existingImages.length > 0" class="mb-4">
                                                <label class="block text-xs font-medium text-gray-600 mb-2">Existing Images (Click on image to set as main)</label>
                                                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 sm:gap-3">
                                                    <div v-for="(image, index) in existingImages" :key="image.id" class="relative group">
                                                        <img :src="image.path" class="h-20 w-full object-cover rounded-lg cursor-pointer hover:opacity-90 transition" @click="setMainExistingImage(index)" />
                                                        <span v-if="index === 0" class="absolute top-1 left-1 bg-green-500 text-white text-xs px-1.5 py-0.5 rounded">Main</span>
                                                        <button type="button" @click="removeExistingImage(index)" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 text-xs flex items-center justify-center hover:bg-red-600">✕</button>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- New Images Upload -->
                                            <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 sm:p-6 text-center hover:border-indigo-500 transition-colors">
                                                <input type="file" multiple accept="image/*" @change="handleImages" class="mx-auto text-sm" />
                                                <p class="text-xs text-gray-500 mt-2">Upload JPG, PNG or WEBP (Max 5MB each)</p>
                                            </div>
                                            
                                            <!-- New Image Previews -->
                                            <div v-if="previews.length" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2 sm:gap-3 mt-3">
                                                <div v-for="(image, index) in previews" :key="'new-' + index" class="relative group">
                                                    <img :src="image" class="h-20 w-full object-cover rounded-lg cursor-pointer hover:opacity-90 transition" @click="setMainImage(index)" />
                                                    <span v-if="index === 0 && existingImages.length === 0" class="absolute top-1 left-1 bg-green-500 text-white text-xs px-1.5 py-0.5 rounded">Main</span>
                                                    <button type="button" @click="removeImage(index)" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-5 h-5 text-xs flex items-center justify-center hover:bg-red-600">✕</button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Variants -->
                                        <div class="bg-white rounded-lg border border-gray-200 p-3 sm:p-4 md:p-5">
                                            <div class="flex justify-between items-center mb-3 sm:mb-4">
                                                <h2 class="text-base font-medium text-gray-800 flex items-center gap-2">
                                                    <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                                                    </svg>
                                                    Product Variants
                                                </h2>
                                                <button type="button" @click="addVariant" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1 rounded-md text-sm">
                                                    + Add Variant
                                                </button>
                                            </div>
                                            <div class="space-y-3">
                                                <div v-for="(variant, index) in variants" :key="variant.id" class="border border-gray-200 rounded-lg p-3 bg-gray-50">
                                                    <div class="flex justify-between items-center mb-2">
                                                        <span class="font-medium text-gray-700 text-sm">Variant #{{ index + 1 }}</span>
                                                        <button v-if="variants.length > 1" type="button" @click="removeVariant(index)" class="text-red-600 text-sm hover:text-red-700">Remove</button>
                                                    </div>
                                                    <div class="grid grid-cols-2 md:grid-cols-5 gap-2">
                                                        <input v-model="variant.color" placeholder="Color" class="rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                                        <input v-model="variant.size" placeholder="Size" class="rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                                        <input v-model="variant.stock_quantity" type="number" placeholder="Stock" class="rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                                        <input v-model="variant.price" type="number" placeholder="Price" class="rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                                        <input v-model="variant.sku" placeholder="SKU" class="rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Return Policy -->
                                        <div class="bg-white rounded-lg border border-gray-200 p-3 sm:p-4 md:p-5">
                                            <h2 class="text-base font-medium text-gray-800 mb-3 sm:mb-4 flex items-center gap-2">
                                                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                Return Policy
                                            </h2>
                                            <textarea v-model="form.return_policy" rows="3" class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"></textarea>
                                        </div>
                                    </div>
                                    
                                    <!-- RIGHT SIDE -->
                                    <div class="space-y-4 sm:space-y-6">
                                        
                                        <!-- Category Selection -->
                                        <div class="bg-white rounded-lg border border-gray-200 p-4 sm:p-5">
                                            <label class="block font-medium text-gray-700 mb-2 flex items-center gap-2 text-sm">
                                                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                                </svg>
                                                Category *
                                            </label>
                                            
                                            <div v-if="selectedCategoryPath.length > 0" class="mb-3 p-2 bg-indigo-50 rounded-md">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <span class="text-xs text-gray-600">Selected:</span>
                                                    <span class="text-sm font-medium text-indigo-700">{{ getFullCategoryPath() }}</span>
                                                    <button type="button" @click="removeCategoryLevel(selectedCategoryPath.length - 1)" class="text-red-500 hover:text-red-700">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>
                                            
                                            <div v-for="(level, levelIndex) in categoryLevels" :key="levelIndex" class="mb-3">
                                                <label class="block text-xs font-medium text-gray-600 mb-1">
                                                    {{ levelIndex === 0 ? 'Search Category' : 'Search Sub Category' }}
                                                </label>
                                                <div :class="`category-search-container-${levelIndex} relative`">
                                                    <div class="flex gap-2">
                                                        <div class="flex-1 relative">
                                                            <input 
                                                                type="text"
                                                                :placeholder="`Type to search...`"
                                                                :value="searchTerms[levelIndex] || ''"
                                                                @input="onSearchInput(levelIndex, $event)"
                                                                @focus="filterCategoriesByLevel(levelIndex)"
                                                                class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm pr-8"
                                                            />
                                                            <button 
                                                                v-if="searchTerms[levelIndex]"
                                                                type="button"
                                                                @click="searchTerms[levelIndex] = ''; filteredCategories[levelIndex] = [...categoryLevels[levelIndex]]"
                                                                class="absolute right-2 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600"
                                                            >✕</button>
                                                            
                                                            <div v-if="showDropdown[levelIndex] && filteredCategories[levelIndex] && filteredCategories[levelIndex].length > 0" 
                                                                 class="absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-y-auto">
                                                                <div v-for="category in filteredCategories[levelIndex]" 
                                                                     :key="category.id"
                                                                     @click="selectFilteredCategory(levelIndex, category)"
                                                                     class="px-3 py-2 hover:bg-indigo-50 cursor-pointer text-sm">
                                                                    {{ category.name }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Brand Selection -->
                                        <div class="bg-white rounded-lg border border-gray-200 p-4 sm:p-5">
                                            <label class="block font-medium text-gray-700 mb-2 flex items-center gap-2 text-sm">
                                                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                                </svg>
                                                Brand
                                            </label>
                                            
                                            <div class="brand-search-container relative">
                                                <div class="flex gap-2">
                                                    <div class="flex-1 relative">
                                                        <input 
                                                            type="text"
                                                            placeholder="Type to search brand..."
                                                            :value="brandSearchTerm"
                                                            @input="onBrandSearchInput"
                                                            @focus="filterBrands"
                                                            class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm pr-8"
                                                        />
                                                        <button 
                                                            v-if="brandSearchTerm"
                                                            type="button"
                                                            @click="clearBrandSelection"
                                                            class="absolute right-2 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600"
                                                        >✕</button>
                                                        
                                                        <div v-if="showBrandDropdown && filteredBrands && filteredBrands.length > 0" 
                                                             class="absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-md shadow-lg max-h-60 overflow-y-auto">
                                                            <div v-for="brand in filteredBrands" 
                                                                 :key="brand.id"
                                                                 @click="selectBrand(brand)"
                                                                 class="px-3 py-2 hover:bg-indigo-50 cursor-pointer text-sm flex items-center gap-2">
                                                                <img v-if="brand.logo" :src="'/storage/brands/' + brand.logo" class="w-6 h-6 object-cover rounded" />
                                                                <span>{{ brand.name }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Color -->
                                        <div class="bg-white rounded-lg border border-gray-200 p-4 sm:p-5">
                                            <label class="block font-medium text-gray-700 mb-2 flex items-center gap-2 text-sm">
                                                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"></path>
                                                </svg>
                                                Color
                                            </label>
                                            <input v-model="form.color" type="text" class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" placeholder="e.g., Red, Blue, Black" />
                                        </div>

                                        <!-- Size -->
                                        <div class="bg-white rounded-lg border border-gray-200 p-4 sm:p-5">
                                            <label class="block font-medium text-gray-700 mb-2 flex items-center gap-2 text-sm">
                                                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path>
                                                </svg>
                                                Size
                                            </label>
                                            <input v-model="form.size" type="text" class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" placeholder="e.g., S, M, L, XL" />
                                        </div>
                                        
                                        <!-- Pricing -->
                                        <div class="bg-white rounded-lg border border-gray-200 p-4 sm:p-5">
                                            <h2 class="font-medium text-gray-700 mb-3 flex items-center gap-2 text-sm">
                                                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                Pricing *
                                            </h2>
                                            <div class="space-y-3">
                                                <input v-model="form.price" type="number" required placeholder="Regular Price (৳)" class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                                                <input v-model="form.discount_percent" type="number" placeholder="Discount %" class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                                                <div class="bg-gray-50 p-2 rounded-md text-center border border-gray-200">
                                                    <span class="text-sm text-gray-600">Final Price: </span>
                                                    <strong class="text-lg text-indigo-600">৳ {{ finalPrice }}</strong>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Inventory -->
                                        <div class="bg-white rounded-lg border border-gray-200 p-4 sm:p-5">
                                            <label class="block font-medium text-gray-700 mb-2 flex items-center gap-2 text-sm">
                                                <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                                </svg>
                                                Stock Quantity *
                                            </label>
                                            <input v-model="form.stock_quantity" type="number" required class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" placeholder="Available stock" />
                                        </div>
                                        
                                        <!-- Barcode -->
                                        <div class="bg-white rounded-lg border border-gray-200 p-4 sm:p-5">
                                            <label class="block font-medium text-gray-700 mb-2 flex items-center gap-2 text-sm">
                                                <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                                </svg>
                                                Barcode
                                            </label>
                                            <input v-model="form.barcode" type="text" class="w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" placeholder="Product barcode" />
                                        </div>
                                        
                                        <!-- Save Button -->
                                        <button type="submit" :disabled="isLoading" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-2 rounded-md transition-colors duration-200 disabled:opacity-50 font-medium text-sm">
                                            <span class="flex items-center justify-center gap-2">
                                                <svg v-if="isLoading" class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                                <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
        </Teleport>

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
                v-if="showToast"
                :class="[
                    'fixed top-20 right-4 z-50 rounded-lg shadow-lg overflow-hidden',
                    toastType === 'success' ? 'bg-green-600' : 'bg-red-600'
                ]"
            >
                <div class="px-4 py-3 text-white">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm font-medium">{{ toastMessage }}</span>
                        <button @click="showToast = false" class="text-white hover:text-gray-200">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </transition>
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
@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}
</style>