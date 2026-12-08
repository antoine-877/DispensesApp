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
    <img
        src="/images/logo_superieur.svg"
        alt="Logo IFOSUP"
        :class="className"
        v-bind="$attrs"
    />
</template>
