<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);
const showPassword = ref(false);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;
    nextTick(() => passwordInput.value?.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;
    form.reset();
};
</script>

<template>
    <section class="space-y-6">
        <!-- Header -->
        <header class="flex items-start gap-3 sm:gap-4 p-4 sm:p-5 bg-gradient-to-r from-red-50 to-orange-50 dark:from-red-950/20 dark:to-orange-950/20 rounded-xl border border-red-200/50 dark:border-red-800/30">
            <div class="flex-shrink-0 p-2 bg-red-100 dark:bg-red-900/30 rounded-lg">
                <svg class="w-5 h-5 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h2 class="text-base sm:text-lg font-semibold text-gray-900 dark:text-white flex flex-wrap items-center gap-2">
                    Delete Account
                    <span class="text-xs font-normal text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/30 px-2 py-0.5 rounded-full whitespace-nowrap">⚠️ Permanent</span>
                </h2>
                <p class="mt-0.5 text-xs sm:text-sm text-gray-600 dark:text-gray-400">
                    Once your account is deleted, all of its resources and data will be permanently deleted.
                </p>
            </div>
        </header>

        <!-- Delete Button - Fixed alignment -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 p-4 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-900 dark:text-white">Ready to delete your account?</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">This action is permanent and cannot be reversed</p>
            </div>
            <div class="flex-shrink-0 w-full sm:w-auto">
                <DangerButton 
                    @click="confirmUserDeletion" 
                    class="relative group overflow-hidden w-full sm:w-auto justify-center"
                >
                    <span class="flex items-center justify-center gap-2 relative z-10">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        Delete Account
                    </span>
                    <span class="absolute inset-0 bg-gradient-to-r from-red-600 to-red-700 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></span>
                </DangerButton>
            </div>
        </div>

        <!-- Confirmation Modal -->
        <Modal :show="confirmingUserDeletion" @close="closeModal" max-width="lg">
            <div class="relative overflow-hidden">
                <!-- Decorative gradient background -->
                <div class="absolute top-0 right-0 w-64 h-64 bg-gradient-to-br from-red-500/5 to-orange-500/5 rounded-full blur-3xl -mr-32 -mt-32"></div>
                <div class="absolute bottom-0 left-0 w-64 h-64 bg-gradient-to-tr from-red-500/5 to-pink-500/5 rounded-full blur-3xl -ml-32 -mb-32"></div>
                
                <div class="relative p-5 sm:p-6 md:p-8">
                    <!-- Modal Header -->
                    <div class="flex items-start gap-3 sm:gap-4 mb-6">
                        <div class="flex-shrink-0">
                            <div class="p-2 sm:p-3 bg-red-100 dark:bg-red-900/30 rounded-full">
                                <svg class="w-5 h-5 sm:w-6 sm:h-6 md:w-8 md:h-8 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h2 class="text-base sm:text-lg md:text-xl font-bold text-gray-900 dark:text-white">
                                Are you sure?
                            </h2>
                            <p class="mt-1 text-xs sm:text-sm text-gray-600 dark:text-gray-400">
                                This action cannot be undone. All your data will be permanently deleted.
                            </p>
                        </div>
                    </div>

                    <!-- Warning Details -->
                    <div class="p-3 sm:p-4 mb-6 bg-red-50 dark:bg-red-950/20 border border-red-200 dark:border-red-800/30 rounded-xl">
                        <div class="flex items-start gap-2 sm:gap-3">
                            <svg class="w-4 h-4 sm:w-5 sm:h-5 flex-shrink-0 mt-0.5 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div class="text-xs sm:text-sm text-red-700 dark:text-red-300 space-y-1">
                                <p>• All your personal data and files will be permanently deleted</p>
                                <p>• Your account credentials and settings will be removed</p>
                                <p>• You will lose access to all your data immediately</p>
                            </div>
                        </div>
                    </div>

                    <!-- Password Confirmation -->
                    <div class="mb-6">
                        <InputLabel for="password" value="Enter your password to confirm" class="text-sm font-medium text-gray-700 dark:text-gray-300" />
                        <div class="relative mt-1.5 sm:mt-2">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none z-10">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </div>
                            <TextInput
                                id="password"
                                ref="passwordInput"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                class="block w-full pl-9 sm:pl-10 pr-10 sm:pr-12 py-2 sm:py-2.5 bg-gray-50 dark:bg-gray-900/50 border-2 border-gray-200 dark:border-gray-700 rounded-xl focus:border-red-500 dark:focus:border-red-400 focus:ring-2 focus:ring-red-500/20 dark:focus:ring-red-400/20 transition-all duration-300 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-sm sm:text-base"
                                placeholder="Enter your password"
                                @keyup.enter="deleteUser"
                                required
                            />
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors"
                            >
                                <svg v-if="showPassword" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg v-else class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </button>
                        </div>
                        <InputError :message="form.errors.password" class="mt-2" />
                    </div>

                    <!-- Modal Actions -->
                    <div class="flex flex-col-reverse sm:flex-row gap-3 justify-end pt-4 border-t border-gray-200 dark:border-gray-700">
                        <SecondaryButton 
                            @click="closeModal" 
                            class="w-full sm:w-auto justify-center"
                        >
                            <span class="flex items-center justify-center gap-2">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                Cancel
                            </span>
                        </SecondaryButton>

                        <DangerButton
                            class="w-full sm:w-auto relative group overflow-hidden justify-center"
                            :class="{ 'opacity-60 cursor-not-allowed': form.processing }"
                            :disabled="form.processing"
                            @click="deleteUser"
                        >
                            <span class="flex items-center justify-center gap-2 relative z-10">
                                <svg v-if="!form.processing" class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                <svg v-else class="w-4 h-4 sm:w-5 sm:h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                {{ form.processing ? 'Deleting...' : 'Delete Account' }}
                            </span>
                            <span class="absolute inset-0 bg-gradient-to-r from-red-600 to-red-700 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></span>
                        </DangerButton>
                    </div>
                </div>
            </div>
        </Modal>
    </section>
</template>

<style scoped>
/* Smooth animations */
* {
    transition: all 0.2s ease;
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
    border-color: #ef4444 !important;
    box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.15) !important;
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
    border-color: #ef4444 !important;
    box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.1) !important;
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

/* Danger button */
:deep(.btn-danger) {
    background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%) !important;
    border: none !important;
    color: white !important;
    font-weight: 600 !important;
    padding: 0.6rem 1.5rem !important;
    border-radius: 50px !important;
    box-shadow: 0 4px 15px rgba(220, 38, 38, 0.35) !important;
    transition: all 0.3s ease !important;
    position: relative !important;
    z-index: 1 !important;
    font-size: 0.875rem !important;
}

:deep(.btn-danger:hover) {
    transform: translateY(-2px) !important;
    box-shadow: 0 8px 30px rgba(220, 38, 38, 0.45) !important;
}

:deep(.btn-danger:active) {
    transform: translateY(0) scale(0.98) !important;
}

:deep(.btn-danger:disabled) {
    opacity: 0.6 !important;
    cursor: not-allowed !important;
}

/* Secondary button */
:deep(.btn-secondary) {
    background: #f3f4f6 !important;
    color: #374151 !important;
    border: 2px solid #e5e7eb !important;
    border-radius: 50px !important;
    font-weight: 600 !important;
    padding: 0.6rem 1.5rem !important;
    transition: all 0.3s ease !important;
    font-size: 0.875rem !important;
}

:deep(.dark .btn-secondary) {
    background: #374151 !important;
    color: #e5e7eb !important;
    border-color: #4b5563 !important;
}

:deep(.btn-secondary:hover) {
    background: #e5e7eb !important;
    transform: translateY(-2px) !important;
}

:deep(.dark .btn-secondary:hover) {
    background: #4b5563 !important;
}

/* Modal */
:deep(.modal-content) {
    border-radius: 16px !important;
    overflow: hidden !important;
}

:deep(.dark .modal-content) {
    background: #1f2937 !important;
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

/* ===== RESPONSIVE FIXES ===== */

/* Mobile (up to 640px) */
@media (max-width: 640px) {
    :deep(input),
    :deep(textarea),
    :deep(select) {
        padding-left: 2rem !important;
        padding-right: 0.75rem !important;
        font-size: 16px !important;
        min-height: 44px !important;
    }
    
    :deep(input::placeholder),
    :deep(textarea::placeholder),
    :deep(select::placeholder) {
        font-size: 14px !important;
    }

    /* Make delete button full width on mobile */
    .flex-col {
        gap: 1rem;
    }
    
    .flex-col .flex-shrink-0 {
        width: 100%;
    }
    
    :deep(.btn-danger) {
        width: 100% !important;
        justify-content: center !important;
    }
}

/* Tablet (641px - 1024px) */
@media (min-width: 641px) and (max-width: 1024px) {
    :deep(input),
    :deep(textarea),
    :deep(select) {
        padding-left: 2.5rem !important;
        min-height: 46px !important;
    }
    
    .flex-row {
        gap: 1.5rem;
    }
}

/* Laptop & Desktop (1025px and above) */
@media (min-width: 1025px) {
    :deep(input),
    :deep(textarea),
    :deep(select) {
        padding-left: 2.8rem !important;
        min-height: 50px !important;
    }
    
    .flex-row {
        gap: 2rem;
    }
}

/* Extra large screens (1280px and above) */
@media (min-width: 1280px) {
    .p-8 {
        padding: 2rem !important;
    }
}
</style>