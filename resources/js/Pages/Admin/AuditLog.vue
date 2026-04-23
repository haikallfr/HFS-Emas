<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    logs: {
        id: number;
        action: string;
        description: string;
        metadata: Record<string, string | number | null>;
        ip_address: string | null;
        user_agent: string | null;
        created_at: string;
        user: {
            name: string | null;
            email: string | null;
            role: 'super_admin' | 'operator' | 'owner' | 'director' | 'finance' | 'site_admin' | 'supervisor' | null;
        };
    }[];
    summary: {
        total: number;
        logins: number;
        logouts: number;
        reports: number;
        deletes: number;
    };
}>();

const actionLabels: Record<string, string> = {
    'auth.login': 'Login',
    'auth.logout': 'Logout',
    'report.submitted': 'Kirim Laporan',
    'report.session_deleted': 'Hapus Sesi Shift',
};

function formatDate(value: string) {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'short',
        timeStyle: 'medium',
    }).format(new Date(value));
}
</script>

<template>
    <Head title="Audit Log" />

    <AuthenticatedLayout
        title="Audit Log"
        description="Riwayat aktivitas pengguna untuk login, logout, dan pengiriman laporan operator."
    >
        <section class="space-y-8">
            <div class="grid gap-4 md:grid-cols-5">
                <div class="metric-panel">
                    <span class="metric-label">Total Aktivitas</span>
                    <strong class="metric-value">{{ summary.total }}</strong>
                </div>
                <div class="metric-panel">
                    <span class="metric-label">Login</span>
                    <strong class="metric-value">{{ summary.logins }}</strong>
                </div>
                <div class="metric-panel">
                    <span class="metric-label">Logout</span>
                    <strong class="metric-value">{{ summary.logouts }}</strong>
                </div>
                <div class="metric-panel">
                    <span class="metric-label">Submit Laporan</span>
                    <strong class="metric-value">{{ summary.reports }}</strong>
                </div>
                <div class="metric-panel">
                    <span class="metric-label">Hapus Sesi</span>
                    <strong class="metric-value">{{ summary.deletes }}</strong>
                </div>
            </div>

            <div class="panel overflow-hidden p-0">
                <div class="border-b border-white/8 px-5 py-5">
                    <div class="eyebrow">Activity Trail</div>
                    <h2 class="mt-2 text-2xl font-semibold text-white">Jejak Aktivitas Pengguna</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm text-sand-100">
                        <thead class="bg-white/5 text-xs uppercase tracking-[0.2em] text-sand-200/55">
                            <tr>
                                <th class="px-4 py-4 font-medium">Waktu</th>
                                <th class="px-4 py-4 font-medium">User</th>
                                <th class="px-4 py-4 font-medium">Aktivitas</th>
                                <th class="px-4 py-4 font-medium">Detail</th>
                                <th class="px-4 py-4 font-medium">IP</th>
                                <th class="px-4 py-4 font-medium">Metadata</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="log in logs" :key="log.id" class="border-t border-white/8 align-top">
                                <td class="px-4 py-4 text-sand-200/72">{{ formatDate(log.created_at) }}</td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-white">{{ log.user.name ?? 'Guest' }}</div>
                                    <div class="text-xs text-sand-200/55">{{ log.user.email ?? '-' }}</div>
                                    <div class="mt-2">
                                        <span class="rounded-full border border-white/10 px-2 py-1 text-[10px] uppercase tracking-[0.18em] text-sand-200/70">
                                            {{ log.user.role ?? 'unknown' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full bg-white/5 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-sand-100">
                                        {{ actionLabels[log.action] ?? log.action }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-sand-200/78">{{ log.description }}</td>
                                <td class="px-4 py-4 text-sand-200/78">{{ log.ip_address ?? '-' }}</td>
                                <td class="px-4 py-4">
                                    <div class="space-y-2 text-xs text-sand-200/72">
                                        <div v-for="(value, key) in log.metadata" :key="key" class="rounded-xl border border-white/8 bg-white/5 px-3 py-2">
                                            <span class="uppercase tracking-[0.18em] text-sand-200/45">{{ key }}</span>
                                            <div class="mt-1 text-sand-100">{{ value ?? '-' }}</div>
                                        </div>
                                        <span v-if="Object.keys(log.metadata).length === 0" class="text-sand-200/45">-</span>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="logs.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-sand-200/60">
                                    Belum ada aktivitas yang tercatat.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
