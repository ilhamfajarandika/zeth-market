<script setup>
import { Head } from '@inertiajs/vue3';
import { computed, shallowRef } from 'vue';
import FilterTabs from '../components/FilterTabs.vue';
import GameGrid from '../components/GameGrid.vue';
import EmptyState from '../components/ui/EmptyState.vue';
import AppLayout from '../layouts/AppLayout.vue';

const { categories } = defineProps({
    categories: { type: Array, required: true },
});

const ALL = 'all';
const activeCategory = shallowRef(ALL);

const allGames = computed(() => categories.flatMap((category) => category.games.map((game) => ({ ...game, category: category.slug }))));

const tabs = computed(() => [
    { key: ALL, label: 'Semua', count: allGames.value.length },
    ...categories.map((category) => ({ key: category.slug, label: category.name, count: category.games.length })),
]);

const games = computed(() => allGames.value.filter((game) => activeCategory.value === ALL || game.category === activeCategory.value));
</script>

<template>
    <Head title="Top Up Game" />

    <AppLayout>
        <div class="border-l-2 border-brand pl-3">
            <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Top Up Otomatis</p>
            <h1 class="font-display text-xl font-bold tracking-tight sm:text-2xl">Top Up Game</h1>
            <p class="mt-0.5 text-xs text-muted">{{ games.length }} game tersedia · Proses otomatis setelah bayar</p>
        </div>

        <FilterTabs v-if="categories.length > 1" v-model="activeCategory" :tabs="tabs" label="Filter kategori top up game" class="mt-4" />

        <GameGrid v-if="games.length" :games="games" class="mt-4" />
        <EmptyState
            v-else
            class="mt-5"
            title="Game belum tersedia"
            description="Daftar game akan tampil di sini setelah ditambahkan oleh admin."
        />
    </AppLayout>
</template>
