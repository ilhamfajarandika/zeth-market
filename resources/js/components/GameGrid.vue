<script setup>
import { Link } from '@inertiajs/vue3';
import GameCover from './GameCover.vue';

defineProps({
    games: { type: Array, required: true },
});
</script>

<template>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-3.5 md:grid-cols-4 lg:grid-cols-6">
        <Link
            v-for="(game, index) in games"
            :key="game.slug"
            :href="game.url"
            class="focus-ring lift stagger animate-enter group flex flex-col overflow-hidden rounded-lg border border-border bg-surface hover:border-brand-highlight"
            :style="{ '--i': Math.min(index, 10) }"
        >
            <GameCover :game="game" class="aspect-square" />
            <div class="border-t border-border p-3">
                <h3 class="truncate font-display text-sm font-semibold text-text transition-colors group-hover:text-brand-highlight">
                    {{ game.name }}
                </h3>
                <p class="mt-0.5 truncate font-mono text-[10px] uppercase tracking-[0.08em] text-muted">{{ game.publisher }}</p>
            </div>
        </Link>
    </div>
</template>
