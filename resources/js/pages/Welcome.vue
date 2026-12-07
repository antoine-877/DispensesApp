<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { login } from '@/routes';
</script>

<template>
    <Head title="Accueil - DispensesApp" />

    <div class="min-h-screen bg-slate-50 text-slate-800">
        <!-- EN-TÊTE -->
        <header class="border-b bg-white">
            <div
                class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-6 py-5"
            >
                <Link
                    href="/"
                    aria-label="Retour à l'accueil"
                    class="transition hover:opacity-75"
                >
                    <img
                        src="/images/logo_superieur.svg"
                        alt="Logo IFOSUP"
                        class="h-16 w-auto object-contain"
                    />
                </Link>

                <nav>
                    <Link
                        v-if="$page.props.auth.user"
                        href="/espace"
                        class="rounded-lg bg-[#142c4c] px-5 py-3 font-semibold text-white transition hover:bg-slate-700"
                    >
                        Mon espace
                    </Link>

                    <Link
                        v-else
                        :href="login()"
                        class="rounded-lg bg-[#142c4c] px-5 py-3 font-semibold text-white transition hover:bg-slate-700"
                    >
                        Se connecter
                    </Link>
                </nav>
            </div>
        </header>

        <main>
            <!-- SECTION PRINCIPALE AVEC IMAGE DE FOND -->
            <section
                class="bg-[#142c4c] bg-cover bg-center bg-no-repeat text-white"
                style="
                    background-image:
                        linear-gradient(
                            rgba(20, 44, 76, 0.85),
                            rgba(20, 44, 76, 0.75)
                        ),
                        url('/images/ifosup-batiment.jpg');
                "
            >
                <div
                    class="mx-auto grid max-w-7xl items-center gap-12 px-6 py-20 lg:grid-cols-2 lg:py-28"
                >
                    <!-- TEXTE PRINCIPAL -->
                    <div>
                        <p
                            class="mb-5 text-sm font-bold tracking-widest text-orange-300 uppercase"
                        >
                            IFOSUP Wavre · DispensesApp
                        </p>

                        <h1
                            class="text-4xl leading-tight font-extrabold md:text-5xl lg:text-6xl"
                        >
                            Vos demandes de dispense,
                            <span class="text-orange-400">
                                en toute simplicité.
                            </span>
                        </h1>

                        <p
                            class="mt-6 max-w-xl text-lg leading-relaxed text-slate-300"
                        >
                            Déposez vos justificatifs, suivez l'évolution de
                            votre dossier et consultez votre décision depuis un
                            espace sécurisé.
                        </p>

                        <div class="mt-8">
                            <Link
                                :href="
                                    $page.props.auth.user ? '/espace' : login()
                                "
                                class="inline-flex items-center gap-3 rounded-xl bg-orange-700 px-7 py-4 font-bold text-white transition hover:bg-orange-800"
                            >
                                Accéder à mon espace
                                <span aria-hidden="true">→</span>
                            </Link>
                        </div>
                    </div>

                    <!-- CIRCUIT D'UNE DEMANDE -->
                    <div
                        class="rounded-3xl border border-white/20 bg-white/10 p-8"
                    >
                        <h2 class="mb-8 text-2xl font-bold">
                            Comment ça fonctionne ?
                        </h2>

                        <div class="space-y-7">
                            <div class="flex items-start gap-4">
                                <span
                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-orange-400 text-xl font-bold text-[#142c4c]"
                                >
                                    1
                                </span>

                                <div>
                                    <h3 class="text-lg font-bold">
                                        Déposez votre demande
                                    </h3>

                                    <p class="mt-1 text-slate-300">
                                        Sélectionnez votre cours et ajoutez vos
                                        documents justificatifs.
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-start gap-4">
                                <span
                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-orange-400 text-xl font-bold text-[#142c4c]"
                                >
                                    2
                                </span>

                                <div>
                                    <h3 class="text-lg font-bold">
                                        Analyse de votre dossier
                                    </h3>

                                    <p class="mt-1 text-slate-300">
                                        La coordinatrice vérifie votre dossier
                                        et sollicite les professeurs concernés.
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-start gap-4">
                                <span
                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-orange-400 text-xl font-bold text-[#142c4c]"
                                >
                                    3
                                </span>

                                <div>
                                    <h3 class="text-lg font-bold">
                                        Consultez votre décision
                                    </h3>

                                    <p class="mt-1 text-slate-300">
                                        Retrouvez la décision finale directement
                                        dans votre espace personnel.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ESPACES UTILISATEURS -->
            <section class="mx-auto max-w-7xl px-6 py-16">
                <div class="mb-12 text-center">
                    <p
                        class="mb-3 font-semibold tracking-widest text-orange-700 uppercase"
                    >
                        Notre plateforme
                    </p>

                    <h2
                        class="text-3xl font-extrabold text-[#142c4c] md:text-4xl"
                    >
                        Un espace adapté à chaque utilisateur
                    </h2>

                    <p class="mt-4 text-slate-600">
                        Une plateforme collaborative au service des étudiants et
                        de l'équipe pédagogique.
                    </p>
                </div>

                <div class="grid gap-6 md:grid-cols-3">
                    <!-- ÉTUDIANT -->
                    <article
                        class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div class="mb-5 text-4xl" aria-hidden="true">🎓</div>

                        <h3 class="mb-4 text-2xl font-bold text-[#142c4c]">
                            Étudiants
                        </h3>

                        <p class="leading-relaxed text-slate-600">
                            Introduisez vos demandes de dispense, transmettez
                            vos justificatifs et suivez l'évolution de vos
                            dossiers.
                        </p>

                        <ul class="mt-6 space-y-3 text-sm text-slate-700">
                            <li>✓ Création des demandes</li>
                            <li>✓ Ajout des justificatifs</li>
                            <li>✓ Suivi des décisions</li>
                        </ul>
                    </article>

                    <!-- PROFESSEUR -->
                    <article
                        class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div class="mb-5 text-4xl" aria-hidden="true">📚</div>

                        <h3 class="mb-4 text-2xl font-bold text-[#142c4c]">
                            Professeurs
                        </h3>

                        <p class="leading-relaxed text-slate-600">
                            Consultez les dossiers qui vous sont attribués,
                            analysez les justificatifs et transmettez votre avis
                            pédagogique.
                        </p>

                        <ul class="mt-6 space-y-3 text-sm text-slate-700">
                            <li>✓ Consultation des dossiers</li>
                            <li>✓ Transmission des avis</li>
                            <li>✓ Historique des avis</li>
                        </ul>
                    </article>

                    <!-- COORDINATION -->
                    <article
                        class="rounded-2xl border border-slate-200 bg-white p-8 shadow-sm transition hover:-translate-y-1 hover:shadow-lg"
                    >
                        <div class="mb-5 text-4xl" aria-hidden="true">📋</div>

                        <h3 class="mb-4 text-2xl font-bold text-[#142c4c]">
                            Coordination
                        </h3>

                        <p class="leading-relaxed text-slate-600">
                            Gérez les utilisateurs, vérifiez les demandes,
                            centralisez les avis pédagogiques et prenez les
                            décisions finales.
                        </p>

                        <ul class="mt-6 space-y-3 text-sm text-slate-700">
                            <li>✓ Gestion des utilisateurs</li>
                            <li>✓ Vérification des dossiers</li>
                            <li>✓ Décisions finales</li>
                        </ul>
                    </article>
                </div>
            </section>

            <!-- CONFIDENTIALITÉ -->
            <section class="mx-auto max-w-7xl px-6 pb-16">
                <div class="rounded-2xl bg-slate-200 p-10 text-center">
                    <div class="mb-4 text-4xl" aria-hidden="true">🔒</div>

                    <h2 class="text-2xl font-bold text-[#142c4c]">
                        La confidentialité de vos dossiers
                    </h2>

                    <p
                        class="mx-auto mt-4 max-w-2xl leading-relaxed text-slate-600"
                    >
                        L'accès aux demandes et aux documents justificatifs est
                        réservé aux utilisateurs autorisés, selon leur rôle et
                        leurs responsabilités.
                    </p>
                </div>
            </section>
        </main>

        <!-- PIED DE PAGE -->
        <footer class="bg-[#142c4c] text-white">
            <div class="mx-auto grid max-w-7xl gap-8 px-6 py-10 md:grid-cols-3">
                <div>
                    <h2 class="text-xl font-bold">DispensesApp</h2>

                    <p class="mt-3 text-sm text-slate-300">
                        Projet académique de gestion des demandes de dispense à
                        l'IFOSUP.
                    </p>
                </div>

                <div>
                    <h2 class="font-bold">IFOSUP Wavre</h2>

                    <p class="mt-3 text-sm text-slate-300">
                        Rue de la Limite, 6<br />
                        1300 Wavre — Belgique
                    </p>
                </div>

                <div>
                    <h2 class="font-bold">Liens utiles</h2>

                    <a
                        href="https://ifosup.wavre.be/"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-3 block text-sm text-orange-300 hover:underline"
                    >
                        Site de l'IFOSUP ↗
                    </a>

                    <a
                        href="https://ifosup.wavre.be/contact"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-2 block text-sm text-orange-300 hover:underline"
                    >
                        Contacter l'établissement ↗
                    </a>
                </div>
            </div>

            <div
                class="border-t border-white/10 py-5 text-center text-sm text-slate-300"
            >
                © {{ new Date().getFullYear() }} DispensesApp — IFOSUP Wavre
            </div>
        </footer>
    </div>
</template>
