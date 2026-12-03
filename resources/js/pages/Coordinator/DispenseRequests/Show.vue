<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

interface Student {
    id: number;
    first_name: string;
    last_name: string;
}

interface Course {
    id: number;
    name: string;
    session_count?: number;
}

interface Document {
    id: number;
    type: string;
    uploaded_at: string | null;
    url: string;
}

interface Opinion {
    id: number;
    opinion_type: 'favorable' | 'unfavorable' | 'conditional' | null;
    opinion_comment: string | null;
    opinion_given_at: string | null;
    teacher: {
        id: number;
        first_name: string;
        last_name: string;
    };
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
    opinions: Opinion[];
}

const props = defineProps<{
    dispenseRequest: DispenseRequest;
}>();

const incompleteForm = useForm({
    incomplete_reason: '',
});

const completeForm = useForm({});

const decisionForm = useForm({
    status: 'accepted',
    decision_reason: '',
});

const formatDate = (date: string | null) => {
    if (!date) return 'Non renseignée';

    return new Date(date).toLocaleString('fr-BE', {
        dateStyle: 'long',
        timeStyle: 'short',
    });
};

const statusLabels: Record<string, string> = {
    draft: 'Brouillon',
    submitted: 'Soumise',
    incomplete: 'Incomplète',
    awaiting_opinion: 'En attente des avis',
    awaiting_decision: 'En attente de décision',
    accepted: 'Acceptée',
    refused: 'Refusée',
};

const opinionLabels: Record<string, string> = {
    favorable: 'Favorable',
    unfavorable: 'Défavorable',
    conditional: 'Favorable sous conditions',
};

const statusClasses: Record<string, string> = {
    submitted: 'bg-blue-100 text-blue-800',
    incomplete: 'bg-orange-100 text-orange-800',
    awaiting_opinion: 'bg-yellow-100 text-yellow-800',
    awaiting_decision: 'bg-purple-100 text-purple-800',
    accepted: 'bg-green-100 text-green-800',
    refused: 'bg-red-100 text-red-800',
};

const canMarkIncomplete = props.dispenseRequest.status === 'submitted';

const canMarkComplete = props.dispenseRequest.status === 'submitted';

const canDecide = props.dispenseRequest.status === 'awaiting_decision';

const submitIncomplete = () => {
    incompleteForm.patch(
        `/dispense-requests/${props.dispenseRequest.id}/incomplete`,
    );
};

const markComplete = () => {
    if (confirm('Envoyer cette demande aux professeurs pour avis ?')) {
        completeForm.patch(
            `/dispense-requests/${props.dispenseRequest.id}/complete`,
        );
    }
};

const submitDecision = () => {
    decisionForm.patch(`/dispense-requests/${props.dispenseRequest.id}/decide`);
};
</script>

<template>
    <Head title="Détail de la demande" />

    <div class="mx-auto max-w-5xl space-y-8 px-4 py-8">
        <!-- En-tête -->
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <Link
                    href="/coordinator/dispense-requests"
                    class="text-sm text-gray-500 hover:text-gray-800"
                >
                    ← Retour aux demandes
                </Link>

                <h1 class="mt-3 text-2xl font-bold text-gray-900">
                    Demande de dispense #{{ dispenseRequest.id }}
                </h1>
            </div>

            <span
                class="inline-flex w-fit rounded-full px-3 py-1 text-sm font-medium"
                :class="
                    statusClasses[dispenseRequest.status] ??
                    'bg-gray-100 text-gray-800'
                "
            >
                {{
                    statusLabels[dispenseRequest.status] ??
                    dispenseRequest.status
                }}
            </span>
        </div>

        <!-- Informations générales -->
        <section
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <h2 class="mb-5 text-lg font-semibold text-gray-900">
                Informations générales
            </h2>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <p class="text-sm text-gray-500">Étudiant</p>
                    <p class="font-medium text-gray-900">
                        {{ dispenseRequest.student.first_name }}
                        {{ dispenseRequest.student.last_name }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Cours concerné</p>
                    <p class="font-medium text-gray-900">
                        {{ dispenseRequest.course.name }}
                    </p>
                </div>

                <div v-if="dispenseRequest.course.session_count">
                    <p class="text-sm text-gray-500">Nombre de séances</p>
                    <p class="font-medium text-gray-900">
                        {{ dispenseRequest.course.session_count }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Date de soumission</p>
                    <p class="font-medium text-gray-900">
                        {{ formatDate(dispenseRequest.submitted_at) }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">
                        Date de traitement du dossier
                    </p>
                    <p class="font-medium text-gray-900">
                        {{ formatDate(dispenseRequest.completed_at) }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Date de décision</p>
                    <p class="font-medium text-gray-900">
                        {{ formatDate(dispenseRequest.decided_at) }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Motif de la demande -->
        <section
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <h2 class="mb-3 text-lg font-semibold text-gray-900">
                Motif de la demande
            </h2>

            <p class="whitespace-pre-line text-gray-700">
                {{ dispenseRequest.basis }}
            </p>
        </section>

        <!-- Documents -->
        <section
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <h2 class="mb-4 text-lg font-semibold text-gray-900">
                Documents justificatifs
            </h2>

            <div v-if="dispenseRequest.documents.length" class="space-y-3">
                <div
                    v-for="document in dispenseRequest.documents"
                    :key="document.id"
                    class="flex flex-col justify-between gap-2 rounded-lg border border-gray-200 p-4 sm:flex-row sm:items-center"
                >
                    <div>
                        <p class="font-medium text-gray-900">
                            {{ document.type }}
                        </p>

                        <p class="text-sm text-gray-500">
                            Déposé le {{ formatDate(document.uploaded_at) }}
                        </p>
                    </div>

                    <a
                        :href="document.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-sm font-medium text-blue-600 hover:underline"
                    >
                        Consulter le document →
                    </a>
                </div>
            </div>

            <p v-else class="text-sm text-gray-500">
                Aucun document n'a été ajouté à cette demande.
            </p>
        </section>

        <!-- Motif de retour -->
        <section
            v-if="dispenseRequest.incomplete_reason"
            class="rounded-xl border border-orange-200 bg-orange-50 p-6"
        >
            <h2 class="mb-2 text-lg font-semibold text-orange-900">
                Motif du retour à l'étudiant
            </h2>

            <p class="whitespace-pre-line text-orange-800">
                {{ dispenseRequest.incomplete_reason }}
            </p>
        </section>

        <!-- Avis des professeurs -->
        <section
            v-if="dispenseRequest.opinions"
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <h2 class="mb-5 text-lg font-semibold text-gray-900">
                Avis des professeurs
            </h2>

            <div v-if="dispenseRequest.opinions.length" class="space-y-4">
                <div
                    v-for="opinion in dispenseRequest.opinions"
                    :key="opinion.id"
                    class="rounded-lg border border-gray-200 p-4"
                >
                    <div
                        class="flex flex-col justify-between gap-2 sm:flex-row sm:items-center"
                    >
                        <div>
                            <p class="font-semibold text-gray-900">
                                {{ opinion.teacher.first_name }}
                                {{ opinion.teacher.last_name }}
                            </p>

                            <p class="text-sm text-gray-500">
                                {{ formatDate(opinion.opinion_given_at) }}
                            </p>
                        </div>

                        <span
                            v-if="opinion.opinion_type"
                            class="w-fit rounded-full px-3 py-1 text-sm font-medium"
                            :class="{
                                'bg-green-100 text-green-800':
                                    opinion.opinion_type === 'favorable',
                                'bg-red-100 text-red-800':
                                    opinion.opinion_type === 'unfavorable',
                                'bg-yellow-100 text-yellow-800':
                                    opinion.opinion_type === 'conditional',
                            }"
                        >
                            {{
                                opinionLabels[opinion.opinion_type] ??
                                opinion.opinion_type
                            }}
                        </span>

                        <span
                            v-else
                            class="w-fit rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-600"
                        >
                            En attente
                        </span>
                    </div>

                    <div
                        v-if="opinion.opinion_comment"
                        class="mt-4 border-t border-gray-100 pt-3"
                    >
                        <p class="mb-1 text-sm font-medium text-gray-500">
                            Commentaire
                        </p>

                        <p class="whitespace-pre-line text-gray-700">
                            {{ opinion.opinion_comment }}
                        </p>
                    </div>
                </div>
            </div>

            <p v-else class="text-sm text-gray-500">
                Aucun avis de professeur n'est disponible.
            </p>
        </section>

        <!-- Décision finale -->
        <section
            v-if="dispenseRequest.decision_reason"
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <h2 class="mb-3 text-lg font-semibold text-gray-900">
                Décision de la coordinatrice
            </h2>

            <p class="mb-2 text-sm text-gray-500">
                Décision :
                <strong>
                    {{
                        statusLabels[dispenseRequest.status] ??
                        dispenseRequest.status
                    }}
                </strong>
            </p>

            <p class="whitespace-pre-line text-gray-700">
                {{ dispenseRequest.decision_reason }}
            </p>

            <p class="mt-4 text-sm text-gray-500">
                Décision prise le {{ formatDate(dispenseRequest.decided_at) }}
            </p>
        </section>

        <!-- Actions de la coordinatrice -->
        <section
            v-if="canMarkIncomplete || canMarkComplete || canDecide"
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <h2 class="mb-5 text-lg font-semibold text-gray-900">
                Actions de la coordinatrice
            </h2>

            <!-- Renvoyer à l'étudiant -->
            <div v-if="canMarkIncomplete" class="space-y-4">
                <h3 class="font-medium text-gray-900">
                    Renvoyer la demande à l'étudiant
                </h3>

                <form @submit.prevent="submitIncomplete" class="space-y-3">
                    <div>
                        <label
                            for="incomplete_reason"
                            class="mb-2 block text-sm font-medium text-gray-700"
                        >
                            Motif du retour
                        </label>

                        <textarea
                            id="incomplete_reason"
                            v-model="incompleteForm.incomplete_reason"
                            rows="4"
                            required
                            class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                            placeholder="Expliquez à l'étudiant les éléments à corriger ou à compléter..."
                        ></textarea>

                        <p
                            v-if="incompleteForm.errors.incomplete_reason"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ incompleteForm.errors.incomplete_reason }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="incompleteForm.processing"
                        class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-medium text-white hover:bg-orange-700 disabled:opacity-50"
                    >
                        {{
                            incompleteForm.processing
                                ? 'Envoi...'
                                : 'Renvoyer à l’étudiant'
                        }}
                    </button>
                </form>

                <div class="border-t border-gray-200 pt-5">
                    <h3 class="mb-3 font-medium text-gray-900">
                        Envoyer la demande aux professeurs
                    </h3>

                    <p class="mb-3 text-sm text-gray-600">
                        Le dossier est complet. Les professeurs associés au
                        cours recevront une demande d'avis.
                    </p>

                    <button
                        type="button"
                        @click="markComplete"
                        :disabled="completeForm.processing"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        {{
                            completeForm.processing
                                ? 'Envoi...'
                                : 'Confirmer que le dossier est complet'
                        }}
                    </button>
                </div>
            </div>

            <!-- Prendre une décision -->
            <div v-if="canDecide" class="space-y-4">
                <p class="text-sm text-gray-600">
                    Tous les professeurs ont transmis leur avis. Tu peux
                    maintenant prendre la décision finale.
                </p>

                <form @submit.prevent="submitDecision" class="space-y-4">
                    <div>
                        <label
                            for="decision_status"
                            class="mb-2 block text-sm font-medium text-gray-700"
                        >
                            Décision
                        </label>

                        <select
                            id="decision_status"
                            v-model="decisionForm.status"
                            class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                        >
                            <option value="accepted">
                                Accepter la demande
                            </option>
                            <option value="refused">Refuser la demande</option>
                        </select>

                        <p
                            v-if="decisionForm.errors.status"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ decisionForm.errors.status }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="decision_reason"
                            class="mb-2 block text-sm font-medium text-gray-700"
                        >
                            Justification de la décision
                        </label>

                        <textarea
                            id="decision_reason"
                            v-model="decisionForm.decision_reason"
                            rows="4"
                            required
                            class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                            placeholder="Expliquez la décision prise..."
                        ></textarea>

                        <p
                            v-if="decisionForm.errors.decision_reason"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ decisionForm.errors.decision_reason }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="decisionForm.processing"
                        class="rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700 disabled:opacity-50"
                    >
                        {{
                            decisionForm.processing
                                ? 'Enregistrement...'
                                : 'Enregistrer la décision'
                        }}
                    </button>
                </form>
            </div>
        </section>
    </div>
</template>
