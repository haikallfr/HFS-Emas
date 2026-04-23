<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';

type ApprovalItem = {
    id: number;
    request_code: string;
    request_type: string;
    status: string;
    summary: string;
    detail: string | null;
    target_status: string | null;
    requested_at: string | null;
    resolved_at: string | null;
    site: { id: number; name: string; code: string } | null;
    period: { id: number; name: string; status: string } | null;
    requester: { name: string; email: string; role: string } | null;
    resolver: { name: string; email: string; role: string } | null;
    payload: Record<string, unknown>;
    current_step: { step_order: number; role: string; status: string } | null;
    can_act: boolean;
    steps: Array<{
        step_order: number;
        role: string;
        status: string;
        acted_at: string | null;
        note: string | null;
        actor_name: string | null;
    }>;
};

const props = defineProps<{
    filters: {
        status: string;
        request_type: string;
        site_id: string;
    };
    summary: {
        open: number;
        actionable: number;
        approved: number;
        rejected: number;
    };
    sites: Array<{ id: number; name: string; code: string }>;
    approvals: ApprovalItem[];
}>();

const filterForm = useForm({
    status: props.filters.status || 'open',
    request_type: props.filters.request_type || '',
    site_id: props.filters.site_id || '',
});

function applyFilters() {
    router.get(route('admin.approvals.index'), filterForm.data(), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
}

function resetFilters() {
    filterForm.status = 'open';
    filterForm.request_type = '';
    filterForm.site_id = '';
    applyFilters();
}

function requestTypeLabel(type: string) {
    const labels: Record<string, string> = {
        operation_override: 'Override Operasional',
        closing_period_status: 'Status Closing',
    };

    return labels[type] ?? type;
}

function stepLabel(role: string) {
    const labels: Record<string, string> = {
        supervisor: 'Supervisor',
        finance: 'Finance',
        owner: 'Owner',
        director: 'Director',
        super_admin: 'Super Admin',
    };

    return labels[role] ?? role;
}

function formatDate(value: string | null) {
    if (!value) return '-';

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
}

function statusBadge(status: string) {
    return {
        pending: 'border-amber-300/20 bg-amber-300/10 text-amber-100',
        in_review: 'border-blue-300/20 bg-blue-300/10 text-blue-100',
        approved: 'border-emerald-300/20 bg-emerald-300/10 text-emerald-100',
        rejected: 'border-red-300/20 bg-red-300/10 text-red-100',
    }[status] ?? 'border-white/10 bg-white/5 text-sand-100';
}

function approve(item: ApprovalItem) {
    const note = window.prompt(`Catatan approval untuk ${item.request_code} (opsional):`) ?? '';

    router.post(route('admin.approvals.approve', item.id), { note }, { preserveScroll: true });
}

function reject(item: ApprovalItem) {
    const note = window.prompt(`Alasan penolakan untuk ${item.request_code}:`) ?? '';

    router.post(route('admin.approvals.reject', item.id), { note }, { preserveScroll: true });
}
 </script>

<template>
    <Head title="Approval Inbox" />

    <AuthenticatedLayout
        title="Approval Inbox"
        description="Semua override operasional dan perubahan status closing dikumpulkan di satu tempat agar finance, supervisor, owner, dan director bisa menindak sesuai step-nya."
    >
        <section class="space-y-8">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <div class="metric-panel">
                    <span class="metric-label">Open Queue</span>
                    <strong class="metric-value">{{ summary.open }}</strong>
                </div>
                <div class="metric-panel">
                    <span class="metric-label">Actionable</span>
                    <strong class="metric-value">{{ summary.actionable }}</strong>
                </div>
                <div class="metric-panel">
                    <span class="metric-label">Approved</span>
                    <strong class="metric-value">{{ summary.approved }}</strong>
                </div>
                <div class="metric-panel">
                    <span class="metric-label">Rejected</span>
                    <strong class="metric-value">{{ summary.rejected }}</strong>
                </div>
            </div>

            <div class="panel">
                <div class="flex flex-col gap-5 xl:flex-row xl:items-end xl:justify-between">
                    <div class="section-heading">
                        <span class="eyebrow">Filter Approval</span>
                        <h2 class="text-2xl font-semibold text-white">Antrean persetujuan berjenjang</h2>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3 xl:min-w-[760px]">
                        <select v-model="filterForm.status" class="rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                            <option value="open">Open queue</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                            <option value="all">Semua status</option>
                        </select>
                        <select v-model="filterForm.request_type" class="rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                            <option value="">Semua tipe</option>
                            <option value="operation_override">Override Operasional</option>
                            <option value="closing_period_status">Status Closing</option>
                        </select>
                        <select v-model="filterForm.site_id" class="rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-white focus:border-amber-300/40 focus:outline-none">
                            <option value="">Semua site</option>
                            <option v-for="site in sites" :key="site.id" :value="String(site.id)">
                                {{ site.code }} - {{ site.name }}
                            </option>
                        </select>
                    </div>
                </div>
                <div class="mt-5 flex items-center gap-3">
                    <button type="button" class="chip-link" @click="applyFilters">Terapkan Filter</button>
                    <button type="button" class="chip-link" @click="resetFilters">Reset</button>
                </div>
            </div>

            <div class="space-y-4">
                <div v-if="approvals.length === 0" class="panel text-sm text-sand-200/70">
                    Tidak ada approval yang cocok dengan filter saat ini.
                </div>

                <div v-for="item in approvals" :key="item.id" class="panel">
                    <div class="flex flex-col gap-5 xl:flex-row xl:items-start xl:justify-between">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="rounded-full border px-3 py-1 text-[10px] uppercase tracking-[0.18em]" :class="statusBadge(item.status)">
                                    {{ item.status.replace('_', ' ') }}
                                </span>
                                <span class="rounded-full border border-white/10 px-3 py-1 text-[10px] uppercase tracking-[0.18em] text-sand-200/60">
                                    {{ requestTypeLabel(item.request_type) }}
                                </span>
                                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/45">{{ item.request_code }}</span>
                            </div>

                            <div>
                                <h2 class="text-xl font-semibold text-white">{{ item.summary }}</h2>
                                <p v-if="item.detail" class="mt-2 max-w-4xl text-sm leading-7 text-sand-200/70">{{ item.detail }}</p>
                            </div>

                            <div class="grid gap-3 text-sm text-sand-200/70 md:grid-cols-2 xl:grid-cols-4">
                                <div>Site: <strong class="text-white">{{ item.site?.code }} - {{ item.site?.name }}</strong></div>
                                <div>Periode: <strong class="text-white">{{ item.period?.name || '-' }}</strong></div>
                                <div>Peminta: <strong class="text-white">{{ item.requester?.name || '-' }}</strong></div>
                                <div>Current Step: <strong class="text-white">{{ item.current_step ? stepLabel(item.current_step.role) : '-' }}</strong></div>
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-wrap gap-3">
                            <button
                                v-if="item.can_act"
                                type="button"
                                class="chip-link"
                                @click="approve(item)"
                            >
                                Approve
                            </button>
                            <button
                                v-if="item.can_act"
                                type="button"
                                class="chip-link"
                                @click="reject(item)"
                            >
                                Reject
                            </button>
                        </div>
                    </div>

                    <div class="mt-6 grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
                        <div class="rounded-[24px] border border-white/8 bg-white/[0.02] p-4">
                            <div class="eyebrow">Timeline</div>
                            <div class="mt-4 space-y-3">
                                <div
                                    v-for="step in item.steps"
                                    :key="`${item.id}-${step.step_order}`"
                                    class="feature-line"
                                >
                                    <div>
                                        <div class="font-semibold text-white">Step {{ step.step_order }} · {{ stepLabel(step.role) }}</div>
                                        <div class="mt-1 text-sm text-sand-200/60">
                                            {{ step.status }} <span v-if="step.actor_name">oleh {{ step.actor_name }}</span>
                                        </div>
                                        <div class="mt-1 text-xs uppercase tracking-[0.18em] text-sand-200/45">
                                            {{ formatDate(step.acted_at) }}
                                        </div>
                                        <div v-if="step.note" class="mt-2 text-sm leading-6 text-sand-200/70">{{ step.note }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-[24px] border border-white/8 bg-white/[0.02] p-4">
                            <div class="eyebrow">Payload</div>
                            <div class="mt-4 grid gap-3">
                                <div v-for="(value, key) in item.payload" :key="key" class="feature-line justify-between">
                                    <span class="capitalize">{{ key.replaceAll('_', ' ') }}</span>
                                    <strong class="text-white">{{ value }}</strong>
                                </div>
                                <div class="feature-line justify-between">
                                    <span>Dibuat</span>
                                    <strong class="text-white">{{ formatDate(item.requested_at) }}</strong>
                                </div>
                                <div class="feature-line justify-between">
                                    <span>Diselesaikan</span>
                                    <strong class="text-white">{{ formatDate(item.resolved_at) }}</strong>
                                </div>
                                <div v-if="item.target_status" class="feature-line justify-between">
                                    <span>Target Status</span>
                                    <strong class="text-white">{{ item.target_status }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
