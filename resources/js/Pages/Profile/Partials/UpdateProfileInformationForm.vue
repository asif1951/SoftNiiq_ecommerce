<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});
</script>

<template>
    <section class="space-y-4 sm:space-y-6">
        <!-- Header -->
        <header class="flex items-start gap-2 sm:gap-3 md:gap-4 p-3 sm:p-4 md:p-5 bg-gradient-to-r from-blue-50 to-purple-50 dark:from-blue-950/20 dark:to-purple-950/20 rounded-xl border border-blue-200/50 dark:border-blue-800/30">
            <div class="flex-shrink-0 p-1.5 sm:p-2 bg-blue-100 dark:bg-blue-900/30 rounded-lg">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h2 class="text-sm sm:text-base md:text-lg font-semibold text-gray-900 dark:text-white flex flex-wrap items-center gap-1.5 sm:gap-2">
                    Profile Information
                    <span class="text-[10px] sm:text-xs font-normal text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-900/30 px-1.5 sm:px-2 py-0.5 rounded-full whitespace-nowrap">Verified</span>
                </h2>
                <p class="mt-0.5 text-[11px] sm:text-xs md:text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                    Update your account's profile information and email address.
                </p>
            </div>
        </header>

        <!-- Form -->
        <form @submit.prevent="form.patch(route('profile.update'))" class="space-y-4 sm:space-y-5">
            <!-- Name Field -->
            <div class="space-y-1 sm:space-y-1.5">
                <InputLabel for="name" value="Full Name" class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300" />
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 sm:pl-3 flex items-center pointer-events-none z-10">
                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <TextInput
                        id="name"
                        type="text"
                        class="block w-full pl-8 sm:pl-9 md:pl-10 pr-3 py-1.5 sm:py-2 md:py-2.5 bg-gray-50 dark:bg-gray-900/50 border-2 border-gray-200 dark:border-gray-700 rounded-xl focus:border-blue-500 dark:focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 dark:focus:ring-blue-400/20 transition-all duration-300 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-xs sm:text-sm md:text-base"
                        v-model="form.name"
                        required
                        autofocus
                        autocomplete="name"
                        placeholder="Enter your full name"
                    />
                </div>
                <InputError class="mt-1" :message="form.errors.name" />
            </div>

            <!-- Email Field -->
            <div class="space-y-1 sm:space-y-1.5">
                <InputLabel for="email" value="Email Address" class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300" />
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 sm:pl-3 flex items-center pointer-events-none z-10">
                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <TextInput
                        id="email"
                        type="email"
                        class="block w-full pl-8 sm:pl-9 md:pl-10 pr-8 sm:pr-10 md:pr-12 py-1.5 sm:py-2 md:py-2.5 bg-gray-50 dark:bg-gray-900/50 border-2 border-gray-200 dark:border-gray-700 rounded-xl focus:border-blue-500 dark:focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 dark:focus:ring-blue-400/20 transition-all duration-300 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-xs sm:text-sm md:text-base"
                        v-model="form.email"
                        required
                        autocomplete="username"
                        placeholder="Enter your email address"
                    />
                    <div v-if="user.email_verified_at" class="absolute inset-y-0 right-0 pr-2.5 sm:pr-3 flex items-center">
                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <InputError class="mt-1" :message="form.errors.email" />
            </div>

            <!-- Email Verification -->
            <template v-if="mustVerifyEmail && user.email_verified_at === null">
                <div class="p-2.5 sm:p-3 md:p-4 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800/30 rounded-xl">
                    <p class="text-[11px] sm:text-xs md:text-sm text-yellow-800 dark:text-yellow-200 flex items-start gap-1.5 sm:gap-2">
                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 flex-shrink-0 mt-0.5 text-yellow-600 dark:text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span class="break-words leading-relaxed">
                            Your email address is unverified.
                            <Link
                                :href="route('verification.send')"
                                method="post"
                                as="button"
                                class="font-medium text-yellow-700 dark:text-yellow-300 hover:text-yellow-900 dark:hover:text-yellow-100 underline-offset-2 hover:underline transition-colors"
                            >
                                Click here to re-send verification email.
                            </Link>
                        </span>
                    </p>
                    <p v-show="status === 'verification-link-sent'" class="mt-1.5 sm:mt-2 text-[11px] sm:text-xs md:text-sm text-green-600 dark:text-green-400 flex items-center gap-1.5 sm:gap-2">
                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="break-words">A new verification link has been sent to your email address.</span>
                    </p>
                </div>
            </template>

            <!-- Actions -->
            <div class="flex flex-col xs:flex-row flex-wrap items-stretch xs:items-center gap-2 sm:gap-3 pt-3 sm:pt-4 border-t border-gray-200 dark:border-gray-700">
                <PrimaryButton 
                    :disabled="form.processing" 
                    class="w-full xs:w-auto relative group overflow-hidden justify-center text-xs sm:text-sm"
                >
                    <span class="flex items-center justify-center gap-1.5 sm:gap-2 relative z-10">
                        <svg v-if="!form.processing" class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <svg v-else class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        {{ form.processing ? 'Saving...' : 'Save Changes' }}
                    </span>
                    <span class="absolute inset-0 bg-gradient-to-r from-blue-600 to-purple-600 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></span>
                    <span class="absolute inset-0 bg-gradient-to-r from-blue-600 to-purple-600"></span>
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out duration-300"
                    enter-from-class="opacity-0 transform scale-95"
                    enter-to-class="opacity-100 transform scale-100"
                    leave-active-class="transition ease-in-out duration-300"
                    leave-from-class="opacity-100 transform scale-100"
                    leave-to-class="opacity-0 transform scale-95"
                >
                    <span v-if="form.recentlySuccessful" class="flex items-center justify-center gap-1.5 sm:gap-2 text-[11px] sm:text-xs md:text-sm font-medium text-green-600 dark:text-green-400 bg-green-50 dark:bg-green-900/20 px-2.5 sm:px-3 md:px-4 py-1.5 sm:py-2 rounded-xl border border-green-200 dark:border-green-800/30 w-full xs:w-auto">
                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span class="whitespace-nowrap">Profile updated!</span>
                    </span>
                </Transition>

                <button
                    type="button"
                    @click="form.reset()"
                    class="text-[11px] sm:text-xs md:text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300 transition-colors flex items-center justify-center gap-1 px-2 sm:px-3 py-1.5 sm:py-2"
                >
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    Reset
                </button>
            </div>
        </form>
    </section>
</template>

<style scoped>
/* Smooth animations */
* {
    transition: all 0.2s ease;
}

/* Extra small devices (phones, 480px and down) */
@media (max-width: 480px) {
    .xs\:flex-row {
        flex-direction: column !important;
        align-items: stretch !important;
    }
    .xs\:w-auto {
        width: 100% !important;
    }
}

/* Dark mode fixes */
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
    transition: all 0.2s ease !important;
    background: #fafafa !important;
    color: #1f2937 !important;
    width: 100% !important;
}

/* Mobile */
@media (max-width: 640px) {
    :deep(input),
    :deep(textarea),
    :deep(select) {
        padding: 0.375rem 0.5rem !important;
        padding-left: 2rem !important;
        padding-right: 2rem !important;
        font-size: 16px !important;
        min-height: 40px !important;
        border-radius: 10px !important;
    }
    
    :deep(input::placeholder),
    :deep(textarea::placeholder),
    :deep(select::placeholder) {
        font-size: 13px !important;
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
        padding: 0.5rem 0.75rem !important;
        padding-left: 2.5rem !important;
        padding-right: 2.5rem !important;
        min-height: 44px !important;
        font-size: 0.875rem !important;
    }
    
    :deep(.btn-primary),
    :deep(button[type="submit"]) {
        padding: 0.6rem 1.5rem !important;
        font-size: 0.8rem !important;
    }
}

/* Laptop & Desktop */
@media (min-width: 1025px) {
    :deep(input),
    :deep(textarea),
    :deep(select) {
        padding: 0.6rem 1rem !important;
        padding-left: 2.8rem !important;
        padding-right: 3rem !important;
        min-height: 48px !important;
        font-size: 0.95rem !important;
        border-radius: 12px !important;
    }
    
    :deep(.btn-primary),
    :deep(button[type="submit"]) {
        padding: 0.7rem 2rem !important;
        font-size: 0.9rem !important;
    }
}

/* Primary button gradient */
:deep(.btn-primary),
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

:deep(.btn-primary:hover),
:deep(button[type="submit"]:hover) {
    transform: translateY(-2px) !important;
    box-shadow: 0 8px 30px rgba(108, 140, 255, 0.45) !important;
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

/* Input focus */
:deep(input:focus),
:deep(textarea:focus),
:deep(select:focus) {
    border-color: #6c8cff !important;
    box-shadow: 0 0 0 4px rgba(108, 140, 255, 0.1) !important;
    background: #ffffff !important;
    outline: none !important;
}

:deep(.dark input:focus),
:deep(.dark textarea:focus),
:deep(.dark select:focus) {
    background: #1f2937 !important;
    border-color: #6c8cff !important;
    box-shadow: 0 0 0 4px rgba(108, 140, 255, 0.15) !important;
}

:deep(input::placeholder),
:deep(textarea::placeholder),
:deep(select::placeholder) {
    color: #9ca3af !important;
}

:deep(.dark input::placeholder),
:deep(.dark textarea::placeholder),
:deep(.dark select::placeholder) {
    color: #6b7280 !important;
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