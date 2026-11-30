<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, shallowRef } from 'vue';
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
const invoiceForm = useForm({
    invoice: '',
});
const nowMs = shallowRef(Date.now());
let countdownTimer = null;

onMounted(() => {
    countdownTimer = window.setInterval(() => {
        nowMs.value = Date.now();
    }, 1000);
});

onBeforeUnmount(() => {
    if (countdownTimer !== null) {
        window.clearInterval(countdownTimer);
        countdownTimer = null;
    }
});

function formatCountdown(isoString) {
    if (!isoString) {
        return null;
    }

    const diffSeconds = Math.floor((Date.parse(isoString) - nowMs.value) / 1000);

    if (Number.isNaN(diffSeconds) || diffSeconds <= 0) {
        return null;
    }

    const days = Math.floor(diffSeconds / 86400);
    const hours = Math.floor((diffSeconds % 86400) / 3600);
    const minutes = Math.floor((diffSeconds % 3600) / 60);
    const seconds = diffSeconds % 60;
    const pad = (value) => String(value).padStart(2, '0');
    const time = `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;

    return days > 0 ? `${days}h ${time}` : time;
}

const flashSaleCountdown = computed(() => {
    const activeEndTimes = flashSaleProducts
        .map((item) => Date.parse(item.flashSaleUntil))
        .filter((timestamp) => !Number.isNaN(timestamp) && timestamp > nowMs.value)
        .sort((a, b) => a - b);

    if (!activeEndTimes.length) {
        return null;
    }

    return formatCountdown(new Date(activeEndTimes[0]).toISOString());
});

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
    invoiceForm.clearErrors('invoice');
    const invoice = invoiceForm.invoice.trim().toUpperCase();

    if (!invoice) {
        invoiceForm.setError('invoice', 'Nomor invoice wajib diisi.');

        return;
    }

    if (!/^[A-Z0-9-]{4,50}$/.test(invoice)) {
        invoiceForm.setError('invoice', 'Format nomor invoice minimal 4 karakter huruf, angka, atau tanda hubung.');

        return;
    }

    invoiceForm.invoice = invoice;

    if (links.value.invoiceLookup) {
        invoiceForm.post(links.value.invoiceLookup, { preserveScroll: true });

        return;
    }

    router.visit(`${links.value.invoiceBase}/${encodeURIComponent(invoice)}`);
}
</script>

<template>
    <Head title="Top up game & akun game" />

    <LandingLayout>
        <!-- 1. Hero: banner rasio utuh di kiri, panel Lacak Pesanan sejajar tinggi di kanan -->
        <section class="mx-auto max-w-7xl px-4 pt-5 pb-8 sm:px-6 sm:pt-7 sm:pb-10 lg:px-8">
            <div class="grid items-stretch gap-5 lg:grid-cols-[minmax(0,1fr)_340px]">
                <div class="min-w-0">
                    <BannerSlideshow v-if="banners.length" :banners="banners" framed />
                    <div
                        v-else
                        class="flex h-full min-h-[260px] flex-col justify-between rounded-md border border-border bg-surface p-6 sm:p-8"
                    >
                        <div>
                            <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-muted">00 / STOREFRONT</p>
                            <h1 class="mt-3 font-display text-3xl font-bold tracking-tight sm:text-4xl">
                                Top up game instan &amp; akun terkurasi.
                            </h1>
                            <p class="mt-2.5 max-w-lg text-sm leading-relaxed text-muted">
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
                    class="scroll-mt-32 flex flex-col justify-between rounded-md border border-border bg-surface p-5"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2 border-b border-border pb-3">
                            <h2 id="cek-title" class="font-display text-base font-bold tracking-tight text-text">Lacak Pesanan</h2>
                            <span class="font-mono text-[10px] uppercase tracking-[0.16em] text-muted">INVOICE</span>
                        </div>
                        <p class="mt-3 text-xs leading-relaxed text-muted">
                            Masukkan nomor invoice untuk memantau status proses dan bukti bayar.
                        </p>

                        <form class="mt-4 flex flex-col gap-2.5" novalidate @submit.prevent="lookupInvoice">
                            <label class="sr-only" for="invoice-number">Nomor invoice</label>
                            <input
                                id="invoice-number"
                                v-model="invoiceForm.invoice"
                                type="text"
                                autocomplete="off"
                                maxlength="50"
                                placeholder="INV261128ABCD1234"
                                :aria-invalid="Boolean(invoiceForm.errors.invoice)"
                                class="focus-ring h-11 w-full rounded-md border bg-ground px-3.5 font-mono text-sm tracking-[0.06em] text-text uppercase placeholder:text-muted placeholder:normal-case focus:border-brand-highlight"
                                :class="invoiceForm.errors.invoice ? 'border-danger' : 'border-border'"
                                @input="invoiceForm.clearErrors('invoice')"
                            />
                            <BaseButton type="submit" block size="lg" :disabled="invoiceForm.processing">
                                {{ invoiceForm.processing ? 'Mencari…' : 'Cek Pesanan' }}
                            </BaseButton>
                        </form>

                        <p v-if="invoiceForm.errors.invoice" aria-live="polite" class="mt-2 text-xs text-danger">
                            {{ invoiceForm.errors.invoice }}
                        </p>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-border pt-3 text-xs">
                        <div v-for="[label, value] in orderFacts" :key="label">
                            <dt class="font-mono text-[10px] uppercase tracking-[0.12em] text-muted">{{ label }}</dt>
                            <dd class="mt-0.5 font-medium text-text">{{ value }}</dd>
                        </div>
                    </dl>
                </aside>
            </div>
        </section>

        <!-- 2. Flash Sale: pita surface penuh yang kontras dengan ground -->
        <section v-if="flashSaleProducts.length" id="flash-sale" aria-labelledby="flash-sale-title" class="scroll-mt-32 border-y border-border bg-surface py-8 sm:py-10">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-5 flex flex-wrap items-end justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <div>
                            <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Promo Aktif</p>
                            <h2 id="flash-sale-title" class="mt-1 font-display text-xl font-bold tracking-tight sm:text-2xl">Flash Sale</h2>
                        </div>
                        <div
                            v-if="flashSaleCountdown"
                            class="inline-flex items-center gap-2 rounded-md border border-brand/40 bg-ground px-3 py-1.5 font-mono text-xs tabular-nums text-text"
                            aria-label="Sisa waktu Flash Sale"
                        >
                            <span class="text-[10px] uppercase tracking-[0.12em] text-muted">Berakhir</span>
                            <span class="font-bold text-brand-highlight">{{ flashSaleCountdown }}</span>
                        </div>
                    </div>
                    <a href="#katalog" class="focus-ring inline-flex min-h-11 shrink-0 items-center font-mono text-[11px] uppercase tracking-[0.14em] text-muted transition-colors hover:text-text">
                        Semua game →
                    </a>
                </div>

                <div class="-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:px-0 [&::-webkit-scrollbar]:hidden">
                    <Link
                        v-for="item in flashSaleProducts"
                        :key="item.id"
                        :href="item.url"
                        class="focus-ring group flex w-64 shrink-0 snap-start items-center gap-3.5 rounded-md border border-border bg-ground p-3.5 transition-colors hover:border-brand-highlight sm:w-72"
                    >
                        <img
                            v-if="item.gameThumbnailUrl"
                            :src="item.gameThumbnailUrl"
                            :alt="item.gameName"
                            loading="lazy"
                            decoding="async"
                            class="size-14 shrink-0 rounded-md border border-border object-cover"
                        />
                        <div
                            v-else
                            class="grid size-14 shrink-0 place-items-center rounded-md border border-border bg-surface-raised font-display text-sm font-bold text-text/80"
                        >
                            {{ item.gameName.slice(0, 2).toUpperCase() }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate font-mono text-[10px] uppercase tracking-[0.1em] text-muted">{{ item.gameName }}</p>
                                <BaseBadge v-if="item.discountPercent" variant="brand" class="shrink-0">-{{ item.discountPercent }}%</BaseBadge>
                            </div>
                            <h3 class="mt-0.5 truncate font-display text-sm font-bold text-text transition-colors group-hover:text-brand-highlight">
                                {{ item.name }}
                            </h3>
                            <div class="mt-1.5 flex items-baseline gap-2">
                                <p class="font-mono text-sm font-bold text-brand-highlight">{{ item.price }}</p>
                                <p v-if="item.strikePrice" class="font-mono text-[11px] text-muted line-through">{{ item.strikePrice }}</p>
                            </div>
                            <p
                                v-if="formatCountdown(item.flashSaleUntil)"
                                class="mt-1 font-mono text-[10px] tabular-nums text-muted"
                            >
                                Sisa {{ formatCountdown(item.flashSaleUntil) }}
                            </p>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <!-- 3. Most Searched: poster artwork tanpa border kotak kaku -->
        <section v-if="popularGames.length" id="populer" aria-labelledby="populer-title" class="scroll-mt-32 py-10 sm:py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-6 flex items-end justify-between gap-4">
                    <div>
                        <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-muted">Populer</p>
                        <h2 id="populer-title" class="mt-1 font-display text-xl font-bold tracking-tight sm:text-2xl">Most Searched</h2>
                    </div>
                    <p class="hidden text-xs text-muted sm:block">Game yang paling sering diisi ulang</p>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 md:grid-cols-4 lg:grid-cols-6">
                    <Link
                        v-for="game in popularGames"
                        :key="`popular-${game.slug}`"
                        :href="game.url"
                        class="focus-ring group relative aspect-[4/5] overflow-hidden rounded-md border border-border bg-surface transition-colors hover:border-brand-highlight"
                    >
                        <GameCover :game="game" class="size-full transition-transform duration-300 group-hover:scale-[1.03]" />
                        <div
                            aria-hidden="true"
                            class="pointer-events-none absolute inset-x-0 bottom-0 h-2/3 bg-gradient-to-t from-ground via-ground/75 to-transparent"
                        />
                        <div class="absolute inset-x-0 bottom-0 p-3">
                            <p class="truncate font-mono text-[10px] uppercase tracking-[0.1em] text-muted">{{ game.publisher }}</p>
                            <h3 class="mt-0.5 truncate font-display text-sm font-bold text-text transition-colors group-hover:text-brand-highlight">
                                {{ game.name }}
                            </h3>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <!-- 4. Katalog Game: direktori fungsional ringkas di atas pita surface -->
        <section id="katalog" aria-labelledby="katalog-title" class="scroll-mt-32 border-t border-border bg-surface py-10 sm:py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-muted">Direktori</p>
                        <h2 id="katalog-title" class="mt-1 font-display text-xl font-bold tracking-tight sm:text-2xl">
                            Katalog Game <span class="font-mono text-sm font-normal text-muted">({{ allGames.length }})</span>
                        </h2>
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
                            class="focus-ring h-11 w-full rounded-md border border-border bg-ground pr-3 pl-9 text-sm text-text placeholder:text-muted focus:border-brand-highlight"
                        />
                    </label>
                </div>

                <div v-if="categories.length > 1" class="-mx-4 mt-5 flex gap-5 overflow-x-auto border-b border-border px-4 [scrollbar-width:none] sm:mx-0 sm:px-0 [&::-webkit-scrollbar]:hidden" role="group" aria-label="Filter kategori">
                    <button
                        v-for="category in categoryTabs"
                        :key="category.slug"
                        type="button"
                        :aria-pressed="activeCategory === category.slug"
                        class="focus-ring relative min-h-11 shrink-0 cursor-pointer border-b-2 pb-2.5 font-mono text-[11px] uppercase tracking-[0.14em] transition-colors"
                        :class="
                            activeCategory === category.slug
                                ? 'border-brand font-semibold text-text'
                                : 'border-transparent text-muted hover:text-text'
                        "
                        @click="activeCategory = category.slug"
                    >
                        {{ category.name }}
                    </button>
                </div>

                <div v-if="filteredGames.length" class="mt-5 grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    <Link
                        v-for="game in filteredGames"
                        :key="game.slug"
                        :href="game.url"
                        class="focus-ring group flex items-center gap-3.5 rounded-md border border-border bg-ground p-2.5 transition-colors hover:border-brand-highlight"
                    >
                        <GameCover :game="game" class="size-14 shrink-0 rounded-sm" />
                        <div class="min-w-0 flex-1">
                            <h3 class="truncate font-display text-sm font-semibold text-text transition-colors group-hover:text-brand-highlight">
                                {{ game.name }}
                            </h3>
                            <p class="mt-0.5 truncate font-mono text-[10px] uppercase tracking-[0.08em] text-muted">{{ game.publisher }}</p>
                        </div>
                        <span class="pr-1 font-mono text-xs text-muted transition-colors group-hover:text-brand-highlight" aria-hidden="true">→</span>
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

        <!-- 5. Akun game dijual: pita surface-raised agar kontras dengan katalog -->
        <section v-if="accountSlides.length" id="akun-game" aria-labelledby="akun-game-title" class="scroll-mt-32 border-y border-border bg-surface-raised py-10 sm:py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-6 flex items-end justify-between gap-4">
                    <div>
                        <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-muted">Via WhatsApp Admin</p>
                        <h2 id="akun-game-title" class="mt-1 font-display text-xl font-bold tracking-tight sm:text-2xl">Akun Game Dijual</h2>
                    </div>
                    <p class="hidden text-xs text-muted sm:block">Stok akun terkurasi milik toko</p>
                </div>

                <AccountCarousel :slides="accountSlides" />
            </div>
        </section>

        <!-- 6. Cara top up (editorial hairline list) & FAQ -->
        <section id="faq" aria-labelledby="cara-title" class="scroll-mt-32 py-10 sm:py-14">
            <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[1fr_1.15fr] lg:gap-14 lg:px-8">
                <div>
                    <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-muted">Alur Pembelian</p>
                    <h2 id="cara-title" class="mt-1 mb-5 font-display text-xl font-bold tracking-tight sm:text-2xl">Cara Top Up</h2>
                    <ol class="border-t border-border">
                        <li
                            v-for="(step, index) in steps"
                            :key="step.title"
                            class="flex items-baseline gap-5 border-b border-border py-4"
                        >
                            <span class="shrink-0 font-mono text-xs font-bold tabular-nums text-brand-highlight">0{{ index + 1 }}</span>
                            <div>
                                <h3 class="font-display text-sm font-bold text-text">{{ step.title }}</h3>
                                <p class="mt-1 text-xs leading-relaxed text-muted">{{ step.text }}</p>
                            </div>
                        </li>
                    </ol>
                </div>

                <div>
                    <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-muted">Informasi</p>
                    <h2 class="mt-1 mb-5 font-display text-xl font-bold tracking-tight sm:text-2xl">FAQ</h2>
                    <div class="border-t border-border">
                        <details v-for="faq in faqs" :key="faq.question" class="group border-b border-border">
                            <summary class="focus-ring flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 py-3 font-display text-sm font-semibold transition-colors group-open:text-brand-highlight [&::-webkit-details-marker]:hidden">
                                {{ faq.question }}
                                <span class="grid size-6 shrink-0 place-items-center rounded-sm border border-border text-muted transition-transform group-open:rotate-45 group-open:border-brand group-open:text-brand-highlight" aria-hidden="true">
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
