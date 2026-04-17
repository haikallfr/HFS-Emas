<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { ModuleItem } from '@/types';
import { Head } from '@inertiajs/vue3';

defineProps<{
    headline: string;
    summary: string;
    metrics: {
        label: string;
        value: string;
        trend: string;
        caption: string;
    }[];
    sites: {
        name: string;
        status: string;
        detail: string;
        tone: 'good' | 'warn' | 'neutral';
    }[];
    visibleModules: ModuleItem[];
    roadmapModules: ModuleItem[];
}>();

const toneClass = {
    good: 'bg-emerald-400/12 text-emerald-200 border-emerald-300/20',
    warn: 'bg-amber-400/12 text-amber-200 border-amber-300/20',
    neutral: 'bg-slate-300/10 text-sand-200/80 border-white/10',
};
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout title="Dashboard" :description="summary">
        <section class="space-y-8">
            <div class="hero-shell">
                <div class="space-y-5">
                    <div class="flex items-center gap-3">
                        <span class="status-dot" />
                        <span class="eyebrow">Command Center</span>
                    </div>
                    <h2 class="max-w-3xl font-display text-3xl font-semibold leading-tight text-white sm:text-4xl">
                        {{ headline }}
                    </h2>
                    <p class="max-w-2xl text-sm leading-8 text-sand-200/74 sm:text-base">
                        {{ summary }}
                    </p>
                </div>

                <div class="mt-8 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div v-for="metric in metrics" :key="metric.label" class="metric-panel">
                        <span class="metric-label">{{ metric.label }}</span>
                        <strong class="metric-value">{{ metric.value }}</strong>
                        <div class="mt-4 flex items-center justify-between gap-3 text-xs uppercase tracking-[0.22em] text-sand-200/52">
                            <span>{{ metric.trend }}</span>
                            <span class="h-px flex-1 bg-white/10" />
                        </div>
                        <p class="mt-4 text-sm leading-7 text-sand-200/68">{{ metric.caption }}</p>
                    </div>
                </div>
            </div>

            <div class="grid gap-8 xl:grid-cols-[1.25fr_0.75fr]">
                <div class="panel">
                    <div class="section-heading">
                        <span class="eyebrow">Status Area</span>
                        <h3 class="text-xl font-semibold text-white">Kondisi site dan unit kerja</h3>
                    </div>

                    <div class="mt-6 space-y-3">
                        <div
                            v-for="site in sites"
                            :key="site.name"
                            class="site-row"
                        >
                            <div>
                                <div class="text-sm font-semibold text-white">{{ site.name }}</div>
                                <div class="mt-1 text-sm leading-7 text-sand-200/68">{{ site.detail }}</div>
                            </div>
                            <span class="rounded-full border px-4 py-2 text-xs uppercase tracking-[0.22em]" :class="toneClass[site.tone]">
                                {{ site.status }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="section-heading">
                        <span class="eyebrow">Modul Tampil</span>
                        <h3 class="text-xl font-semibold text-white">Yang siap dipakai sekarang</h3>
                    </div>
                    <div class="mt-6 space-y-3">
                        <a
                            v-for="module in visibleModules"
                            :key="module.slug"
                            :href="route('modules.show', module.slug)"
                            class="next-module-link"
                        >
                            <div>
                                <div class="text-sm font-semibold text-white">{{ module.label }}</div>
                                <div class="mt-1 text-xs leading-6 text-sand-200/68">{{ module.summary }}</div>
                            </div>
                            <span class="rounded-full border border-white/10 px-3 py-1 text-[11px] uppercase tracking-[0.22em] text-sand-200/60">
                                Aktif
                            </span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="section-heading">
                    <span class="eyebrow">Roadmap Modul</span>
                    <h3 class="text-xl font-semibold text-white">Bagian yang sudah disiapkan untuk tahap berikutnya</h3>
                </div>

                <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div v-for="module in roadmapModules" :key="module.slug" class="roadmap-tile">
                        <div class="flex items-center justify-between gap-3">
                            <div class="text-sm font-semibold text-white">{{ module.label }}</div>
                            <span class="rounded-full border border-white/10 px-3 py-1 text-[10px] uppercase tracking-[0.2em] text-sand-200/56">
                                {{ module.status === 'planned' ? 'Siap diaktifkan' : 'Aktif' }}
                            </span>
                        </div>
                        <div class="mt-3 text-sm leading-7 text-sand-200/70">
                            {{ module.summary }}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
