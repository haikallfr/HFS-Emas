<script setup lang="ts">
import CollapsibleSection from '@/Components/CollapsibleSection.vue';
import HistoryFilterCard from '@/Components/HistoryFilterCard.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

type SiteOption = {
    id: number;
    name: string;
    code: string;
};

type PeriodOption = {
    id: number;
    name: string;
    status: string;
};

type PositionOption = {
    id: number;
    name: string;
    labor_class: string;
    default_headcount: number;
    basic_salary: number;
    allowance: number;
};

type CostCategoryOption = {
    id: number;
    name: string;
    group_name: string;
    pnl_class: string;
};

type BonusSchemeOption = {
    id: number;
    name: string;
    basis_type: string;
    default_percentage: number;
    minimum_target: number;
};

const props = defineProps<{
    filters: {
        site_id: string;
        period_id: string;
        history_from: string;
        history_to: string;
        history_search: string;
        history_position_id: string;
        history_cost_category_id: string;
    };
    summary: {
        draft_periods: number;
        review_periods: number;
        locked_periods: number;
        selected_period_status: string | null;
        selected_payroll: number;
        selected_overhead: number;
        selected_non_operating: number;
    };
    context: {
        site: { id: number; name: string; code: string } | null;
        period: {
            id: number;
            name: string;
            status: string;
            start_date: string;
            end_date: string;
            closed_at: string | null;
            locked_at: string | null;
        } | null;
    };
    sites: SiteOption[];
    periods: PeriodOption[];
    positions: PositionOption[];
    costCategories: CostCategoryOption[];
    bonusSchemes: BonusSchemeOption[];
    records: {
        payroll_lines: Array<{
            id: number;
            position: string | null;
            labor_class: string;
            actual_headcount: number;
            actual_basic_salary: number;
            actual_allowance: number;
            adjustment_amount: number;
            line_total: number;
        }>;
        overheads: Array<{
            id: number;
            category: string | null;
            pnl_class: string | null;
            amount: number;
            note: string | null;
        }>;
        taxes: Array<{
            id: number;
            tax_name: string;
            amount: number;
            note: string | null;
        }>;
        depreciations: Array<{
            id: number;
            asset_label: string;
            amount: number;
            note: string | null;
        }>;
        interests: Array<{
            id: number;
            facility_name: string;
            interest_amount: number;
            installment_amount: number;
            note: string | null;
        }>;
        bonuses: Array<{
            id: number;
            bonus_scheme: string | null;
            basis_value: number;
            calculated_bonus: number;
            adjusted_bonus: number;
            approved_bonus: number;
            note: string | null;
        }>;
    };
    history: {
        payroll_lines: Array<{
            id: number;
            period_name: string | null;
            period_end_date: string | null;
            position: string | null;
            labor_class: string;
            actual_headcount: number;
            line_total: number;
        }>;
        overheads: Array<{
            id: number;
            period_name: string | null;
            period_end_date: string | null;
            category: string | null;
            pnl_class: string | null;
            amount: number;
            note: string | null;
        }>;
        taxes: Array<{
            id: number;
            period_name: string | null;
            period_end_date: string | null;
            tax_name: string;
            amount: number;
            note: string | null;
        }>;
        depreciations: Array<{
            id: number;
            period_name: string | null;
            period_end_date: string | null;
            asset_label: string;
            amount: number;
            note: string | null;
        }>;
        interests: Array<{
            id: number;
            period_name: string | null;
            period_end_date: string | null;
            facility_name: string;
            interest_amount: number;
            installment_amount: number;
            note: string | null;
        }>;
        bonuses: Array<{
            id: number;
            period_name: string | null;
            period_end_date: string | null;
            bonus_scheme: string | null;
            basis_value: number;
            approved_bonus: number;
            note: string | null;
        }>;
    };
    reportSummary: {
        net_profit: number;
        gross_profit: number;
        operating_profit: number;
        tax_total: number;
        bonus_total: number;
    };
    closingItems: string[];
}>();

const filterForm = useForm({
    site_id: props.filters.site_id || '',
    period_id: props.filters.period_id || '',
    history_from: props.filters.history_from || '',
    history_to: props.filters.history_to || '',
    history_search: props.filters.history_search || '',
    history_position_id: props.filters.history_position_id || '',
    history_cost_category_id: props.filters.history_cost_category_id || '',
});

const payrollForm = useForm({
    position_header_id: props.positions[0]?.id?.toString() ?? '',
    actual_headcount: '',
    actual_basic_salary: '',
    actual_allowance: '',
    adjustment_amount: '0',
});

const overheadForm = useForm({
    cost_category_id: props.costCategories[0]?.id?.toString() ?? '',
    amount: '',
    note: '',
});

const taxForm = useForm({
    tax_name: '',
    amount: '',
    note: '',
});

const depreciationForm = useForm({
    asset_label: '',
    amount: '',
    note: '',
});

const interestForm = useForm({
    facility_name: '',
    interest_amount: '',
    installment_amount: '0',
    note: '',
});

const bonusForm = useForm({
    bonus_scheme_header_id: props.bonusSchemes[0]?.id?.toString() ?? '',
    basis_value: '',
    adjusted_bonus: '',
    approved_bonus: '',
    note: '',
});
const defaultSectionKey = 'closing-workflow';
const activeSectionKey = ref(defaultSectionKey);
const selectedHistoryPosition = computed(() =>
    props.positions.find((position) => String(position.id) === filterForm.history_position_id) ?? null,
);
const selectedHistoryCostCategory = computed(() =>
    props.costCategories.find((category) => String(category.id) === filterForm.history_cost_category_id) ?? null,
);

function containsText(values: Array<string | number | null | undefined>, search: string) {
    if (!search) {
        return true;
    }

    const needle = search.toLowerCase();

    return values.some((value) => String(value ?? '').toLowerCase().includes(needle));
}

const filteredPayrollHistory = computed(() =>
    props.history.payroll_lines.filter((item) => {
        const positionMatches = !filterForm.history_position_id
            || item.position === selectedHistoryPosition.value?.name;

        return positionMatches
            && containsText(
                [item.period_name, item.period_end_date, item.position, item.labor_class, item.actual_headcount, item.line_total],
                filterForm.history_search,
            );
    }),
);

const filteredOverheadHistory = computed(() =>
    props.history.overheads.filter((item) => {
        const categoryMatches = !filterForm.history_cost_category_id
            || item.category === selectedHistoryCostCategory.value?.name;

        return categoryMatches
            && containsText(
                [item.period_name, item.period_end_date, item.category, item.pnl_class, item.amount, item.note],
                filterForm.history_search,
            );
    }),
);

const filteredTaxHistory = computed(() =>
    props.history.taxes.filter((item) =>
        containsText([item.period_name, item.period_end_date, item.tax_name, item.amount, item.note], filterForm.history_search),
    ),
);

const filteredDepreciationHistory = computed(() =>
    props.history.depreciations.filter((item) =>
        containsText([item.period_name, item.period_end_date, item.asset_label, item.amount, item.note], filterForm.history_search),
    ),
);

const filteredInterestHistory = computed(() =>
    props.history.interests.filter((item) =>
        containsText(
            [item.period_name, item.period_end_date, item.facility_name, item.interest_amount, item.installment_amount, item.note],
            filterForm.history_search,
        ),
    ),
);

const filteredBonusHistory = computed(() =>
    props.history.bonuses.filter((item) =>
        containsText([item.period_name, item.period_end_date, item.bonus_scheme, item.basis_value, item.approved_bonus, item.note], filterForm.history_search),
    ),
);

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
    router.get(route('admin.closing.index'), filterForm.data(), {
        preserveScroll: true,
        replace: true,
    });
}

function resetHistoryFilters() {
    filterForm.history_search = '';
    filterForm.history_from = props.filters.history_from || '';
    filterForm.history_to = props.filters.history_to || '';
    filterForm.history_position_id = '';
    filterForm.history_cost_category_id = '';
}

function contextPayload<T extends Record<string, unknown>>(payload: T) {
    return {
        ...payload,
        site_id: filterForm.site_id,
        accounting_period_id: filterForm.period_id,
    };
}

function submitPayroll() {
    payrollForm.transform((data) => contextPayload(data)).post(route('admin.closing.payroll-lines.store'), {
        preserveScroll: true,
        onSuccess: () => payrollForm.reset('actual_headcount', 'actual_basic_salary', 'actual_allowance', 'adjustment_amount'),
    });
}

function submitOverhead() {
    overheadForm.transform((data) => contextPayload(data)).post(route('admin.closing.overheads.store'), {
        preserveScroll: true,
        onSuccess: () => overheadForm.reset('amount', 'note'),
    });
}

function submitTax() {
    taxForm.transform((data) => contextPayload(data)).post(route('admin.closing.taxes.store'), {
        preserveScroll: true,
        onSuccess: () => taxForm.reset('tax_name', 'amount', 'note'),
    });
}

function submitDepreciation() {
    depreciationForm.transform((data) => contextPayload(data)).post(route('admin.closing.depreciations.store'), {
        preserveScroll: true,
        onSuccess: () => depreciationForm.reset('asset_label', 'amount', 'note'),
    });
}

function submitInterest() {
    interestForm.transform((data) => contextPayload(data)).post(route('admin.closing.interests.store'), {
        preserveScroll: true,
        onSuccess: () => {
            interestForm.reset('facility_name', 'interest_amount', 'installment_amount', 'note');
            interestForm.installment_amount = '0';
        },
    });
}

function submitBonus() {
    bonusForm.transform((data) => contextPayload(data)).post(route('admin.closing.bonuses.store'), {
        preserveScroll: true,
        onSuccess: () => bonusForm.reset('basis_value', 'adjusted_bonus', 'approved_bonus', 'note'),
    });
}

function updateStatus(status: string) {
    router.post(
        route('admin.closing.period-status.update'),
        {
            site_id: filterForm.site_id,
            accounting_period_id: filterForm.period_id,
            status,
        },
        {
            preserveScroll: true,
        },
    );
}

function destroyRecord(resource: string, id: number) {
    if (!window.confirm('Hapus data closing ini?')) {
        return;
    }

    router.delete(route('admin.closing.destroy', [resource, id]), {
        preserveScroll: true,
    });
}

function formatCurrency(value: number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

function formatDate(value?: string | null) {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(value));
}

function statusTone(status?: string | null) {
    if (status === 'locked') return 'bg-red-500/15 text-red-100';
    if (status === 'closed') return 'bg-amber-500/15 text-amber-100';
    if (status === 'approved') return 'bg-emerald-500/15 text-emerald-100';
    if (status === 'in_review') return 'bg-sky-500/15 text-sky-100';

    return 'bg-white/10 text-sand-100';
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
    <Head title="Closing Bulanan" />

    <AuthenticatedLayout
        title="Closing Bulanan"
        description="Finance mengunci angka bulanan dari payroll, overhead, pajak, depresiasi, bunga, dan bonus. Setelah lengkap, status periode bisa dinaikkan ke review, approved, closed, lalu locked."
    >
        <section class="space-y-8">
            <div class="panel">
                <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
                    <div class="section-heading">
                        <span class="eyebrow">Filter Closing</span>
                        <h2 class="text-2xl font-semibold text-white">Pilih site dan periode</h2>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 xl:min-w-[720px]">
                        <label class="space-y-2">
                            <span class="text-xs uppercase tracking-[0.2em] text-sand-200/55">Site</span>
                            <select v-model="filterForm.site_id" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                                <option v-for="site in sites" :key="site.id" :value="String(site.id)">
                                    {{ site.code }} - {{ site.name }}
                                </option>
                            </select>
                        </label>

                        <label class="space-y-2">
                            <span class="text-xs uppercase tracking-[0.2em] text-sand-200/55">Accounting Period</span>
                            <select v-model="filterForm.period_id" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                                <option v-for="period in periods" :key="period.id" :value="String(period.id)">
                                    {{ period.name }} · {{ period.status }}
                                </option>
                            </select>
                        </label>
                    </div>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <button class="chip-link" type="button" @click="applyFilters">Buka Periode</button>
                    <div v-if="context.period" class="inline-flex items-center gap-3 rounded-full border border-white/10 bg-white/5 px-4 py-3 text-sm text-sand-100">
                        <span>{{ context.period.name }}</span>
                        <span class="rounded-full px-3 py-1 text-xs uppercase tracking-[0.18em]" :class="statusTone(context.period.status)">
                            {{ context.period.status }}
                        </span>
                    </div>
                </div>
            </div>

            <CollapsibleSection
                v-if="showSection('closing-workflow')"
                section-key="closing-workflow"
                eyebrow="Workflow Periode"
                title="Naikkan status closing saat angka sudah siap"
                description="Status periode ditempatkan di satu blok sendiri agar finance dan approver lebih mudah fokus pada progres closing."
                :default-open="true"
            >
                <div class="flex flex-wrap gap-3">
                    <button type="button" class="chip-link" @click="updateStatus('draft')">Draft</button>
                    <button type="button" class="chip-link" @click="updateStatus('in_review')">In Review</button>
                    <button type="button" class="chip-link" @click="updateStatus('approved')">Approved</button>
                    <button type="button" class="chip-link" @click="updateStatus('closed')">Closed</button>
                    <button type="button" class="chip-link" @click="updateStatus('locked')">Locked</button>
                    <button type="button" class="chip-link" @click="updateStatus('reopened')">Reopened</button>
                </div>
                <div class="grid gap-3 text-sm leading-7 text-sand-200/72 md:grid-cols-2">
                    <p v-for="item in closingItems" :key="item">{{ item }}</p>
                </div>
            </CollapsibleSection>

            <div class="space-y-6">
                <CollapsibleSection
                    v-if="showSection('closing-payroll')"
                    section-key="closing-payroll"
                    eyebrow="Payroll Bulanan"
                    title="Headcount dan gaji final"
                    description="Satu fungsi khusus untuk finalisasi payroll bulanan per periode."
                >
                    <div class="space-y-6">
                        <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                            <div class="grid gap-4 md:grid-cols-2">
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Jabatan</span>
                                    <select v-model="payrollForm.position_header_id" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                                        <option v-for="position in positions" :key="position.id" :value="String(position.id)">
                                            {{ position.name }} ({{ position.labor_class }})
                                        </option>
                                    </select>
                                </label>
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Headcount Aktual</span>
                                    <input v-model="payrollForm.actual_headcount" type="number" min="0" step="1" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Gaji Pokok</span>
                                    <input v-model="payrollForm.actual_basic_salary" type="number" min="0" step="0.01" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Tunjangan</span>
                                    <input v-model="payrollForm.actual_allowance" type="number" min="0" step="0.01" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                                <label class="space-y-2 md:col-span-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Adjustment</span>
                                    <input v-model="payrollForm.adjustment_amount" type="number" step="0.01" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                            </div>
                            <div class="mt-5 flex justify-end">
                                <button type="button" class="chip-link" @click="submitPayroll">Simpan Payroll</button>
                            </div>
                        </div>

                        <HistoryFilterCard
                            title="Riwayat Payroll"
                            description="Lihat payroll 1 bulan terakhir, lalu cari cepat berdasarkan periode atau jabatan."
                            :search="filterForm.history_search"
                            :from="filterForm.history_from"
                            :to="filterForm.history_to"
                            search-placeholder="Cari periode, jabatan, kelas tenaga kerja..."
                            @update:search="filterForm.history_search = $event"
                            @update:from="filterForm.history_from = $event"
                            @update:to="filterForm.history_to = $event"
                            @reset="resetHistoryFilters"
                        >
                            <label class="space-y-2">
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Filter Jabatan</span>
                                <select
                                    v-model="filterForm.history_position_id"
                                    class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-sm text-white focus:border-amber-300/40 focus:outline-none"
                                >
                                    <option value="">Semua jabatan</option>
                                    <option v-for="position in positions" :key="position.id" :value="String(position.id)">
                                        {{ position.name }}
                                    </option>
                                </select>
                            </label>
                        </HistoryFilterCard>

                        <div class="grid gap-4 xl:grid-cols-3">
                            <div v-if="filteredPayrollHistory.length === 0" class="feature-line xl:col-span-3">
                                Belum ada riwayat payroll pada rentang ini.
                            </div>

                            <article
                                v-for="line in filteredPayrollHistory"
                                :key="line.id"
                                class="rounded-[24px] border border-white/10 bg-black/10 p-5"
                            >
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <div class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Payroll</div>
                                        <h3 class="mt-2 text-lg font-semibold text-white">{{ line.position || 'Tanpa jabatan' }}</h3>
                                    </div>
                                    <button
                                        type="button"
                                        class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100"
                                        @click="destroyRecord('payroll-line', line.id)"
                                    >
                                        Delete
                                    </button>
                                </div>

                                <div class="mt-5 space-y-3 text-sm text-sand-200/72">
                                    <div class="feature-line justify-between"><span>Periode</span><strong class="text-white">{{ line.period_name }}</strong></div>
                                    <div class="feature-line justify-between"><span>Tutup Periode</span><strong class="text-white">{{ formatDate(line.period_end_date) }}</strong></div>
                                    <div class="feature-line justify-between"><span>Headcount</span><strong class="text-white">{{ line.actual_headcount }} orang</strong></div>
                                    <div class="feature-line justify-between"><span>Kelas Tenaga Kerja</span><strong class="text-white uppercase">{{ line.labor_class }}</strong></div>
                                    <div class="feature-line justify-between"><span>Total Baris</span><strong class="text-white">{{ formatCurrency(line.line_total) }}</strong></div>
                                </div>
                            </article>
                        </div>
                    </div>
                </CollapsibleSection>

                <CollapsibleSection
                    v-if="showSection('closing-overhead')"
                    section-key="closing-overhead"
                    eyebrow="Overhead Bulanan"
                    title="Camp, logistik, kantor, keamanan, dan lain-lain"
                    description="Biaya overhead dipisah dari payroll agar form lebih ringan dan fokus."
                >
                    <div class="space-y-6">
                        <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                            <div class="grid gap-4 md:grid-cols-2">
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Kategori</span>
                                    <select v-model="overheadForm.cost_category_id" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                                        <option v-for="category in costCategories" :key="category.id" :value="String(category.id)">
                                            {{ category.name }} ({{ category.pnl_class }})
                                        </option>
                                    </select>
                                </label>
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Nilai</span>
                                    <input v-model="overheadForm.amount" type="number" min="0" step="0.01" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                                <label class="space-y-2 md:col-span-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Catatan</span>
                                    <textarea v-model="overheadForm.note" rows="3" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                            </div>
                            <div class="mt-5 flex justify-end">
                                <button type="button" class="chip-link" @click="submitOverhead">Simpan Overhead</button>
                            </div>
                        </div>

                        <HistoryFilterCard
                            title="Riwayat Overhead"
                            description="Saring cepat overhead bulanan berdasarkan kata kunci, tanggal, dan kategori biaya."
                            :search="filterForm.history_search"
                            :from="filterForm.history_from"
                            :to="filterForm.history_to"
                            search-placeholder="Cari kategori, kelas P&L, atau catatan..."
                            @update:search="filterForm.history_search = $event"
                            @update:from="filterForm.history_from = $event"
                            @update:to="filterForm.history_to = $event"
                            @reset="resetHistoryFilters"
                        >
                            <label class="space-y-2">
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Filter Kategori</span>
                                <select
                                    v-model="filterForm.history_cost_category_id"
                                    class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-sm text-white focus:border-amber-300/40 focus:outline-none"
                                >
                                    <option value="">Semua kategori</option>
                                    <option v-for="category in costCategories" :key="category.id" :value="String(category.id)">
                                        {{ category.name }}
                                    </option>
                                </select>
                            </label>
                        </HistoryFilterCard>

                        <div class="grid gap-4 xl:grid-cols-3">
                            <div v-if="filteredOverheadHistory.length === 0" class="feature-line xl:col-span-3">
                                Belum ada riwayat overhead pada rentang ini.
                            </div>

                            <article
                                v-for="entry in filteredOverheadHistory"
                                :key="entry.id"
                                class="rounded-[24px] border border-white/10 bg-black/10 p-5"
                            >
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <div class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Overhead</div>
                                        <h3 class="mt-2 text-lg font-semibold text-white">{{ entry.category || 'Tanpa kategori' }}</h3>
                                    </div>
                                    <button
                                        type="button"
                                        class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100"
                                        @click="destroyRecord('overhead', entry.id)"
                                    >
                                        Delete
                                    </button>
                                </div>

                                <div class="mt-5 space-y-3 text-sm text-sand-200/72">
                                    <div class="feature-line justify-between"><span>Periode</span><strong class="text-white">{{ entry.period_name }}</strong></div>
                                    <div class="feature-line justify-between"><span>Tutup Periode</span><strong class="text-white">{{ formatDate(entry.period_end_date) }}</strong></div>
                                    <div class="feature-line justify-between"><span>Kelas P&L</span><strong class="text-white uppercase">{{ entry.pnl_class || '-' }}</strong></div>
                                    <div class="feature-line justify-between"><span>Nilai</span><strong class="text-white">{{ formatCurrency(entry.amount) }}</strong></div>
                                    <p v-if="entry.note" class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3 leading-6 text-sand-200/70">
                                        {{ entry.note }}
                                    </p>
                                </div>
                            </article>
                        </div>
                    </div>
                </CollapsibleSection>

                <CollapsibleSection
                    v-if="showSection('closing-tax-depreciation')"
                    section-key="closing-tax-depreciation"
                    eyebrow="Pajak & Depresiasi"
                    title="Kewajiban dan beban non-kas"
                    description="Pajak dan depresiasi digabung sebagai satu fungsi penyesuaian closing yang saling berkaitan."
                >
                    <div class="space-y-6">
                        <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                            <div class="grid gap-6 lg:grid-cols-2">
                                <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                                    <div class="mb-5">
                                        <div class="eyebrow">Pajak</div>
                                        <h3 class="mt-2 text-xl font-semibold text-white">Kewajiban bulanan</h3>
                                    </div>
                                    <div class="grid gap-4">
                                        <label class="space-y-2">
                                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Nama pajak</span>
                                            <input v-model="taxForm.tax_name" type="text" placeholder="Nama pajak" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                        </label>
                                        <label class="space-y-2">
                                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Nilai pajak</span>
                                            <input v-model="taxForm.amount" type="number" min="0" step="0.01" placeholder="Nilai pajak" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                        </label>
                                        <textarea v-model="taxForm.note" rows="3" placeholder="Catatan" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                    </div>
                                    <div class="mt-4 flex justify-end">
                                        <button type="button" class="chip-link" @click="submitTax">Simpan Pajak</button>
                                    </div>
                                </div>

                                <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                                    <div class="mb-5">
                                        <div class="eyebrow">Depresiasi</div>
                                        <h3 class="mt-2 text-xl font-semibold text-white">Beban aset</h3>
                                    </div>
                                    <div class="grid gap-4">
                                        <input v-model="depreciationForm.asset_label" type="text" placeholder="Nama aset" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                        <input v-model="depreciationForm.amount" type="number" min="0" step="0.01" placeholder="Nilai depresiasi" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                        <textarea v-model="depreciationForm.note" rows="3" placeholder="Catatan" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                    </div>
                                    <div class="mt-4 flex justify-end">
                                        <button type="button" class="chip-link" @click="submitDepreciation">Simpan Depresiasi</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <HistoryFilterCard
                            title="Riwayat Pajak & Depresiasi"
                            description="Gunakan rentang tanggal dan kata kunci untuk melihat penyesuaian non-kas dalam 1 bulan terakhir."
                            :search="filterForm.history_search"
                            :from="filterForm.history_from"
                            :to="filterForm.history_to"
                            search-placeholder="Cari pajak, aset, periode, atau catatan..."
                            @update:search="filterForm.history_search = $event"
                            @update:from="filterForm.history_from = $event"
                            @update:to="filterForm.history_to = $event"
                            @reset="resetHistoryFilters"
                        />

                        <div class="grid gap-4 xl:grid-cols-3">
                            <div v-if="filteredTaxHistory.length === 0 && filteredDepreciationHistory.length === 0" class="feature-line xl:col-span-3">
                                Belum ada riwayat pajak atau depresiasi pada rentang ini.
                            </div>

                            <article
                                v-for="entry in filteredTaxHistory"
                                :key="`tax-history-${entry.id}`"
                                class="rounded-[24px] border border-white/10 bg-black/10 p-5"
                            >
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <div class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Pajak</div>
                                        <h3 class="mt-2 text-lg font-semibold text-white">{{ entry.tax_name }}</h3>
                                    </div>
                                    <button
                                        type="button"
                                        class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100"
                                        @click="destroyRecord('tax', entry.id)"
                                    >
                                        Delete
                                    </button>
                                </div>

                                <div class="mt-5 space-y-3 text-sm text-sand-200/72">
                                    <div class="feature-line justify-between"><span>Periode</span><strong class="text-white">{{ entry.period_name }}</strong></div>
                                    <div class="feature-line justify-between"><span>Tutup Periode</span><strong class="text-white">{{ formatDate(entry.period_end_date) }}</strong></div>
                                    <div class="feature-line justify-between"><span>Nilai</span><strong class="text-white">{{ formatCurrency(entry.amount) }}</strong></div>
                                    <p v-if="entry.note" class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3 leading-6 text-sand-200/70">
                                        {{ entry.note }}
                                    </p>
                                </div>
                            </article>

                            <article
                                v-for="entry in filteredDepreciationHistory"
                                :key="`depreciation-history-${entry.id}`"
                                class="rounded-[24px] border border-white/10 bg-black/10 p-5"
                            >
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <div class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Depresiasi</div>
                                        <h3 class="mt-2 text-lg font-semibold text-white">{{ entry.asset_label }}</h3>
                                    </div>
                                    <button
                                        type="button"
                                        class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100"
                                        @click="destroyRecord('depreciation', entry.id)"
                                    >
                                        Delete
                                    </button>
                                </div>

                                <div class="mt-5 space-y-3 text-sm text-sand-200/72">
                                    <div class="feature-line justify-between"><span>Periode</span><strong class="text-white">{{ entry.period_name }}</strong></div>
                                    <div class="feature-line justify-between"><span>Tutup Periode</span><strong class="text-white">{{ formatDate(entry.period_end_date) }}</strong></div>
                                    <div class="feature-line justify-between"><span>Nilai</span><strong class="text-white">{{ formatCurrency(entry.amount) }}</strong></div>
                                    <p v-if="entry.note" class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3 leading-6 text-sand-200/70">
                                        {{ entry.note }}
                                    </p>
                                </div>
                            </article>
                        </div>
                    </div>
                </CollapsibleSection>

                <CollapsibleSection
                    v-if="showSection('closing-interest-bonus')"
                    section-key="closing-interest-bonus"
                    eyebrow="Bunga, Cicilan, dan Bonus"
                    title="Penyesuaian pendanaan dan bonus"
                    description="Dikelompokkan dalam satu blok karena sama-sama bagian akhir dari finalisasi periode."
                >
                    <div class="space-y-6">
                        <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                            <div class="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
                                <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                                    <div class="mb-5">
                                        <div class="eyebrow">Bunga & Cicilan</div>
                                        <h3 class="mt-2 text-2xl font-semibold text-white">Kewajiban pinjaman</h3>
                                    </div>
                                    <div class="grid gap-4">
                                        <input v-model="interestForm.facility_name" type="text" placeholder="Nama fasilitas pinjaman" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                        <div class="grid gap-4 md:grid-cols-2">
                                            <input v-model="interestForm.interest_amount" type="number" min="0" step="0.01" placeholder="Bunga" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                            <input v-model="interestForm.installment_amount" type="number" min="0" step="0.01" placeholder="Cicilan pokok" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                        </div>
                                        <textarea v-model="interestForm.note" rows="3" placeholder="Catatan" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                    </div>
                                    <div class="mt-4 flex justify-end">
                                        <button type="button" class="chip-link" @click="submitInterest">Simpan Bunga & Cicilan</button>
                                    </div>
                                </div>

                                <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                                    <div class="mb-5">
                                        <div class="eyebrow">Bonus</div>
                                        <h3 class="mt-2 text-2xl font-semibold text-white">Finalisasi bonus periode</h3>
                                    </div>
                                    <div class="grid gap-4">
                                        <label class="space-y-2">
                                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Skema Bonus</span>
                                            <select v-model="bonusForm.bonus_scheme_header_id" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                                                <option v-for="scheme in bonusSchemes" :key="scheme.id" :value="String(scheme.id)">
                                                    {{ scheme.name }} ({{ scheme.basis_type }})
                                                </option>
                                            </select>
                                        </label>
                                        <input v-model="bonusForm.basis_value" type="number" min="0" step="0.0001" placeholder="Basis value" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                        <div class="grid gap-4 md:grid-cols-2">
                                            <input v-model="bonusForm.adjusted_bonus" type="number" min="0" step="0.01" placeholder="Adjusted bonus" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                            <input v-model="bonusForm.approved_bonus" type="number" min="0" step="0.01" placeholder="Approved bonus" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                        </div>
                                        <textarea v-model="bonusForm.note" rows="3" placeholder="Catatan" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                    </div>
                                    <div class="mt-4 flex justify-end">
                                        <button type="button" class="chip-link" @click="submitBonus">Simpan Bonus</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <HistoryFilterCard
                            title="Riwayat Bunga, Cicilan & Bonus"
                            description="Pantau penyesuaian pendanaan dan bonus 1 bulan terakhir dalam satu grid yang mudah dibaca."
                            :search="filterForm.history_search"
                            :from="filterForm.history_from"
                            :to="filterForm.history_to"
                            search-placeholder="Cari fasilitas pinjaman, bonus, periode, atau catatan..."
                            @update:search="filterForm.history_search = $event"
                            @update:from="filterForm.history_from = $event"
                            @update:to="filterForm.history_to = $event"
                            @reset="resetHistoryFilters"
                        />

                        <div class="grid gap-4 xl:grid-cols-3">
                            <div v-if="filteredInterestHistory.length === 0 && filteredBonusHistory.length === 0" class="feature-line xl:col-span-3">
                                Belum ada riwayat bunga, cicilan, atau bonus pada rentang ini.
                            </div>

                            <article
                                v-for="entry in filteredInterestHistory"
                                :key="`interest-history-${entry.id}`"
                                class="rounded-[24px] border border-white/10 bg-black/10 p-5"
                            >
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <div class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Bunga & Cicilan</div>
                                        <h3 class="mt-2 text-lg font-semibold text-white">{{ entry.facility_name }}</h3>
                                    </div>
                                    <button
                                        type="button"
                                        class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100"
                                        @click="destroyRecord('interest', entry.id)"
                                    >
                                        Delete
                                    </button>
                                </div>

                                <div class="mt-5 space-y-3 text-sm text-sand-200/72">
                                    <div class="feature-line justify-between"><span>Periode</span><strong class="text-white">{{ entry.period_name }}</strong></div>
                                    <div class="feature-line justify-between"><span>Tutup Periode</span><strong class="text-white">{{ formatDate(entry.period_end_date) }}</strong></div>
                                    <div class="feature-line justify-between"><span>Bunga</span><strong class="text-white">{{ formatCurrency(entry.interest_amount) }}</strong></div>
                                    <div class="feature-line justify-between"><span>Cicilan</span><strong class="text-white">{{ formatCurrency(entry.installment_amount) }}</strong></div>
                                    <p v-if="entry.note" class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3 leading-6 text-sand-200/70">
                                        {{ entry.note }}
                                    </p>
                                </div>
                            </article>

                            <article
                                v-for="entry in filteredBonusHistory"
                                :key="`bonus-history-${entry.id}`"
                                class="rounded-[24px] border border-white/10 bg-black/10 p-5"
                            >
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <div class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Bonus</div>
                                        <h3 class="mt-2 text-lg font-semibold text-white">{{ entry.bonus_scheme || 'Skema bonus' }}</h3>
                                    </div>
                                    <button
                                        type="button"
                                        class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100"
                                        @click="destroyRecord('bonus', entry.id)"
                                    >
                                        Delete
                                    </button>
                                </div>

                                <div class="mt-5 space-y-3 text-sm text-sand-200/72">
                                    <div class="feature-line justify-between"><span>Periode</span><strong class="text-white">{{ entry.period_name }}</strong></div>
                                    <div class="feature-line justify-between"><span>Tutup Periode</span><strong class="text-white">{{ formatDate(entry.period_end_date) }}</strong></div>
                                    <div class="feature-line justify-between"><span>Basis Value</span><strong class="text-white">{{ entry.basis_value }}</strong></div>
                                    <div class="feature-line justify-between"><span>Approved Bonus</span><strong class="text-white">{{ formatCurrency(entry.approved_bonus) }}</strong></div>
                                    <p v-if="entry.note" class="rounded-2xl border border-white/10 bg-white/5 px-4 py-3 leading-6 text-sand-200/70">
                                        {{ entry.note }}
                                    </p>
                                </div>
                            </article>
                        </div>
                    </div>
                </CollapsibleSection>

                <CollapsibleSection
                    v-if="showSection('closing-preview')"
                    section-key="closing-preview"
                    eyebrow="Preview Profit"
                    title="Dampak closing ke laporan"
                    description="Ringkasan hasil kalkulasi agar finance bisa mengecek efek perubahan sebelum periode dikunci."
                >
                    <div class="grid gap-3 text-sm text-sand-200/74">
                        <div class="feature-line justify-between">
                            <span>Gross Profit</span>
                            <strong class="text-white">{{ formatCurrency(reportSummary.gross_profit) }}</strong>
                        </div>
                        <div class="feature-line justify-between">
                            <span>Operating Profit</span>
                            <strong class="text-white">{{ formatCurrency(reportSummary.operating_profit) }}</strong>
                        </div>
                        <div class="feature-line justify-between">
                            <span>Net Profit</span>
                            <strong class="text-white">{{ formatCurrency(reportSummary.net_profit) }}</strong>
                        </div>
                        <div class="feature-line justify-between">
                            <span>Tax Total</span>
                            <strong class="text-white">{{ formatCurrency(reportSummary.tax_total) }}</strong>
                        </div>
                        <div class="feature-line justify-between">
                            <span>Bonus Total</span>
                            <strong class="text-white">{{ formatCurrency(reportSummary.bonus_total) }}</strong>
                        </div>
                    </div>
                </CollapsibleSection>

                <CollapsibleSection
                    v-if="showSection('closing-saved')"
                    section-key="closing-saved"
                    eyebrow="Data Closing Tersimpan"
                    title="Rincian periode yang sedang dibuka"
                    description="Review seluruh data closing yang sudah masuk tanpa membuat halaman terasa penuh."
                >
                    <div class="grid gap-6 xl:grid-cols-2">
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-white">Payroll Lines</h3>
                            <div v-if="records.payroll_lines.length === 0" class="feature-line">Belum ada payroll line pada periode ini.</div>
                            <div v-for="line in records.payroll_lines" :key="line.id" class="feature-line justify-between gap-6">
                                <div>
                                    <div class="font-semibold text-white">{{ line.position }}</div>
                                    <div class="mt-1 text-sand-200/70">{{ line.actual_headcount }} orang · {{ line.labor_class }}</div>
                                    <div class="mt-1 text-sand-200/60">{{ formatCurrency(line.line_total) }}</div>
                                </div>
                                <button type="button" class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100" @click="destroyRecord('payroll-line', line.id)">
                                    Delete
                                </button>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-white">Overhead</h3>
                            <div v-if="records.overheads.length === 0" class="feature-line">Belum ada overhead bulanan.</div>
                            <div v-for="entry in records.overheads" :key="entry.id" class="feature-line justify-between gap-6">
                                <div>
                                    <div class="font-semibold text-white">{{ entry.category }}</div>
                                    <div class="mt-1 text-sand-200/70">{{ entry.pnl_class }}</div>
                                    <div class="mt-1 text-sand-200/60">{{ formatCurrency(entry.amount) }}</div>
                                </div>
                                <button type="button" class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100" @click="destroyRecord('overhead', entry.id)">
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-6 xl:grid-cols-3">
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-white">Taxes</h3>
                            <div v-if="records.taxes.length === 0" class="feature-line">Belum ada pajak.</div>
                            <div v-for="entry in records.taxes" :key="entry.id" class="feature-line justify-between gap-6">
                                <div>
                                    <div class="font-semibold text-white">{{ entry.tax_name }}</div>
                                    <div class="mt-1 text-sand-200/60">{{ formatCurrency(entry.amount) }}</div>
                                </div>
                                <button type="button" class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100" @click="destroyRecord('tax', entry.id)">
                                    Delete
                                </button>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-white">Depresiasi</h3>
                            <div v-if="records.depreciations.length === 0" class="feature-line">Belum ada depresiasi.</div>
                            <div v-for="entry in records.depreciations" :key="entry.id" class="feature-line justify-between gap-6">
                                <div>
                                    <div class="font-semibold text-white">{{ entry.asset_label }}</div>
                                    <div class="mt-1 text-sand-200/60">{{ formatCurrency(entry.amount) }}</div>
                                </div>
                                <button type="button" class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100" @click="destroyRecord('depreciation', entry.id)">
                                    Delete
                                </button>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-white">Bunga & Bonus</h3>
                            <div v-if="records.interests.length === 0 && records.bonuses.length === 0" class="feature-line">Belum ada data bunga atau bonus.</div>
                            <div v-for="entry in records.interests" :key="`interest-${entry.id}`" class="feature-line justify-between gap-6">
                                <div>
                                    <div class="font-semibold text-white">{{ entry.facility_name }}</div>
                                    <div class="mt-1 text-sand-200/60">{{ formatCurrency(entry.interest_amount + entry.installment_amount) }}</div>
                                </div>
                                <button type="button" class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100" @click="destroyRecord('interest', entry.id)">
                                    Delete
                                </button>
                            </div>
                            <div v-for="entry in records.bonuses" :key="`bonus-${entry.id}`" class="feature-line justify-between gap-6">
                                <div>
                                    <div class="font-semibold text-white">{{ entry.bonus_scheme }}</div>
                                    <div class="mt-1 text-sand-200/70">Basis {{ entry.basis_value }}</div>
                                    <div class="mt-1 text-sand-200/60">{{ formatCurrency(entry.approved_bonus || entry.adjusted_bonus || entry.calculated_bonus) }}</div>
                                </div>
                                <button type="button" class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100" @click="destroyRecord('bonus', entry.id)">
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>
                </CollapsibleSection>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
