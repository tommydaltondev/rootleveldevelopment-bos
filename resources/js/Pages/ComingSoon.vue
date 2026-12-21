<script setup>
import { Head } from '@inertiajs/vue3';

// Start page for a game that has been registered (config/games.php) but not built yet.
defineProps({
    game: { type: Object, required: true },
});
</script>

<template>
    <Head :title="game.title" />
    <main class="flex min-h-screen flex-col items-center justify-center gap-4 bg-sky-950 p-6 text-center text-sky-50">
        <h1 class="font-title text-4xl font-bold sm:text-5xl">{{ game.title }}</h1>
        <p v-if="game.tagline" class="text-xl italic text-amber-200">{{ game.tagline }}</p>
        <p v-if="game.description" class="max-w-xl text-sky-100">{{ game.description }}</p>
        <p class="mt-4 rounded-lg bg-sky-900 px-5 py-3 text-sky-200">This game is still being designed. Check back soon.</p>
        <a href="/" class="text-sm text-sky-300 hover:text-sky-100">&larr; All games</a>
    </main>
</template>
