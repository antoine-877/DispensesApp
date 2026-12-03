<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

interface Student {
    id: number;
    first_name: string;
    last_name: string;
}

interface Course {
    id: number;
    name: string;
    session_count: number;
}

interface Document {
    id: number;
    type: string;
    uploaded_at: string | null;
    url: string;
}

interface DispenseRequest {
    id: number;
    status: string;
    basis: string;
    submitted_at: string | null;
    completed_at: string | null;
    decided_at: string | null;
    incomplete_reason: string | null;
    decision_reason: string | null;
    student: Student;
    course: Course;
    documents: Document[];
}

const props = defineProps<{
    dispenseRequest: DispenseRequest;
}>();

// L'étudiant peut modifier sa demande
// uniquement dans ces trois statuts.
const canEdit = ['draft', 'submitted', 'incomplete'].includes(
    props.dispenseRequest.status,
);

// Traduction des statuts
const statusLabels: Record<string, string> = {
    draft: 'Brouillon',
    submitted: 'Envoyée',
    incomplete: 'Incomplète',
    awaiting_opinion: 'En attente des avis des professeurs',
    awaiting_decision: 'En attente de la décision finale',
    accepted: 'Acceptée',
    refused: 'Refusée',
};

// Couleurs des statuts
const statusClasses: Record<string, string> = {
    draft: 'bg-gray-100 text-gray-700',
    submitted: 'bg-blue-100 text-blue-700',
    incomplete: 'bg-orange-100 text-orange-700',
    awaiting_opinion: 'bg-purple-100 text-purple-700',
    awaiting_decision: 'bg-yellow-100 text-yellow-700',
    accepted: 'bg-green-100 text-green-700',
    refused: 'bg-red-100 text-red-700',
};

// Traduction du motif de la demande
const basisLabels: Record<string, string> = {
    formation: 'Formation',
    experience: 'Expérience professionnelle',
    autre: 'Autre',
};

// Traduction des types de documents
const documentLabels: Record<string, string> = {
    diploma: 'Diplôme',
    success_certificate: 'Attestation de réussite',
    transcript: 'Relevé de notes',
    course_description: 'Description du cours',
    table_of_contents: 'Table des matières',
    cv: 'CV',
    job_description: 'Description de fonction',
};

function formatDate(date: string | null): string {
    if (!date) {
        return 'Non disponible';
    }

    return new Date(date).toLocaleDateString('fr-BE', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
}

function getDocumentLabel(type: string): string {
    if (type.startsWith('other:')) {
        return type.replace('other:', 'Autre :').trim();
    }

    return documentLabels[type] ?? type;
}
</script>

<template>
    <Head title="Détail de ma demande" />

    <div class="mx-auto max-w-5xl space-y-6">
        <!-- En-tête -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <Link
                    href="/student/dispense-requests"
                    class="text-sm text-gray-500 hover:text-gray-800"
                >
                    ← Retour à mes demandes
                </Link>

                <h1 class="mt-3 text-2xl font-bold text-gray-900">
                    Demande de dispense #{{ dispenseRequest.id }}
                </h1>
            </div>

            <Link
                v-if="canEdit"
                :href="`/student/dispense-requests/${dispenseRequest.id}/edit`"
                class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
            >
                Modifier ma demande
            </Link>
        </div>

        <!-- Statut -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-3 text-lg font-semibold text-gray-900">
                État de ma demande
            </h2>

            <span
                class="inline-flex rounded-full px-3 py-1 text-sm font-medium"
                :class="
                    statusClasses[dispenseRequest.status] ??
                    'bg-gray-100 text-gray-700'
                "
            >
                {{
                    statusLabels[dispenseRequest.status] ??
                    dispenseRequest.status
                }}
            </span>

            <p class="mt-3 text-sm text-gray-500">
                Consultez ici l'avancement du traitement de votre demande.
            </p>
        </div>

        <!-- Informations de la demande -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-5 text-lg font-semibold text-gray-900">
                Informations de la demande
            </h2>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <p class="text-sm text-gray-500">Cours concerné</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ dispenseRequest.course.name }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Nombre de séances</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ dispenseRequest.course.session_count }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Motif de la demande</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{
                            basisLabels[dispenseRequest.basis] ??
                            dispenseRequest.basis
                        }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Date d'envoi</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ formatDate(dispenseRequest.submitted_at) }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Date de prise en charge</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ formatDate(dispenseRequest.completed_at) }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Date de décision</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ formatDate(dispenseRequest.decided_at) }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Remarque de la coordinatrice : demande incomplète -->
        <div
            v-if="dispenseRequest.incomplete_reason"
            class="rounded-xl border border-orange-200 bg-orange-50 p-6"
        >
            <h2 class="mb-2 text-lg font-semibold text-orange-900">
                Demande incomplète
            </h2>

            <p class="text-sm whitespace-pre-line text-orange-800">
                {{ dispenseRequest.incomplete_reason }}
            </p>
        </div>

        <!-- Documents transmis -->
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold text-gray-900">
                Documents transmis
            </h2>

            <div v-if="dispenseRequest.documents.length > 0" class="space-y-3">
                <div
                    v-for="document in dispenseRequest.documents"
                    :key="document.id"
                    class="flex flex-col gap-2 rounded-lg border border-gray-200 p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <p class="font-medium text-gray-900">
                            {{ getDocumentLabel(document.type) }}
                        </p>

                        <p class="mt-1 text-xs text-gray-500">
                            Ajouté le {{ formatDate(document.uploaded_at) }}
                        </p>
                    </div>

                    <a
                        :href="document.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-sm font-medium text-blue-600 hover:text-blue-800"
                    >
                        Consulter le document →
                    </a>
                </div>
            </div>

            <p v-else class="text-sm text-gray-500">Aucun document transmis.</p>
        </div>

        <!-- Décision finale de la coordinatrice -->
        <div
            v-if="dispenseRequest.decision_reason"
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <h2 class="mb-2 text-lg font-semibold text-gray-900">
                Remarques de la coordinatrice
            </h2>

            <p class="text-sm whitespace-pre-line text-gray-700">
                {{ dispenseRequest.decision_reason }}
            </p>
        </div>
    </div>
</template>
