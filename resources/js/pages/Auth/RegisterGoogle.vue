<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import UserAvatar from '../../components/UserAvatar.vue';
import BaseAlert from '../../components/ui/BaseAlert.vue';
import BaseButton from '../../components/ui/BaseButton.vue';
import BaseCard from '../../components/ui/BaseCard.vue';
import BaseInput from '../../components/ui/BaseInput.vue';
import AppLayout from '../../layouts/AppLayout.vue';

const { name, email, avatarUrl } = defineProps({
    name: { type: String, required: true },
    email: { type: String, required: true },
    avatarUrl: { type: String, default: null },
});

const form = useForm({
    whatsapp: '',
});

function submit() {
    form.post(route('register.google.store'));
}
</script>

<template>
    <Head title="Lengkapi pendaftaran" />

    <AppLayout>
        <div class="mx-auto flex min-h-[65vh] max-w-md items-center py-6">
            <BaseCard padding="lg" class="w-full border-l-2 border-l-brand">
                <p class="flex items-center gap-3 font-mono text-[10px] uppercase tracking-[0.22em] text-brand-highlight">
                    <span class="h-px w-6 bg-brand" aria-hidden="true"></span>
                    Daftar dengan Google
                </p>
                <h1 class="mt-3 font-display text-2xl font-bold tracking-tight text-text">Satu langkah lagi.</h1>

                <BaseAlert class="mt-4" role="status">
                    Kamu harus mengisi nomor WhatsApp terlebih dahulu untuk menyelesaikan pendaftaran.
                </BaseAlert>

                <div class="mt-5 flex items-center gap-3 rounded-md border border-border bg-ground p-3">
                    <div
                        class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-full border border-border bg-surface-raised font-display text-lg font-bold text-text"
                        aria-hidden="true"
                    >
                        <UserAvatar :src="avatarUrl" :name="name" />
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-text">{{ name }}</p>
                        <p class="truncate text-xs text-muted">{{ email }}</p>
                    </div>
                </div>

                <form class="mt-5 flex flex-col gap-4" @submit.prevent="submit">
                    <BaseInput
                        v-model="form.whatsapp"
                        label="WhatsApp"
                        type="tel"
                        inputmode="tel"
                        autocomplete="tel"
                        enterkeyhint="done"
                        placeholder="08xxxxxxxxxx"
                        :error="form.errors.whatsapp"
                        autofocus
                        required
                    />

                    <BaseButton type="submit" block size="lg" :disabled="form.processing" class="mt-1">
                        {{ form.processing ? 'Mendaftarkan...' : 'Selesaikan pendaftaran' }}
                    </BaseButton>
                </form>

                <p class="mt-6 border-t border-border pt-5 text-center text-sm text-muted">
                    Bukan akun ini?
                    <Link :href="route('login')" class="focus-ring rounded-sm font-semibold text-brand-highlight hover:text-text">
                        Batal
                    </Link>
                </p>
            </BaseCard>
        </div>
    </AppLayout>
</template>
