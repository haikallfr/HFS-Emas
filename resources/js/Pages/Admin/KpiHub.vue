<script setup lang="ts">
import CollapsibleSection from '@/Components/CollapsibleSection.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, Link, useForm } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<{
    filters: {
        site_id: string;
        period_id: string;
    };
    context: {
        site: { id: number; name: string; code: string } | null;
        period: { id: number; name: string; status: string } | null;
    };
    sites: Array<{ id: number; name: string; code: string }>;
    periods: Array<{ id: number; name: string; status: string }>;
    summary: {
        active_targets: number;
        reference_prices: number;
        analytic_groups: number;
        production_grams: number;
        cost_per_gram: number;
        fuel_liters_per_gram: number;
        burn_rate: number;
    };
    analyticGroups: string[];
    kpis: {
        profitability: {
            gross_margin: number;
            operating_margin: number;
            net_margin: number;
        };
        efficiency: {
            cost_per_gram: number;
            cogs_per_gram: number;
            opex_per_gram: number;
            fuel_liters_per_gram: number;
            fuel_cost_per_gram: number;
        };
        cash: {
            cash_balance: number;
            burn_rate: number;
            runway_months: number;
        };
        targets: Array<{
            name: string;
            metric_key: string;
            target_band: string;
            target_value: number;
            actual_value: number;
            variance: number;
        }>;
        equipment_efficiency: Array<{
            equipment_id: number;
            code: string | null;
            name: string | null;
            working_hours: number;
            downtime_hours: number;
            utilization_rate: number;
            downtime_rate: number;
            cost_per_gram: number;
        }>;
    };
}>();

const filterForm = useForm({
    site_id: props.filters.site_id || '',
    period_id: props.filters.period_id || '',
});
const defaultSectionKey = 'kpi-profitability';
const activeSectionKey = ref(defaultSectionKey);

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
    router.get(route('admin.kpi.index'), filterForm.data(), {
        preserveScroll: true,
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
    <Head title="KPI dan Analisis" />

    <AuthenticatedLayout
        title="KPI dan Analisis"
        description="Halaman ini merangkum margin, efisiensi, target, dan kesehatan kas dari data nyata per site dan accounting period. Gunakan ini untuk membaca performa tambang, bukan untuk input manual."
    >
        <section class="space-y-8">
            <div class="panel">
                <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
                    <div class="section-heading">
                        <span class="eyebrow">Filter KPI</span>
                        <h2 class="text-2xl font-semibold text-white">Pilih site dan periode analisis</h2>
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
                <div class="mt-5 flex items-center gap-3">
                    <button type="button" class="chip-link" @click="applyFilters">Buka KPI</button>
                    <Link :href="route('admin.reporting.index', filterForm.data())" class="chip-link">Buka Laporan</Link>
                </div>
            </div>

            <CollapsibleSection
                v-if="showSection('kpi-profitability')"
                section-key="kpi-profitability"
                eyebrow="Profitability"
                title="Margin utama"
                description="Blok ini fokus hanya pada kualitas profitabilitas tanpa mencampur efisiensi operasional."
                :default-open="true"
            >
                <div class="grid gap-6 xl:grid-cols-[1fr_1fr]">
                    <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                        <div class="mb-5">
                            <div class="eyebrow">Profitability</div>
                            <h3 class="mt-2 text-2xl font-semibold text-white">Margin utama</h3>
                        </div>
                        <div class="space-y-3">
                            <div class="feature-line justify-between">
                                <span>Gross Margin</span>
                                <strong class="text-white">{{ formatNumber(kpis.profitability.gross_margin) }}%</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>Operating Margin</span>
                                <strong class="text-white">{{ formatNumber(kpis.profitability.operating_margin) }}%</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>Net Margin</span>
                                <strong class="text-white">{{ formatNumber(kpis.profitability.net_margin) }}%</strong>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                        <div class="mb-5">
                            <div class="eyebrow">Cost Efficiency</div>
                            <h3 class="mt-2 text-2xl font-semibold text-white">Efisiensi biaya per gram</h3>
                        </div>
                        <div class="space-y-3">
                            <div class="feature-line justify-between">
                                <span>Cost per Gram</span>
                                <strong class="text-white">{{ formatCurrency(kpis.efficiency.cost_per_gram) }}</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>COGS per Gram</span>
                                <strong class="text-white">{{ formatCurrency(kpis.efficiency.cogs_per_gram) }}</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>OPEX per Gram</span>
                                <strong class="text-white">{{ formatCurrency(kpis.efficiency.opex_per_gram) }}</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>Fuel Cost per Gram</span>
                                <strong class="text-white">{{ formatCurrency(kpis.efficiency.fuel_cost_per_gram) }}</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>Fuel Liter per Gram</span>
                                <strong class="text-white">{{ formatNumber(kpis.efficiency.fuel_liters_per_gram, 4) }} L</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('kpi-cash-targets')"
                section-key="kpi-cash-targets"
                eyebrow="Cash & Targets"
                title="Kas, target, dan utilitas alat"
                description="KPI manajemen dibagi dalam satu blok kedua agar pembacaan tidak terlalu padat sekaligus."
            >
                <div class="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
                    <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                        <div class="mb-5">
                            <div class="eyebrow">Cash Health</div>
                            <h3 class="mt-2 text-2xl font-semibold text-white">Kas, burn rate, dan runway</h3>
                        </div>
                        <div class="space-y-3">
                            <div class="feature-line justify-between">
                                <span>Cash Balance</span>
                                <strong class="text-white">{{ formatCurrency(kpis.cash.cash_balance) }}</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>Burn Rate</span>
                                <strong class="text-white">{{ formatCurrency(kpis.cash.burn_rate) }}</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>Runway</span>
                                <strong class="text-white">{{ formatNumber(kpis.cash.runway_months) }} bulan</strong>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                        <div class="mb-5">
                            <div class="eyebrow">Analytic Families</div>
                            <h3 class="mt-2 text-2xl font-semibold text-white">Kelompok KPI utama</h3>
                        </div>
                        <div class="grid gap-3">
                            <div v-for="group in analyticGroups" :key="group" class="feature-line">
                                <span>{{ group }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid gap-6 xl:grid-cols-[1fr_1fr]">
                    <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                        <div class="mb-5">
                            <div class="eyebrow">Target Analysis</div>
                            <h3 class="mt-2 text-2xl font-semibold text-white">Target aktif vs aktual</h3>
                        </div>
                        <div class="space-y-3">
                            <div v-if="kpis.targets.length === 0" class="feature-line">Belum ada target aktif untuk site ini.</div>
                            <div v-for="target in kpis.targets" :key="target.metric_key" class="feature-line">
                                <div class="w-full">
                                    <div class="flex items-center justify-between gap-4">
                                        <span class="font-semibold text-white">{{ target.name }}</span>
                                        <span class="rounded-full border border-white/10 px-3 py-1 text-[10px] uppercase tracking-[0.18em] text-sand-200/60">
                                            {{ target.target_band }}
                                        </span>
                                    </div>
                                    <div class="mt-2 grid gap-2 text-sm text-sand-200/70 md:grid-cols-3">
                                        <div>Target: {{ formatNumber(target.target_value, 4) }}</div>
                                        <div>Aktual: {{ formatNumber(target.actual_value, 4) }}</div>
                                        <div>Variance: {{ formatNumber(target.variance, 4) }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                        <div class="mb-5">
                            <div class="eyebrow">Efisiensi Alat</div>
                            <h3 class="mt-2 text-2xl font-semibold text-white">Utilisasi dan downtime alat</h3>
                        </div>
                        <div class="space-y-3">
                            <div v-if="kpis.equipment_efficiency.length === 0" class="feature-line">Belum ada data alat.</div>
                            <div v-for="item in kpis.equipment_efficiency" :key="item.equipment_id" class="feature-line">
                                <div class="w-full">
                                    <div class="flex items-center justify-between gap-4">
                                        <span class="font-semibold text-white">{{ item.code }} - {{ item.name }}</span>
                                        <span class="text-sm text-sand-200/60">{{ formatCurrency(item.cost_per_gram) }}/gram</span>
                                    </div>
                                    <div class="mt-2 grid gap-2 text-sm text-sand-200/70 md:grid-cols-3">
                                        <div>Jam kerja: {{ formatNumber(item.working_hours) }}</div>
                                        <div>Downtime: {{ formatNumber(item.downtime_hours) }}</div>
                                        <div>Utilisasi: {{ formatNumber(item.utilization_rate) }}%</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CollapsibleSection>
        </section>
    </AuthenticatedLayout>
</template>
