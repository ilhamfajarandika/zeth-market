<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, shallowRef } from 'vue';
import BaseButton from '../components/ui/BaseButton.vue';
import AppLayout from '../layouts/AppLayout.vue';

const page = usePage();
const links = computed(() => page.props.links);

const invoiceNumber = shallowRef('');
const invoiceMessage = shallowRef('');

const orderFacts = [
    ['Pembayaran', 'QRIS, E-Wallet, VA'],
    ['Proses', 'Otomatis setelah bayar'],
];

function lookupInvoice() {
    const invoice = invoiceNumber.value.trim().toUpperCase();

    if (!invoice) {
        invoiceMessage.value = 'Masukkan nomor invoice terlebih dahulu.';

        return;
    }

    invoiceMessage.value = '';
    router.visit(`${links.value.invoiceBase}/${encodeURIComponent(invoice)}`);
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
                            v-model="invoiceNumber"
                            type="text"
                            autocomplete="off"
                            placeholder="INV261128ABCD1234"
                            class="focus-ring h-11 w-full rounded-md border border-border bg-ground px-3.5 font-mono text-sm tracking-[0.06em] text-text uppercase placeholder:text-muted placeholder:normal-case focus:border-brand-highlight"
                        />
                        <BaseButton type="submit" block size="lg">Cek Pesanan</BaseButton>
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
    </AppLayout>
</template>
