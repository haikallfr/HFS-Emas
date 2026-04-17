<script setup lang="ts">
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import IconGlyph from '@/Components/IconGlyph.vue';
import type { ModuleItem, PageProps } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    title?: string;
    description?: string;
}>();

const showingNavigationDropdown = ref(false);
const sidebarMinimized = ref(false);
const operatorMenuOpen = ref(true);
const page = usePage<PageProps>();

const isSuperAdmin = computed(() => page.props.auth.user?.role === 'super_admin');
const visibleModules = computed(() =>
    page.props.app.modules.filter((module) => module.menu && module.slug !== 'dashboard'),
);
const mainRoute = computed(() => (isSuperAdmin.value ? 'admin.dashboard' : 'operator.reports.create'));
const mainLabel = computed(() => (isSuperAdmin.value ? 'Fraud Monitor' : 'Form Laporan'));
const mainDescription = computed(() =>
    isSuperAdmin.value ? 'Pantau fraud score, foto, dan device sharing.' : 'Kirim laporan HM dan foto live.',
);
const operatorLinks = computed(() => [
    {
        key: 'fraud-monitor',
        href: route(mainRoute.value),
        active: route().current('admin.dashboard') || route().current('operator.reports.create'),
        icon: isSuperAdmin.value ? 'shield' : 'activity',
        title: isSuperAdmin.value ? 'Fraud Monitor' : 'Form Laporan',
        description: mainDescription.value,
    },
    ...(isSuperAdmin.value
        ? [
              {
                  key: 'audit-log',
                  href: route('admin.audit-log'),
                  active: route().current('admin.audit-log'),
                  icon: 'archive',
                  title: 'Audit Log',
                  description: 'Pantau login, logout, dan submit operator.',
              },
              {
                  key: 'unit-operator',
                  href: route('admin.operators.index'),
                  active: route().current('admin.operators.index'),
                  icon: 'layers',
                  title: 'Unit Operator',
                  description: 'Atur alat yang melekat ke akun operator.',
              },
          ]
        : []),
]);
const operatorSectionActive = computed(() => operatorLinks.value.some((link) => link.active));

const statusLabel: Record<ModuleItem['status'], string> = {
    active: 'Aktif',
    planned: 'Disiapkan',
    hidden: 'Disembunyikan',
};

function toggleSidebar() {
    sidebarMinimized.value = !sidebarMinimized.value;
}

function toggleOperatorMenu() {
    operatorMenuOpen.value = !operatorMenuOpen.value;
}

onMounted(() => {
    const savedSidebarState = window.localStorage.getItem('hfs-sidebar-minimized');
    const savedOperatorMenuState = window.localStorage.getItem('hfs-operator-menu-open');

    if (savedSidebarState !== null) {
        sidebarMinimized.value = savedSidebarState === 'true';
    }

    if (savedOperatorMenuState !== null) {
        operatorMenuOpen.value = savedOperatorMenuState === 'true';
    }

    if (operatorSectionActive.value) {
        operatorMenuOpen.value = true;
    }
});

watch(sidebarMinimized, (value) => {
    window.localStorage.setItem('hfs-sidebar-minimized', String(value));
});

watch(operatorMenuOpen, (value) => {
    window.localStorage.setItem('hfs-operator-menu-open', String(value));
});
</script>

<template>
    <div class="min-h-screen bg-coal-950 text-sand-50">
        <div class="absolute inset-x-0 top-0 h-96 bg-[radial-gradient(circle_at_top,_rgba(255,191,71,0.18),_transparent_52%)]" />
        <div class="relative mx-auto flex min-h-screen max-w-[1600px] flex-col lg:flex-row">
            <aside
                class="border-b border-white/8 px-5 py-5 transition-all duration-300 lg:border-b-0 lg:border-r lg:px-6 lg:py-7"
                :class="sidebarMinimized ? 'lg:w-[108px]' : 'lg:w-[300px]'"
            >
                <div class="flex items-center justify-between gap-4 lg:block">
                    <div class="flex items-center justify-between gap-3">
                        <Link :href="route('dashboard')" class="inline-flex min-w-0 items-center gap-4">
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-amber-300/12 text-amber-200">
                                <ApplicationLogo class="h-8 w-8" />
                            </span>
                            <div v-if="!sidebarMinimized" class="min-w-0">
                                <div class="font-display truncate text-lg font-semibold tracking-[0.08em] text-white">
                                    {{ $page.props.app.short_name }}
                                </div>
                                <div class="truncate text-xs uppercase tracking-[0.24em] text-sand-200/50">
                                    {{ $page.props.app.location }}
                                </div>
                            </div>
                        </Link>

                        <button
                            type="button"
                            class="hidden h-12 w-12 items-center justify-center rounded-2xl border border-white/10 bg-white/5 text-xs font-semibold uppercase tracking-[0.18em] text-sand-200/70 transition hover:border-white/20 hover:bg-white/8 lg:inline-flex"
                            :title="sidebarMinimized ? 'Expand sidebar' : 'Minimize sidebar'"
                            @click="toggleSidebar"
                        >
                            {{ sidebarMinimized ? '>>' : '<<' }}
                        </button>
                    </div>

                    <button
                        type="button"
                        class="inline-flex rounded-full border border-white/10 px-3 py-2 text-xs uppercase tracking-[0.22em] text-sand-200/70 lg:hidden"
                        @click="showingNavigationDropdown = !showingNavigationDropdown"
                    >
                        Menu
                    </button>
                </div>

                <div
                    :class="showingNavigationDropdown ? 'mt-8 block' : 'mt-8 hidden lg:block'"
                    class="space-y-8"
                >
                    <div class="space-y-4">
                        <div v-if="!sidebarMinimized" class="eyebrow">Workspace</div>
                        <nav class="space-y-2">
                            <div class="rounded-[28px] border border-white/8 bg-white/[0.03] p-2">
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-4 rounded-[22px] px-3 py-3 text-left transition hover:bg-white/5"
                                    :class="{ 'bg-white/5': operatorSectionActive }"
                                    title="Toggle Operator menu"
                                    @click="toggleOperatorMenu"
                                >
                                    <span class="sidebar-icon">
                                        <IconGlyph :name="isSuperAdmin ? 'activity' : 'shield'" />
                                    </span>
                                    <div v-if="!sidebarMinimized" class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="truncate text-sm font-semibold text-white">Operator</div>
                                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">
                                                {{ operatorMenuOpen ? 'Hide' : 'Show' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-xs text-sand-200/55">
                                            Fraud Monitor, Audit Log, dan Unit Operator.
                                        </div>
                                    </div>
                                </button>

                                <div
                                    v-if="sidebarMinimized || operatorMenuOpen"
                                    class="space-y-2"
                                    :class="sidebarMinimized ? 'mt-2' : 'mt-3'"
                                >
                                    <Link
                                        v-for="link in operatorLinks"
                                        :key="link.key"
                                        :href="link.href"
                                        class="sidebar-link"
                                        :class="{
                                            'sidebar-link-active': link.active,
                                            'justify-center px-2': sidebarMinimized,
                                        }"
                                        :title="link.title"
                                    >
                                        <span class="sidebar-icon">
                                            <IconGlyph :name="link.icon" />
                                        </span>
                                        <div v-if="!sidebarMinimized">
                                            <div class="text-sm font-semibold text-white">{{ link.title }}</div>
                                            <div class="text-xs text-sand-200/55">{{ link.description }}</div>
                                        </div>
                                    </Link>
                                </div>
                            </div>

                            <Link
                                v-for="module in isSuperAdmin ? visibleModules : []"
                                :key="module.slug"
                                :href="route('modules.show', module.slug)"
                                class="sidebar-link"
                                :class="{
                                    'sidebar-link-active': route().current('modules.show', module.slug),
                                    'justify-center px-2': sidebarMinimized,
                                }"
                                :title="module.label"
                            >
                                <span class="sidebar-icon">
                                    <IconGlyph :name="module.icon" />
                                </span>
                                <div v-if="!sidebarMinimized" class="min-w-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="truncate text-sm font-semibold text-white">{{ module.label }}</div>
                                        <span class="rounded-full border border-white/10 px-2 py-0.5 text-[10px] uppercase tracking-[0.18em] text-sand-200/52">
                                            {{ statusLabel[module.status] }}
                                        </span>
                                    </div>
                                    <div class="truncate text-xs text-sand-200/55">{{ module.summary }}</div>
                                </div>
                            </Link>
                        </nav>
                    </div>

                    <div v-if="!sidebarMinimized" class="rounded-[28px] border border-white/10 bg-white/5 p-5">
                        <div class="eyebrow">{{ isSuperAdmin ? 'Review' : 'Operator' }}</div>
                        <div class="mt-3 text-sm leading-7 text-sand-200/74">
                            {{
                                isSuperAdmin
                                    ? 'Dashboard ini fokus pada pengecekan laporan HM, indikator fraud, dan bukti foto lapangan.'
                                    : 'Halaman operator dibuat sesingkat mungkin agar laporan HM bisa dikirim cepat dari perangkat mobile.'
                            }}
                        </div>
                    </div>
                </div>
            </aside>

            <div class="min-w-0 flex-1 px-5 py-5 lg:px-8 lg:py-7">
                <header class="flex flex-col gap-6 border-b border-white/8 pb-6 lg:flex-row lg:items-start lg:justify-between">
                    <div class="space-y-3">
                        <div class="eyebrow">Internal Mining System</div>
                        <h1 class="font-display text-3xl font-semibold tracking-tight text-white sm:text-4xl">
                            {{ props.title ?? 'Dashboard' }}
                        </h1>
                        <p v-if="props.description" class="max-w-3xl text-sm leading-7 text-sand-200/72">
                            {{ props.description }}
                        </p>
                    </div>

                    <div class="flex items-center gap-3 self-start">
                        <Link :href="route('profile.edit')" class="chip-link">Profil</Link>
                        <Dropdown align="right" width="48">
                            <template #trigger>
                                <span class="inline-flex rounded-full">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-3 rounded-full border border-white/10 bg-white/5 px-4 py-3 text-sm text-sand-100 transition hover:border-white/20 hover:bg-white/8"
                                    >
                                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-amber-300/15 font-semibold text-amber-100">
                                            {{ $page.props.auth.user?.name?.charAt(0) }}
                                        </span>
                                        <span class="text-left">
                                            <span class="block font-semibold">{{ $page.props.auth.user?.name }}</span>
                                            <span class="block text-xs text-sand-200/50">{{ $page.props.auth.user?.email }}</span>
                                        </span>
                                    </button>
                                </span>
                            </template>

                            <template #content>
                                <DropdownLink :href="route('profile.edit')">Profile</DropdownLink>
                                <DropdownLink :href="route('logout')" method="post" as="button">Log Out</DropdownLink>
                            </template>
                        </Dropdown>
                    </div>
                </header>

                <main class="py-8">
                    <div
                        v-if="$page.props.flash.status"
                        class="mb-6 rounded-[22px] border border-emerald-300/20 bg-emerald-400/10 px-4 py-3 text-sm text-emerald-100"
                    >
                        {{ $page.props.flash.status }}
                    </div>
                    <slot />
                </main>
            </div>
        </div>
    </div>
</template>
