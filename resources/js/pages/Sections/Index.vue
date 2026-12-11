<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

type Section = {
    id: number;
    name: string;
    level: string | null;
};

defineProps<{
    sections: Section[];
}>();
</script>

<template>
    <Head title="Gestion des sections" />

    <main class="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-muted-foreground">
                    Administration
                </p>
                <h1 class="mt-1 text-2xl font-semibold">Sections</h1>
            </div>
            <Link
                href="/sections/create"
                class="inline-flex min-h-10 items-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90"
            >
                Créer une section
            </Link>
        </header>

        <div
            class="overflow-hidden rounded-lg border border-border bg-background"
        >
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-muted/50 text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3 font-medium">Nom de la section</th>
                        <th class="px-4 py-3 font-medium">
                            Niveau / formation
                        </th>
                        <th class="px-4 py-3 text-right font-medium">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-for="section in sections" :key="section.id">
                        <td class="px-4 py-3 font-medium">
                            {{ section.name }}
                        </td>
                        <td class="px-4 py-3">
                            {{ section.level || 'Non renseigné' }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Link
                                :href="`/sections/${section.id}/edit`"
                                class="font-medium text-primary hover:underline"
                            >
                                Modifier
                            </Link>
                        </td>
                    </tr>
                    <tr v-if="sections.length === 0">
                        <td
                            colspan="3"
                            class="px-4 py-10 text-center text-muted-foreground"
                        >
                            Aucune section n’est encore enregistrée.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </main>
</template>
