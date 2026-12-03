<script setup lang="ts">
import { computed, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

type Course = {
    id: number;
    name: string;
    session_count: number;
};

type Section = {
    id: number;
    name: string;
    courses: Course[];
};

type Document = {
    id: number;
    type: string;
    uploaded_at: string | null;
    url: string;
};

type DispenseRequest = {
    id: number;
    section_id: number | null;
    course_id: number | null;
    basis: string;
    documents: Document[];
};

const props = defineProps<{
    sections: Section[];
    dispenseRequest: DispenseRequest;
}>();

const documentTypes = [
    { value: 'diploma', label: 'Diplôme' },
    { value: 'success_certificate', label: 'Attestation de réussite' },
    { value: 'transcript', label: 'Bulletin ou relevé de cotes' },
    { value: 'course_description', label: 'Descriptifs de cours' },
    { value: 'table_of_contents', label: 'Tables des matières' },
    { value: 'cv', label: 'CV' },
    { value: 'job_description', label: 'Descriptif de fonction' },
    { value: 'other', label: 'Autre' },
];

// Récupère le type de document sans la précision éventuelle "other: ..."
function getDocumentType(type: string): string {
    return type.startsWith('other:') ? 'other' : type;
}

// Récupère la précision du type "Autre".
function getOtherDocumentType(): string {
    const document = props.dispenseRequest.documents.find((document) =>
        document.type.startsWith('other:'),
    );

    return document ? document.type.replace('other:', '').trim() : '';
}

// Préparer les types de documents déjà présents.
const initialDocumentTypes = [
    ...new Set(
        props.dispenseRequest.documents.map((document) =>
            getDocumentType(document.type),
        ),
    ),
];

const form = useForm({
    section_id: props.dispenseRequest.section_id,
    course_id: props.dispenseRequest.course_id,
    basis: props.dispenseRequest.basis,
    document_types: initialDocumentTypes,
    other_document_type: getOtherDocumentType(),
    documents_by_type: {} as Record<string, File[]>,
    delete_document_ids: [] as number[],
});

const selectedSection = computed(() => {
    return props.sections.find((section) => section.id === form.section_id);
});

// Si l'étudiant change de section, on réinitialise le cours choisi.
watch(
    () => form.section_id,
    (newSectionId, oldSectionId) => {
        if (newSectionId !== oldSectionId) {
            form.course_id = null;
            form.clearErrors('section_id', 'course_id');
        }
    },
);

// Récupérer les documents existants d'un type.
function getExistingDocuments(type: string): Document[] {
    return props.dispenseRequest.documents.filter(
        (document) => getDocumentType(document.type) === type,
    );
}

// Vérifier si un document est prévu pour suppression.
function isDocumentMarkedForDeletion(id: number): boolean {
    return form.delete_document_ids.includes(id);
}

// Gérer la sélection d'un type de document.
function toggleDocumentType(type: string) {
    form.clearErrors(
        'document_types',
        `documents_by_type.${type}`,
        'other_document_type',
    );

    if (!form.document_types.includes(type)) {
        // Si le type est décoché, ses documents existants seront supprimés.
        const documentIds = getExistingDocuments(type).map(
            (document) => document.id,
        );

        form.delete_document_ids = [
            ...new Set([...form.delete_document_ids, ...documentIds]),
        ];

        delete form.documents_by_type[type];

        if (type === 'other') {
            form.other_document_type = '';
        }
    } else {
        // Si le type est recoché, on annule la suppression de ses documents.
        const documentIds = getExistingDocuments(type).map(
            (document) => document.id,
        );

        form.delete_document_ids = form.delete_document_ids.filter(
            (id) => !documentIds.includes(id),
        );
    }
}

// Récupérer les fichiers sélectionnés pour un type de document.
function handleFiles(type: string, event: Event) {
    const target = event.target as HTMLInputElement;

    form.documents_by_type[type] = target.files ? Array.from(target.files) : [];

    form.clearErrors(`documents_by_type.${type}`);
}

// Vérifier et envoyer le formulaire.
function submit() {
    form.clearErrors();

    if (!form.basis) {
        form.setError(
            'basis',
            'Veuillez sélectionner une base pour votre demande.',
        );
    }

    if (!form.section_id) {
        form.setError('section_id', 'Veuillez sélectionner une section.');
    }

    if (!form.course_id) {
        form.setError('course_id', 'Veuillez sélectionner un cours.');
    }

    if (form.document_types.length === 0) {
        form.setError(
            'document_types',
            'Veuillez conserver ou sélectionner au moins un type de document.',
        );
    }

    // Chaque type sélectionné doit avoir au moins un document conservé
    // ou un nouveau fichier ajouté.
    for (const type of form.document_types) {
        const existingDocuments = getExistingDocuments(type).filter(
            (document) => !isDocumentMarkedForDeletion(document.id),
        );

        const newFiles = form.documents_by_type[type] ?? [];

        if (existingDocuments.length === 0 && newFiles.length === 0) {
            form.setError(
                `documents_by_type.${type}`,
                'Veuillez conserver un document existant ou ajouter un nouveau fichier.',
            );
        }
    }

    if (
        form.document_types.includes('other') &&
        !form.other_document_type.trim()
    ) {
        form.setError(
            'other_document_type',
            'Veuillez préciser le type de document.',
        );
    }

    if (Object.keys(form.errors).length > 0) {
        return;
    }

    form.put(`/dispense-requests/${props.dispenseRequest.id}`, {
        forceFormData: true,
    });
}
</script>

<template>
    <Head title="Modifier ma demande de dispense" />

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <!-- EN-TÊTE -->
        <div class="mb-8">
            <Link
                :href="`/student/dispense-requests/${dispenseRequest.id}`"
                class="text-sm text-gray-600 hover:text-gray-900"
            >
                ← Retour à ma demande
            </Link>

            <h1 class="mt-4 text-2xl font-bold text-gray-900">
                Modifier ma demande de dispense
            </h1>

            <p class="mt-2 text-sm text-gray-600">
                Modifie les informations de ta demande et tes documents
                justificatifs.
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-8">
            <!-- PARTIE 1 : BASE DE LA DEMANDE -->
            <section
                class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
            >
                <h2 class="mb-5 text-lg font-semibold text-gray-900">
                    1. Base de la demande
                </h2>

                <p class="mb-4 text-sm text-gray-600">
                    Sur quelle base souhaites-tu demander cette dispense ?
                </p>

                <div class="space-y-3">
                    <label class="flex cursor-pointer items-center gap-3">
                        <input
                            v-model="form.basis"
                            type="radio"
                            value="formation"
                            required
                            class="h-4 w-4"
                            @change="form.clearErrors('basis')"
                        />

                        <span class="text-sm text-gray-700">
                            Formation suivie dans un autre établissement
                        </span>
                    </label>

                    <label class="flex cursor-pointer items-center gap-3">
                        <input
                            v-model="form.basis"
                            type="radio"
                            value="experience"
                            required
                            class="h-4 w-4"
                            @change="form.clearErrors('basis')"
                        />

                        <span class="text-sm text-gray-700">
                            Expérience professionnelle
                        </span>
                    </label>

                    <label class="flex cursor-pointer items-center gap-3">
                        <input
                            v-model="form.basis"
                            type="radio"
                            value="autre"
                            required
                            class="h-4 w-4"
                            @change="form.clearErrors('basis')"
                        />

                        <span class="text-sm text-gray-700"> Autre </span>
                    </label>
                </div>

                <p v-if="form.errors.basis" class="mt-2 text-sm text-red-600">
                    {{ form.errors.basis }}
                </p>
            </section>

            <!-- PARTIE 2 : SECTION ET COURS -->
            <section
                class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
            >
                <h2 class="mb-5 text-lg font-semibold text-gray-900">
                    2. Cours concerné par la demande
                </h2>

                <p class="mb-4 text-sm text-gray-600">
                    Choisis d'abord la section, puis le cours pour lequel tu
                    souhaites demander une dispense.
                </p>

                <!-- SECTION -->
                <div class="mb-6">
                    <h3 class="mb-3 text-sm font-medium text-gray-800">
                        Section
                    </h3>

                    <div v-if="sections.length" class="space-y-3">
                        <label
                            v-for="section in sections"
                            :key="section.id"
                            class="flex cursor-pointer items-center gap-3"
                        >
                            <input
                                v-model="form.section_id"
                                type="radio"
                                :value="section.id"
                                required
                                class="h-4 w-4"
                            />

                            <span class="text-sm text-gray-700">
                                {{ section.name }}
                            </span>
                        </label>
                    </div>

                    <p v-else class="text-sm text-gray-500">
                        Aucune section disponible.
                    </p>

                    <p
                        v-if="form.errors.section_id"
                        class="mt-2 text-sm text-red-600"
                    >
                        {{ form.errors.section_id }}
                    </p>
                </div>

                <!-- COURS -->
                <div v-if="selectedSection">
                    <h3 class="mb-3 text-sm font-medium text-gray-800">
                        Cours disponibles
                    </h3>

                    <div
                        v-if="selectedSection.courses.length"
                        class="space-y-3"
                    >
                        <label
                            v-for="course in selectedSection.courses"
                            :key="course.id"
                            class="flex cursor-pointer items-start gap-3"
                        >
                            <input
                                v-model="form.course_id"
                                type="radio"
                                :value="course.id"
                                required
                                class="mt-1 h-4 w-4"
                                @change="form.clearErrors('course_id')"
                            />

                            <span class="text-sm text-gray-700">
                                <span class="font-medium">
                                    {{ course.name }}
                                </span>

                                <span class="block text-gray-500">
                                    {{ course.session_count }} séances
                                </span>
                            </span>
                        </label>
                    </div>

                    <p v-else class="text-sm text-gray-500">
                        Aucun cours n'est disponible dans cette section.
                    </p>

                    <p
                        v-if="form.errors.course_id"
                        class="mt-2 text-sm text-red-600"
                    >
                        {{ form.errors.course_id }}
                    </p>
                </div>
            </section>

            <!-- PARTIE 3 : DOCUMENTS JUSTIFICATIFS -->
            <section
                class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
            >
                <h2 class="mb-5 text-lg font-semibold text-gray-900">
                    3. Documents justificatifs
                </h2>

                <p class="mb-5 text-sm text-gray-600">
                    Coche les types de documents que tu souhaites conserver,
                    puis ajoute éventuellement de nouveaux fichiers.
                </p>

                <div class="space-y-5">
                    <div
                        v-for="documentType in documentTypes"
                        :key="documentType.value"
                        class="border-b border-gray-100 pb-4 last:border-0"
                    >
                        <!-- TYPE DE DOCUMENT -->
                        <label class="flex cursor-pointer items-center gap-3">
                            <input
                                v-model="form.document_types"
                                type="checkbox"
                                :value="documentType.value"
                                class="h-4 w-4 rounded"
                                @change="toggleDocumentType(documentType.value)"
                            />

                            <span class="text-sm font-medium text-gray-700">
                                {{ documentType.label }}
                            </span>
                        </label>

                        <div
                            v-if="
                                form.document_types.includes(documentType.value)
                            "
                            class="mt-3 ml-7"
                        >
                            <!-- DOCUMENTS EXISTANTS -->
                            <div
                                v-if="
                                    getExistingDocuments(documentType.value)
                                        .length
                                "
                                class="mb-4 space-y-3"
                            >
                                <p class="text-sm font-medium text-gray-700">
                                    Documents déjà transmis
                                </p>

                                <div
                                    v-for="document in getExistingDocuments(
                                        documentType.value,
                                    )"
                                    :key="document.id"
                                    class="flex flex-col gap-2 rounded-md border border-gray-200 p-3 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div class="min-w-0">
                                        <a
                                            :href="document.url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="text-sm font-medium text-blue-600 hover:text-blue-800"
                                        >
                                            Consulter le document
                                        </a>

                                        <p class="mt-1 text-xs text-gray-500">
                                            {{ document.type }}
                                        </p>
                                    </div>

                                    <label
                                        class="flex shrink-0 cursor-pointer items-center gap-2 text-sm text-red-600"
                                    >
                                        <input
                                            v-model="form.delete_document_ids"
                                            type="checkbox"
                                            :value="document.id"
                                            class="h-4 w-4 rounded"
                                        />

                                        Supprimer
                                    </label>
                                </div>
                            </div>

                            <!-- PRÉCISION AUTRE -->
                            <div
                                v-if="documentType.value === 'other'"
                                class="mb-3"
                            >
                                <label class="mb-1 block text-sm text-gray-700">
                                    Précise le type de document
                                </label>

                                <input
                                    v-model="form.other_document_type"
                                    type="text"
                                    required
                                    placeholder="Exemple : lettre de recommandation"
                                    :class="[
                                        'w-full rounded-md border px-3 py-2 text-sm',
                                        form.errors.other_document_type
                                            ? 'border-red-500'
                                            : 'border-gray-300',
                                    ]"
                                    @input="
                                        form.clearErrors('other_document_type')
                                    "
                                />

                                <p
                                    v-if="form.errors.other_document_type"
                                    class="mt-2 text-sm text-red-600"
                                >
                                    {{ form.errors.other_document_type }}
                                </p>
                            </div>

                            <!-- IMPORTATION DES NOUVEAUX FICHIERS -->
                            <label class="mb-1 block text-sm text-gray-700">
                                Ajouter de nouveaux fichier(s)
                            </label>

                            <input
                                type="file"
                                multiple
                                :class="[
                                    'block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-gray-200',
                                    form.errors[
                                        `documents_by_type.${documentType.value}`
                                    ]
                                        ? 'rounded-md border border-red-500 p-2'
                                        : '',
                                ]"
                                @change="
                                    handleFiles(documentType.value, $event)
                                "
                            />

                            <p
                                v-if="
                                    form.errors[
                                        `documents_by_type.${documentType.value}`
                                    ]
                                "
                                class="mt-2 text-sm text-red-600"
                            >
                                {{
                                    form.errors[
                                        `documents_by_type.${documentType.value}`
                                    ]
                                }}
                            </p>

                            <!-- LISTE DES NOUVEAUX FICHIERS -->
                            <ul
                                v-if="
                                    form.documents_by_type[documentType.value]
                                        ?.length
                                "
                                class="mt-2 list-inside list-disc text-sm text-gray-600"
                            >
                                <li
                                    v-for="file in form.documents_by_type[
                                        documentType.value
                                    ]"
                                    :key="file.name"
                                >
                                    {{ file.name }}
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- ERREUR SUR LA SÉLECTION DES TYPES -->
                <p
                    v-if="form.errors.document_types"
                    class="mt-2 text-sm text-red-600"
                >
                    {{ form.errors.document_types }}
                </p>
            </section>

            <!-- BOUTONS -->
            <div class="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                <Link
                    :href="`/student/dispense-requests/${dispenseRequest.id}`"
                    class="rounded-md border border-gray-300 px-5 py-2.5 text-center text-sm font-medium text-gray-700 hover:bg-gray-50"
                >
                    Annuler
                </Link>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-md bg-blue-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {{
                        form.processing
                            ? 'Enregistrement en cours...'
                            : 'Enregistrer les modifications'
                    }}
                </button>
            </div>
        </form>
    </div>
</template>
