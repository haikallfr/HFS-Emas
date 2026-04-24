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

type EquipmentOption = {
    id: number;
    code: string;
    name: string;
    category: string;
    fuel_liters_per_hour: number;
    standard_hours_per_day: number;
};

type CostCategoryOption = {
    id: number;
    code: string;
    name: string;
    pnl_class: string;
    group_name: string;
};

const props = defineProps<{
    summary: {
        active_sites: number;
        active_equipments: number;
        open_periods: number;
        production_grams: number;
        revenue: number;
        fuel_liters: number;
        fuel_cost: number;
        daily_cost: number;
        equipment_count: number;
        downtime_hours: number;
    };
    filters: {
        site_id: string;
        operation_date: string;
        history_from: string;
        history_to: string;
        history_search: string;
        history_equipment_id: string;
        history_category_id: string;
    };
    context: {
        site: { id: number; name: string; code: string } | null;
        period: { id: number; name: string; status: string; start_date: string; end_date: string } | null;
        header: { id: number; status: string; notes: string | null } | null;
    };
    sites: SiteOption[];
    equipments: EquipmentOption[];
    costCategories: CostCategoryOption[];
    records: {
        production: {
            id: number;
            production_grams: number;
            production_loss_grams: number;
            gold_price_override: number | null;
            pricing_source: string;
            note: string | null;
        } | null;
        equipment_usages: Array<{
            id: number;
            equipment_name: string | null;
            equipment_code: string | null;
            working_hours: number;
            downtime_hours: number;
            fuel_default: number | null;
            fuel_actual: number | null;
            fuel_final: number | null;
            fuel_price: number | null;
            source_type: string | null;
            override_reason: string | null;
            note: string | null;
        }>;
        expenses: Array<{
            id: number;
            category: string | null;
            pnl_class: string | null;
            amount: number;
            description: string;
            vendor_label: string | null;
            note: string | null;
        }>;
        maintenance: Array<{
            id: number;
            equipment_name: string | null;
            amount_actual: number | null;
            description: string;
            vendor_label: string | null;
            note: string | null;
        }>;
        spareparts: Array<{
            id: number;
            equipment_name: string | null;
            part_name: string;
            quantity: number | null;
            amount_actual: number | null;
            vendor_label: string | null;
            note: string | null;
        }>;
    };
    history: {
        production: Array<{
            id: number;
            operation_date: string;
            production_grams: number;
            production_loss_grams: number;
            pricing_source: string;
            price_used: number;
            revenue: number;
            note: string | null;
        }>;
        equipment: Array<{
            id: number;
            operation_date: string;
            equipment_name: string | null;
            equipment_code: string | null;
            working_hours: number;
            downtime_hours: number;
            fuel_final: number;
            fuel_price: number;
            source_type: string | null;
            override_reason: string | null;
            note: string | null;
        }>;
        expenses: Array<{
            id: number;
            operation_date: string;
            category: string | null;
            pnl_class: string | null;
            amount: number;
            description: string;
            vendor_label: string | null;
            note: string | null;
        }>;
        maintenance: Array<{
            id: number;
            operation_date: string;
            equipment_name: string | null;
            amount_actual: number | null;
            description: string;
            vendor_label: string | null;
            note: string | null;
        }>;
        spareparts: Array<{
            id: number;
            operation_date: string;
            equipment_name: string | null;
            part_name: string;
            quantity: number | null;
            amount_actual: number | null;
            vendor_label: string | null;
            note: string | null;
        }>;
    };
    checkpoints: string[];
}>();

const filterForm = useForm({
    site_id: props.filters.site_id || '',
    operation_date: props.filters.operation_date || '',
    history_from: props.filters.history_from || '',
    history_to: props.filters.history_to || '',
    history_search: props.filters.history_search || '',
    history_equipment_id: props.filters.history_equipment_id || '',
    history_category_id: props.filters.history_category_id || '',
});

const productionForm = useForm({
    production_grams: props.records.production?.production_grams?.toString() ?? '',
    production_loss_grams: props.records.production?.production_loss_grams?.toString() ?? '0',
    gold_price_override: props.records.production?.gold_price_override?.toString() ?? '',
    note: props.records.production?.note ?? '',
});

const equipmentForm = useForm({
    equipment_header_id: props.equipments[0]?.id?.toString() ?? '',
    working_hours: '',
    downtime_hours: '0',
    liters_actual: '',
    price_override: '',
    override_reason: '',
    note: '',
});

const expenseForm = useForm({
    cost_category_id: props.costCategories[0]?.id?.toString() ?? '',
    amount: '',
    vendor_label: '',
    description: '',
    note: '',
});

const maintenanceForm = useForm({
    equipment_header_id: props.equipments[0]?.id?.toString() ?? '',
    amount_actual: '',
    vendor_label: '',
    description: '',
    note: '',
});

const sparepartForm = useForm({
    equipment_header_id: props.equipments[0]?.id?.toString() ?? '',
    part_name: '',
    quantity: '',
    amount_actual: '',
    vendor_label: '',
    note: '',
});

const selectedEquipment = computed(() =>
    props.equipments.find((equipment) => String(equipment.id) === equipmentForm.equipment_header_id) ?? null,
);
const selectedHistoryEquipment = computed(() =>
    props.equipments.find((equipment) => String(equipment.id) === filterForm.history_equipment_id) ?? null,
);
const selectedHistoryCategory = computed(() =>
    props.costCategories.find((category) => String(category.id) === filterForm.history_category_id) ?? null,
);
const defaultSectionKey = 'operations-production';
const activeSectionKey = ref(defaultSectionKey);

function containsText(values: Array<string | number | null | undefined>, search: string) {
    if (!search) {
        return true;
    }

    const needle = search.toLowerCase();

    return values.some((value) => String(value ?? '').toLowerCase().includes(needle));
}

const filteredProductionHistory = computed(() =>
    props.history.production.filter((item) =>
        containsText(
            [
                item.operation_date,
                item.production_grams,
                item.production_loss_grams,
                item.pricing_source,
                item.note,
            ],
            filterForm.history_search,
        ),
    ),
);

const filteredEquipmentHistory = computed(() =>
    props.history.equipment.filter((item) => {
        const equipmentMatches = !filterForm.history_equipment_id
            || item.equipment_code === selectedHistoryEquipment.value?.code;

        return equipmentMatches
            && containsText(
                [
                    item.operation_date,
                    item.equipment_name,
                    item.equipment_code,
                    item.working_hours,
                    item.downtime_hours,
                    item.fuel_final,
                    item.override_reason,
                    item.note,
                ],
                filterForm.history_search,
            );
    }),
);

const filteredExpenseHistory = computed(() =>
    props.history.expenses.filter((item) => {
        const categoryMatches = !filterForm.history_category_id
            || item.category === selectedHistoryCategory.value?.name;

        return categoryMatches
            && containsText(
                [
                    item.operation_date,
                    item.category,
                    item.pnl_class,
                    item.description,
                    item.vendor_label,
                    item.note,
                    item.amount,
                ],
                filterForm.history_search,
            );
    }),
);

const filteredMaintenanceHistory = computed(() =>
    props.history.maintenance.filter((item) => {
        const equipmentMatches = !filterForm.history_equipment_id
            || item.equipment_name === selectedHistoryEquipment.value?.name;

        return equipmentMatches
            && containsText(
                [
                    item.operation_date,
                    item.equipment_name,
                    item.description,
                    item.vendor_label,
                    item.note,
                    item.amount_actual,
                ],
                filterForm.history_search,
            );
    }),
);

const filteredSparepartHistory = computed(() =>
    props.history.spareparts.filter((item) => {
        const equipmentMatches = !filterForm.history_equipment_id
            || item.equipment_name === selectedHistoryEquipment.value?.name;

        return equipmentMatches
            && containsText(
                [
                    item.operation_date,
                    item.equipment_name,
                    item.part_name,
                    item.vendor_label,
                    item.note,
                    item.quantity,
                    item.amount_actual,
                ],
                filterForm.history_search,
            );
    }),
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
    router.get(route('admin.operations.index'), filterForm.data(), {
        preserveScroll: true,
        replace: true,
    });
}

function resetHistoryFilters() {
    filterForm.history_search = '';
    filterForm.history_from = props.filters.history_from || '';
    filterForm.history_to = props.filters.history_to || '';
    filterForm.history_equipment_id = '';
    filterForm.history_category_id = '';
}

function contextPayload<T extends Record<string, unknown>>(payload: T) {
    return {
        ...payload,
        site_id: filterForm.site_id,
        operation_date: filterForm.operation_date,
    };
}

function submitProduction() {
    productionForm.transform((data) => contextPayload(data)).post(route('admin.operations.production.store'), {
        preserveScroll: true,
    });
}

function submitEquipment() {
    equipmentForm.transform((data) => contextPayload(data)).post(route('admin.operations.equipment.store'), {
        preserveScroll: true,
        onSuccess: () => {
            equipmentForm.reset('working_hours', 'downtime_hours', 'liters_actual', 'price_override', 'override_reason', 'note');
            equipmentForm.downtime_hours = '0';
        },
    });
}

function submitExpense() {
    expenseForm.transform((data) => contextPayload(data)).post(route('admin.operations.expenses.store'), {
        preserveScroll: true,
        onSuccess: () => expenseForm.reset('amount', 'vendor_label', 'description', 'note'),
    });
}

function submitMaintenance() {
    maintenanceForm.transform((data) => contextPayload(data)).post(route('admin.operations.maintenance.store'), {
        preserveScroll: true,
        onSuccess: () => maintenanceForm.reset('amount_actual', 'vendor_label', 'description', 'note'),
    });
}

function submitSparepart() {
    sparepartForm.transform((data) => contextPayload(data)).post(route('admin.operations.spareparts.store'), {
        preserveScroll: true,
        onSuccess: () => sparepartForm.reset('part_name', 'quantity', 'amount_actual', 'vendor_label', 'note'),
    });
}

function destroyRecord(resource: string, id: number) {
    if (!window.confirm('Hapus data ini?')) {
        return;
    }

    router.delete(route('admin.operations.destroy', [resource, id]), {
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

function formatNumber(value: number, digits = 2) {
    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: digits,
    }).format(value);
}

function formatDate(value: string) {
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

    return 'bg-sky-500/15 text-sky-100';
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
    <Head title="Operasional Harian" />

    <AuthenticatedLayout
        title="Operasional Harian"
        description="Input harian dibuat sesingkat mungkin. Admin cukup memilih site dan tanggal, lalu mengisi produksi, alat & BBM, biaya, maintenance, dan sparepart aktual yang benar-benar terjadi."
    >
        <section class="space-y-8">
            <div class="panel">
                <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
                    <div class="section-heading">
                        <span class="eyebrow">Filter Operasional</span>
                        <h2 class="text-2xl font-semibold text-white">Pilih site dan tanggal kerja</h2>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 xl:min-w-[520px]">
                        <label class="space-y-2">
                            <span class="text-xs uppercase tracking-[0.2em] text-sand-200/55">Site</span>
                            <select
                                v-model="filterForm.site_id"
                                class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-sm text-white focus:border-amber-300/40 focus:outline-none"
                            >
                                <option v-for="site in sites" :key="site.id" :value="String(site.id)">
                                    {{ site.code }} - {{ site.name }}
                                </option>
                            </select>
                        </label>

                        <label class="space-y-2">
                            <span class="text-xs uppercase tracking-[0.2em] text-sand-200/55">Tanggal Operasional</span>
                            <input
                                v-model="filterForm.operation_date"
                                type="date"
                                class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-sm text-white focus:border-amber-300/40 focus:outline-none"
                            />
                        </label>

                    </div>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-3">
                    <button class="chip-link" type="button" @click="applyFilters">Buka Hari Kerja</button>
                    <div v-if="context.period" class="inline-flex items-center gap-3 rounded-full border border-white/10 bg-white/5 px-4 py-3 text-sm text-sand-100">
                        <span>{{ context.period.name }}</span>
                        <span class="rounded-full px-3 py-1 text-xs uppercase tracking-[0.18em]" :class="statusTone(context.period.status)">
                            {{ context.period.status }}
                        </span>
                    </div>
                </div>
            </div>

            <div v-if="!context.period" class="rounded-[26px] border border-red-300/20 bg-red-400/10 p-5 text-sm leading-7 text-red-100">
                Tanggal yang dipilih belum masuk ke accounting period mana pun. Lengkapi dulu master period di Master Data sebelum menginput operasional harian.
            </div>

            <div class="space-y-6">
                <CollapsibleSection
                    v-if="showSection('operations-production')"
                    section-key="operations-production"
                    eyebrow="Produksi Harian"
                    title="Input produksi emas"
                    description="Satu blok khusus untuk mencatat gram produksi dan override harga emas bila memang berbeda dari harga acuan."
                    :default-open="true"
                >
                    <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                        <div class="grid gap-4 md:grid-cols-2">
                            <label class="space-y-2">
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Produksi (gram)</span>
                                <input v-model="productionForm.production_grams" type="number" min="0" step="0.0001" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                            </label>
                            <label class="space-y-2">
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Loss Produksi (gram)</span>
                                <input v-model="productionForm.production_loss_grams" type="number" min="0" step="0.0001" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                            </label>
                            <label class="space-y-2">
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Harga Emas Override (opsional)</span>
                                <input v-model="productionForm.gold_price_override" type="number" min="0" step="0.01" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                            </label>
                            <label class="space-y-2 md:col-span-2">
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Catatan</span>
                                <textarea v-model="productionForm.note" rows="3" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                            </label>
                        </div>
                        <div class="mt-5 flex items-center justify-between gap-3">
                            <button type="button" class="chip-link" @click="submitProduction">Simpan Produksi</button>
                        </div>
                    </div>

                    <HistoryFilterCard
                        title="Riwayat Produksi"
                        description="Riwayat produksi mengikuti filter tanggal dan search. Default-nya selalu 1 bulan terakhir."
                        :search="filterForm.history_search"
                        :from="filterForm.history_from"
                        :to="filterForm.history_to"
                        search-placeholder="Cari tanggal, gram, loss, catatan..."
                        @update:search="filterForm.history_search = $event"
                        @update:from="filterForm.history_from = $event"
                        @update:to="filterForm.history_to = $event"
                        @reset="resetHistoryFilters"
                    />

                    <div class="grid gap-4 xl:grid-cols-3">
                        <div v-if="filteredProductionHistory.length === 0" class="feature-line xl:col-span-3">
                            Belum ada riwayat produksi pada rentang tanggal ini.
                        </div>

                        <div
                            v-for="item in filteredProductionHistory"
                            :key="item.id"
                            class="rounded-[24px] border border-white/10 bg-black/10 p-5"
                        >
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <div class="eyebrow">{{ formatDate(item.operation_date) }}</div>
                                    <h3 class="mt-2 text-lg font-semibold text-white">{{ formatNumber(item.production_grams, 4) }} gram</h3>
                                </div>
                                <button
                                    type="button"
                                    class="rounded-full border border-red-300/25 px-3 py-2 text-[11px] uppercase tracking-[0.18em] text-red-100"
                                    @click="destroyRecord('production', item.id)"
                                >
                                    Delete
                                </button>
                            </div>
                            <div class="mt-4 space-y-2 text-sm text-sand-200/70">
                                <div>Loss: {{ formatNumber(item.production_loss_grams, 4) }} gram</div>
                                <div>Harga: {{ formatCurrency(item.price_used) }}</div>
                                <div>Revenue: {{ formatCurrency(item.revenue) }}</div>
                                <div>Sumber: {{ item.pricing_source }}</div>
                            </div>
                        </div>
                    </div>
                </CollapsibleSection>

                <CollapsibleSection
                    v-if="showSection('operations-equipment')"
                    section-key="operations-equipment"
                    eyebrow="Alat & BBM"
                    title="Jam kerja dan konsumsi BBM"
                    description="Form ini khusus untuk satu fungsi: mencatat jam kerja alat, downtime, dan override BBM bila diperlukan."
                >
                    <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                        <div class="grid gap-4">
                            <label class="space-y-2">
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Unit Alat</span>
                                <select v-model="equipmentForm.equipment_header_id" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                                    <option v-for="equipment in equipments" :key="equipment.id" :value="String(equipment.id)">
                                        {{ equipment.code }} - {{ equipment.name }}
                                    </option>
                                </select>
                            </label>

                            <div v-if="selectedEquipment" class="rounded-[24px] border border-white/10 bg-black/10 p-4 text-sm text-sand-200/70">
                                <div>{{ selectedEquipment.category }}</div>
                                <div class="mt-2">Standar BBM {{ formatNumber(selectedEquipment.fuel_liters_per_hour) }} L/jam</div>
                                <div>Jam standar {{ formatNumber(selectedEquipment.standard_hours_per_day) }} jam/hari</div>
                            </div>

                            <div class="grid gap-4 md:grid-cols-2">
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Jam Kerja</span>
                                    <input v-model="equipmentForm.working_hours" type="number" min="0" step="0.01" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Downtime</span>
                                    <input v-model="equipmentForm.downtime_hours" type="number" min="0" step="0.01" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                            </div>

                            <div class="grid gap-4 md:grid-cols-2">
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">BBM Aktual (opsional)</span>
                                    <input v-model="equipmentForm.liters_actual" type="number" min="0" step="0.01" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Harga BBM Override (opsional)</span>
                                    <input v-model="equipmentForm.price_override" type="number" min="0" step="0.01" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                            </div>
                            <label class="space-y-2">
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Alasan Override</span>
                                <input v-model="equipmentForm.override_reason" type="text" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                            </label>
                        </div>
                        <div class="mt-5 flex justify-end">
                            <button type="button" class="chip-link" @click="submitEquipment">Simpan Alat & BBM</button>
                        </div>
                    </div>

                    <HistoryFilterCard
                        title="Riwayat Alat & BBM"
                        description="Gunakan search, tanggal, dan filter unit untuk menelusuri pemakaian alat 1 bulan terakhir."
                        :search="filterForm.history_search"
                        :from="filterForm.history_from"
                        :to="filterForm.history_to"
                        search-placeholder="Cari unit, jam kerja, downtime, override..."
                        @update:search="filterForm.history_search = $event"
                        @update:from="filterForm.history_from = $event"
                        @update:to="filterForm.history_to = $event"
                        @reset="resetHistoryFilters"
                    >
                        <label class="space-y-2">
                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Filter Unit</span>
                            <select
                                v-model="filterForm.history_equipment_id"
                                class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-sm text-white focus:border-amber-300/40 focus:outline-none"
                            >
                                <option value="">Semua unit</option>
                                <option v-for="equipment in equipments" :key="equipment.id" :value="String(equipment.id)">
                                    {{ equipment.code }} - {{ equipment.name }}
                                </option>
                            </select>
                        </label>
                    </HistoryFilterCard>

                    <div class="grid gap-4 xl:grid-cols-3">
                        <div v-if="filteredEquipmentHistory.length === 0" class="feature-line xl:col-span-3">
                            Belum ada riwayat alat dan BBM pada rentang tanggal ini.
                        </div>

                        <div v-for="item in filteredEquipmentHistory" :key="item.id" class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <div class="eyebrow">{{ formatDate(item.operation_date) }}</div>
                                    <h3 class="mt-2 text-lg font-semibold text-white">{{ item.equipment_code }}</h3>
                                    <p class="mt-1 text-sm text-sand-200/70">{{ item.equipment_name }}</p>
                                </div>
                                <button
                                    type="button"
                                    class="rounded-full border border-red-300/25 px-3 py-2 text-[11px] uppercase tracking-[0.18em] text-red-100"
                                    @click="destroyRecord('equipment', item.id)"
                                >
                                    Delete
                                </button>
                            </div>
                            <div class="mt-4 space-y-2 text-sm text-sand-200/70">
                                <div>Jam kerja: {{ formatNumber(item.working_hours) }} jam</div>
                                <div>Downtime: {{ formatNumber(item.downtime_hours) }} jam</div>
                                <div>BBM: {{ formatNumber(item.fuel_final) }} L</div>
                                <div>Harga: {{ formatCurrency(item.fuel_price) }}</div>
                            </div>
                        </div>
                    </div>
                </CollapsibleSection>

                <CollapsibleSection
                    v-if="showSection('operations-expense')"
                    section-key="operations-expense"
                    eyebrow="Biaya Harian"
                    title="Pengeluaran aktual harian"
                    description="Input ini hanya untuk biaya yang benar-benar terjadi hari itu. Hasil turunannya tetap dihitung otomatis."
                >
                    <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                        <div class="grid gap-4 md:grid-cols-2">
                            <label class="space-y-2">
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Kategori Biaya</span>
                                <select v-model="expenseForm.cost_category_id" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                                    <option v-for="category in costCategories" :key="category.id" :value="String(category.id)">
                                        {{ category.name }} ({{ category.pnl_class }})
                                    </option>
                                </select>
                            </label>
                            <label class="space-y-2">
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Nilai (IDR)</span>
                                <input v-model="expenseForm.amount" type="number" min="0" step="0.01" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                            </label>
                            <label class="space-y-2">
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Vendor</span>
                                <input v-model="expenseForm.vendor_label" type="text" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                            </label>
                            <label class="space-y-2">
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Deskripsi</span>
                                <input v-model="expenseForm.description" type="text" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                            </label>
                            <label class="space-y-2 md:col-span-2">
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Catatan</span>
                                <textarea v-model="expenseForm.note" rows="3" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                            </label>
                        </div>
                        <div class="mt-5 flex justify-end">
                            <button type="button" class="chip-link" @click="submitExpense">Simpan Biaya</button>
                        </div>
                    </div>

                    <HistoryFilterCard
                        title="Riwayat Biaya"
                        description="Filter riwayat biaya dengan search, tanggal, dan kategori supaya review harian lebih cepat."
                        :search="filterForm.history_search"
                        :from="filterForm.history_from"
                        :to="filterForm.history_to"
                        search-placeholder="Cari kategori, vendor, deskripsi, catatan..."
                        @update:search="filterForm.history_search = $event"
                        @update:from="filterForm.history_from = $event"
                        @update:to="filterForm.history_to = $event"
                        @reset="resetHistoryFilters"
                    >
                        <label class="space-y-2">
                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Filter Kategori</span>
                            <select
                                v-model="filterForm.history_category_id"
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
                        <div v-if="filteredExpenseHistory.length === 0" class="feature-line xl:col-span-3">
                            Belum ada riwayat biaya pada rentang tanggal ini.
                        </div>

                        <div v-for="item in filteredExpenseHistory" :key="item.id" class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <div class="eyebrow">{{ formatDate(item.operation_date) }}</div>
                                    <h3 class="mt-2 text-lg font-semibold text-white">{{ item.category }}</h3>
                                    <p class="mt-1 text-sm text-sand-200/70">{{ item.description }}</p>
                                </div>
                                <button
                                    type="button"
                                    class="rounded-full border border-red-300/25 px-3 py-2 text-[11px] uppercase tracking-[0.18em] text-red-100"
                                    @click="destroyRecord('expense', item.id)"
                                >
                                    Delete
                                </button>
                            </div>
                            <div class="mt-4 space-y-2 text-sm text-sand-200/70">
                                <div>Kelas: {{ item.pnl_class }}</div>
                                <div>Nilai: {{ formatCurrency(item.amount) }}</div>
                                <div>Vendor: {{ item.vendor_label || 'Tanpa vendor' }}</div>
                            </div>
                        </div>
                    </div>
                </CollapsibleSection>

                <CollapsibleSection
                    v-if="showSection('operations-maintenance')"
                    section-key="operations-maintenance"
                    eyebrow="Maintenance Aktual"
                    title="Kejadian maintenance"
                    description="Gunakan blok ini hanya saat ada maintenance aktual yang memang terjadi di lapangan."
                >
                    <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                    <div class="grid gap-6 lg:grid-cols-2">
                        <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                            <div class="grid gap-4">
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Unit Alat</span>
                                    <select v-model="maintenanceForm.equipment_header_id" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                                        <option v-for="equipment in equipments" :key="equipment.id" :value="String(equipment.id)">
                                            {{ equipment.code }} - {{ equipment.name }}
                                        </option>
                                    </select>
                                </label>
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Biaya Aktual</span>
                                    <input v-model="maintenanceForm.amount_actual" type="number" min="0" step="0.01" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Vendor</span>
                                    <input v-model="maintenanceForm.vendor_label" type="text" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Deskripsi</span>
                                    <input v-model="maintenanceForm.description" type="text" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                            </div>
                            <div class="mt-4 flex justify-end">
                                <button type="button" class="chip-link" @click="submitMaintenance">Simpan Maintenance</button>
                            </div>
                        </div>

                        <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                            <div class="mb-5">
                                <div class="eyebrow">Sparepart Aktual</div>
                                <h3 class="mt-2 text-xl font-semibold text-white">Penggantian sparepart</h3>
                            </div>
                            <div class="grid gap-4">
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Unit Alat</span>
                                    <select v-model="sparepartForm.equipment_header_id" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                                        <option v-for="equipment in equipments" :key="equipment.id" :value="String(equipment.id)">
                                            {{ equipment.code }} - {{ equipment.name }}
                                        </option>
                                    </select>
                                </label>
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Nama Part</span>
                                    <input v-model="sparepartForm.part_name" type="text" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                                <div class="grid gap-4 md:grid-cols-2">
                                    <label class="space-y-2">
                                        <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Qty</span>
                                        <input v-model="sparepartForm.quantity" type="number" min="0" step="0.01" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                    </label>
                                    <label class="space-y-2">
                                        <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Nilai</span>
                                        <input v-model="sparepartForm.amount_actual" type="number" min="0" step="0.01" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                    </label>
                                </div>
                                <label class="space-y-2">
                                    <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Vendor</span>
                                    <input v-model="sparepartForm.vendor_label" type="text" class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none" />
                                </label>
                            </div>
                            <div class="mt-4 flex justify-end">
                                <button type="button" class="chip-link" @click="submitSparepart">Simpan Sparepart</button>
                            </div>
                        </div>
                    </div>
                    </div>

                    <HistoryFilterCard
                        title="Riwayat Maintenance & Sparepart"
                        description="Gunakan search, tanggal, dan unit untuk menelusuri pekerjaan maintenance dan sparepart 1 bulan terakhir."
                        :search="filterForm.history_search"
                        :from="filterForm.history_from"
                        :to="filterForm.history_to"
                        search-placeholder="Cari unit, part, vendor, deskripsi..."
                        @update:search="filterForm.history_search = $event"
                        @update:from="filterForm.history_from = $event"
                        @update:to="filterForm.history_to = $event"
                        @reset="resetHistoryFilters"
                    >
                        <label class="space-y-2">
                            <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Filter Unit</span>
                            <select
                                v-model="filterForm.history_equipment_id"
                                class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-sm text-white focus:border-amber-300/40 focus:outline-none"
                            >
                                <option value="">Semua unit</option>
                                <option v-for="equipment in equipments" :key="equipment.id" :value="String(equipment.id)">
                                    {{ equipment.code }} - {{ equipment.name }}
                                </option>
                            </select>
                        </label>
                    </HistoryFilterCard>

                    <div class="grid gap-4 xl:grid-cols-3">
                        <div v-if="filteredMaintenanceHistory.length === 0 && filteredSparepartHistory.length === 0" class="feature-line xl:col-span-3">
                            Belum ada riwayat maintenance atau sparepart pada rentang tanggal ini.
                        </div>

                        <div v-for="item in filteredMaintenanceHistory" :key="`maintenance-${item.id}`" class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <div class="eyebrow">{{ formatDate(item.operation_date) }}</div>
                                    <h3 class="mt-2 text-lg font-semibold text-white">{{ item.equipment_name }}</h3>
                                    <p class="mt-1 text-sm text-sand-200/70">{{ item.description }}</p>
                                </div>
                                <button
                                    type="button"
                                    class="rounded-full border border-red-300/25 px-3 py-2 text-[11px] uppercase tracking-[0.18em] text-red-100"
                                    @click="destroyRecord('maintenance', item.id)"
                                >
                                    Delete
                                </button>
                            </div>
                            <div class="mt-4 space-y-2 text-sm text-sand-200/70">
                                <div>Biaya: {{ formatCurrency(item.amount_actual ?? 0) }}</div>
                                <div>Vendor: {{ item.vendor_label || 'Tanpa vendor' }}</div>
                            </div>
                        </div>

                        <div v-for="item in filteredSparepartHistory" :key="`sparepart-${item.id}`" class="rounded-[24px] border border-white/10 bg-black/10 p-5">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <div class="eyebrow">{{ formatDate(item.operation_date) }}</div>
                                    <h3 class="mt-2 text-lg font-semibold text-white">{{ item.part_name }}</h3>
                                    <p class="mt-1 text-sm text-sand-200/70">{{ item.equipment_name }}</p>
                                </div>
                                <button
                                    type="button"
                                    class="rounded-full border border-red-300/25 px-3 py-2 text-[11px] uppercase tracking-[0.18em] text-red-100"
                                    @click="destroyRecord('sparepart', item.id)"
                                >
                                    Delete
                                </button>
                            </div>
                            <div class="mt-4 space-y-2 text-sm text-sand-200/70">
                                <div>Qty: {{ formatNumber(item.quantity ?? 0) }}</div>
                                <div>Biaya: {{ formatCurrency(item.amount_actual ?? 0) }}</div>
                                <div>Vendor: {{ item.vendor_label || 'Tanpa vendor' }}</div>
                            </div>
                        </div>
                    </div>
                </CollapsibleSection>

                <CollapsibleSection
                    v-if="showSection('operations-guardrails')"
                    section-key="operations-guardrails"
                    eyebrow="Prinsip Input"
                    title="Guardrail operasional"
                    description="Pengingat singkat supaya user hanya mengisi data sumber yang benar-benar berubah."
                >
                    <div class="space-y-3 text-sm leading-7 text-sand-200/76">
                        <p v-for="checkpoint in checkpoints" :key="checkpoint">{{ checkpoint }}</p>
                    </div>
                </CollapsibleSection>

                <CollapsibleSection
                    v-if="showSection('operations-summary')"
                    section-key="operations-summary"
                    eyebrow="Ringkasan Hari Ini"
                    title="Data yang sudah masuk"
                    description="Semua data harian yang tersimpan tetap terlihat rapi dalam satu blok review."
                >
                    <div class="grid gap-6 xl:grid-cols-2">
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-white">Alat & BBM</h3>
                            <div v-if="records.equipment_usages.length === 0" class="feature-line">Belum ada data alat untuk tanggal ini.</div>
                            <div v-for="usage in records.equipment_usages" :key="usage.id" class="feature-line justify-between gap-6">
                                <div>
                                    <div class="font-semibold text-white">{{ usage.equipment_code }} - {{ usage.equipment_name }}</div>
                                    <div class="mt-1 text-sand-200/70">
                                        {{ formatNumber(usage.working_hours) }} jam kerja, downtime {{ formatNumber(usage.downtime_hours) }} jam
                                    </div>
                                    <div class="mt-1 text-sand-200/60">
                                        BBM final {{ formatNumber(usage.fuel_final ?? 0) }} L @ {{ formatCurrency(usage.fuel_price ?? 0) }}
                                    </div>
                                </div>
                                <button type="button" class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100" @click="destroyRecord('equipment', usage.id)">
                                    Delete
                                </button>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-white">Biaya Harian</h3>
                            <div v-if="records.expenses.length === 0" class="feature-line">Belum ada biaya harian untuk tanggal ini.</div>
                            <div v-for="expense in records.expenses" :key="expense.id" class="feature-line justify-between gap-6">
                                <div>
                                    <div class="font-semibold text-white">{{ expense.category }}</div>
                                    <div class="mt-1 text-sand-200/70">{{ expense.description }}</div>
                                    <div class="mt-1 text-sand-200/60">{{ formatCurrency(expense.amount) }} · {{ expense.vendor_label || 'Tanpa vendor' }}</div>
                                </div>
                                <button type="button" class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100" @click="destroyRecord('expense', expense.id)">
                                    Delete
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-6 xl:grid-cols-2">
                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-white">Maintenance Aktual</h3>
                            <div v-if="records.maintenance.length === 0" class="feature-line">Belum ada maintenance aktual.</div>
                            <div v-for="item in records.maintenance" :key="item.id" class="feature-line justify-between gap-6">
                                <div>
                                    <div class="font-semibold text-white">{{ item.equipment_name }}</div>
                                    <div class="mt-1 text-sand-200/70">{{ item.description }}</div>
                                    <div class="mt-1 text-sand-200/60">{{ formatCurrency(item.amount_actual ?? 0) }}</div>
                                </div>
                                <button type="button" class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100" @click="destroyRecord('maintenance', item.id)">
                                    Delete
                                </button>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <h3 class="text-lg font-semibold text-white">Sparepart Aktual</h3>
                            <div v-if="records.spareparts.length === 0" class="feature-line">Belum ada sparepart aktual.</div>
                            <div v-for="item in records.spareparts" :key="item.id" class="feature-line justify-between gap-6">
                                <div>
                                    <div class="font-semibold text-white">{{ item.part_name }} · {{ item.equipment_name }}</div>
                                    <div class="mt-1 text-sand-200/70">Qty {{ formatNumber(item.quantity ?? 0) }}</div>
                                    <div class="mt-1 text-sand-200/60">{{ formatCurrency(item.amount_actual ?? 0) }}</div>
                                </div>
                                <button type="button" class="rounded-full border border-red-300/25 px-4 py-2 text-xs uppercase tracking-[0.18em] text-red-100" @click="destroyRecord('sparepart', item.id)">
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
