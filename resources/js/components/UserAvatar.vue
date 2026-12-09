<script setup>
import { computed, shallowRef, watch } from 'vue';

const { src = null, name = '' } = defineProps({
    src: { type: String, default: null },
    name: { type: String, default: '' },
});

const failed = shallowRef(false);
const initial = computed(() => name.trim().charAt(0).toUpperCase() || '?');

watch(() => src, () => {
    failed.value = false;
});
</script>

<template>
    <!-- no-referrer: Google kadang menolak (403) foto profil yang di-hotlink dengan referrer. -->
    <img
        v-if="src && !failed"
        :src="src"
        alt=""
        referrerpolicy="no-referrer"
        class="size-full rounded-full object-cover"
        @error="failed = true"
    />
    <template v-else>{{ initial }}</template>
</template>
