<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, useTemplateRef } from 'vue';
import { route } from 'ziggy-js';
import UserAvatar from './UserAvatar.vue';

const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? null);
const profileTrigger = useTemplateRef('profileTrigger');
const profileMenu = useTemplateRef('profileMenu');

function logout() {
    router.post(route('logout'));
}

function closeProfileMenu() {
    profileMenu.value?.hidePopover();
}

/** Fallback browser tanpa CSS anchor positioning: tanpa ini popover muncul di tengah layar, lepas dari avatar. */
function placeProfileMenu(event) {
    if (event.newState !== 'open' || CSS.supports('position-area: block-end')) {
        return;
    }

    const rect = profileTrigger.value.getBoundingClientRect();
    Object.assign(profileMenu.value.style, {
        top: `${rect.bottom}px`,
        right: `${document.documentElement.clientWidth - rect.right}px`,
    });
}
</script>

<template>
    <div v-if="authUser" class="flex shrink-0">
        <button
            ref="profileTrigger"
            type="button"
            popovertarget="profile-menu"
            :aria-label="`Menu akun ${authUser.name}`"
            class="focus-ring grid size-9 cursor-pointer place-items-center overflow-hidden rounded-full border border-border bg-surface-raised font-mono text-sm font-semibold text-text transition-colors hover:border-brand"
        >
            <UserAvatar :src="authUser.avatarUrl" :name="authUser.name" />
        </button>
        <!-- Popover langsung setelah trigger: light-dismiss, Esc, dan kembalinya fokus ditangani browser. -->
        <div
            id="profile-menu"
            ref="profileMenu"
            popover
            class="inset-auto m-0 mt-2 w-60 rounded-lg border border-border bg-surface p-1.5 text-text shadow-xl [position-area:block-end_span-inline-start] [position-try-fallbacks:flip-block,flip-inline]"
            @toggle="placeProfileMenu"
        >
            <div class="border-b border-border px-3 pt-2 pb-3">
                <p class="truncate text-sm font-semibold">{{ authUser.name }}</p>
                <p class="truncate text-xs text-muted">{{ authUser.email }}</p>
            </div>
            <div class="flex flex-col pt-1.5 font-mono text-[11px] uppercase tracking-[0.18em]">
                <Link
                    :href="route('member.index')"
                    class="focus-ring rounded-md px-3 py-2.5 text-muted transition-colors hover:bg-surface-raised hover:text-text"
                    @click="closeProfileMenu"
                >
                    Dashboard
                </Link>
                <Link
                    :href="route('orders.index')"
                    class="focus-ring rounded-md px-3 py-2.5 text-muted transition-colors hover:bg-surface-raised hover:text-text"
                    @click="closeProfileMenu"
                >
                    Riwayat pesanan
                </Link>
                <button
                    type="button"
                    class="focus-ring cursor-pointer rounded-md px-3 py-2.5 text-left uppercase text-danger transition-colors hover:bg-surface-raised"
                    @click="logout"
                >
                    Keluar
                </button>
            </div>
        </div>
    </div>
</template>
