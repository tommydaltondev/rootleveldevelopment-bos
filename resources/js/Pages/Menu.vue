<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    siteName: { type: String, required: true },
    games: { type: Array, required: true },
});
</script>

<template>
    <Head :title="siteName" />
    <main class="min-h-screen bg-sky-950 px-6 py-12 text-sky-50">
        <div class="mx-auto max-w-4xl">
            <h1 class="text-center text-3xl font-bold sm:text-4xl">{{ siteName }}</h1>
            <p class="mt-2 text-center text-sky-200">Pick a game.</p>

            <ul class="mt-10 grid gap-6 sm:grid-cols-2">
                <li v-for="game in games" :key="game.slug">
                    <!-- A plain link (not Inertia's Link): each game is its own section of the site. -->
                    <a
                        :href="game.url"
                        class="block h-full rounded-xl bg-sky-900 p-6 ring-amber-400 transition hover:bg-sky-800 hover:ring-2 focus:outline-none focus:ring-2"
                    >
                        <h2 class="font-title text-2xl font-bold sm:text-3xl">{{ game.title }}</h2>
                        <p v-if="game.tagline" class="mt-1 italic text-amber-200">{{ game.tagline }}</p>
                        <p v-if="game.description" class="mt-4 text-sky-100">{{ game.description }}</p>
                        <p v-if="game.players" class="mt-3 text-sm text-sky-300">{{ game.players }}</p>
                        <span class="mt-5 inline-block rounded-lg bg-amber-400 px-4 py-2 font-semibold text-sky-950">Play</span>
                    </a>
                </li>
            </ul>

            <p v-if="!games.length" class="mt-10 text-center text-sky-300">No games are available yet.</p>

            <p class="mt-12 text-center">
                <a href="/guide" class="text-sky-200 underline hover:text-white">Getting started guide: running games, Claude, and deploying</a>
            </p>
        </div>
    </main>
</template>
