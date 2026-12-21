<script setup>
import { Head, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import { route } from 'ziggy-js';
import AccountCarousel from '../components/AccountCarousel.vue';
import FilterTabs from '../components/FilterTabs.vue';
import PaginationNav from '../components/PaginationNav.vue';
import EmptyState from '../components/ui/EmptyState.vue';
import AppLayout from '../layouts/AppLayout.vue';

// Filter dan paginasi dilakukan server (?game=slug&halaman=N); `accounts` hanya satu halaman.
const { accounts, games, activeGame, totalCount, availableCount } = defineProps({
    accounts: { type: Object, required: true },
    games: { type: Array, required: true },
    activeGame: { type: String, default: null },
    totalCount: { type: Number, required: true },
    availableCount: { type: Number, required: true },
});

const ALL = 'all';

const tabs = computed(() => [
    { key: ALL, label: 'Semua', count: totalCount },
    ...games.map((game) => ({ key: game.slug, label: game.name, count: game.count })),
]);

// Ganti filter selalu kembali ke halaman 1 (tanpa `halaman`).
function selectGame(key) {
    router.get(route('account.index'), key === ALL ? {} : { game: key }, { preserveState: true, preserveScroll: true, replace: true });
}
</script>

<template>
    <Head title="Stok Akun Game" />

    <AppLayout>
        <div class="border-l-2 border-brand pl-3">
            <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Stok Akun Toko</p>
            <h1 class="font-display text-xl font-bold tracking-tight sm:text-2xl">Stok Akun Game</h1>
            <p class="mt-0.5 text-xs text-muted">{{ availableCount }} akun tersedia · Pembelian dibantu admin via WhatsApp</p>
        </div>

        <FilterTabs
            v-if="tabs.length > 2"
            :model-value="activeGame ?? ALL"
            :tabs="tabs"
            label="Filter game stok akun"
            class="mt-4"
            @update:model-value="selectGame"
        />

        <template v-if="accounts.total">
            <AccountCarousel :slides="accounts.data" grid class="mt-4" />
            <PaginationNav :page="accounts" label="Halaman stok akun" />
        </template>
        <EmptyState
            v-else
            class="mt-5"
            title="Belum ada stok akun"
            description="Akun yang tersedia akan tampil di sini. Cek lagi nanti atau hubungi admin."
        />
    </AppLayout>
</template>
