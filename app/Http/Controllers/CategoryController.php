<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CategoryController extends Controller
{
    /**
     * Display a listing of categories with parent and children.
     */
    public function index(Request $request)
    {
        $query = Category::query();
        
        // Search filter - includes parent and all its children
        if ($request->filled('search')) {
            $search = $request->search;
            
            // First find matching categories
            $matchingIds = Category::where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->pluck('id')
                ->toArray();
            
            // Also include parent categories of matching categories
            $parentIds = Category::whereIn('parent_id', $matchingIds)
                ->pluck('parent_id')
                ->filter()
                ->toArray();
            
            // Also include children of matching categories
            $childIds = Category::whereIn('parent_id', $matchingIds)
                ->pluck('id')
                ->toArray();
            
            // Get all related IDs (matching + parents + children)
            $allRelatedIds = array_unique(array_merge($matchingIds, $parentIds, $childIds));
            
            // Also get all ancestors of matching categories
            $ancestorIds = [];
            foreach ($matchingIds as $id) {
                $ancestors = $this->getAncestors($id);
                $ancestorIds = array_merge($ancestorIds, $ancestors);
            }
            
            $finalIds = array_unique(array_merge($allRelatedIds, $ancestorIds));
            
            if (!empty($finalIds)) {
                $query->whereIn('id', $finalIds);
            } else {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
            }
        }
        
        // Status filter - FIXED: Apply status filter first
        $statusFilter = $request->filled('status') && $request->status !== '' ? $request->status : null;
        
        // Get categories based on status filter
        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }
        
        // Sorting
        $sortBy = $request->get('sort_by', 'name');
        $sortDirection = $request->get('sort_direction', 'asc');
        
        $allowedSorts = ['name', 'created_at', 'status'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDirection);
        } else {
            $query->orderBy('name', 'asc');
        }
        
        // Get categories with applied filters
        $filteredCategories = $query->get();
        
        // If status filter is applied, we need to include parent categories
        // even if they have different status, to maintain hierarchy
        if ($statusFilter) {
            $allCategoryIds = $filteredCategories->pluck('id')->toArray();
            $parentIds = [];
            
            // Get parent IDs for all filtered categories
            foreach ($filteredCategories as $category) {
                $ancestors = $this->getAncestors($category->id);
                $parentIds = array_merge($parentIds, $ancestors);
            }
            
            $parentIds = array_unique($parentIds);
            
            // Get parent categories (including those with different status)
            if (!empty($parentIds)) {
                $parentCategories = Category::whereIn('id', $parentIds)->get();
                $allCategories = $filteredCategories->merge($parentCategories)->unique('id');
            } else {
                $allCategories = $filteredCategories;
            }
        } else {
            $allCategories = $filteredCategories;
        }
        
        // Build hierarchical structure
        $hierarchicalCategories = $this->buildHierarchy($allCategories);
        
        // Flatten hierarchy for pagination (only show categories that match the status filter)
        $flattened = $this->flattenHierarchyWithFilter($hierarchicalCategories, $statusFilter);
        
        // Paginate the flattened data
        $perPage = 12;
        $currentPage = $request->get('page', 1);
        $offset = ($currentPage - 1) * $perPage;
        
        $paginatedItems = array_slice($flattened, $offset, $perPage);
        $total = count($flattened);
        $lastPage = max(1, ceil($total / $perPage));
        
        // Generate pagination links
        $links = $this->generatePaginationLinks($currentPage, $lastPage, $request->all());
        
        // Create pagination structure
        $pagination = [
            'current_page' => $currentPage,
            'last_page' => $lastPage,
            'per_page' => $perPage,
            'total' => $total,
            'data' => $paginatedItems,
            'links' => $links
        ];
        
        return Inertia::render('Categories', [
            'categories' => $pagination
        ]);
    }
    
    /**
     * Get all ancestors of a category.
     */
    private function getAncestors($categoryId, $ancestors = [])
    {
        $category = Category::find($categoryId);
        if ($category && $category->parent_id) {
            $ancestors[] = $category->parent_id;
            return $this->getAncestors($category->parent_id, $ancestors);
        }
        return $ancestors;
    }
    
    /**
     * Build hierarchical structure from flat categories.
     */
    private function buildHierarchy($categories, $parentId = null)
    {
        $result = [];
        foreach ($categories as $category) {
            if ($category->parent_id == $parentId) {
                $children = $this->buildHierarchy($categories, $category->id);
                if ($children) {
                    $category->children = $children;
                }
                $result[] = $category;
            }
        }
        return $result;
    }
    
    /**
     * Flatten hierarchy for pagination with status filter.
     * Only includes categories that match the status filter (parent categories are included for hierarchy but not shown in list).
     */
    private function flattenHierarchyWithFilter($categories, $statusFilter = null, $level = 0, $result = [])
    {
        foreach ($categories as $category) {
            // Only add category to result if it matches the status filter (or no filter)
            if (!$statusFilter || $category->status === $statusFilter) {
                $category->level = $level;
                $category->display_name = str_repeat('—', $level) . ' ' . $category->name;
                $result[] = $category;
            }
            
            // Process children regardless (to maintain hierarchy)
            if (isset($category->children) && !empty($category->children)) {
                $result = $this->flattenHierarchyWithFilter($category->children, $statusFilter, $level + 1, $result);
            }
        }
        return $result;
    }
    
    /**
     * Generate pagination links with query parameters.
     */
    private function generatePaginationLinks($currentPage, $lastPage, $queryParams = [])
    {
        $links = [];
        
        // Remove page from query params for links
        unset($queryParams['page']);
        
        // Build query string
        $queryString = !empty($queryParams) ? '&' . http_build_query($queryParams) : '';
        
        // Previous link
        $links[] = [
            'url' => $currentPage > 1 ? "/categories?page=" . ($currentPage - 1) . $queryString : null,
            'label' => '&laquo; Previous',
            'active' => false
        ];
        
        // Page numbers (show max 5 pages)
        $start = max(1, $currentPage - 2);
        $end = min($lastPage, $currentPage + 2);
        
        if ($start > 1) {
            $links[] = [
                'url' => "/categories?page=1" . $queryString,
                'label' => '1',
                'active' => false
            ];
            if ($start > 2) {
                $links[] = [
                    'url' => null,
                    'label' => '...',
                    'active' => false
                ];
            }
        }
        
        for ($i = $start; $i <= $end; $i++) {
            $links[] = [
                'url' => "/categories?page=" . $i . $queryString,
                'label' => (string)$i,
                'active' => $i == $currentPage
            ];
        }
        
        if ($end < $lastPage) {
            if ($end < $lastPage - 1) {
                $links[] = [
                    'url' => null,
                    'label' => '...',
                    'active' => false
                ];
            }
            $links[] = [
                'url' => "/categories?page=" . $lastPage . $queryString,
                'label' => (string)$lastPage,
                'active' => false
            ];
        }
        
        // Next link
        $links[] = [
            'url' => $currentPage < $lastPage ? "/categories?page=" . ($currentPage + 1) . $queryString : null,
            'label' => 'Next &raquo;',
            'active' => false
        ];
        
        return $links;
    }
    
    /**
     * Store a newly created category.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'parent_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string|max:500',
            'status' => 'required|in:active,inactive'
        ]);
        
        try {
            $category = Category::create([
                'name' => $request->name,
                'slug' => Str::slug($request->name),
                'parent_id' => $request->parent_id ?: null,
                'description' => $request->description,
                'status' => $request->status
            ]);
            
            return redirect()->back()->with('success', 'Category "' . $category->name . '" created successfully!');
            
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to create category: ' . $e->getMessage());
        }
    }
    
    /**
     * Update the specified category.
     */
    public function update(Request $request, $id)
    {
        try {
            // Find the category
            $category = Category::findOrFail($id);
            
            // Validate
            $request->validate([
                'name' => 'required|string|max:255|unique:categories,name,' . $id,
                'parent_id' => 'nullable|exists:categories,id|different:id',
                'description' => 'nullable|string|max:500',
                'status' => 'required|in:active,inactive'
            ]);
            
            // Prevent setting self as parent
            if ($request->parent_id == $id) {
                return redirect()->back()->with('error', 'Cannot set category as its own parent!');
            }
            
            // Update the category
            $category->update([
                'name' => $request->name,
                'slug' => Str::slug($request->name),
                'parent_id' => $request->parent_id ?: null,
                'description' => $request->description,
                'status' => $request->status
            ]);
            
            return redirect()->back()->with('success', 'Category "' . $category->name . '" updated successfully!');
            
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->back()->with('error', 'Category not found!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to update category: ' . $e->getMessage());
        }
    }
    
    /**
     * Remove the specified category.
     */
    public function destroy($id)
    {
        try {
            $category = Category::findOrFail($id);
            
            // Check if category has children
            if ($category->children()->count() > 0) {
                return redirect()->back()->with('error', 'Cannot delete category that has sub-categories! Please delete child categories first.');
            }
            
            $categoryName = $category->name;
            $category->delete();
            
            return redirect()->back()->with('success', 'Category "' . $categoryName . '" deleted successfully!');
            
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to delete category: ' . $e->getMessage());
        }
    }
    
    /**
     * Check if a category is descendant of another.
     */
    private function isDescendant($potentialParentId, $categoryId)
    {
        $category = Category::find($categoryId);
        while ($category && $category->parent_id) {
            if ($category->parent_id == $potentialParentId) {
                return true;
            }
            $category = Category::find($category->parent_id);
        }
        return false;
    }

    /**
     * Get categories for dropdown (only active categories with no parent)
     */
    public function getCategoriesList()
    {
        $categories = Category::whereNull('parent_id')
            ->where('status', 'active')
            ->orderBy('name', 'asc')
            ->get();
        
        return response()->json([
            'success' => true,
            'categories' => $categories
        ]);
    }

    /**
     * Get subcategories for dropdown based on parent ID (only direct children)
     */
    public function getSubCategoriesList($id)
    {
        $subcategories = Category::where('parent_id', $id)
            ->where('status', 'active')
            ->orderBy('name', 'asc')
            ->get();
        
        return response()->json([
            'success' => true,
            'subcategories' => $subcategories
        ]);
    }

    /**
     * Get all active categories (flat structure for multi-level dropdown)
     * This returns all active categories regardless of parent level
     * Frontend will handle the hierarchical display
     */
    public function getAllCategories()
    {
        $categories = Category::where('status', 'active')
            ->orderBy('name', 'asc')
            ->get();
        
        return response()->json([
            'success' => true,
            'categories' => $categories
        ]);
    }
}