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
        period: { id: number; name: string; status: string; start_date: string; end_date: string } | null;
    };
    sites: Array<{ id: number; name: string; code: string }>;
    periods: Array<{ id: number; name: string; status: string }>;
    summary: Record<string, number>;
    pnl: Array<{ label: string; amount: number }>;
    cashflow: Array<{ label: string; amount: number }>;
    components: Record<string, number>;
    equipmentEfficiency: Array<{
        equipment_id: number;
        code: string | null;
        name: string | null;
        category: string | null;
        working_hours: number;
        downtime_hours: number;
        fuel_liters: number;
        fuel_cost: number;
        maintenance_cost: number;
        sparepart_cost: number;
        total_cost: number;
        utilization_rate: number;
        downtime_rate: number;
        cost_per_gram: number;
    }>;
    payrollBreakdown: Array<{
        position: string | null;
        labor_class: string;
        actual_headcount: number;
        line_total: number;
    }>;
    targets: Array<{
        name: string;
        metric_key: string;
        target_band: string;
        target_value: number;
        actual_value: number;
        variance: number;
    }>;
    masterChanges: Array<{
        id: number;
        action: string;
        description: string;
        user_name: string | null;
        created_at: string | null;
    }>;
    exportTargets: string[];
}>();

const filterForm = useForm({
    site_id: props.filters.site_id || '',
    period_id: props.filters.period_id || '',
});
const defaultSectionKey = 'reporting-financial';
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
    router.get(route('admin.reporting.index'), filterForm.data(), {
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

function formatDate(value: string | null) {
    if (!value) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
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
    <Head title="Reporting Center" />

    <AuthenticatedLayout
        title="Reporting Center"
        description="Seluruh laporan finansial dan operasional di bawah ini mengambil data dari transaksi harian dan closing bulanan yang sudah Anda input. Gunakan filter site dan periode untuk membuka laporan final."
    >
        <section class="space-y-8">
            <div class="panel">
                <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
                    <div class="section-heading">
                        <span class="eyebrow">Filter Laporan</span>
                        <h2 class="text-2xl font-semibold text-white">Pilih site dan accounting period</h2>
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
                    <button type="button" class="chip-link" @click="applyFilters">Buka Laporan</button>
                    <Link :href="route('admin.kpi.index', filterForm.data())" class="chip-link">Buka KPI</Link>
                    <a :href="route('admin.reporting.export.pdf', filterForm.data())" class="chip-link">Export PDF</a>
                    <a :href="route('admin.reporting.export.excel', filterForm.data())" class="chip-link">Export Excel</a>
                </div>
            </div>

            <CollapsibleSection
                v-if="showSection('reporting-financial')"
                section-key="reporting-financial"
                eyebrow="Laporan Inti"
                title="Laba rugi dan cashflow"
                description="Struktur laporan inti dipisah sebagai satu fungsi utama agar halaman laporan tidak terlalu padat."
                :default-open="true"
            >
                <div class="grid gap-6 xl:grid-cols-[1fr_0.9fr]">
                    <div class="panel">
                        <div class="section-heading">
                            <span class="eyebrow">Laba Rugi</span>
                            <h2 class="text-2xl font-semibold text-white">Struktur laporan utama</h2>
                        </div>
                        <div class="mt-5 space-y-3">
                            <div v-for="row in pnl" :key="row.label" class="feature-line justify-between">
                                <span>{{ row.label }}</span>
                                <strong class="text-white">{{ formatCurrency(row.amount) }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="section-heading">
                            <span class="eyebrow">Cashflow & Margin</span>
                            <h2 class="text-2xl font-semibold text-white">Kesehatan kas dan margin</h2>
                        </div>
                        <div class="mt-5 space-y-3">
                            <div v-for="row in cashflow" :key="row.label" class="feature-line justify-between">
                                <span>{{ row.label }}</span>
                                <strong class="text-white">{{ formatCurrency(row.amount) }}</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>Gross Margin</span>
                                <strong class="text-white">{{ formatNumber(summary.gross_margin ?? 0) }}%</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>Operating Margin</span>
                                <strong class="text-white">{{ formatNumber(summary.operating_margin ?? 0) }}%</strong>
                            </div>
                            <div class="feature-line justify-between">
                                <span>Net Margin</span>
                                <strong class="text-white">{{ formatNumber(summary.net_margin ?? 0) }}%</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('reporting-components-targets')"
                section-key="reporting-components-targets"
                eyebrow="Analisis Tambahan"
                title="Komponen biaya dan target"
                description="Blok ini dikhususkan untuk membaca penyusun biaya dan pencapaian target."
            >
                <div class="grid gap-6 xl:grid-cols-[1fr_1fr]">
                    <div class="panel">
                        <div class="section-heading">
                            <span class="eyebrow">Komponen Biaya</span>
                            <h2 class="text-2xl font-semibold text-white">Biaya yang membentuk laporan</h2>
                        </div>
                        <div class="mt-5 grid gap-3">
                            <div v-for="(value, key) in components" :key="key" class="feature-line justify-between">
                                <span class="capitalize">{{ key.replaceAll('_', ' ') }}</span>
                                <strong class="text-white">{{ formatCurrency(value) }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="section-heading">
                            <span class="eyebrow">Target & Variance</span>
                            <h2 class="text-2xl font-semibold text-white">Pencapaian terhadap target aktif</h2>
                        </div>
                        <div class="mt-5 space-y-3">
                            <div v-if="targets.length === 0" class="feature-line">Belum ada target aktif untuk site ini.</div>
                            <div v-for="target in targets" :key="target.metric_key" class="feature-line">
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
                                        <div>Selisih: {{ formatNumber(target.variance, 4) }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('reporting-equipment')"
                section-key="reporting-equipment"
                eyebrow="Efisiensi Alat"
                title="Jam kerja, downtime, BBM, dan total cost alat"
                description="Data alat disimpan dalam satu blok tabel khusus agar lebih nyaman saat dianalisis."
            >
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-sand-100">
                        <thead class="text-left text-xs uppercase tracking-[0.18em] text-sand-200/50">
                            <tr>
                                <th class="pb-4 pr-4">Unit</th>
                                <th class="pb-4 pr-4">Jam Kerja</th>
                                <th class="pb-4 pr-4">Downtime</th>
                                <th class="pb-4 pr-4">Fuel</th>
                                <th class="pb-4 pr-4">Fuel Cost</th>
                                <th class="pb-4 pr-4">Total Cost</th>
                                <th class="pb-4 pr-4">Utilisasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/8">
                            <tr v-if="equipmentEfficiency.length === 0">
                                <td colspan="7" class="py-6 text-sand-200/55">Belum ada data alat pada periode ini.</td>
                            </tr>
                            <tr v-for="item in equipmentEfficiency" :key="item.equipment_id">
                                <td class="py-4 pr-4">
                                    <div class="font-semibold text-white">{{ item.code }} - {{ item.name }}</div>
                                    <div class="text-xs text-sand-200/55">{{ item.category }}</div>
                                </td>
                                <td class="py-4 pr-4">{{ formatNumber(item.working_hours) }}</td>
                                <td class="py-4 pr-4">{{ formatNumber(item.downtime_hours) }}</td>
                                <td class="py-4 pr-4">{{ formatNumber(item.fuel_liters) }} L</td>
                                <td class="py-4 pr-4">{{ formatCurrency(item.fuel_cost) }}</td>
                                <td class="py-4 pr-4">{{ formatCurrency(item.total_cost) }}</td>
                                <td class="py-4 pr-4">{{ formatNumber(item.utilization_rate) }}%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('reporting-payroll-export')"
                section-key="reporting-payroll-export"
                eyebrow="Payroll & Export"
                title="Payroll breakdown, export, dan histori master"
                description="Blok terakhir dipakai untuk final review dan pengambilan file laporan."
            >
                <div class="grid gap-6 xl:grid-cols-[1fr_0.9fr]">
                    <div class="panel">
                        <div class="section-heading">
                            <span class="eyebrow">Payroll Breakdown</span>
                            <h2 class="text-2xl font-semibold text-white">Total payroll per jabatan</h2>
                        </div>
                        <div class="mt-5 space-y-3">
                            <div v-if="payrollBreakdown.length === 0" class="feature-line">Payroll period ini belum diinput.</div>
                            <div v-for="row in payrollBreakdown" :key="`${row.position}-${row.labor_class}`" class="feature-line justify-between">
                                <div>
                                    <div class="font-semibold text-white">{{ row.position }}</div>
                                    <div class="text-xs text-sand-200/55">{{ row.labor_class }} · {{ row.actual_headcount }} orang</div>
                                </div>
                                <strong class="text-white">{{ formatCurrency(row.line_total) }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="section-heading">
                            <span class="eyebrow">Export & Historis</span>
                            <h2 class="text-2xl font-semibold text-white">Kontrol final laporan</h2>
                        </div>
                        <div class="mt-5 space-y-3 text-sm text-sand-200/72">
                            <p v-for="item in exportTargets" :key="item">{{ item }}</p>
                        </div>
                        <div class="mt-6 space-y-3">
                            <div v-for="log in masterChanges" :key="log.id" class="feature-line">
                                <div>
                                    <div class="font-semibold text-white">{{ log.description }}</div>
                                    <div class="mt-1 text-xs uppercase tracking-[0.18em] text-sand-200/45">{{ log.action }}</div>
                                    <div class="mt-1 text-sm text-sand-200/60">{{ log.user_name || 'Sistem' }} · {{ formatDate(log.created_at) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CollapsibleSection>
        </section>
    </AuthenticatedLayout>
</template>
