<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { route } from 'ziggy-js';
import BrandLogo from '../components/BrandLogo.vue';
import SiteFooter from '../components/SiteFooter.vue';

const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? null);
const whatsappUrl = computed(() => page.props.links?.whatsapp ?? null);

function logout() {
    closeMenu();
    router.post(route('logout'));
}

// Section Flash Sale hanya ada bila admin menyalakan flash sale di suatu item; tanpa itu link-nya tidak punya tujuan.
const hasFlashSale = computed(() => (page.props.flashSaleItems ?? []).length > 0);
const navItems = computed(() => [
    { label: 'Beranda', href: '#beranda' },
    ...(hasFlashSale.value ? [{ label: 'Flash Sale', href: '#flash-sale' }] : []),
    { label: 'Trending', href: '#trending' },
    { label: 'Katalog Game', href: '#katalog' },
    { label: 'Akun Game', href: '#akun-game' },
    { label: 'FAQ', href: '#faq' },
]);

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

    <div id="beranda" class="min-h-screen font-sans text-text antialiased">
        <header class="sticky top-0 z-40 border-t-2 border-b border-t-brand border-b-border bg-ground">
            <div class="mx-auto flex h-16 max-w-7xl items-center gap-6 px-4 sm:px-6 lg:px-8">
                <Link :href="route('home')" class="focus-ring rounded-md">
                    <BrandLogo />
                </Link>

                <!-- Pencarian game (diisi halaman lewat slot). Di bawah lg: baris sendiri di bawah, karena menu desktop sudah memenuhi baris ini. -->
                <div v-if="$slots.search" class="hidden min-w-0 flex-1 lg:block lg:max-w-md">
                    <slot name="search" />
                </div>

                <nav class="hidden items-center gap-6 md:ml-auto md:flex" aria-label="Aksi utama">
                    <a
                        href="#beranda"
                        class="focus-ring relative py-2 font-mono text-[11px] uppercase tracking-[0.18em] text-text transition-colors after:absolute after:inset-x-0 after:bottom-0 after:h-px after:origin-left after:scale-x-100 after:bg-brand after:transition-transform hover:text-text"
                    >
                        Beranda
                    </a>
                    <a
                        :href="route('cek-pesanan')"
                        class="focus-ring relative py-2 font-mono text-[11px] uppercase tracking-[0.18em] text-muted transition-colors after:absolute after:inset-x-0 after:bottom-0 after:h-px after:origin-left after:scale-x-0 after:bg-brand after:transition-transform hover:text-text hover:after:scale-x-100"
                    >
                        Cek pesanan
                    </a>
                    <a
                        v-if="whatsappUrl"
                        :href="whatsappUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="focus-ring relative py-2 font-mono text-[11px] uppercase tracking-[0.18em] text-muted transition-colors after:absolute after:inset-x-0 after:bottom-0 after:h-px after:origin-left after:scale-x-0 after:bg-brand after:transition-transform hover:text-text hover:after:scale-x-100"
                    >
                        Hubungi Admin
                    </a>
                    <template v-if="authUser">
                        <Link
                            :href="route('orders.index')"
                            class="focus-ring relative py-2 font-mono text-[11px] uppercase tracking-[0.18em] text-muted transition-colors after:absolute after:inset-x-0 after:bottom-0 after:h-px after:origin-left after:scale-x-0 after:bg-brand after:transition-transform hover:text-text hover:after:scale-x-100"
                        >
                            Riwayat
                        </Link>
                        <button
                            type="button"
                            class="cursor-pointer focus-ring relative py-2 font-mono text-[11px] uppercase tracking-[0.18em] text-muted transition-colors after:absolute after:inset-x-0 after:bottom-0 after:h-px after:origin-left after:scale-x-0 after:bg-brand after:transition-transform hover:text-text hover:after:scale-x-100"
                            @click="logout"
                        >
                            Keluar
                        </button>
                    </template>
                    <Link
                        v-else
                        :href="route('login')"
                        class="focus-ring relative py-2 font-mono text-[11px] uppercase tracking-[0.18em] text-muted transition-colors after:absolute after:inset-x-0 after:bottom-0 after:h-px after:origin-left after:scale-x-0 after:bg-brand after:transition-transform hover:text-text hover:after:scale-x-100"
                    >
                        Masuk
                    </Link>
                </nav>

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

            <div v-if="$slots.search" class="border-t border-border px-4 py-2.5 sm:px-6 lg:hidden">
                <slot name="search" />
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
                    :href="route('cek-pesanan')"
                    class="focus-ring flex h-12 items-center justify-center rounded-md border border-border bg-surface text-sm font-semibold text-text transition-colors hover:border-brand-highlight"
                    @click="closeMenu"
                >
                    Cek Pesanan
                </a>
                <a
                    v-if="whatsappUrl"
                    :href="whatsappUrl"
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
                            class="focus-ring flex h-12 items-center justify-center rounded-md border border-border bg-surface text-sm font-semibold text-text transition-colors hover:border-brand-highlight"
                            @click="closeMenu"
                        >
                            Riwayat transaksi
                        </Link>
                        <button
                            type="button"
                            class="focus-ring flex h-12 w-full cursor-pointer items-center justify-center rounded-md border border-border bg-surface text-sm font-semibold text-text transition-colors hover:border-brand-highlight"
                            @click="logout"
                        >
                            Keluar
                        </button>
                    </div>
                </template>
                <Link
                    v-else
                    :href="route('login')"
                    class="focus-ring flex h-12 items-center justify-center rounded-md border border-border bg-surface text-sm font-semibold text-text transition-colors hover:border-brand-highlight"
                    @click="closeMenu"
                >
                    Masuk
                </Link>
            </div>
        </div>

        <main id="konten">
            <slot />
        </main>

        <SiteFooter class="mt-10" />
    </div>
</template>
