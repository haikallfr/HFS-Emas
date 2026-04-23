<script setup lang="ts">
import CollapsibleSection from '@/Components/CollapsibleSection.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<{
    filters: {
        site_id: string;
        period_id: string;
    };
    sites: Array<{ id: number; name: string; code: string }>;
    periods: Array<{ id: number; name: string; status: string }>;
    context: {
        site: { id: number; name: string; code: string } | null;
        period: { id: number; name: string; status: string; start_date: string; end_date: string } | null;
    };
    hero: {
        title: string;
        subtitle: string;
        cards: Array<{
            label: string;
            value: number;
            format: 'currency' | 'number';
            delta: number;
            delta_direction: 'up' | 'down';
        }>;
    };
    summary: Record<string, number>;
    pnl: Array<{ label: string; amount: number }>;
    cashflow: Array<{ label: string; amount: number }>;
    approvalSummary: {
        pending: number;
        period_status: number;
        operation_override: number;
    };
    fraudSummary: {
        total_reports: number;
        flagged_reports: number;
    };
    alerts: Array<{
        label: string;
        detail: string;
        tone: 'critical' | 'warning';
    }>;
    periodReadiness: {
        days_recorded: number;
        days_expected: number;
        coverage_percent: number;
        current_status: string | null;
    };
    trend: {
        labels: string[];
        production: number[];
        revenue: number[];
    };
    targets: Array<{
        name: string;
        metric_key: string;
        target_band: string;
        target_value: number;
        actual_value: number;
        variance: number;
    }>;
    equipmentEfficiency: Array<{
        equipment_id: number;
        code: string | null;
        name: string | null;
        category: string | null;
        total_cost: number;
        utilization_rate: number;
        downtime_rate: number;
        fuel_cost: number;
    }>;
    routes: {
        reporting: string;
        closing: string;
        approvals: string;
        fraud_monitor: string;
    };
}>();

const filterForm = useForm({
    site_id: props.filters.site_id || '',
    period_id: props.filters.period_id || '',
});
const defaultSectionKey = 'executive-summary';
const activeSectionKey = ref(defaultSectionKey);

const maxProduction = computed(() => Math.max(...props.trend.production, 1));
const maxRevenue = computed(() => Math.max(...props.trend.revenue, 1));

function syncActiveSection() {
    if (typeof window === 'undefined') {
        return;
    }

    const hash = window.location.hash.replace('#', '');
    activeSectionKey.value = hash || defaultSectionKey;
}

function showSection(sectionKey: string) {
    return activeSectionKey.value === sectionKey;
}

function applyFilters() {
    router.get(route('admin.dashboard'), filterForm.data(), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
}

function formatCurrency(value: number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

function formatNumber(value: number, digits = 2) {
    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: digits,
    }).format(value);
}

function formatMetric(value: number, format: 'currency' | 'number') {
    return format === 'currency' ? formatCurrency(value) : formatNumber(value);
}

function alertToneClass(tone: 'critical' | 'warning') {
    return tone === 'critical'
        ? 'border-red-300/20 bg-red-400/10 text-red-100'
        : 'border-amber-300/20 bg-amber-300/10 text-amber-100';
}

function varianceTone(variance: number) {
    if (variance >= 0) {
        return 'text-emerald-200';
    }

    return 'text-red-200';
}

onMounted(() => {
    syncActiveSection();
    window.addEventListener('hashchange', syncActiveSection);
});

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('hashchange', syncActiveSection);
    }
});
</script>

<template>
    <Head title="Executive Dashboard" />

    <AuthenticatedLayout
        title="Executive Dashboard"
        description="Ringkasan eksekutif untuk owner, director, finance, dan management site. Semua angka di bawah ini diambil langsung dari transaksi harian, closing, approval, dan kontrol operator."
    >
        <section class="space-y-8">
            <div class="panel">
                <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
                    <div class="section-heading">
                        <span class="eyebrow">Ruang Kendali</span>
                        <h2 class="text-2xl font-semibold text-white">{{ hero.title }}</h2>
                        <p class="mt-2 max-w-3xl text-sm leading-7 text-sand-200/70">
                            {{ hero.subtitle }}
                        </p>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 xl:min-w-[560px]">
                        <select v-model="filterForm.site_id" class="rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                            <option v-for="site in sites" :key="site.id" :value="String(site.id)">
                                {{ site.code }} - {{ site.name }}
                            </option>
                        </select>
                        <select v-model="filterForm.period_id" class="rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                            <option v-for="period in periods" :key="period.id" :value="String(period.id)">
                                {{ period.name }} · {{ period.status }}
                            </option>
                        </select>
                    </div>
                </div>
                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <button type="button" class="chip-link" @click="applyFilters">Buka Dashboard</button>
                    <Link :href="routes.reporting" class="chip-link">Laporan Keuangan</Link>
                    <Link :href="routes.closing" class="chip-link">Closing Bulanan</Link>
                    <Link :href="routes.approvals" class="chip-link">Approval Inbox</Link>
                    <Link :href="routes.fraud_monitor" class="chip-link">Fraud Monitor</Link>
                </div>
            </div>

            <CollapsibleSection
                v-if="showSection('executive-summary')"
                section-key="executive-summary"
                eyebrow="Executive Summary"
                title="Ringkasan utama periode berjalan"
                description="Kartu hero dipisah menjadi satu blok ringkasan agar dashboard tidak menampilkan banyak bagian sekaligus."
                :default-open="true"
            >
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div v-for="card in hero.cards" :key="card.label" class="metric-panel">
                        <span class="metric-label">{{ card.label }}</span>
                        <strong class="metric-value">{{ formatMetric(card.value, card.format) }}</strong>
                        <div class="mt-3 text-xs" :class="card.delta_direction === 'up' ? 'text-emerald-200' : 'text-red-200'">
                            vs periode sebelumnya {{ card.delta_direction === 'up' ? '+' : '' }}{{ formatMetric(card.delta, card.format) }}
                        </div>
                    </div>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('executive-alerts')"
                section-key="executive-alerts"
                eyebrow="Executive Alerts"
                title="Peringatan penting periode ini"
                description="Alert penting dipisah agar owner dan manajemen bisa langsung fokus saat ada isu kritis."
                :default-open="true"
            >
                <div class="grid gap-4 xl:grid-cols-2">
                    <div v-if="alerts.length === 0" class="feature-line xl:col-span-2">
                        Belum ada alert penting pada periode ini.
                    </div>
                    <div
                        v-for="alert in alerts"
                        :key="`${alert.label}-${alert.detail}`"
                        class="rounded-[24px] border px-5 py-4"
                        :class="alertToneClass(alert.tone)"
                    >
                        <div class="text-xs uppercase tracking-[0.18em]">Alert</div>
                        <div class="mt-2 text-lg font-semibold">{{ alert.label }}</div>
                        <div class="mt-2 text-sm leading-7 opacity-90">{{ alert.detail }}</div>
                    </div>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('executive-control')"
                section-key="executive-control"
                eyebrow="Operational Control"
                title="Readiness, approval, fraud, dan kesehatan kas"
                description="Semua ringkasan kontrol manajemen dijadikan satu blok yang bisa dibuka-tutup."
            >
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                    <div class="panel">
                        <div class="eyebrow">Readiness</div>
                        <div class="mt-3 text-3xl font-semibold text-white">{{ formatNumber(periodReadiness.coverage_percent) }}%</div>
                        <div class="mt-2 text-sm text-sand-200/70">
                            {{ periodReadiness.days_recorded }} dari {{ periodReadiness.days_expected }} hari sudah terisi.
                        </div>
                        <div class="mt-4 h-2 rounded-full bg-white/8">
                            <div class="h-2 rounded-full bg-emerald-300" :style="{ width: `${Math.min(periodReadiness.coverage_percent, 100)}%` }" />
                        </div>
                    </div>
                    <div class="panel">
                        <div class="eyebrow">Approval</div>
                        <div class="mt-3 text-3xl font-semibold text-white">{{ approvalSummary.pending }}</div>
                        <div class="mt-2 text-sm text-sand-200/70">
                            {{ approvalSummary.period_status }} terkait closing, {{ approvalSummary.operation_override }} override operasional.
                        </div>
                    </div>
                    <div class="panel">
                        <div class="eyebrow">Fraud Monitor</div>
                        <div class="mt-3 text-3xl font-semibold text-white">{{ fraudSummary.flagged_reports }}</div>
                        <div class="mt-2 text-sm text-sand-200/70">
                            {{ fraudSummary.total_reports }} total laporan HM operator pada periode ini.
                        </div>
                    </div>
                    <div class="panel">
                        <div class="eyebrow">Kesehatan Kas</div>
                        <div class="mt-3 text-3xl font-semibold text-white">{{ formatNumber(summary.runway_months ?? 0) }} bln</div>
                        <div class="mt-2 text-sm text-sand-200/70">
                            Burn rate {{ formatCurrency(summary.burn_rate ?? 0) }} dengan cash balance {{ formatCurrency(summary.cash_balance ?? 0) }}.
                        </div>
                    </div>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('executive-financial-core')"
                section-key="executive-financial-core"
                eyebrow="Financial Core"
                title="Laba rugi dan arus kas"
                description="Angka inti keuangan ditempatkan pada satu bagian inti agar dashboard lebih fokus."
            >
                <div class="grid gap-6 xl:grid-cols-[1.05fr_0.95fr]">
                    <div class="panel">
                        <div class="section-heading">
                            <span class="eyebrow">Profitability</span>
                            <h2 class="text-2xl font-semibold text-white">Laba rugi periode berjalan</h2>
                        </div>
                        <div class="mt-5 space-y-3">
                            <div v-for="row in pnl" :key="row.label" class="feature-line justify-between">
                                <span>{{ row.label }}</span>
                                <strong class="text-white">{{ formatCurrency(row.amount) }}</strong>
                            </div>
                            <div class="mt-4 grid gap-3 text-sm text-sand-200/70 md:grid-cols-3">
                                <div>Gross Margin: <strong class="text-white">{{ formatNumber(summary.gross_margin ?? 0) }}%</strong></div>
                                <div>Operating Margin: <strong class="text-white">{{ formatNumber(summary.operating_margin ?? 0) }}%</strong></div>
                                <div>Net Margin: <strong class="text-white">{{ formatNumber(summary.net_margin ?? 0) }}%</strong></div>
                            </div>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="section-heading">
                            <span class="eyebrow">Cashflow</span>
                            <h2 class="text-2xl font-semibold text-white">Arus kas dan efisiensi utama</h2>
                        </div>
                        <div class="mt-5 space-y-3">
                            <div v-for="row in cashflow" :key="row.label" class="feature-line justify-between">
                                <span>{{ row.label }}</span>
                                <strong class="text-white">{{ formatCurrency(row.amount) }}</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>Fuel per Gram</span>
                                <strong class="text-white">{{ formatNumber(summary.fuel_liters_per_gram ?? 0, 4) }} L</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>COGS per Gram</span>
                                <strong class="text-white">{{ formatCurrency(summary.cogs_per_gram ?? 0) }}</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>BEP Produksi</span>
                                <strong class="text-white">{{ formatNumber(summary.bep_grams ?? 0, 4) }} gram</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('executive-trend-targets')"
                section-key="executive-trend-targets"
                eyebrow="Trend & Target"
                title="Produksi harian, revenue, target, dan efisiensi alat"
                description="Bagian analitis dipisah agar mudah dibaca saat dibutuhkan tanpa membebani layar utama."
            >
                <div class="grid gap-6 xl:grid-cols-[1.15fr_0.85fr]">
                    <div class="panel">
                        <div class="section-heading">
                            <span class="eyebrow">Daily Trend</span>
                            <h2 class="text-2xl font-semibold text-white">Produksi dan revenue per hari</h2>
                        </div>
                        <div class="mt-5 space-y-4">
                            <div
                                v-for="(label, index) in trend.labels"
                                :key="`${label}-${index}`"
                                class="rounded-[22px] border border-white/8 bg-white/[0.02] p-4"
                            >
                                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                    <div class="min-w-[120px] text-sm font-semibold text-white">{{ label }}</div>
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between text-xs uppercase tracking-[0.18em] text-sand-200/55">
                                            <span>Produksi</span>
                                            <span>{{ formatNumber(trend.production[index] ?? 0, 4) }} gram</span>
                                        </div>
                                        <div class="mt-2 h-2 rounded-full bg-white/8">
                                            <div
                                                class="h-2 rounded-full bg-amber-300"
                                                :style="{ width: `${((trend.production[index] ?? 0) / maxProduction) * 100}%` }"
                                            />
                                        </div>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between text-xs uppercase tracking-[0.18em] text-sand-200/55">
                                            <span>Revenue</span>
                                            <span>{{ formatCurrency(trend.revenue[index] ?? 0) }}</span>
                                        </div>
                                        <div class="mt-2 h-2 rounded-full bg-white/8">
                                            <div
                                                class="h-2 rounded-full bg-emerald-300"
                                                :style="{ width: `${((trend.revenue[index] ?? 0) / maxRevenue) * 100}%` }"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div v-if="trend.labels.length === 0" class="feature-line">
                                Belum ada trend transaksi pada periode ini.
                            </div>
                        </div>
                    </div>

                    <div class="space-y-6">
                        <div class="panel">
                            <div class="section-heading">
                                <span class="eyebrow">Target</span>
                                <h2 class="text-2xl font-semibold text-white">Variance terhadap target aktif</h2>
                            </div>
                            <div class="mt-5 space-y-4">
                                <div v-if="targets.length === 0" class="feature-line">
                                    Belum ada target aktif yang dapat dibandingkan.
                                </div>
                                <div
                                    v-for="target in targets"
                                    :key="target.metric_key"
                                    class="rounded-[22px] border border-white/8 bg-white/[0.02] p-4"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <div class="font-semibold text-white">{{ target.name }}</div>
                                            <div class="mt-1 text-xs uppercase tracking-[0.18em] text-sand-200/50">
                                                {{ target.target_band }}
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <div class="text-sm text-sand-200/55">Variance</div>
                                            <div class="font-semibold" :class="varianceTone(target.variance)">
                                                {{ formatNumber(target.variance, 4) }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-4 grid gap-2 text-sm text-sand-200/70">
                                        <div>Target: <strong class="text-white">{{ formatNumber(target.target_value, 4) }}</strong></div>
                                        <div>Aktual: <strong class="text-white">{{ formatNumber(target.actual_value, 4) }}</strong></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="panel">
                            <div class="section-heading">
                                <span class="eyebrow">Equipment Efficiency</span>
                                <h2 class="text-2xl font-semibold text-white">Unit dengan biaya dan utilisasi paling dominan</h2>
                            </div>
                            <div class="mt-5 overflow-x-auto">
                                <table class="min-w-full text-sm text-sand-100">
                                    <thead class="text-left text-xs uppercase tracking-[0.18em] text-sand-200/50">
                                        <tr>
                                            <th class="pb-4 pr-4">Unit</th>
                                            <th class="pb-4 pr-4">Utilisasi</th>
                                            <th class="pb-4 pr-4">Downtime</th>
                                            <th class="pb-4 pr-4">Fuel Cost</th>
                                            <th class="pb-4 pr-4">Total Cost</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-white/8">
                                        <tr v-if="equipmentEfficiency.length === 0">
                                            <td colspan="5" class="py-6 text-sand-200/55">Belum ada data efisiensi alat pada periode ini.</td>
                                        </tr>
                                        <tr v-for="item in equipmentEfficiency" :key="item.equipment_id">
                                            <td class="py-4 pr-4">
                                                <div class="font-semibold text-white">{{ item.code }} - {{ item.name }}</div>
                                                <div class="text-xs text-sand-200/55">{{ item.category }}</div>
                                            </td>
                                            <td class="py-4 pr-4">{{ formatNumber(item.utilization_rate) }}%</td>
                                            <td class="py-4 pr-4">{{ formatNumber(item.downtime_rate) }}%</td>
                                            <td class="py-4 pr-4">{{ formatCurrency(item.fuel_cost) }}</td>
                                            <td class="py-4 pr-4">{{ formatCurrency(item.total_cost) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </CollapsibleSection>
        </section>
    </AuthenticatedLayout>
</template>
