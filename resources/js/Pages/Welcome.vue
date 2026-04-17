<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
    focusPoints: string[];
}>();
</script>

<template>
    <Head title="HFS Mining System" />

    <div class="min-h-screen overflow-hidden bg-coal-950 text-sand-50">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_15%_20%,_rgba(250,191,73,0.18),_transparent_28%),radial-gradient(circle_at_85%_30%,_rgba(59,130,246,0.14),_transparent_22%),linear-gradient(180deg,_rgba(15,23,42,0.18),_transparent_45%)]" />
        <div class="absolute inset-y-0 right-[-14rem] w-[40rem] rotate-12 bg-[linear-gradient(180deg,rgba(250,191,73,0.28),rgba(250,191,73,0))]" />

        <div class="relative mx-auto flex min-h-screen max-w-[1500px] flex-col px-5 py-6 sm:px-7 lg:px-10">
            <header class="flex items-center justify-between gap-4 py-2">
                <div>
                    <div class="font-display text-xl font-semibold tracking-[0.14em] text-white">HFS MINING SYSTEM</div>
                    <div class="mt-1 text-xs uppercase tracking-[0.28em] text-sand-200/48">
                        Internal gold mining operations
                    </div>
                </div>

                <nav v-if="canLogin" class="flex items-center gap-3">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('dashboard')"
                        class="chip-link"
                    >
                        Dashboard
                    </Link>
                    <template v-else>
                        <Link :href="route('login')" class="chip-link">Masuk</Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="rounded-full bg-amber-300 px-5 py-3 text-sm font-semibold text-coal-950 transition hover:bg-amber-200"
                        >
                            Buat Akses
                        </Link>
                    </template>
                </nav>
            </header>

            <main class="grid flex-1 items-center gap-16 py-10 lg:grid-cols-[1.1fr_0.9fr]">
                <section class="space-y-10">
                    <div class="space-y-6">
                        <span class="eyebrow">Architecture First</span>
                        <h1 class="max-w-4xl font-display text-5xl font-semibold leading-[0.94] text-white sm:text-6xl xl:text-7xl">
                            Fondasi website internal tambang emas yang siap tumbuh.
                        </h1>
                        <p class="max-w-2xl text-base leading-8 text-sand-200/74 sm:text-lg">
                            Website ini sudah dibangun sebagai command surface awal untuk sistem internal.
                            Anda bisa mulai dari versi simple, lalu membuka modul operasional, inventori, approval,
                            dan laporan saat kebutuhan final sudah jelas.
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="hero-stat">
                            <span class="hero-stat-label">Backend</span>
                            <strong class="hero-stat-value">Laravel 13</strong>
                        </div>
                        <div class="hero-stat">
                            <span class="hero-stat-label">Frontend</span>
                            <strong class="hero-stat-value">Vue 3 + Inertia</strong>
                        </div>
                        <div class="hero-stat">
                            <span class="hero-stat-label">Database Target</span>
                            <strong class="hero-stat-value">PostgreSQL</strong>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-4">
                        <Link
                            v-if="$page.props.auth.user"
                            :href="route('dashboard')"
                            class="rounded-full bg-amber-300 px-6 py-4 text-sm font-semibold text-coal-950 transition hover:bg-amber-200"
                        >
                            Buka Workspace
                        </Link>
                        <Link
                            v-else-if="canLogin"
                            :href="route('login')"
                            class="rounded-full bg-amber-300 px-6 py-4 text-sm font-semibold text-coal-950 transition hover:bg-amber-200"
                        >
                            Masuk ke Sistem
                        </Link>
                        <a href="#blueprint" class="chip-link">Lihat Blueprint</a>
                    </div>
                </section>

                <section id="blueprint" class="relative">
                    <div class="absolute inset-0 rounded-[40px] bg-[radial-gradient(circle_at_top,_rgba(250,191,73,0.18),_transparent_55%)] blur-2xl" />
                    <div class="relative overflow-hidden rounded-[36px] border border-white/10 bg-white/6 p-6 backdrop-blur">
                        <div class="panel-surface">
                            <div class="flex items-center justify-between gap-4 border-b border-white/8 pb-5">
                                <div>
                                    <div class="eyebrow">System Blueprint</div>
                                    <h2 class="mt-3 font-display text-2xl font-semibold text-white">Rollout bertahap</h2>
                                </div>
                                <span class="rounded-full border border-emerald-400/24 bg-emerald-400/10 px-4 py-2 text-xs uppercase tracking-[0.24em] text-emerald-200">
                                    Simple Start
                                </span>
                            </div>

                            <div class="mt-6 space-y-4">
                                <div
                                    v-for="point in focusPoints"
                                    :key="point"
                                    class="feature-line"
                                >
                                    <span class="feature-bullet" />
                                    <span>{{ point }}</span>
                                </div>
                            </div>

                            <div class="mt-8 grid gap-4 border-t border-white/8 pt-6 sm:grid-cols-2">
                                <div>
                                    <div class="eyebrow">Aktif Sekarang</div>
                                    <div class="mt-3 text-lg font-semibold text-white">Dashboard, Master Data, Pengaturan</div>
                                </div>
                                <div>
                                    <div class="eyebrow">Disiapkan Nanti</div>
                                    <div class="mt-3 text-lg font-semibold text-white">Operasional, Inventori, Approval, Laporan</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </div>
</template>
