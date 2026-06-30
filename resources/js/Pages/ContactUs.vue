<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
    laravelVersion: {
        type: String,
        required: true,
    },
    phpVersion: {
        type: String,
        required: true,
    },
});

// Form state
const form = ref({
    name: '',
    email: '',
    phone: '',
    subject: '',
    message: ''
});

const submitted = ref(false);

const submitForm = () => {
    submitted.value = true;
    setTimeout(() => {
        submitted.value = false;
        form.value = {
            name: '',
            email: '',
            phone: '',
            subject: '',
            message: ''
        };
        alert('Thank you for your message! We will get back to you soon.');
    }, 1500);
};
</script>

<template>
    <AppLayout 
        :can-login="canLogin" 
        :can-register="canRegister"
        :laravel-version="laravelVersion"
        :php-version="phpVersion"
    >
        <Head title="Contact Us | SoftNiiq E-commerce" />

        <div class="bg-gradient-to-br from-gray-50 via-white to-gray-50 dark:from-gray-900 dark:via-gray-800 dark:to-gray-900 min-h-screen w-full">
            <div class="w-full px-3 sm:px-4 md:px-6 lg:px-8 xl:px-10 2xl:px-12 py-4 sm:py-6 md:py-8 lg:py-10 xl:py-12">
                
                <!-- Contact Header with Decorative Elements -->
                <div class="relative text-center mb-8 sm:mb-10 md:mb-12 lg:mb-16">
                    <div class="absolute inset-0 flex items-center justify-center opacity-5 dark:opacity-10">
                        <svg class="w-48 h-48 sm:w-64 sm:h-64 md:w-80 md:h-80 lg:w-96 lg:h-96" viewBox="0 0 200 200" fill="none">
                            <path d="M100 0C155.228 0 200 44.7715 200 100C200 155.228 155.228 200 100 200C44.7715 200 0 155.228 0 100C0 44.7715 44.7715 0 100 0Z" fill="url(#paint0_radial)"/>
                            <defs>
                                <radialGradient id="paint0_radial" cx="50%" cy="50%" r="50%">
                                    <stop offset="0%" stop-color="#3B82F6" stop-opacity="0.1"/>
                                    <stop offset="100%" stop-color="#3B82F6" stop-opacity="0"/>
                                </radialGradient>
                            </defs>
                        </svg>
                    </div>
                    
                    <div class="relative">
                        <div class="inline-flex items-center gap-2 sm:gap-3 bg-blue-50 dark:bg-blue-900/20 px-4 sm:px-5 md:px-6 py-1.5 sm:py-2 rounded-full mb-3 sm:mb-4">
                            <span class="text-lg sm:text-xl md:text-2xl lg:text-3xl">📞</span>
                            <span class="text-[10px] sm:text-xs md:text-sm font-semibold text-blue-600 dark:text-blue-400">24/7 Support Available</span>
                        </div>
                        <h1 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl xl:text-6xl font-extrabold bg-gradient-to-r from-blue-600 via-purple-600 to-pink-600 bg-clip-text text-transparent">
                            Contact Us
                        </h1>
                        <div class="flex items-center justify-center gap-2 sm:gap-3 mt-2 sm:mt-3">
                            <div class="w-8 sm:w-10 md:w-12 h-0.5 sm:h-1 bg-gradient-to-r from-blue-500 to-purple-500 rounded-full"></div>
                            <div class="w-2 h-2 sm:w-2.5 sm:h-2.5 md:w-3 md:h-3 rounded-full bg-gradient-to-r from-blue-500 to-purple-500"></div>
                            <div class="w-8 sm:w-10 md:w-12 h-0.5 sm:h-1 bg-gradient-to-r from-purple-500 to-pink-500 rounded-full"></div>
                        </div>
                        <p class="text-[10px] sm:text-xs md:text-sm lg:text-base text-gray-600 dark:text-gray-400 mt-3 sm:mt-4 max-w-2xl mx-auto px-3 sm:px-4">
                            We'd love to hear from you! Whether you have a question about our products, need help with your order, or just want to share feedback — we're here to help.
                        </p>
                    </div>
                </div>

                <!-- Contact Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 md:gap-8 lg:gap-10">
                    
                    <!-- Contact Information Cards -->
                    <div class="lg:col-span-1 space-y-4 sm:space-y-5 md:space-y-6">
                        <!-- Main Contact Card -->
                        <div class="bg-white dark:bg-gray-800 rounded-2xl sm:rounded-3xl shadow-xl hover:shadow-2xl transition-all duration-300 overflow-hidden border border-gray-100 dark:border-gray-700">
                            <div class="bg-gradient-to-r from-blue-600 to-purple-600 px-4 sm:px-6 md:px-7 py-3 sm:py-4 md:py-5">
                                <h2 class="text-xs sm:text-sm md:text-base lg:text-lg font-bold text-white flex items-center gap-2">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    Get in Touch
                                </h2>
                            </div>
                            <div class="p-4 sm:p-6 md:p-7 space-y-4 sm:space-y-5 md:space-y-6">
                                <!-- Address -->
                                <div class="flex items-start gap-3 sm:gap-4 group hover:translate-x-1 transition-transform duration-300">
                                    <div class="w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10 rounded-xl sm:rounded-2xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center flex-shrink-0 group-hover:bg-blue-100 dark:group-hover:bg-blue-900/30 transition-colors duration-300">
                                        <svg class="w-4 h-4 sm:w-4 sm:h-4 md:w-5 md:h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h4 class="text-[8px] sm:text-[10px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Address</h4>
                                        <p class="text-[10px] sm:text-xs md:text-sm font-medium text-gray-800 dark:text-gray-200">Sylhet, Bangladesh</p>
                                    </div>
                                </div>

                                <!-- Phone -->
                                <div class="flex items-start gap-3 sm:gap-4 group hover:translate-x-1 transition-transform duration-300">
                                    <div class="w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10 rounded-xl sm:rounded-2xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center flex-shrink-0 group-hover:bg-blue-100 dark:group-hover:bg-blue-900/30 transition-colors duration-300">
                                        <svg class="w-4 h-4 sm:w-4 sm:h-4 md:w-5 md:h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h4 class="text-[8px] sm:text-[10px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Phone</h4>
                                        <p class="text-[10px] sm:text-xs md:text-sm font-medium text-gray-800 dark:text-gray-200">+880 1319-513026</p>
                                    </div>
                                </div>

                                <!-- Email -->
                                <div class="flex items-start gap-3 sm:gap-4 group hover:translate-x-1 transition-transform duration-300">
                                    <div class="w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10 rounded-xl sm:rounded-2xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center flex-shrink-0 group-hover:bg-blue-100 dark:group-hover:bg-blue-900/30 transition-colors duration-300">
                                        <svg class="w-4 h-4 sm:w-4 sm:h-4 md:w-5 md:h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h4 class="text-[8px] sm:text-[10px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Email</h4>
                                        <p class="text-[10px] sm:text-xs md:text-sm font-medium text-gray-800 dark:text-gray-200">support@softniiq.com</p>
                                    </div>
                                </div>

                                <!-- Working Hours -->
                                <div class="flex items-start gap-3 sm:gap-4 group hover:translate-x-1 transition-transform duration-300">
                                    <div class="w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10 rounded-xl sm:rounded-2xl bg-blue-50 dark:bg-blue-900/20 flex items-center justify-center flex-shrink-0 group-hover:bg-blue-100 dark:group-hover:bg-blue-900/30 transition-colors duration-300">
                                        <svg class="w-4 h-4 sm:w-4 sm:h-4 md:w-5 md:h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h4 class="text-[8px] sm:text-[10px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Working Hours</h4>
                                        <p class="text-[10px] sm:text-xs md:text-sm font-medium text-gray-800 dark:text-gray-200">Sat-Thu: 9:00 AM - 8:00 PM (BST)</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Social Links Card -->
                        <div class="bg-white dark:bg-gray-800 rounded-2xl sm:rounded-3xl shadow-xl hover:shadow-2xl transition-all duration-300 overflow-hidden border border-gray-100 dark:border-gray-700">
                            <div class="px-4 sm:px-6 md:px-7 py-3 sm:py-4 md:py-5">
                                <h4 class="text-[10px] sm:text-xs md:text-sm font-bold text-gray-700 dark:text-gray-300 mb-3 sm:mb-4 flex items-center gap-2">
                                    <svg class="w-4 h-4 sm:w-4 sm:h-4 md:w-5 md:h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                    </svg>
                                    Connect With Us
                                </h4>
                                <div class="flex gap-2 sm:gap-3 md:gap-4 flex-wrap">
                                    <a href="#" class="group relative w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center hover:bg-blue-600 dark:hover:bg-blue-600 transition-all duration-300 transform hover:scale-110 hover:shadow-lg hover:shadow-blue-500/25">
                                        <svg class="w-4 h-4 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-600 dark:text-gray-400 group-hover:text-white transition-colors duration-300" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.99h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"/>
                                        </svg>
                                    </a>
                                    <a href="#" class="group relative w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center hover:bg-blue-400 dark:hover:bg-blue-400 transition-all duration-300 transform hover:scale-110 hover:shadow-lg hover:shadow-blue-400/25">
                                        <svg class="w-4 h-4 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-600 dark:text-gray-400 group-hover:text-white transition-colors duration-300" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.937 4.937 0 004.604 3.417 9.868 9.868 0 01-6.102 2.104c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 0021.647-4.506 13.944 13.944 0 001.952-5.143c.95-3.45 1.477-6.95 1.477-10.632 0-.688-.021-1.372-.063-2.052A9.935 9.935 0 0024 4.59z"/>
                                        </svg>
                                    </a>
                                    <a href="#" class="group relative w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center hover:bg-pink-600 dark:hover:bg-pink-600 transition-all duration-300 transform hover:scale-110 hover:shadow-lg hover:shadow-pink-500/25">
                                        <svg class="w-4 h-4 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-600 dark:text-gray-400 group-hover:text-white transition-colors duration-300" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12.017 0C5.396 0 .029 5.367.029 11.987c0 5.079 3.158 9.417 7.618 11.162-.105-.949-.199-2.403.041-3.439.219-.937 1.406-5.957 1.406-5.957s-.359-.72-.359-1.781c0-1.663.967-2.911 2.168-2.911 1.024 0 1.518.769 1.518 1.688 0 1.029-.653 2.567-.992 3.992-.285 1.193.6 2.165 1.775 2.165 2.128 0 3.768-2.245 3.768-5.487 0-2.861-2.063-4.869-5.008-4.869-3.41 0-5.409 2.562-5.409 5.199 0 1.033.394 2.143.889 2.741.099.12.112.225.085.345-.09.375-.293 1.199-.334 1.363-.053.225-.172.271-.393.165-1.47-.681-2.389-2.818-2.389-4.537 0-3.692 2.684-7.083 7.736-7.083 4.061 0 7.217 2.891 7.217 6.757 0 4.033-2.537 7.281-6.061 7.281-1.183 0-2.295-.617-2.675-1.349 0 0-.584 2.223-.727 2.768-.264 1.014-.976 2.283-1.456 3.057 1.094.333 2.257.517 3.468.517 6.62 0 11.988-5.367 11.988-11.987C24 5.369 18.623 0 12.017 0z"/>
                                        </svg>
                                    </a>
                                    <a href="#" class="group relative w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center hover:bg-blue-700 dark:hover:bg-blue-700 transition-all duration-300 transform hover:scale-110 hover:shadow-lg hover:shadow-blue-700/25">
                                        <svg class="w-4 h-4 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-600 dark:text-gray-400 group-hover:text-white transition-colors duration-300" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063 2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z"/>
                                        </svg>
                                    </a>
                                    <a href="#" class="group relative w-8 h-8 sm:w-9 sm:h-9 md:w-10 md:h-10 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center hover:bg-red-600 dark:hover:bg-red-600 transition-all duration-300 transform hover:scale-110 hover:shadow-lg hover:shadow-red-500/25">
                                        <svg class="w-4 h-4 sm:w-4 sm:h-4 md:w-5 md:h-5 text-gray-600 dark:text-gray-400 group-hover:text-white transition-colors duration-300" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Form - Enhanced -->
                    <div class="lg:col-span-2">
                        <div class="bg-white dark:bg-gray-800 rounded-2xl sm:rounded-3xl shadow-xl hover:shadow-2xl transition-all duration-300 overflow-hidden border border-gray-100 dark:border-gray-700">
                            <div class="bg-gradient-to-r from-blue-600 to-purple-600 px-4 sm:px-6 md:px-7 py-3 sm:py-4 md:py-5">
                                <h2 class="text-xs sm:text-sm md:text-base lg:text-lg font-bold text-white flex items-center gap-2">
                                    <svg class="w-4 h-4 sm:w-4 sm:h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                    Send Us a Message
                                </h2>
                            </div>
                            <div class="p-4 sm:p-6 md:p-8">
                                <form @submit.prevent="submitForm" class="space-y-4 sm:space-y-5 md:space-y-6">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5 md:gap-6">
                                        <div>
                                            <label class="block text-[10px] sm:text-xs md:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                                Full Name <span class="text-red-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-4 md:h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                    </svg>
                                                </div>
                                                <input 
                                                    v-model="form.name"
                                                    type="text" 
                                                    required
                                                    class="w-full pl-7 sm:pl-8 md:pl-9 pr-3 sm:pr-4 py-1.5 sm:py-2 md:py-2.5 rounded-xl sm:rounded-2xl border-2 border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white text-[10px] sm:text-xs md:text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300"
                                                    placeholder="Md. Rahim Khan"
                                                >
                                            </div>
                                        </div>
                                        <div>
                                            <label class="block text-[10px] sm:text-xs md:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                                Email Address <span class="text-red-500">*</span>
                                            </label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-4 md:h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                                    </svg>
                                                </div>
                                                <input 
                                                    v-model="form.email"
                                                    type="email" 
                                                    required
                                                    class="w-full pl-7 sm:pl-8 md:pl-9 pr-3 sm:pr-4 py-1.5 sm:py-2 md:py-2.5 rounded-xl sm:rounded-2xl border-2 border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white text-[10px] sm:text-xs md:text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300"
                                                    placeholder="rahim@example.com"
                                                >
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[10px] sm:text-xs md:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Phone Number</label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-4 md:h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                                </svg>
                                            </div>
                                            <input 
                                                v-model="form.phone"
                                                type="tel" 
                                                class="w-full pl-7 sm:pl-8 md:pl-9 pr-3 sm:pr-4 py-1.5 sm:py-2 md:py-2.5 rounded-xl sm:rounded-2xl border-2 border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white text-[10px] sm:text-xs md:text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300"
                                                placeholder="+880 1712-345678"
                                            >
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[10px] sm:text-xs md:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                            Subject <span class="text-red-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-4 md:h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z" />
                                                </svg>
                                            </div>
                                            <input 
                                                v-model="form.subject"
                                                type="text" 
                                                required
                                                class="w-full pl-7 sm:pl-8 md:pl-9 pr-3 sm:pr-4 py-1.5 sm:py-2 md:py-2.5 rounded-xl sm:rounded-2xl border-2 border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white text-[10px] sm:text-xs md:text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300"
                                                placeholder="Order Inquiry about Product"
                                            >
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[10px] sm:text-xs md:text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                            Message <span class="text-red-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <div class="absolute top-2 sm:top-2.5 left-3 flex items-start pointer-events-none">
                                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-4 md:h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                                </svg>
                                            </div>
                                            <textarea 
                                                v-model="form.message"
                                                rows="5"
                                                required
                                                class="w-full pl-7 sm:pl-8 md:pl-9 pr-3 sm:pr-4 py-1.5 sm:py-2 md:py-2.5 rounded-xl sm:rounded-2xl border-2 border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-900 dark:text-white text-[10px] sm:text-xs md:text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 resize-none"
                                                placeholder="Write your detailed message here..."
                                            ></textarea>
                                        </div>
                                    </div>

                                    <button 
                                        type="submit"
                                        :disabled="submitted"
                                        class="relative w-full bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white font-bold py-2 sm:py-2.5 md:py-3 px-6 rounded-xl sm:rounded-2xl transition-all duration-300 transform hover:scale-[1.02] hover:shadow-xl hover:shadow-blue-500/25 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none text-[10px] sm:text-xs md:text-sm lg:text-base overflow-hidden group"
                                    >
                                        <span class="absolute inset-0 w-full h-full bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full group-hover:translate-x-full transition-transform duration-1000"></span>
                                        <span v-if="!submitted" class="flex items-center justify-center gap-2">
                                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-4 md:h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                            </svg>
                                            Send Message
                                        </span>
                                        <span v-else class="flex items-center justify-center gap-2">
                                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 md:w-4 md:h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                            </svg>
                                            Sending...
                                        </span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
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

/* Custom responsive adjustments */
@media (max-width: 640px) {
    .pl-7 {
        padding-left: 1.75rem;
    }
    .pl-8 {
        padding-left: 2rem;
    }
    .pl-9 {
        padding-left: 2.25rem;
    }
}

@media (min-width: 641px) and (max-width: 768px) {
    .pl-8 {
        padding-left: 2rem;
    }
    .pl-9 {
        padding-left: 2.25rem;
    }
}
</style>