<script setup lang="ts">
import CollapsibleSection from '@/Components/CollapsibleSection.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue';

type SelectOption = {
    id?: number;
    name?: string;
    value?: string;
    label?: string;
};

const props = defineProps<{
    summary: {
        companies: number;
        sites: number;
        open_periods: number;
        active_equipments: number;
    };
    companies: Array<{
        id: number;
        code: string;
        name: string;
        legal_name: string | null;
        is_active: boolean;
        sites_count: number;
    }>;
    sites: Array<{
        id: number;
        company_id: number;
        code: string;
        name: string;
        location: string | null;
        timezone: string;
        is_active: boolean;
        company?: {
            id: number;
            name: string;
        } | null;
    }>;
    periods: Array<{
        id: number;
        name: string;
        period_year: number;
        period_month: number;
        start_date: string;
        end_date: string;
        status: string;
        site?: {
            id: number;
            name: string;
        } | null;
    }>;
    referencePrices: Array<{
        id: number;
        code: string;
        name: string;
        price_type: string;
        unit: string;
        notes?: string | null;
        is_active: boolean;
        site?: {
            id: number;
            name: string;
        } | null;
        current_version?: {
            id: number;
            price: string;
            effective_from: string;
        } | null;
    }>;
    positions: Array<{
        id: number;
        code: string;
        name: string;
        job_type: string | null;
        labor_class: string;
        is_active: boolean;
        current_salary_version?: {
            id: number;
            default_headcount: number;
            basic_salary: string;
            allowance: string;
            effective_from: string;
        } | null;
    }>;
    equipments: Array<{
        id: number;
        code: string;
        name: string;
        equipment_type: string;
        category: string;
        capacity: string | null;
        ownership_status: string;
        is_active: boolean;
        site?: {
            id: number;
            name: string;
        } | null;
        current_profile_version?: {
            id: number;
            fuel_liters_per_hour: string;
            standard_hours_per_day: string;
            maintenance_standard_amount: string;
            maintenance_standard_basis: string;
            sparepart_standard_amount: string;
            sparepart_standard_basis: string;
            effective_from: string;
        } | null;
    }>;
    costCategories: Array<{
        id: number;
        code: string;
        name: string;
        group_name: string;
        pnl_class: string;
        cashflow_class: string;
        approval_level: string | null;
        note?: string | null;
        is_active: boolean;
    }>;
    bonusSchemes: Array<{
        id: number;
        code: string;
        name: string;
        basis_type: string;
        is_active: boolean;
        current_version?: {
            id: number;
            default_percentage: string;
            minimum_target: string;
            effective_from: string;
            distribution: string[] | null;
        } | null;
    }>;
    targets: Array<{
        id: number;
        code: string;
        name: string;
        metric_key: string;
        is_active: boolean;
        site?: {
            id: number;
            name: string;
        } | null;
        current_version?: {
            id: number;
            target_value: string;
            target_band: string;
            effective_from: string;
        } | null;
    }>;
    options: {
        companies: SelectOption[];
        sites: SelectOption[];
        period_statuses: string[];
        price_types: string[];
        labor_classes: string[];
        pnl_classes: string[];
        cashflow_classes: string[];
        bonus_basis_types: string[];
        target_bands: string[];
        target_metrics: string[];
    };
}>();

const companyForm = reactive({
    code: '',
    name: '',
    legal_name: '',
    is_active: true,
});

const siteForm = reactive({
    company_id: props.options.companies[0]?.id ?? '',
    code: '',
    name: '',
    location: '',
    timezone: 'Asia/Makassar',
    is_active: true,
});

const periodForm = reactive({
    site_id: props.options.sites[0]?.id ?? '',
    name: '',
    period_year: new Date().getFullYear(),
    period_month: new Date().getMonth() + 1,
    start_date: '',
    end_date: '',
    status: 'draft',
});

const referencePriceForm = reactive({
    site_id: '',
    code: '',
    name: '',
    price_type: props.options.price_types[0] ?? 'gold_bijian',
    unit: 'IDR',
    notes: '',
    price: 0,
    effective_from: '',
    change_reason: '',
});

const positionForm = reactive({
    code: '',
    name: '',
    job_type: '',
    labor_class: props.options.labor_classes[0] ?? 'direct',
    default_headcount: 1,
    basic_salary: 0,
    allowance: 0,
    effective_from: '',
    change_reason: '',
});

const equipmentForm = reactive({
    site_id: '',
    code: '',
    name: '',
    equipment_type: '',
    category: '',
    capacity: '',
    ownership_status: 'owned',
    fuel_liters_per_hour: 0,
    standard_hours_per_day: 8,
    maintenance_standard_amount: 0,
    maintenance_standard_basis: 'per_day',
    sparepart_standard_amount: 0,
    sparepart_standard_basis: 'per_day',
    effective_from: '',
    change_reason: '',
});

const costCategoryForm = reactive({
    code: '',
    name: '',
    group_name: '',
    pnl_class: props.options.pnl_classes[0] ?? 'cogs',
    cashflow_class: props.options.cashflow_classes[0] ?? 'operating',
    approval_level: '',
    note: '',
    is_active: true,
});

const bonusForm = reactive({
    code: '',
    name: '',
    basis_type: props.options.bonus_basis_types[0] ?? 'gram',
    default_percentage: 0,
    minimum_target: 0,
    distribution: '',
    effective_from: '',
    change_reason: '',
});

const targetForm = reactive({
    site_id: '',
    code: '',
    name: '',
    metric_key: props.options.target_metrics[0] ?? 'production_minimum',
    target_value: 0,
    target_band: props.options.target_bands[0] ?? 'minimum',
    effective_from: '',
    change_reason: '',
});

function defaultCompanyPayload() {
    return {
        code: '',
        name: '',
        legal_name: '',
        is_active: true,
    };
}

function defaultSitePayload() {
    return {
        company_id: props.options.companies[0]?.id ?? '',
        code: '',
        name: '',
        location: '',
        timezone: 'Asia/Makassar',
        is_active: true,
    };
}

function defaultPeriodPayload() {
    return {
        site_id: props.options.sites[0]?.id ?? '',
        name: '',
        period_year: new Date().getFullYear(),
        period_month: new Date().getMonth() + 1,
        start_date: '',
        end_date: '',
        status: 'draft',
    };
}

function defaultReferencePricePayload() {
    return {
        site_id: '',
        code: '',
        name: '',
        price_type: props.options.price_types[0] ?? 'gold_bijian',
        unit: 'IDR',
        notes: '',
        price: 0,
        effective_from: '',
        change_reason: '',
    };
}

function defaultPositionPayload() {
    return {
        code: '',
        name: '',
        job_type: '',
        labor_class: props.options.labor_classes[0] ?? 'direct',
        default_headcount: 1,
        basic_salary: 0,
        allowance: 0,
        effective_from: '',
        change_reason: '',
    };
}

function defaultEquipmentPayload() {
    return {
        site_id: '',
        code: '',
        name: '',
        equipment_type: '',
        category: '',
        capacity: '',
        ownership_status: 'owned',
        fuel_liters_per_hour: 0,
        standard_hours_per_day: 8,
        maintenance_standard_amount: 0,
        maintenance_standard_basis: 'per_day',
        sparepart_standard_amount: 0,
        sparepart_standard_basis: 'per_day',
        effective_from: '',
        change_reason: '',
    };
}

function defaultCostCategoryPayload() {
    return {
        code: '',
        name: '',
        group_name: '',
        pnl_class: props.options.pnl_classes[0] ?? 'cogs',
        cashflow_class: props.options.cashflow_classes[0] ?? 'operating',
        approval_level: '',
        note: '',
        is_active: true,
    };
}

function defaultBonusPayload() {
    return {
        code: '',
        name: '',
        basis_type: props.options.bonus_basis_types[0] ?? 'gram',
        default_percentage: 0,
        minimum_target: 0,
        distribution: '',
        effective_from: '',
        change_reason: '',
    };
}

function defaultTargetPayload() {
    return {
        site_id: '',
        code: '',
        name: '',
        metric_key: props.options.target_metrics[0] ?? 'production_minimum',
        target_value: 0,
        target_band: props.options.target_bands[0] ?? 'minimum',
        effective_from: '',
        change_reason: '',
    };
}

const defaultSectionKey = 'foundation-company-site';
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

function focusSection(sectionKey: string) {
    activeSectionKey.value = sectionKey;

    if (typeof window !== 'undefined') {
        window.location.hash = sectionKey;
        window.setTimeout(() => {
            document.getElementById(sectionKey)?.scrollIntoView({
                behavior: 'smooth',
                block: 'start',
            });
        }, 50);
    }
}

function submit(routeName: string, payload: any) {
    router.post(route(routeName), payload, {
        preserveScroll: true,
    });
}

function destroyMaster(resource: string, id: number, label: string) {
    if (typeof window !== 'undefined' && !window.confirm(`Hapus ${label} ini dari master data?`)) {
        return;
    }

    router.delete(route('admin.foundation.destroy', { resource, record: id }), {
        preserveScroll: true,
    });
}

function toDateInput(value: string | null | undefined) {
    if (!value) {
        return '';
    }

    return value.slice(0, 10);
}

function formatCurrency(value: string | number | null | undefined) {
    if (value === null || value === undefined || value === '') {
        return '-';
    }

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value));
}

function formatNumber(value: string | number | null | undefined) {
    if (value === null || value === undefined || value === '') {
        return '-';
    }

    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(Number(value));
}

function formatDate(value: string | null | undefined) {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
    }).format(new Date(value));
}

function resetCompanyForm() {
    Object.assign(companyForm, defaultCompanyPayload());
}

function resetSiteForm() {
    Object.assign(siteForm, defaultSitePayload());
}

function resetPeriodForm() {
    Object.assign(periodForm, defaultPeriodPayload());
}

function resetReferencePriceForm() {
    Object.assign(referencePriceForm, defaultReferencePricePayload());
}

function resetPositionForm() {
    Object.assign(positionForm, defaultPositionPayload());
}

function resetEquipmentForm() {
    Object.assign(equipmentForm, defaultEquipmentPayload());
}

function resetCostCategoryForm() {
    Object.assign(costCategoryForm, defaultCostCategoryPayload());
}

function resetBonusForm() {
    Object.assign(bonusForm, defaultBonusPayload());
}

function resetTargetForm() {
    Object.assign(targetForm, defaultTargetPayload());
}

function editCompany(company: (typeof props.companies)[number]) {
    Object.assign(companyForm, {
        code: company.code,
        name: company.name,
        legal_name: company.legal_name ?? '',
        is_active: company.is_active,
    });

    focusSection('foundation-company-site');
}

function editSite(site: (typeof props.sites)[number]) {
    Object.assign(siteForm, {
        company_id: site.company_id,
        code: site.code,
        name: site.name,
        location: site.location ?? '',
        timezone: site.timezone,
        is_active: site.is_active,
    });

    focusSection('foundation-company-site');
}

function editPeriod(period: (typeof props.periods)[number]) {
    Object.assign(periodForm, {
        site_id: period.site?.id ?? '',
        name: period.name,
        period_year: period.period_year,
        period_month: period.period_month,
        start_date: toDateInput(period.start_date),
        end_date: toDateInput(period.end_date),
        status: period.status,
    });

    focusSection('foundation-period');
}

function editReferencePrice(price: (typeof props.referencePrices)[number]) {
    Object.assign(referencePriceForm, {
        site_id: price.site?.id ?? '',
        code: price.code,
        name: price.name,
        price_type: price.price_type,
        unit: price.unit,
        notes: price.notes ?? '',
        price: Number(price.current_version?.price ?? 0),
        effective_from: toDateInput(price.current_version?.effective_from),
        change_reason: '',
    });

    focusSection('foundation-reference-prices');
}

function editPosition(position: (typeof props.positions)[number]) {
    Object.assign(positionForm, {
        code: position.code,
        name: position.name,
        job_type: position.job_type ?? '',
        labor_class: position.labor_class,
        default_headcount: position.current_salary_version?.default_headcount ?? 1,
        basic_salary: Number(position.current_salary_version?.basic_salary ?? 0),
        allowance: Number(position.current_salary_version?.allowance ?? 0),
        effective_from: toDateInput(position.current_salary_version?.effective_from),
        change_reason: '',
    });

    focusSection('foundation-positions');
}

function editEquipment(equipment: (typeof props.equipments)[number]) {
    Object.assign(equipmentForm, {
        site_id: equipment.site?.id ?? '',
        code: equipment.code,
        name: equipment.name,
        equipment_type: equipment.equipment_type,
        category: equipment.category,
        capacity: equipment.capacity ?? '',
        ownership_status: equipment.ownership_status,
        fuel_liters_per_hour: Number(equipment.current_profile_version?.fuel_liters_per_hour ?? 0),
        standard_hours_per_day: Number(equipment.current_profile_version?.standard_hours_per_day ?? 0),
        maintenance_standard_amount: Number(equipment.current_profile_version?.maintenance_standard_amount ?? 0),
        maintenance_standard_basis: equipment.current_profile_version?.maintenance_standard_basis ?? 'per_day',
        sparepart_standard_amount: Number(equipment.current_profile_version?.sparepart_standard_amount ?? 0),
        sparepart_standard_basis: equipment.current_profile_version?.sparepart_standard_basis ?? 'per_day',
        effective_from: toDateInput(equipment.current_profile_version?.effective_from),
        change_reason: '',
    });

    focusSection('foundation-equipment');
}

function editCostCategory(category: (typeof props.costCategories)[number]) {
    Object.assign(costCategoryForm, {
        code: category.code,
        name: category.name,
        group_name: category.group_name,
        pnl_class: category.pnl_class,
        cashflow_class: category.cashflow_class,
        approval_level: category.approval_level ?? '',
        note: category.note ?? '',
        is_active: category.is_active,
    });

    focusSection('foundation-costs');
}

function editBonusScheme(scheme: (typeof props.bonusSchemes)[number]) {
    Object.assign(bonusForm, {
        code: scheme.code,
        name: scheme.name,
        basis_type: scheme.basis_type,
        default_percentage: Number(scheme.current_version?.default_percentage ?? 0),
        minimum_target: Number(scheme.current_version?.minimum_target ?? 0),
        distribution: scheme.current_version?.distribution?.join(', ') ?? '',
        effective_from: toDateInput(scheme.current_version?.effective_from),
        change_reason: '',
    });

    focusSection('foundation-bonus');
}

function editTarget(target: (typeof props.targets)[number]) {
    Object.assign(targetForm, {
        site_id: target.site?.id ?? '',
        code: target.code,
        name: target.name,
        metric_key: target.metric_key,
        target_value: Number(target.current_version?.target_value ?? 0),
        target_band: target.current_version?.target_band ?? 'minimum',
        effective_from: toDateInput(target.current_version?.effective_from),
        change_reason: '',
    });

    focusSection('foundation-target');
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
    <Head title="Master Inti Perusahaan" />

    <AuthenticatedLayout
        title="Master Inti Perusahaan"
        description="Fondasi lintas fase untuk perusahaan nyata: company, site, period, harga acuan, jabatan-gaji, alat, biaya, bonus, dan target. Semua perubahan diarahkan ke struktur yang siap audit dan siap closing."
    >
        <section class="space-y-8">
            <CollapsibleSection
                v-if="showSection('foundation-company-site')"
                section-key="foundation-company-site"
                eyebrow="Company Setup"
                title="Perusahaan dan Site"
                description="Satu area untuk mengelola identitas perusahaan dan penempatan site. Form dan daftar dibuat jadi satu fungsi agar tidak terpecah ke banyak kartu."
                :default-open="true"
            >
                <div class="grid gap-6 xl:grid-cols-2">
                    <div class="rounded-[24px] border border-white/10 bg-black/10 p-4">
                        <h3 class="text-sm font-semibold text-white">Form Perusahaan</h3>
                        <div class="mt-4 space-y-3">
                            <input v-model="companyForm.code" type="text" placeholder="Kode perusahaan" class="foundation-input" />
                            <input v-model="companyForm.name" type="text" placeholder="Nama perusahaan" class="foundation-input" />
                            <input v-model="companyForm.legal_name" type="text" placeholder="Legal name" class="foundation-input" />
                            <label class="flex items-center gap-3 text-sm text-sand-100">
                                <input v-model="companyForm.is_active" type="checkbox" class="h-4 w-4 rounded border-white/20 bg-transparent" />
                                Aktif
                            </label>
                            <div class="flex flex-wrap gap-3">
                                <button class="foundation-button" @click="submit('admin.foundation.companies.store', companyForm)">Simpan Perusahaan</button>
                                <button type="button" class="foundation-secondary-button" @click="resetCompanyForm">Reset Form</button>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-[24px] border border-white/10 bg-black/10 p-4">
                        <h3 class="text-sm font-semibold text-white">Form Site</h3>
                        <div class="mt-4 space-y-3">
                            <select v-model="siteForm.company_id" class="foundation-input">
                                <option disabled value="">Pilih perusahaan</option>
                                <option v-for="company in options.companies" :key="company.id" :value="company.id">{{ company.name }}</option>
                            </select>
                            <input v-model="siteForm.code" type="text" placeholder="Kode site" class="foundation-input" />
                            <input v-model="siteForm.name" type="text" placeholder="Nama site" class="foundation-input" />
                            <input v-model="siteForm.location" type="text" placeholder="Lokasi" class="foundation-input" />
                            <input v-model="siteForm.timezone" type="text" placeholder="Timezone" class="foundation-input" />
                            <label class="flex items-center gap-3 text-sm text-sand-100">
                                <input v-model="siteForm.is_active" type="checkbox" class="h-4 w-4 rounded border-white/20 bg-transparent" />
                                Aktif
                            </label>
                            <div class="flex flex-wrap gap-3">
                                <button class="foundation-button" @click="submit('admin.foundation.sites.store', siteForm)">Simpan Site</button>
                                <button type="button" class="foundation-secondary-button" @click="resetSiteForm">Reset Form</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid gap-6 xl:grid-cols-2">
                    <div class="rounded-[24px] border border-white/10 bg-white/[0.03] p-4">
                        <div class="eyebrow">Daftar Perusahaan</div>
                        <div class="mt-4 grid gap-3">
                            <div v-for="company in companies" :key="company.id" class="rounded-[20px] border border-white/8 bg-white/[0.02] px-4 py-4">
                                <div class="flex items-center justify-between gap-4">
                                    <div>
                                        <div class="text-sm font-semibold text-white">{{ company.name }}</div>
                                        <div class="mt-1 text-xs text-sand-200/60">{{ company.code }} · {{ company.legal_name ?? 'Tanpa legal name' }}</div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-xs uppercase tracking-[0.2em] text-sand-200/55">{{ company.sites_count }} site</div>
                                        <div class="mt-3 flex justify-end gap-2">
                                            <button type="button" class="foundation-inline-button" @click="editCompany(company)">Edit</button>
                                            <button type="button" class="foundation-inline-danger-button" @click="destroyMaster('company', company.id, company.name)">Delete</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-[24px] border border-white/10 bg-white/[0.03] p-4">
                        <div class="eyebrow">Daftar Site</div>
                        <div class="mt-4 grid gap-3">
                            <div v-for="site in sites" :key="`site-${site.id}`" class="rounded-[20px] border border-white/8 bg-white/[0.02] px-4 py-4">
                                <div class="flex items-start justify-between gap-4">
                                    <div>
                                        <div class="font-semibold text-white">{{ site.name }}</div>
                                        <div class="mt-1 text-xs text-sand-200/60">{{ site.code }} · {{ site.company?.name ?? 'Tanpa company' }} · {{ site.location ?? 'Lokasi belum diisi' }}</div>
                                    </div>
                                    <div class="flex gap-2">
                                        <button type="button" class="foundation-inline-button" @click="editSite(site)">Edit</button>
                                        <button type="button" class="foundation-inline-danger-button" @click="destroyMaster('site', site.id, site.name)">Delete</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('foundation-period')"
                section-key="foundation-period"
                eyebrow="Period Control"
                title="Accounting Period"
                description="Kelola periode buku per site dalam satu area yang terpisah dari master lain."
            >
                <div class="rounded-[24px] border border-white/10 bg-black/10 p-4">
                    <div class="grid gap-3 md:grid-cols-2">
                        <select v-model="periodForm.site_id" class="foundation-input">
                            <option disabled value="">Pilih site</option>
                            <option v-for="site in options.sites" :key="site.id" :value="site.id">{{ site.name }}</option>
                        </select>
                        <input v-model="periodForm.name" type="text" placeholder="Nama period" class="foundation-input" />
                        <input v-model.number="periodForm.period_year" type="number" placeholder="Tahun" class="foundation-input" />
                        <input v-model.number="periodForm.period_month" type="number" min="1" max="12" placeholder="Bulan" class="foundation-input" />
                        <input v-model="periodForm.start_date" type="date" class="foundation-input" />
                        <input v-model="periodForm.end_date" type="date" class="foundation-input" />
                        <select v-model="periodForm.status" class="foundation-input md:col-span-2">
                            <option v-for="status in options.period_statuses" :key="status" :value="status">{{ status }}</option>
                        </select>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <button class="foundation-button" @click="submit('admin.foundation.periods.store', periodForm)">Simpan Period</button>
                        <button type="button" class="foundation-secondary-button" @click="resetPeriodForm">Reset Form</button>
                    </div>
                </div>

                <div class="overflow-hidden rounded-[24px] border border-white/10">
                    <table class="min-w-full text-left text-sm text-sand-100">
                        <thead class="bg-white/5 text-xs uppercase tracking-[0.2em] text-sand-200/55">
                            <tr>
                                <th class="px-4 py-3 font-medium">Site</th>
                                <th class="px-4 py-3 font-medium">Periode</th>
                                <th class="px-4 py-3 font-medium">Tanggal</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="period in periods" :key="period.id" class="border-t border-white/8">
                                <td class="px-4 py-3">{{ period.site?.name ?? '-' }}</td>
                                <td class="px-4 py-3">{{ period.name }} ({{ period.period_month }}/{{ period.period_year }})</td>
                                <td class="px-4 py-3">{{ formatDate(period.start_date) }} - {{ formatDate(period.end_date) }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full border border-white/10 px-3 py-1 text-xs uppercase tracking-[0.18em] text-sand-100">{{ period.status }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <button type="button" class="foundation-inline-button" @click="editPeriod(period)">Edit</button>
                                        <button type="button" class="foundation-inline-danger-button" @click="destroyMaster('period', period.id, period.name)">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('foundation-reference-prices')"
                section-key="foundation-reference-prices"
                eyebrow="Reference Prices"
                title="Harga Acuan"
                description="Simpan harga acuan per site atau global dalam satu blok kerja yang bisa dibuka saat dibutuhkan."
            >
                <div class="rounded-[24px] border border-white/10 bg-black/10 p-4">
                    <div class="grid gap-3 md:grid-cols-2">
                        <select v-model="referencePriceForm.site_id" class="foundation-input">
                            <option value="">Global / semua site</option>
                            <option v-for="site in options.sites" :key="site.id" :value="site.id">{{ site.name }}</option>
                        </select>
                        <input v-model="referencePriceForm.code" type="text" placeholder="Kode harga" class="foundation-input" />
                        <input v-model="referencePriceForm.name" type="text" placeholder="Nama harga acuan" class="foundation-input" />
                        <select v-model="referencePriceForm.price_type" class="foundation-input">
                            <option v-for="type in options.price_types" :key="type" :value="type">{{ type }}</option>
                        </select>
                        <input v-model="referencePriceForm.unit" type="text" placeholder="Unit" class="foundation-input" />
                        <input v-model.number="referencePriceForm.price" type="number" min="0" placeholder="Harga" class="foundation-input" />
                        <input v-model="referencePriceForm.effective_from" type="date" class="foundation-input" />
                        <input v-model="referencePriceForm.change_reason" type="text" placeholder="Alasan perubahan" class="foundation-input" />
                        <textarea v-model="referencePriceForm.notes" rows="3" placeholder="Catatan" class="foundation-input md:col-span-2" />
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <button class="foundation-button" @click="submit('admin.foundation.reference-prices.store', referencePriceForm)">Simpan Harga Acuan</button>
                        <button type="button" class="foundation-secondary-button" @click="resetReferencePriceForm">Reset Form</button>
                    </div>
                </div>
                <div class="grid gap-3">
                    <div v-for="price in referencePrices" :key="price.id" class="rounded-[24px] border border-white/10 bg-white/[0.03] px-4 py-4 text-sm text-sand-100">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <div class="font-semibold text-white">{{ price.name }}</div>
                                <div class="mt-1 text-xs text-sand-200/60">{{ price.code }} · {{ price.price_type }} · {{ price.site?.name ?? 'Global' }}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-semibold text-white">{{ formatCurrency(price.current_version?.price) }}</div>
                                <div class="mt-1 text-xs text-sand-200/60">Efektif {{ formatDate(price.current_version?.effective_from) }}</div>
                                <div class="mt-3 flex justify-end gap-2">
                                    <button type="button" class="foundation-inline-button" @click="editReferencePrice(price)">Edit</button>
                                    <button type="button" class="foundation-inline-danger-button" @click="destroyMaster('reference-price', price.id, price.name)">Delete</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('foundation-positions')"
                section-key="foundation-positions"
                eyebrow="Position & Payroll"
                title="Jabatan dan Gaji"
                description="Master jabatan dan payroll default tetap ada dalam satu fungsi, tanpa bercampur dengan alat atau target."
            >
                <div class="rounded-[24px] border border-white/10 bg-black/10 p-4">
                    <div class="grid gap-3 md:grid-cols-2">
                        <input v-model="positionForm.code" type="text" placeholder="Kode jabatan" class="foundation-input" />
                        <input v-model="positionForm.name" type="text" placeholder="Nama jabatan" class="foundation-input" />
                        <input v-model="positionForm.job_type" type="text" placeholder="Tipe jabatan" class="foundation-input" />
                        <select v-model="positionForm.labor_class" class="foundation-input">
                            <option v-for="type in options.labor_classes" :key="type" :value="type">{{ type }}</option>
                        </select>
                        <input v-model.number="positionForm.default_headcount" type="number" min="1" placeholder="Default personel" class="foundation-input" />
                        <input v-model.number="positionForm.basic_salary" type="number" min="0" placeholder="Gaji pokok" class="foundation-input" />
                        <input v-model.number="positionForm.allowance" type="number" min="0" placeholder="Tunjangan" class="foundation-input" />
                        <input v-model="positionForm.effective_from" type="date" class="foundation-input" />
                        <input v-model="positionForm.change_reason" type="text" placeholder="Alasan perubahan" class="foundation-input md:col-span-2" />
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <button class="foundation-button" @click="submit('admin.foundation.positions.store', positionForm)">Simpan Jabatan</button>
                        <button type="button" class="foundation-secondary-button" @click="resetPositionForm">Reset Form</button>
                    </div>
                </div>
                <div class="grid gap-3">
                    <div v-for="position in positions" :key="position.id" class="rounded-[24px] border border-white/10 bg-white/[0.03] px-4 py-4 text-sm text-sand-100">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <div class="font-semibold text-white">{{ position.name }}</div>
                                <div class="mt-1 text-xs text-sand-200/60">{{ position.code }} · {{ position.labor_class }} · {{ position.job_type ?? 'Tipe belum diisi' }}</div>
                            </div>
                            <div class="text-right text-xs text-sand-200/72">
                                <div>{{ formatCurrency(position.current_salary_version?.basic_salary) }} + {{ formatCurrency(position.current_salary_version?.allowance) }}</div>
                                <div class="mt-1">HC {{ position.current_salary_version?.default_headcount ?? '-' }}</div>
                                <div class="mt-3 flex justify-end gap-2">
                                    <button type="button" class="foundation-inline-button" @click="editPosition(position)">Edit</button>
                                    <button type="button" class="foundation-inline-danger-button" @click="destroyMaster('position', position.id, position.name)">Delete</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('foundation-equipment')"
                section-key="foundation-equipment"
                eyebrow="Equipment Control"
                title="Master Alat"
                description="Pengaturan alat dan parameter default disimpan di satu blok agar lebih fokus saat maintenance data."
            >
                <div class="rounded-[24px] border border-white/10 bg-black/10 p-4">
                    <div class="grid gap-3 md:grid-cols-2">
                        <select v-model="equipmentForm.site_id" class="foundation-input">
                            <option value="">Pilih site</option>
                            <option v-for="site in options.sites" :key="site.id" :value="site.id">{{ site.name }}</option>
                        </select>
                        <input v-model="equipmentForm.code" type="text" placeholder="Kode alat" class="foundation-input" />
                        <input v-model="equipmentForm.name" type="text" placeholder="Nama alat" class="foundation-input" />
                        <input v-model="equipmentForm.equipment_type" type="text" placeholder="Tipe alat" class="foundation-input" />
                        <input v-model="equipmentForm.category" type="text" placeholder="Kategori alat" class="foundation-input" />
                        <input v-model="equipmentForm.capacity" type="text" placeholder="Kapasitas / tonase" class="foundation-input" />
                        <input v-model="equipmentForm.ownership_status" type="text" placeholder="owned / rented" class="foundation-input" />
                        <input v-model.number="equipmentForm.fuel_liters_per_hour" type="number" min="0" placeholder="Liter BBM per jam" class="foundation-input" />
                        <input v-model.number="equipmentForm.standard_hours_per_day" type="number" min="0" placeholder="Jam kerja standar per hari" class="foundation-input" />
                        <input v-model.number="equipmentForm.maintenance_standard_amount" type="number" min="0" placeholder="Maintenance standar" class="foundation-input" />
                        <input v-model="equipmentForm.maintenance_standard_basis" type="text" placeholder="per_day / per_gram" class="foundation-input" />
                        <input v-model.number="equipmentForm.sparepart_standard_amount" type="number" min="0" placeholder="Sparepart standar" class="foundation-input" />
                        <input v-model="equipmentForm.sparepart_standard_basis" type="text" placeholder="per_day / per_gram" class="foundation-input" />
                        <input v-model="equipmentForm.effective_from" type="date" class="foundation-input" />
                        <input v-model="equipmentForm.change_reason" type="text" placeholder="Alasan perubahan" class="foundation-input" />
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <button class="foundation-button" @click="submit('admin.foundation.equipments.store', equipmentForm)">Simpan Alat</button>
                        <button type="button" class="foundation-secondary-button" @click="resetEquipmentForm">Reset Form</button>
                    </div>
                </div>
                <div class="grid gap-3">
                    <div v-for="equipment in equipments" :key="equipment.id" class="rounded-[24px] border border-white/10 bg-white/[0.03] px-4 py-4 text-sm text-sand-100">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <div class="font-semibold text-white">{{ equipment.name }}</div>
                                <div class="mt-1 text-xs text-sand-200/60">{{ equipment.code }} · {{ equipment.site?.name ?? 'Site belum diisi' }} · {{ equipment.ownership_status }}</div>
                            </div>
                            <div class="text-right text-xs text-sand-200/72">
                                <div>{{ formatNumber(equipment.current_profile_version?.fuel_liters_per_hour) }} L/Jam</div>
                                <div class="mt-1">{{ formatNumber(equipment.current_profile_version?.standard_hours_per_day) }} Jam/Hari</div>
                                <div class="mt-3 flex justify-end gap-2">
                                    <button type="button" class="foundation-inline-button" @click="editEquipment(equipment)">Edit</button>
                                    <button type="button" class="foundation-inline-danger-button" @click="destroyMaster('equipment', equipment.id, equipment.name)">Delete</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('foundation-costs')"
                section-key="foundation-costs"
                eyebrow="Cost Structure"
                title="Kategori Biaya"
                description="Kategori biaya dipisah menjadi satu fungsi sendiri agar mapping P&L dan cashflow lebih mudah dikelola."
            >
                <div class="rounded-[24px] border border-white/10 bg-black/10 p-4">
                    <div class="grid gap-3 md:grid-cols-2">
                        <input v-model="costCategoryForm.code" type="text" placeholder="Kode kategori" class="foundation-input" />
                        <input v-model="costCategoryForm.name" type="text" placeholder="Nama kategori biaya" class="foundation-input" />
                        <input v-model="costCategoryForm.group_name" type="text" placeholder="Grup biaya" class="foundation-input" />
                        <select v-model="costCategoryForm.pnl_class" class="foundation-input">
                            <option v-for="type in options.pnl_classes" :key="type" :value="type">{{ type }}</option>
                        </select>
                        <select v-model="costCategoryForm.cashflow_class" class="foundation-input">
                            <option v-for="type in options.cashflow_classes" :key="type" :value="type">{{ type }}</option>
                        </select>
                        <input v-model="costCategoryForm.approval_level" type="text" placeholder="Level approval" class="foundation-input" />
                        <textarea v-model="costCategoryForm.note" rows="3" placeholder="Catatan" class="foundation-input md:col-span-2" />
                        <label class="flex items-center gap-3 text-sm text-sand-100 md:col-span-2">
                            <input v-model="costCategoryForm.is_active" type="checkbox" class="h-4 w-4 rounded border-white/20 bg-transparent" />
                            Aktif
                        </label>
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <button class="foundation-button" @click="submit('admin.foundation.cost-categories.store', costCategoryForm)">Simpan Kategori Biaya</button>
                        <button type="button" class="foundation-secondary-button" @click="resetCostCategoryForm">Reset Form</button>
                    </div>
                </div>
                <div class="overflow-hidden rounded-[24px] border border-white/10">
                    <table class="min-w-full text-left text-sm text-sand-100">
                        <thead class="bg-white/5 text-xs uppercase tracking-[0.2em] text-sand-200/55">
                            <tr>
                                <th class="px-4 py-3 font-medium">Kategori</th>
                                <th class="px-4 py-3 font-medium">P&L</th>
                                <th class="px-4 py-3 font-medium">Cashflow</th>
                                <th class="px-4 py-3 font-medium">Approval</th>
                                <th class="px-4 py-3 font-medium text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="category in costCategories" :key="category.id" class="border-t border-white/8">
                                <td class="px-4 py-3">{{ category.name }}<div class="mt-1 text-xs text-sand-200/55">{{ category.code }} · {{ category.group_name }}</div></td>
                                <td class="px-4 py-3 uppercase">{{ category.pnl_class }}</td>
                                <td class="px-4 py-3 uppercase">{{ category.cashflow_class }}</td>
                                <td class="px-4 py-3">{{ category.approval_level ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <button type="button" class="foundation-inline-button" @click="editCostCategory(category)">Edit</button>
                                        <button type="button" class="foundation-inline-danger-button" @click="destroyMaster('cost-category', category.id, category.name)">Delete</button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('foundation-bonus')"
                section-key="foundation-bonus"
                eyebrow="Bonus Control"
                title="Skema Bonus"
                description="Skema bonus dibuat terpisah agar perubahan pembagian hasil tidak bercampur dengan master biaya atau target."
            >
                <div class="rounded-[24px] border border-white/10 bg-black/10 p-4">
                    <div class="grid gap-3 md:grid-cols-2">
                        <input v-model="bonusForm.code" type="text" placeholder="Kode bonus" class="foundation-input" />
                        <input v-model="bonusForm.name" type="text" placeholder="Nama skema bonus" class="foundation-input" />
                        <select v-model="bonusForm.basis_type" class="foundation-input">
                            <option v-for="type in options.bonus_basis_types" :key="type" :value="type">{{ type }}</option>
                        </select>
                        <input v-model.number="bonusForm.default_percentage" type="number" min="0" placeholder="Persentase default" class="foundation-input" />
                        <input v-model.number="bonusForm.minimum_target" type="number" min="0" placeholder="Target minimum" class="foundation-input" />
                        <input v-model="bonusForm.effective_from" type="date" class="foundation-input" />
                        <input v-model="bonusForm.change_reason" type="text" placeholder="Alasan perubahan" class="foundation-input" />
                        <textarea v-model="bonusForm.distribution" rows="3" placeholder="Distribusi per jabatan, pisahkan dengan koma" class="foundation-input" />
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <button class="foundation-button" @click="submit('admin.foundation.bonus-schemes.store', bonusForm)">Simpan Skema Bonus</button>
                        <button type="button" class="foundation-secondary-button" @click="resetBonusForm">Reset Form</button>
                    </div>
                </div>
                <div class="grid gap-3">
                    <div v-for="scheme in bonusSchemes" :key="scheme.id" class="rounded-[24px] border border-white/10 bg-white/[0.03] px-4 py-4 text-sm text-sand-100">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <div class="font-semibold text-white">{{ scheme.name }}</div>
                                <div class="mt-1 text-xs text-sand-200/60">{{ scheme.code }} · {{ scheme.basis_type }}</div>
                            </div>
                            <div class="text-right text-xs text-sand-200/72">
                                <div>{{ formatNumber(scheme.current_version?.default_percentage) }}%</div>
                                <div class="mt-1">Target {{ formatNumber(scheme.current_version?.minimum_target) }}</div>
                                <div class="mt-3 flex justify-end gap-2">
                                    <button type="button" class="foundation-inline-button" @click="editBonusScheme(scheme)">Edit</button>
                                    <button type="button" class="foundation-inline-danger-button" @click="destroyMaster('bonus-scheme', scheme.id, scheme.name)">Delete</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CollapsibleSection>

            <CollapsibleSection
                v-if="showSection('foundation-target')"
                section-key="foundation-target"
                eyebrow="Target Control"
                title="Target dan Parameter"
                description="Target perusahaan dan parameter analisis dipusatkan di satu area agar dashboard dan KPI lebih mudah ditelusuri."
            >
                <div class="rounded-[24px] border border-white/10 bg-black/10 p-4">
                    <div class="grid gap-3 md:grid-cols-2">
                        <select v-model="targetForm.site_id" class="foundation-input">
                            <option value="">Global / semua site</option>
                            <option v-for="site in options.sites" :key="site.id" :value="site.id">{{ site.name }}</option>
                        </select>
                        <input v-model="targetForm.code" type="text" placeholder="Kode target" class="foundation-input" />
                        <input v-model="targetForm.name" type="text" placeholder="Nama target" class="foundation-input" />
                        <select v-model="targetForm.metric_key" class="foundation-input">
                            <option v-for="metric in options.target_metrics" :key="metric" :value="metric">{{ metric }}</option>
                        </select>
                        <input v-model.number="targetForm.target_value" type="number" min="0" placeholder="Nilai target" class="foundation-input" />
                        <select v-model="targetForm.target_band" class="foundation-input">
                            <option v-for="band in options.target_bands" :key="band" :value="band">{{ band }}</option>
                        </select>
                        <input v-model="targetForm.effective_from" type="date" class="foundation-input" />
                        <input v-model="targetForm.change_reason" type="text" placeholder="Alasan perubahan" class="foundation-input" />
                    </div>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <button class="foundation-button" @click="submit('admin.foundation.targets.store', targetForm)">Simpan Target</button>
                        <button type="button" class="foundation-secondary-button" @click="resetTargetForm">Reset Form</button>
                    </div>
                </div>
                <div class="grid gap-3">
                    <div v-for="target in targets" :key="target.id" class="rounded-[24px] border border-white/10 bg-white/[0.03] px-4 py-4 text-sm text-sand-100">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <div class="font-semibold text-white">{{ target.name }}</div>
                                <div class="mt-1 text-xs text-sand-200/60">{{ target.code }} · {{ target.metric_key }} · {{ target.site?.name ?? 'Global' }}</div>
                            </div>
                            <div class="text-right text-xs text-sand-200/72">
                                <div>{{ formatNumber(target.current_version?.target_value) }}</div>
                                <div class="mt-1">{{ target.current_version?.target_band ?? '-' }}</div>
                                <div class="mt-3 flex justify-end gap-2">
                                    <button type="button" class="foundation-inline-button" @click="editTarget(target)">Edit</button>
                                    <button type="button" class="foundation-inline-danger-button" @click="destroyMaster('target', target.id, target.name)">Delete</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CollapsibleSection>
        </section>
    </AuthenticatedLayout>
</template>

<style scoped>
.foundation-input {
    width: 100%;
    border-radius: 18px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    background: rgba(255, 255, 255, 0.05);
    padding: 0.85rem 1rem;
    color: white;
    outline: none;
    transition: border-color 0.2s ease, background 0.2s ease;
}

.foundation-input:focus {
    border-color: rgba(255, 191, 71, 0.45);
    background: rgba(255, 255, 255, 0.08);
}

.foundation-button {
    border-radius: 9999px;
    background: rgba(255, 191, 71, 1);
    padding: 0.8rem 1.1rem;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.18em;
    text-transform: uppercase;
    color: rgba(17, 24, 39, 1);
    transition: opacity 0.2s ease;
}

.foundation-button:hover {
    opacity: 0.9;
}

.foundation-secondary-button,
.foundation-inline-button,
.foundation-inline-danger-button {
    border-radius: 9999px;
    padding: 0.72rem 1rem;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    transition: opacity 0.2s ease, border-color 0.2s ease, background 0.2s ease;
}

.foundation-secondary-button,
.foundation-inline-button {
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(255, 255, 255, 0.05);
    color: rgba(255, 248, 240, 1);
}

.foundation-inline-button,
.foundation-inline-danger-button {
    padding: 0.55rem 0.85rem;
    letter-spacing: 0.12em;
}

.foundation-inline-danger-button {
    border: 1px solid rgba(248, 113, 113, 0.35);
    background: rgba(127, 29, 29, 0.16);
    color: rgba(254, 226, 226, 1);
}

.foundation-secondary-button:hover,
.foundation-inline-button:hover,
.foundation-inline-danger-button:hover {
    opacity: 0.92;
}

:global(.theme-light) .foundation-input {
    border-color: rgba(148, 163, 184, 0.35);
    background: rgba(255, 255, 255, 0.92);
    color: rgba(15, 23, 42, 1);
}

:global(.theme-light) .foundation-input:focus {
    border-color: rgba(245, 158, 11, 0.45);
    background: rgba(255, 255, 255, 1);
}

:global(.theme-light) .foundation-secondary-button,
:global(.theme-light) .foundation-inline-button {
    border-color: rgba(148, 163, 184, 0.35);
    background: rgba(255, 255, 255, 0.92);
    color: rgba(15, 23, 42, 1);
}

:global(.theme-light) .foundation-inline-danger-button {
    border-color: rgba(239, 68, 68, 0.3);
    background: rgba(254, 242, 242, 0.95);
    color: rgba(153, 27, 27, 1);
}
</style>
