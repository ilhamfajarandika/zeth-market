<script setup>
import { Link } from '@inertiajs/vue3';
import { shallowRef } from 'vue';
import BaseBadge from './ui/BaseBadge.vue';

// Foto akun diisi admin nanti (photoUrl). Selama belum ada, pemanggil mengirim foto contoh dan isSample = true.
// `grid`: tampil sebagai kisi (halaman semua akun), bukan jalur geser.
const { slides, grid = false } = defineProps({
    slides: { type: Array, default: () => [] },
    grid: { type: Boolean, default: false },
});

const track = shallowRef(null);

function scrollTrack(direction) {
    const element = track.value;

    if (!element) {
        return;
    }

    const canAnimate = window.matchMedia('(prefers-reduced-motion: no-preference)').matches;

    element.scrollBy({ left: direction * element.clientWidth * 0.85, behavior: canAnimate ? 'smooth' : 'auto' });
}
</script>

<template>
    <div v-if="slides.length" class="relative">
        <ul
            ref="track"
            :class="
                grid
                    ? 'grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3'
                    : '-mx-4 flex snap-x snap-mandatory scroll-px-4 gap-3.5 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:scroll-px-0 sm:px-0 [&::-webkit-scrollbar]:hidden'
            "
            :aria-roledescription="grid ? undefined : 'carousel'"
            aria-label="Akun game dijual"
        >
            <li v-for="(slide, index) in slides" :key="slide.id" :style="{ '--i': Math.min(index, 6) }" class="stagger animate-enter" :class="{ 'w-[82%] shrink-0 snap-start sm:w-[calc((100%-0.875rem)/2)] lg:w-[calc((100%-1.75rem)/3)]': !grid }">
                <article class="group flex h-full flex-col overflow-hidden rounded-lg border border-border bg-surface transition-colors hover:border-brand-highlight">
                    <component :is="slide.url ? Link : 'div'" :href="slide.url" tabindex="-1" aria-hidden="true" class="focus-ring relative block aspect-[16/10] overflow-hidden bg-surface-raised">
                        <img
                            v-if="slide.photoUrl"
                            :src="slide.photoUrl"
                            :alt="`Foto akun ${slide.name}`"
                            loading="lazy"
                            decoding="async"
                            class="size-full object-cover"
                            :class="{ 'opacity-40 grayscale': slide.isSold }"
                        />
                        <div v-else class="grid size-full place-items-center font-display text-3xl font-bold text-text/70" aria-hidden="true">
                            {{ slide.gameName.slice(0, 2).toUpperCase() }}
                        </div>
                        <BaseBadge v-if="slide.isSample" variant="neutral" class="absolute top-2.5 left-2.5 bg-ground/85">
                            Foto contoh
                        </BaseBadge>
                        <span v-if="slide.isSold" class="absolute inset-0 grid place-items-center">
                            <span class="-rotate-6 rounded-md border-2 border-danger bg-ground/80 px-4 py-1.5 font-display text-lg font-bold tracking-[0.2em] text-danger">SOLD OUT</span>
                        </span>
                        <BaseBadge v-else-if="slide.isFlashSale || slide.discountPercent" variant="brand" class="absolute top-2.5 right-2.5 bg-ground/85">
                            {{ [slide.isFlashSale ? 'Flash' : null, slide.discountPercent ? `-${slide.discountPercent}%` : null].filter(Boolean).join(' ') }}
                        </BaseBadge>
                    </component>

                    <div class="flex flex-1 flex-col justify-between gap-3 border-t border-border p-4">
                        <div class="min-w-0">
                            <p class="truncate font-mono text-[10px] uppercase tracking-[0.1em] text-muted">{{ slide.gameName }}</p>
                            <h3 class="mt-0.5 truncate font-display text-base font-bold text-text">
                                <component :is="slide.url ? Link : 'span'" :href="slide.url" class="focus-ring hover:text-brand-highlight">{{ slide.name }}</component>
                            </h3>
                            <p v-if="slide.publicInfo" class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-muted">
                                {{ slide.publicInfo }}
                            </p>
                        </div>
                        <div class="flex items-center justify-between gap-2 border-t border-border pt-3">
                            <div>
                                <p v-if="slide.strikePrice" class="font-mono text-[11px] text-muted line-through">{{ slide.strikePrice }}</p>
                                <p class="font-mono text-base font-bold" :class="slide.isSold ? 'text-muted' : 'text-price'">{{ slide.price }}</p>
                            </div>
                            <a
                                v-if="slide.whatsappUrl"
                                :href="slide.whatsappUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="focus-ring inline-flex min-h-11 items-center rounded-md bg-brand px-3 py-1.5 font-display text-xs font-semibold text-text transition-colors hover:bg-brand-hover"
                            >
                                Beli via WhatsApp
                            </a>
                            <BaseBadge v-else-if="slide.isSold" variant="danger">Sold Out</BaseBadge>
                            <BaseBadge v-else variant="success">Tersedia</BaseBadge>
                        </div>
                    </div>
                </article>
            </li>
        </ul>

        <div v-if="!grid" class="mt-3 hidden items-center justify-end gap-2 sm:flex">
            <button
                type="button"
                class="focus-ring grid size-11 cursor-pointer place-items-center rounded-lg border border-border bg-surface text-muted transition-colors hover:border-brand/60 hover:text-text"
                aria-label="Akun sebelumnya"
                @click="scrollTrack(-1)"
            >
                <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                </svg>
            </button>
            <button
                type="button"
                class="focus-ring grid size-11 cursor-pointer place-items-center rounded-lg border border-border bg-surface text-muted transition-colors hover:border-brand/60 hover:text-text"
                aria-label="Akun berikutnya"
                @click="scrollTrack(1)"
            >
                <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
            </button>
        </div>
    </div>
</template>
