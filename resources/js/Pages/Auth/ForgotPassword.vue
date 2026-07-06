<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head title="Forgot Password" />

    <AppLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <div class="p-2.5 bg-gradient-to-br from-purple-600 to-pink-600 rounded-2xl shadow-lg shadow-purple-500/30">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
                <div>
                    <h2 class="font-bold text-2xl sm:text-3xl text-gray-900 dark:text-white leading-tight">
                        Reset Password
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">We'll send you a link to reset your password</p>
                </div>
            </div>
        </template>

        <div class="min-h-[calc(100vh-200px)] py-8 sm:py-12 md:py-16 lg:py-20 bg-gradient-to-br from-indigo-50/50 via-white to-purple-50/50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900">
            <div class="max-w-md mx-auto px-4 sm:px-6 lg:px-8">
                <!-- Animated Card -->
                <div class="relative bg-white dark:bg-gray-800 overflow-hidden rounded-3xl shadow-2xl p-6 sm:p-8 md:p-10 border border-gray-100 dark:border-gray-700 hover:shadow-3xl transition-all duration-500 hover:-translate-y-2">
                    
                    <!-- Decorative Background Elements -->
                    <div class="absolute top-0 right-0 w-48 h-48 bg-gradient-to-br from-purple-500/5 to-pink-500/5 rounded-full blur-2xl -mr-24 -mt-24"></div>
                    <div class="absolute bottom-0 left-0 w-48 h-48 bg-gradient-to-tr from-blue-500/5 to-purple-500/5 rounded-full blur-2xl -ml-24 -mb-24"></div>
                    
                    <!-- Decorative Dots Pattern -->
                    <div class="absolute top-4 right-4 opacity-10">
                        <svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="4" cy="4" r="2" fill="#6c8cff"/>
                            <circle cx="16" cy="4" r="2" fill="#6c8cff"/>
                            <circle cx="28" cy="4" r="2" fill="#6c8cff"/>
                            <circle cx="4" cy="16" r="2" fill="#6c8cff"/>
                            <circle cx="16" cy="16" r="2" fill="#6c8cff"/>
                            <circle cx="28" cy="16" r="2" fill="#6c8cff"/>
                            <circle cx="4" cy="28" r="2" fill="#6c8cff"/>
                            <circle cx="16" cy="28" r="2" fill="#6c8cff"/>
                            <circle cx="28" cy="28" r="2" fill="#6c8cff"/>
                        </svg>
                    </div>

                    <!-- Icon with Animation -->
                    <div class="flex justify-center mb-6">
                        <div class="relative">
                            <div class="absolute inset-0 rounded-full bg-gradient-to-r from-purple-500 to-pink-500 blur-xl opacity-20 animate-pulse"></div>
                            <div class="relative w-20 h-20 rounded-full bg-gradient-to-br from-purple-500 to-pink-500 flex items-center justify-center shadow-xl shadow-purple-500/30">
                                <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- Title -->
                    <h3 class="text-center text-xl font-bold text-gray-900 dark:text-white mb-2">
                        Forgot Password?
                    </h3>
                    <p class="text-center text-sm text-gray-500 dark:text-gray-400 mb-6">
                        Enter your email and we'll send you a reset link
                    </p>

                    <!-- status message -->
                    <div v-if="status" class="mb-6 font-medium text-sm text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-900/20 px-4 py-3 rounded-2xl border border-emerald-200 dark:border-emerald-800/30 flex items-center gap-2 animate-fade-in">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        {{ status }}
                    </div>

                    <form @submit.prevent="submit" class="space-y-5">
                        <div class="space-y-1.5">
                            <InputLabel for="email" value="Email Address" class="text-sm font-semibold text-gray-700 dark:text-gray-300" />
                            <div class="relative group">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none z-10">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 text-gray-400 dark:text-gray-500 group-focus-within:text-purple-500 transition-colors duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                </div>
                                <TextInput
                                    id="email"
                                    type="email"
                                    class="block w-full pl-8 sm:pl-9 md:pl-10 pr-3 py-2.5 sm:py-3 bg-gray-50 dark:bg-gray-900/50 border-2 border-gray-200 dark:border-gray-700 rounded-2xl focus:border-purple-500 dark:focus:border-purple-400 focus:ring-4 focus:ring-purple-500/20 dark:focus:ring-purple-400/20 transition-all duration-300 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-sm sm:text-base"
                                    v-model="form.email"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="your@email.com"
                                />
                                <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none opacity-0 group-focus-within:opacity-100 transition-opacity duration-300">
                                    <svg class="w-4 h-4 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                            </div>
                            <InputError class="mt-1" :message="form.errors.email" />
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mt-6 gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                            <div class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 order-2 sm:order-1 text-center sm:text-left">
                                <span>Remember your password?</span>
                                <a :href="route('login')" class="text-purple-600 dark:text-purple-400 hover:text-purple-800 dark:hover:text-purple-300 font-semibold hover:underline transition-colors ml-1">Sign in</a>
                            </div>
                            <PrimaryButton
                                :class="{ 'opacity-60 cursor-not-allowed': form.processing }"
                                :disabled="form.processing"
                                class="w-full sm:w-auto relative group overflow-hidden justify-center rounded-2xl"
                            >
                                <span class="flex items-center justify-center gap-2 relative z-10 text-sm sm:text-base">
                                    <svg v-if="!form.processing" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                    <svg v-else class="w-4 h-4 sm:w-5 sm:h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    {{ form.processing ? 'Sending...' : 'Send Reset Link' }}
                                </span>
                                <span class="absolute inset-0 bg-gradient-to-r from-purple-600 via-pink-600 to-blue-600 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></span>
                                <span class="absolute inset-0 bg-gradient-to-r from-purple-600 to-blue-600"></span>
                            </PrimaryButton>
                        </div>
                    </form>

                    <!-- Footer Text -->
                    <div class="mt-6 text-center">
                        <p class="text-[10px] sm:text-xs text-gray-400 dark:text-gray-500">
                            🔒 Your information is secure and encrypted
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Smooth animations */
* {
    transition: all 0.2s ease;
}

/* Card hover effect */
.bg-white {
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Shadow 3xl */
.shadow-3xl {
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
}

/* Fade in animation */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-fade-in {
    animation: fadeIn 0.5s ease-out;
}

/* Dark mode fixes */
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

/* Primary button */
:deep(.btn-primary),
:deep(button[type="submit"]) {
    background: linear-gradient(135deg, #6c8cff 0%, #8b7cff 100%) !important;
    border: none !important;
    color: white !important;
    font-weight: 600 !important;
    padding: 0.7rem 1.8rem !important;
    border-radius: 16px !important;
    box-shadow: 0 4px 20px rgba(108, 140, 255, 0.35) !important;
    transition: all 0.3s ease !important;
    position: relative !important;
    z-index: 1 !important;
    font-size: 0.9rem !important;
    letter-spacing: 0.02em;
}

:deep(.btn-primary:hover),
:deep(button[type="submit"]:hover) {
    transform: translateY(-3px) scale(1.02) !important;
    box-shadow: 0 8px 35px rgba(108, 140, 255, 0.45) !important;
}

:deep(.btn-primary:active),
:deep(button[type="submit"]:active) {
    transform: translateY(0) scale(0.98) !important;
}

:deep(.btn-primary:disabled),
:deep(button[type="submit"]:disabled) {
    opacity: 0.6 !important;
    cursor: not-allowed !important;
    transform: none !important;
}

/* Input styles */
:deep(input),
:deep(textarea),
:deep(select) {
    border-radius: 16px !important;
    border: 2px solid #e5e7eb !important;
    padding: 0.6rem 0.75rem !important;
    padding-left: 2.2rem !important;
    transition: all 0.3s ease !important;
    font-size: 0.9rem !important;
    background: #fafafa !important;
    color: #1f2937 !important;
    width: 100% !important;
    min-height: 46px !important;
}

:deep(input:focus),
:deep(textarea:focus),
:deep(select:focus) {
    border-color: #7c8cff !important;
    box-shadow: 0 0 0 4px rgba(108, 140, 255, 0.15) !important;
    background: #ffffff !important;
    outline: none !important;
}

:deep(input::placeholder),
:deep(textarea::placeholder),
:deep(select::placeholder) {
    color: #9ca3af !important;
    font-size: 0.875rem !important;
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
    border-color: #7c8cff !important;
    box-shadow: 0 0 0 4px rgba(108, 140, 255, 0.15) !important;
}

:deep(.dark input::placeholder),
:deep(.dark textarea::placeholder),
:deep(.dark select::placeholder) {
    color: #6b7280 !important;
}

:deep(.dark label) {
    color: #e5e7eb !important;
}

:deep(.dark .text-gray-700),
:deep(.dark .text-gray-600),
:deep(.dark .text-gray-500) {
    color: #d1d5db !important;
}

/* Animation */
@keyframes spin {
    from {
        transform: rotate(0deg);
    }
    to {
        transform: rotate(360deg);
    }
}

.animate-spin {
    animation: spin 1s linear infinite;
}

/* Pulse animation for icon background */
@keyframes pulse {
    0%, 100% {
        opacity: 0.2;
        transform: scale(1);
    }
    50% {
        opacity: 0.4;
        transform: scale(1.1);
    }
}

.animate-pulse {
    animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

/* ===== RESPONSIVE BREAKPOINTS ===== */

/* Mobile First – extra small devices (<= 480px) */
@media (max-width: 480px) {
    .py-8 {
        padding-top: 1.5rem;
        padding-bottom: 1.5rem;
    }
    .p-6 {
        padding: 1.25rem !important;
        border-radius: 20px !important;
    }
    :deep(.btn-primary),
    :deep(button[type="submit"]) {
        width: 100% !important;
        padding: 0.6rem 1.2rem !important;
        font-size: 0.85rem !important;
        min-height: 44px !important;
    }
    .flex.flex-col.sm\:flex-row {
        gap: 0.75rem;
    }
    .text-sm.text-gray-600 {
        font-size: 0.85rem;
        line-height: 1.6;
    }
    .mb-6 {
        margin-bottom: 1.25rem;
    }
    .w-20 {
        width: 4rem;
        height: 4rem;
    }
    .w-10 {
        width: 2.5rem;
        height: 2.5rem;
    }
    :deep(input),
    :deep(textarea),
    :deep(select) {
        min-height: 44px !important;
        font-size: 16px !important;
        padding-left: 2rem !important;
    }
}

/* Small devices – mobile (481px - 640px) */
@media (min-width: 481px) and (max-width: 640px) {
    .py-8 {
        padding-top: 2rem;
        padding-bottom: 2rem;
    }
    .p-6 {
        padding: 1.5rem !important;
        border-radius: 22px !important;
    }
    :deep(.btn-primary),
    :deep(button[type="submit"]) {
        width: 100% !important;
        padding: 0.65rem 1.4rem !important;
        min-height: 46px !important;
    }
    .flex.flex-col.sm\:flex-row {
        gap: 0.75rem;
    }
    :deep(input),
    :deep(textarea),
    :deep(select) {
        min-height: 46px !important;
        font-size: 16px !important;
        padding-left: 2rem !important;
    }
}

/* Medium devices – tablets (641px - 1024px) */
@media (min-width: 641px) and (max-width: 1024px) {
    .py-12 {
        padding-top: 3rem;
        padding-bottom: 3rem;
    }
    .p-8 {
        padding: 2rem !important;
        border-radius: 26px !important;
    }
    :deep(.btn-primary),
    :deep(button[type="submit"]) {
        padding: 0.65rem 1.6rem !important;
        min-height: 48px !important;
        font-size: 0.85rem !important;
    }
    .max-w-md {
        max-width: 28rem;
    }
    :deep(input),
    :deep(textarea),
    :deep(select) {
        min-height: 48px !important;
        padding-left: 2.5rem !important;
    }
}

/* Large devices – laptops & desktops (>= 1025px) */
@media (min-width: 1025px) {
    .py-16 {
        padding-top: 4rem;
        padding-bottom: 4rem;
    }
    .p-10 {
        padding: 2.5rem !important;
        border-radius: 32px !important;
    }
    :deep(.btn-primary),
    :deep(button[type="submit"]) {
        padding: 0.8rem 2.2rem !important;
        min-height: 52px !important;
        font-size: 0.95rem !important;
    }
    .max-w-md {
        max-width: 32rem;
    }
    :deep(input),
    :deep(textarea),
    :deep(select) {
        min-height: 52px !important;
        padding-left: 2.8rem !important;
        font-size: 0.95rem !important;
    }
}

/* Extra large devices (>= 1440px) */
@media (min-width: 1440px) {
    .py-20 {
        padding-top: 5rem;
        padding-bottom: 5rem;
    }
    .p-10 {
        padding: 3rem !important;
        border-radius: 36px !important;
    }
    :deep(.btn-primary),
    :deep(button[type="submit"]) {
        padding: 0.9rem 2.8rem !important;
        font-size: 1rem !important;
        min-height: 56px !important;
    }
    .max-w-md {
        max-width: 36rem;
    }
    :deep(input),
    :deep(textarea),
    :deep(select) {
        min-height: 56px !important;
        padding-left: 3rem !important;
        font-size: 1rem !important;
    }
}

/* Very small devices (<= 360px) */
@media (max-width: 360px) {
    .p-6 {
        padding: 0.75rem !important;
        border-radius: 16px !important;
    }
    :deep(.btn-primary),
    :deep(button[type="submit"]) {
        font-size: 0.8rem !important;
        padding: 0.5rem 0.8rem !important;
        min-height: 38px !important;
    }
    .text-sm.text-gray-600 {
        font-size: 0.75rem !important;
    }
    .w-20 {
        width: 3.5rem;
        height: 3.5rem;
    }
    .w-10 {
        width: 2rem;
        height: 2rem;
    }
    :deep(input),
    :deep(textarea),
    :deep(select) {
        min-height: 38px !important;
        font-size: 14px !important;
        padding-left: 1.8rem !important;
    }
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