<script setup>
import { ref, computed, onMounted } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { useThemeStore } from '@/stores/theme'; // Add this import

// Get page props
const page = usePage();
const user = computed(() => page.props.auth?.user || null);
const userInitial = computed(() => user.value?.name?.charAt(0).toUpperCase() || 'A');

// Check if sidebar should be hidden
const hideSidebar = computed(() => page.props.hideSidebar || false);

// Desktop collapse state (lg+ only: toggles w-72 <-> w-20)
const sidebarOpen = ref(true);

// Mobile drawer state (below lg: toggles hidden <-> visible overlay)
const mobileSidebarOpen = ref(false);

const closeMobileSidebar = () => {
    mobileSidebarOpen.value = false;
};

// Theme store
const themeStore = useThemeStore()
const isDark = computed(() => themeStore.isDark)

const toggleDarkMode = () => {
    themeStore.toggleTheme()
}

// Initialize theme when component mounts
onMounted(() => {
    themeStore.init()
})

// Menu items with all routes
const menuItems = [
    { icon: '🏠', name: 'Dashboard', route: 'dashboard', href: route('dashboard') },
    { icon: '👤', name: 'Users', route: 'users', href: route('users') },
    { icon: '➕', name: 'Add Product', route: 'add-product', href: route('add-product') },
    { icon: '📂', name: 'Categories', route: 'categories', href: route('categories') },
    { icon: '🏷️', name: 'Brands', route: 'brands', href: route('brands') },
    { icon: '💰', name: 'Sales', route: 'sales', href: route('sales') },
    { icon: '⚙️', name: 'Settings', route: 'settings', href: route('settings') },
    { icon: '📊', name: 'Reports', route: 'reports', href: route('reports') },
];

// Bottom menu items
const bottomMenuItems = [
    { icon: '🔔', name: 'Notifications', route: 'notifications', href: route('notifications') },
    { icon: '❓', name: 'Help', route: 'help', href: route('help') },
];

// Log for debugging
onMounted(() => {
    console.log('🔍 Sidebar visibility check:', {
        hideSidebar: hideSidebar.value,
        currentRoute: route().current(),
        user: user.value
    });
});
</script>

<template>
    <div class="flex min-h-screen bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-800">

        <!-- Mobile backdrop - only below lg, only when drawer is open -->
        <div v-if="!hideSidebar && mobileSidebarOpen" @click="closeMobileSidebar"
            class="fixed inset-0 bg-black/50 backdrop-blur-sm z-30 lg:hidden"></div>

        <!-- Sidebar -->
        <!--
            Mobile (below lg): fixed drawer, always full w-72, hidden off-screen via
            -translate-x-full unless mobileSidebarOpen is true.
            Desktop (lg+): always visible (translate-x-0), width toggles w-72/w-20
            based on the sidebarOpen collapse state.
        -->
        <aside v-if="!hideSidebar" :class="[
            sidebarOpen ? 'lg:w-72' : 'lg:w-20',
            'w-72',
            mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
        ]"
            class="bg-gradient-to-b from-gray-900 to-gray-800 text-white shadow-2xl transition-all duration-300 ease-in-out fixed h-full z-40 flex flex-col">
            <!-- Sidebar Header -->
            <div class="flex items-center justify-between h-20 px-5 border-b border-gray-700/50 shrink-0">
                <div v-if="sidebarOpen" class="flex items-center gap-3">
                    <div>
                        <h1
                            class="text-xl font-bold bg-gradient-to-r from-white to-gray-300 bg-clip-text text-transparent">
                            AdminPanel
                        </h1>
                        <p class="text-xs text-gray-400">Ecommerce Management</p>
                    </div>
                </div>

                <!-- Mobile: close (X) button for the drawer -->
                <button @click="closeMobileSidebar" class="lg:hidden text-gray-400 hover:text-white transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                        </path>
                    </svg>
                </button>

                <!-- Desktop only: collapse/expand toggle -->
                <button @click="sidebarOpen = !sidebarOpen"
                    class="hidden lg:inline-flex text-gray-400 hover:text-white transition-all duration-200 hover:scale-110">
                    <svg v-if="sidebarOpen" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 19l-7-7 7-7m8 14l-7-7 7-7"></path>
                    </svg>
                    <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 5l7 7-7 7M5 5l7 7-7 7"></path>
                    </svg>
                </button>
            </div>

            <!-- Scrollable content: main nav + bottom menu together, so nothing overlaps on short screens -->
            <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain">
                <!-- Sidebar Menu -->
                <nav class="mt-6 px-4 space-y-1.5">
                    <template v-for="item in menuItems" :key="item.name">
                        <Link :href="item.href" @click="closeMobileSidebar"
                            class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition-all duration-200 group"
                            :class="{ 'bg-white/10 shadow-lg': route().current(item.route) }">
                            <span class="text-xl group-hover:scale-110 transition-transform">{{ item.icon }}</span>
                            <span v-if="sidebarOpen" class="font-medium">{{ item.name }}</span>
                            <div v-if="sidebarOpen" class="ml-auto opacity-0 group-hover:opacity-100 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5l7 7-7 7">
                                    </path>
                                </svg>
                            </div>
                        </Link>
                    </template>
                </nav>

                <!-- Bottom Menu -->
                <div class="mt-6 mb-4 px-4 pt-4 border-t border-gray-700/50 space-y-1.5">
                    <template v-for="item in bottomMenuItems" :key="item.name">
                        <Link :href="item.href" @click="closeMobileSidebar"
                            class="flex items-center gap-3 px-4 py-3 rounded-xl hover:bg-white/10 transition-all duration-200 group"
                            :class="{ 'bg-white/10 shadow-lg': route().current(item.route) }">
                            <span class="text-xl">{{ item.icon }}</span>
                            <span v-if="sidebarOpen" class="font-medium">{{ item.name }}</span>
                        </Link>
                    </template>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 min-w-0 transition-all duration-300 ease-in-out" :class="{
            'lg:ml-72': !hideSidebar && sidebarOpen,
            'lg:ml-20': !hideSidebar && !sidebarOpen,
        }">
            <!-- Top Navbar -->
            <nav
                class="bg-white/80 backdrop-blur-md border-b border-gray-200 dark:bg-gray-900/80 dark:border-gray-700 sticky top-0 z-20 shadow-sm">
                <div class="px-6 py-3">
                    <div class="flex justify-between items-center">

                        <!-- Left Side -->
                        <div class="flex items-center gap-4">
                            <!-- Mobile menu button: opens the drawer, desktop collapse lives in the sidebar itself -->
                            <button v-if="!hideSidebar" @click="mobileSidebarOpen = !mobileSidebarOpen"
                                class="lg:hidden p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                                <svg class="w-6 h-6 dark:text-white" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16"></path>
                                </svg>
                            </button>

                            <!-- Breadcrumb -->
                            <div class="hidden md:flex items-center gap-2 text-sm">
                                <span class="text-gray-500 dark:text-gray-400">Home</span>
                                <svg class="w-4 h-4 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5l7 7-7 7">
                                    </path>
                                </svg>
                                <span class="text-gray-700 dark:text-gray-300 font-medium">{{ hideSidebar ? 'My Profile'
                                    :
                                    'Admin Panel' }}</span>
                            </div>
                        </div>

                        <!-- Right Side -->
                        <div class="flex items-center gap-4">
                            <!-- Dark Mode Toggle -->
                            <button @click="toggleDarkMode"
                                class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-all duration-300 text-gray-600 dark:text-gray-400 hover:text-yellow-500 dark:hover:text-yellow-400"
                                :title="isDark ? 'Switch to Light Mode' : 'Switch to Dark Mode'">
                                <!-- Sun Icon (shown in dark mode) -->
                                <svg v-if="isDark" xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>

                                <!-- Moon Icon (shown in light mode) -->
                                <svg v-else xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                                </svg>
                            </button>

                            <!-- Notifications -->
                            <button v-if="!hideSidebar"
                                class="relative p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                                <svg class="w-5 h-5 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9">
                                    </path>
                                </svg>
                                <span class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full"></span>
                            </button>

                            <!-- User Dropdown -->
                            <Dropdown align="right" width="64">
                                <template #trigger>
                                    <button
                                        class="flex items-center gap-3 px-3 py-2 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition group">
                                        <div
                                            class="w-9 h-9 rounded-full bg-gradient-to-r from-red-500 to-red-600 text-white flex items-center justify-center font-semibold shadow-md">
                                            {{ userInitial }}
                                        </div>
                                        <div class="hidden md:block text-left">
                                            <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{
                                                user?.name || 'Guest' }}</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ user?.email || `No
                                                email` }}</p>
                                        </div>
                                        <svg class="hidden md:block w-4 h-4 text-gray-400 group-hover:text-gray-600 dark:text-gray-500 dark:group-hover:text-gray-300"
                                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 9l-7 7-7-7"></path>
                                        </svg>
                                    </button>
                                </template>

                                <template #content>
                                    <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700 md:hidden">
                                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ user?.name
                                            || 'Guest' }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ user?.email || 'No email'
                                            }}</p>
                                    </div>

                                    <!-- Profile Link -->
                                    <DropdownLink :href="route('profile.edit')" class="flex items-center gap-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z">
                                            </path>
                                        </svg>
                                        Profile
                                    </DropdownLink>

                                    <!-- Logout Link -->
                                    <DropdownLink :href="route('logout')" method="post" as="button"
                                        class="flex items-center gap-2 text-red-600">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1">
                                            </path>
                                        </svg>
                                        Log Out
                                    </DropdownLink>
                                </template>
                            </Dropdown>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Page Header (Optional) -->
            <header v-if="$slots.header"
                class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 shadow-sm">
                <div class="px-6 py-4">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main class="p-6">
                <div class="max-w-7xl mx-auto">
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>

<style scoped>
/* Custom scrollbar */
::-webkit-scrollbar {
    width: 6px;
}

::-webkit-scrollbar-track {
    background: #1f2937;
}

::-webkit-scrollbar-thumb {
    background: #4b5563;
    border-radius: 3px;
}

::-webkit-scrollbar-thumb:hover {
    background: #6b7280;
}

/* Smooth transitions */
.transition-all {
    transition-property: all;
    transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
}

/* Glass morphism effect */
.backdrop-blur-md {
    backdrop-filter: blur(12px);
}
</style>
