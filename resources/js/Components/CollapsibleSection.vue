<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        sectionKey: string;
        title: string;
        eyebrow?: string;
        description?: string;
        defaultOpen?: boolean;
        compact?: boolean;
    }>(),
    {
        eyebrow: '',
        description: '',
        defaultOpen: false,
        compact: false,
    },
);

const isOpen = ref(props.defaultOpen);
const storageKey = computed(() => `hfs-section-${props.sectionKey}`);

function syncWithHash() {
    if (typeof window === 'undefined') {
        return;
    }

    if (window.location.hash === `#${props.sectionKey}`) {
        isOpen.value = true;
    }
}

function toggle() {
    isOpen.value = !isOpen.value;
}

onMounted(() => {
    const saved = window.localStorage.getItem(storageKey.value);

    if (saved !== null) {
        isOpen.value = saved === 'true';
    }

    syncWithHash();
    window.addEventListener('hashchange', syncWithHash);
});

watch(isOpen, (value) => {
    window.localStorage.setItem(storageKey.value, String(value));
});

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('hashchange', syncWithHash);
    }
});
</script>

<template>
    <section :id="sectionKey" class="panel overflow-hidden p-0">
        <button
            type="button"
            class="flex w-full items-start justify-between gap-4 px-5 py-5 text-left transition hover:bg-white/[0.02] sm:px-6"
            @click="toggle"
        >
            <div class="min-w-0">
                <div v-if="eyebrow" class="eyebrow">{{ eyebrow }}</div>
                <h2 class="mt-2 text-xl font-semibold text-white sm:text-2xl">{{ title }}</h2>
                <p v-if="description" class="mt-2 max-w-3xl text-sm leading-7 text-sand-200/70">
                    {{ description }}
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-3">
                <slot name="meta" />
                <span class="rounded-full border border-white/10 px-3 py-1 text-[10px] uppercase tracking-[0.18em] text-sand-200/60">
                    {{ isOpen ? 'Minimize' : 'Maximize' }}
                </span>
                <span class="flex h-10 w-10 items-center justify-center rounded-full border border-white/10 text-lg text-sand-100">
                    {{ isOpen ? '−' : '+' }}
                </span>
            </div>
        </button>

        <div v-if="isOpen" class="border-t border-white/8 px-5 py-5 sm:px-6" :class="compact ? 'space-y-4' : 'space-y-5'">
            <slot />
        </div>
    </section>
</template>
