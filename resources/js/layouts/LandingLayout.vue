<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { route } from 'ziggy-js';
import BrandLogo from '../components/BrandLogo.vue';

const page = usePage();
const appName = computed(() => page.props.appName ?? 'Zeth Market');
const authUser = computed(() => page.props.auth?.user ?? null);
const year = new Date().getFullYear();

function logout() {
    closeMenu();
    router.post(route('logout'));
}

const navItems = [
    { label: 'Beranda', href: '#beranda' },
    { label: 'Flash Sale', href: '#flash-sale' },
    { label: 'Most Searched', href: '#populer' },
    { label: 'Katalog Game', href: '#katalog' },
    { label: 'Akun Game', href: '#akun-game' },
    { label: 'FAQ', href: '#faq' },
];

const isMenuOpen = ref(false);
const toggleButton = ref(null);
const closeButton = ref(null);

let desktopQuery = null;

function closeMenuOnDesktop(event) {
    if (event.matches) {
        closeMenu();
    }
}

function openMenu() {
    isMenuOpen.value = true;
}

function closeMenu() {
    if (!isMenuOpen.value) {
        return;
    }

    isMenuOpen.value = false;
    nextTick(() => toggleButton.value?.focus());
}

watch(isMenuOpen, async (isOpen) => {
    document.body.style.overflow = isOpen ? 'hidden' : '';

    if (isOpen) {
        await nextTick();
        closeButton.value?.focus();
    }
});

onMounted(() => {
    desktopQuery = window.matchMedia('(min-width: 768px)');
    desktopQuery.addEventListener('change', closeMenuOnDesktop);
});

onBeforeUnmount(() => {
    document.body.style.overflow = '';
    desktopQuery?.removeEventListener('change', closeMenuOnDesktop);
});
</script>

<template>
    <a
        href="#konten"
        class="focus-ring sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[60] focus:rounded-md focus:bg-brand focus:px-4 focus:py-2 focus:font-mono focus:text-xs focus:uppercase focus:tracking-[0.18em] focus:text-text"
    >
        Lewati ke konten
    </a>

    <div id="beranda" class="min-h-screen bg-ground font-sans text-text antialiased">
        <header class="sticky top-0 z-40 border-t-2 border-b border-t-brand border-b-border bg-ground">
            <div class="mx-auto flex h-16 max-w-7xl items-center gap-6 px-4 sm:px-6 lg:px-8">
                <Link :href="route('home')" class="focus-ring rounded-md">
                    <BrandLogo subtitle="Top up game & akun" />
                </Link>

                <div class="hidden items-center gap-2.5 md:flex">
                    <a
                        v-if="links.whatsapp"
                        :href="links.whatsapp"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="focus-ring inline-flex h-10 items-center rounded-md border border-border bg-surface px-3.5 text-xs font-semibold text-text transition-colors hover:border-brand-highlight hover:text-brand-highlight"
                    >
                        Hubungi Admin
                    </a>

                    <a
                        href="#cek-pesanan"
                        class="focus-ring inline-flex h-10 items-center rounded-md border border-border bg-surface px-3.5 text-xs font-semibold text-text transition-colors hover:border-brand-highlight hover:text-brand-highlight"
                    >
                        Cek Pesanan
                    </a>

                    <template v-if="authUser">
                        <Link
                            :href="route('orders.index')"
                            class="focus-ring rounded-md border border-border px-3.5 py-2 font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-text transition-colors hover:border-brand/60 hover:text-brand-highlight"
                        >
                            Riwayat
                        </Link>
                        <button
                            type="button"
                            class="focus-ring inline-flex h-10 cursor-pointer items-center rounded-md border border-border px-3.5 text-xs font-semibold text-muted transition-colors hover:border-brand-highlight hover:text-text"
                            @click="logout"
                        >
                            Keluar
                        </button>
                    </template>
                    <Link
                        v-else
                        :href="route('login')"
                        class="focus-ring rounded-md border border-brand/50 px-4 py-2.5 font-mono text-[11px] font-semibold uppercase tracking-[0.16em] text-brand-highlight transition-colors hover:bg-brand hover:text-text"
                    >
                        Masuk
                    </Link>
                </div>

                <button
                    ref="toggleButton"
                    type="button"
                    class="focus-ring inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg border border-border bg-surface px-3.5 text-xs font-semibold text-text transition-colors hover:border-brand/60 md:hidden"
                    :aria-expanded="isMenuOpen"
                    aria-controls="menu-mobile"
                    @click="openMenu"
                >
                    <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    Menu
                </button>
            </div>

            <!-- Baris 2: menu navigasi di bawah logo (desktop dan tablet) -->
            <div class="hidden border-t border-border bg-surface md:block">
                <nav class="mx-auto flex max-w-7xl items-center gap-1 px-4 sm:px-6 lg:px-8" aria-label="Navigasi utama">
                    <a
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        class="focus-ring inline-flex h-11 shrink-0 items-center px-3.5 text-xs font-medium text-muted transition-colors hover:text-text"
                    >
                        {{ item.label }}
                    </a>
                </nav>
            </div>
        </header>

        <div
            v-if="isMenuOpen"
            id="menu-mobile"
            class="fixed inset-0 z-50 overflow-y-auto bg-ground md:hidden"
            role="dialog"
            aria-modal="true"
            aria-label="Menu navigasi"
            @keydown.escape.window="closeMenu"
        >
            <div class="flex h-14 items-center justify-between border-b border-border px-4">
                <BrandLogo size="sm" subtitle="Menu" />
                <button
                    ref="closeButton"
                    type="button"
                    class="focus-ring inline-flex h-11 cursor-pointer items-center gap-2 rounded-lg border border-border px-3.5 text-xs font-semibold text-text transition-colors hover:border-brand/60"
                    @click="closeMenu"
                >
                    <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                    Tutup
                </button>
            </div>

            <nav class="px-4 py-4" aria-label="Navigasi mobile">
                <a
                    v-for="item in navItems"
                    :key="item.href"
                    :href="item.href"
                    class="focus-ring group flex min-h-14 items-center border-b border-border"
                    @click="closeMenu"
                >
                    <span class="font-display text-lg font-semibold tracking-tight text-text transition-colors group-hover:text-brand-highlight">
                        {{ item.label }}
                    </span>
                </a>
            </nav>

            <div class="flex flex-col gap-2.5 px-4 pb-10">
                <a
                    href="#cek-pesanan"
                    class="focus-ring flex h-12 items-center justify-center rounded-md border border-border bg-surface text-sm font-semibold text-text transition-colors hover:border-brand-highlight"
                    @click="closeMenu"
                >
                    Cek Pesanan
                </a>
                <a
                    v-if="links.whatsapp"
                    :href="links.whatsapp"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="focus-ring flex h-12 items-center justify-center rounded-md border border-border bg-surface text-sm font-semibold text-text transition-colors hover:border-brand-highlight"
                    @click="closeMenu"
                >
                    Hubungi Admin
                </a>
                <template v-if="authUser">
                    <p class="mb-3 font-mono text-[11px] uppercase tracking-[0.16em] text-muted">
                        Masuk sebagai <span class="text-text">{{ authUser.name }}</span>
                    </p>
                    <div class="flex flex-col gap-2.5">
                        <Link
                            :href="route('orders.index')"
                            class="focus-ring flex items-center justify-between rounded-md bg-brand px-5 py-4 font-mono text-xs font-semibold uppercase tracking-[0.18em] text-text transition-colors hover:bg-brand-hover"
                            @click="closeMenu"
                        >
                            Riwayat transaksi
                            <svg class="size-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12l-7.5 7.5M21 12H3" />
                            </svg>
                        </Link>
                        <button
                            type="button"
                            class="focus-ring flex w-full cursor-pointer items-center justify-center rounded-md border border-border bg-surface px-5 py-3.5 font-mono text-xs font-semibold uppercase tracking-[0.18em] text-text transition-colors hover:border-brand/60 hover:text-brand-highlight"
                            @click="logout"
                        >
                            Keluar
                        </button>
                    </div>
                </template>
                <div v-else class="flex flex-col gap-2.5">
                    <Link
                        :href="route('login')"
                        class="focus-ring flex items-center justify-between rounded-md bg-brand px-5 py-4 font-mono text-xs font-semibold uppercase tracking-[0.18em] text-text transition-colors hover:bg-brand-hover"
                        @click="closeMenu"
                    >
                        Riwayat Pesanan
                    </Link>
                    <Link
                        :href="route('register')"
                        class="focus-ring flex items-center justify-center rounded-md border border-border bg-surface px-5 py-3.5 font-mono text-xs font-semibold uppercase tracking-[0.18em] text-text transition-colors hover:border-brand/60 hover:text-brand-highlight"
                        @click="closeMenu"
                    >
                        Keluar
                    </button>
                </template>
                <Link
                    v-else
                    :href="links.login"
                    class="focus-ring flex h-12 items-center justify-center rounded-md bg-brand text-sm font-bold text-text transition-colors hover:bg-brand-hover"
                    @click="closeMenu"
                >
                    Masuk
                </Link>
            </div>
        </div>

        <main id="konten">
            <slot />
        </main>

        <footer class="mt-10 border-t border-border bg-surface">
            <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-[1.5fr_1fr_1fr] md:gap-10 md:py-12 lg:px-8">
                <div>
                    <BrandLogo size="lg" />
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-muted">
                        Top up game dan beli akun game dengan proses otomatis. Pilih game, masukkan ID, bayar, lalu pantau status pesanan.
                    </p>
                </div>

                <div>
                    <p class="font-mono text-[10px] uppercase tracking-[0.2em] text-muted">Navigasi</p>
                    <ul class="mt-3 flex flex-col text-sm">
                        <li><a href="#flash-sale" class="focus-ring inline-flex min-h-11 items-center rounded-sm text-text/80 transition-colors hover:text-brand-highlight">Flash Sale</a></li>
                        <li><a href="#populer" class="focus-ring inline-flex min-h-11 items-center rounded-sm text-text/80 transition-colors hover:text-brand-highlight">Most Searched</a></li>
                        <li><a href="#katalog" class="focus-ring inline-flex min-h-11 items-center rounded-sm text-text/80 transition-colors hover:text-brand-highlight">Katalog game</a></li>
                        <li><a href="#cek-pesanan" class="focus-ring inline-flex min-h-11 items-center rounded-sm text-text/80 transition-colors hover:text-brand-highlight">Cek pesanan</a></li>
                    </ul>
                </div>

                <div>
                    <p class="font-mono text-[10px] uppercase tracking-[0.2em] text-muted">Informasi</p>
                    <ul class="mt-3 flex flex-col gap-2.5 text-sm text-text/80">
                        <li>Checkout tanpa perlu daftar</li>
                        <li>Status pesanan transparan</li>
                        <li>Invoice dan bukti pembayaran</li>
                        <li v-if="links.whatsapp">
                            <a
                                :href="links.whatsapp"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="focus-ring rounded-sm text-brand-highlight hover:underline"
                            >
                                Hubungi Admin via WhatsApp
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-border">
                <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-xs text-muted sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                    <p>&copy; {{ year }} {{ appName }}. Semua hak dilindungi.</p>
                    <p class="font-mono uppercase tracking-[0.16em]">Top up game &amp; akun game</p>
                </div>
            </div>
        </footer>
    </div>
</template>
