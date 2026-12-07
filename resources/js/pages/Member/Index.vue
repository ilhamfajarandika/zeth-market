<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import StatusBadge from '../../components/StatusBadge.vue';
import BaseBadge from '../../components/ui/BaseBadge.vue';
import BaseButton from '../../components/ui/BaseButton.vue';
import BaseCard from '../../components/ui/BaseCard.vue';
import EmptyState from '../../components/ui/EmptyState.vue';
import AppLayout from '../../layouts/AppLayout.vue';

const { tiers, membership = null, recentOrders } = defineProps({
    tiers: { type: Array, required: true },
    membership: { type: Object, default: null },
    recentOrders: { type: Array, required: true },
});

const accentBar = {
    neutral: 'bg-muted',
    brand: 'bg-brand',
    warning: 'bg-warning',
};

function tierBadge(tier) {
    if (tier.isCurrent) {
        return { variant: 'brand', label: 'Level kamu' };
    }

    if (tier.achieved) {
        return { variant: 'success', label: 'Tercapai' };
    }

    return { variant: 'neutral', label: 'Terkunci' };
}
</script>

<template>
    <Head title="Membership" />

    <AppLayout>
        <div class="mx-auto max-w-5xl">
            <div class="border-b border-border pb-6">
                <p class="flex items-center gap-3 font-mono text-[10px] uppercase tracking-[0.22em] text-brand-highlight">
                    <span class="h-px w-6 bg-brand" aria-hidden="true"></span>
                    Program pelanggan
                </p>
                <h1 class="mt-3 font-display text-2xl font-bold tracking-tight sm:text-3xl">Membership</h1>
                <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-muted">
                    Setiap transaksi sukses menambah total belanja dan menaikkan levelmu. Level berlaku otomatis tanpa perlu klaim.
                </p>
            </div>

            <BaseCard v-if="membership" variant="accent" padding="lg" class="mt-6">
                <div class="flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Level kamu</p>
                        <p class="mt-2 font-display text-3xl font-bold tracking-tight text-text">{{ membership.currentTier.label }}</p>
                        <p class="mt-1 text-sm text-muted">
                            Total belanja sukses
                            <span class="font-mono font-semibold text-text">{{ membership.lifetimeSpend }}</span>
                        </p>
                    </div>

                    <dl class="grid grid-cols-2 gap-4 sm:text-right">
                        <div>
                            <dt class="font-mono text-[10px] uppercase tracking-[0.12em] text-muted">Transaksi sukses</dt>
                            <dd class="mt-1 font-display text-lg font-bold text-text">{{ membership.successOrders }}</dd>
                        </div>
                        <div>
                            <dt class="font-mono text-[10px] uppercase tracking-[0.12em] text-muted">Anggota sejak</dt>
                            <dd class="mt-1 font-display text-lg font-bold text-text">{{ membership.memberSince ?? '-' }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="mt-6 border-t border-border pt-5">
                    <template v-if="membership.nextTier">
                        <div class="flex items-center justify-between gap-3 font-mono text-[11px] uppercase tracking-[0.12em]">
                            <span class="text-muted">Progres ke {{ membership.nextTier.label }}</span>
                            <span class="text-text">{{ membership.progressPercent }}%</span>
                        </div>
                        <div
                            class="mt-2 h-2 overflow-hidden rounded-full bg-ground"
                            role="progressbar"
                            :aria-valuenow="membership.progressPercent"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            :aria-label="`Progres menuju ${membership.nextTier.label}`"
                        >
                            <div class="h-full rounded-full bg-brand transition-[width] duration-300" :style="{ width: `${membership.progressPercent}%` }"></div>
                        </div>
                        <p class="mt-2 text-xs leading-relaxed text-muted">
                            Belanja <span class="font-mono font-semibold text-text">{{ membership.remainingToNext }}</span> lagi untuk naik ke
                            {{ membership.nextTier.label }}.
                        </p>
                    </template>
                    <p v-else class="text-sm text-muted">Kamu sudah berada di level tertinggi. Terima kasih sudah top up.</p>
                </div>
            </BaseCard>

            <BaseCard v-else variant="accent" padding="lg" class="mt-6">
                <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Gabung membership</p>
                <h2 class="mt-2 font-display text-2xl font-bold tracking-tight text-text">Setiap top up sukses menaikkan levelmu.</h2>
                <p class="mt-2 max-w-2xl text-sm leading-relaxed text-muted">
                    Masuk atau daftar untuk melihat level, progress, dan riwayat transaksi yang dihitung ke membership.
                </p>
                <div class="mt-5 flex flex-col gap-2 sm:flex-row">
                    <BaseButton :href="route('register')" size="lg">Daftar akun</BaseButton>
                    <BaseButton :href="route('login')" variant="secondary" size="lg">Masuk</BaseButton>
                </div>
            </BaseCard>

            <section class="mt-10" aria-labelledby="tier-title">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <h2 id="tier-title" class="font-display text-lg font-bold tracking-tight text-text">Tingkat membership</h2>
                    <p class="font-mono text-[11px] uppercase tracking-[0.12em] text-muted">{{ tiers.length }} level</p>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <BaseCard
                        v-for="tier in tiers"
                        :key="tier.key"
                        as="article"
                        :variant="tier.isCurrent ? 'accent' : 'default'"
                        padding="lg"
                        class="flex flex-col"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <span class="h-1 w-10 rounded-full" :class="accentBar[tier.accent] ?? accentBar.neutral" aria-hidden="true"></span>
                            <BaseBadge :variant="tierBadge(tier).variant">{{ tierBadge(tier).label }}</BaseBadge>
                        </div>
                        <h3 class="mt-4 font-display text-xl font-bold tracking-tight text-text">{{ tier.label }}</h3>
                        <p class="mt-1 font-mono text-[11px] uppercase tracking-[0.12em] text-muted">Mulai {{ tier.minSpend }}</p>

                        <ul class="mt-4 flex flex-col gap-2 text-sm leading-relaxed text-muted">
                            <li v-for="benefit in tier.benefits" :key="benefit" class="flex gap-2">
                                <svg class="mt-0.5 size-4 shrink-0 text-brand-highlight" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                {{ benefit }}
                            </li>
                        </ul>
                    </BaseCard>
                </div>
            </section>

            <section v-if="membership" class="mt-10" aria-labelledby="recent-title">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <h2 id="recent-title" class="font-display text-lg font-bold tracking-tight text-text">Pesanan terbaru</h2>
                    <Link
                        :href="route('orders.index')"
                        class="focus-ring rounded-sm font-mono text-[11px] uppercase tracking-[0.12em] text-brand-highlight hover:text-text"
                    >
                        Lihat semua riwayat
                    </Link>
                </div>

                <BaseCard v-if="recentOrders.length" padding="lg" class="mt-4">
                    <div class="flex flex-col">
                        <div
                            v-for="order in recentOrders"
                            :key="order.invoice"
                            class="flex flex-col gap-3 border-b border-border py-4 first:pt-0 last:border-b-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold tracking-wider text-text">{{ order.invoice }}</span>
                                    <StatusBadge :status="order.status" />
                                </div>
                                <p class="mt-1.5 font-display text-sm font-semibold text-text">
                                    {{ order.gameName ? `${order.gameName} — ` : '' }}{{ order.productName }}
                                </p>
                                <p v-if="order.createdAt" class="mt-0.5 font-mono text-[11px] text-muted">{{ order.createdAt }}</p>
                            </div>

                            <div class="flex items-center justify-between gap-3 sm:justify-end">
                                <p class="font-mono text-sm font-bold text-price">{{ order.total }}</p>
                                <Link
                                    :href="order.url"
                                    :aria-label="`Lihat invoice ${order.invoice}`"
                                    class="focus-ring inline-flex items-center gap-1.5 rounded-md border border-border bg-surface-raised px-3.5 py-2 font-mono text-[11px] font-semibold uppercase tracking-[0.12em] text-text transition-colors hover:border-brand/60 hover:text-brand-highlight"
                                >
                                    Lihat invoice
                                    <svg class="size-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12l-7.5 7.5M21 12H3" />
                                    </svg>
                                </Link>
                            </div>
                        </div>
                    </div>
                </BaseCard>

                <EmptyState
                    v-else
                    class="mt-4"
                    title="Belum ada pesanan"
                    description="Transaksi sukses pertamamu akan langsung menambah total belanja dan progress membership."
                >
                    <BaseButton :href="`${route('home')}#katalog`">Mulai top up</BaseButton>
                </EmptyState>
            </section>

            <BaseCard padding="lg" class="mt-10">
                <h2 class="font-display text-lg font-bold tracking-tight text-text">Cara kerja membership</h2>
                <ol class="mt-4 grid gap-4 text-sm leading-relaxed text-muted sm:grid-cols-3">
                    <li>
                        <span class="font-mono text-[11px] font-semibold text-brand-highlight">01</span>
                        <p class="mt-1">Hanya transaksi berstatus <span class="text-text">sukses</span> yang dihitung ke total belanja.</p>
                    </li>
                    <li>
                        <span class="font-mono text-[11px] font-semibold text-brand-highlight">02</span>
                        <p class="mt-1">Level naik otomatis saat total belanja melewati ambang tier berikutnya.</p>
                    </li>
                    <li>
                        <span class="font-mono text-[11px] font-semibold text-brand-highlight">03</span>
                        <p class="mt-1">Level membership tidak mengubah harga produk. Harga tetap dihitung di server saat checkout.</p>
                    </li>
                </ol>
            </BaseCard>
        </div>
    </AppLayout>
</template>
