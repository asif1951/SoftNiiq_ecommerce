<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { computed } from 'vue';

// Get the page instance for reactive data
const page = usePage();

// ========== ব্যাকএন্ড থেকে লোগো এবং স্টোর নাম ==========
const storeLogo = computed(() => {
    return page.props.storeLogo || '/logo.jpeg';
});

const storeName = computed(() => {
    return page.props.storeName || 'SoftNiiq';
});

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <AppLayout>
        <Head :title="'Register | ' + storeName" />

        <div class="min-h-screen flex items-center justify-center py-4 px-3 sm:py-6 sm:px-4 lg:py-8 lg:px-6 relative overflow-hidden bg-gradient-to-br from-[#f5f3ff] via-white to-[#ede9fe]">
            <!-- Animated Background - Responsive -->
            <div class="absolute inset-0">
                <div class="absolute top-0 right-0 w-[300px] h-[300px] sm:w-[500px] sm:h-[500px] lg:w-[800px] lg:h-[800px] bg-[#6C3CE1] rounded-full mix-blend-multiply filter blur-[64px] sm:blur-[96px] lg:blur-[128px] opacity-10 animate-pulse"></div>
                <div class="absolute bottom-0 left-0 w-[200px] h-[200px] sm:w-[400px] sm:h-[400px] lg:w-[600px] lg:h-[600px] bg-[#9B6BFF] rounded-full mix-blend-multiply filter blur-[64px] sm:blur-[96px] lg:blur-[128px] opacity-10 animate-pulse delay-1000"></div>
                <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[150px] h-[150px] sm:w-[300px] sm:h-[300px] lg:w-[400px] lg:h-[400px] bg-purple-600 rounded-full mix-blend-multiply filter blur-[64px] sm:blur-[96px] lg:blur-[128px] opacity-5 animate-pulse delay-2000"></div>
                
                <!-- Floating Particles - Hidden on very small screens -->
                <div class="hidden sm:block absolute inset-0">
                    <div class="absolute top-20 left-10 w-1.5 h-1.5 sm:w-2 sm:h-2 bg-[#6C3CE1] rounded-full animate-float" style="animation-delay: 0s;"></div>
                    <div class="absolute top-40 right-20 w-2 h-2 sm:w-3 sm:h-3 bg-[#9B6BFF] rounded-full animate-float" style="animation-delay: 1s;"></div>
                    <div class="absolute bottom-20 left-1/3 w-1.5 h-1.5 sm:w-2 sm:h-2 bg-purple-400 rounded-full animate-float" style="animation-delay: 2s;"></div>
                    <div class="absolute top-1/2 right-1/4 w-2 h-2 sm:w-4 sm:h-4 bg-[#6C3CE1] rounded-full animate-float" style="animation-delay: 0.5s;"></div>
                    <div class="absolute bottom-1/3 right-10 w-1.5 h-1.5 sm:w-2 sm:h-2 bg-[#9B6BFF] rounded-full animate-float" style="animation-delay: 1.5s;"></div>
                </div>
            </div>

            <!-- Main Content - Fully Responsive -->
            <div class="w-full max-w-[95%] sm:max-w-lg md:max-w-xl lg:max-w-5xl relative grid grid-cols-1 lg:grid-cols-2 gap-0 bg-white rounded-2xl sm:rounded-3xl shadow-xl sm:shadow-2xl overflow-hidden">
                <!-- Left Side - Brand/Info Section - Hidden on mobile -->
                <div class="hidden lg:flex flex-col justify-center items-center p-6 xl:p-12 bg-gradient-to-br from-[#6C3CE1] to-[#9B6BFF] relative overflow-hidden">
                    <div class="absolute inset-0 bg-pattern opacity-20"></div>
                    
                    <div class="relative z-10 text-center">
                        <div class="mb-6 xl:mb-8">
                            <div class="w-24 h-24 xl:w-32 xl:h-32 mx-auto bg-white/20 rounded-2xl backdrop-blur-sm flex items-center justify-center shadow-2xl border border-white/30">
                                <!-- ========== লোগো ব্যাকএন্ড থেকে ========== -->
                                <img 
                                    :src="storeLogo" 
                                    :alt="storeName" 
                                    class="w-18 h-18 xl:w-24 xl:h-24 rounded-full object-cover"
                                />
                            </div>
                        </div>
                        <!-- ========== স্টোর নাম ব্যাকএন্ড থেকে ========== -->
                        <h1 class="text-3xl xl:text-4xl font-bold text-white mb-3 xl:mb-4">Join {{ storeName }}</h1>
                        <p class="text-white/80 text-base xl:text-lg mb-4 xl:mb-6">Create your account and start your journey</p>
                        <div class="space-y-2 xl:space-y-3 w-full max-w-xs">
                            <div class="flex items-center gap-2 xl:gap-3 bg-white/10 backdrop-blur-sm rounded-xl px-3 xl:px-4 py-2 xl:py-3 border border-white/20">
                                <svg class="w-4 h-4 xl:w-5 xl:h-5 text-white flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <span class="text-white/90 text-xs xl:text-sm">Free account setup</span>
                            </div>
                            <div class="flex items-center gap-2 xl:gap-3 bg-white/10 backdrop-blur-sm rounded-xl px-3 xl:px-4 py-2 xl:py-3 border border-white/20">
                                <svg class="w-4 h-4 xl:w-5 xl:h-5 text-white flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <span class="text-white/90 text-xs xl:text-sm">Secure & encrypted</span>
                            </div>
                            <div class="flex items-center gap-2 xl:gap-3 bg-white/10 backdrop-blur-sm rounded-xl px-3 xl:px-4 py-2 xl:py-3 border border-white/20">
                                <svg class="w-4 h-4 xl:w-5 xl:h-5 text-white flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                <span class="text-white/90 text-xs xl:text-sm">24/7 support</span>
                            </div>
                        </div>
                    </div>

                    <!-- Decorative Shape -->
                    <div class="absolute -bottom-20 -right-20 w-48 h-48 xl:w-64 xl:h-64 bg-white/10 rounded-full blur-3xl"></div>
                    <div class="absolute -top-20 -left-20 w-48 h-48 xl:w-64 xl:h-64 bg-white/10 rounded-full blur-3xl"></div>
                </div>

                <!-- Right Side - Registration Form -->
                <div class="p-5 sm:p-6 md:p-8 lg:p-10 xl:p-12">
                    <!-- Mobile Logo -->
                    <div class="lg:hidden text-center mb-6 sm:mb-8">
                        <div class="w-16 h-16 sm:w-20 sm:h-20 mx-auto bg-gradient-to-br from-[#6C3CE1] to-[#9B6BFF] rounded-2xl flex items-center justify-center shadow-xl">
                            <!-- ========== মোবাইলে লোগো ব্যাকএন্ড থেকে ========== -->
                            <img 
                                :src="storeLogo" 
                                :alt="storeName" 
                                class="w-12 h-12 sm:w-14 sm:h-14 rounded-full"
                            />
                        </div>
                        <h2 class="mt-3 sm:mt-4 text-xl sm:text-2xl font-bold text-gray-900">Create Account</h2>
                        <p class="text-gray-500 text-xs sm:text-sm">Join {{ storeName }} today</p>
                    </div>

                    <!-- Registration Form -->
                    <form @submit.prevent="submit" class="space-y-4 sm:space-y-5">
                        <!-- Name Field -->
                        <div>
                            <label for="name" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1">Full Name</label>
                            <div class="relative group">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-4 w-4 sm:h-5 sm:w-5 text-gray-400 group-focus-within:text-[#6C3CE1] transition-colors duration-300" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <TextInput
                                    id="name"
                                    type="text"
                                    class="w-full pl-9 sm:pl-10 pr-3 sm:pr-4 py-2.5 sm:py-3 text-sm sm:text-base border-gray-300 focus:border-[#6C3CE1] focus:ring-[#6C3CE1] rounded-lg sm:rounded-xl transition-all duration-300"
                                    v-model="form.name"
                                    required
                                    autofocus
                                    autocomplete="name"
                                    placeholder="Jamal"
                                />
                            </div>
                            <InputError class="mt-1.5 sm:mt-2 text-xs sm:text-sm" :message="form.errors.name" />
                        </div>

                        <!-- Email Field -->
                        <div>
                            <label for="email" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1">Email Address</label>
                            <div class="relative group">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-4 w-4 sm:h-5 sm:w-5 text-gray-400 group-focus-within:text-[#6C3CE1] transition-colors duration-300" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/>
                                        <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/>
                                    </svg>
                                </div>
                                <TextInput
                                    id="email"
                                    type="email"
                                    class="w-full pl-9 sm:pl-10 pr-3 sm:pr-4 py-2.5 sm:py-3 text-sm sm:text-base border-gray-300 focus:border-[#6C3CE1] focus:ring-[#6C3CE1] rounded-lg sm:rounded-xl transition-all duration-300"
                                    v-model="form.email"
                                    required
                                    autocomplete="username"
                                    placeholder="youremail@gmail.com"
                                />
                            </div>
                            <InputError class="mt-1.5 sm:mt-2 text-xs sm:text-sm" :message="form.errors.email" />
                        </div>

                        <!-- Password Field -->
                        <div>
                            <label for="password" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1">Password</label>
                            <div class="relative group">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-4 w-4 sm:h-5 sm:w-5 text-gray-400 group-focus-within:text-[#6C3CE1] transition-colors duration-300" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <TextInput
                                    id="password"
                                    type="password"
                                    class="w-full pl-9 sm:pl-10 pr-3 sm:pr-4 py-2.5 sm:py-3 text-sm sm:text-base border-gray-300 focus:border-[#6C3CE1] focus:ring-[#6C3CE1] rounded-lg sm:rounded-xl transition-all duration-300"
                                    v-model="form.password"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Enter your password"
                                />
                            </div>
                            <InputError class="mt-1.5 sm:mt-2 text-xs sm:text-sm" :message="form.errors.password" />
                        </div>

                        <!-- Confirm Password Field -->
                        <div>
                            <label for="password_confirmation" class="block text-xs sm:text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                            <div class="relative group">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-4 w-4 sm:h-5 sm:w-5 text-gray-400 group-focus-within:text-[#6C3CE1] transition-colors duration-300" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <TextInput
                                    id="password_confirmation"
                                    type="password"
                                    class="w-full pl-9 sm:pl-10 pr-3 sm:pr-4 py-2.5 sm:py-3 text-sm sm:text-base border-gray-300 focus:border-[#6C3CE1] focus:ring-[#6C3CE1] rounded-lg sm:rounded-xl transition-all duration-300"
                                    v-model="form.password_confirmation"
                                    required
                                    autocomplete="new-password"
                                    placeholder="Confirm your password"
                                />
                            </div>
                            <InputError class="mt-1.5 sm:mt-2 text-xs sm:text-sm" :message="form.errors.password_confirmation" />
                        </div>

                        <!-- Submit Button -->
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full py-2.5 sm:py-3 px-3 sm:px-4 bg-gradient-to-r from-[#6C3CE1] to-[#9B6BFF] hover:from-[#5B32C4] hover:to-[#8A5AE6] text-white font-semibold text-sm sm:text-base rounded-lg sm:rounded-xl transition-all duration-300 transform hover:scale-[1.02] hover:shadow-lg hover:shadow-[#6C3CE1]/25 focus:outline-none focus:ring-2 focus:ring-[#6C3CE1] focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100 relative overflow-hidden group"
                        >
                            <span class="absolute inset-0 w-full h-full bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-700"></span>
                            <span v-if="form.processing" class="flex items-center justify-center">
                                <svg class="animate-spin -ml-1 mr-2 sm:mr-3 h-4 w-4 sm:h-5 sm:w-5 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Creating account...
                            </span>
                            <span v-else class="relative z-10">Create Account</span>
                        </button>

                        <!-- Login Link -->
                        <div class="text-center">
                            <p class="text-xs sm:text-sm text-gray-600">
                                Already have an account?
                                <Link :href="route('login')" class="text-[#6C3CE1] hover:text-[#5B32C4] font-medium transition-colors duration-300 hover:underline">
                                    Sign in here
                                </Link>
                            </p>
                        </div>

                        <!-- Divider -->
                        <div class="relative">
                            <div class="absolute inset-0 flex items-center">
                                <div class="w-full border-t border-gray-200"></div>
                            </div>
                            <div class="relative flex justify-center text-xs sm:text-sm">
                                <span class="px-3 sm:px-4 bg-white text-gray-500">Secure Registration</span>
                            </div>
                        </div>

                        <!-- Security Badges - Responsive -->
                        <div class="flex flex-wrap justify-center items-center gap-2 sm:gap-3 md:gap-4 text-[10px] sm:text-xs text-gray-500">
                            <span class="flex items-center gap-1">
                                <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                Encrypted
                            </span>
                            <span class="w-px h-3 bg-gray-300 hidden sm:block"></span>
                            <span class="flex items-center gap-1">
                                <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/>
                                </svg>
                                Secure
                            </span>
                            <span class="w-px h-3 bg-gray-300 hidden sm:block"></span>
                            <span class="flex items-center gap-1">
                                <svg class="w-2.5 h-2.5 sm:w-3 sm:h-3 text-purple-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                Privacy Protected
                            </span>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
@keyframes float {
    0%, 100% {
        transform: translateY(0px) scale(1);
        opacity: 0.6;
    }
    50% {
        transform: translateY(-20px) scale(1.2);
        opacity: 1;
    }
}

.animate-float {
    animation: float 4s ease-in-out infinite;
}

.bg-pattern {
    background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
}

/* Additional responsive fixes */
@media (max-width: 640px) {
    .max-w-\[95\%\] {
        max-width: 95%;
    }
}

@media (min-width: 641px) and (max-width: 768px) {
    .max-w-lg {
        max-width: 28rem;
    }
}

@media (min-width: 769px) and (max-width: 1024px) {
    .max-w-xl {
        max-width: 36rem;
    }
}

/* Ensure proper scaling on very small devices */
@media (max-width: 360px) {
    .min-h-screen {
        min-height: 100vh;
        padding-left: 0.5rem;
        padding-right: 0.5rem;
    }
    
    .rounded-2xl {
        border-radius: 1rem;
    }
}
</style>