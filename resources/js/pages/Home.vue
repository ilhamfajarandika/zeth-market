<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, shallowRef } from 'vue';
import AccountCarousel from '../components/AccountCarousel.vue';
import BannerSlideshow from '../components/BannerSlideshow.vue';
import GameCover from '../components/GameCover.vue';
import BaseBadge from '../components/ui/BaseBadge.vue';
import BaseButton from '../components/ui/BaseButton.vue';
import EmptyState from '../components/ui/EmptyState.vue';
import LandingLayout from '../layouts/LandingLayout.vue';

const { banners = [], categories, flashSaleProducts = [], availableAccounts = [] } = defineProps({
    banners: { type: Array, default: () => [] },
    categories: { type: Array, required: true },
    flashSaleProducts: { type: Array, default: () => [] },
    availableAccounts: { type: Array, default: () => [] },
});

const page = usePage();
const links = computed(() => page.props.links);

const ALL_CATEGORIES = 'all';

const query = shallowRef('');
const activeCategory = shallowRef(ALL_CATEGORIES);
const invoiceNumber = shallowRef('');
const invoiceMessage = shallowRef('');

const categoryTabs = computed(() => [{ slug: ALL_CATEGORIES, name: 'Semua' }, ...categories]);

const allGames = computed(() =>
    categories.flatMap((category) => category.games.map((game) => ({ ...game, category: category.slug }))),
);

const popularGames = computed(() => {
    const popular = allGames.value.filter((game) => game.isPopular);

    return popular.length ? popular : allGames.value.slice(0, 6);
});

const filteredGames = computed(() => {
    const keyword = query.value.toLowerCase().trim();

    return allGames.value.filter(
        (game) =>
            (activeCategory.value === ALL_CATEGORIES || activeCategory.value === game.category) &&
            `${game.name} ${game.publisher ?? ''}`.toLowerCase().includes(keyword),
    );
});

const hasActiveFilter = computed(() => activeCategory.value !== ALL_CATEGORIES || query.value.trim() !== '');

// Foto akun belum punya kolom di database (diisi admin nanti). Sementara memakai gambar banner sebagai contoh.
const accountSlides = computed(() =>
    availableAccounts.map((account, index) => {
        const samplePhoto = banners.length ? banners[index % banners.length].imageUrl : account.gameThumbnailUrl;

        return {
            ...account,
            photoUrl: account.photoUrl ?? samplePhoto ?? null,
            isSample: !account.photoUrl,
        };
    }),
);

const orderFacts = [
    ['Pembayaran', 'QRIS, E-Wallet, VA'],
    ['Proses', 'Otomatis setelah bayar'],
];

const steps = [
    { title: 'Pilih game', text: 'Cari game di katalog, lalu buka halaman game yang kamu mau.' },
    { title: 'Masukkan ID', text: 'Isi User ID, plus Zone ID atau Server bila game memintanya.' },
    { title: 'Pilih nominal', text: 'Tentukan item top up lalu pilih metode pembayaran.' },
    { title: 'Selesai', text: 'Pesanan diteruskan otomatis setelah pembayaran terkonfirmasi.' },
];

const faqs = [
    {
        question: 'Apakah harus daftar akun untuk membeli?',
        answer: 'Tidak. Isi ID game dan kontak WhatsApp saat checkout, lalu bayar.',
    },
    {
        question: 'Berapa lama pesanan diproses?',
        answer: 'Top up diteruskan otomatis setelah pembayaran terkonfirmasi. Status pesanan tampil real-time di halaman invoice.',
    },
    {
        question: 'Apakah bisa membeli akun game?',
        answer: 'Bisa. Akun yang tersedia tampil di bagian Akun Game Dijual dan dibeli langsung melalui WhatsApp admin.',
    },
    {
        question: 'Bagaimana cara cek pesanan?',
        answer: 'Masukkan nomor invoice di kartu Cek Pesanan di bagian atas halaman untuk langsung membuka status dan bukti transaksi.',
    },
];

function resetFilters() {
    query.value = '';
    activeCategory.value = ALL_CATEGORIES;
}

function lookupInvoice() {
    const invoice = invoiceNumber.value.trim().toUpperCase();

    if (!invoice) {
        invoiceMessage.value = 'Masukkan nomor invoice terlebih dahulu.';

        return;
    }

    invoiceMessage.value = '';
    router.visit(`${links.value.invoiceBase}/${encodeURIComponent(invoice)}`);
}
</script>

<template>
    <Head title="Top up game & akun game" />

    <LandingLayout>
        <!-- 1. Hero: komposisi asimetris terkontrol (banner rasio tetap di kiri, panel Cek Pesanan sejajar tinggi di kanan) -->
        <section class="mx-auto max-w-7xl px-4 pt-4 pb-6 sm:px-6 sm:pt-6 sm:pb-8 lg:px-8">
            <div class="grid items-stretch gap-4 lg:grid-cols-[minmax(0,1fr)_336px] lg:gap-5">
                <div class="min-w-0">
                    <BannerSlideshow v-if="banners.length" :banners="banners" framed />
                    <div
                        v-else
                        class="flex h-full min-h-[240px] flex-col justify-between rounded-lg border border-border border-t-2 border-t-brand bg-surface p-6 sm:p-8"
                    >
                        <div>
                            <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Top Up Otomatis</p>
                            <h1 class="mt-2 font-display text-2xl font-bold tracking-tight sm:text-3xl">
                                Top up game instan &amp; akun terkurasi.
                            </h1>
                            <p class="mt-2 max-w-lg text-sm text-muted">
                                Pilih game, masukkan ID, lalu selesaikan pembayaran lewat QRIS, e-wallet, atau Virtual Account.
                            </p>
                        </div>
                        <div class="mt-6">
                            <BaseButton href="#katalog">Lihat Katalog</BaseButton>
                        </div>
                    </div>
                </div>

                <aside
                    id="cek-pesanan"
                    aria-labelledby="cek-title"
                    class="scroll-mt-32 flex flex-col justify-between rounded-lg border border-border border-t-2 border-t-brand bg-surface p-4 sm:p-5"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Lacak Transaksi</p>
                            <span class="font-mono text-[10px] uppercase tracking-[0.14em] text-muted">Invoice</span>
                        </div>
                        <h2 id="cek-title" class="mt-1 font-display text-lg font-bold tracking-tight text-text">Cek Status Pesanan</h2>
                        <p class="mt-1 text-xs text-muted">
                            Masukkan nomor invoice untuk melihat status transaksi.
                        </p>

                        <form class="mt-3 flex flex-col gap-2" @submit.prevent="lookupInvoice">
                            <label class="sr-only" for="invoice-number">Nomor invoice</label>
                            <input
                                id="invoice-number"
                                v-model="invoiceNumber"
                                type="text"
                                autocomplete="off"
                                placeholder="INV261128ABCD1234"
                                class="focus-ring h-11 w-full rounded-md border border-border bg-ground px-3.5 font-mono text-sm tracking-[0.06em] text-text uppercase placeholder:text-muted placeholder:normal-case focus:border-brand-highlight"
                            />
                            <BaseButton type="submit" block size="lg">Cek Pesanan</BaseButton>
                        </form>

                        <p v-if="invoiceMessage" aria-live="polite" class="mt-2 text-xs text-danger">{{ invoiceMessage }}</p>
                    </div>

                    <dl class="mt-3 border-t border-border pt-2.5 text-xs">
                        <div v-for="[label, value] in orderFacts" :key="label" class="flex justify-between gap-4 py-1">
                            <dt class="text-muted">{{ label }}</dt>
                            <dd class="text-right font-medium text-text">{{ value }}</dd>
                        </div>
                    </dl>
                </aside>
            </div>
        </section>

        <!-- 2. Flash Sale: deretan kartu produk horizontal -->
        <section v-if="flashSaleProducts.length" id="flash-sale" aria-labelledby="flash-sale-title" class="scroll-mt-32 py-5 sm:py-7">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-4 flex items-end justify-between gap-4">
                    <div class="border-l-2 border-brand pl-3">
                        <h2 id="flash-sale-title" class="font-display text-xl font-bold tracking-tight sm:text-2xl">Flash Sale</h2>
                        <p class="mt-0.5 text-xs text-muted">Item top up siap proses otomatis</p>
                    </div>
                    <a href="#katalog" class="focus-ring inline-flex min-h-11 shrink-0 items-center font-mono text-[11px] uppercase tracking-[0.14em] text-brand-highlight hover:text-text">
                        Lihat semua game
                    </a>
                </div>

                <div class="-mx-4 flex snap-x gap-3.5 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:px-0 [&::-webkit-scrollbar]:hidden">
                    <Link
                        v-for="item in flashSaleProducts"
                        :key="item.id"
                        :href="item.url"
                        class="focus-ring group flex w-56 shrink-0 snap-start flex-col justify-between rounded-lg border border-border bg-surface p-3.5 transition-colors hover:border-brand-highlight sm:w-64"
                    >
                        <div class="flex items-center gap-3">
                            <img
                                v-if="item.gameThumbnailUrl"
                                :src="item.gameThumbnailUrl"
                                :alt="item.gameName"
                                loading="lazy"
                                decoding="async"
                                class="size-12 shrink-0 rounded-lg border border-border object-cover"
                            />
                            <div
                                v-else
                                class="grid size-12 shrink-0 place-items-center rounded-lg border border-border bg-surface-raised font-display text-sm font-bold text-text/80"
                            >
                                {{ item.gameName.slice(0, 2).toUpperCase() }}
                            </div>
                            <div class="min-w-0">
                                <p class="truncate font-mono text-[10px] uppercase tracking-[0.1em] text-muted">{{ item.gameName }}</p>
                                <h3 class="mt-0.5 truncate font-display text-sm font-bold text-text transition-colors group-hover:text-brand-highlight">
                                    {{ item.name }}
                                </h3>
                            </div>
                        </div>

                        <div class="mt-3.5 flex items-end justify-between gap-2 border-t border-border pt-3">
                            <div>
                                <p v-if="item.strikePrice" class="font-mono text-[11px] text-muted line-through">{{ item.strikePrice }}</p>
                                <p class="font-mono text-sm font-bold text-brand-highlight">{{ item.price }}</p>
                            </div>
                            <BaseBadge v-if="item.discountPercent" variant="brand">-{{ item.discountPercent }}%</BaseBadge>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <!-- 3. Most Searched: grid kartu bergambar game populer -->
        <section v-if="popularGames.length" id="populer" aria-labelledby="populer-title" class="scroll-mt-32 py-5 sm:py-7">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-4 border-l-2 border-brand pl-3">
                    <h2 id="populer-title" class="font-display text-xl font-bold tracking-tight sm:text-2xl">Most Searched</h2>
                    <p class="mt-0.5 text-xs text-muted">Game yang paling sering diisi ulang</p>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-3.5 md:grid-cols-4 lg:grid-cols-6">
                    <Link
                        v-for="game in popularGames"
                        :key="`popular-${game.slug}`"
                        :href="game.url"
                        class="focus-ring group flex flex-col overflow-hidden rounded-lg border border-border bg-surface transition-colors hover:border-brand-highlight"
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
            </div>
        </section>

        <!-- 4. Katalog semua game: pencarian, tab kategori, grid kartu -->
        <section id="katalog" aria-labelledby="katalog-title" class="scroll-mt-32 py-5 sm:py-7">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div class="border-l-2 border-brand pl-3">
                        <h2 id="katalog-title" class="font-display text-xl font-bold tracking-tight sm:text-2xl">Katalog Game</h2>
                        <p class="mt-0.5 text-xs text-muted">{{ allGames.length }} game tersedia</p>
                    </div>

                    <label class="relative w-full sm:w-72">
                        <span class="sr-only">Cari game</span>
                        <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <input
                            v-model="query"
                            type="search"
                            autocomplete="off"
                            spellcheck="false"
                            placeholder="Cari game atau publisher"
                            class="focus-ring h-11 w-full rounded-lg border border-border bg-surface pr-3 pl-9 text-sm text-text placeholder:text-muted focus:border-brand-highlight"
                        />
                    </label>
                </div>

                <div v-if="categories.length > 1" class="-mx-4 mt-4 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0 [&::-webkit-scrollbar]:hidden" role="group" aria-label="Filter kategori">
                    <button
                        v-for="category in categoryTabs"
                        :key="category.slug"
                        type="button"
                        :aria-pressed="activeCategory === category.slug"
                        class="focus-ring h-11 shrink-0 cursor-pointer rounded-lg border px-4 font-mono text-[11px] uppercase tracking-[0.12em] transition-colors"
                        :class="
                            activeCategory === category.slug
                                ? 'border-brand bg-brand font-semibold text-text'
                                : 'border-border bg-surface text-muted hover:border-brand/50 hover:text-text'
                        "
                        @click="activeCategory = category.slug"
                    >
                        {{ category.name }}
                    </button>
                </div>

                <div v-if="filteredGames.length" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-3.5 md:grid-cols-4 lg:grid-cols-6">
                    <Link
                        v-for="game in filteredGames"
                        :key="game.slug"
                        :href="game.url"
                        class="focus-ring group flex flex-col overflow-hidden rounded-lg border border-border bg-surface transition-colors hover:border-brand-highlight"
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

                <EmptyState
                    v-else
                    class="mt-5"
                    :title="hasActiveFilter ? 'Game tidak ditemukan' : 'Katalog belum tersedia'"
                    :description="
                        hasActiveFilter
                            ? 'Tidak ada game yang cocok dengan pencarian atau kategori yang dipilih.'
                            : 'Daftar game akan tampil di sini setelah ditambahkan oleh admin.'
                    "
                >
                    <BaseButton v-if="hasActiveFilter" variant="secondary" @click="resetFilters">Reset filter</BaseButton>
                </EmptyState>
            </div>
        </section>

        <!-- 5. Akun game dijual: carousel foto akun -->
        <section v-if="accountSlides.length" id="akun-game" aria-labelledby="akun-game-title" class="scroll-mt-32 py-5 sm:py-7">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-4 border-l-2 border-brand pl-3">
                    <h2 id="akun-game-title" class="font-display text-xl font-bold tracking-tight sm:text-2xl">Akun Game Dijual</h2>
                    <p class="mt-0.5 text-xs text-muted">Stok akun milik toko, pembelian dibantu admin</p>
                </div>

                <AccountCarousel :slides="accountSlides" />
            </div>
        </section>

        <!-- 6. Cara top up dan FAQ -->
        <section id="faq" aria-labelledby="cara-title" class="scroll-mt-32 py-5 sm:py-7">
            <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
                <div>
                    <h2 id="cara-title" class="mb-4 border-l-2 border-brand pl-3 font-display text-xl font-bold tracking-tight sm:text-2xl">Cara Top Up</h2>
                    <ol class="grid gap-3 sm:grid-cols-2">
                        <li v-for="(step, index) in steps" :key="step.title" class="rounded-lg border border-border bg-surface p-4">
                            <span class="font-mono text-xs font-bold text-brand-highlight">0{{ index + 1 }}</span>
                            <h3 class="mt-2 font-display text-sm font-bold text-text">{{ step.title }}</h3>
                            <p class="mt-1 text-xs leading-relaxed text-muted">{{ step.text }}</p>
                        </li>
                    </ol>
                </div>

                <div>
                    <h2 class="mb-4 border-l-2 border-brand pl-3 font-display text-xl font-bold tracking-tight sm:text-2xl">FAQ</h2>
                    <div class="rounded-lg border border-border bg-surface px-5">
                        <details v-for="faq in faqs" :key="faq.question" class="group border-b border-border last:border-b-0">
                            <summary class="focus-ring flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 py-3 font-display text-sm font-semibold transition-colors group-open:text-brand-highlight [&::-webkit-details-marker]:hidden">
                                {{ faq.question }}
                                <span class="grid size-6 shrink-0 place-items-center rounded-md border border-border text-muted transition-transform group-open:rotate-45 group-open:border-brand group-open:text-brand-highlight" aria-hidden="true">
                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                </span>
                            </summary>
                            <p class="pb-4 text-xs leading-relaxed text-muted">{{ faq.answer }}</p>
                        </details>
                    </div>
                </div>
            </div>
        </section>
    </LandingLayout>
</template>
