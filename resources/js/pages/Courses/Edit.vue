<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type Teacher = {
    id: number;
    first_name: string;
    last_name: string;
};

type Section = {
    id: number;
    name: string;
    level: string | null;
};

type Course = {
    id: number;
    name: string;
    session_count: number;
    teachers: Teacher[];
    sections: Section[];
};

const props = defineProps<{
    course: Course;
    teachers: Teacher[];
    sections: Section[];
}>();

const teacherSearch = ref('');
const sectionSearch = ref('');

const filteredTeachers = computed(() => {
    const query = teacherSearch.value.trim().toLocaleLowerCase();

    return props.teachers.filter((teacher) =>
        `${teacher.first_name} ${teacher.last_name}`
            .toLocaleLowerCase()
            .includes(query),
    );
});

const filteredSections = computed(() => {
    const query = sectionSearch.value.trim().toLocaleLowerCase();

    return props.sections.filter((section) =>
        `${section.name} ${section.level ?? ''}`
            .toLocaleLowerCase()
            .includes(query),
    );
});

const form = useForm({
    name: props.course.name,
    session_count: props.course.session_count,
    teacher_ids: props.course.teachers.map((teacher) => teacher.id),
    section_ids: props.course.sections.map((section) => section.id),
});

function submit() {
    form.put(`/courses/${props.course.id}`);
}
</script>

<template>
    <Head :title="`Modifier ${course.name}`" />

    <main class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6 lg:px-8">
        <header>
            <Link
                href="/courses"
                class="text-sm text-muted-foreground hover:text-foreground"
            >
                ← Retour aux cours
            </Link>
            <h1 class="mt-3 text-2xl font-semibold">Modifier un cours</h1>
        </header>

        <form
            class="space-y-6 rounded-lg border border-border bg-background p-6"
            @submit.prevent="submit"
        >
            <div class="space-y-2">
                <label for="name" class="text-sm font-medium"
                    >Nom du cours</label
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
                <label for="session_count" class="text-sm font-medium"
                    >Nombre de séances</label
                >
                <input
                    id="session_count"
                    v-model.number="form.session_count"
                    type="number"
                    min="1"
                    required
                    class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                />
                <p
                    v-if="form.errors.session_count"
                    class="text-sm text-destructive"
                >
                    {{ form.errors.session_count }}
                </p>
            </div>

            <fieldset class="space-y-3">
                <legend class="text-sm font-medium">Professeurs</legend>
                <input
                    v-model="teacherSearch"
                    type="search"
                    aria-label="Rechercher un professeur"
                    placeholder="Rechercher un professeur…"
                    class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                />
                <p
                    v-if="teachers.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    Aucun professeur disponible.
                </p>
                <p
                    v-else-if="filteredTeachers.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    Aucun professeur ne correspond à la recherche.
                </p>
                <label
                    v-for="teacher in filteredTeachers"
                    :key="teacher.id"
                    class="flex items-center gap-3 text-sm"
                >
                    <input
                        v-model="form.teacher_ids"
                        type="checkbox"
                        :value="teacher.id"
                        class="size-4 rounded border-input accent-primary"
                    />
                    {{ teacher.first_name }} {{ teacher.last_name }}
                </label>
                <p
                    v-if="form.errors.teacher_ids"
                    class="text-sm text-destructive"
                >
                    {{ form.errors.teacher_ids }}
                </p>
            </fieldset>

            <fieldset class="space-y-3">
                <legend class="text-sm font-medium">Sections concernées</legend>
                <input
                    v-model="sectionSearch"
                    type="search"
                    aria-label="Rechercher une section"
                    placeholder="Rechercher une section…"
                    class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                />
                <p
                    v-if="sections.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    Aucune section disponible.
                </p>
                <p
                    v-else-if="filteredSections.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    Aucune section ne correspond à la recherche.
                </p>
                <label
                    v-for="section in filteredSections"
                    :key="section.id"
                    class="flex items-center gap-3 text-sm"
                >
                    <input
                        v-model="form.section_ids"
                        type="checkbox"
                        :value="section.id"
                        class="size-4 rounded border-input accent-primary"
                    />
                    {{ section.name }}
                    <span v-if="section.level" class="text-muted-foreground"
                        >({{ section.level }})</span
                    >
                </label>
                <p
                    v-if="form.errors.section_ids"
                    class="text-sm text-destructive"
                >
                    {{ form.errors.section_ids }}
                </p>
            </fieldset>

            <footer
                class="flex flex-wrap justify-end gap-3 border-t border-border pt-5"
            >
                <Link
                    href="/courses"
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
