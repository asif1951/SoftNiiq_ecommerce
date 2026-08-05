<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';

const shipments = ref([
    { id: '#SHP-001', order: '#ORD-001', customer: 'John Doe', carrier: 'Steadfast', status: 'Delivered', date: '2024-01-15' },
    { id: '#SHP-002', order: '#ORD-002', customer: 'Jane Smith', carrier: 'Pathao', status: 'In Transit', date: '2024-01-15' },
    { id: '#SHP-003', order: '#ORD-003', customer: 'Mike Johnson', carrier: 'RedX', status: 'Processing', date: '2024-01-14' },
]);
</script>

<template>
    <Head title="Shipping Report" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold leading-tight text-gray-800 dark:text-gray-200">
                        🚚 Shipping Report
                    </h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Shipping and delivery analytics</p>
                </div>
                <button class="px-6 py-2.5 bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-200 font-semibold flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    Export Report
                </button>
            </div>
        </template>

        <div class="py-4 sm:py-6">
            <div class="max-w-7xl mx-auto px-3 sm:px-4 lg:px-8">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-4 sm:p-6 border border-gray-100 dark:border-gray-700">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total Shipments</p>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">342</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-4 sm:p-6 border border-gray-100 dark:border-gray-700">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Delivered</p>
                        <p class="text-2xl font-bold text-green-600">298</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-4 sm:p-6 border border-gray-100 dark:border-gray-700">
                        <p class="text-sm text-gray-500 dark:text-gray-400">In Transit</p>
                        <p class="text-2xl font-bold text-yellow-600">32</p>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-4 sm:p-6 border border-gray-100 dark:border-gray-700">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Delayed</p>
                        <p class="text-2xl font-bold text-red-600">12</p>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl overflow-hidden border border-gray-100 dark:border-gray-700">
                    <div class="p-4 sm:p-6">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Shipment Details</h3>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="border-b border-gray-200 dark:border-gray-700">
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Shipment ID</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Order</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Customer</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Carrier</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Status</th>
                                        <th class="text-left py-3 px-4 text-gray-600 dark:text-gray-400">Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="shipment in shipments" :key="shipment.id" class="border-b border-gray-100 dark:border-gray-700">
                                        <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">{{ shipment.id }}</td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ shipment.order }}</td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ shipment.customer }}</td>
                                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">{{ shipment.carrier }}</td>
                                        <td class="py-3 px-4">
                                            <span class="px-2 py-1 text-xs rounded-full"
                                                :class="{
                                                    'bg-green-100 text-green-800': shipment.status === 'Delivered',
                                                    'bg-yellow-100 text-yellow-800': shipment.status === 'In Transit',
                                                    'bg-orange-100 text-orange-800': shipment.status === 'Processing',
                                                    'bg-red-100 text-red-800': shipment.status === 'Delayed',
                                                }">
                                                {{ shipment.status }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-gray-500 dark:text-gray-400">{{ shipment.date }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>