<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';

interface Student {
    id: number;
    first_name: string;
    last_name: string;
}

interface Course {
    id: number;
    name: string;
}

interface DispenseRequest {
    id: number;
    status: string;
    submitted_at: string | null;
    created_at: string;
    student: Student;
    course: Course;
}

const props = defineProps<{
    dispenseRequests: DispenseRequest[];
}>();

const activeTab = ref<'pending' | 'history'>('pending');

// Demandes en cours
const pendingRequests = computed(() => {
    return props.dispenseRequests.filter((request) =>
        [
            'submitted',
            'incomplete',
            'awaiting_opinion',
            'awaiting_decision',
        ].includes(request.status),
    );
});

// Demandes traitées
const historyRequests = computed(() => {
    return props.dispenseRequests.filter((request) =>
        ['accepted', 'refused'].includes(request.status),
    );
});

// Liste affichée selon l'onglet
const displayedRequests = computed(() => {
    return activeTab.value === 'pending'
        ? pendingRequests.value
        : historyRequests.value;
});

// Libellés des statuts
function getStatusLabel(status: string) {
    const labels: Record<string, string> = {
        submitted: 'À examiner',
        incomplete: 'Incomplète',
        awaiting_opinion: 'En attente des avis',
        awaiting_decision: 'À décider',
        accepted: 'Acceptée',
        refused: 'Refusée',
    };

    return labels[status] ?? status;
}

// Couleurs des statuts
function getStatusClass(status: string) {
    const classes: Record<string, string> = {
        submitted: 'bg-blue-100 text-blue-800',
        incomplete: 'bg-orange-100 text-orange-800',
        awaiting_opinion: 'bg-purple-100 text-purple-800',
        awaiting_decision: 'bg-yellow-100 text-yellow-800',
        accepted: 'bg-green-100 text-green-800',
        refused: 'bg-red-100 text-red-800',
    };

    return classes[status] ?? 'bg-gray-100 text-gray-800';
}

// Format de la date
function formatDate(date: string | null) {
    if (!date) return 'Non renseignée';

    return new Date(date).toLocaleDateString('fr-BE');
}
</script>

<template>
    <Head title="Demandes de dispense" />

    <div class="mx-auto max-w-6xl space-y-6 p-6">
        <!-- En-tête -->
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                Gestion des demandes de dispense
            </h1>

            <p class="mt-1 text-sm text-gray-500">
                Consultez les demandes et suivez leur traitement.
            </p>
        </div>

        <!-- Onglets -->
        <div class="flex gap-6 border-b border-gray-200">
            <button
                type="button"
                @click="activeTab = 'pending'"
                class="border-b-2 px-1 pb-3 text-sm font-medium transition"
                :class="
                    activeTab === 'pending'
                        ? 'border-blue-600 text-blue-600'
                        : 'border-transparent text-gray-500 hover:text-gray-700'
                "
            >
                En cours
                <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs">
                    {{ pendingRequests.length }}
                </span>
            </button>

            <button
                type="button"
                @click="activeTab = 'history'"
                class="border-b-2 px-1 pb-3 text-sm font-medium transition"
                :class="
                    activeTab === 'history'
                        ? 'border-blue-600 text-blue-600'
                        : 'border-transparent text-gray-500 hover:text-gray-700'
                "
            >
                Traitées
                <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs">
                    {{ historyRequests.length }}
                </span>
            </button>
        </div>

        <!-- Liste des demandes -->
        <div v-if="displayedRequests.length" class="space-y-3">
            <Link
                v-for="request in displayedRequests"
                :key="request.id"
                :href="`/coordinator/dispense-requests/${request.id}`"
                class="flex flex-col justify-between gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-blue-300 hover:shadow-md sm:flex-row sm:items-center"
            >
                <!-- Informations principales -->
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-semibold text-gray-900">
                            {{ request.student.first_name }}
                            {{ request.student.last_name }}
                        </h2>

                        <span
                            class="rounded-full px-2.5 py-1 text-xs font-medium"
                            :class="getStatusClass(request.status)"
                        >
                            {{ getStatusLabel(request.status) }}
                        </span>
                    </div>

                    <p class="text-sm text-gray-600">
                        {{ request.course.name }}
                    </p>

                    <p class="text-xs text-gray-500">
                        Demande n°{{ request.id }}
                    </p>
                </div>

                <!-- Date et lien -->
                <div
                    class="flex items-center justify-between gap-4 sm:flex-col sm:items-end"
                >
                    <p class="text-sm text-gray-500">
                        Soumise le {{ formatDate(request.submitted_at) }}
                    </p>

                    <span class="text-sm font-medium text-blue-600">
                        Consulter →
                    </span>
                </div>
            </Link>
        </div>

        <!-- Aucune demande -->
        <div
            v-else
            class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center"
        >
            <h2 class="font-semibold text-gray-900">
                {{
                    activeTab === 'pending'
                        ? 'Aucune demande en cours'
                        : 'Aucune demande traitée'
                }}
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                {{
                    activeTab === 'pending'
                        ? 'Les nouvelles demandes apparaîtront ici.'
                        : 'Les demandes ayant reçu une décision finale apparaîtront ici.'
                }}
            </p>
        </div>
    </div>
</template>
