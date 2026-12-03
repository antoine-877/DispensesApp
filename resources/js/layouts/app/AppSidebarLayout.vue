<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import AppFooter from '@/components/AppFooter.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />

        <AppContent
            variant="sidebar"
            class="flex min-h-svh min-w-0 flex-col overflow-x-clip"
        >
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />

            <main class="flex-1">
                <slot />
            </main>

            <AppFooter />
        </AppContent>

        <Toaster />
    </AppShell>
</template>
