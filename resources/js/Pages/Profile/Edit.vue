<template>
    <Head title="Profile" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Profile</h2>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Profile Information -->
                <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg soft-card">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="max-w-xl"
                    />
                </div>

                <!-- Update Password -->
                <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg soft-card">
                    <UpdatePasswordForm class="max-w-xl" />
                </div>

                <!-- Delete Account -->
                <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg soft-card">
                    <DeleteUserForm class="max-w-xl" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});
</script>

<style scoped>
/* ===== SoftNiiq-inspired styling ===== */
/* only adds visual enhancements, keeps all functionality and structure */
.soft-card {
    border-radius: 20px;
    background: #ffffff;
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.04), 0 6px 12px rgba(0, 0, 0, 0.02);
    transition: box-shadow 0.25s ease, transform 0.2s ease;
    border: 1px solid rgba(230, 240, 255, 0.6);
}

.soft-card:hover {
    box-shadow: 0 20px 40px rgba(0, 40, 100, 0.06), 0 8px 16px rgba(0, 0, 0, 0.02);
    transform: translateY(-2px);
}

/* header accent – subtle SoftNiiq touch */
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

/* form elements inside cards get a gentle lift */
:deep(.max-w-xl) {
    width: 100%;
}

/* responsive spacing & padding fine-tuned for all devices */
@media (max-width: 640px) {
    .py-12 {
        padding-top: 2rem;
        padding-bottom: 2rem;
    }
    .space-y-6 > * + * {
        margin-top: 1.5rem;
    }
    .p-4 {
        padding: 1.25rem;
    }
    .soft-card {
        border-radius: 16px;
    }
}

@media (min-width: 641px) and (max-width: 1024px) {
    .py-12 {
        padding-top: 3rem;
        padding-bottom: 3rem;
    }
    .p-4 {
        padding: 1.5rem;
    }
    .soft-card {
        border-radius: 18px;
    }
}

@media (min-width: 1025px) {
    .py-12 {
        padding-top: 4rem;
        padding-bottom: 4rem;
    }
    .p-4 {
        padding: 2rem;
    }
    .soft-card {
        border-radius: 24px;
    }
}

/* ensure all child components inherit soft styling */
:deep(.soft-card *) {
    transition: all 0.2s ease;
}

/* subtle input focus ring – SoftNiiq blue */
:deep(input:focus),
:deep(textarea:focus),
:deep(select:focus) {
    border-color: #7c8cff !important;
    box-shadow: 0 0 0 3px rgba(108, 140, 255, 0.15) !important;
}

/* button primary – soft blue gradient (only if used inside forms) */
:deep(.btn-primary),
:deep(button[type="submit"]) {
    background: linear-gradient(135deg, #6c8cff 0%, #8b7cff 100%) !important;
    border: none !important;
    color: white !important;
    font-weight: 500 !important;
    padding: 0.6rem 1.6rem !important;
    border-radius: 40px !important;
    box-shadow: 0 6px 14px rgba(108, 140, 255, 0.25) !important;
    transition: all 0.25s ease !important;
}

:deep(.btn-primary:hover),
:deep(button[type="submit"]:hover) {
    transform: scale(1.02) translateY(-1px);
    box-shadow: 0 10px 24px rgba(108, 140, 255, 0.35) !important;
}

/* secondary / destructive buttons (delete) – keep soft but clear */
:deep(.btn-danger) {
    background: #fee2e2 !important;
    color: #b91c1c !important;
    border-radius: 40px !important;
    font-weight: 500 !important;
    border: 1px solid #fecaca !important;
    transition: all 0.25s ease !important;
}

:deep(.btn-danger:hover) {
    background: #fecaca !important;
    transform: scale(1.02);
    box-shadow: 0 6px 16px rgba(185, 28, 28, 0.1);
}

/* keep inertia links clean */
:deep(a) {
    color: #6c8cff;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.2s;
}
:deep(a:hover) {
    color: #4f6ef0;
}

/* status message (verify email) soft styling */
:deep(.text-sm.text-gray-600) {
    background: #f0f5ff;
    padding: 0.5rem 1rem;
    border-radius: 40px;
    border-left: 4px solid #6c8cff;
    color: #1e293b;
}
</style>