<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type DispenseRequest = {
    id: number;
    status: string;
    submitted_at: string | null;
    created_at: string;
    course: {
        id: number;
        name: string;
    };
};

defineProps<{
    dispenseRequests: DispenseRequest[];
}>();

const statusLabels: Record<string, string> = {
    draft: 'Brouillon',
    submitted: 'Envoyée',
    incomplete: 'Incomplète',
    awaiting_opinion: 'En attente des avis',
    awaiting_decision: 'En attente de décision',
    accepted: 'Acceptée',
    refused: 'Refusée',
};

function getStatusLabel(status: string): string {
    return statusLabels[status] ?? status;
}

function getStatusClass(status: string): string {
    const classes: Record<string, string> = {
        draft: 'bg-muted text-muted-foreground border-transparent',
        submitted:
            'bg-blue-100 text-blue-800 border-transparent dark:bg-blue-950 dark:text-blue-300',
        incomplete:
            'bg-amber-100 text-amber-800 border-transparent dark:bg-amber-950 dark:text-amber-300',
        awaiting_opinion:
            'bg-violet-100 text-violet-800 border-transparent dark:bg-violet-950 dark:text-violet-300',
        awaiting_decision:
            'bg-orange-100 text-orange-800 border-transparent dark:bg-orange-950 dark:text-orange-300',
        accepted:
            'bg-green-100 text-green-800 border-transparent dark:bg-green-950 dark:text-green-300',
        refused:
            'bg-red-100 text-red-800 border-transparent dark:bg-red-950 dark:text-red-300',
    };

    return classes[status] ?? 'bg-muted text-muted-foreground';
}
</script>

<template>
    <Head title="Mes demandes de dispense" />

    <div class="space-y-8 p-6">
        <!-- En-tête -->
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Mes demandes de dispense
                </h1>

                <p class="mt-1 text-sm text-muted-foreground">
                    Consultez et gérez vos demandes de dispense.
                </p>
            </div>
        </div>

        <!-- Navigation de la page -->
        <nav class="flex flex-wrap items-center gap-3 border-b pb-4">
            <Button
                as-child
                variant="outline"
                class="rounded-lg border-primary/30 bg-card px-4 py-2 shadow-sm transition-all hover:-translate-y-0.5 hover:border-primary hover:bg-primary/5 hover:shadow-md"
            >
                <Link href="/student/dispense-requests">
                    Voir mes demandes
                </Link>
            </Button>

            <Button
                as-child
                class="rounded-lg px-4 py-2 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md"
            >
                <Link href="/student/dispense-requests/create">
                    Créer une demande
                </Link>
            </Button>
        </nav>

        <!-- Liste des demandes -->
        <div class="space-y-4">
            <div>
                <h2 class="text-lg font-semibold">Mes demandes</h2>

                <p class="text-sm text-muted-foreground">
                    {{ dispenseRequests.length }}
                    demande(s) enregistrée(s).
                </p>
            </div>

            <!-- Une carte par demande -->
            <div v-if="dispenseRequests.length > 0" class="space-y-3">
                <Link
                    v-for="request in dispenseRequests"
                    :key="request.id"
                    :href="`/student/dispense-requests/${request.id}`"
                    class="group flex flex-col gap-4 rounded-xl border bg-card p-5 transition-colors hover:border-primary/50 hover:bg-accent/40 sm:flex-row sm:items-center sm:justify-between"
                >
                    <!-- Nom du cours -->
                    <div class="min-w-0">
                        <p class="text-base font-semibold">
                            {{ request.course.name }}
                        </p>

                        <p class="mt-1 text-sm text-muted-foreground">
                            Demande n°{{ request.id }}
                        </p>
                    </div>

                    <!-- Statut et bouton -->
                    <div
                        class="flex flex-wrap items-center gap-3 sm:justify-end"
                    >
                        <Badge
                            variant="outline"
                            :class="getStatusClass(request.status)"
                        >
                            {{ getStatusLabel(request.status) }}
                        </Badge>

                        <span
                            class="inline-flex h-9 items-center justify-center rounded-md border bg-background px-4 text-sm font-medium transition-colors group-hover:bg-primary group-hover:text-primary-foreground"
                        >
                            Voir la demande
                        </span>
                    </div>
                </Link>
            </div>

            <!-- Aucune demande -->
            <div
                v-else
                class="rounded-xl border border-dashed p-10 text-center"
            >
                <h3 class="font-semibold">Vous n'avez pas encore de demande</h3>

                <p class="mt-2 text-sm text-muted-foreground">
                    Vous pouvez créer votre première demande de dispense.
                </p>

                <Button as-child class="mt-5">
                    <Link href="/dispense-requests/create">
                        Créer une nouvelle demande
                    </Link>
                </Button>
            </div>
        </div>
    </div>
</template>
