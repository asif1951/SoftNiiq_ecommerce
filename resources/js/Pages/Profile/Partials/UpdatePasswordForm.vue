<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);
const confirmPasswordInput = ref(null);

// Password visibility toggles
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

// Password strength calculation
const passwordStrength = computed(() => {
    const pwd = form.password;
    if (!pwd) return { score: 0, label: 'Not Set', color: 'bg-gray-300', textColor: 'text-gray-500' };
    
    let score = 0;
    if (pwd.length >= 8) score++;
    if (pwd.length >= 12) score++;
    if (/[a-z]/.test(pwd) && /[A-Z]/.test(pwd)) score++;
    if (/\d/.test(pwd)) score++;
    if (/[^a-zA-Z0-9]/.test(pwd)) score++;
    
    const strengthMap = {
        0: { label: 'Very Weak', color: 'bg-red-500', textColor: 'text-red-600' },
        1: { label: 'Weak', color: 'bg-orange-400', textColor: 'text-orange-600' },
        2: { label: 'Fair', color: 'bg-yellow-400', textColor: 'text-yellow-600' },
        3: { label: 'Good', color: 'bg-blue-400', textColor: 'text-blue-600' },
        4: { label: 'Strong', color: 'bg-green-500', textColor: 'text-green-600' },
        5: { label: 'Very Strong', color: 'bg-emerald-600', textColor: 'text-emerald-600' },
    };
    
    return { 
        score: Math.min(score, 5), 
        ...strengthMap[Math.min(score, 5)] 
    };
});

// Password match check
const passwordsMatch = computed(() => {
    return form.password && form.password_confirmation && form.password === form.password_confirmation;
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            setTimeout(() => {
                form.recentlySuccessful = false;
            }, 3000);
        },
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>

<template>
    <section class="space-y-4 sm:space-y-6">
        <!-- Header -->
        <header class="flex items-start gap-2 sm:gap-3 md:gap-4 p-3 sm:p-4 md:p-5 bg-gradient-to-r from-green-50 to-teal-50 dark:from-green-950/20 dark:to-teal-950/20 rounded-xl border border-green-200/50 dark:border-green-800/30">
            <div class="flex-shrink-0 p-1.5 sm:p-2 bg-green-100 dark:bg-green-900/30 rounded-lg">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h2 class="text-sm sm:text-base md:text-lg font-semibold text-gray-900 dark:text-white flex flex-wrap items-center gap-1.5 sm:gap-2">
                    Update Password
                    <span class="text-[10px] sm:text-xs font-normal text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-1.5 sm:px-2 py-0.5 rounded-full whitespace-nowrap">Security</span>
                </h2>
                <p class="mt-0.5 text-[11px] sm:text-xs md:text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                    Ensure your account is using a long, random password to stay secure.
                </p>
            </div>
        </header>

        <!-- Form -->
        <form @submit.prevent="updatePassword" class="space-y-4 sm:space-y-5">
            <!-- Current Password -->
            <div class="space-y-1 sm:space-y-1.5">
                <InputLabel for="current_password" value="Current Password" class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300" />
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 sm:pl-3 flex items-center pointer-events-none z-10">
                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <TextInput
                        id="current_password"
                        ref="currentPasswordInput"
                        v-model="form.current_password"
                        :type="showCurrentPassword ? 'text' : 'password'"
                        class="block w-full pl-8 sm:pl-9 md:pl-10 pr-9 sm:pr-10 md:pr-12 py-1.5 sm:py-2 md:py-2.5 bg-gray-50 dark:bg-gray-900/50 border-2 border-gray-200 dark:border-gray-700 rounded-xl focus:border-green-500 dark:focus:border-green-400 focus:ring-2 focus:ring-green-500/20 dark:focus:ring-green-400/20 transition-all duration-300 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-xs sm:text-sm md:text-base"
                        placeholder="Enter your current password"
                        autocomplete="current-password"
                        required
                    />
                    <button
                        type="button"
                        @click="showCurrentPassword = !showCurrentPassword"
                        class="absolute inset-y-0 right-0 pr-2.5 sm:pr-3 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors"
                    >
                        <svg v-if="showCurrentPassword" class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg v-else class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                <InputError :message="form.errors.current_password" class="mt-1" />
            </div>

            <!-- Divider -->
            <div class="relative">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-gray-200 dark:border-gray-700"></div>
                </div>
                <div class="relative flex justify-center">
                    <span class="px-2 sm:px-3 text-[10px] sm:text-xs font-medium text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800">NEW PASSWORD</span>
                </div>
            </div>

            <!-- New Password -->
            <div class="space-y-2 sm:space-y-3">
                <div class="space-y-1 sm:space-y-1.5">
                    <InputLabel for="password" value="New Password" class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300" />
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-2.5 sm:pl-3 flex items-center pointer-events-none z-10">
                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                        <TextInput
                            id="password"
                            ref="passwordInput"
                            v-model="form.password"
                            :type="showNewPassword ? 'text' : 'password'"
                            class="block w-full pl-8 sm:pl-9 md:pl-10 pr-9 sm:pr-10 md:pr-12 py-1.5 sm:py-2 md:py-2.5 bg-gray-50 dark:bg-gray-900/50 border-2 border-gray-200 dark:border-gray-700 rounded-xl focus:border-green-500 dark:focus:border-green-400 focus:ring-2 focus:ring-green-500/20 dark:focus:ring-green-400/20 transition-all duration-300 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-xs sm:text-sm md:text-base"
                            placeholder="Create a strong password"
                            autocomplete="new-password"
                            required
                        />
                        <button
                            type="button"
                            @click="showNewPassword = !showNewPassword"
                            class="absolute inset-y-0 right-0 pr-2.5 sm:pr-3 flex items-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors"
                        >
                            <svg v-if="showNewPassword" class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg v-else class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                    <InputError :message="form.errors.password" class="mt-1" />
                </div>

                <!-- Password Strength -->
                <div v-if="form.password" class="space-y-1.5 sm:space-y-2">
                    <div class="flex items-center gap-2 sm:gap-3">
                        <div class="flex-1 h-1 sm:h-1.5 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                            <div 
                                class="h-full transition-all duration-500 rounded-full" 
                                :class="passwordStrength.color"
                                :style="{ width: (passwordStrength.score / 5) * 100 + '%' }"
                            ></div>
                        </div>
                        <span class="text-[10px] sm:text-xs font-medium whitespace-nowrap" :class="passwordStrength.textColor">
                            {{ passwordStrength.label }}
                        </span>
                    </div>
                    <div class="grid grid-cols-1 xs:grid-cols-2 gap-1 sm:gap-1.5">
                        <div class="flex items-center gap-1 sm:gap-1.5 text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">
                            <svg :class="form.password.length >= 8 ? 'text-green-500' : 'text-gray-300 dark:text-gray-600'" class="w-3 h-3 sm:w-3.5 sm:h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="form.password.length >= 8 ? 'M5 13l4 4L19 7' : 'M6 18L18 6M6 6l12 12'" />
                            </svg>
                            <span class="truncate">8+ characters</span>
                        </div>
                        <div class="flex items-center gap-1 sm:gap-1.5 text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">
                            <svg :class="/[a-z]/.test(form.password) && /[A-Z]/.test(form.password) ? 'text-green-500' : 'text-gray-300 dark:text-gray-600'" class="w-3 h-3 sm:w-3.5 sm:h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="/[a-z]/.test(form.password) && /[A-Z]/.test(form.password) ? 'M5 13l4 4L19 7' : 'M6 18L18 6M6 6l12 12'" />
                            </svg>
                            <span class="truncate">Upper & lowercase</span>
                        </div>
                        <div class="flex items-center gap-1 sm:gap-1.5 text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">
                            <svg :class="/\d/.test(form.password) ? 'text-green-500' : 'text-gray-300 dark:text-gray-600'" class="w-3 h-3 sm:w-3.5 sm:h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="/\d/.test(form.password) ? 'M5 13l4 4L19 7' : 'M6 18L18 6M6 6l12 12'" />
                            </svg>
                            <span class="truncate">Contains number</span>
                        </div>
                        <div class="flex items-center gap-1 sm:gap-1.5 text-[10px] sm:text-xs text-gray-600 dark:text-gray-400">
                            <svg :class="/[^a-zA-Z0-9]/.test(form.password) ? 'text-green-500' : 'text-gray-300 dark:text-gray-600'" class="w-3 h-3 sm:w-3.5 sm:h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="/[^a-zA-Z0-9]/.test(form.password) ? 'M5 13l4 4L19 7' : 'M6 18L18 6M6 6l12 12'" />
                            </svg>
                            <span class="truncate">Special character</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Confirm Password -->
            <div class="space-y-1 sm:space-y-1.5">
                <InputLabel for="password_confirmation" value="Confirm New Password" class="text-xs sm:text-sm font-semibold text-gray-700 dark:text-gray-300" />
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-2.5 sm:pl-3 flex items-center pointer-events-none z-10">
                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <TextInput
                        id="password_confirmation"
                        ref="confirmPasswordInput"
                        v-model="form.password_confirmation"
                        :type="showConfirmPassword ? 'text' : 'password'"
                        class="block w-full pl-8 sm:pl-9 md:pl-10 pr-9 sm:pr-10 md:pr-12 py-1.5 sm:py-2 md:py-2.5 bg-gray-50 dark:bg-gray-900/50 border-2 rounded-xl transition-all duration-300 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 text-xs sm:text-sm md:text-base"
                        :class="[
                            form.password_confirmation && passwordsMatch 
                                ? 'border-green-500 focus:border-green-500 focus:ring-green-500/20' 
                                : form.password_confirmation && !passwordsMatch
                                ? 'border-red-500 focus:border-red-500 focus:ring-red-500/20'
                                : 'border-gray-200 dark:border-gray-700 focus:border-green-500 focus:ring-green-500/20'
                        ]"
                        placeholder="Re-enter your new password"
                        autocomplete="new-password"
                        required
                    />
                    <div class="absolute inset-y-0 right-0 pr-2.5 sm:pr-3 flex items-center gap-0.5 sm:gap-1">
                        <button
                            type="button"
                            @click="showConfirmPassword = !showConfirmPassword"
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-colors"
                        >
                            <svg v-if="showConfirmPassword" class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg v-else class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                        <div v-if="form.password_confirmation && passwordsMatch" class="ml-0.5">
                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-5 md:h-5 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                    </div>
                </div>
                <div v-if="form.password_confirmation && !passwordsMatch" class="flex items-center gap-1.5 sm:gap-2 text-[11px] sm:text-sm text-red-600 dark:text-red-400">
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Passwords do not match</span>
                </div>
                <InputError :message="form.errors.password_confirmation" class="mt-1" />
            </div>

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
                        {{ form.processing ? 'Updating...' : 'Update Password' }}
                    </span>
                    <span class="absolute inset-0 bg-gradient-to-r from-green-600 to-teal-600 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></span>
                    <span class="absolute inset-0 bg-gradient-to-r from-green-600 to-teal-600"></span>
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
                        <span class="whitespace-nowrap">Password updated!</span>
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
    border-color: #10b981 !important;
    box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15) !important;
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
    background: linear-gradient(135deg, #059669 0%, #0d9488 100%) !important;
    border: none !important;
    color: white !important;
    font-weight: 600 !important;
    border-radius: 50px !important;
    box-shadow: 0 4px 15px rgba(5, 150, 105, 0.35) !important;
    transition: all 0.3s ease !important;
    position: relative !important;
    z-index: 1 !important;
}

:deep(.btn-primary:hover),
:deep(button[type="submit"]:hover) {
    transform: translateY(-2px) !important;
    box-shadow: 0 8px 30px rgba(5, 150, 105, 0.45) !important;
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
    border-color: #10b981 !important;
    box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1) !important;
    background: #ffffff !important;
    outline: none !important;
}

:deep(.dark input:focus),
:deep(.dark textarea:focus),
:deep(.dark select:focus) {
    background: #1f2937 !important;
    border-color: #10b981 !important;
    box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.15) !important;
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