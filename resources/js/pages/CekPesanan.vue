<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { shallowRef, useTemplateRef } from 'vue';
import { route } from 'ziggy-js';
import BaseButton from '../components/ui/BaseButton.vue';
import AppLayout from '../layouts/AppLayout.vue';

const form = useForm({ invoice: '' }).transform((data) => ({ invoice: data.invoice.trim().toUpperCase() }));
const invoiceMessage = shallowRef('');
const notFoundDialog = useTemplateRef('notFoundDialog');
const invoiceInput = useTemplateRef('invoiceInput');

const orderFacts = [
    ['Pembayaran', 'QRIS, E-Wallet, VA'],
    ['Proses', 'Otomatis setelah bayar'],
];

function lookupInvoice() {
    if (!form.invoice.trim()) {
        invoiceMessage.value = 'Masukkan nomor invoice terlebih dahulu.';

        return;
    }

    invoiceMessage.value = '';
    form.post(route('cek-pesanan.find'), { onError: () => notFoundDialog.value.showModal() });
}
</script>

<template>
    <Head title="Cek Pesanan" />

    <AppLayout>
        <section class="mx-auto max-w-md py-6 sm:py-10" aria-labelledby="cek-title">
            <div class="flex flex-col justify-between rounded-lg border border-border border-t-2 border-t-brand bg-surface p-4 sm:p-5">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-mono text-[10px] uppercase tracking-[0.18em] text-brand-highlight">Lacak Transaksi</p>
                        <span class="font-mono text-[10px] uppercase tracking-[0.14em] text-muted">Invoice</span>
                    </div>
                    <h1 id="cek-title" class="mt-1 font-display text-lg font-bold tracking-tight text-text">Cek Status Pesanan</h1>
                    <p class="mt-1 text-xs text-muted">
                        Masukkan nomor invoice untuk melihat status transaksi.
                    </p>

                    <form class="mt-3 flex flex-col gap-2" @submit.prevent="lookupInvoice">
                        <label class="sr-only" for="invoice-number">Nomor invoice</label>
                        <input
                            id="invoice-number"
                            ref="invoiceInput"
                            v-model="form.invoice"
                            type="text"
                            autocomplete="off"
                            placeholder="INV261128ABCD1234"
                            class="focus-ring h-11 w-full rounded-md border border-border bg-ground px-3.5 font-mono text-sm tracking-[0.06em] text-text uppercase placeholder:text-muted placeholder:normal-case focus:border-brand-highlight"
                        />
                        <BaseButton type="submit" block size="lg" :disabled="form.processing" :loading="form.processing">Cek Pesanan</BaseButton>
                    </form>

                    <p v-if="invoiceMessage" aria-live="polite" class="mt-2 text-xs text-danger">{{ invoiceMessage }}</p>
                </div>

                <dl class="mt-3 border-t border-border pt-2.5 text-xs">
                    <div v-for="[label, value] in orderFacts" :key="label" class="flex justify-between gap-4 py-1">
                        <dt class="text-muted">{{ label }}</dt>
                        <dd class="text-right font-medium text-text">{{ value }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <dialog ref="notFoundDialog" closedby="any" aria-labelledby="not-found-title"
            class="m-auto w-[calc(100%-2rem)] max-w-sm overscroll-contain rounded-lg border border-border bg-surface p-0 text-text open:animate-enter backdrop:overflow-hidden backdrop:overscroll-contain backdrop:bg-black/70"
            @close="invoiceInput.select()">
            <form method="dialog" class="flex flex-col items-center gap-4 p-6 text-center">
                <span class="grid size-16 place-items-center rounded-full bg-warning/15 text-warning" aria-hidden="true">
                    <svg class="size-9" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.2-5.2m0 0A7.5 7.5 0 1 0 5.2 5.2a7.5 7.5 0 0 0 10.6 10.6Z" />
                    </svg>
                </span>
                <h1 id="not-found-title" class="font-display text-xl font-bold tracking-tight">Invoice tidak ditemukan</h1>
                <p class="text-sm text-muted">{{ form.errors.invoice }}</p>
                <BaseButton type="submit" block autofocus>Coba lagi</BaseButton>
            </form>
        </dialog>
    </AppLayout>
</template>
