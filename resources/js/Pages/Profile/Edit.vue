<template>
    <Head title="Profile" />

    <component :is="layout">
        <template #header>
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between w-full gap-3 sm:gap-4">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white flex flex-wrap items-center gap-2 sm:gap-3">
                        <span class="bg-gradient-to-r from-purple-600 to-blue-600 bg-clip-text text-transparent">Profile</span>
                        <span class="text-[10px] sm:text-xs font-normal text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-2 sm:px-3 py-0.5 sm:py-1 rounded-full">Settings</span>
                    </h2>
                    <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-0.5 sm:mt-1">Manage your account settings and preferences</p>
                </div>
                <div class="hidden sm:flex items-center gap-2 sm:gap-3">
                    <div class="w-1.5 h-1.5 sm:w-2 sm:h-2 rounded-full bg-green-400 animate-pulse"></div>
                    <span class="text-[10px] sm:text-xs text-gray-600 dark:text-gray-300 font-medium">Online</span>
                </div>
            </div>
        </template>

        <div class="min-h-screen bg-gradient-to-br from-gray-50 via-white to-gray-100 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900">
            <div class="py-4 sm:py-6 md:py-8 lg:py-12">
                <div class="w-full px-3 sm:px-4 md:px-6 lg:px-8">
                    
                    <!-- Profile Header Card -->
                    <div class="relative mb-6 sm:mb-8 overflow-hidden rounded-xl sm:rounded-2xl bg-gradient-to-r from-purple-600 via-blue-600 to-indigo-600 p-0.5 sm:p-1">
                        <div class="relative rounded-xl sm:rounded-2xl bg-white/10 backdrop-blur-xl p-4 sm:p-6 md:p-8">
                            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4 sm:gap-6">
                                <div class="relative flex-shrink-0">
                                    <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-xl sm:rounded-2xl bg-gradient-to-br from-purple-500 to-blue-500 flex items-center justify-center text-2xl sm:text-3xl font-bold text-white shadow-lg shadow-purple-500/30 ring-2 sm:ring-4 ring-white/20">
                                        {{ $page.props.auth.user.name?.charAt(0) || 'U' }}
                                    </div>
                                    <div class="absolute -bottom-1 -right-1 w-4 h-4 sm:w-5 sm:h-6 rounded-full bg-green-400 border-2 border-white dark:border-gray-800"></div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h3 class="text-lg sm:text-xl font-bold text-white truncate">{{ $page.props.auth.user.name }}</h3>
                                    <p class="text-white/70 text-xs sm:text-sm flex items-center gap-1.5 sm:gap-2 truncate">
                                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                        {{ $page.props.auth.user.email }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2 sm:gap-3 flex-shrink-0">
                                    <span class="px-3 sm:px-4 py-1 sm:py-2 bg-white/20 backdrop-blur-sm rounded-full text-[10px] sm:text-xs font-medium text-white border border-white/20 whitespace-nowrap">
                                        {{ $page.props.auth.user.role === 'admin' ? '👑 Admin' : '👤 Customer' }}
                                    </span>
                                </div>
                            </div>
                            <!-- Decorative elements -->
                            <div class="absolute top-0 right-0 w-24 h-24 sm:w-32 sm:h-32 bg-white/5 rounded-full blur-2xl -mr-12 sm:-mr-16 -mt-12 sm:-mt-16"></div>
                            <div class="absolute bottom-0 left-0 w-20 h-20 sm:w-24 sm:h-24 bg-purple-400/20 rounded-full blur-2xl -ml-10 sm:-ml-12 -mb-10 sm:-mb-12"></div>
                        </div>
                    </div>

                    <!-- Quick Stats -->
                    <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 mb-6 sm:mb-8">
                        <div class="group bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl p-3 sm:p-4 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 border border-gray-100 dark:border-gray-700">
                            <div class="flex items-center gap-2 sm:gap-3">
                                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-blue-50 dark:bg-blue-900/30 flex items-center justify-center group-hover:scale-110 transition-transform">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 text-blue-500 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400">Profile</p>
                                    <p class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white truncate">Complete</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="group bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl p-3 sm:p-4 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 border border-gray-100 dark:border-gray-700">
                            <div class="flex items-center gap-2 sm:gap-3">
                                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-green-50 dark:bg-green-900/30 flex items-center justify-center group-hover:scale-110 transition-transform">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 text-green-500 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400">Security</p>
                                    <p class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white truncate">Protected</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="group bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl p-3 sm:p-4 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 border border-gray-100 dark:border-gray-700">
                            <div class="flex items-center gap-2 sm:gap-3">
                                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-purple-50 dark:bg-purple-900/30 flex items-center justify-center group-hover:scale-110 transition-transform">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 text-purple-500 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400">Email</p>
                                    <p class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white truncate">Verified</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="group bg-white dark:bg-gray-800 rounded-lg sm:rounded-xl p-3 sm:p-4 shadow-sm hover:shadow-xl transition-all duration-300 hover:-translate-y-1 border border-gray-100 dark:border-gray-700">
                            <div class="flex items-center gap-2 sm:gap-3">
                                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-lg bg-orange-50 dark:bg-orange-900/30 flex items-center justify-center group-hover:scale-110 transition-transform">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 text-orange-500 dark:text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[10px] sm:text-xs text-gray-500 dark:text-gray-400">Last Login</p>
                                    <p class="text-xs sm:text-sm font-semibold text-gray-900 dark:text-white truncate">Today</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Forms Grid -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
                        <!-- Left Column -->
                        <div class="space-y-4 sm:space-y-6">
                            <!-- Profile Information -->
                            <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden hover:shadow-lg transition-all duration-300">
                                <div class="px-4 sm:px-6 py-3 sm:py-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-blue-50/50 to-purple-50/50 dark:from-blue-900/20 dark:to-purple-900/20">
                                    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-gradient-to-br from-blue-500 to-purple-500 flex items-center justify-center shadow-md shadow-blue-500/20">
                                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                        </div>
                                        <h3 class="text-sm sm:text-base font-semibold text-gray-900 dark:text-white">Personal Information</h3>
                                        <span class="ml-auto text-[10px] sm:text-xs text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-900/30 px-2 sm:px-3 py-0.5 sm:py-1 rounded-full">Verified</span>
                                    </div>
                                </div>
                                <div class="p-4 sm:p-6">
                                    <UpdateProfileInformationForm
                                        :must-verify-email="mustVerifyEmail"
                                        :status="status"
                                    />
                                </div>
                            </div>

                            <!-- Delete Account -->
                            <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-sm border-2 border-red-100/50 dark:border-red-900/30 overflow-hidden hover:shadow-lg transition-all duration-300">
                                <div class="px-4 sm:px-6 py-3 sm:py-4 border-b border-red-100/50 dark:border-red-900/30 bg-gradient-to-r from-red-50/50 to-orange-50/50 dark:from-red-900/20 dark:to-orange-900/20">
                                    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-gradient-to-br from-red-500 to-orange-500 flex items-center justify-center shadow-md shadow-red-500/20">
                                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </div>
                                        <h3 class="text-sm sm:text-base font-semibold text-gray-900 dark:text-white">Delete Account</h3>
                                        <span class="ml-auto text-[10px] sm:text-xs text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/30 px-2 sm:px-3 py-0.5 sm:py-1 rounded-full font-medium animate-pulse">⚠️ Permanent</span>
                                    </div>
                                </div>
                                <div class="p-4 sm:p-6">
                                    <DeleteUserForm />
                                </div>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="space-y-4 sm:space-y-6">
                            <!-- Update Password -->
                            <div class="bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden hover:shadow-lg transition-all duration-300">
                                <div class="px-4 sm:px-6 py-3 sm:py-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-green-50/50 to-teal-50/50 dark:from-green-900/20 dark:to-teal-900/20">
                                    <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg bg-gradient-to-br from-green-500 to-teal-500 flex items-center justify-center shadow-md shadow-green-500/20">
                                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                            </svg>
                                        </div>
                                        <h3 class="text-sm sm:text-base font-semibold text-gray-900 dark:text-white">Change Password</h3>
                                        <span class="ml-auto text-[10px] sm:text-xs text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-2 sm:px-3 py-0.5 sm:py-1 rounded-full">🔒 Security</span>
                                    </div>
                                </div>
                                <div class="p-4 sm:p-6">
                                    <UpdatePasswordForm />
                                </div>
                            </div>

                            <!-- Security Tips -->
                            <div class="bg-gradient-to-br from-purple-50 to-blue-50 dark:from-purple-900/20 dark:to-blue-900/20 rounded-xl sm:rounded-2xl p-4 sm:p-6 border border-purple-100 dark:border-purple-800/30">
                                <h4 class="text-sm sm:text-base font-semibold text-gray-900 dark:text-white flex items-center gap-2 mb-3 sm:mb-4">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                    </svg>
                                    Security Tips
                                </h4>
                                <div class="space-y-2 sm:space-y-3">
                                    <div class="flex items-start gap-2 sm:gap-3 text-xs sm:text-sm text-gray-600 dark:text-gray-300">
                                        <span class="text-purple-500 font-bold">•</span>
                                        <span>Use a unique password for each account</span>
                                    </div>
                                    <div class="flex items-start gap-2 sm:gap-3 text-xs sm:text-sm text-gray-600 dark:text-gray-300">
                                        <span class="text-purple-500 font-bold">•</span>
                                        <span>Enable 2-factor authentication for extra security</span>
                                    </div>
                                    <div class="flex items-start gap-2 sm:gap-3 text-xs sm:text-sm text-gray-600 dark:text-gray-300">
                                        <span class="text-purple-500 font-bold">•</span>
                                        <span>Update your password every 90 days</span>
                                    </div>
                                    <div class="flex items-start gap-2 sm:gap-3 text-xs sm:text-sm text-gray-600 dark:text-gray-300">
                                        <span class="text-purple-500 font-bold">•</span>
                                        <span>Never share your password with anyone</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="mt-6 sm:mt-8 text-center">
                        <p class="text-[10px] sm:text-xs text-gray-400 dark:text-gray-500">
                            🔐 Your account is protected with industry-standard security measures
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </component>
</template>

<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';

defineProps({
    mustVerifyEmail: Boolean,
    status: String,
});

const page = usePage();

// Dynamic layout based on user role
const layout = computed(() => {
    return page.props.auth.user.role === 'admin' 
        ? AuthenticatedLayout 
        : AppLayout;
});
</script>

<style scoped>
/* Smooth animations */
* {
    transition: all 0.2s ease;
}

/* Glass morphism effect for header */
.backdrop-blur-xl {
    backdrop-filter: blur(20px);
}

/* Animated gradient background */
.bg-gradient-to-br {
    background-attachment: fixed;
}

/* Card hover effects */
.bg-white,
.bg-gray-800 {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Mobile */
@media (max-width: 640px) {
    .py-8 {
        padding-top: 1rem;
        padding-bottom: 1rem;
    }
    
    .grid-cols-2 {
        gap: 0.75rem;
    }
    
    .px-4 {
        padding-left: 1rem;
        padding-right: 1rem;
    }
}

/* Tablet */
@media (min-width: 641px) and (max-width: 1024px) {
    .grid-cols-2 {
        gap: 1rem;
    }
}

/* Dark mode specific fixes */
.dark .bg-white {
    background: #1f2937 !important;
}

.dark .bg-gray-50 {
    background: #374151 !important;
}

.dark .border-gray-100 {
    border-color: rgba(75, 85, 99, 0.3) !important;
}

.dark .text-gray-900 {
    color: #f3f4f6 !important;
}

.dark .text-gray-600 {
    color: #d1d5db !important;
}

/* Child component dark mode fixes */
:deep(.dark label) {
    color: #e5e7eb !important;
}

:deep(.dark .text-gray-700),
:deep(.dark .text-gray-600),
:deep(.dark .text-gray-500) {
    color: #d1d5db !important;
}

:deep(.dark input),
:deep(.dark textarea),
:deep(.dark select) {
    background: #1f2937 !important;
    border-color: #4b5563 !important;
    color: #f3f4f6 !important;
}

:deep(.dark input:focus),
:deep(.dark textarea:focus),
:deep(.dark select:focus) {
    background: #1f2937 !important;
    border-color: #6c8cff !important;
    box-shadow: 0 0 0 4px rgba(108, 140, 255, 0.15) !important;
}

:deep(input),
:deep(textarea),
:deep(select) {
    border-radius: 10px !important;
    border: 2px solid #e5e7eb !important;
    padding: 0.5rem 0.75rem !important;
    padding-left: 2.2rem !important;
    transition: all 0.2s ease !important;
    font-size: 0.875rem !important;
    background: #fafafa !important;
    color: #1f2937 !important;
    width: 100% !important;
    min-height: 42px !important;
}

:deep(input:focus),
:deep(textarea:focus),
:deep(select:focus) {
    border-color: #6c8cff !important;
    box-shadow: 0 0 0 4px rgba(108, 140, 255, 0.1) !important;
    background: #ffffff !important;
    outline: none !important;
}

:deep(input::placeholder),
:deep(textarea::placeholder),
:deep(select::placeholder) {
    color: #9ca3af !important;
    font-size: 0.875rem !important;
}

:deep(.dark input::placeholder),
:deep(.dark textarea::placeholder),
:deep(.dark select::placeholder) {
    color: #6b7280 !important;
}

/* Mobile input fixes */
@media (max-width: 640px) {
    :deep(input),
    :deep(textarea),
    :deep(select) {
        padding-left: 2rem !important;
        padding-right: 0.75rem !important;
        font-size: 16px !important;
        min-height: 44px !important;
        border-radius: 10px !important;
    }
    
    :deep(input::placeholder),
    :deep(textarea::placeholder),
    :deep(select::placeholder) {
        font-size: 14px !important;
    }
    
    :deep(.btn-primary),
    :deep(button[type="submit"]) {
        padding: 0.5rem 1rem !important;
        font-size: 0.75rem !important;
        min-height: 40px !important;
    }
}

/* Tablet */
@media (min-width: 641px) and (max-width: 1024px) {
    :deep(input),
    :deep(textarea),
    :deep(select) {
        padding-left: 2.5rem !important;
        min-height: 46px !important;
        font-size: 0.875rem !important;
    }
    
    :deep(.btn-primary),
    :deep(button[type="submit"]) {
        padding: 0.6rem 1.5rem !important;
        font-size: 0.8rem !important;
    }
}

/* Desktop */
@media (min-width: 1025px) {
    :deep(input),
    :deep(textarea),
    :deep(select) {
        padding-left: 2.8rem !important;
        min-height: 50px !important;
        font-size: 0.95rem !important;
        border-radius: 12px !important;
    }
    
    :deep(.btn-primary),
    :deep(button[type="submit"]) {
        padding: 0.7rem 2rem !important;
        font-size: 0.9rem !important;
    }
}

:deep(button[type="submit"]) {
    background: linear-gradient(135deg, #6c8cff 0%, #8b7cff 100%) !important;
    border: none !important;
    color: white !important;
    font-weight: 600 !important;
    border-radius: 50px !important;
    box-shadow: 0 4px 15px rgba(108, 140, 255, 0.35) !important;
    transition: all 0.3s ease !important;
    position: relative !important;
    z-index: 1 !important;
}

:deep(button[type="submit"]:hover) {
    transform: translateY(-2px) !important;
    box-shadow: 0 8px 30px rgba(108, 140, 255, 0.45) !important;
}

:deep(button[type="submit"]:disabled) {
    opacity: 0.6 !important;
    cursor: not-allowed !important;
    transform: none !important;
}

/* Pulse animation for online indicator */
@keyframes pulse {
    0%, 100% {
        opacity: 1;
        transform: scale(1);
    }
    50% {
        opacity: 0.5;
        transform: scale(1.2);
    }
}

.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

/* Custom scrollbar */
::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

@media (prefers-color-scheme: dark) {
    ::-webkit-scrollbar-track {
        background: #1f2937;
    }
    ::-webkit-scrollbar-thumb {
        background: #4b5563;
    }
    ::-webkit-scrollbar-thumb:hover {
        background: #6b7280;
    }
}
</style>