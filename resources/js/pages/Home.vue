<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, shallowRef } from 'vue';
import AccountCarousel from '../components/AccountCarousel.vue';
import BannerSlideshow from '../components/BannerSlideshow.vue';
import GameCover from '../components/GameCover.vue';
import StoreSearch from '../components/StoreSearch.vue';
import BaseBadge from '../components/ui/BaseBadge.vue';
import BaseButton from '../components/ui/BaseButton.vue';
import EmptyState from '../components/ui/EmptyState.vue';
import LandingLayout from '../layouts/LandingLayout.vue';

const { banners = [], categories, flashSaleItems = [], availableAccounts = [] } = defineProps({
    banners: { type: Array, default: () => [] },
    categories: { type: Array, required: true },
    flashSaleItems: { type: Array, default: () => [] },
    availableAccounts: { type: Array, default: () => [] },
});

const ALL_CATEGORIES = 'all';
const ALL_ACCOUNT_GAMES = 'all';

const activeCategory = shallowRef(ALL_CATEGORIES);
const activeAccountGame = shallowRef(ALL_ACCOUNT_GAMES);

const allGames = computed(() =>
    categories.flatMap((category) => category.games.map((game) => ({ ...game, category: category.slug }))),
);

const categoryTabs = computed(() => [
    { slug: ALL_CATEGORIES, name: 'Semua', count: allGames.value.length },
    ...categories.map((category) => ({
        slug: category.slug,
        name: category.name,
        count: category.games.length,
    })),
]);

const popularGames = computed(() => {
    const popular = allGames.value.filter((game) => game.isPopular);

    return popular.length ? popular : allGames.value.slice(0, 6);
});

const filteredGames = computed(() =>
    allGames.value.filter((game) => activeCategory.value === ALL_CATEGORIES || activeCategory.value === game.category),
);

const hasActiveFilter = computed(() => activeCategory.value !== ALL_CATEGORIES);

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

const freeFireGame = computed(
    () => allGames.value.find((game) => game.slug === 'free-fire' || /free\s*fire/i.test(game.name)) ?? null,
);

const mobileLegendsGame = computed(
    () => allGames.value.find((game) => game.slug === 'mobile-legends' || /mobile\s*legends|mlbb/i.test(game.name)) ?? null,
);

const mlbbAccountGameName = computed(
    () => availableAccounts.find((account) => /mobile\s*legends|mlbb/i.test(account.gameName))?.gameName ?? null,
);

const mlbbAccountCount = computed(
    () => availableAccounts.filter((account) => /mobile\s*legends|mlbb/i.test(account.gameName)).length,
);

const mostSearchedItems = computed(() => [
    {
        key: 'ms-ff',
        label: 'Top Up Free Fire',
        tag: 'Top Up',
        url: freeFireGame.value?.url ?? null,
        query: 'Free Fire',
    },
    {
        key: 'ms-ml',
        label: 'Top Up Mobile Legends',
        tag: 'Top Up',
        url: mobileLegendsGame.value?.url ?? null,
        query: 'Mobile Legends',
    },
    {
        key: 'ms-mlbb-acc',
        label: 'Stok Akun MLBB',
        tag: 'Stok Akun',
        shortcut: mlbbAccountGameName.value ? 'mlbb-accounts' : null,
        query: 'MLBB',
    },
]);

const featuredShortcuts = computed(() => [
    {
        key: 'top-ff',
        title: 'Top Up Free Fire',
        badge: 'Top Up Game',
        subtitle: freeFireGame.value?.publisher ?? 'Top Up Otomatis',
        thumbnailUrl: freeFireGame.value?.thumbnailUrl ?? null,
        initials: 'FF',
        url: freeFireGame.value?.url ?? null,
        href: '#katalog',
    },
    {
        key: 'top-ml',
        title: 'Top Up Mobile Legends',
        badge: 'Top Up Game',
        subtitle: mobileLegendsGame.value?.publisher ?? 'Top Up Otomatis',
        thumbnailUrl: mobileLegendsGame.value?.thumbnailUrl ?? null,
        initials: 'ML',
        url: mobileLegendsGame.value?.url ?? null,
        href: '#katalog',
    },
    {
        key: 'stok-mlbb',
        title: 'Stok Akun MLBB',
        badge: 'Stok Akun',
        subtitle: mlbbAccountCount.value > 0 ? `${mlbbAccountCount.value} akun tersedia` : 'Lihat katalog game',
        thumbnailUrl: mobileLegendsGame.value?.thumbnailUrl ?? null,
        initials: 'ML',
        action: accountSlides.value.length > 0 ? 'mlbb-accounts' : null,
        url: accountSlides.value.length === 0 ? mobileLegendsGame.value?.url ?? null : null,
        href: '#katalog',
    },
]);

const accountGameTabs = computed(() => {
    const counts = new Map();

    for (const slide of accountSlides.value) {
        counts.set(slide.gameName, (counts.get(slide.gameName) ?? 0) + 1);
    }

    const sortedGames = [...counts.entries()]
        .sort(([a], [b]) => {
            const aIsMl = /mobile\s*legends|mlbb/i.test(a);
            const bIsMl = /mobile\s*legends|mlbb/i.test(b);

            if (aIsMl !== bIsMl) {
                return aIsMl ? -1 : 1;
            }

            return 0;
        })
        .map(([name, count]) => ({ key: name, label: name, count }));

    return [{ key: ALL_ACCOUNT_GAMES, label: 'Semua', count: accountSlides.value.length }, ...sortedGames];
});

const filteredAccountSlides = computed(() => {
    if (activeAccountGame.value === ALL_ACCOUNT_GAMES) {
        return accountSlides.value;
    }

    return accountSlides.value.filter((slide) => slide.gameName === activeAccountGame.value);
});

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
        answer: 'Buka halaman Cek Pesanan dari menu CEK PESANAN, lalu masukkan nomor invoice untuk membuka status dan bukti transaksi.',
    },
];

function resetFilters() {
    activeCategory.value = ALL_CATEGORIES;
}

function resetAccountFilter() {
    activeAccountGame.value = ALL_ACCOUNT_GAMES;
}

function focusMlbbAccounts() {
    activeAccountGame.value = mlbbAccountGameName.value ?? ALL_ACCOUNT_GAMES;

    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.getElementById('akun-game')?.scrollIntoView({ behavior: prefersReduced ? 'auto' : 'smooth', block: 'start' });
}

function onSearchShortcut(item) {
    if (item.shortcut === 'mlbb-accounts') {
        focusMlbbAccounts();
    }
}

</script>

<template>
    <Head title="Top up game & akun game" />

    <LandingLayout>
        <template #search>
            <StoreSearch :most-searched="mostSearchedItems" @select-shortcut="onSearchShortcut" />
        </template>

        <!-- 1. Hero: banner atau kartu sapaan -->
        <section class="mx-auto max-w-7xl px-4 pt-4 pb-6 sm:px-6 sm:pt-6 sm:pb-8 lg:px-8">
            <div class="grid">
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
            </div>
        </section>

        <!-- 1b. Paling Dicari: pintasan cepat Top Up Free Fire, Top Up Mobile Legends, dan Stok Akun MLBB -->
        <section id="paling-dicari" aria-labelledby="paling-dicari-title" class="py-3 sm:py-5">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-3.5 flex items-end justify-between gap-4">
                    <div class="border-l-2 border-brand pl-3">
                        <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Paling Dicari</p>
                        <h2 id="paling-dicari-title" class="font-display text-lg font-bold tracking-tight sm:text-xl">Top Game &amp; Stok Akun</h2>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <template v-for="(item, index) in featuredShortcuts" :key="item.key">
                        <button
                            v-if="item.action === 'mlbb-accounts'"
                            type="button"
                            :style="{ '--i': index }"
                            class="focus-ring lift stagger animate-enter group flex min-h-16 w-full cursor-pointer items-center gap-3.5 rounded-lg border border-border bg-surface p-3.5 text-left hover:border-brand-highlight"
                            @click="focusMlbbAccounts"
                        >
                            <img
                                v-if="item.thumbnailUrl"
                                :src="item.thumbnailUrl"
                                :alt="item.title"
                                loading="lazy"
                                decoding="async"
                                class="size-12 shrink-0 rounded-lg border border-border object-cover"
                            />
                            <div
                                v-else
                                class="grid size-12 shrink-0 place-items-center rounded-lg border border-border bg-surface-raised font-display text-sm font-bold text-text/80"
                            >
                                {{ item.initials }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="inline-block font-mono text-[10px] uppercase tracking-[0.14em] text-brand-highlight">{{ item.badge }}</span>
                                <h3 class="truncate font-display text-sm font-bold text-text transition-colors group-hover:text-brand-highlight">
                                    {{ item.title }}
                                </h3>
                                <p class="truncate text-xs text-muted">{{ item.subtitle }}</p>
                            </div>
                        </button>

                        <component
                            v-else
                            :is="item.url ? Link : 'a'"
                            :href="item.url ?? item.href"
                            :style="{ '--i': index }"
                            class="focus-ring lift stagger animate-enter group flex min-h-16 items-center gap-3.5 rounded-lg border border-border bg-surface p-3.5 hover:border-brand-highlight"
                        >
                            <img
                                v-if="item.thumbnailUrl"
                                :src="item.thumbnailUrl"
                                :alt="item.title"
                                loading="lazy"
                                decoding="async"
                                class="size-12 shrink-0 rounded-lg border border-border object-cover"
                            />
                            <div
                                v-else
                                class="grid size-12 shrink-0 place-items-center rounded-lg border border-border bg-surface-raised font-display text-sm font-bold text-text/80"
                            >
                                {{ item.initials }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <span class="inline-block font-mono text-[10px] uppercase tracking-[0.14em] text-brand-highlight">{{ item.badge }}</span>
                                <h3 class="truncate font-display text-sm font-bold text-text transition-colors group-hover:text-brand-highlight">
                                    {{ item.title }}
                                </h3>
                                <p class="truncate text-xs text-muted">{{ item.subtitle }}</p>
                            </div>
                        </component>
                    </template>
                </div>
            </div>
        </section>

        <!-- 2. Flash Sale: deretan kartu produk top up & akun yang saklar flash sale-nya dinyalakan admin -->
        <section v-if="flashSaleItems.length" id="flash-sale" aria-labelledby="flash-sale-title" class="scroll-mt-32 py-5 sm:py-7">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-4 flex items-end justify-between gap-4">
                    <div class="border-l-2 border-brand pl-3">
                        <h2 id="flash-sale-title" class="font-display text-xl font-bold tracking-tight sm:text-2xl">Flash Sale</h2>
                        <p class="mt-0.5 text-xs text-muted">Harga spesial top up &amp; akun game</p>
                    </div>
                    <a href="#katalog" class="focus-ring inline-flex min-h-11 shrink-0 items-center font-mono text-[11px] uppercase tracking-[0.14em] text-brand-highlight hover:text-text">
                        Lihat semua game
                    </a>
                </div>

                <div class="-mx-4 flex snap-x gap-3.5 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:px-0 [&::-webkit-scrollbar]:hidden">
                    <Link
                        v-for="(item, index) in flashSaleItems"
                        :key="`${item.kind}-${item.id}`"
                        :href="item.url"
                        class="focus-ring stagger animate-enter group flex w-56 shrink-0 snap-start flex-col justify-between rounded-lg border border-border bg-surface p-3.5 transition-colors hover:border-brand-highlight sm:w-64"
                        :style="{ '--i': Math.min(index, 10) }"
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
                                <p class="font-mono text-base font-bold text-price">{{ item.price }}</p>
                            </div>
                            <BaseBadge v-if="item.discountPercent" variant="brand">-{{ item.discountPercent }}%</BaseBadge>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <!-- 3. Trending: grid kartu game yang ditandai admin (toggle "Trending" di form Game) -->
        <section v-if="popularGames.length" id="trending" aria-labelledby="trending-title" class="scroll-mt-32 py-5 sm:py-7">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-4 border-l-2 border-brand pl-3">
                    <h2 id="trending-title" class="font-display text-xl font-bold tracking-tight sm:text-2xl">Trending</h2>
                    <p class="mt-0.5 text-xs text-muted">Game yang lagi ramai diisi ulang</p>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-3.5 md:grid-cols-4 lg:grid-cols-6">
                    <Link
                        v-for="(game, index) in popularGames"
                        :key="`popular-${game.slug}`"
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
            </div>
        </section>

        <!-- 4. Katalog semua game top up: tab kategori, grid kartu (pencarian ada di header) -->
        <section id="katalog" aria-labelledby="katalog-title" class="scroll-mt-32 py-5 sm:py-7">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between gap-4">
                    <div class="border-l-2 border-brand pl-3">
                        <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Top Up Otomatis</p>
                        <h2 id="katalog-title" class="font-display text-xl font-bold tracking-tight sm:text-2xl">Top Up Game</h2>
                        <p class="mt-0.5 text-xs text-muted">{{ filteredGames.length }} game tersedia · Proses otomatis setelah bayar</p>
                    </div>
                    <a v-if="accountSlides.length" href="#akun-game" class="focus-ring inline-flex min-h-11 shrink-0 items-center font-mono text-[11px] uppercase tracking-[0.14em] text-brand-highlight hover:text-text">
                        Lihat Stok Akun
                    </a>
                </div>

                <div v-if="categories.length > 1" class="-mx-4 mt-4 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0 [&::-webkit-scrollbar]:hidden" role="group" aria-label="Filter kategori top up game">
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
                        {{ category.name }} ({{ category.count }})
                    </button>
                </div>

                <div v-if="filteredGames.length" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-3.5 md:grid-cols-4 lg:grid-cols-6">
                    <Link
                        v-for="(game, index) in filteredGames"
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

                <EmptyState
                    v-else
                    class="mt-5"
                    :title="hasActiveFilter ? 'Game tidak ditemukan' : 'Katalog belum tersedia'"
                    :description="
                        hasActiveFilter
                            ? 'Belum ada game di kategori yang dipilih.'
                            : 'Daftar game akan tampil di sini setelah ditambahkan oleh admin.'
                    "
                >
                    <BaseButton v-if="hasActiveFilter" variant="secondary" @click="resetFilters">Reset filter</BaseButton>
                </EmptyState>
            </div>
        </section>

        <!-- 5. Stok akun game dijual: filter per game + carousel foto akun -->
        <section v-if="accountSlides.length" id="akun-game" aria-labelledby="akun-game-title" class="scroll-mt-32 py-5 sm:py-7">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-4 flex items-end justify-between gap-4">
                    <div class="border-l-2 border-brand pl-3">
                        <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Stok Akun Toko</p>
                        <h2 id="akun-game-title" class="font-display text-xl font-bold tracking-tight sm:text-2xl">Stok Akun Game</h2>
                        <p class="mt-0.5 text-xs text-muted">{{ filteredAccountSlides.length }} akun tersedia · Pembelian dibantu admin via WhatsApp</p>
                    </div>
                    <a href="#katalog" class="focus-ring inline-flex min-h-11 shrink-0 items-center font-mono text-[11px] uppercase tracking-[0.14em] text-brand-highlight hover:text-text">
                        Lihat Top Up Game
                    </a>
                </div>

                <div v-if="accountGameTabs.length > 2" class="-mx-4 mb-4 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0 [&::-webkit-scrollbar]:hidden" role="group" aria-label="Filter game stok akun">
                    <button
                        v-for="tab in accountGameTabs"
                        :key="tab.key"
                        type="button"
                        :aria-pressed="activeAccountGame === tab.key"
                        class="focus-ring h-11 shrink-0 cursor-pointer rounded-lg border px-4 font-mono text-[11px] uppercase tracking-[0.12em] transition-colors"
                        :class="
                            activeAccountGame === tab.key
                                ? 'border-brand bg-brand font-semibold text-text'
                                : 'border-border bg-surface text-muted hover:border-brand/50 hover:text-text'
                        "
                        @click="activeAccountGame = tab.key"
                    >
                        {{ tab.label }} ({{ tab.count }})
                    </button>
                </div>

                <AccountCarousel v-if="filteredAccountSlides.length" :slides="filteredAccountSlides" />

                <EmptyState
                    v-else
                    class="mt-4"
                    title="Stok akun tidak ditemukan"
                    description="Belum ada stok akun tersedia untuk game yang dipilih."
                >
                    <BaseButton variant="secondary" @click="resetAccountFilter">Reset filter</BaseButton>
                </EmptyState>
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
