<script setup>
// Tab filter bergulir horizontal di HP. `tabs`: [{ key, label, count }]; v-model = key yang aktif.
const active = defineModel({ type: String, required: true });

defineProps({
    tabs: { type: Array, required: true },
    label: { type: String, required: true },
});
</script>

<template>
    <div
        class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0 [&::-webkit-scrollbar]:hidden"
        role="group"
        :aria-label="label"
    >
        <button
            v-for="tab in tabs"
            :key="tab.key"
            type="button"
            :aria-pressed="active === tab.key"
            class="focus-ring h-11 shrink-0 cursor-pointer rounded-lg border px-4 font-mono text-[11px] uppercase tracking-[0.12em] transition-colors"
            :class="
                active === tab.key
                    ? 'border-brand bg-brand font-semibold text-text'
                    : 'border-border bg-surface text-muted hover:border-brand/50 hover:text-text'
            "
            @click="active = tab.key"
        >
            {{ tab.label }} ({{ tab.count }})
        </button>
    </div>
</template>
