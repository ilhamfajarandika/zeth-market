<script setup>
import { Link } from '@inertiajs/vue3';

// Navigasi halaman untuk props paginasi server: { currentPage, lastPage, prevUrl, nextUrl }.
// `only`: prop yang dimuat ulang (partial reload); kosong = muat semua.
defineProps({
    page: { type: Object, required: true },
    only: { type: Array, default: () => [] },
    label: { type: String, default: 'Navigasi halaman' },
});

const buttonClass =
    'focus-ring inline-flex min-h-11 items-center rounded-md border border-border bg-surface px-4 font-mono text-xs uppercase tracking-[0.12em] text-text transition-colors hover:border-brand/60 hover:text-brand-highlight';
const disabledClass = 'inline-flex min-h-11 items-center rounded-md border border-border px-4 font-mono text-xs uppercase tracking-[0.12em] text-muted opacity-45';
</script>

<template>
    <nav v-if="page.lastPage > 1" :aria-label="label" class="mt-6 flex items-center justify-between gap-3">
        <Link v-if="page.prevUrl" :href="page.prevUrl" :only="only" preserve-state :class="buttonClass">Sebelumnya</Link>
        <span v-else :class="disabledClass">Sebelumnya</span>

        <span class="text-center font-mono text-xs text-muted">Halaman {{ page.currentPage }} dari {{ page.lastPage }}</span>

        <Link v-if="page.nextUrl" :href="page.nextUrl" :only="only" preserve-state :class="buttonClass">Berikutnya</Link>
        <span v-else :class="disabledClass">Berikutnya</span>
    </nav>
</template>
