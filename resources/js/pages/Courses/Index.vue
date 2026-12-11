<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

type Teacher = {
    id: number;
    first_name: string;
    last_name: string;
};

type Section = {
    id: number;
    name: string;
};

type Course = {
    id: number;
    name: string;
    session_count: number;
    teachers: Teacher[];
    sections: Section[];
};

defineProps<{
    courses: Course[];
}>();
</script>

<template>
    <Head title="Gestion des cours" />

    <main class="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-muted-foreground">
                    Administration
                </p>
                <h1 class="mt-1 text-2xl font-semibold">Cours</h1>
            </div>
            <Link
                href="/courses/create"
                class="inline-flex min-h-10 items-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90"
            >
                Créer un cours
            </Link>
        </header>

        <div
            class="overflow-hidden rounded-lg border border-border bg-background"
        >
            <table class="w-full text-left text-sm">
                <thead class="border-b bg-muted/50 text-muted-foreground">
                    <tr>
                        <th class="px-4 py-3 font-medium">Cours</th>
                        <th class="px-4 py-3 font-medium">Séances</th>
                        <th class="px-4 py-3 font-medium">Professeurs</th>
                        <th class="px-4 py-3 font-medium">Sections</th>
                        <th class="px-4 py-3 text-right font-medium">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-for="course in courses" :key="course.id">
                        <td class="px-4 py-3 font-medium">{{ course.name }}</td>
                        <td class="px-4 py-3">{{ course.session_count }}</td>
                        <td class="px-4 py-3">
                            {{
                                course.teachers
                                    .map(
                                        (teacher) =>
                                            `${teacher.first_name} ${teacher.last_name}`,
                                    )
                                    .join(', ') || 'Aucun'
                            }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Link
                                :href="`/courses/${course.id}/edit`"
                                class="font-medium text-primary hover:underline"
                            >
                                Modifier
                            </Link>
                        </td>
                        <td class="px-4 py-3">
                            {{
                                course.sections
                                    .map((section) => section.name)
                                    .join(', ') || 'Aucune'
                            }}
                        </td>
                    </tr>
                    <tr v-if="courses.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-10 text-center text-muted-foreground"
                        >
                            Aucun cours n’est encore enregistré.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </main>
</template>
