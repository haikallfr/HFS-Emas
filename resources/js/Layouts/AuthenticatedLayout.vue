<script setup lang="ts">
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import IconGlyph from '@/Components/IconGlyph.vue';
import type { ModuleItem, PageProps } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    title?: string;
    description?: string;
}>();

const showingNavigationDropdown = ref(false);
const sidebarMinimized = ref(false);
const dashboardMenuOpen = ref(true);
const operatorMenuOpen = ref(true);
const masterDataMenuOpen = ref(true);
const operationsMenuOpen = ref(true);
const closingMenuOpen = ref(true);
const reportingMenuOpen = ref(true);
const kpiMenuOpen = ref(true);
const currentHash = ref('');
const page = usePage<PageProps>();

const currentRole = computed(() => page.props.auth.user?.role ?? 'operator');
const isSuperAdmin = computed(() => currentRole.value === 'super_admin');
const isAdminWorkspace = computed(() => currentRole.value !== 'operator');
const canManageOperatorUnits = computed(() => ['super_admin', 'site_admin'].includes(currentRole.value));
const canAccessModule = (slug: string) => {
    if (!isAdminWorkspace.value) {
        return false;
    }

    if (slug === 'master-data') {
        return ['super_admin', 'finance', 'owner', 'director'].includes(currentRole.value);
    }

    if (slug === 'monthly-closing') {
        return ['super_admin', 'finance', 'owner', 'director'].includes(currentRole.value);
    }

    if (slug === 'settings') {
        return ['super_admin', 'finance', 'owner', 'director'].includes(currentRole.value);
    }

    return true;
};
const visibleModules = computed(() =>
    page.props.app.modules.filter((module) => module.menu && !['dashboard', 'master-data', 'daily-operations', 'monthly-closing', 'reporting', 'kpi-analytics'].includes(module.slug) && canAccessModule(module.slug)),
);
const dashboardLinks = computed(() => [
    {
        key: 'summary',
        href: `${route('admin.dashboard')}#executive-summary`,
        active: route().current('admin.dashboard') && (currentHash.value === '' || currentHash.value === '#executive-summary'),
        icon: 'grid',
        title: 'Ringkasan Eksekutif',
        description: 'Hero metric dan ringkasan utama.',
    },
    {
        key: 'alerts',
        href: `${route('admin.dashboard')}#executive-alerts`,
        active: route().current('admin.dashboard') && currentHash.value === '#executive-alerts',
        icon: 'activity',
        title: 'Alerts',
        description: 'Peringatan penting periode ini.',
    },
    {
        key: 'control',
        href: `${route('admin.dashboard')}#executive-control`,
        active: route().current('admin.dashboard') && currentHash.value === '#executive-control',
        icon: 'shield',
        title: 'Control',
        description: 'Readiness, approval, fraud, dan cash.',
    },
    {
        key: 'financial-core',
        href: `${route('admin.dashboard')}#executive-financial-core`,
        active: route().current('admin.dashboard') && currentHash.value === '#executive-financial-core',
        icon: 'bar-chart',
        title: 'Financial Core',
        description: 'Laba rugi dan cashflow inti.',
    },
    {
        key: 'trend-targets',
        href: `${route('admin.dashboard')}#executive-trend-targets`,
        active: route().current('admin.dashboard') && currentHash.value === '#executive-trend-targets',
        icon: 'layers',
        title: 'Trend & Target',
        description: 'Trend harian, target, dan alat.',
    },
]);
const masterDataLinks = computed(() => [
    {
        key: 'company-site',
        href: `${route('admin.foundation.index')}#foundation-company-site`,
        active: route().current('admin.foundation.index') && (currentHash.value === '' || currentHash.value === '#foundation-company-site'),
        icon: 'layers',
        title: 'Perusahaan & Site',
        description: 'Identitas perusahaan dan daftar site.',
    },
    {
        key: 'period',
        href: `${route('admin.foundation.index')}#foundation-period`,
        active: route().current('admin.foundation.index') && currentHash.value === '#foundation-period',
        icon: 'archive',
        title: 'Accounting Period',
        description: 'Periode buku per site.',
    },
    {
        key: 'reference-prices',
        href: `${route('admin.foundation.index')}#foundation-reference-prices`,
        active: route().current('admin.foundation.index') && currentHash.value === '#foundation-reference-prices',
        icon: 'activity',
        title: 'Harga Acuan',
        description: 'Harga emas, BBM, dan referensi lainnya.',
    },
    {
        key: 'positions',
        href: `${route('admin.foundation.index')}#foundation-positions`,
        active: route().current('admin.foundation.index') && currentHash.value === '#foundation-positions',
        icon: 'shield',
        title: 'Jabatan & Gaji',
        description: 'Master jabatan dan payroll default.',
    },
    {
        key: 'equipment',
        href: `${route('admin.foundation.index')}#foundation-equipment`,
        active: route().current('admin.foundation.index') && currentHash.value === '#foundation-equipment',
        icon: 'archive',
        title: 'Master Alat',
        description: 'Profil alat dan parameter standar.',
    },
    {
        key: 'costs',
        href: `${route('admin.foundation.index')}#foundation-costs`,
        active: route().current('admin.foundation.index') && currentHash.value === '#foundation-costs',
        icon: 'bar-chart',
        title: 'Kategori Biaya',
        description: 'Mapping biaya ke P&L dan cashflow.',
    },
    {
        key: 'bonus',
        href: `${route('admin.foundation.index')}#foundation-bonus`,
        active: route().current('admin.foundation.index') && currentHash.value === '#foundation-bonus',
        icon: 'grid',
        title: 'Skema Bonus',
        description: 'Setup bonus dan distribusi hasil.',
    },
    {
        key: 'target',
        href: `${route('admin.foundation.index')}#foundation-target`,
        active: route().current('admin.foundation.index') && currentHash.value === '#foundation-target',
        icon: 'activity',
        title: 'Target & Parameter',
        description: 'Target produksi, margin, dan kontrol KPI.',
    },
]);
const operationsLinks = computed(() => [
    {
        key: 'production',
        href: `${route('admin.operations.index')}#operations-production`,
        active: route().current('admin.operations.index') && (currentHash.value === '' || currentHash.value === '#operations-production'),
        icon: 'activity',
        title: 'Produksi',
        description: 'Produksi harian emas.',
    },
    {
        key: 'equipment',
        href: `${route('admin.operations.index')}#operations-equipment`,
        active: route().current('admin.operations.index') && currentHash.value === '#operations-equipment',
        icon: 'archive',
        title: 'Alat & BBM',
        description: 'Jam kerja, downtime, dan BBM.',
    },
    {
        key: 'expense',
        href: `${route('admin.operations.index')}#operations-expense`,
        active: route().current('admin.operations.index') && currentHash.value === '#operations-expense',
        icon: 'bar-chart',
        title: 'Biaya Harian',
        description: 'Pengeluaran aktual harian.',
    },
    {
        key: 'maintenance',
        href: `${route('admin.operations.index')}#operations-maintenance`,
        active: route().current('admin.operations.index') && currentHash.value === '#operations-maintenance',
        icon: 'layers',
        title: 'Maintenance',
        description: 'Maintenance dan sparepart.',
    },
    {
        key: 'guardrails',
        href: `${route('admin.operations.index')}#operations-guardrails`,
        active: route().current('admin.operations.index') && currentHash.value === '#operations-guardrails',
        icon: 'shield',
        title: 'Guardrail',
        description: 'Prinsip input operasional.',
    },
    {
        key: 'summary',
        href: `${route('admin.operations.index')}#operations-summary`,
        active: route().current('admin.operations.index') && currentHash.value === '#operations-summary',
        icon: 'grid',
        title: 'Ringkasan',
        description: 'Data yang sudah masuk.',
    },
]);
const closingLinks = computed(() => [
    {
        key: 'workflow',
        href: `${route('admin.closing.index')}#closing-workflow`,
        active: route().current('admin.closing.index') && (currentHash.value === '' || currentHash.value === '#closing-workflow'),
        icon: 'shield',
        title: 'Workflow',
        description: 'Status dan progres closing.',
    },
    {
        key: 'payroll',
        href: `${route('admin.closing.index')}#closing-payroll`,
        active: route().current('admin.closing.index') && currentHash.value === '#closing-payroll',
        icon: 'layers',
        title: 'Payroll',
        description: 'Headcount dan gaji final.',
    },
    {
        key: 'overhead',
        href: `${route('admin.closing.index')}#closing-overhead`,
        active: route().current('admin.closing.index') && currentHash.value === '#closing-overhead',
        icon: 'bar-chart',
        title: 'Overhead',
        description: 'Biaya overhead bulanan.',
    },
    {
        key: 'tax-depreciation',
        href: `${route('admin.closing.index')}#closing-tax-depreciation`,
        active: route().current('admin.closing.index') && currentHash.value === '#closing-tax-depreciation',
        icon: 'archive',
        title: 'Pajak & Depresiasi',
        description: 'Kewajiban dan beban non-kas.',
    },
    {
        key: 'interest-bonus',
        href: `${route('admin.closing.index')}#closing-interest-bonus`,
        active: route().current('admin.closing.index') && currentHash.value === '#closing-interest-bonus',
        icon: 'activity',
        title: 'Bunga & Bonus',
        description: 'Pendanaan dan bonus final.',
    },
    {
        key: 'preview',
        href: `${route('admin.closing.index')}#closing-preview`,
        active: route().current('admin.closing.index') && currentHash.value === '#closing-preview',
        icon: 'grid',
        title: 'Preview',
        description: 'Preview profit closing.',
    },
    {
        key: 'saved',
        href: `${route('admin.closing.index')}#closing-saved`,
        active: route().current('admin.closing.index') && currentHash.value === '#closing-saved',
        icon: 'archive',
        title: 'Data Tersimpan',
        description: 'Semua data closing periode ini.',
    },
]);
const reportingLinks = computed(() => [
    {
        key: 'financial',
        href: `${route('admin.reporting.index')}#reporting-financial`,
        active: route().current('admin.reporting.index') && (currentHash.value === '' || currentHash.value === '#reporting-financial'),
        icon: 'bar-chart',
        title: 'Laba Rugi & Cashflow',
        description: 'Laporan inti periodik.',
    },
    {
        key: 'components-targets',
        href: `${route('admin.reporting.index')}#reporting-components-targets`,
        active: route().current('admin.reporting.index') && currentHash.value === '#reporting-components-targets',
        icon: 'layers',
        title: 'Biaya & Target',
        description: 'Komponen biaya dan variance.',
    },
    {
        key: 'equipment',
        href: `${route('admin.reporting.index')}#reporting-equipment`,
        active: route().current('admin.reporting.index') && currentHash.value === '#reporting-equipment',
        icon: 'archive',
        title: 'Efisiensi Alat',
        description: 'Jam, BBM, dan total cost alat.',
    },
    {
        key: 'payroll-export',
        href: `${route('admin.reporting.index')}#reporting-payroll-export`,
        active: route().current('admin.reporting.index') && currentHash.value === '#reporting-payroll-export',
        icon: 'grid',
        title: 'Payroll & Export',
        description: 'Payroll breakdown dan export.',
    },
]);
const kpiLinks = computed(() => [
    {
        key: 'profitability',
        href: `${route('admin.kpi.index')}#kpi-profitability`,
        active: route().current('admin.kpi.index') && (currentHash.value === '' || currentHash.value === '#kpi-profitability'),
        icon: 'bar-chart',
        title: 'Profitability',
        description: 'Margin dan efisiensi biaya.',
    },
    {
        key: 'cash-targets',
        href: `${route('admin.kpi.index')}#kpi-cash-targets`,
        active: route().current('admin.kpi.index') && currentHash.value === '#kpi-cash-targets',
        icon: 'activity',
        title: 'Cash & Targets',
        description: 'Kas, target, dan utilisasi alat.',
    },
]);
const dashboardSectionActive = computed(() => route().current('admin.dashboard'));
const masterDataSectionActive = computed(() => route().current('admin.foundation.index'));
const operationsSectionActive = computed(() => route().current('admin.operations.index'));
const closingSectionActive = computed(() => route().current('admin.closing.index'));
const reportingSectionActive = computed(() => route().current('admin.reporting.index'));
const kpiSectionActive = computed(() => route().current('admin.kpi.index'));
const mainRoute = computed(() => (isAdminWorkspace.value ? 'admin.dashboard' : 'operator.reports.create'));
const mainLabel = computed(() => (isAdminWorkspace.value ? 'Executive Dashboard' : 'Form Laporan'));
const mainDescription = computed(() =>
    isAdminWorkspace.value
        ? 'Pantau profitabilitas, cash health, approval readiness, dan indikator risiko site.'
        : 'Kirim laporan HM dan foto live.',
);
const primaryLink = computed(() => ({
    href: route(mainRoute.value),
    active: route().current('admin.dashboard') || route().current('operator.reports.create'),
    icon: isAdminWorkspace.value ? 'grid' : 'activity',
    title: mainLabel.value,
    description: mainDescription.value,
}));
const operatorLinks = computed(() => [
    ...(isAdminWorkspace.value
        ? [
              {
                  key: 'fraud-monitor',
                  href: route('admin.fraud-monitor'),
                  active: route().current('admin.fraud-monitor'),
                  icon: 'activity',
                  title: 'Fraud Monitor',
                  description: 'Pantau HM operator, audit foto panel, dan warning fraud.',
              },
              {
                  key: 'audit-log',
                  href: route('admin.audit-log'),
                  active: route().current('admin.audit-log'),
                  icon: 'archive',
                  title: 'Audit Log',
                  description: 'Pantau login, logout, dan submit operator.',
              },
              ...(canManageOperatorUnits.value
                  ? [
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
          ]
        : []),
]);
const operatorSectionActive = computed(() => operatorLinks.value.some((link) => link.active));

const statusLabel: Record<ModuleItem['status'], string> = {
    active: 'Aktif',
    planned: 'Disiapkan',
    hidden: 'Disembunyikan',
};

function resolveModuleHref(module: ModuleItem) {
    return module.route_name ? route(module.route_name) : route('modules.show', module.slug);
}

function isModuleActive(module: ModuleItem) {
    return module.route_name ? route().current(module.route_name) : route().current('modules.show', module.slug);
}

function toggleSidebar() {
    sidebarMinimized.value = !sidebarMinimized.value;
}

function toggleDashboardMenu() {
    dashboardMenuOpen.value = !dashboardMenuOpen.value;
}

function toggleOperatorMenu() {
    operatorMenuOpen.value = !operatorMenuOpen.value;
}

function toggleMasterDataMenu() {
    masterDataMenuOpen.value = !masterDataMenuOpen.value;
}

function toggleOperationsMenu() {
    operationsMenuOpen.value = !operationsMenuOpen.value;
}

function toggleClosingMenu() {
    closingMenuOpen.value = !closingMenuOpen.value;
}

function toggleReportingMenu() {
    reportingMenuOpen.value = !reportingMenuOpen.value;
}

function toggleKpiMenu() {
    kpiMenuOpen.value = !kpiMenuOpen.value;
}

function syncCurrentHash() {
    if (typeof window !== 'undefined') {
        currentHash.value = window.location.hash;
    }
}

onMounted(() => {
    const savedSidebarState = window.localStorage.getItem('hfs-sidebar-minimized');
    const savedDashboardMenuState = window.localStorage.getItem('hfs-dashboard-menu-open');
    const savedOperatorMenuState = window.localStorage.getItem('hfs-operator-menu-open');
    const savedMasterDataMenuState = window.localStorage.getItem('hfs-master-data-menu-open');
    const savedOperationsMenuState = window.localStorage.getItem('hfs-operations-menu-open');
    const savedClosingMenuState = window.localStorage.getItem('hfs-closing-menu-open');
    const savedReportingMenuState = window.localStorage.getItem('hfs-reporting-menu-open');
    const savedKpiMenuState = window.localStorage.getItem('hfs-kpi-menu-open');

    if (savedSidebarState !== null) {
        sidebarMinimized.value = savedSidebarState === 'true';
    }

    if (savedDashboardMenuState !== null) {
        dashboardMenuOpen.value = savedDashboardMenuState === 'true';
    }

    if (savedOperatorMenuState !== null) {
        operatorMenuOpen.value = savedOperatorMenuState === 'true';
    }

    if (savedMasterDataMenuState !== null) {
        masterDataMenuOpen.value = savedMasterDataMenuState === 'true';
    }

    if (savedOperationsMenuState !== null) {
        operationsMenuOpen.value = savedOperationsMenuState === 'true';
    }

    if (savedClosingMenuState !== null) {
        closingMenuOpen.value = savedClosingMenuState === 'true';
    }

    if (savedReportingMenuState !== null) {
        reportingMenuOpen.value = savedReportingMenuState === 'true';
    }

    if (savedKpiMenuState !== null) {
        kpiMenuOpen.value = savedKpiMenuState === 'true';
    }

    if (operatorSectionActive.value) {
        operatorMenuOpen.value = true;
    }

    if (dashboardSectionActive.value) {
        dashboardMenuOpen.value = true;
    }

    if (masterDataSectionActive.value) {
        masterDataMenuOpen.value = true;
    }

    if (operationsSectionActive.value) {
        operationsMenuOpen.value = true;
    }

    if (closingSectionActive.value) {
        closingMenuOpen.value = true;
    }

    if (reportingSectionActive.value) {
        reportingMenuOpen.value = true;
    }

    if (kpiSectionActive.value) {
        kpiMenuOpen.value = true;
    }

    syncCurrentHash();
    window.addEventListener('hashchange', syncCurrentHash);
});

watch(sidebarMinimized, (value) => {
    window.localStorage.setItem('hfs-sidebar-minimized', String(value));
});

watch(dashboardMenuOpen, (value) => {
    window.localStorage.setItem('hfs-dashboard-menu-open', String(value));
});

watch(operatorMenuOpen, (value) => {
    window.localStorage.setItem('hfs-operator-menu-open', String(value));
});

watch(masterDataMenuOpen, (value) => {
    window.localStorage.setItem('hfs-master-data-menu-open', String(value));
});

watch(operationsMenuOpen, (value) => {
    window.localStorage.setItem('hfs-operations-menu-open', String(value));
});

watch(closingMenuOpen, (value) => {
    window.localStorage.setItem('hfs-closing-menu-open', String(value));
});

watch(reportingMenuOpen, (value) => {
    window.localStorage.setItem('hfs-reporting-menu-open', String(value));
});

watch(kpiMenuOpen, (value) => {
    window.localStorage.setItem('hfs-kpi-menu-open', String(value));
});

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('hashchange', syncCurrentHash);
    }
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
                            <div v-if="isAdminWorkspace && dashboardLinks.length > 0" class="rounded-[28px] border border-white/8 bg-white/[0.03] p-2">
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-4 rounded-[22px] px-3 py-3 text-left transition hover:bg-white/5"
                                    :class="{ 'bg-white/5': dashboardSectionActive }"
                                    title="Toggle Executive Dashboard menu"
                                    @click="toggleDashboardMenu"
                                >
                                    <span class="sidebar-icon">
                                        <IconGlyph name="grid" />
                                    </span>
                                    <div v-if="!sidebarMinimized" class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="truncate text-sm font-semibold text-white">Executive Dashboard</div>
                                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">
                                                {{ dashboardMenuOpen ? 'Hide' : 'Show' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-xs text-sand-200/55">
                                            Ringkasan eksekutif, alert, kontrol, keuangan, dan trend.
                                        </div>
                                    </div>
                                </button>

                                <div
                                    v-if="(sidebarMinimized || dashboardMenuOpen) && dashboardLinks.length > 0"
                                    class="space-y-2"
                                    :class="sidebarMinimized ? 'mt-2' : 'mt-3'"
                                >
                                    <a
                                        v-for="link in dashboardLinks"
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
                                    </a>
                                </div>
                            </div>

                            <Link
                                v-else
                                :href="primaryLink.href"
                                class="sidebar-link"
                                :class="{
                                    'sidebar-link-active': primaryLink.active,
                                    'justify-center px-2': sidebarMinimized,
                                }"
                                :title="primaryLink.title"
                            >
                                <span class="sidebar-icon">
                                    <IconGlyph :name="primaryLink.icon" />
                                </span>
                                <div v-if="!sidebarMinimized" class="min-w-0">
                                    <div class="truncate text-sm font-semibold text-white">{{ primaryLink.title }}</div>
                                    <div class="truncate text-xs text-sand-200/55">{{ primaryLink.description }}</div>
                                </div>
                            </Link>

                            <div v-if="operatorLinks.length > 0" class="rounded-[28px] border border-white/8 bg-white/[0.03] p-2">
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-4 rounded-[22px] px-3 py-3 text-left transition hover:bg-white/5"
                                    :class="{ 'bg-white/5': operatorSectionActive }"
                                    title="Toggle Operator menu"
                                    @click="toggleOperatorMenu"
                                >
                                    <span class="sidebar-icon">
                                        <IconGlyph name="shield" />
                                    </span>
                                    <div v-if="!sidebarMinimized" class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="truncate text-sm font-semibold text-white">Operator</div>
                                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">
                                                {{ operatorMenuOpen ? 'Hide' : 'Show' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-xs text-sand-200/55">
                                            Dashboard utama, audit log, dan unit operator.
                                        </div>
                                    </div>
                                </button>

                                <div
                                    v-if="(sidebarMinimized || operatorMenuOpen) && operatorLinks.length > 0"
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

                            <div v-if="isAdminWorkspace && masterDataLinks.length > 0" class="rounded-[28px] border border-white/8 bg-white/[0.03] p-2">
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-4 rounded-[22px] px-3 py-3 text-left transition hover:bg-white/5"
                                    :class="{ 'bg-white/5': masterDataSectionActive }"
                                    title="Toggle Master Data menu"
                                    @click="toggleMasterDataMenu"
                                >
                                    <span class="sidebar-icon">
                                        <IconGlyph name="layers" />
                                    </span>
                                    <div v-if="!sidebarMinimized" class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="truncate text-sm font-semibold text-white">Master Data</div>
                                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">
                                                {{ masterDataMenuOpen ? 'Hide' : 'Show' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-xs text-sand-200/55">
                                            Company, site, period, harga, jabatan, alat, biaya, bonus, dan target.
                                        </div>
                                    </div>
                                </button>

                                <div
                                    v-if="(sidebarMinimized || masterDataMenuOpen) && masterDataLinks.length > 0"
                                    class="space-y-2"
                                    :class="sidebarMinimized ? 'mt-2' : 'mt-3'"
                                >
                                    <a
                                        v-for="link in masterDataLinks"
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
                                    </a>
                                </div>
                            </div>

                            <div v-if="isAdminWorkspace && operationsLinks.length > 0" class="rounded-[28px] border border-white/8 bg-white/[0.03] p-2">
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-4 rounded-[22px] px-3 py-3 text-left transition hover:bg-white/5"
                                    :class="{ 'bg-white/5': operationsSectionActive }"
                                    title="Toggle Input Harian menu"
                                    @click="toggleOperationsMenu"
                                >
                                    <span class="sidebar-icon">
                                        <IconGlyph name="activity" />
                                    </span>
                                    <div v-if="!sidebarMinimized" class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="truncate text-sm font-semibold text-white">Input Harian</div>
                                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">
                                                {{ operationsMenuOpen ? 'Hide' : 'Show' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-xs text-sand-200/55">
                                            Produksi, alat & BBM, biaya, maintenance, dan review harian.
                                        </div>
                                    </div>
                                </button>

                                <div
                                    v-if="(sidebarMinimized || operationsMenuOpen) && operationsLinks.length > 0"
                                    class="space-y-2"
                                    :class="sidebarMinimized ? 'mt-2' : 'mt-3'"
                                >
                                    <a
                                        v-for="link in operationsLinks"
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
                                    </a>
                                </div>
                            </div>

                            <div v-if="isAdminWorkspace && closingLinks.length > 0" class="rounded-[28px] border border-white/8 bg-white/[0.03] p-2">
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-4 rounded-[22px] px-3 py-3 text-left transition hover:bg-white/5"
                                    :class="{ 'bg-white/5': closingSectionActive }"
                                    title="Toggle Closing Bulanan menu"
                                    @click="toggleClosingMenu"
                                >
                                    <span class="sidebar-icon">
                                        <IconGlyph name="archive" />
                                    </span>
                                    <div v-if="!sidebarMinimized" class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="truncate text-sm font-semibold text-white">Closing Bulanan</div>
                                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">
                                                {{ closingMenuOpen ? 'Hide' : 'Show' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-xs text-sand-200/55">
                                            Workflow, payroll, overhead, penyesuaian, dan preview closing.
                                        </div>
                                    </div>
                                </button>

                                <div
                                    v-if="(sidebarMinimized || closingMenuOpen) && closingLinks.length > 0"
                                    class="space-y-2"
                                    :class="sidebarMinimized ? 'mt-2' : 'mt-3'"
                                >
                                    <a
                                        v-for="link in closingLinks"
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
                                    </a>
                                </div>
                            </div>

                            <div v-if="isAdminWorkspace && reportingLinks.length > 0" class="rounded-[28px] border border-white/8 bg-white/[0.03] p-2">
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-4 rounded-[22px] px-3 py-3 text-left transition hover:bg-white/5"
                                    :class="{ 'bg-white/5': reportingSectionActive }"
                                    title="Toggle Laporan Keuangan menu"
                                    @click="toggleReportingMenu"
                                >
                                    <span class="sidebar-icon">
                                        <IconGlyph name="bar-chart" />
                                    </span>
                                    <div v-if="!sidebarMinimized" class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="truncate text-sm font-semibold text-white">Laporan Keuangan</div>
                                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">
                                                {{ reportingMenuOpen ? 'Hide' : 'Show' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-xs text-sand-200/55">
                                            Laporan inti, biaya, alat, payroll, dan export final.
                                        </div>
                                    </div>
                                </button>

                                <div
                                    v-if="(sidebarMinimized || reportingMenuOpen) && reportingLinks.length > 0"
                                    class="space-y-2"
                                    :class="sidebarMinimized ? 'mt-2' : 'mt-3'"
                                >
                                    <a
                                        v-for="link in reportingLinks"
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
                                    </a>
                                </div>
                            </div>

                            <div v-if="isAdminWorkspace && kpiLinks.length > 0" class="rounded-[28px] border border-white/8 bg-white/[0.03] p-2">
                                <button
                                    type="button"
                                    class="flex w-full items-center gap-4 rounded-[22px] px-3 py-3 text-left transition hover:bg-white/5"
                                    :class="{ 'bg-white/5': kpiSectionActive }"
                                    title="Toggle KPI dan Analisis menu"
                                    @click="toggleKpiMenu"
                                >
                                    <span class="sidebar-icon">
                                        <IconGlyph name="bar-chart" />
                                    </span>
                                    <div v-if="!sidebarMinimized" class="min-w-0 flex-1">
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="truncate text-sm font-semibold text-white">KPI & Analisis</div>
                                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">
                                                {{ kpiMenuOpen ? 'Hide' : 'Show' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 text-xs text-sand-200/55">
                                            Profitability, cash health, target, dan utilisasi alat.
                                        </div>
                                    </div>
                                </button>

                                <div
                                    v-if="(sidebarMinimized || kpiMenuOpen) && kpiLinks.length > 0"
                                    class="space-y-2"
                                    :class="sidebarMinimized ? 'mt-2' : 'mt-3'"
                                >
                                    <a
                                        v-for="link in kpiLinks"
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
                                    </a>
                                </div>
                            </div>

                            <Link
                                v-for="module in isAdminWorkspace ? visibleModules : []"
                                :key="module.slug"
                                :href="resolveModuleHref(module)"
                                class="sidebar-link"
                                :class="{
                                    'sidebar-link-active': isModuleActive(module),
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
                        <div class="eyebrow">{{ isAdminWorkspace ? 'Review' : 'Operator' }}</div>
                        <div class="mt-3 text-sm leading-7 text-sand-200/74">
                            {{
                                isAdminWorkspace
                                    ? 'Sidebar ini memisahkan executive dashboard, approval, fraud monitor, fondasi master, operasional harian, closing, serta laporan final.'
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
