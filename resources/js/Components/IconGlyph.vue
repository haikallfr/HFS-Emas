<script setup lang="ts">
withDefaults(
    defineProps<{
        name: string;
        iconClass?: string;
    }>(),
    {
        iconClass: 'h-5 w-5',
    },
);
</script>

<template>
    <svg v-if="name === 'grid'" :class="iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z" stroke-width="1.6" />
    </svg>
    <svg v-else-if="name === 'layers'" :class="iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path d="m12 3 9 4.5L12 12 3 7.5 12 3Z" stroke-width="1.6" />
        <path d="m3 12 9 4.5 9-4.5" stroke-width="1.6" />
        <path d="m3 16.5 9 4.5 9-4.5" stroke-width="1.6" />
    </svg>
    <svg v-else-if="name === 'activity'" :class="iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path d="M3 12h4l2.5-5 4 10 2.5-5H21" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    <svg v-else-if="name === 'archive'" :class="iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path d="M4 7h16v13H4zM3 4h18v3H3zM10 12h4" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    <svg v-else-if="name === 'shield'" :class="iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path d="M12 3 5 6v5c0 5 3.4 8.9 7 10 3.6-1.1 7-5 7-10V6l-7-3Z" stroke-width="1.6" stroke-linejoin="round" />
        <path d="m9.5 12 1.7 1.8L15 10" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    <svg v-else-if="name === 'bar-chart'" :class="iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path d="M4 20V10M10 20V4M16 20v-7M22 20v-4" stroke-width="1.6" stroke-linecap="round" />
    </svg>
    <svg v-else-if="name === 'folder'" :class="iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path d="M3 7.5h6l2 2H21V18a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7.5Z" stroke-width="1.6" stroke-linejoin="round" />
    </svg>
    <svg v-else-if="name === 'chevrons-left'" :class="iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path d="m14.5 7-5 5 5 5M20 7l-5 5 5 5" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    <svg v-else-if="name === 'chevrons-right'" :class="iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path d="m9.5 7 5 5-5 5M4 7l5 5-5 5" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    <svg v-else :class="iconClass" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path d="M12 8.5A3.5 3.5 0 1 0 12 15.5 3.5 3.5 0 0 0 12 8.5Z" stroke-width="1.6" />
        <path d="M19.4 15a1 1 0 0 0 .2 1.1l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1 1 0 0 0-1.1-.2 1 1 0 0 0-.6.9V20a2 2 0 1 1-4 0v-.1a1 1 0 0 0-.6-.9 1 1 0 0 0-1.1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1 1 0 0 0 .2-1.1 1 1 0 0 0-.9-.6H4a2 2 0 1 1 0-4h.1a1 1 0 0 0 .9-.6 1 1 0 0 0-.2-1.1l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1 1 0 0 0 1.1.2 1 1 0 0 0 .6-.9V4a2 2 0 1 1 4 0v.1a1 1 0 0 0 .6.9 1 1 0 0 0 1.1-.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1 1 0 0 0-.2 1.1 1 1 0 0 0 .9.6h.1a2 2 0 1 1 0 4h-.1a1 1 0 0 0-.9.6Z" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
</template>
