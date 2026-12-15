<script setup>
import { Head, Link, router, useForm, useHttp, usePage } from '@inertiajs/vue3';
import { computed, nextTick, shallowRef, useTemplateRef, watch } from 'vue';
import GameCover from '../components/GameCover.vue';
import PaginationNav from '../components/PaginationNav.vue';
import BaseAlert from '../components/ui/BaseAlert.vue';
import BaseBadge from '../components/ui/BaseBadge.vue';
import BaseButton from '../components/ui/BaseButton.vue';
import BaseCard from '../components/ui/BaseCard.vue';
import BaseCheckbox from '../components/ui/BaseCheckbox.vue';
import BaseInput from '../components/ui/BaseInput.vue';
import EmptyState from '../components/ui/EmptyState.vue';
import AppLayout from '../layouts/AppLayout.vue';

// Kontrak checkout: docs/TASK_DIVISION.md §3.4. Harga, fee, dan total dihitung server.
// `accounts` = satu halaman stok akun dari server (?halaman=N), bukan seluruh daftar.
const { game, products, accounts, paymentChannels, checkoutUrl, nicknameUrl } = defineProps({
    game: { type: Object, required: true },
    products: { type: Array, required: true },
    accounts: {
        type: Object,
        default: () => ({ data: [], currentPage: 1, lastPage: 1, total: 0, available: 0, prevUrl: null, nextUrl: null }),
    },
    paymentChannels: { type: Array, default: () => [] },
    checkoutUrl: { type: String, required: true },
    // Null jika game tidak punya kode cek nickname Melo.
    nicknameUrl: { type: String, default: null },
});

const page = usePage();

const channelGroupOrder = ['QRIS', 'E-Wallet', 'Virtual Account', 'Lainnya'];

const allProducts = products;
const activeSection = shallowRef((products.length === 0 && accounts.total > 0) || accounts.currentPage > 1 ? 'accounts' : 'topup');
// Tab grup pilihan pembeli; null = belum memilih (lihat `currentProductGroup`).
const activeProductGroup = shallowRef(null);

const productGroupTabs = computed(() => {
    const counts = new Map();

    for (const product of allProducts) {
        const label = typeof product.group === 'string' ? product.group.trim() : '';

        if (label !== '') {
            counts.set(label, (counts.get(label) ?? 0) + 1);
        }
    }

    if (counts.size <= 1) {
        return [];
    }

    return [...counts.entries()].map(([label, count]) => ({ key: label, label, count }));
});

// Tidak ada tab "Semua": pilihan pembeli, lalu grup produk yang dipilih lewat ?product=, lalu tab pertama.
const currentProductGroup = computed(() => {
    const keys = productGroupTabs.value.map((tab) => tab.key);
    const selectedGroup = (selectedProduct.value?.group ?? '').trim();

    return [activeProductGroup.value, selectedGroup].find((key) => keys.includes(key)) ?? keys[0] ?? null;
});

const filteredProducts = computed(() => {
    if (currentProductGroup.value === null) {
        return allProducts;
    }

    // Produk tanpa grup tetap tampil di semua tab supaya tetap bisa dibeli.
    return allProducts.filter((product) => {
        const label = (product.group ?? '').trim();

        return label === '' || label === currentProductGroup.value;
    });
});

const gameInitials = computed(() => game.name.slice(0, 2).toUpperCase());

// ?product=ID dipakai partial reload metode bayar; dibaca ulang agar pilihan bertahan saat halaman dimuat ulang.
const productFromUrl = Number(new URL(page.url, 'http://localhost').searchParams.get('product')) || null;

// Kontak dan centang konfirmasi ID diingat di browser ini agar tidak diisi ulang. ID pembeli sendiri tidak disimpan.
const CONTACT_STORAGE_KEY = 'checkout-contact';

function loadSavedContact() {
    try {
        return JSON.parse(localStorage.getItem(CONTACT_STORAGE_KEY)) ?? {};
    } catch {
        return {};
    }
}

function saveContact(contact) {
    try {
        localStorage.setItem(CONTACT_STORAGE_KEY, JSON.stringify(contact));
    } catch {
        // Penyimpanan diblokir (mode privat atau kuota penuh): form tetap jalan, hanya tidak diingat.
    }
}

// Browser hanya mengingat kontak tamu. Akun login memakai data akunnya, supaya nomornya tidak tertinggal di browser bersama.
const isGuest = !page.props.auth.user;
const savedContact = isGuest ? loadSavedContact() : {};

const form = useForm({
    product_id: allProducts.some((product) => product.id === productFromUrl) ? productFromUrl : null,
    target_user_id: '',
    target_zone_id: '',
    email: savedContact.email ?? '',
    // Pelanggan yang login memakai WhatsApp akunnya; tetap bisa diganti di form.
    whatsapp: (page.props.auth.user?.whatsapp ?? savedContact.whatsapp ?? '').replace(/\D/g, ''),
    payment_method: null,
    id_confirmed: savedContact.id_confirmed === true,
});

// User ID dan WhatsApp hanya angka; huruf dan simbol (termasuk "+") dibuang saat diketik atau ditempel.
watch(
    () => form.target_user_id,
    (value) => (form.target_user_id = value.replace(/\D/g, '')),
);
watch(
    () => form.whatsapp,
    (value) => (form.whatsapp = value.replace(/\D/g, '')),
);

watch(
    () => [form.whatsapp, form.email, form.id_confirmed],
    ([whatsapp, email, idConfirmed]) => isGuest && saveContact({ whatsapp, email, id_confirmed: idConfirmed }),
);

// Pesan galat hilang begitu field diubah, tidak menunggu tombol Beli ditekan lagi.
['target_user_id', 'target_zone_id', 'whatsapp', 'id_confirmed'].forEach((field) =>
    watch(
        () => form[field],
        () => form.clearErrors(field),
    ),
);

const isLoadingChannels = shallowRef(false);

const selectedProduct = computed(() => allProducts.find((product) => product.id === form.product_id) ?? null);

const selectedChannel = computed(() => paymentChannels.find((channel) => channel.code === form.payment_method) ?? null);

// shortcut: hanya tampilan (checkout server masih menerima kode lain); hapus daftar ini setelah debug pembayaran selesai.
const debugChannelCodes = ['SP', 'SA', 'DA']; // ShopeePay QRIS, ShopeePay App, DANA

const channelGroups = computed(() =>
    channelGroupOrder
        .map((label) => ({
            label,
            channels: paymentChannels.filter((channel) => channel.group === label && debugChannelCodes.includes(channel.code)),
        }))
        .filter((group) => group.channels.length > 0),
);

const isBuying = computed(() => form.processing || nicknameHttp.processing || isLoadingChannels.value);

// Validasi dijalankan saat Beli ditekan (tombol tidak dinonaktifkan), supaya pembeli tahu field mana yang kurang.
function missingFieldErrors() {
    const errors = {
        product_id: selectedProduct.value ? null : 'Pilih item top up dulu.',
        target_user_id: form.target_user_id.trim() ? null : `${game.userIdLabel} wajib diisi.`,
        target_zone_id: game.requiresZoneId && !form.target_zone_id.trim() ? `${game.zoneIdLabel} wajib diisi.` : null,
        payment_method: selectedChannel.value ? null : 'Pilih metode pembayaran dulu.',
        whatsapp: form.whatsapp.trim() ? null : 'Nomor WhatsApp wajib diisi.',
        id_confirmed: form.id_confirmed ? null : 'Centang konfirmasi ID dulu.',
    };

    return Object.fromEntries(Object.entries(errors).filter(([, message]) => message));
}

function selectProduct(product) {
    if (isSelected(product)) {
        return;
    }

    form.product_id = product.id;
    form.payment_method = null;
    form.clearErrors('product_id', 'payment_method');

    router.reload({
        only: ['paymentChannels'],
        data: { product: product.id },
        preserveScroll: true,
        onStart: () => (isLoadingChannels.value = true),
        onFinish: () => (isLoadingChannels.value = false),
    });
}

function selectChannel(channel) {
    form.payment_method = channel.code;
    form.clearErrors('payment_method');
}

// Cek nickname hanya menampilkan hasil; "Lanjut bayar" tetap tersedia walau cek gagal (usulan dokumen, belum dikonfirmasi PO).
const nicknameHttp = useHttp({ target_user_id: '', target_zone_id: '' });
const nicknameDialog = useTemplateRef('nicknameDialog');
const nicknamePlayer = shallowRef(null);

// Loading cek ditampilkan di tombol Beli Sekarang; dialog terbuka setelah hasilnya ada.
const buyButtonLabel = computed(() => {
    if (form.processing) {
        return 'Memproses…';
    }

    return nicknameHttp.processing ? 'Mengecek…' : 'Beli Sekarang';
});

async function submit() {
    const errors = missingFieldErrors();

    form.clearErrors();

    if (Object.keys(errors).length) {
        form.setError(errors);
        await nextTick();
        document.querySelector('[aria-invalid="true"]')?.focus();

        return;
    }

    nicknamePlayer.value = null;

    if (nicknameUrl) {
        nicknameHttp.target_user_id = form.target_user_id;
        nicknameHttp.target_zone_id = form.target_zone_id;

        try {
            nicknamePlayer.value = (await nicknameHttp.post(nicknameUrl)) ?? null;
        } catch {
            nicknamePlayer.value = null;
        }
    }

    nicknameDialog.value.showModal();
}

function closeNicknameDialog() {
    nicknameDialog.value.close();
}

function confirmCheckout() {
    closeNicknameDialog();
    form.post(checkoutUrl, { preserveScroll: true });
}

function isSelected(product) {
    return form.product_id === product.id;
}

function productCardClass(product) {
    return isSelected(product)
        ? 'border-brand bg-brand/10'
        : 'border-border bg-ground hover:border-brand/50';
}

// QRIS jadi pilihan utama: kartu emas (token warning) dan selalu satu baris penuh.
function channelCardClass(channel, isFeatured) {
    if (form.payment_method === channel.code) {
        return 'border-brand bg-brand/10';
    }

    return isFeatured
        ? 'border-warning/60 bg-warning/10 hover:border-warning'
        : 'border-border bg-ground hover:border-brand/50';
}
</script>

<template>

    <Head :title="game.name" />

    <AppLayout>
        <section class="relative overflow-hidden rounded-lg border border-border bg-surface">
            <img v-if="game.bannerUrl" :src="game.bannerUrl" alt=""
                class="absolute inset-0 size-full object-cover opacity-30" />
            <div v-else class="pointer-events-none absolute inset-0 bg-tech-grid opacity-45" aria-hidden="true"></div>
            <span class="absolute inset-x-0 top-0 h-0.5 bg-brand" aria-hidden="true"></span>

            <div class="relative flex items-end gap-4 p-5 pt-10 sm:gap-6 sm:p-8 sm:pt-14">
                <GameCover :game="game" class="size-20 shrink-0 rounded-lg border border-border sm:size-28" />
                <div class="min-w-0">
                    <Link :href="route('home')"
                        class="focus-ring inline-flex items-center gap-1.5 rounded-sm font-mono text-[11px] uppercase tracking-[0.14em] text-muted transition-colors hover:text-brand-highlight">
                        <svg class="size-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                        </svg>
                        Semua game
                    </Link>
                    <h1 class="mt-2 truncate font-display text-2xl font-bold tracking-tight sm:text-3xl">{{ game.name }}
                    </h1>
                    <p class="mt-0.5 font-mono text-xs uppercase tracking-[0.12em] text-muted">{{ game.publisher }}</p>
                </div>
            </div>
        </section>

        <div v-if="accounts.total" class="mt-6 flex flex-wrap gap-2" role="tablist" aria-label="Kategori layanan game">
            <button
                type="button"
                role="tab"
                :aria-selected="activeSection === 'topup'"
                class="focus-ring inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border px-4 font-mono text-[11px] uppercase tracking-[0.12em] transition-colors"
                :class="
                    activeSection === 'topup'
                        ? 'border-brand bg-brand font-semibold text-text'
                        : 'border-border bg-surface text-muted hover:border-brand/50 hover:text-text'
                "
                @click="activeSection = 'topup'"
            >
                <span>Top Up Game</span>
                <span class="rounded-sm bg-ground/35 px-1.5 py-0.5 text-[10px]">{{ products.length }}</span>
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="activeSection === 'accounts'"
                class="focus-ring inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border px-4 font-mono text-[11px] uppercase tracking-[0.12em] transition-colors"
                :class="
                    activeSection === 'accounts'
                        ? 'border-brand bg-brand font-semibold text-text'
                        : 'border-border bg-surface text-muted hover:border-brand/50 hover:text-text'
                "
                @click="activeSection = 'accounts'"
            >
                <span>Stok Akun</span>
                <span class="rounded-sm bg-ground/35 px-1.5 py-0.5 text-[10px]">{{ accounts.total }}</span>
            </button>
        </div>

        <form v-show="activeSection === 'topup'" class="mt-6 grid gap-6 lg:grid-cols-3" novalidate @submit.prevent="submit">
            <div class="flex flex-col gap-5 lg:col-span-2">
                <BaseCard>
                    <h2 class="mb-4 flex items-center gap-3 font-display text-base font-bold tracking-tight">
                        <span
                            class="clip-corner-sm grid size-7 shrink-0 place-items-center bg-brand font-mono text-xs font-bold text-text">01</span>
                        Masukkan data akun
                    </h2>
                    <div class="grid gap-3" :class="{ 'sm:grid-cols-2': game.requiresZoneId }">
                        <BaseInput v-model="form.target_user_id" :label="game.userIdLabel"
                            :error="form.errors.target_user_id" required type="text" inputmode="numeric"
                            autocomplete="off" :placeholder="`Masukkan ${game.userIdLabel}`" />
                        <BaseInput v-if="game.requiresZoneId" v-model="form.target_zone_id" :label="game.zoneIdLabel"
                            :error="form.errors.target_zone_id" required type="text" inputmode="numeric"
                            autocomplete="off" :placeholder="`Masukkan ${game.zoneIdLabel}`" />
                    </div>
                    <BaseAlert v-if="game.instruction" class="mt-4">
                        {{ game.instruction }}
                    </BaseAlert>
                </BaseCard>

                <BaseCard>
                    <h2 class="mb-4 flex items-center gap-3 font-display text-base font-bold tracking-tight">
                        <span
                            class="clip-corner-sm grid size-7 shrink-0 place-items-center bg-brand font-mono text-xs font-bold text-text">02</span>
                        Pilih item
                    </h2>

                    <template v-if="products.length">
                        <div v-if="productGroupTabs.length" class="mb-4 flex flex-wrap gap-2" role="group" aria-label="Filter grup item top up">
                            <button
                                v-for="tab in productGroupTabs"
                                :key="tab.key"
                                type="button"
                                :aria-pressed="currentProductGroup === tab.key"
                                class="focus-ring min-h-10 cursor-pointer rounded-md border px-3 py-1.5 font-mono text-[11px] uppercase tracking-[0.1em] transition-colors"
                                :class="
                                    currentProductGroup === tab.key
                                        ? 'border-brand bg-brand font-semibold text-text'
                                        : 'border-border bg-ground text-muted hover:border-brand/50 hover:text-text'
                                "
                                @click="activeProductGroup = tab.key"
                            >
                                {{ tab.label }} ({{ tab.count }})
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <button v-for="(product, index) in filteredProducts" :key="product.id" type="button"
                                :style="{ '--i': Math.min(index, 12) }"
                                :aria-pressed="isSelected(product)"
                                class="focus-ring stagger animate-enter relative flex cursor-pointer flex-col items-start rounded-md border p-3.5 text-left transition-colors"
                                :class="productCardClass(product)" @click="selectProduct(product)">
                                <span class="pr-6 font-display text-sm font-semibold leading-snug text-text">{{
                                    product.name }}</span>
                                <BaseBadge v-if="product.isFlashSale" variant="brand" class="mt-1.5">Flash Sale</BaseBadge>
                                <span v-if="product.strikePrice"
                                    class="mt-1.5 font-mono text-xs text-muted line-through">{{ product.strikePrice
                                    }}</span>
                                <span class="mt-1 font-mono text-base font-bold text-price">{{ product.price
                                    }}</span>

                                <svg v-if="isSelected(product)" aria-hidden="true"
                                    class="absolute top-2.5 right-2.5 size-4 text-brand-highlight" viewBox="0 0 24 24"
                                    fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm13.36-1.814a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z"
                                        clip-rule="evenodd" />
                                </svg>
                            </button>
                        </div>
                        <p v-if="form.errors.product_id" class="mt-3 text-xs text-danger">{{ form.errors.product_id }}
                        </p>
                    </template>
                    <EmptyState v-else title="Belum ada item"
                        description="Produk untuk game ini belum tersedia saat ini." />
                </BaseCard>

                <BaseCard>
                    <h2 class="mb-4 flex items-center gap-3 font-display text-base font-bold tracking-tight">
                        <span
                            class="clip-corner-sm grid size-7 shrink-0 place-items-center bg-brand font-mono text-xs font-bold text-text">03</span>
                        Pilih pembayaran
                    </h2>

                    <p v-if="!selectedProduct" class="text-sm text-muted">Pilih item dulu untuk melihat metode
                        pembayaran dan biayanya.
                    </p>
                    <div v-else-if="isLoadingChannels" class="grid animate-fade gap-3 sm:grid-cols-2" role="status">
                        <span class="h-[90px] animate-pulse rounded-lg border border-border bg-surface-raised sm:col-span-2"></span>
                        <span class="h-[90px] animate-pulse rounded-lg border border-border bg-surface-raised"></span>
                        <span class="h-[90px] animate-pulse rounded-lg border border-border bg-surface-raised"></span>
                        <span class="sr-only">Memuat metode pembayaran…</span>
                    </div>
                    <BaseAlert v-else-if="!channelGroups.length" variant="warning">
                        Metode pembayaran belum tersedia. Coba pilih item lagi beberapa saat lagi.
                    </BaseAlert>
                    <template v-else>
                        <div v-for="(group, groupIndex) in channelGroups" :key="group.label"
                            class="animate-fade" :class="{ 'mt-4': groupIndex > 0 }">
                            <h3 class="mb-2 font-mono text-[10px] uppercase tracking-[0.16em] text-muted">{{ group.label
                                }}</h3>
                            <div class="grid gap-3" :class="group.label === 'QRIS' ? 'grid-cols-1' : 'sm:grid-cols-2'">
                                <button v-for="channel in group.channels" :key="channel.code" type="button"
                                    :aria-pressed="form.payment_method === channel.code"
                                    class="focus-ring flex min-w-0 cursor-pointer items-center gap-4 rounded-lg border p-4 text-left transition-colors"
                                    :class="channelCardClass(channel, group.label === 'QRIS')"
                                    @click="selectChannel(channel)">
                                    <span class="grid h-14 w-24 shrink-0 place-items-center rounded-md bg-white">
                                        <img v-if="channel.iconUrl" :src="channel.iconUrl" alt="" loading="lazy"
                                            class="max-h-9 max-w-20 object-contain" />
                                        <span v-else class="font-mono text-xs font-bold text-ground">{{ channel.code
                                            }}</span>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-bold text-text sm:text-base"
                                            :title="channel.name">{{ channel.name }}</span>
                                        <BaseBadge v-if="group.label === 'QRIS'" variant="warning" class="mt-1.5">
                                            Rekomendasi</BaseBadge>
                                    </span>
                                </button>
                            </div>
                        </div>
                    </template>
                    <p v-if="form.errors.payment_method" class="mt-3 text-xs text-danger">{{ form.errors.payment_method
                        }}</p>
                </BaseCard>

                <BaseCard>
                    <h2 class="mb-4 flex items-center gap-3 font-display text-base font-bold tracking-tight">
                        <span
                            class="clip-corner-sm grid size-7 shrink-0 place-items-center bg-brand font-mono text-xs font-bold text-text">04</span>
                        Detail kontak
                    </h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <BaseInput v-model="form.whatsapp" label="WhatsApp" :error="form.errors.whatsapp" type="tel"
                            inputmode="numeric" autocomplete="tel" required placeholder="08xxxxxxxxxx" />
                        <BaseInput v-model="form.email" label="Email" :error="form.errors.email" type="email"
                            autocomplete="email" placeholder="nama@email.com" />
                    </div>
                    <p class="mt-3 text-xs text-muted">Status pesanan dikirim ke kontak ini. Kolom bertanda <span
                            class="text-danger">*</span> wajib diisi.</p>

                    <BaseCheckbox v-model="form.id_confirmed" :error="form.errors.id_confirmed"
                        class="mt-5 border-t border-border pt-4">
                        ID yang saya masukkan sudah benar. Kesalahan ID bukan tanggung jawab penjual.
                    </BaseCheckbox>
                </BaseCard>
            </div>

            <aside class="hidden lg:block">
                <BaseCard as="div" class="sticky top-24">
                    <p class="font-mono text-[10px] uppercase tracking-[0.2em] text-muted">Ringkasan</p>
                    <h2 class="mt-1 font-display text-lg font-bold tracking-tight">Detail pesanan</h2>
                    <dl class="mt-4 flex flex-col gap-3 border-t border-border pt-4 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Game</dt>
                            <dd class="text-right font-medium">{{ game.name }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Item</dt>
                            <dd class="text-right font-medium">{{ selectedProduct?.name ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Harga</dt>
                            <dd class="text-right font-mono">{{ selectedProduct?.price ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Metode bayar</dt>
                            <dd class="text-right font-medium">{{ selectedChannel?.name ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Biaya admin</dt>
                            <dd class="text-right font-mono">{{ selectedChannel?.fee ?? '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-t border-border pt-3">
                            <dt class="font-medium">Total</dt>
                            <dd class="text-right font-mono font-bold text-price">{{ selectedChannel?.total ??
                                '-' }}</dd>
                        </div>
                    </dl>

                    <BaseButton type="submit" :disabled="isBuying" :loading="isBuying" block size="lg" class="mt-5">
                        {{ buyButtonLabel }}
                    </BaseButton>
                </BaseCard>
            </aside>

            <div class="fixed inset-x-0 bottom-[57px] z-30 border-t border-border bg-surface px-4 py-3 lg:hidden">
                <div class="mx-auto flex max-w-7xl items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate text-xs text-muted">
                            {{ selectedProduct ? [selectedProduct.name, selectedChannel?.name].filter(Boolean).join(' · ') : 'Belum pilih item' }}
                        </p>
                        <p class="font-mono text-sm font-bold text-price">{{ selectedChannel?.total ??
                            selectedProduct?.price ?? '-' }}</p>
                    </div>
                    <BaseButton type="submit" :disabled="isBuying" :loading="isBuying" size="md" class="shrink-0">
                        {{ buyButtonLabel }}
                    </BaseButton>
                </div>
            </div>
        </form>

        <section v-if="accounts.total && activeSection === 'accounts'" class="mt-6" aria-labelledby="game-accounts-title">
            <div class="mb-4 border-l-2 border-brand pl-3">
                <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Stok Akun Toko</p>
                <h2 id="game-accounts-title" class="font-display text-xl font-bold tracking-tight">Stok Akun {{ game.name }}</h2>
                <p class="mt-0.5 text-xs text-muted">{{ accounts.available }} akun tersedia · Pembelian dibantu admin via WhatsApp</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article
                    v-for="(account, index) in accounts.data"
                    :key="account.id"
                    :style="{ '--i': Math.min(index, 9) }"
                    class="stagger animate-enter flex flex-col overflow-hidden rounded-lg border border-border bg-surface transition-colors hover:border-brand-highlight"
                >
                    <div class="relative aspect-[16/10] overflow-hidden bg-surface-raised">
                        <img
                            v-if="account.photoUrl"
                            :src="account.photoUrl"
                            :alt="`Foto akun ${account.name}`"
                            loading="lazy"
                            decoding="async"
                            class="size-full object-cover"
                            :class="{ 'opacity-40 grayscale': account.isSold }"
                        />
                        <div v-else class="grid size-full place-items-center font-display text-3xl font-bold text-text/70" aria-hidden="true">
                            {{ gameInitials }}
                        </div>
                        <span v-if="account.isSold" class="absolute inset-0 grid place-items-center">
                            <span class="-rotate-6 rounded-md border-2 border-danger bg-ground/80 px-4 py-1.5 font-display text-lg font-bold tracking-[0.2em] text-danger">SOLD OUT</span>
                        </span>
                        <BaseBadge v-else-if="account.isFlashSale || account.discountPercent" variant="brand" class="absolute top-2.5 right-2.5 bg-ground/85">
                            {{ [account.isFlashSale ? 'Flash' : null, account.discountPercent ? `-${account.discountPercent}%` : null].filter(Boolean).join(' ') }}
                        </BaseBadge>
                    </div>

                    <div class="flex flex-1 flex-col justify-between gap-3 border-t border-border p-4">
                        <div class="min-w-0">
                            <p class="truncate font-mono text-[10px] uppercase tracking-[0.1em] text-muted">{{ game.name }}</p>
                            <h3 class="mt-0.5 truncate font-display text-base font-bold text-text">{{ account.name }}</h3>
                            <p v-if="account.publicInfo" class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-muted">
                                {{ account.publicInfo }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-2 border-t border-border pt-3">
                            <div>
                                <p v-if="account.strikePrice" class="font-mono text-[11px] text-muted line-through">{{ account.strikePrice }}</p>
                                <p class="font-mono text-base font-bold" :class="account.isSold ? 'text-muted' : 'text-price'">{{ account.price }}</p>
                            </div>
                            <a
                                v-if="account.whatsappUrl"
                                :href="account.whatsappUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="focus-ring inline-flex min-h-11 items-center rounded-md bg-brand px-3 py-1.5 font-display text-xs font-semibold text-text transition-colors hover:bg-brand-hover"
                            >
                                Beli via WhatsApp
                            </a>
                            <BaseBadge v-else-if="account.isSold" variant="danger">Sold Out</BaseBadge>
                            <BaseBadge v-else variant="success">Tersedia</BaseBadge>
                        </div>
                    </div>
                </article>
            </div>

            <PaginationNav :page="accounts" :only="['accounts']" label="Halaman stok akun" />
        </section>

        <dialog id="nickname-dialog" ref="nicknameDialog" closedby="any" aria-labelledby="nickname-dialog-title"
            class="m-auto w-[calc(100%-2rem)] max-w-md overscroll-contain rounded-lg border border-border bg-surface p-0 text-text backdrop:overflow-hidden backdrop:overscroll-contain backdrop:bg-black/70">
            <div class="flex flex-col gap-4 p-5 sm:p-6">
                <h2 id="nickname-dialog-title" class="font-display text-lg font-bold tracking-tight">Konfirmasi pesanan
                </h2>

                <BaseAlert v-if="!nicknameUrl">Cek nickname belum tersedia untuk game ini.</BaseAlert>
                <div v-else-if="nicknamePlayer?.username"
                    class="rounded-md border border-success/30 bg-success/5 p-3.5">
                    <p class="font-mono text-[11px] uppercase tracking-[0.12em] text-muted">Nickname</p>
                    <p class="break-all font-display text-lg font-bold">{{ nicknamePlayer.username }}</p>
                </div>
                <BaseAlert v-else variant="warning">
                    Nickname tidak dapat dipastikan. Periksa kembali {{ game.userIdLabel }} sebelum membayar.
                </BaseAlert>

                <dl class="grid gap-2.5 rounded-md border border-border bg-ground p-3.5 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">{{ game.userIdLabel }}</dt>
                        <dd class="break-all text-right font-mono">
                            {{ form.target_user_id }}<template v-if="game.requiresZoneId"> ({{ form.target_zone_id
                                }})</template>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Item</dt>
                        <dd class="text-right">{{ selectedProduct?.name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Metode</dt>
                        <dd class="text-right">{{ selectedChannel?.name }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Biaya admin</dt>
                        <dd class="text-right font-mono">{{ selectedChannel?.fee ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-border pt-2.5">
                        <dt class="font-medium">Total</dt>
                        <dd class="text-right font-mono font-bold text-price">{{ selectedChannel?.total ?? '-'
                            }}</dd>
                    </div>
                </dl>

                <div class="grid grid-cols-2 gap-3">
                    <BaseButton variant="secondary" @click="closeNicknameDialog">Batal</BaseButton>
                    <BaseButton :disabled="form.processing" :loading="form.processing" @click="confirmCheckout">Lanjut
                        bayar
                    </BaseButton>
                </div>
            </div>
        </dialog>

        <div v-if="form.processing" class="animate-fade fixed inset-0 z-50 grid place-items-center bg-ground/85 p-4 backdrop-blur-sm"
            role="status" aria-live="polite">
            <div class="flex max-w-xs flex-col items-center gap-4 text-center">
                <span class="relative grid size-16 place-items-center" aria-hidden="true">
                    <span class="absolute inset-0 animate-ping rounded-full bg-brand/30"></span>
                    <span class="size-16 animate-spin rounded-full border-4 border-brand/25 border-t-brand-highlight"></span>
                </span>
                <p class="font-display text-lg font-bold tracking-tight">Menyiapkan pembayaran…</p>
                <p class="text-sm text-muted">Jangan tutup atau muat ulang halaman ini.</p>
            </div>
        </div>
    </AppLayout>
</template>
