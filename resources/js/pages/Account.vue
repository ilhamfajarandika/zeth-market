<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, shallowRef, useTemplateRef, watch } from 'vue';
import BaseBadge from '../components/ui/BaseBadge.vue';
import BaseButton from '../components/ui/BaseButton.vue';
import AppLayout from '../layouts/AppLayout.vue';

const { account } = defineProps({
    account: { type: Object, required: true },
});

const lightbox = useTemplateRef('lightbox');
const activeImageIndex = shallowRef(0);
const activeImage = computed(() => account.images[activeImageIndex.value] ?? null);

function showImage(step) {
    const total = account.images.length;

    activeImageIndex.value = (activeImageIndex.value + step + total) % total;
}

// Zoom foto di lightbox: tombol +/-, roda mouse, cubit dua jari, ketuk dua kali, dan geser saat diperbesar.
const MAX_ZOOM = 4;
const DOUBLE_TAP_MS = 300;
const TAP_MOVE_LIMIT = 10;
const viewport = useTemplateRef('viewport');
const zoom = shallowRef(1);
const offset = shallowRef({ x: 0, y: 0 });
const activePointers = new Map();
let dragStart = null;
let pinchStart = null;
let tapStart = null;
let lastTapAt = 0;

function clampOffset(x, y, scale) {
    const element = viewport.value;

    if (!element) {
        return { x: 0, y: 0 };
    }

    const maxX = (element.clientWidth * (scale - 1)) / 2;
    const maxY = (element.clientHeight * (scale - 1)) / 2;

    return { x: Math.min(maxX, Math.max(-maxX, x)), y: Math.min(maxY, Math.max(-maxY, y)) };
}

// Titik layar (clientX/Y) menjadi koordinat terhadap pusat area foto; zoom menjaga titik itu tetap di bawah jari/kursor.
function focalPoint(clientX, clientY) {
    const rect = viewport.value?.getBoundingClientRect();

    return rect ? { x: clientX - rect.left - rect.width / 2, y: clientY - rect.top - rect.height / 2 } : { x: 0, y: 0 };
}

function setZoom(next, focal = { x: 0, y: 0 }) {
    const scale = Math.min(MAX_ZOOM, Math.max(1, next));
    const ratio = scale / zoom.value;

    zoom.value = scale;
    offset.value =
        scale === 1
            ? { x: 0, y: 0 }
            : clampOffset(focal.x - (focal.x - offset.value.x) * ratio, focal.y - (focal.y - offset.value.y) * ratio, scale);
}

function resetZoom() {
    setZoom(1);
}

function onWheel(event) {
    setZoom(zoom.value * (event.deltaY < 0 ? 1.2 : 1 / 1.2), focalPoint(event.clientX, event.clientY));
}

function startDrag(point) {
    dragStart = { x: point.x, y: point.y, offsetX: offset.value.x, offsetY: offset.value.y };
}

function onPointerDown(event) {
    event.currentTarget.setPointerCapture(event.pointerId);
    activePointers.set(event.pointerId, { x: event.clientX, y: event.clientY });

    if (activePointers.size === 2) {
        const [a, b] = [...activePointers.values()];

        pinchStart = { distance: Math.hypot(a.x - b.x, a.y - b.y), zoom: zoom.value };
        dragStart = null;
        tapStart = null;
    } else {
        startDrag({ x: event.clientX, y: event.clientY });
        tapStart = { x: event.clientX, y: event.clientY };
    }
}

function onPointerMove(event) {
    if (!activePointers.has(event.pointerId)) {
        return;
    }

    activePointers.set(event.pointerId, { x: event.clientX, y: event.clientY });

    if (pinchStart && activePointers.size === 2) {
        const [a, b] = [...activePointers.values()];

        setZoom((pinchStart.zoom * Math.hypot(a.x - b.x, a.y - b.y)) / pinchStart.distance, focalPoint((a.x + b.x) / 2, (a.y + b.y) / 2));
    } else if (dragStart && zoom.value > 1) {
        offset.value = clampOffset(dragStart.offsetX + event.clientX - dragStart.x, dragStart.offsetY + event.clientY - dragStart.y, zoom.value);
    }
}

// Ketuk dua kali dideteksi sendiri (bukan event dblclick) supaya sama di mouse dan layar sentuh.
function onPointerEnd(event) {
    const isTap = tapStart && activePointers.size === 1 && Math.hypot(event.clientX - tapStart.x, event.clientY - tapStart.y) < TAP_MOVE_LIMIT;

    activePointers.delete(event.pointerId);
    pinchStart = null;
    dragStart = null;

    if (event.type === 'pointerup' && isTap) {
        const now = event.timeStamp;

        if (now - lastTapAt < DOUBLE_TAP_MS) {
            setZoom(zoom.value > 1 ? 1 : 2.5, focalPoint(event.clientX, event.clientY));
            lastTapAt = 0;
        } else {
            lastTapAt = now;
        }
    }

    tapStart = null;

    if (activePointers.size === 1) {
        startDrag([...activePointers.values()][0]);
    }
}

// Ganti foto atau tutup lightbox selalu mulai dari ukuran asli.
watch(activeImageIndex, resetZoom);

function onLightboxKeydown(event) {
    if (['+', '='].includes(event.key)) {
        setZoom(zoom.value * 1.25);
    } else if (['-', '_'].includes(event.key)) {
        setZoom(zoom.value / 1.25);
    } else if (event.key === '0') {
        resetZoom();
    } else if (account.images.length > 1 && ['ArrowLeft', 'ArrowRight'].includes(event.key)) {
        showImage(event.key === 'ArrowRight' ? 1 : -1);
    }
}

// Safari belum mendukung closedby="any": klik di backdrop mengenai <dialog> itu sendiri (tanpa padding).
function closeOnBackdrop(event) {
    if (event.target === lightbox.value) {
        lightbox.value.close();
    }
}
</script>

<template>
    <Head :title="account.name" />

    <AppLayout>
        <section class="mx-auto grid max-w-6xl gap-6 py-6 sm:py-10 lg:grid-cols-[2fr_1fr]" aria-labelledby="account-title">
            <div>
                <component
                    :is="activeImage ? 'button' : 'div'"
                    :type="activeImage ? 'button' : undefined"
                    :aria-label="activeImage ? 'Perbesar foto akun' : undefined"
                    class="focus-ring group relative overflow-hidden rounded-lg border border-border bg-surface-raised"
                    :class="activeImage ? 'mx-auto flex w-fit max-w-full cursor-zoom-in' : 'block aspect-[16/10] w-full'"
                    @click="activeImage && lightbox.showModal()"
                >
                    <!-- Kotak mengikuti ukuran foto (tanpa bingkai kosong); tinggi dibatasi agar tidak melebihi layar. -->
                    <img v-if="activeImage" :src="activeImage" :alt="`Foto akun ${account.name}`" decoding="async" fetchpriority="high" class="block h-auto max-h-[70vh] w-auto max-w-full" />
                    <div v-else class="grid size-full place-items-center font-display text-4xl font-bold text-text/70" aria-hidden="true">
                        {{ account.gameName.slice(0, 2).toUpperCase() }}
                    </div>
                    <span
                        v-if="account.isSold"
                        class="absolute top-2.5 left-2.5 -rotate-3 rounded-md border-2 border-danger bg-ground/85 px-3 py-1 font-display text-sm font-bold tracking-[0.2em] text-danger"
                    >SOLD OUT</span>
                    <span
                        v-if="activeImage"
                        class="absolute right-2.5 bottom-2.5 inline-flex items-center gap-1.5 rounded-sm bg-ground/85 px-2 py-1 font-mono text-[10px] uppercase tracking-[0.12em] text-text"
                        aria-hidden="true"
                    >
                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.2-5.2m0 0A7.5 7.5 0 1 0 5.2 5.2a7.5 7.5 0 0 0 10.6 10.6ZM10.5 7.5v6m3-3h-6" />
                        </svg>
                        Perbesar
                    </span>
                </component>

                <ul v-if="account.images.length > 1" class="mt-3 flex gap-2 overflow-x-auto" aria-label="Pilih foto akun">
                    <li v-for="(image, index) in account.images" :key="image" class="shrink-0">
                        <button
                            type="button"
                            class="focus-ring block size-20 cursor-pointer overflow-hidden rounded-md border bg-surface-raised sm:size-24"
                            :class="index === activeImageIndex ? 'border-brand-highlight' : 'border-border'"
                            :aria-label="`Lihat foto ${index + 1}`"
                            :aria-pressed="index === activeImageIndex"
                            @click="activeImageIndex = index"
                        >
                            <img :src="image" alt="" loading="lazy" decoding="async" class="size-full object-cover" />
                        </button>
                    </li>
                </ul>
            </div>

            <div class="flex flex-col gap-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <BaseBadge v-if="account.isSold" variant="danger" dot>Sold Out</BaseBadge>
                        <BaseBadge v-else variant="success" dot>Tersedia</BaseBadge>
                        <p class="flex items-center gap-1.5 font-mono text-[10px] uppercase tracking-[0.1em] text-muted">
                            <img v-if="account.gameThumbnailUrl" :src="account.gameThumbnailUrl" alt="" class="size-5 rounded-sm object-cover" />
                            <Link v-if="account.gameUrl" :href="account.gameUrl" class="focus-ring hover:text-brand-highlight">{{ account.gameName }}</Link>
                            <template v-else>{{ account.gameName }}</template>
                        </p>
                    </div>
                    <h1 id="account-title" class="mt-2 font-display text-2xl font-bold tracking-tight text-text">{{ account.name }}</h1>
                </div>

                <div v-if="account.publicInfoHtml">
                    <h2 class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Deskripsi akun</h2>
                    <!-- Aman: HTML disanitasi di server (RichContentRenderer::toHtml) sebelum dikirim. -->
                    <div
                        class="mt-2 text-sm leading-relaxed text-muted [&_a]:text-brand-highlight [&_a]:underline [&_h2]:mt-3 [&_h2]:font-display [&_h2]:text-base [&_h2]:font-bold [&_h2]:text-text [&_h3]:mt-3 [&_h3]:font-display [&_h3]:font-bold [&_h3]:text-text [&_li]:mt-1 [&_ol]:list-decimal [&_ol]:pl-5 [&_p+p]:mt-2 [&_strong]:text-text [&_ul]:list-disc [&_ul]:pl-5"
                        v-html="account.publicInfoHtml"
                    ></div>
                </div>

                <div class="border-y border-border py-3">
                    <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        <p class="font-mono text-2xl font-bold" :class="account.isSold ? 'text-muted' : 'text-price'">{{ account.price }}</p>
                        <p v-if="account.strikePrice" class="font-mono text-sm text-muted line-through">{{ account.strikePrice }}</p>
                        <BaseBadge v-if="account.discountPercent" variant="brand">-{{ account.discountPercent }}%</BaseBadge>
                        <BaseBadge v-if="account.isFlashSale && !account.isSold" variant="brand">Flash Sale</BaseBadge>
                    </div>
                </div>

                <BaseButton v-if="account.whatsappUrl" :href="account.whatsappUrl" target="_blank" rel="noopener noreferrer" block size="lg">
                    Beli via WhatsApp
                </BaseButton>
                <p v-if="account.isSold" class="text-xs leading-relaxed text-muted">
                    Akun ini sudah terjual. Foto dan deskripsi tetap ditampilkan sebagai arsip.
                </p>
                <p v-else class="text-xs leading-relaxed text-muted">
                    Akun dijual manual oleh admin. Hubungi admin untuk memastikan akun masih tersedia dan menanyakan cara pembayaran.
                </p>
            </div>
        </section>

        <dialog
            ref="lightbox"
            closedby="any"
            aria-label="Foto akun diperbesar"
            class="m-0 h-dvh max-h-none w-dvw max-w-none overscroll-contain bg-transparent p-0 text-text backdrop:overflow-hidden backdrop:overscroll-contain backdrop:bg-black/90 open:flex open:flex-col"
            @click="closeOnBackdrop"
            @keydown="onLightboxKeydown"
            @close="resetZoom"
        >
            <button
                type="button"
                class="focus-ring absolute top-3 right-3 z-10 grid size-11 cursor-pointer place-items-center rounded-md border border-border bg-surface text-lg hover:border-brand/60"
                aria-label="Tutup"
                autofocus
                @click="lightbox.close()"
            >
                ✕
            </button>

            <!-- Area foto: mengisi sisa layar di atas bilah bawah; ketuk ruang kosong untuk menutup. -->
            <div class="flex min-h-0 flex-1 items-center justify-center p-3" @click.self="lightbox.close()">
                <!-- touch-none: gerakan jari dipakai untuk geser dan cubit, bukan scroll halaman. -->
                <div
                    v-if="activeImage"
                    ref="viewport"
                    class="touch-none overflow-hidden rounded-md"
                    :class="zoom > 1 ? 'cursor-grab active:cursor-grabbing' : 'cursor-zoom-in'"
                    @wheel.prevent="onWheel"
                    @pointerdown="onPointerDown"
                    @pointermove="onPointerMove"
                    @pointerup="onPointerEnd"
                    @pointercancel="onPointerEnd"
                >
                    <img
                        :src="activeImage"
                        :alt="`Foto ${activeImageIndex + 1} dari ${account.images.length} akun ${account.name}`"
                        draggable="false"
                        class="block max-h-[calc(100dvh-11rem)] max-w-[calc(100dvw-1.5rem)] select-none"
                        :style="{ transform: `translate(${offset.x}px, ${offset.y}px) scale(${zoom})` }"
                    />
                </div>
            </div>

            <!-- Bilah navigasi di bawah layar: harga, beli via WhatsApp, zoom, dan ganti foto. -->
            <div class="w-full border-t border-border bg-ground px-3 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                <div class="mx-auto flex max-w-2xl flex-col gap-2.5">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p v-if="account.strikePrice" class="font-mono text-[11px] text-muted line-through">{{ account.strikePrice }}</p>
                            <p class="truncate font-mono text-lg font-bold text-price">{{ account.price }}</p>
                        </div>
                        <BaseButton v-if="account.whatsappUrl" :href="account.whatsappUrl" target="_blank" rel="noopener noreferrer" class="shrink-0">
                            Beli via WhatsApp
                        </BaseButton>
                        <BaseBadge v-else-if="account.isSold" variant="danger">Sold Out</BaseBadge>
                    </div>

                    <div class="flex items-center justify-center gap-2">
                        <button
                            type="button"
                            class="focus-ring min-h-11 min-w-11 cursor-pointer rounded-md border border-border bg-surface px-3 text-lg font-semibold hover:border-brand/60 disabled:cursor-not-allowed disabled:opacity-45"
                            aria-label="Perkecil foto"
                            :disabled="zoom <= 1"
                            @click="setZoom(zoom / 1.5)"
                        >
                            −
                        </button>
                        <button
                            type="button"
                            class="focus-ring min-h-11 min-w-14 cursor-pointer rounded-md border border-border bg-surface px-2 font-mono text-xs hover:border-brand/60"
                            aria-label="Kembalikan ukuran asli"
                            @click="resetZoom"
                        >
                            {{ Math.round(zoom * 100) }}%
                        </button>
                        <button
                            type="button"
                            class="focus-ring min-h-11 min-w-11 cursor-pointer rounded-md border border-border bg-surface px-3 text-lg font-semibold hover:border-brand/60 disabled:cursor-not-allowed disabled:opacity-45"
                            aria-label="Perbesar foto"
                            :disabled="zoom >= MAX_ZOOM"
                            @click="setZoom(zoom * 1.5)"
                        >
                            +
                        </button>
                        <template v-if="account.images.length > 1">
                            <span class="mx-1 h-6 w-px bg-border" aria-hidden="true"></span>
                            <button
                                type="button"
                                class="focus-ring min-h-11 min-w-11 cursor-pointer rounded-md border border-border bg-surface px-3 text-lg font-semibold hover:border-brand/60"
                                aria-label="Foto sebelumnya"
                                @click="showImage(-1)"
                            >
                                ‹
                            </button>
                            <p class="min-w-10 text-center font-mono text-xs text-text" aria-live="polite">{{ activeImageIndex + 1 }} / {{ account.images.length }}</p>
                            <button
                                type="button"
                                class="focus-ring min-h-11 min-w-11 cursor-pointer rounded-md border border-border bg-surface px-3 text-lg font-semibold hover:border-brand/60"
                                aria-label="Foto berikutnya"
                                @click="showImage(1)"
                            >
                                ›
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </dialog>
    </AppLayout>
</template>
