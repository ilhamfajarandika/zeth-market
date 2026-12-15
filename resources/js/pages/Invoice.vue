<script setup>
import { Head, Link, usePoll } from '@inertiajs/vue3';
import { computed, onMounted, onScopeDispose, shallowRef, useTemplateRef, watch } from 'vue';
import CopyButton from '../components/CopyButton.vue';
import BaseAlert from '../components/ui/BaseAlert.vue';
import BaseButton from '../components/ui/BaseButton.vue';
import BaseCard from '../components/ui/BaseCard.vue';
import AppLayout from '../layouts/AppLayout.vue';

const { order } = defineProps({
    order: { type: Object, required: true },
});

// Status berubah lewat callback Duitku/Melo di server; cek ulang tiap 5 detik sampai status final.
const { stop } = usePoll(1000, { only: ['order'] }, { autoStart: !order.status.isFinal });
watch(
    () => order.status.isFinal,
    (isFinal) => isFinal && stop(),
);

// Popup hanya saat status berubah jadi sukses di halaman yang sedang terbuka, bukan tiap invoice sukses dibuka lagi.
const successDialog = useTemplateRef('successDialog');
watch(
    () => order.status.value,
    (status) => status === 'success' && successDialog.value.showModal(),
);

// Hitung mundur dari sisa detik buatan server (bukan jam perangkat); acuan diambil sekali, tidak ikut polling.
const remaining = shallowRef(order.payment?.secondsLeft ?? null);
const isExpired = computed(() => remaining.value === 0);
const clock = computed(() => `${String(Math.floor(remaining.value / 60)).padStart(2, '0')}:${String(remaining.value % 60).padStart(2, '0')}`);

const deadline = Date.now() + (remaining.value ?? 0) * 1000;
let countdownTimer = null;
onMounted(() => {
    if (remaining.value === null) {
        return;
    }

    countdownTimer = setInterval(() => {
        remaining.value = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        remaining.value === 0 && clearInterval(countdownTimer);
    }, 1000);
});
onScopeDispose(() => clearInterval(countdownTimer));

const progressSteps = ['Pesanan dibuat', 'Dibayar', 'Diproses', 'Selesai'];
const stepByStatus = { pending: 0, paid: 1, processing: 2, success: 3 };
const currentStep = computed(() => stepByStatus[order.status.value] ?? null);
const waitingLabel = computed(() => (order.status.value === 'pending' ? 'Menunggu pembayaran…' : 'Top up sedang diproses…'));

const details = computed(() =>
    [
        ['Game', order.gameName],
        ['Item', order.productName],
        ['ID tujuan', order.target],
        ['Metode bayar', order.paymentMethod],
        ['Tanggal', order.createdAt],
    ].filter(([, value]) => value),
);
</script>

<template>

    <Head :title="`Invoice ${order.invoice}`" />

    <AppLayout>
        <div class="mx-auto flex max-w-2xl flex-col gap-5">
            <BaseCard padding="lg" class="animate-enter">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-mono text-[10px] uppercase tracking-[0.2em] text-muted">Nomor invoice</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-2.5">
                            <h1 class="font-mono text-xl font-bold tracking-wide sm:text-2xl">{{ order.invoice }}</h1>
                        </div>
                    </div>
                </div>

                <ol v-if="currentStep !== null" class="mt-6 grid grid-cols-4 gap-2">
                    <li v-for="(stepLabel, index) in progressSteps" :key="stepLabel" class="flex flex-col gap-2">
                        <span class="relative h-1 overflow-hidden rounded-xs" :class="index <= currentStep ? 'bg-brand' : 'bg-border'">
                            <span v-if="index === currentStep && !order.status.isFinal"
                                class="absolute inset-0 animate-sweep bg-brand-highlight/80"></span>
                        </span>
                        <span class="font-mono text-[10px] uppercase tracking-[0.06em] sm:text-[11px]"
                            :class="index <= currentStep ? 'text-text' : 'text-muted'">
                            {{ stepLabel }}
                        </span>
                    </li>
                </ol>

                <p v-if="currentStep !== null && !order.status.isFinal"
                    class="mt-4 flex items-center gap-1.5" role="status">
                    <span v-for="dot in 3" :key="dot" class="size-2 animate-bounce rounded-full bg-brand-highlight"
                        :style="{ animationDelay: `${dot * 150}ms` }" aria-hidden="true"></span>
                    <span class="sr-only">{{ waitingLabel }}</span>
                </p>

                <BaseAlert v-else-if="order.status.value === 'success'" variant="success" title="Top up berhasil"
                    class="mt-5">
                    {{ order.productName }} sudah dikirim<template v-if="order.target"> ke ID <strong>{{ order.target
                            }}</strong></template> di {{ order.gameName }}. Buka game untuk mengecek. Jika belum
                    masuk, hubungi admin dan sebutkan nomor invoice ini.
                </BaseAlert>

                <BaseAlert v-else variant="danger" class="mt-5">
                    Pesanan ini berstatus <strong>{{ order.status.label }}</strong>. Hubungi admin jika kamu sudah
                    melakukan pembayaran.
                </BaseAlert>
            </BaseCard>

            <BaseCard padding="lg" class="stagger animate-enter" style="--i: 2">
                <p class="font-mono text-[10px] uppercase tracking-[0.2em] text-muted">Rincian</p>
                <h2 class="mt-1 mb-4 font-display text-lg font-bold tracking-tight">Detail pesanan</h2>
                <dl class="flex flex-col gap-3 text-sm">
                    <div v-for="[label, value] in details" :key="label" class="flex justify-between gap-4">
                        <dt class="text-muted">{{ label }}</dt>
                        <dd class="text-right font-medium">{{ value }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-border pt-3">
                        <dt class="text-muted">Harga</dt>
                        <dd class="font-mono">{{ order.price }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-muted">Biaya admin</dt>
                        <dd class="font-mono">{{ order.fee }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-t border-border pt-3 text-base font-bold">
                        <dt class="font-display">Total</dt>
                        <dd class="font-mono text-price">{{ order.total }}</dd>
                    </div>
                </dl>
            </BaseCard>

            <BaseCard v-if="order.payment" variant="accent" padding="lg" class="stagger animate-enter" style="--i: 4">
                <p class="font-mono text-[10px] uppercase tracking-[0.2em] text-brand-highlight">Pembayaran</p>
                <h2 class="mt-1 font-display text-lg font-bold tracking-tight">Instruksi pembayaran</h2>
                <p v-if="order.expiresAt" class="mt-1.5 text-sm text-muted">
                    Bayar sebelum <strong class="text-text">{{ order.expiresAt }}</strong>.
                </p>

                <p v-if="remaining !== null && !isExpired" class="mt-3 flex items-center gap-2 text-sm text-muted">
                    Sisa waktu
                    <span role="timer" class="font-mono text-lg font-bold tabular-nums"
                        :class="remaining <= 60 ? 'text-danger' : 'text-text'">{{ clock }}</span>
                </p>

                <BaseAlert v-if="isExpired" variant="danger" title="Waktu pembayaran habis" class="mt-4">
                    Jika kamu sudah membayar, tunggu sebentar: status pesanan diperbarui otomatis. Jika belum,
                    jangan bayar lagi dan buat pesanan baru.
                </BaseAlert>

                <template v-else>
                    <div v-if="order.payment.qrImage" class="mt-4 flex flex-col items-center gap-2">
                        <img :src="order.payment.qrImage" alt="Kode QRIS" class="size-64 rounded-md bg-white p-3" />
                        <p class="text-sm text-muted">Scan dengan aplikasi e-wallet atau m-banking yang mendukung QRIS.</p>
                        <BaseButton :href="route('invoice.qris', order.invoice)" download variant="secondary" size="sm">
                            Unduh QR
                        </BaseButton>
                    </div>

                    <div v-else-if="order.payment.code"
                        class="mt-4 flex items-center justify-between gap-3 rounded-md border border-border bg-ground p-4">
                        <code class="font-mono text-lg break-all text-text">{{ order.payment.code }}</code>
                        <CopyButton :text="order.payment.code" />
                    </div>

                    <BaseButton v-if="order.payment.url" :href="order.payment.url" target="_blank" rel="noopener" block
                        size="lg" class="mt-4">
                        Bayar sekarang
                    </BaseButton>

                    <p v-if="!order.payment.code && !order.payment.url" class="mt-3 text-sm text-muted">
                        Instruksi pembayaran akan tampil di sini setelah integrasi payment gateway.
                    </p>
                </template>
            </BaseCard>

            <BaseCard v-if="order.serialNumber" variant="success" padding="lg" class="animate-enter">
                <p class="font-mono text-[10px] uppercase tracking-[0.2em] text-success">Selesai</p>
                <h2 class="mt-1 font-display text-lg font-bold text-text">Top up berhasil</h2>
                <p class="mt-1.5 text-sm text-muted">Nomor referensi (SN):</p>
                <div
                    class="mt-3 flex items-center justify-between gap-3 rounded-md border border-border bg-ground p-3.5">
                    <code class="font-mono text-sm break-all text-text">{{ order.serialNumber }}</code>
                    <CopyButton :text="order.serialNumber" />
                </div>
            </BaseCard>

            <Link :href="route('home')"
                class="focus-ring mx-auto inline-flex items-center gap-1.5 rounded-sm font-mono text-xs uppercase tracking-[0.14em] text-muted transition-colors hover:text-brand-highlight">
                <svg class="size-3.5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2"
                    stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Kembali ke beranda
            </Link>
        </div>

        <dialog ref="successDialog" closedby="any" aria-labelledby="success-dialog-title"
            class="m-auto w-[calc(100%-2rem)] max-w-sm overscroll-contain rounded-lg border border-border bg-surface p-0 text-text open:animate-enter backdrop:overflow-hidden backdrop:overscroll-contain backdrop:bg-black/70">
            <form method="dialog" class="flex flex-col items-center gap-4 p-6 text-center">
                <span class="grid size-16 place-items-center rounded-full bg-success/15 text-success"
                    aria-hidden="true">
                    <svg class="size-9" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </span>
                <h1 id="success-dialog-title" class="font-display text-xl font-bold tracking-tight">Top up berhasil!
                </h1>
                <p class="text-sm text-muted">
                    {{ order.productName }} sudah dikirim<template v-if="order.target"> ke ID <strong
                            class="text-text">{{ order.target }}</strong></template> di {{ order.gameName }}. Buka game
                    untuk mengecek.
                </p>
                <BaseButton :href="`${route('home')}#trending`" variant="secondary" block>Cek produk lain</BaseButton>
                <BaseButton type="submit" block autofocus>Tutup</BaseButton>
            </form>
        </dialog>
    </AppLayout>
</template>
