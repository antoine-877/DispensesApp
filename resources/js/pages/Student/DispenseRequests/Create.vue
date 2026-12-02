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

type Student = {
    first_name: string;
    last_name: string;
    email: string;
    address: string | null;
    phone: string | null;
};

const props = defineProps<{
    sections: Section[];
    student: Student;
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

const form = useForm({
    section_id: null as number | null,
    course_id: null as number | null,
    basis: '',
    document_types: [] as string[],
    other_document_type: '',
    documents_by_type: {} as Record<string, File[]>,
});

const selectedSection = computed(() => {
    return props.sections.find(
        (section) => section.id === form.section_id
    );
});

// Si l'étudiant change de section, on réinitialise le cours choisi.
watch(
    () => form.section_id,
    () => {
        form.course_id = null;
        form.clearErrors('section_id', 'course_id');
    }
);

// Supprime les fichiers associés à un type lorsqu'il est décoché.
function toggleDocumentType(type: string) {
    form.clearErrors(
        'document_types',
        `documents_by_type.${type}`,
        'other_document_type'
    );

    if (!form.document_types.includes(type)) {
        delete form.documents_by_type[type];

        if (type === 'other') {
            form.other_document_type = '';
        }
    }
}

// Récupère les fichiers sélectionnés pour un type de document.
function handleFiles(type: string, event: Event) {
    const target = event.target as HTMLInputElement;

    form.documents_by_type[type] = target.files
        ? Array.from(target.files)
        : [];

    form.clearErrors(`documents_by_type.${type}`);
}

// Envoie le formulaire après vérification.
function submit() {
    form.clearErrors();

    if (!form.basis) {
        form.setError(
            'basis',
            'Veuillez sélectionner une base pour votre demande.'
        );
    }

    if (!form.section_id) {
        form.setError(
            'section_id',
            'Veuillez sélectionner une section.'
        );
    }

    if (!form.course_id) {
        form.setError(
            'course_id',
            'Veuillez sélectionner un cours.'
        );
    }

    if (form.document_types.length === 0) {
        form.setError(
            'document_types',
            'Veuillez sélectionner au moins un type de document.'
        );
    }

    for (const type of form.document_types) {
        if (!form.documents_by_type[type]?.length) {
            form.setError(
                `documents_by_type.${type}`,
                'Veuillez ajouter au moins un fichier pour ce type de document.'
            );
        }
    }

    if (
        form.document_types.includes('other') &&
        !form.other_document_type.trim()
    ) {
        form.setError(
            'other_document_type',
            'Veuillez préciser le type de document.'
        );
    }

    if (Object.keys(form.errors).length > 0) {
        return;
    }

    form.post('/dispense-requests', {
        forceFormData: true,
    });
}
</script>

<template>
    <Head title="Créer une demande de dispense" />

    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
        <!-- EN-TÊTE -->
        <div class="mb-8">
            <Link
                href="/student/dispense-requests"
                class="text-sm text-gray-600 hover:text-gray-900"
            >
                ← Retour à mes demandes
            </Link>

            <h1 class="mt-4 text-2xl font-bold text-gray-900">
                Nouvelle demande de dispense
            </h1>

            <p class="mt-2 text-sm text-gray-600">
                Complète les informations ci-dessous pour soumettre ta demande.
            </p>
        </div>

        <form @submit.prevent="submit" class="space-y-8">
            <!-- PARTIE 1 : INFORMATIONS DE L'ÉTUDIANT -->
            <section
                class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
            >
                <h2 class="mb-5 text-lg font-semibold text-gray-900">
                    1. Informations de l'étudiant
                </h2>

                <p class="mb-5 text-sm text-gray-600">
                    Ces informations proviennent de ton compte. Elles ne peuvent
                    pas être modifiées depuis ce formulaire.
                </p>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Prénom
                        </label>
                        <input
                            :value="student.first_name"
                            type="text"
                            disabled
                            class="w-full rounded-md border border-gray-300 bg-gray-100 px-3 py-2 text-gray-600"
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Nom
                        </label>
                        <input
                            :value="student.last_name"
                            type="text"
                            disabled
                            class="w-full rounded-md border border-gray-300 bg-gray-100 px-3 py-2 text-gray-600"
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Adresse e-mail
                        </label>
                        <input
                            :value="student.email"
                            type="email"
                            disabled
                            class="w-full rounded-md border border-gray-300 bg-gray-100 px-3 py-2 text-gray-600"
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Téléphone
                        </label>
                        <input
                            :value="student.phone || 'Non renseigné'"
                            type="text"
                            disabled
                            class="w-full rounded-md border border-gray-300 bg-gray-100 px-3 py-2 text-gray-600"
                        />
                    </div>

                    <div>
                        <label
                            class="mb-1 block text-sm font-medium text-gray-700"
                        >
                            Adresse
                        </label>
                        <input
                            :value="student.address || 'Non renseignée'"
                            type="text"
                            disabled
                            class="w-full rounded-md border border-gray-300 bg-gray-100 px-3 py-2 text-gray-600"
                        />
                    </div>
                </div>
            </section>

            <!-- PARTIE 2 : BASE DE LA DEMANDE -->
            <section
                class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
            >
                <h2 class="mb-5 text-lg font-semibold text-gray-900">
                    2. Base de la demande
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

            <!-- PARTIE 3 : SECTION ET COURS -->
            <section
                class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
            >
                <h2 class="mb-5 text-lg font-semibold text-gray-900">
                    3. Cours concerné par la demande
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

            <!-- PARTIE 4 : DOCUMENTS JUSTIFICATIFS -->
            <section
                class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm"
            >
                <h2 class="mb-5 text-lg font-semibold text-gray-900">
                    4. Documents justificatifs
                </h2>

                <p class="mb-5 text-sm text-gray-600">
                    Coche les types de documents que tu souhaites fournir, puis
                    ajoute les fichiers correspondants.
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

                        <!-- FICHIERS DU TYPE SÉLECTIONNÉ -->
                        <div
                            v-if="
                                form.document_types.includes(documentType.value)
                            "
                            class="ml-7 mt-3"
                        >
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

                            <!-- IMPORTATION DES FICHIERS -->
                            <label class="mb-1 block text-sm text-gray-700">
                                Fichier(s) à joindre
                            </label>

                            <input
                                type="file"
                                multiple
                                required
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

                            <!-- LISTE DES FICHIERS SÉLECTIONNÉS -->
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
                    href="/student/dispense-requests"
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
                            ? "Envoi en cours..."
                            : "Soumettre ma demande"
                    }}
                </button>
            </div>
        </form>
    </div>
</template>
