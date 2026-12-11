<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
withDefaults(
    defineProps<{
        size?: 'normal' | 'large';
    }>(),
    {
        size: 'normal',
    },
);
</script>

<template>
    <div class="flex flex-col text-left">
        <img
            src="/images/logo_superieur.svg"
            alt="Logo IFOSUP"
            class="w-auto object-contain"
            :class="size === 'large' ? 'h-16' : 'h-12'"
        />

        <span class="text-xs text-slate-500 dark:text-slate-400">
            DispensesApp
        </span>
    </div>
</template>
