<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';

type Student = {
    id: number;
    first_name: string;
    last_name: string;
};

type Course = {
    id: number;
    name: string;
};

type Opinion = {
    opinion_type: string | null;
    opinion_comment: string | null;
    opinion_given_at: string | null;
};

type DispenseRequest = {
    id: number;
    student: Student;
    course: Course;
    status: string;
    submitted_at: string | null;
    created_at: string;
    opinions: Opinion[];
};

const props = defineProps<{
    dispenseRequests: DispenseRequest[];
}>();

const activeFilter = ref<'pending' | 'history'>('pending');

const pendingRequests = computed(() =>
    props.dispenseRequests.filter(
        (request) =>
            request.status === 'awaiting_opinion' &&
            request.opinions.some((opinion) => !opinion.opinion_given_at),
    ),
);

const historyRequests = computed(() =>
    props.dispenseRequests.filter((request) =>
        request.opinions.some((opinion) => opinion.opinion_given_at),
    ),
);

const displayedRequests = computed(() =>
    activeFilter.value === 'pending'
        ? pendingRequests.value
        : historyRequests.value,
);

function formatDate(date: string | null): string {
    if (!date) return 'Non renseignée';

    return new Date(date).toLocaleDateString('fr-BE');
}

function getStatusLabel(status: string): string {
    const labels: Record<string, string> = {
        awaiting_opinion: 'En attente des avis',
        awaiting_decision: 'En attente de décision',
        accepted: 'Acceptée',
        refused: 'Refusée',
    };

    return labels[status] ?? status;
}

function getOpinionLabel(opinion: Opinion | undefined): string {
    if (!opinion || !opinion.opinion_given_at) {
        return 'Avis à donner';
    }

    const labels: Record<string, string> = {
        favorable: 'Avis favorable',
        unfavorable: 'Avis défavorable',
        conditional: 'Avis sous conditions',
    };

    return labels[opinion.opinion_type ?? ''] ?? 'Avis transmis';
}
</script>

<template>
    <Head title="Mes demandes à traiter" />

    <div class="mx-auto max-w-6xl px-6 py-10">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                Mes demandes de dispense
            </h1>

            <p class="mt-2 text-gray-600">
                Consultez les demandes qui vous sont attribuées et transmettez
                vos avis.
            </p>
        </div>

        <!-- Filtres -->
        <div class="mb-6 flex gap-3 border-b border-gray-200">
            <button
                type="button"
                @click="activeFilter = 'pending'"
                class="border-b-2 px-4 py-3 text-sm font-medium transition"
                :class="
                    activeFilter === 'pending'
                        ? 'border-blue-600 text-blue-600'
                        : 'border-transparent text-gray-500 hover:text-gray-800'
                "
            >
                À traiter
                <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs">
                    {{ pendingRequests.length }}
                </span>
            </button>

            <button
                type="button"
                @click="activeFilter = 'history'"
                class="border-b-2 px-4 py-3 text-sm font-medium transition"
                :class="
                    activeFilter === 'history'
                        ? 'border-blue-600 text-blue-600'
                        : 'border-transparent text-gray-500 hover:text-gray-800'
                "
            >
                Historique
                <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs">
                    {{ historyRequests.length }}
                </span>
            </button>
        </div>

        <!-- Liste des demandes -->
        <div v-if="displayedRequests.length" class="space-y-4">
            <article
                v-for="request in displayedRequests"
                :key="request.id"
                class="flex flex-col gap-5 rounded-xl border border-gray-200 bg-white p-5 shadow-sm md:flex-row md:items-center md:justify-between"
            >
                <div class="min-w-0 flex-1">
                    <div class="mb-2 flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold text-gray-500">
                            Demande #{{ request.id }}
                        </span>

                        <span
                            class="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700"
                        >
                            {{ getStatusLabel(request.status) }}
                        </span>
                    </div>

                    <h2 class="text-lg font-semibold text-gray-900">
                        {{ request.student.first_name }}
                        {{ request.student.last_name }}
                    </h2>

                    <p class="mt-1 text-sm text-gray-600">
                        Cours : {{ request.course.name }}
                    </p>

                    <p class="mt-1 text-sm text-gray-500">
                        Soumise le {{ formatDate(request.submitted_at) }}
                    </p>

                    <p class="mt-3 text-sm font-medium text-gray-700">
                        {{ getOpinionLabel(request.opinions[0]) }}
                    </p>
                </div>

                <div class="flex shrink-0">
                    <Link
                        :href="`/teacher/dispense-requests/${request.id}`"
                        class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700"
                    >
                        Consulter la demande
                    </Link>
                </div>
            </article>
        </div>

        <!-- Liste vide -->
        <div
            v-else
            class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-6 py-12 text-center"
        >
            <h2 class="text-lg font-semibold text-gray-800">
                {{
                    activeFilter === 'pending'
                        ? 'Aucune demande à traiter'
                        : 'Aucun avis transmis'
                }}
            </h2>

            <p class="mt-2 text-sm text-gray-500">
                {{
                    activeFilter === 'pending'
                        ? 'Vous n’avez actuellement aucune demande nécessitant votre avis.'
                        : 'Les demandes pour lesquelles vous avez donné votre avis apparaîtront ici.'
                }}
            </p>
        </div>
    </div>
</template>
