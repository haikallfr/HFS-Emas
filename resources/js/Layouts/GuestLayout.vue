<script setup lang="ts">
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="min-h-screen bg-coal-950 px-4 py-8 text-sand-50 sm:px-6">
        <div class="mx-auto grid min-h-[calc(100vh-4rem)] max-w-6xl gap-10 lg:grid-cols-[1.1fr_0.9fr] lg:items-center">
            <div class="space-y-8">
                <Link href="/" class="inline-flex items-center gap-4 text-sand-100">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-400/12 text-amber-200">
                        <ApplicationLogo class="h-9 w-9" />
                    </span>
                    <div>
                        <div class="font-display text-lg font-semibold tracking-[0.08em] text-sand-50">HFS Mining System</div>
                        <div class="text-sm text-sand-200/60">Internal command surface</div>
                    </div>
                </Link>

                <div class="space-y-5">
                    <span class="eyebrow">Secure Access</span>
                    <h1 class="max-w-xl font-display text-4xl font-semibold leading-tight text-white sm:text-5xl">
                        Workspace awal untuk operasional tambang emas.
                    </h1>
                    <p class="max-w-xl text-base leading-8 text-sand-200/72">
                        Fondasi sistem sudah disiapkan untuk dashboard, master data, approval, dan laporan.
                        Masuk untuk mulai mengaktifkan modul yang Anda butuhkan lebih dulu.
                    </p>
                </div>
            </div>

            <div class="panel max-w-xl lg:justify-self-end">
                <slot />
            </div>
        </div>
    </div>
</template>
