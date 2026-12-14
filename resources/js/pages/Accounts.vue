<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, shallowRef } from 'vue';
import AccountCarousel from '../components/AccountCarousel.vue';
import FilterTabs from '../components/FilterTabs.vue';
import EmptyState from '../components/ui/EmptyState.vue';
import AppLayout from '../layouts/AppLayout.vue';

const { accounts } = defineProps({
    accounts: { type: Array, required: true },
});

const ALL = 'all';
const activeGame = shallowRef(ALL);

const tabs = computed(() => {
    const counts = new Map();

    for (const account of accounts) {
        counts.set(account.gameName, (counts.get(account.gameName) ?? 0) + 1);
    }

    return [
        { key: ALL, label: 'Semua', count: accounts.length },
        ...[...counts].map(([gameName, count]) => ({ key: gameName, label: gameName, count })),
    ];
});

const filteredAccounts = computed(() => accounts.filter((account) => activeGame.value === ALL || account.gameName === activeGame.value));
</script>

<template>
    <Head title="Stok Akun Game" />

    <AppLayout>
        <div class="border-l-2 border-brand pl-3">
            <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Stok Akun Toko</p>
            <h1 class="font-display text-xl font-bold tracking-tight sm:text-2xl">Stok Akun Game</h1>
            <p class="mt-0.5 text-xs text-muted">{{ filteredAccounts.filter((account) => !account.isSold).length }} akun tersedia · Pembelian dibantu admin via WhatsApp</p>
        </div>

        <FilterTabs v-if="tabs.length > 2" v-model="activeGame" :tabs="tabs" label="Filter game stok akun" class="mt-4" />

        <AccountCarousel v-if="filteredAccounts.length" :slides="filteredAccounts" grid class="mt-4" />
        <EmptyState
            v-else
            class="mt-5"
            title="Belum ada stok akun"
            description="Akun yang tersedia akan tampil di sini. Cek lagi nanti atau hubungi admin."
        />
    </AppLayout>
</template>
