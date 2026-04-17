<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import type { ModuleItem } from '@/types';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    module: ModuleItem;
    activeCount: number;
    menuCount: number;
    nextModules: Pick<ModuleItem, 'slug' | 'label' | 'summary' | 'status'>[];
    notes: string[];
}>();

const statusLabel: Record<ModuleItem['status'], string> = {
    active: 'Aktif',
    planned: 'Disiapkan',
    hidden: 'Disembunyikan',
};
</script>

<template>
    <Head :title="module.label" />

    <AuthenticatedLayout :title="module.label" :description="module.summary">
        <section class="grid gap-8 xl:grid-cols-[1.3fr_0.7fr]">
            <div class="panel space-y-8">
                <div class="space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="status-dot" />
                        <span class="eyebrow">Blueprint Modul</span>
                    </div>
                    <h1 class="text-3xl font-semibold text-white">{{ module.label }}</h1>
                    <p class="max-w-2xl text-sm leading-7 text-sand-200/82">
                        {{ module.summary }}
                    </p>
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    <div class="metric-panel">
                        <span class="metric-label">Status</span>
                        <strong class="metric-value">{{ statusLabel[module.status] }}</strong>
                    </div>
                    <div class="metric-panel">
                        <span class="metric-label">Modul Aktif</span>
                        <strong class="metric-value">{{ activeCount }}</strong>
                    </div>
                    <div class="metric-panel">
                        <span class="metric-label">Menu Tampil</span>
                        <strong class="metric-value">{{ menuCount }}</strong>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="section-heading">
                        <span class="eyebrow">Ruang Lingkup Awal</span>
                        <h2 class="text-xl font-semibold text-white">Fondasi yang sudah disiapkan</h2>
                    </div>
                    <div class="grid gap-3">
                        <div
                            v-for="feature in module.planned_features"
                            :key="feature"
                            class="feature-line"
                        >
                            <span class="feature-bullet" />
                            <span>{{ feature }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <aside class="space-y-6">
                <div class="panel">
                    <div class="section-heading">
                        <span class="eyebrow">Catatan Implementasi</span>
                        <h2 class="text-xl font-semibold text-white">Arah pengerjaan</h2>
                    </div>
                    <div class="mt-4 space-y-3 text-sm leading-7 text-sand-200/76">
                        <p v-for="note in notes" :key="note">
                            {{ note }}
                        </p>
                    </div>
                </div>

                <div class="panel">
                    <div class="section-heading">
                        <span class="eyebrow">Lanjutkan Nanti</span>
                        <h2 class="text-xl font-semibold text-white">Modul berikutnya</h2>
                    </div>
                    <div class="mt-4 space-y-3">
                        <Link
                            v-for="item in nextModules"
                            :key="item.slug"
                            :href="route('modules.show', item.slug)"
                            class="next-module-link"
                        >
                            <div>
                                <div class="text-sm font-semibold text-white">{{ item.label }}</div>
                                <div class="mt-1 text-xs leading-6 text-sand-200/70">{{ item.summary }}</div>
                            </div>
                            <span class="rounded-full border border-white/10 px-3 py-1 text-[11px] uppercase tracking-[0.22em] text-sand-200/66">
                                {{ statusLabel[item.status] }}
                            </span>
                        </Link>
                    </div>
                </div>
            </aside>
        </section>
    </AuthenticatedLayout>
</template>
