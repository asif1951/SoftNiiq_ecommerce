<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <AppLayout>
        <Head title="Log in" />

        <div class="min-h-screen flex items-center justify-center py-8 px-4 sm:px-6 lg:px-8 relative overflow-hidden bg-gradient-to-br from-[#f5f3ff] via-white to-[#ede9fe]">
            <!-- Animated Background -->
            <div class="absolute inset-0">
                <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[800px] h-[800px] bg-[#6C3CE1] rounded-full mix-blend-multiply filter blur-[128px] opacity-10 animate-pulse"></div>
                <div class="absolute bottom-0 right-0 w-[600px] h-[600px] bg-[#9B6BFF] rounded-full mix-blend-multiply filter blur-[128px] opacity-10 animate-pulse delay-1000"></div>
                <div class="absolute top-1/2 left-0 w-[400px] h-[400px] bg-purple-600 rounded-full mix-blend-multiply filter blur-[128px] opacity-5 animate-pulse delay-2000"></div>
                
                <!-- Floating Particles -->
                <div class="absolute inset-0">
                    <div class="absolute top-20 left-10 w-2 h-2 bg-[#6C3CE1] rounded-full animate-float" style="animation-delay: 0s;"></div>
                    <div class="absolute top-40 right-20 w-3 h-3 bg-[#9B6BFF] rounded-full animate-float" style="animation-delay: 1s;"></div>
                    <div class="absolute bottom-20 left-1/3 w-2 h-2 bg-purple-400 rounded-full animate-float" style="animation-delay: 2s;"></div>
                    <div class="absolute top-1/2 right-1/4 w-4 h-4 bg-[#6C3CE1] rounded-full animate-float" style="animation-delay: 0.5s;"></div>
                    <div class="absolute bottom-1/3 right-10 w-2 h-2 bg-[#9B6BFF] rounded-full animate-float" style="animation-delay: 1.5s;"></div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="max-w-5xl w-full relative grid lg:grid-cols-2 gap-0 bg-white rounded-3xl shadow-2xl overflow-hidden">
                <!-- Left Side - Brand/Info Section -->
                <div class="hidden lg:flex flex-col justify-center items-center p-12 bg-gradient-to-br from-[#6C3CE1] to-[#9B6BFF] relative overflow-hidden">
                    <div class="absolute inset-0 bg-pattern opacity-20"></div>
                    
                    <div class="relative z-10 text-center">
                        <div class="mb-8">
                            <div class="w-32 h-32 mx-auto bg-white/20 rounded-2xl backdrop-blur-sm flex items-center justify-center shadow-2xl border border-white/30">
                                <img 
                                    src="/logo.jpeg" 
                                    alt="SoftNiiq Logo" 
                                    class="w-24 h-24 rounded-full object-cover"
                                />
                            </div>
                        </div>
                        <h1 class="text-4xl font-bold text-white mb-4">SoftNiiq</h1>
                        <p class="text-white/80 text-lg mb-6">Welcome back to your digital workspace</p>
                        <div class="flex justify-center gap-4">
                            <div class="bg-white/10 backdrop-blur-sm rounded-xl px-4 py-2 border border-white/20">
                                <div class="text-white font-semibold">500+</div>
                                <div class="text-white/60 text-xs">Active Users</div>
                            </div>
                            <div class="bg-white/10 backdrop-blur-sm rounded-xl px-4 py-2 border border-white/20">
                                <div class="text-white font-semibold">99.9%</div>
                                <div class="text-white/60 text-xs">Uptime</div>
                            </div>
                            <div class="bg-white/10 backdrop-blur-sm rounded-xl px-4 py-2 border border-white/20">
                                <div class="text-white font-semibold">24/7</div>
                                <div class="text-white/60 text-xs">Support</div>
                            </div>
                        </div>
                    </div>

                    <!-- Decorative Shape -->
                    <div class="absolute -bottom-20 -right-20 w-64 h-64 bg-white/10 rounded-full blur-3xl"></div>
                    <div class="absolute -top-20 -left-20 w-64 h-64 bg-white/10 rounded-full blur-3xl"></div>
                </div>

                <!-- Right Side - Login Form -->
                <div class="p-8 lg:p-12">
                    <!-- Mobile Logo -->
                    <div class="lg:hidden text-center mb-8">
                        <div class="w-20 h-20 mx-auto bg-gradient-to-br from-[#6C3CE1] to-[#9B6BFF] rounded-2xl flex items-center justify-center shadow-xl">
                            <img 
                                src="/logo.jpeg" 
                                alt="SoftNiiq Logo" 
                                class="w-14 h-14 rounded-full"
                            />
                        </div>
                        <h2 class="mt-4 text-2xl font-bold text-gray-900">Welcome Back</h2>
                        <p class="text-gray-500 text-sm">Sign in to your account</p>
                    </div>

                    <!-- Status Message -->
                    <div v-if="status" class="mb-6 rounded-xl bg-green-50 p-4 border border-green-200 animate-slideDown">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-green-800">{{ status }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Login Form -->
                    <form @submit.prevent="submit" class="space-y-6">
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                            <div class="relative group">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400 group-focus-within:text-[#6C3CE1] transition-colors duration-300" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/>
                                        <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/>
                                    </svg>
                                </div>
                                <TextInput
                                    id="email"
                                    type="email"
                                    v-model="form.email"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="you@example.com"
                                    class="w-full pl-10 pr-4 py-3 border-gray-300 focus:border-[#6C3CE1] focus:ring-[#6C3CE1] rounded-xl transition-all duration-300"
                                />
                            </div>
                            <div v-if="form.errors.email" class="mt-2 text-sm text-red-600">{{ form.errors.email }}</div>
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                            </div>
                            <div class="relative group">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400 group-focus-within:text-[#6C3CE1] transition-colors duration-300" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                    </svg>
                                </div>
                                <TextInput
                                    id="password"
                                    type="password"
                                    v-model="form.password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Enter your password"
                                    class="w-full pl-10 pr-4 py-3 border-gray-300 focus:border-[#6C3CE1] focus:ring-[#6C3CE1] rounded-xl transition-all duration-300"
                                />
                            </div>
                            <div v-if="form.errors.password" class="mt-2 text-sm text-red-600">{{ form.errors.password }}</div>
                            
                            <div class="mt-2 text-right">
                                <Link
                                    v-if="canResetPassword"
                                    :href="route('password.request')"
                                    class="text-xs text-[#6C3CE1] hover:text-[#5B32C4] transition-colors duration-300 font-medium"
                                >
                                    Forgot password?
                                </Link>
                            </div>
                        </div>

                        <div class="flex items-center">
                            <Checkbox 
                                name="remember" 
                                v-model:checked="form.remember"
                                class="rounded border-gray-300 text-[#6C3CE1] focus:ring-[#6C3CE1] transition duration-300"
                            />
                            <label for="remember" class="ml-2 block text-sm text-gray-600">Remember me</label>
                        </div>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full py-3 px-4 bg-gradient-to-r from-[#6C3CE1] to-[#9B6BFF] hover:from-[#5B32C4] hover:to-[#8A5AE6] text-white font-semibold rounded-xl transition-all duration-300 transform hover:scale-[1.02] hover:shadow-lg hover:shadow-[#6C3CE1]/25 focus:outline-none focus:ring-2 focus:ring-[#6C3CE1] focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:scale-100 relative overflow-hidden group"
                        >
                            <span class="absolute inset-0 w-full h-full bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-700"></span>
                            <span v-if="form.processing" class="flex items-center justify-center">
                                <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Signing in...
                            </span>
                            <span v-else class="relative z-10">Sign In</span>
                        </button>

                        <div class="text-center">
                            <p class="text-sm text-gray-600">
                                Don't have an account?
                                <Link :href="route('register')" class="text-[#6C3CE1] hover:text-[#5B32C4] font-medium transition-colors duration-300 hover:underline">
                                    Create one now
                                </Link>
                            </p>
                        </div>

                        <!-- Divider -->
                        <div class="relative">
                            <div class="absolute inset-0 flex items-center">
                                <div class="w-full border-t border-gray-200"></div>
                            </div>
                            <div class="relative flex justify-center text-sm">
                                <span class="px-4 bg-white text-gray-500">Secure Login</span>
                            </div>
                        </div>

                        <!-- Security Badges -->
                        <div class="flex justify-center items-center gap-4 text-xs text-gray-500">
                            <span class="flex items-center gap-1">
                                <svg class="w-3 h-3 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                </svg>
                                SSL Encrypted
                            </span>
                            <span class="w-px h-3 bg-gray-300"></span>
                            <span class="flex items-center gap-1">
                                <svg class="w-3 h-3 text-blue-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
                                </svg>
                                Secure Connection
                            </span>
                            <span class="w-px h-3 bg-gray-300"></span>
                            <span class="flex items-center gap-1">
                                <svg class="w-3 h-3 text-purple-500" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/>
                                </svg>
                                Fast & Reliable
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

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.animate-float {
    animation: float 4s ease-in-out infinite;
}

.animate-slideDown {
    animation: slideDown 0.5s ease-out forwards;
}

.bg-pattern {
    background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
}
</style>