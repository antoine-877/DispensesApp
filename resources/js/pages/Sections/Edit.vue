<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

type Section = {
    id: number;
    name: string;
    level: string | null;
};

const props = defineProps<{
    section: Section;
}>();

const form = useForm({
    name: props.section.name,
    level: props.section.level ?? '',
});

function submit() {
    form.put(`/sections/${props.section.id}`);
}
</script>

<template>
    <Head :title="`Modifier ${section.name}`" />

    <main class="mx-auto max-w-2xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header>
            <Link
                href="/sections"
                class="text-sm text-muted-foreground hover:text-foreground"
            >
                ← Retour aux sections
            </Link>
            <h1 class="mt-3 text-2xl font-semibold">Modifier une section</h1>
        </header>

        <form
            class="space-y-6 rounded-lg border border-border bg-background p-6"
            @submit.prevent="submit"
        >
            <div class="space-y-2">
                <label for="name" class="text-sm font-medium"
                    >Nom de la section</label
                >
                <input
                    id="name"
                    v-model="form.name"
                    required
                    maxlength="255"
                    class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                />
                <p v-if="form.errors.name" class="text-sm text-destructive">
                    {{ form.errors.name }}
                </p>
            </div>

            <div class="space-y-2">
                <label for="level" class="text-sm font-medium"
                    >Niveau ou type de formation</label
                >
                <input
                    id="level"
                    v-model="form.level"
                    required
                    maxlength="100"
                    placeholder="Bac, BES…"
                    class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                />
                <p v-if="form.errors.level" class="text-sm text-destructive">
                    {{ form.errors.level }}
                </p>
            </div>

            <footer
                class="flex flex-wrap justify-end gap-3 border-t border-border pt-5"
            >
                <Link
                    href="/sections"
                    class="inline-flex min-h-10 items-center rounded-md border border-input px-4 text-sm font-medium hover:bg-muted"
                >
                    Annuler
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-10 items-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground hover:opacity-90 disabled:opacity-50"
                >
                    {{ form.processing ? 'Enregistrement…' : 'Enregistrer' }}
                </button>
            </footer>
        </form>
    </main>
</template>
