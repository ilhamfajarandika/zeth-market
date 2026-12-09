<script setup>
import { router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, shallowRef, useId, watch } from 'vue';
import { route } from 'ziggy-js';

const DEBOUNCE_MS = 250;

const DEFAULT_MOST_SEARCHED = [
    { key: 'ms-ff', label: 'Top Up Free Fire', tag: 'Top Up', query: 'Free Fire' },
    { key: 'ms-ml', label: 'Top Up Mobile Legends', tag: 'Top Up', query: 'Mobile Legends' },
    { key: 'ms-mlbb-acc', label: 'Stok Akun MLBB', tag: 'Stok Akun', query: 'MLBB' },
];

const { mostSearched = [] } = defineProps({
    mostSearched: { type: Array, default: () => [] },
});

const emit = defineEmits(['select-shortcut']);

const id = useId();
const listboxId = `${id}-list`;
const query = shallowRef('');
const isOpen = shallowRef(false);
const activeIndex = shallowRef(-1);
const results = shallowRef(null);
const status = shallowRef('idle'); // idle | loading | error

let debounceTimer = null;
let controller = null;

const mostSearchedList = computed(() => (mostSearched.length ? mostSearched : DEFAULT_MOST_SEARCHED));
const isEmptyQuery = computed(() => query.value.trim() === '');
const showMostSearched = computed(() => isOpen.value && isEmptyQuery.value && mostSearchedList.value.length > 0);
const showResultsPanel = computed(() => isOpen.value && !isEmptyQuery.value);
const showPanel = computed(() => showMostSearched.value || showResultsPanel.value);

// Satu daftar datar untuk navigasi keyboard; `groups` hanya untuk tampilan berkelompok.
const options = computed(() => {
    if (!results.value) {
        return [];
    }

    return [
        ...results.value.games.map((game) => ({ key: `game-${game.slug}`, group: 'games', title: game.name, subtitle: game.publisher, meta: null, thumbnailUrl: game.thumbnailUrl, url: game.url })),
        ...results.value.products.map((item) => ({ key: `product-${item.id}`, group: 'products', title: item.name, subtitle: item.gameName, meta: item.price, thumbnailUrl: item.thumbnailUrl, url: item.url })),
        ...results.value.accounts.map((item) => ({ key: `account-${item.id}`, group: 'accounts', title: item.name, subtitle: item.gameName, meta: item.price, thumbnailUrl: item.thumbnailUrl, url: item.url })),
    ].map((option, index) => ({ ...option, index }));
});

const GROUP_LABELS = { games: 'Game', products: 'Item Top Up', accounts: 'Akun Game' };
const groups = computed(() =>
    Object.entries(GROUP_LABELS)
        .map(([key, label]) => ({ key, label, options: options.value.filter((option) => option.group === key) }))
        .filter((group) => group.options.length),
);

const optionId = (index) => `${id}-option-${index}`;
const activeDescendant = computed(() => (showResultsPanel.value && activeIndex.value >= 0 ? optionId(activeIndex.value) : undefined));
const announcement = computed(() => {
    if (!showResultsPanel.value || status.value !== 'idle' || !results.value) {
        return '';
    }

    return `${options.value.length} hasil`;
});

async function fetchResults(keyword) {
    controller?.abort();
    controller = new AbortController();
    status.value = 'loading';

    try {
        const response = await fetch(route('search', { q: keyword }), {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        results.value = await response.json();
        activeIndex.value = -1;
        status.value = 'idle';
    } catch (error) {
        if (error.name !== 'AbortError') {
            status.value = 'error';
        }
    }
}

watch(query, (value) => {
    isOpen.value = true;
    clearTimeout(debounceTimer);
    const keyword = value.trim();

    if (keyword === '') {
        controller?.abort();
        results.value = null;
        status.value = 'idle';

        return;
    }

    debounceTimer = setTimeout(() => fetchResults(keyword), DEBOUNCE_MS);
});

onBeforeUnmount(() => {
    clearTimeout(debounceTimer);
    controller?.abort();
});

function openOption(option) {
    isOpen.value = false;
    router.visit(option.url);
}

function selectMostSearched(item) {
    if (item.url) {
        isOpen.value = false;
        router.visit(item.url);

        return;
    }

    if (item.shortcut || item.href) {
        isOpen.value = false;
        emit('select-shortcut', item);

        return;
    }

    if (item.query) {
        query.value = item.query;
        isOpen.value = true;
    }
}

function moveActive(step) {
    const count = options.value.length;

    if (!count) {
        return;
    }

    isOpen.value = true;
    activeIndex.value = (activeIndex.value + step + count) % count;
}

function onEnter() {
    const option = options.value[activeIndex.value] ?? options.value[0];

    if (showResultsPanel.value && option) {
        openOption(option);
    }
}

function onEscape() {
    if (showPanel.value) {
        isOpen.value = false;
    } else {
        query.value = '';
    }
}
</script>

<template>
    <div class="relative w-full">
        <label :for="`${id}-input`" class="sr-only">Cari game, item top up, atau akun</label>
        <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
        </svg>
        <input
            :id="`${id}-input`"
            v-model="query"
            type="search"
            role="combobox"
            autocomplete="off"
            spellcheck="false"
            enterkeyhint="go"
            maxlength="50"
            placeholder="Cari game, diamond, atau akun"
            aria-autocomplete="list"
            :aria-expanded="showPanel"
            :aria-controls="listboxId"
            :aria-activedescendant="activeDescendant"
            :aria-busy="status === 'loading'"
            class="focus-ring h-10 w-full rounded-lg border border-border bg-surface pr-3 pl-9 text-sm text-text placeholder:text-muted focus:border-brand-highlight"
            @focus="isOpen = true"
            @blur="isOpen = false"
            @keydown.down.prevent="moveActive(1)"
            @keydown.up.prevent="moveActive(-1)"
            @keydown.enter.prevent="onEnter"
            @keydown.esc="onEscape"
        />

        <div
            v-show="showPanel"
            class="absolute inset-x-0 top-full z-50 mt-2 overflow-hidden rounded-lg border border-border bg-surface shadow-2xl shadow-black/60"
        >
            <!-- mousedown.prevent: input tidak kehilangan fokus sebelum klik pada saran diproses. -->
            <div v-if="showMostSearched" class="p-3" @mousedown.prevent>
                <p class="pb-2 font-mono text-[10px] uppercase tracking-[0.16em] text-muted">Paling sering dicari</p>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="item in mostSearchedList"
                        :key="item.key"
                        type="button"
                        class="focus-ring inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-md border border-border bg-surface-raised/70 px-3 py-1.5 text-xs font-medium text-text transition-colors hover:border-brand-highlight hover:bg-surface-raised"
                        @click="selectMostSearched(item)"
                    >
                        <span>{{ item.label }}</span>
                        <span v-if="item.tag" class="rounded-sm bg-ground/80 px-1.5 py-0.5 font-mono text-[10px] uppercase tracking-[0.1em] text-brand-highlight">
                            {{ item.tag }}
                        </span>
                    </button>
                </div>
            </div>

            <template v-else>
                <div v-show="options.length" :id="listboxId" role="listbox" aria-label="Hasil pencarian" class="max-h-[min(28rem,70vh)] overflow-y-auto p-1.5" @mousedown.prevent>
                    <div v-for="group in groups" :key="group.key" role="group" :aria-labelledby="`${id}-group-${group.key}`" class="not-first:mt-1.5 not-first:border-t not-first:border-border not-first:pt-1.5">
                        <p :id="`${id}-group-${group.key}`" class="px-2 pt-1 pb-1.5 font-mono text-[10px] uppercase tracking-[0.16em] text-muted">{{ group.label }}</p>
                        <div
                            v-for="option in group.options"
                            :id="optionId(option.index)"
                            :key="option.key"
                            role="option"
                            :aria-selected="option.index === activeIndex"
                            class="flex cursor-pointer items-center gap-3 rounded-md p-2 transition-colors"
                            :class="option.index === activeIndex ? 'bg-surface-raised' : 'hover:bg-surface-raised/60'"
                            @mouseenter="activeIndex = option.index"
                            @click="openOption(option)"
                        >
                            <span class="grid size-10 shrink-0 place-items-center overflow-hidden rounded-md bg-surface-raised font-display text-xs font-bold text-text/85">
                                <img v-if="option.thumbnailUrl" :src="option.thumbnailUrl" alt="" loading="lazy" decoding="async" class="size-full object-cover" />
                                <template v-else>{{ option.title.charAt(0).toUpperCase() }}</template>
                            </span>
                            <span class="flex min-w-0 flex-1 flex-col">
                                <span class="truncate text-sm font-semibold text-text">{{ option.title }}</span>
                                <span v-if="option.subtitle" class="truncate font-mono text-[10px] uppercase tracking-[0.08em] text-muted">{{ option.subtitle }}</span>
                            </span>
                            <span v-if="option.meta" class="shrink-0 text-sm font-semibold text-price">{{ option.meta }}</span>
                        </div>
                    </div>
                </div>

                <p v-if="status === 'error'" class="px-4 py-3 text-sm text-danger">Pencarian gagal. Coba ketik ulang sebentar lagi.</p>
                <p v-else-if="status === 'loading' && !options.length" class="px-4 py-3 text-sm text-muted">Mencari…</p>
                <p v-else-if="results && !options.length" class="px-4 py-3 text-sm text-muted">Tidak ada hasil untuk “{{ query.trim() }}”.</p>
            </template>
        </div>

        <p class="sr-only" aria-live="polite">{{ announcement }}</p>
    </div>
</template>
