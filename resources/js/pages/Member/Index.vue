<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { route } from 'ziggy-js';
import StatusBadge from '../../components/StatusBadge.vue';
import UserAvatar from '../../components/UserAvatar.vue';
import BaseButton from '../../components/ui/BaseButton.vue';
import EmptyState from '../../components/ui/EmptyState.vue';
import AppLayout from '../../layouts/AppLayout.vue';

const { membership, recentOrders } = defineProps({
    membership: { type: Object, required: true },
    recentOrders: { type: Array, required: true },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? { name: '', email: '' });
const firstName = computed(() => user.value.name.trim().split(/\s+/)[0] ?? '');
const catalogUrl = `${route('home')}#katalog`;

/** `icon` = path `d` heroicons outline 24px. */
const stats = computed(() => [
    {
        label: 'Belanja bulan ini',
        value: membership.monthlySpend,
        hint: membership.monthLabel,
        highlight: true,
        icon: 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
    },
    {
        label: 'Total belanja',
        value: membership.lifetimeSpend,
        hint: 'Semua transaksi sukses',
        icon: 'M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3',
    },
    {
        label: 'Transaksi sukses',
        value: membership.successOrders,
        hint: 'Pesanan selesai',
        icon: 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
    },
    {
        label: 'Anggota sejak',
        value: membership.memberSince ?? '-',
        hint: 'Tanggal daftar akun',
        icon: 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z',
    },
]);
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout>
        <div class="mx-auto flex max-w-5xl flex-col gap-6">
            <section
                class="stagger animate-enter relative overflow-hidden rounded-lg border border-border bg-surface"
                style="--i: 0"
                aria-labelledby="dashboard-title"
            >
                <div class="bg-tech-grid pointer-events-none absolute inset-0 opacity-60" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -top-24 -right-16 size-72 rounded-full bg-brand/25 blur-3xl" aria-hidden="true"></div>
                <span class="absolute inset-x-0 top-0 h-px bg-linear-to-r from-brand via-brand-highlight to-transparent" aria-hidden="true"></span>

                <div class="relative flex flex-col gap-6 p-6 sm:flex-row sm:items-center sm:justify-between sm:p-8">
                    <div class="flex min-w-0 items-center gap-4 sm:gap-5">
                        <div
                            class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-full border-2 border-brand/70 bg-surface-raised font-display text-2xl font-bold text-text shadow-[0_0_28px_rgba(232,23,74,0.35)] sm:size-20 sm:text-3xl"
                            aria-hidden="true"
                        >
                            <UserAvatar :src="user.avatarUrl" :name="user.name" />
                        </div>
                        <div class="min-w-0">
                            <p class="flex items-center gap-3 font-mono text-[10px] uppercase tracking-[0.22em] text-brand-highlight">
                                <span class="h-px w-6 bg-brand" aria-hidden="true"></span>
                                Dashboard
                            </p>
                            <h1 id="dashboard-title" class="mt-2 truncate font-display text-2xl font-bold tracking-tight text-text sm:text-3xl">
                                Halo, {{ firstName }}
                            </h1>
                            <p class="mt-1 truncate text-sm text-muted">{{ user.email }}</p>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-col gap-2 sm:flex-row">
                        <BaseButton :href="catalogUrl">Top up sekarang</BaseButton>
                        <BaseButton :href="route('cek-pesanan')" variant="secondary">Cek pesanan</BaseButton>
                    </div>
                </div>
            </section>

            <section aria-label="Ringkasan belanja">
                <dl class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                    <div
                        v-for="(stat, index) in stats"
                        :key="stat.label"
                        class="stagger animate-enter lift relative flex flex-col overflow-hidden rounded-lg border bg-surface p-4 sm:p-5"
                        :class="stat.highlight ? 'border-brand/50' : 'border-border hover:border-brand/30'"
                        :style="{ '--i': index + 1 }"
                    >
                        <div v-if="stat.highlight" class="bg-brand-hatch pointer-events-none absolute inset-0 opacity-50" aria-hidden="true"></div>
                        <div class="relative flex items-center justify-between gap-2">
                            <dt class="font-mono text-[10px] uppercase tracking-[0.14em] text-muted">{{ stat.label }}</dt>
                            <span
                                class="grid size-8 shrink-0 place-items-center rounded-md"
                                :class="stat.highlight ? 'bg-brand text-text' : 'bg-surface-raised text-brand-highlight'"
                                aria-hidden="true"
                            >
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" :d="stat.icon" />
                                </svg>
                            </span>
                        </div>
                        <dd
                            class="relative mt-4 font-display text-xl font-bold tracking-tight text-text sm:text-2xl"
                            :class="{ 'text-glow-brand': stat.highlight }"
                        >
                            {{ stat.value }}
                        </dd>
                        <dd class="relative mt-1 text-xs text-muted">{{ stat.hint }}</dd>
                    </div>
                </dl>
            </section>

            <section class="stagger animate-enter mt-4" style="--i: 5" aria-labelledby="recent-title">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <h2 id="recent-title" class="font-display text-lg font-bold tracking-tight text-text">Pesanan terbaru</h2>
                    <Link
                        :href="route('orders.index')"
                        class="focus-ring rounded-sm font-mono text-[11px] uppercase tracking-[0.12em] text-brand-highlight hover:text-text"
                    >
                        Lihat semua riwayat
                    </Link>
                </div>

                <ul v-if="recentOrders.length" class="mt-4 divide-y divide-border overflow-hidden rounded-lg border border-border bg-surface">
                    <li v-for="order in recentOrders" :key="order.invoice">
                        <Link
                            :href="order.url"
                            class="focus-ring group flex items-center gap-4 px-4 py-4 transition-colors hover:bg-surface-raised sm:px-5"
                        >
                            <div class="size-12 shrink-0 overflow-hidden rounded-md border border-border bg-surface-raised">
                                <img
                                    v-if="order.gameThumbnailUrl"
                                    :src="order.gameThumbnailUrl"
                                    :alt="order.gameName ?? ''"
                                    loading="lazy"
                                    decoding="async"
                                    class="size-full object-cover"
                                />
                                <span v-else class="grid size-full place-items-center font-display text-base font-bold text-muted" aria-hidden="true">
                                    {{ (order.gameName ?? order.productName).charAt(0) }}
                                </span>
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="truncate font-display text-sm font-semibold text-text">
                                    {{ order.gameName ? `${order.gameName} — ` : '' }}{{ order.productName }}
                                </p>
                                <p class="mt-1 flex flex-wrap items-center gap-x-2 font-mono text-[11px] text-muted">
                                    <span class="tracking-wider">{{ order.invoice }}</span>
                                    <template v-if="order.createdAt">
                                        <span aria-hidden="true">·</span>
                                        <span>{{ order.createdAt }}</span>
                                    </template>
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-col items-end gap-1.5">
                                <p class="font-mono text-sm font-bold text-price">{{ order.total }}</p>
                                <StatusBadge :status="order.status" />
                            </div>

                            <svg
                                class="hidden size-4 shrink-0 text-muted transition-transform group-hover:translate-x-0.5 group-hover:text-brand-highlight sm:block"
                                aria-hidden="true"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke-width="2"
                                stroke="currentColor"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                            </svg>
                        </Link>
                    </li>
                </ul>

                <EmptyState v-else class="mt-4" title="Belum ada pesanan" description="Pesanan pertamamu akan tampil di sini.">
                    <BaseButton :href="catalogUrl">Mulai top up</BaseButton>
                </EmptyState>
            </section>
        </div>
    </AppLayout>
</template>
