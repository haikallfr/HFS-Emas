<script setup lang="ts">
const props = withDefaults(
    defineProps<{
        title: string;
        description?: string;
        search: string;
        from: string;
        to: string;
        searchPlaceholder?: string;
    }>(),
    {
        description: '',
        searchPlaceholder: 'Cari riwayat...',
    },
);

const emit = defineEmits<{
    (event: 'update:search', value: string): void;
    (event: 'update:from', value: string): void;
    (event: 'update:to', value: string): void;
    (event: 'reset'): void;
}>();
</script>

<template>
    <div class="rounded-[24px] border border-white/10 bg-black/10 p-5">
        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
            <div>
                <div class="eyebrow">Filter History</div>
                <h3 class="mt-2 text-lg font-semibold text-white">{{ props.title }}</h3>
                <p v-if="props.description" class="mt-2 text-sm leading-6 text-sand-200/65">
                    {{ props.description }}
                </p>
            </div>

            <button type="button" class="chip-link" @click="emit('reset')">Reset Filter</button>
        </div>

        <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            <label class="space-y-2">
                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Search</span>
                <input
                    :value="props.search"
                    type="text"
                    :placeholder="props.searchPlaceholder"
                    class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-sm text-white focus:border-amber-300/40 focus:outline-none"
                    @input="emit('update:search', ($event.target as HTMLInputElement).value)"
                />
            </label>

            <label class="space-y-2">
                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Dari Tanggal</span>
                <input
                    :value="props.from"
                    type="date"
                    class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-sm text-white focus:border-amber-300/40 focus:outline-none"
                    @input="emit('update:from', ($event.target as HTMLInputElement).value)"
                />
            </label>

            <label class="space-y-2">
                <span class="text-xs uppercase tracking-[0.18em] text-sand-200/55">Sampai Tanggal</span>
                <input
                    :value="props.to"
                    type="date"
                    class="w-full rounded-2xl border border-white/10 bg-coal-900/80 px-4 py-3 text-sm text-white focus:border-amber-300/40 focus:outline-none"
                    @input="emit('update:to', ($event.target as HTMLInputElement).value)"
                />
            </label>

            <slot />
        </div>
    </div>
</template>
