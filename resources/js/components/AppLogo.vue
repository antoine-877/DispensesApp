<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const name = usePage().props.name;
</script>

<template>
    <div class="flex flex-col text-left">

        <img
            src="/images/logo_superieur.svg"
            alt="Logo IFOSUP"
            class="h-10 w-auto object-contain"
        />

        <span class="text-xs text-slate-500 dark:text-slate-400">
            DispensesApp
        </span>

    </div>
</template>
