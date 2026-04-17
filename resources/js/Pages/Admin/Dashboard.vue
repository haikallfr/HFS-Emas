<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

type ShiftSession = {
    id: number;
    open_report_id: number;
    closing_report_id: number | null;
    time_submitted: string;
    fraud_score: number;
    fraud_flags: string[];
    status_label: string;
    equipment: {
        model: string | null;
        rate_per_hour: number | null;
        profile_label: string | null;
    };
    photos: {
        open: string;
        closing: string | null;
    };
    shift_reference: {
        open_hm: number;
        closing_hm: number | null;
        hm_delta: number | null;
        elapsed_minutes: number | null;
        hm_minutes: number | null;
        minute_gap: number | null;
        tolerance_minutes: number;
        date: string;
        open_time: string;
        closing_time: string | null;
        previous_hm: number | null;
        previous_time: string | null;
        historical_jump_hm: number | null;
        historical_jump_threshold_hm: number;
    };
    fuel_reference: {
        fuel_by_hm: number | null;
        fuel_by_time: number | null;
        fuel_gap: number | null;
    };
    operator: {
        id: number | null;
        name: string | null;
        email: string | null;
    };
};

const props = defineProps<{
    reports: ShiftSession[];
    summary: {
        total: number;
        flagged: number;
        clean: number;
        total_fuel: number;
    };
    filters: {
        user_id: string;
        date_from: string;
        date_to: string;
        fraud_status: string;
        equipment_model: string;
    };
    options: {
        operators: Array<{
            value: string;
            label: string;
        }>;
        equipment_models: Array<{
            value: string;
            label: string;
        }>;
    };
}>();

const selectedPhoto = ref<{ label: string; url: string } | null>(null);
const selectedReport = ref<ShiftSession | null>(null);
const fuelPricePerLiter = ref<number | null>(null);
const filterForm = ref({
    user_id: props.filters.user_id ?? '',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
    fraud_status: props.filters.fraud_status ?? 'all',
    equipment_model: props.filters.equipment_model ?? '',
});

const flagLabels: Record<string, string> = {
    shared_device: 'Shared Device',
    hm_reverse_detected: 'HM Mundur',
    hm_history_reverse_detected: 'Histori HM Mundur',
    hm_history_jump_detected: 'Lonjakan Histori HM',
    hm_time_mismatch: 'Waktu HM Tidak Cocok',
    missing_open_shift_reference: 'Open Shift Tidak Ditemukan',
};

function openPhoto(url: string, label: string) {
    selectedPhoto.value = { url, label };
    syncBodyOverflow();
}

function closePhoto() {
    selectedPhoto.value = null;
    syncBodyOverflow();
}

function openDetail(report: ShiftSession) {
    selectedReport.value = report;
    syncBodyOverflow();
}

function closeDetail() {
    selectedReport.value = null;
    syncBodyOverflow();
}

function syncBodyOverflow() {
    document.body.style.overflow = selectedPhoto.value || selectedReport.value ? 'hidden' : '';
}

function formatDate(value: string) {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(new Date(value));
}

function formatHm(value: number | null) {
    if (value === null) {
        return '-';
    }

    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(value);
}

function formatFuel(value: number | null) {
    if (value === null) {
        return '-';
    }

    return `${new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    }).format(value)} L`;
}

function formatCurrency(value: number | null) {
    if (value === null) {
        return '-';
    }

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}

function scoreBreakdown(flags: string[]) {
    const map: Record<string, { label: string; score: number; description: string }> = {
        shared_device: {
            label: 'Shared device',
            score: 40,
            description: 'Fingerprint perangkat dipakai oleh user lain pada hari yang sama.',
        },
        hm_reverse_detected: {
            label: 'HM mundur',
            score: 70,
            description: 'HM closing lebih kecil dari HM open sehingga alat terlihat mundur.',
        },
        hm_history_reverse_detected: {
            label: 'Histori HM mundur',
            score: 70,
            description: 'HM open yang baru lebih kecil dari laporan sebelumnya pada unit yang sama.',
        },
        hm_history_jump_detected: {
            label: 'Lonjakan histori HM',
            score: 55,
            description: 'HM open yang baru melompat terlalu jauh dibanding laporan terakhir sebelumnya pada unit yang sama.',
        },
        hm_time_mismatch: {
            label: 'Waktu HM tidak cocok',
            score: 45,
            description: 'Konversi selisih HM ke menit tidak cocok dengan selisih waktu submit open dan close.',
        },
        missing_open_shift_reference: {
            label: 'Open shift tidak ditemukan',
            score: 25,
            description: 'Laporan closing tidak punya pasangan open shift yang valid.',
        },
    };

    return flags.map((flag) => map[flag]).filter(Boolean);
}

function deleteSession(report: ShiftSession) {
    if (!window.confirm(`Hapus sesi shift ${report.operator.name ?? 'operator'} pada ${report.shift_reference.date}?`)) {
        return;
    }

    router.delete(route('admin.dashboard.destroy', report.open_report_id), {
        preserveScroll: true,
    });
}

function applyFilters() {
    router.get(
        route('admin.dashboard'),
        {
            ...filterForm.value,
        },
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        },
    );
}

function resetFilters() {
    filterForm.value = {
        user_id: '',
        date_from: '',
        date_to: '',
        fraud_status: 'all',
        equipment_model: '',
    };

    router.get(
        route('admin.dashboard'),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            replace: true,
        },
    );
}

function handleEscape(event: KeyboardEvent) {
    if (event.key === 'Escape' && selectedPhoto.value) {
        closePhoto();
    }

    if (event.key === 'Escape' && selectedReport.value) {
        closeDetail();
    }
}

const estimatedFuelCost = computed(() => {
    if (fuelPricePerLiter.value === null || Number.isNaN(fuelPricePerLiter.value)) {
        return null;
    }

    return props.summary.total_fuel * fuelPricePerLiter.value;
});

onMounted(() => {
    const savedFuelPrice = window.localStorage.getItem('hfs-fuel-price-per-liter');

    if (savedFuelPrice !== null) {
        const parsedFuelPrice = Number(savedFuelPrice);

        fuelPricePerLiter.value = Number.isNaN(parsedFuelPrice) ? null : parsedFuelPrice;
    }

    window.addEventListener('keydown', handleEscape);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleEscape);
    document.body.style.overflow = '';
});

watch(fuelPricePerLiter, (value) => {
    if (value === null || Number.isNaN(value)) {
        window.localStorage.removeItem('hfs-fuel-price-per-liter');

        return;
    }

    window.localStorage.setItem('hfs-fuel-price-per-liter', String(value));
});
</script>

<template>
    <Head title="Dashboard Super Admin" />

    <AuthenticatedLayout
        title="Dashboard Super Admin"
        description="Fraud Monitor fokus pada satu sesi shift. Fuel consumption dihitung dari selisih HM dan dibandingkan dengan durasi submit."
    >
        <section class="space-y-8">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
                <div class="metric-panel">
                    <span class="metric-label">Total Shift</span>
                    <strong class="metric-value">{{ summary.total }}</strong>
                </div>
                <div class="metric-panel">
                    <span class="metric-label">Aman</span>
                    <strong class="metric-value">{{ summary.clean }}</strong>
                </div>
                <div class="metric-panel">
                    <span class="metric-label">Butuh Review</span>
                    <strong class="metric-value">{{ summary.flagged }}</strong>
                </div>
                <div class="metric-panel">
                    <span class="metric-label">Total Fuel</span>
                    <strong class="metric-value">{{ formatFuel(summary.total_fuel) }}</strong>
                    <div class="mt-3 text-xs text-sand-200/55">Akumulasi estimasi fuel dari semua sesi shift.</div>
                </div>
                <div class="metric-panel">
                    <span class="metric-label">Biaya Fuel</span>
                    <label class="mt-4 block">
                        <span class="mb-2 block text-xs uppercase tracking-[0.18em] text-sand-200/55">Harga per liter</span>
                        <input
                            v-model.number="fuelPricePerLiter"
                            type="number"
                            min="0"
                            step="1"
                            inputmode="numeric"
                            placeholder="Contoh 14500"
                            class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm text-white outline-none transition placeholder:text-sand-200/35 focus:border-amber-300/40 focus:bg-white/8"
                        />
                    </label>
                    <div class="mt-4">
                        <div class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Total Rupiah</div>
                        <div class="mt-2 text-2xl font-semibold text-white">
                            {{ formatCurrency(estimatedFuelCost) }}
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                    <div>
                        <div class="eyebrow">Filter Monitoring</div>
                        <h2 class="mt-2 text-2xl font-semibold text-white">Monitoring per Shift</h2>
                        <p class="mt-2 max-w-3xl text-sm leading-7 text-sand-200/70">
                            Saring data berdasarkan operator, rentang tanggal, status fraud, dan unit alat agar review lebih cepat.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <button type="button" class="chip-link" @click="applyFilters">Terapkan Filter</button>
                        <button type="button" class="chip-link" @click="resetFilters">Reset</button>
                    </div>
                </div>

                <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-5">
                    <label class="block">
                        <span class="mb-2 block text-xs uppercase tracking-[0.18em] text-sand-200/55">Operator</span>
                        <select
                            v-model="filterForm.user_id"
                            class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm text-white outline-none transition focus:border-amber-300/40 focus:bg-white/8"
                        >
                            <option value="">Semua operator</option>
                            <option v-for="operator in options.operators" :key="operator.value" :value="operator.value">
                                {{ operator.label }}
                            </option>
                        </select>
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-xs uppercase tracking-[0.18em] text-sand-200/55">Dari Tanggal</span>
                        <input
                            v-model="filterForm.date_from"
                            type="date"
                            class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm text-white outline-none transition focus:border-amber-300/40 focus:bg-white/8"
                        />
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-xs uppercase tracking-[0.18em] text-sand-200/55">Sampai Tanggal</span>
                        <input
                            v-model="filterForm.date_to"
                            type="date"
                            class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm text-white outline-none transition focus:border-amber-300/40 focus:bg-white/8"
                        />
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-xs uppercase tracking-[0.18em] text-sand-200/55">Status Fraud</span>
                        <select
                            v-model="filterForm.fraud_status"
                            class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm text-white outline-none transition focus:border-amber-300/40 focus:bg-white/8"
                        >
                            <option value="all">Semua status</option>
                            <option value="clean">Aman</option>
                            <option value="flagged">Butuh review</option>
                        </select>
                    </label>

                    <label class="block">
                        <span class="mb-2 block text-xs uppercase tracking-[0.18em] text-sand-200/55">Unit Alat</span>
                        <select
                            v-model="filterForm.equipment_model"
                            class="w-full rounded-2xl border border-white/10 bg-white/5 px-4 py-3 text-sm text-white outline-none transition focus:border-amber-300/40 focus:bg-white/8"
                        >
                            <option value="">Semua unit</option>
                            <option v-for="equipment in options.equipment_models" :key="equipment.value" :value="equipment.value">
                                {{ equipment.label }}
                            </option>
                        </select>
                    </label>
                </div>
            </div>

            <div class="panel overflow-hidden p-0">
                <div class="flex flex-col gap-4 border-b border-white/8 px-5 py-5 md:flex-row md:items-center md:justify-between">
                    <div>
                        <div class="eyebrow">Fraud Monitor</div>
                        <h2 class="mt-2 text-2xl font-semibold text-white">Monitoring per Shift</h2>
                        <p class="mt-2 text-sm leading-7 text-sand-200/70">
                            Setiap baris adalah satu sesi shift. HM, foto, dan estimasi fuel tetap menyimpan data open dan close.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <Link :href="route('admin.audit-log')" class="chip-link">Buka Audit Log</Link>
                        <Link :href="route('operator.reports.create')" class="chip-link">Buka Form Operator</Link>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm text-sand-100">
                        <thead class="bg-white/5 text-xs uppercase tracking-[0.2em] text-sand-200/55">
                            <tr>
                                <th class="px-4 py-4 font-medium">Waktu</th>
                                <th class="px-4 py-4 font-medium">Operator</th>
                                <th class="px-4 py-4 font-medium">Siklus</th>
                                <th class="px-4 py-4 font-medium">Unit</th>
                                <th class="px-4 py-4 font-medium">HM Open</th>
                                <th class="px-4 py-4 font-medium">HM Close</th>
                                <th class="px-4 py-4 font-medium">Fuel</th>
                                <th class="px-4 py-4 font-medium">Foto Open</th>
                                <th class="px-4 py-4 font-medium">Foto Close</th>
                                <th class="px-4 py-4 font-medium">Status Fraud</th>
                                <th class="px-4 py-4 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="report in reports"
                                :key="report.id"
                                class="border-t border-white/8 align-top"
                                :class="report.fraud_score === 0 ? 'border-l-4 border-l-emerald-400/50' : 'bg-red-400/10'"
                            >
                                <td class="px-4 py-4 text-sand-200/72">{{ formatDate(report.time_submitted) }}</td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-white">{{ report.operator.name }}</div>
                                    <div class="text-xs text-sand-200/55">{{ report.operator.email }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full border border-white/10 px-3 py-1 text-xs uppercase tracking-[0.18em] text-sand-100">
                                        {{ report.status_label }}
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-white">{{ report.equipment.model ?? '-' }}</div>
                                    <div class="text-xs text-sand-200/55">
                                        {{ report.equipment.rate_per_hour ? `${report.equipment.rate_per_hour} L/Jam` : '-' }}
                                    </div>
                                </td>
                                <td class="px-4 py-4 font-display text-xl font-semibold text-white">
                                    {{ formatHm(report.shift_reference.open_hm) }}
                                </td>
                                <td class="px-4 py-4 font-display text-xl font-semibold text-white">
                                    {{ formatHm(report.shift_reference.closing_hm) }}
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-white">{{ formatFuel(report.fuel_reference.fuel_by_hm) }}</div>
                                    <div class="text-xs text-sand-200/55">Estimasi dari HM</div>
                                </td>
                                <td class="px-4 py-4">
                                    <button
                                        type="button"
                                        @click="openPhoto(report.photos.open, 'Foto Open Shift')"
                                        class="block w-24 overflow-hidden rounded-2xl border border-white/10"
                                    >
                                        <img :src="report.photos.open" alt="Foto open shift" class="h-24 w-24 object-cover" />
                                    </button>
                                </td>
                                <td class="px-4 py-4">
                                    <button
                                        v-if="report.photos.closing"
                                        type="button"
                                        @click="openPhoto(report.photos.closing, 'Foto Closing Shift')"
                                        class="block w-24 overflow-hidden rounded-2xl border border-white/10"
                                    >
                                        <img :src="report.photos.closing" alt="Foto closing shift" class="h-24 w-24 object-cover" />
                                    </button>
                                    <span v-else class="text-sand-200/45">Belum ada</span>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center gap-3">
                                        <span
                                            class="rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-[0.2em]"
                                            :class="report.fraud_score === 0 ? 'bg-emerald-400/12 text-emerald-200' : 'bg-red-400/15 text-red-100'"
                                        >
                                            Score {{ report.fraud_score }}
                                        </span>
                                    </div>
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <span
                                            v-for="flag in report.fraud_flags"
                                            :key="flag"
                                            class="rounded-full bg-red-100 px-2 py-1 text-xs text-red-800"
                                        >
                                            {{ flagLabels[flag] ?? flag }}
                                        </span>
                                        <span
                                            v-if="report.fraud_flags.length === 0"
                                            class="rounded-full bg-emerald-100 px-2 py-1 text-xs text-emerald-800"
                                        >
                                            Aman
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex flex-col gap-2">
                                        <button
                                            type="button"
                                            @click="openDetail(report)"
                                            class="rounded-full border border-white/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-sand-100 transition hover:border-white/20 hover:bg-white/5"
                                        >
                                            Detail
                                        </button>
                                        <button
                                            type="button"
                                            @click="deleteSession(report)"
                                            class="rounded-full border border-red-300/25 px-4 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-red-100 transition hover:bg-red-400/10"
                                        >
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="reports.length === 0">
                                <td colspan="11" class="px-4 py-8 text-center text-sand-200/60">
                                    Belum ada siklus shift yang terekam.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <div
            v-if="selectedPhoto"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 px-4 py-6 backdrop-blur-sm"
            @click.self="closePhoto"
        >
            <div class="relative w-full max-w-4xl">
                <button
                    type="button"
                    @click="closePhoto"
                    class="absolute right-3 top-3 z-10 flex h-11 w-11 items-center justify-center rounded-full bg-black/60 text-2xl font-semibold text-white transition hover:bg-black/80"
                    aria-label="Tutup preview foto"
                >
                    ×
                </button>

                <div class="overflow-hidden rounded-[28px] border border-white/10 bg-coal-950 shadow-2xl">
                    <div class="border-b border-white/8 px-6 py-4 text-sm uppercase tracking-[0.2em] text-sand-200/60">
                        {{ selectedPhoto.label }}
                    </div>
                    <img :src="selectedPhoto.url" :alt="selectedPhoto.label" class="max-h-[85vh] w-full object-contain" />
                </div>
            </div>
        </div>

        <div
            v-if="selectedReport"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 px-4 py-6 backdrop-blur-sm"
            @click.self="closeDetail"
        >
            <div class="relative w-full max-w-3xl overflow-hidden rounded-[28px] border border-white/10 bg-coal-950 shadow-2xl">
                <button
                    type="button"
                    @click="closeDetail"
                    class="absolute right-3 top-3 z-10 flex h-11 w-11 items-center justify-center rounded-full bg-black/60 text-2xl font-semibold text-white transition hover:bg-black/80"
                    aria-label="Tutup detail fraud"
                >
                    ×
                </button>

                <div class="border-b border-white/8 px-6 py-5">
                    <div class="eyebrow">Fraud Detail</div>
                    <h3 class="mt-2 text-2xl font-semibold text-white">
                        {{ selectedReport.operator.name }} · {{ selectedReport.status_label }}
                    </h3>
                    <p class="mt-2 text-sm leading-7 text-sand-200/70">
                        {{ selectedReport.shift_reference.date }}
                    </p>
                </div>

                <div class="space-y-6 px-6 py-6">
                    <div class="rounded-[24px] border border-white/10 bg-white/5 p-5">
                        <div class="eyebrow">Skor Akhir</div>
                        <div class="mt-3 flex items-center gap-3">
                            <span
                                class="rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-[0.2em]"
                                :class="selectedReport.fraud_score === 0 ? 'bg-emerald-400/12 text-emerald-200' : 'bg-red-400/15 text-red-100'"
                            >
                                Score {{ selectedReport.fraud_score }}
                            </span>
                        </div>
                    </div>

                    <div class="grid gap-4 lg:grid-cols-2">
                        <div class="rounded-[24px] border border-white/10 bg-white/5 p-5">
                            <div class="eyebrow">Open Shift</div>
                            <div class="mt-3 text-lg font-semibold text-white">HM {{ formatHm(selectedReport.shift_reference.open_hm) }}</div>
                            <div class="mt-1 text-sm text-sand-200/70">{{ formatDate(selectedReport.shift_reference.open_time) }}</div>
                            <button type="button" class="mt-4 block overflow-hidden rounded-[22px] border border-white/10" @click="openPhoto(selectedReport.photos.open, 'Foto Open Shift')">
                                <img :src="selectedReport.photos.open" alt="Foto open shift" class="h-44 w-full object-cover" />
                            </button>
                        </div>
                        <div class="rounded-[24px] border border-white/10 bg-white/5 p-5">
                            <div class="eyebrow">Closing Shift</div>
                            <div class="mt-3 text-lg font-semibold text-white">HM {{ formatHm(selectedReport.shift_reference.closing_hm) }}</div>
                            <div class="mt-1 text-sm text-sand-200/70">
                                {{ selectedReport.shift_reference.closing_time ? formatDate(selectedReport.shift_reference.closing_time) : 'Belum ada closing shift' }}
                            </div>
                            <button
                                v-if="selectedReport.photos.closing"
                                type="button"
                                class="mt-4 block overflow-hidden rounded-[22px] border border-white/10"
                                @click="openPhoto(selectedReport.photos.closing, 'Foto Closing Shift')"
                            >
                                <img :src="selectedReport.photos.closing" alt="Foto closing shift" class="h-44 w-full object-cover" />
                            </button>
                            <div
                                v-else
                                class="mt-4 flex h-44 items-center justify-center rounded-[22px] border border-dashed border-white/10 text-sm text-sand-200/45"
                            >
                                Foto closing belum ada
                            </div>
                        </div>
                    </div>

                    <div class="rounded-[24px] border border-white/10 bg-white/5 p-5">
                        <div class="eyebrow">Histori Sebelumnya</div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-[18px] border border-white/8 bg-black/10 px-4 py-3">
                                <div class="text-xs uppercase tracking-[0.18em] text-sand-200/50">HM Sebelumnya</div>
                                <div class="mt-2 text-lg font-semibold text-white">{{ formatHm(selectedReport.shift_reference.previous_hm) }}</div>
                            </div>
                            <div class="rounded-[18px] border border-white/8 bg-black/10 px-4 py-3">
                                <div class="text-xs uppercase tracking-[0.18em] text-sand-200/50">Waktu Sebelumnya</div>
                                <div class="mt-2 text-sm font-semibold text-white">
                                    {{ selectedReport.shift_reference.previous_time ? formatDate(selectedReport.shift_reference.previous_time) : '-' }}
                                </div>
                            </div>
                            <div class="rounded-[18px] border border-white/8 bg-black/10 px-4 py-3">
                                <div class="text-xs uppercase tracking-[0.18em] text-sand-200/50">Lonjakan HM</div>
                                <div class="mt-2 text-lg font-semibold text-white">{{ formatHm(selectedReport.shift_reference.historical_jump_hm) }}</div>
                            </div>
                            <div class="rounded-[18px] border border-white/8 bg-black/10 px-4 py-3">
                                <div class="text-xs uppercase tracking-[0.18em] text-sand-200/50">Batas Histori</div>
                                <div class="mt-2 text-lg font-semibold text-white">{{ formatHm(selectedReport.shift_reference.historical_jump_threshold_hm) }}</div>
                            </div>
                        </div>
                        <p class="mt-4 text-sm leading-7 text-sand-200/70">
                            {{
                                selectedReport.shift_reference.previous_hm !== null
                                    ? 'Open shift baru dibandingkan dengan laporan terakhir sebelumnya pada unit yang sama. Ini dipakai untuk menangkap jumping HM antar hari atau antar sesi.'
                                    : 'Belum ada histori sebelumnya untuk dibandingkan.'
                            }}
                        </p>
                    </div>

                    <div class="rounded-[24px] border border-white/10 bg-white/5 p-5">
                        <div class="eyebrow">Perbandingan HM dan Waktu</div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-[18px] border border-white/8 bg-black/10 px-4 py-3">
                                <div class="text-xs uppercase tracking-[0.18em] text-sand-200/50">Selisih HM</div>
                                <div class="mt-2 text-lg font-semibold text-white">{{ formatHm(selectedReport.shift_reference.hm_delta) }}</div>
                            </div>
                            <div class="rounded-[18px] border border-white/8 bg-black/10 px-4 py-3">
                                <div class="text-xs uppercase tracking-[0.18em] text-sand-200/50">Menit dari HM</div>
                                <div class="mt-2 text-lg font-semibold text-white">{{ selectedReport.shift_reference.hm_minutes ?? '-' }}</div>
                            </div>
                            <div class="rounded-[18px] border border-white/8 bg-black/10 px-4 py-3">
                                <div class="text-xs uppercase tracking-[0.18em] text-sand-200/50">Menit Submit</div>
                                <div class="mt-2 text-lg font-semibold text-white">{{ selectedReport.shift_reference.elapsed_minutes ?? '-' }}</div>
                            </div>
                            <div class="rounded-[18px] border border-white/8 bg-black/10 px-4 py-3">
                                <div class="text-xs uppercase tracking-[0.18em] text-sand-200/50">Selisih Menit</div>
                                <div class="mt-2 text-lg font-semibold text-white">{{ selectedReport.shift_reference.minute_gap ?? '-' }}</div>
                            </div>
                        </div>
                        <p class="mt-4 text-sm leading-7 text-sand-200/70">
                            {{
                                selectedReport.closing_report_id
                                    ? `Sistem mengubah selisih HM menjadi menit. Toleransi saat ini ${selectedReport.shift_reference.tolerance_minutes} menit untuk mengakomodasi keterlambatan kecil saat submit.`
                                    : 'Sesi ini baru memiliki open shift, jadi perbandingan menit akan aktif setelah closing shift dikirim.'
                            }}
                        </p>
                    </div>

                    <div class="rounded-[24px] border border-white/10 bg-white/5 p-5">
                        <div class="eyebrow">Fuel Consumption</div>
                        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-[18px] border border-white/8 bg-black/10 px-4 py-3">
                                <div class="text-xs uppercase tracking-[0.18em] text-sand-200/50">Unit</div>
                                <div class="mt-2 text-lg font-semibold text-white">{{ selectedReport.equipment.model ?? '-' }}</div>
                            </div>
                            <div class="rounded-[18px] border border-white/8 bg-black/10 px-4 py-3">
                                <div class="text-xs uppercase tracking-[0.18em] text-sand-200/50">Rate</div>
                                <div class="mt-2 text-lg font-semibold text-white">
                                    {{ selectedReport.equipment.rate_per_hour ? `${selectedReport.equipment.rate_per_hour} L/Jam` : '-' }}
                                </div>
                            </div>
                            <div class="rounded-[18px] border border-white/8 bg-black/10 px-4 py-3">
                                <div class="text-xs uppercase tracking-[0.18em] text-sand-200/50">Fuel dari HM</div>
                                <div class="mt-2 text-lg font-semibold text-white">{{ formatFuel(selectedReport.fuel_reference.fuel_by_hm) }}</div>
                            </div>
                            <div class="rounded-[18px] border border-white/8 bg-black/10 px-4 py-3">
                                <div class="text-xs uppercase tracking-[0.18em] text-sand-200/50">Fuel dari Waktu</div>
                                <div class="mt-2 text-lg font-semibold text-white">{{ formatFuel(selectedReport.fuel_reference.fuel_by_time) }}</div>
                            </div>
                        </div>
                        <p class="mt-4 text-sm leading-7 text-sand-200/70">
                            {{
                                selectedReport.closing_report_id
                                    ? `Total fuel utama dihitung dari selisih HM sesi shift ini. Estimasi pembanding dari durasi submit menghasilkan gap ${formatFuel(selectedReport.fuel_reference.fuel_gap)}.`
                                    : 'Fuel consumption akan lengkap setelah closing shift masuk karena perlu selisih HM.'
                            }}
                        </p>
                    </div>

                    <div class="space-y-3">
                        <div class="eyebrow">Penjelasan Score</div>
                        <div
                            v-if="selectedReport.fraud_flags.length === 0"
                            class="rounded-[22px] border border-emerald-300/20 bg-emerald-400/10 px-4 py-4 text-sm leading-7 text-emerald-100"
                        >
                            Tidak ada pelanggaran yang terdeteksi. Selisih HM masih sesuai dengan selisih waktu submit shift.
                        </div>

                        <div
                            v-for="item in scoreBreakdown(selectedReport.fraud_flags)"
                            :key="item.label"
                            class="rounded-[22px] border border-red-300/20 bg-red-400/10 px-4 py-4"
                        >
                            <div class="flex items-center justify-between gap-4">
                                <div class="text-sm font-semibold text-white">{{ item.label }}</div>
                                <div class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-800">
                                    +{{ item.score }}
                                </div>
                            </div>
                            <p class="mt-2 text-sm leading-7 text-sand-200/72">{{ item.description }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
