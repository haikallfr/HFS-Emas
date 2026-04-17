<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();
</script>

<template>
    <Head title="Profile" />

    <AuthenticatedLayout title="Profile" description="Kelola informasi akun, password, dan keamanan akses Anda.">
        <div class="mx-auto max-w-5xl space-y-6">
            <div class="rounded-[28px] border border-white/10 bg-white/95 p-4 shadow sm:p-8">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="max-w-xl"
                    />
            </div>

            <div class="rounded-[28px] border border-white/10 bg-white/95 p-4 shadow sm:p-8">
                    <UpdatePasswordForm class="max-w-xl" />
            </div>

            <div class="rounded-[28px] border border-white/10 bg-white/95 p-4 shadow sm:p-8">
                    <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
