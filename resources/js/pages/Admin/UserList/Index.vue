<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';

interface Section {
    id: number;
    name: string;
}

interface User {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    role: string;
    section: Section | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedUsers {
    data: User[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
}

const props = defineProps<{
    users: PaginatedUsers;
    authUserId: number;
}>();

function roleLabel(role: string): string {
    switch (role) {
        case 'student':
            return 'Étudiant';
        case 'teacher':
            return 'Chargé de cours';
        case 'coordinator':
            return 'Coordinatrice';
        case 'admin':
            return 'Administrateur';
        default:
            return role;
    }
}

function updateRole(user: User, role: 'coordinator' | 'admin') {
    if (user.id === props.authUserId) {
        return;
    }

    const newRoleLabel = roleLabel(role);

    if (
        !window.confirm(
            `Voulez-vous attribuer le rôle "${newRoleLabel}" à ${user.first_name} ${user.last_name} ?`,
        )
    ) {
        return;
    }

    router.put(
        `/admin/users/${user.id}/role`,
        {
            role: role,
        },
        {
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <Head title="Gestion des utilisateurs" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                Gestion des utilisateurs
            </h1>

            <p class="mt-1 text-sm text-muted-foreground">
                Consultez les utilisateurs et gérez leurs rôles.
            </p>
        </div>

        <div class="rounded-xl border bg-card">
            <div class="flex items-center justify-between border-b p-4">
                <div>
                    <h2 class="font-semibold">Liste des utilisateurs</h2>

                    <p class="text-sm text-muted-foreground">
                        {{ users.total }} utilisateur(s)
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-muted/50">
                        <tr class="border-b text-left">
                            <th class="px-4 py-3 font-medium">Nom</th>
                            <th class="px-4 py-3 font-medium">Prénom</th>
                            <th class="px-4 py-3 font-medium">E-mail</th>
                            <th class="px-4 py-3 font-medium">Section</th>
                            <th class="px-4 py-3 font-medium">Rôle actuel</th>
                            <th class="px-4 py-3 text-right font-medium">
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="user in users.data"
                            :key="user.id"
                            class="border-b last:border-0"
                        >
                            <td class="px-4 py-3">
                                {{ user.last_name }}
                            </td>

                            <td class="px-4 py-3">
                                {{ user.first_name }}
                            </td>

                            <td class="px-4 py-3">
                                {{ user.email }}
                            </td>

                            <td class="px-4 py-3">
                                {{ user.section?.name ?? '—' }}
                            </td>

                            <td class="px-4 py-3">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="{
                                        'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300':
                                            user.role === 'student',
                                        'bg-blue-200 text-blue-900 dark:bg-blue-950 dark:text-blue-200':
                                            user.role === 'teacher',
                                        'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300':
                                            user.role === 'coordinator',
                                        'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300':
                                            user.role === 'admin',
                                    }"
                                >
                                    {{ roleLabel(user.role) }}
                                </span>
                            </td>

                            <td class="px-4 py-3">
                                <div
                                    v-if="user.id !== authUserId"
                                    class="flex justify-end gap-2"
                                >
                                    <button
                                        type="button"
                                        class="rounded-md border px-3 py-1.5 text-xs font-medium hover:bg-muted"
                                        @click="updateRole(user, 'coordinator')"
                                    >
                                        Coordinatrice
                                    </button>

                                    <button
                                        type="button"
                                        class="rounded-md border border-red-500 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 dark:hover:bg-red-950"
                                        @click="updateRole(user, 'admin')"
                                    >
                                        Administrateur
                                    </button>
                                </div>

                                <span
                                    v-else
                                    class="block text-right text-xs text-muted-foreground"
                                >
                                    Votre compte
                                </span>
                            </td>
                        </tr>

                        <tr v-if="users.data.length === 0">
                            <td
                                colspan="6"
                                class="px-4 py-8 text-center text-muted-foreground"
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
                        class="rounded-md border px-3 py-1.5 text-sm disabled:cursor-not-allowed disabled:opacity-40"
                        :class="{
                            'bg-primary text-primary-foreground': link.active,
                            'hover:bg-muted': !link.active && link.url,
                        }"
                        @click="
                            link.url &&
                            router.visit(link.url, {
                                preserveScroll: true,
                            })
                        "
                        v-html="link.label"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
