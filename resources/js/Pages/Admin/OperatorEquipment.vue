<script setup lang="ts">
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { reactive } from 'vue';

const props = defineProps<{
    operators: {
        id: number;
        name: string;
        email: string;
        equipment_model: string | null;
    }[];
    equipmentOptions: {
        value: string;
        label: string;
        rate: number;
        group: string;
    }[];
}>();

const formState = reactive(
    Object.fromEntries(
        props.operators.map((operator) => [operator.id, operator.equipment_model ?? '']),
    ) as Record<number, string>,
);

function save(operatorId: number) {
    router.put(
        route('admin.operators.update', operatorId),
        {
            equipment_model: formState[operatorId],
        },
        {
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <Head title="Unit Operator" />

    <AuthenticatedLayout
        title="Unit Operator"
        description="Tetapkan unit alat untuk setiap akun operator. Form operator akan otomatis mengikuti unit yang diatur di sini."
    >
        <section class="space-y-6">
            <div class="panel overflow-hidden p-0">
                <div class="border-b border-white/8 px-5 py-5">
                    <div class="eyebrow">Equipment Mapping</div>
                    <h2 class="mt-2 text-2xl font-semibold text-white">Pengaturan Unit per Operator</h2>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm text-sand-100">
                        <thead class="bg-white/5 text-xs uppercase tracking-[0.2em] text-sand-200/55">
                            <tr>
                                <th class="px-4 py-4 font-medium">Operator</th>
                                <th class="px-4 py-4 font-medium">Email</th>
                                <th class="px-4 py-4 font-medium">Unit Saat Ini</th>
                                <th class="px-4 py-4 font-medium">Atur Unit</th>
                                <th class="px-4 py-4 font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="operator in operators" :key="operator.id" class="border-t border-white/8 align-top">
                                <td class="px-4 py-4 font-semibold text-white">{{ operator.name }}</td>
                                <td class="px-4 py-4 text-sand-200/72">{{ operator.email }}</td>
                                <td class="px-4 py-4">
                                    <span class="rounded-full border border-white/10 px-3 py-1 text-xs uppercase tracking-[0.18em] text-sand-100">
                                        {{ operator.equipment_model ?? 'Belum diatur' }}
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <select
                                        v-model="formState[operator.id]"
                                        class="min-w-[280px] rounded-[18px] border border-white/10 bg-black/20 px-4 py-3 text-sm text-white focus:border-white/20 focus:outline-none focus:ring-0"
                                    >
                                        <option value="" disabled>Pilih unit alat</option>
                                        <option
                                            v-for="option in equipmentOptions"
                                            :key="option.value"
                                            :value="option.value"
                                        >
                                            {{ option.label }} · {{ option.rate }} L/Jam
                                        </option>
                                    </select>
                                </td>
                                <td class="px-4 py-4">
                                    <button
                                        type="button"
                                        class="rounded-full bg-amber-300 px-5 py-3 text-xs font-semibold uppercase tracking-[0.18em] text-coal-950 transition hover:bg-amber-200"
                                        @click="save(operator.id)"
                                    >
                                        Simpan
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="operators.length === 0">
                                <td colspan="5" class="px-4 py-8 text-center text-sand-200/60">
                                    Belum ada akun operator.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </AuthenticatedLayout>
</template>
