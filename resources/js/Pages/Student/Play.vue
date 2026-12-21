<script setup>
import { Head, usePoll } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    game: { type: Object, required: true },
    seat: { type: Object, required: true },
});

usePoll(2000);

const sideLabel = computed(() => ({ greek: 'Greek', persian: 'Persian' })[props.seat.side] ?? null);
</script>

<template>
    <Head :title="seat.civilization" />
    <main class="min-h-screen bg-sky-950 p-6 text-sky-50">
        <div class="mx-auto max-w-xl space-y-6">
            <header class="rounded-xl bg-sky-900 p-6">
                <p class="text-sm uppercase tracking-wide text-sky-300">Your civilization</p>
                <h1 class="text-3xl font-bold">{{ seat.civilization }}</h1>
                <p class="mt-1 text-lg">
                    <span v-if="sideLabel" :class="seat.side === 'greek' ? 'text-sky-300' : 'text-amber-300'">{{ sideLabel }} side</span>
                    <span v-else class="text-sky-300">Waiting for the teacher to choose your side</span>
                </p>
            </header>

            <section v-if="game.status === 'lobby'" class="rounded-xl bg-sky-900 p-6 text-lg">
                You're in! Wait for your teacher to start the game.
            </section>

            <section v-else class="rounded-xl bg-sky-900 p-6">
                <h2 class="text-xl font-semibold">Your boats</h2>
                <ul class="mt-3 flex flex-wrap gap-3">
                    <li
                        v-for="boat in seat.boats"
                        :key="boat"
                        class="rounded-lg bg-sky-950 px-4 py-2 font-mono text-2xl font-bold"
                    >
                        {{ boat }}
                    </li>
                </ul>
                <p class="mt-4 text-sky-200">Placing your boats on the board comes next.</p>
            </section>

            <p class="text-center text-sm text-sky-400">Keep this page open. Game {{ game.code }}</p>
        </div>
    </main>
</template>
