<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        :class="className"
        v-bind="$attrs"
    >
        <!-- Monogramme Falta Event OS -->
        <path
            fill="currentColor"
            d="M6 3h13v3.4H9.9v4.1h7.6v3.4H9.9V21H6V3z"
        />
    </svg>
</template>
