<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { route } from 'ziggy-js';
import BrandLogo from './BrandLogo.vue';

const page = usePage();
const appName = computed(() => page.props.appName ?? 'Zeth Market');
// Kontak diatur admin (Pengaturan > Kontak). URL sudah dibangun server dari isian yang tervalidasi.
const contacts = computed(() => page.props.contacts ?? []);
const year = new Date().getFullYear();

const quickLinks = computed(() => [
    { label: 'Beranda', href: route('home') },
    { label: 'Top Up Game', href: `${route('home')}#katalog` },
    { label: 'Stok Akun', href: `${route('home')}#akun-game` },
    { label: 'Cek Pesanan', href: route('cek-pesanan') },
    { label: 'Cara Top Up & FAQ', href: `${route('home')}#faq` },
]);

// Tanpa paket ikon brand: monogram singkat per jenis kontak.
const MONOGRAMS = { whatsapp: 'WA', instagram: 'IG', tiktok: 'TT', facebook: 'FB', telegram: 'TG', email: '@' };
</script>

<template>
    <footer class="relative overflow-hidden border-t border-border bg-ground">
        <div aria-hidden="true" class="absolute inset-x-0 top-0 h-px bg-linear-to-r from-transparent via-brand to-transparent"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -top-40 right-0 size-96 rounded-full bg-brand-highlight/10 blur-3xl"></div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-10 py-10 sm:py-12 md:grid-cols-2 lg:grid-cols-12 lg:gap-8">
                <div class="flex flex-col gap-4 lg:col-span-5">
                    <BrandLogo />
                    <p class="max-w-sm text-sm leading-relaxed text-muted">
                        Top up game dan beli akun game dengan proses otomatis. Pilih game, masukkan ID, bayar, lalu pantau status pesanan.
                    </p>
                </div>

                <nav aria-labelledby="footer-jelajahi" class="lg:col-span-3">
                    <h2 id="footer-jelajahi" class="font-mono text-[11px] uppercase tracking-[0.18em] text-muted">Jelajahi</h2>
                    <ul class="mt-4 flex flex-col gap-2.5">
                        <li v-for="link in quickLinks" :key="link.label">
                            <a :href="link.href" class="focus-ring text-sm text-text/85 transition-colors hover:text-brand-highlight">
                                {{ link.label }}
                            </a>
                        </li>
                    </ul>
                </nav>

                <div v-if="contacts.length" class="md:col-span-2 lg:col-span-4">
                    <h2 id="footer-kontak" class="font-mono text-[11px] uppercase tracking-[0.18em] text-muted">Hubungi Kami</h2>
                    <ul aria-labelledby="footer-kontak" class="mt-4 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-1">
                        <li v-for="contact in contacts" :key="contact.url">
                            <a
                                :href="contact.url"
                                v-bind="contact.type === 'email' ? {} : { target: '_blank', rel: 'noopener noreferrer' }"
                                class="focus-ring group flex items-center gap-3 rounded-lg border border-border bg-surface/70 p-2.5 pr-3.5 transition-colors hover:border-brand-highlight hover:bg-surface"
                            >
                                <span
                                    aria-hidden="true"
                                    class="flex size-10 shrink-0 items-center justify-center rounded-md bg-surface-raised font-mono text-xs font-bold text-brand-highlight"
                                >
                                    {{ MONOGRAMS[contact.type] ?? '•' }}
                                </span>
                                <span class="flex min-w-0 flex-1 flex-col">
                                    <span class="truncate text-sm font-semibold text-text">{{ contact.label }}</span>
                                    <span class="font-mono text-[10px] uppercase tracking-[0.14em] text-muted">{{ contact.typeLabel }}</span>
                                </span>
                                <svg
                                    aria-hidden="true"
                                    class="size-4 shrink-0 text-muted transition-[color,translate] group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-brand-highlight motion-reduce:transition-none"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke-width="2"
                                    stroke="currentColor"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25" />
                                </svg>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="flex flex-col gap-2 border-t border-border py-5 text-xs text-muted sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ year }} {{ appName }}. Semua hak dilindungi.</p>
                <a href="#" class="focus-ring font-mono uppercase tracking-[0.14em] transition-colors hover:text-text">Kembali ke atas ↑</a>
            </div>
        </div>
    </footer>
</template>
