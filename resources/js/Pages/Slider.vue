<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Slider" />

    <AppLayout>
        <template #header>
            <h2 class="text-xl font-semibold">
                Hero Slider
            </h2>
        </template>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-bold mb-2">
                Slider Management
            </h3>

            <p>
                এখান থেকে Hero Slider manage করা হবে।
            </p>
        </div>
    </AppLayout>
</template>