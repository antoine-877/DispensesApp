<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';

interface Student {
    first_name: string;
    last_name: string;
    email: string;
}

interface Course {
    name: string;
}

interface Document {
    id: number;
    type: string;
    url: string;
    uploaded_at: string | null;
}

interface Opinion {
    id: number;
    opinion_type: string | null;
    opinion_comment: string | null;
    opinion_given_at: string | null;
}

interface DispenseRequest {
    id: number;
    status: string;
    basis: string;
    submitted_at: string | null;
    created_at: string;
    student: Student;
    course: Course;
    documents: Document[];
    opinions: Opinion[];
}

const props = defineProps<{
    dispenseRequest: DispenseRequest;
}>();

// Le professeur ne reçoit que son propre avis depuis le contrôleur.
const opinion = props.dispenseRequest.opinions?.[0] ?? null;

const canGiveOpinion =
    props.dispenseRequest.status === 'awaiting_opinion' &&
    opinion !== null &&
    opinion.opinion_given_at === null;

const form = useForm({
    opinion_type: opinion?.opinion_type ?? '',
    opinion_comment: opinion?.opinion_comment ?? '',
});

function submitOpinion() {
    form.patch(`/dispense-request-opinions/${opinion!.id}`);
}

function formatDate(date: string | null): string {
    if (!date) return 'Non renseignée';

    return new Date(date).toLocaleDateString('fr-BE', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
}

function getBasisLabel(basis: string): string {
    const labels: Record<string, string> = {
        formation: 'Formation antérieure',
        experience: 'Expérience professionnelle',
        autre: 'Autre',
    };

    return labels[basis] ?? basis;
}

function getDocumentLabel(type: string): string {
    const labels: Record<string, string> = {
        diploma: 'Diplôme',
        success_certificate: 'Attestation de réussite',
        transcript: 'Relevé de notes',
        course_description: 'Description du cours',
        table_of_contents: 'Table des matières',
        cv: 'Curriculum vitae',
        job_description: 'Description de fonction',
    };

    if (type.startsWith('other:')) {
        return type.substring(6).trim();
    }

    return labels[type] ?? type;
}

function getOpinionLabel(type: string | null): string {
    const labels: Record<string, string> = {
        favorable: 'Favorable',
        unfavorable: 'Défavorable',
        conditional: 'Sous conditions',
    };

    return type ? (labels[type] ?? type) : 'Aucun avis';
}
</script>

<template>
    <Head title="Détail de la demande" />

    <div class="mx-auto max-w-5xl space-y-8">
        <!-- En-tête -->
        <div>
            <Link
                href="/teacher/dispense-requests"
                class="text-sm text-gray-600 hover:text-gray-900"
            >
                ← Retour aux demandes
            </Link>

            <div class="mt-4">
                <h1 class="text-2xl font-bold text-gray-900">
                    Demande de dispense #{{ dispenseRequest.id }}
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Consultez la demande et transmettez votre avis.
                </p>
            </div>
        </div>

        <!-- Informations sur l'étudiant -->
        <section
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <h2 class="text-lg font-semibold text-gray-900">
                Informations sur l'étudiant
            </h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-sm text-gray-500">Nom complet</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ dispenseRequest.student.first_name }}
                        {{ dispenseRequest.student.last_name }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Adresse e-mail</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ dispenseRequest.student.email }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Informations sur la demande -->
        <section
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <h2 class="text-lg font-semibold text-gray-900">
                Informations sur la demande
            </h2>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-sm text-gray-500">Cours concerné</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ dispenseRequest.course.name }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Motif de la demande</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ getBasisLabel(dispenseRequest.basis) }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Date de soumission</p>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ formatDate(dispenseRequest.submitted_at) }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Documents -->
        <section
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <h2 class="text-lg font-semibold text-gray-900">
                Documents transmis
            </h2>

            <div v-if="dispenseRequest.documents.length" class="mt-4 space-y-3">
                <div
                    v-for="document in dispenseRequest.documents"
                    :key="document.id"
                    class="flex items-center justify-between gap-4 rounded-lg border border-gray-200 p-4"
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
                        class="shrink-0 text-sm font-medium text-blue-600 hover:text-blue-800"
                    >
                        Consulter
                    </a>
                </div>
            </div>

            <p v-else class="mt-4 text-sm text-gray-500">
                Aucun document n'a été transmis.
            </p>
        </section>

        <!-- Formulaire d'avis -->
        <section
            v-if="canGiveOpinion"
            class="rounded-xl border border-blue-200 bg-white p-6 shadow-sm"
        >
            <h2 class="text-lg font-semibold text-gray-900">
                Votre avis sur la demande
            </h2>

            <p class="mt-1 text-sm text-gray-500">
                Sélectionnez votre avis et ajoutez un commentaire pour la
                coordinatrice.
            </p>

            <form @submit.prevent="submitOpinion" class="mt-6 space-y-6">
                <div>
                    <label class="mb-3 block text-sm font-medium text-gray-700">
                        Votre avis
                    </label>

                    <div class="space-y-3">
                        <label class="flex cursor-pointer items-center gap-3">
                            <input
                                v-model="form.opinion_type"
                                type="radio"
                                value="favorable"
                                class="text-blue-600 focus:ring-blue-500"
                            />
                            <span class="text-sm text-gray-700">
                                Favorable
                            </span>
                        </label>

                        <label class="flex cursor-pointer items-center gap-3">
                            <input
                                v-model="form.opinion_type"
                                type="radio"
                                value="unfavorable"
                                class="text-blue-600 focus:ring-blue-500"
                            />
                            <span class="text-sm text-gray-700">
                                Défavorable
                            </span>
                        </label>

                        <label class="flex cursor-pointer items-center gap-3">
                            <input
                                v-model="form.opinion_type"
                                type="radio"
                                value="conditional"
                                class="text-blue-600 focus:ring-blue-500"
                            />
                            <span class="text-sm text-gray-700">
                                Favorable sous conditions
                            </span>
                        </label>
                    </div>

                    <p
                        v-if="form.errors.opinion_type"
                        class="mt-2 text-sm text-red-600"
                    >
                        {{ form.errors.opinion_type }}
                    </p>
                </div>

                <div>
                    <label
                        for="opinion_comment"
                        class="mb-2 block text-sm font-medium text-gray-700"
                    >
                        Commentaire
                    </label>

                    <textarea
                        id="opinion_comment"
                        v-model="form.opinion_comment"
                        rows="5"
                        placeholder="Expliquez votre avis à la coordinatrice..."
                        class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 focus:outline-none"
                    ></textarea>

                    <p
                        v-if="form.errors.opinion_comment"
                        class="mt-2 text-sm text-red-600"
                    >
                        {{ form.errors.opinion_comment }}
                    </p>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{
                            form.processing
                                ? 'Envoi en cours...'
                                : 'Envoyer mon avis'
                        }}
                    </button>
                </div>
            </form>
        </section>

        <!-- Avis déjà envoyé -->
        <section
            v-else-if="opinion?.opinion_given_at"
            class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <h2 class="text-lg font-semibold text-gray-900">Votre avis</h2>

            <div class="mt-4">
                <p class="text-sm text-gray-500">Décision proposée</p>
                <p class="mt-1 font-semibold text-gray-900">
                    {{ getOpinionLabel(opinion.opinion_type) }}
                </p>
            </div>

            <div class="mt-4">
                <p class="text-sm text-gray-500">Votre commentaire</p>
                <p class="mt-1 whitespace-pre-line text-gray-900">
                    {{ opinion.opinion_comment || 'Aucun commentaire.' }}
                </p>
            </div>

            <p class="mt-4 text-xs text-gray-500">
                Avis envoyé le {{ formatDate(opinion.opinion_given_at) }}
            </p>
        </section>

        <!-- Aucun formulaire disponible -->
        <section
            v-else
            class="rounded-xl border border-gray-200 bg-gray-50 p-6"
        >
            <p class="text-sm text-gray-600">
                Vous ne pouvez plus transmettre d'avis pour cette demande.
            </p>
        </section>
    </div>
</template>
