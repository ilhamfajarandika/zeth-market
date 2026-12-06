<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { route } from 'ziggy-js';
import BrandLogo from '../components/BrandLogo.vue';

const page = usePage();
const appName = computed(() => page.props.appName ?? 'Zeth Market');
const authUser = computed(() => page.props.auth?.user ?? null);
const whatsappUrl = computed(() => page.props.links?.whatsapp ?? null);
const isHome = computed(() => page.component === 'Home');
const isOrderLookup = computed(() => page.component === 'CekPesanan');
const isMember = computed(() => page.component === 'Member/Index');
const orderLookupUrl = route('cek-pesanan');
const year = new Date().getFullYear();

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <div class="flex min-h-screen flex-col font-sans text-text antialiased">
        <header class="sticky top-0 z-40 border-t-2 border-b border-t-brand border-b-border bg-ground">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6 lg:px-8">
                <Link :href="route('home')" class="focus-ring rounded-md">
                    <BrandLogo />
                </Link>

                <nav class="hidden items-center gap-6 md:flex" aria-label="Navigasi utama">
                    <Link
                        :href="route('home')"
                        class="focus-ring relative py-2 font-mono text-[11px] uppercase tracking-[0.18em] transition-colors after:absolute after:inset-x-0 after:bottom-0 after:h-px after:origin-left after:bg-brand after:transition-transform hover:text-text hover:after:scale-x-100"
                        :class="isHome ? 'text-text after:scale-x-100' : 'text-muted after:scale-x-0'"
                        :aria-current="isHome ? 'page' : undefined"
                    >
                        Beranda
                    </Link>
                    <Link
                        :href="orderLookupUrl"
                        class="focus-ring relative py-2 font-mono text-[11px] uppercase tracking-[0.18em] transition-colors after:absolute after:inset-x-0 after:bottom-0 after:h-px after:origin-left after:bg-brand after:transition-transform hover:text-text hover:after:scale-x-100"
                        :class="isOrderLookup ? 'text-text after:scale-x-100' : 'text-muted after:scale-x-0'"
                        :aria-current="isOrderLookup ? 'page' : undefined"
                    >
                        Cek pesanan
                    </Link>
                    <Link
                        :href="route('member.index')"
                        class="focus-ring relative py-2 font-mono text-[11px] uppercase tracking-[0.18em] transition-colors after:absolute after:inset-x-0 after:bottom-0 after:h-px after:origin-left after:bg-brand after:transition-transform hover:text-text hover:after:scale-x-100"
                        :class="isMember ? 'text-text after:scale-x-100' : 'text-muted after:scale-x-0'"
                        :aria-current="isMember ? 'page' : undefined"
                    >
                        Membership
                    </Link>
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
                            class="focus-ring relative cursor-pointer py-2 font-mono text-[11px] uppercase tracking-[0.18em] text-muted transition-colors after:absolute after:inset-x-0 after:bottom-0 after:h-px after:origin-left after:scale-x-0 after:bg-brand after:transition-transform hover:text-text hover:after:scale-x-100"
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
            </div>
        </header>

        <main class="animate-fade mx-auto w-full max-w-7xl flex-1 px-4 pt-6 pb-40 sm:px-6 md:pb-14 lg:px-8">
            <slot />
        </main>

        <footer class="border-t border-border bg-ground pb-16 md:pb-0">
            <p class="mx-auto max-w-7xl px-4 py-6 text-xs leading-relaxed text-muted sm:px-6 lg:px-8">
                Top up game dengan proses otomatis. Masukkan ID, pilih nominal, bayar, selesai. &copy; {{ year }} {{ appName }}. Semua hak dilindungi.
            </p>
        </footer>

        <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-ground md:hidden" aria-label="Navigasi mobile">
            <div
                class="mx-auto grid max-w-md font-mono text-[10px] uppercase tracking-[0.14em]"
                :class="authUser ? 'grid-cols-4' : 'grid-cols-3'"
            >
                <Link
                    :href="route('home')"
                    class="focus-ring flex flex-col items-center gap-1 py-2.5 transition-colors"
                    :class="isHome ? 'text-brand-highlight' : 'text-muted hover:text-text'"
                    :aria-current="isHome ? 'page' : undefined"
                >
                    <svg class="size-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955a1.126 1.126 0 0 1 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
                    </svg>
                    Beranda
                </Link>
                <Link
                    :href="orderLookupUrl"
                    class="focus-ring flex flex-col items-center gap-1 py-2.5 transition-colors"
                    :class="isOrderLookup ? 'text-brand-highlight' : 'text-muted hover:text-text'"
                    :aria-current="isOrderLookup ? 'page' : undefined"
                >
                    <svg class="size-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
                    </svg>
                    Cek pesanan
                </Link>
                <Link
                    :href="route('member.index')"
                    class="focus-ring flex flex-col items-center gap-1 py-2.5 transition-colors"
                    :class="isMember ? 'text-brand-highlight' : 'text-muted hover:text-text'"
                    :aria-current="isMember ? 'page' : undefined"
                >
                    <svg class="size-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
                    </svg>
                    Membership
                </Link>
                <Link
                    v-if="authUser"
                    :href="route('orders.index')"
                    class="focus-ring flex flex-col items-center gap-1 py-2.5 transition-colors text-muted hover:text-text"
                >
                    <svg class="size-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    Riwayat
                </Link>
            </div>
        </nav>
    </div>
</template>
