<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

type Section = {
    id: number;
    name: string;
};

type User = {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    role: string;
    address: string | null;
    phone: string | null;
    section: Section | null;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type PaginatedUsers = {
    data: User[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
};

const props = defineProps<{
    users: PaginatedUsers;
    sections: Section[];
    filters: {
        search: string;
        role: string;
    };
}>();

// Filtres
const search = ref(props.filters.search);
const selectedRole = ref(props.filters.role);

function applyFilters() {
    router.get(
        '/coordinator/users',
        {
            search: search.value,
            role: selectedRole.value,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
}

function resetFilters() {
    search.value = '';
    selectedRole.value = '';

    applyFilters();
}

// Modification d'un utilisateur
const editingUser = ref<User | null>(null);

const form = useForm({
    first_name: '',
    last_name: '',
    email: '',
    role: 'student',
    section_id: null as number | null,
    address: '',
    phone: '',
});

function openEdit(user: User) {
    editingUser.value = user;

    form.first_name = user.first_name;
    form.last_name = user.last_name;
    form.email = user.email;
    form.role = user.role;
    form.section_id = user.section?.id ?? null;
    form.address = user.address ?? '';
    form.phone = user.phone ?? '';

    form.clearErrors();
}

function closeEdit() {
    editingUser.value = null;
    form.reset();
    form.clearErrors();
}

function updateUser() {
    if (!editingUser.value) return;

    form.put(`/coordinator/users/${editingUser.value.id}`, {
        preserveScroll: true,
        onSuccess: () => closeEdit(),
    });
}

// Pagination
function goToPage(url: string | null) {
    if (url) {
        router.visit(url, {
            preserveScroll: true,
            preserveState: true,
        });
    }
}

// Rôles
function roleLabel(role: string) {
    const labels: Record<string, string> = {
        student: 'Étudiant',
        teacher: 'Professeur',
        coordinator: 'Coordinatrice',
        admin: 'Administrateur',
    };

    return labels[role] ?? role;
}

function isProtectedRole(role: string) {
    return role === 'admin' || role === 'coordinator';
}
</script>

<template>
    <Head title="Gestion des utilisateurs" />

    <div class="space-y-6 p-6">
        <!-- En-tête -->
        <div>
            <h1 class="text-2xl font-bold tracking-tight">
                Gestion des utilisateurs
            </h1>

            <p class="mt-1 text-sm text-muted-foreground">
                Consultez les utilisateurs et gérez leurs informations et leurs
                rôles.
            </p>
        </div>

        <!-- Filtres -->
        <div class="rounded-xl border bg-card p-4 shadow-sm">
            <form
                class="flex flex-col gap-3 md:flex-row"
                @submit.prevent="applyFilters"
            >
                <input
                    v-model="search"
                    type="text"
                    placeholder="Rechercher par nom ou prénom..."
                    class="min-w-0 flex-1 rounded-md border bg-background px-3 py-2 text-sm"
                />

                <select
                    v-model="selectedRole"
                    class="rounded-md border bg-background px-3 py-2 text-sm"
                >
                    <option value="">Tous les rôles</option>
                    <option value="student">Étudiants</option>
                    <option value="teacher">Professeurs</option>
                    <option value="coordinator">Coordinatrice</option>
                    <option value="admin">Administrateurs</option>
                </select>

                <button
                    type="submit"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90"
                >
                    Rechercher
                </button>

                <button
                    type="button"
                    @click="resetFilters"
                    class="rounded-md border px-4 py-2 text-sm font-medium hover:bg-muted"
                >
                    Réinitialiser
                </button>
            </form>
        </div>

        <!-- Liste des utilisateurs -->
        <div class="overflow-hidden rounded-xl border bg-card shadow-sm">
            <div class="flex items-center justify-between border-b p-4">
                <h2 class="font-semibold">Liste des utilisateurs</h2>

                <span class="text-sm text-muted-foreground">
                    {{ users.total }} utilisateur(s)
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-muted/50 text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3 font-medium">Nom</th>
                            <th class="px-4 py-3 font-medium">E-mail</th>
                            <th class="px-4 py-3 font-medium">Téléphone</th>
                            <th class="px-4 py-3 font-medium">Section</th>
                            <th class="px-4 py-3 font-medium">Rôle</th>
                            <th class="px-4 py-3 text-right font-medium">
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y">
                        <tr
                            v-for="user in users.data"
                            :key="user.id"
                            class="hover:bg-muted/30"
                        >
                            <td class="px-4 py-3 font-medium whitespace-nowrap">
                                {{ user.first_name }} {{ user.last_name }}
                            </td>

                            <td class="px-4 py-3">
                                {{ user.email }}
                            </td>

                            <td class="px-4 py-3">
                                {{ user.phone || '—' }}
                            </td>

                            <td class="px-4 py-3">
                                {{ user.section?.name || '—' }}
                            </td>

                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="{
                                        'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300':
                                            user.role === 'student',
                                        'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300':
                                            user.role === 'teacher',
                                        'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300':
                                            user.role === 'coordinator',
                                        'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300':
                                            user.role === 'admin',
                                    }"
                                >
                                    {{ roleLabel(user.role) }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <button
                                    v-if="!isProtectedRole(user.role)"
                                    type="button"
                                    @click="openEdit(user)"
                                    class="rounded-md border px-3 py-1.5 text-sm font-medium hover:bg-muted"
                                >
                                    Modifier
                                </button>

                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                >
                                    Rôle protégé
                                </span>
                            </td>
                        </tr>

                        <tr v-if="users.data.length === 0">
                            <td
                                colspan="6"
                                class="px-4 py-10 text-center text-muted-foreground"
                            >
                                Aucun utilisateur trouvé.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div
                v-if="users.last_page > 1"
                class="flex flex-wrap items-center justify-between gap-3 border-t p-4"
            >
                <p class="text-sm text-muted-foreground">
                    Page {{ users.current_page }} sur {{ users.last_page }}
                </p>

                <div class="flex flex-wrap gap-1">
                    <button
                        v-for="(link, index) in users.links"
                        :key="index"
                        type="button"
                        :disabled="!link.url"
                        @click="goToPage(link.url)"
                        class="rounded-md border px-3 py-1.5 text-sm disabled:cursor-not-allowed disabled:opacity-40"
                        :class="{
                            'bg-primary text-primary-foreground': link.active,
                            'hover:bg-muted': !link.active && link.url,
                        }"
                        v-html="link.label"
                    />
                </div>
            </div>
        </div>
    </div>

    <!-- Fenêtre de modification -->
    <div
        v-if="editingUser"
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4"
        @click.self="closeEdit"
    >
        <div
            class="my-auto w-full max-w-xl rounded-xl border bg-background p-6 shadow-xl"
        >
            <div class="mb-6">
                <h2 class="text-xl font-bold">Modifier un utilisateur</h2>

                <p class="mt-1 text-sm text-muted-foreground">
                    Modifiez les informations et le rôle de cet utilisateur.
                </p>
            </div>

            <form @submit.prevent="updateUser" class="space-y-4">
                <!-- Prénom et nom -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Prénom
                        </label>

                        <input
                            v-model="form.first_name"
                            type="text"
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        />

                        <p
                            v-if="form.errors.first_name"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.first_name }}
                        </p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium">
                            Nom
                        </label>

                        <input
                            v-model="form.last_name"
                            type="text"
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        />

                        <p
                            v-if="form.errors.last_name"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.last_name }}
                        </p>
                    </div>
                </div>

                <!-- E-mail -->
                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Adresse e-mail
                    </label>

                    <input
                        v-model="form.email"
                        type="email"
                        class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                    />

                    <p
                        v-if="form.errors.email"
                        class="mt-1 text-xs text-destructive"
                    >
                        {{ form.errors.email }}
                    </p>
                </div>

                <!-- Téléphone -->
                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Téléphone
                    </label>

                    <input
                        v-model="form.phone"
                        type="text"
                        class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                    />

                    <p
                        v-if="form.errors.phone"
                        class="mt-1 text-xs text-destructive"
                    >
                        {{ form.errors.phone }}
                    </p>
                </div>

                <!-- Adresse -->
                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Adresse postale
                    </label>

                    <input
                        v-model="form.address"
                        type="text"
                        class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                    />

                    <p
                        v-if="form.errors.address"
                        class="mt-1 text-xs text-destructive"
                    >
                        {{ form.errors.address }}
                    </p>
                </div>

                <!-- Rôle -->
                <div>
                    <label class="mb-1 block text-sm font-medium"> Rôle </label>

                    <select
                        v-model="form.role"
                        class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                    >
                        <option value="student">Étudiant</option>
                        <option value="teacher">Professeur</option>
                        <option value="coordinator">Coordinatrice</option>
                    </select>

                    <p
                        v-if="form.errors.role"
                        class="mt-1 text-xs text-destructive"
                    >
                        {{ form.errors.role }}
                    </p>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-3 border-t pt-4">
                    <button
                        type="button"
                        @click="closeEdit"
                        class="rounded-md border px-4 py-2 text-sm font-medium hover:bg-muted"
                    >
                        Annuler
                    </button>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:opacity-90 disabled:opacity-50"
                    >
                        {{
                            form.processing
                                ? 'Enregistrement...'
                                : 'Enregistrer'
                        }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
