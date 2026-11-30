<script setup>
import { Link } from '@inertiajs/vue3';
import { computed, shallowRef } from 'vue';
import BaseBadge from './ui/BaseBadge.vue';

// Foto akun diisi admin (photoUrl & images). Selama belum ada, pemanggil mengirim foto contoh dan isSample = true.
const { slides } = defineProps({
    slides: { type: Array, default: () => [] },
});

const track = shallowRef(null);
const previewAccount = shallowRef(null);
const previewIndex = shallowRef(0);

const previewPhotos = computed(() => {
    if (!previewAccount.value) {
        return [];
    }

    if (previewAccount.value.images?.length) {
        return previewAccount.value.images;
    }

    return previewAccount.value.photoUrl ? [previewAccount.value.photoUrl] : [];
});

function openPreview(slide) {
    previewAccount.value = slide;
    previewIndex.value = 0;
}

function closePreview() {
    previewAccount.value = null;
    previewIndex.value = 0;
}

function stepPreview(delta) {
    const total = previewPhotos.value.length;

    if (total <= 1) {
        return;
    }

    previewIndex.value = (previewIndex.value + delta + total) % total;
}

function scrollTrack(direction) {
    const element = track.value;

    if (!element) {
        return;
    }

    element.scrollBy({ left: direction * element.clientWidth * 0.85, behavior: 'smooth' });
}
</script>

<template>
    <div v-if="slides.length" class="relative">
        <ul
            ref="track"
            class="-mx-4 flex snap-x snap-mandatory gap-3.5 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:px-0 [&::-webkit-scrollbar]:hidden"
            aria-roledescription="carousel"
            aria-label="Akun game dijual"
        >
            <li v-for="slide in slides" :key="slide.id" class="w-[82%] shrink-0 snap-start sm:w-[calc((100%-0.875rem)/2)] lg:w-[calc((100%-1.75rem)/3)]">
                <article class="group flex h-full flex-col overflow-hidden rounded-md border border-border bg-ground transition-colors hover:border-brand-highlight">
                    <button
                        type="button"
                        class="focus-ring relative block aspect-[16/10] w-full cursor-pointer overflow-hidden bg-surface text-left"
                        :aria-label="`Lihat foto akun ${slide.name}`"
                        @click="openPreview(slide)"
                    >
                        <img
                            v-if="slide.photoUrl"
                            :src="slide.photoUrl"
                            :alt="`Foto akun ${slide.name}`"
                            loading="lazy"
                            decoding="async"
                            class="size-full object-cover transition-transform duration-300 group-hover:scale-[1.02]"
                        />
                        <div v-else class="grid size-full place-items-center font-display text-3xl font-bold text-text/70" aria-hidden="true">
                            {{ slide.gameName.slice(0, 2).toUpperCase() }}
                        </div>
                        <BaseBadge v-if="slide.isSample" variant="neutral" class="absolute top-2.5 left-2.5 bg-ground/85">
                            Foto contoh
                        </BaseBadge>
                        <span
                            v-if="slide.images?.length > 1"
                            class="absolute right-2.5 bottom-2.5 rounded-sm border border-border bg-ground/90 px-2 py-0.5 font-mono text-[10px] font-semibold text-text"
                        >
                            1 / {{ slide.images.length }} Foto
                        </span>
                    </button>

                    <div class="flex flex-1 flex-col justify-between gap-3 border-t border-border p-4">
                        <div class="min-w-0">
                            <p class="truncate font-mono text-[10px] uppercase tracking-[0.1em] text-muted">{{ slide.gameName }}</p>
                            <h3 class="mt-0.5 truncate font-display text-base font-bold text-text">
                                <Link :href="slide.url" class="focus-ring hover:text-brand-highlight">{{ slide.name }}</Link>
                            </h3>
                            <p v-if="slide.publicInfo" class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-muted">
                                {{ slide.publicInfo }}
                            </p>
                        </div>
                        <div class="flex items-center justify-between gap-2 border-t border-border pt-3">
                            <p class="font-mono text-sm font-bold text-brand-highlight">{{ slide.price }}</p>
                            <a
                                v-if="slide.whatsappUrl"
                                :href="slide.whatsappUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="focus-ring inline-flex min-h-9 items-center rounded-md bg-brand px-3 py-1.5 font-display text-xs font-semibold text-text transition-colors hover:bg-brand-highlight"
                            >
                                Beli via WhatsApp
                            </a>
                            <BaseBadge v-else variant="success">Tersedia</BaseBadge>
                        </div>
                    </div>
                </article>
            </li>
        </ul>

        <div class="mt-4 hidden items-center justify-end gap-2 sm:flex">
            <button
                type="button"
                class="focus-ring grid size-11 cursor-pointer place-items-center rounded-md border border-border bg-ground text-muted transition-colors hover:border-brand/60 hover:text-text"
                aria-label="Akun sebelumnya"
                @click="scrollTrack(-1)"
            >
                <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                </svg>
            </button>
            <button
                type="button"
                class="focus-ring grid size-11 cursor-pointer place-items-center rounded-md border border-border bg-ground text-muted transition-colors hover:border-brand/60 hover:text-text"
                aria-label="Akun berikutnya"
                @click="scrollTrack(1)"
            >
                <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                </svg>
            </button>
        </div>

        <!-- Modal Galeri Foto Akun + Beli via WhatsApp -->
        <div
            v-if="previewAccount"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4"
            role="dialog"
            aria-modal="true"
            :aria-label="`Detail akun ${previewAccount.name}`"
            @click.self="closePreview"
            @keydown.escape.window="closePreview"
        >
            <div class="w-full max-w-xl overflow-hidden rounded-md border border-border bg-surface">
                <div class="flex items-center justify-between border-b border-border px-4 py-3">
                    <div class="min-w-0">
                        <p class="truncate font-mono text-[10px] uppercase tracking-[0.12em] text-muted">{{ previewAccount.gameName }}</p>
                        <h3 class="truncate font-display text-base font-bold text-text">{{ previewAccount.name }}</h3>
                    </div>
                    <button
                        type="button"
                        class="focus-ring grid size-9 cursor-pointer place-items-center rounded-md border border-border text-muted hover:border-brand-highlight hover:text-text"
                        aria-label="Tutup galeri"
                        @click="closePreview"
                    >
                        <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="relative aspect-[16/10] bg-ground">
                    <img
                        v-if="previewPhotos[previewIndex]"
                        :src="previewPhotos[previewIndex]"
                        :alt="`Foto ${previewIndex + 1} akun ${previewAccount.name}`"
                        class="size-full object-contain"
                    />
                    <template v-if="previewPhotos.length > 1">
                        <button
                            type="button"
                            class="focus-ring absolute top-1/2 left-2 grid size-9 -translate-y-1/2 cursor-pointer place-items-center rounded-md border border-border bg-ground/90 text-text hover:border-brand-highlight"
                            aria-label="Foto sebelumnya"
                            @click="stepPreview(-1)"
                        >
                            ←
                        </button>
                        <button
                            type="button"
                            class="focus-ring absolute top-1/2 right-2 grid size-9 -translate-y-1/2 cursor-pointer place-items-center rounded-md border border-border bg-ground/90 text-text hover:border-brand-highlight"
                            aria-label="Foto berikutnya"
                            @click="stepPreview(1)"
                        >
                            →
                        </button>
                    </template>
                </div>

                <div v-if="previewPhotos.length > 1" class="flex gap-2 overflow-x-auto border-t border-border bg-ground p-2.5">
                    <button
                        v-for="(url, idx) in previewPhotos"
                        :key="url"
                        type="button"
                        class="focus-ring size-14 shrink-0 cursor-pointer overflow-hidden rounded-sm border transition-colors"
                        :class="idx === previewIndex ? 'border-brand-highlight' : 'border-border opacity-60 hover:opacity-100'"
                        @click="previewIndex = idx"
                    >
                        <img :src="url" :alt="`Thumbnail ${idx + 1}`" class="size-full object-cover" />
                    </button>
                </div>

                <div class="flex flex-col gap-3 border-t border-border p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p v-if="previewAccount.publicInfo" class="text-xs text-muted">{{ previewAccount.publicInfo }}</p>
                        <p class="mt-1 font-mono text-base font-bold text-brand-highlight">{{ previewAccount.price }}</p>
                    </div>
                    <a
                        v-if="previewAccount.whatsappUrl"
                        :href="previewAccount.whatsappUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="focus-ring inline-flex h-11 shrink-0 items-center justify-center rounded-md bg-brand px-4 font-display text-xs font-bold text-text transition-colors hover:bg-brand-hover"
                    >
                        Beli via WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>
</template>
