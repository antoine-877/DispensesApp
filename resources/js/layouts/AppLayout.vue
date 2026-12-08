<script setup lang="ts">
import AppFooter from '@/components/AppFooter.vue';
import AppHeader from '@/components/AppHeader.vue';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <div
        class="app-theme flex min-h-screen flex-col bg-background text-foreground"
    >
        <AppHeader />

        <main class="flex-1 p-4 sm:p-6">
            <slot />
        </main>

        <AppFooter />
    </div>
</template>
