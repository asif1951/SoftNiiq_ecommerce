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
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Reset Password
            </h2>
        </template>

        <div class="py-8 sm:py-12">
            <div class="max-w-md mx-auto px-4 sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-soft rounded-2xl p-6 sm:p-8 md:p-10 soft-card">
                    <!-- status message -->
                    <div v-if="status" class="mb-6 font-medium text-sm text-green-600 bg-green-50/70 px-4 py-3 rounded-xl border border-green-100/60">
                        {{ status }}
                    </div>

                    <!-- description -->
                    <div class="mb-6 text-sm text-gray-600 leading-relaxed">
                        Forgot your password? No problem. Just let us know your email address and we will email you a password reset
                        link that will allow you to choose a new one.
                    </div>

                    <form @submit.prevent="submit">
                        <div>
                            <InputLabel for="email" value="Email" class="text-sm font-medium text-gray-700" />

                            <TextInput
                                id="email"
                                type="email"
                                class="mt-1 block w-full border-gray-200 focus:border-soft-blue focus:ring-soft-blue/20 rounded-xl shadow-sm"
                                v-model="form.email"
                                required
                                autofocus
                                autocomplete="username"
                            />

                            <InputError class="mt-2" :message="form.errors.email" />
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-end mt-6 gap-3">
                            <PrimaryButton
                                :class="{ 'opacity-25': form.processing }"
                                :disabled="form.processing"
                                class="btn-soft-primary w-full sm:w-auto"
                            >
                                Email Password Reset Link
                            </PrimaryButton>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
/* ===== SoftNiiq-inspired styling with enhanced responsiveness ===== */
.soft-card {
    background: #ffffff;
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.04), 0 6px 12px rgba(0, 0, 0, 0.02);
    border: 1px solid rgba(230, 240, 255, 0.5);
    transition: box-shadow 0.25s ease, transform 0.2s ease;
}

.soft-card:hover {
    box-shadow: 0 20px 40px rgba(0, 40, 100, 0.06), 0 8px 16px rgba(0, 0, 0, 0.02);
    transform: translateY(-2px);
}

/* header accent – soft blue underline */
.font-semibold.text-xl.text-gray-800 {
    position: relative;
    display: inline-block;
    letter-spacing: -0.01em;
}

.font-semibold.text-xl.text-gray-800::after {
    content: '';
    position: absolute;
    left: 0;
    bottom: -6px;
    width: 40px;
    height: 4px;
    background: linear-gradient(90deg, #6c8cff 0%, #a78bfa 80%);
    border-radius: 4px;
    opacity: 0.6;
}

/* primary button – SoftNiiq gradient */
.btn-soft-primary {
    background: linear-gradient(135deg, #6c8cff 0%, #8b7cff 100%) !important;
    border: none !important;
    color: white !important;
    font-weight: 500 !important;
    padding: 0.65rem 1.8rem !important;
    border-radius: 40px !important;
    box-shadow: 0 6px 14px rgba(108, 140, 255, 0.25) !important;
    transition: all 0.25s ease !important;
    letter-spacing: 0.01em;
    min-height: 48px;
}

.btn-soft-primary:hover {
    transform: scale(1.02) translateY(-1px);
    box-shadow: 0 10px 24px rgba(108, 140, 255, 0.35) !important;
}

.btn-soft-primary:disabled {
    opacity: 0.6;
    transform: none !important;
    box-shadow: 0 4px 12px rgba(108, 140, 255, 0.15) !important;
}

/* input focus – soft blue glow */
:deep(input:focus),
:deep(textarea:focus),
:deep(select:focus) {
    border-color: #7c8cff !important;
    box-shadow: 0 0 0 3px rgba(108, 140, 255, 0.15) !important;
}

/* label styling */
:deep(.input-label) {
    font-weight: 500;
    color: #1e293b;
}

/* error message styling */
:deep(.input-error) {
    color: #b91c1c;
    font-size: 0.85rem;
    padding-left: 0.25rem;
}

/* status message – softer green */
.text-green-600 {
    color: #0b6e4f !important;
}

/* ===== RESPONSIVE BREAKPOINTS ===== */
/* Mobile First – extra small devices (<= 480px) */
@media (max-width: 480px) {
    .py-8 {
        padding-top: 1.5rem;
        padding-bottom: 1.5rem;
    }
    .soft-card {
        padding: 1.25rem !important;
        border-radius: 16px;
    }
    .btn-soft-primary {
        width: 100%;
        padding: 0.7rem 1.5rem !important;
        font-size: 0.95rem;
        min-height: 44px;
    }
    .flex.flex-col.sm\:flex-row {
        gap: 0.75rem;
    }
    .text-sm.text-gray-600 {
        font-size: 0.875rem;
        line-height: 1.6;
    }
    .mb-6 {
        margin-bottom: 1.25rem;
    }
}

/* Small devices – mobile (481px - 640px) */
@media (min-width: 481px) and (max-width: 640px) {
    .py-8 {
        padding-top: 2rem;
        padding-bottom: 2rem;
    }
    .soft-card {
        padding: 1.5rem !important;
        border-radius: 18px;
    }
    .btn-soft-primary {
        width: 100%;
        padding: 0.7rem 1.6rem !important;
        min-height: 46px;
    }
    .flex.flex-col.sm\:flex-row {
        gap: 0.75rem;
    }
}

/* Medium devices – tablets (641px - 1024px) */
@media (min-width: 641px) and (max-width: 1024px) {
    .py-12 {
        padding-top: 3rem;
        padding-bottom: 3rem;
    }
    .soft-card {
        padding: 2rem !important;
        border-radius: 22px;
    }
    .btn-soft-primary {
        padding: 0.65rem 2rem !important;
        min-height: 48px;
    }
    .max-w-md {
        max-width: 28rem;
    }
}

/* Large devices – laptops & desktops (>= 1025px) */
@media (min-width: 1025px) {
    .py-12 {
        padding-top: 4rem;
        padding-bottom: 4rem;
    }
    .soft-card {
        padding: 2.5rem !important;
        border-radius: 28px;
    }
    .btn-soft-primary {
        padding: 0.7rem 2.2rem !important;
        min-height: 50px;
    }
    .max-w-md {
        max-width: 32rem;
    }
}

/* Extra large devices (>= 1440px) */
@media (min-width: 1440px) {
    .py-12 {
        padding-top: 5rem;
        padding-bottom: 5rem;
    }
    .soft-card {
        padding: 3rem !important;
        border-radius: 32px;
    }
    .max-w-md {
        max-width: 36rem;
    }
    .btn-soft-primary {
        padding: 0.8rem 2.5rem !important;
        font-size: 1.05rem;
        min-height: 54px;
    }
}

/* subtle link style (if any) */
:deep(a) {
    color: #6c8cff;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.2s;
}
:deep(a:hover) {
    color: #4f6ef0;
}

/* Ensure proper spacing for very small screens */
@media (max-width: 360px) {
    .soft-card {
        padding: 1rem !important;
        border-radius: 14px;
    }
    .btn-soft-primary {
        font-size: 0.85rem;
        padding: 0.6rem 1rem !important;
        min-height: 40px;
    }
    .text-sm.text-gray-600 {
        font-size: 0.8rem;
    }
}
</style>