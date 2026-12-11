<script setup lang="ts"></script>

<template>
    <footer class="bg-[#142c4c] text-white">
        <div class="mx-auto grid max-w-7xl gap-8 px-6 py-10 md:grid-cols-3">
            <div>
                <h2 class="text-xl font-bold text-white">DispensesApp</h2>

                <p class="mt-3 text-sm text-slate-300">
                    Projet académique de gestion des demandes de dispense à
                    l'IFOSUP.
                </p>
            </div>

            <div>
                <h2 class="text-xl font-bold text-white">IFOSUP Wavre</h2>

                <p class="mt-3 text-sm text-slate-300">
                    Rue de la Limite, 6<br />
                    1300 Wavre — Belgique
                </p>
            </div>

            <div>
                <h2 class="text-xl font-bold text-white">Liens utiles</h2>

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
</template>
