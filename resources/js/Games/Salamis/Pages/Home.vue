<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { BASE, pageTitle } from '../meta.js';

const props = defineProps({
    appName: { type: String, required: true },
    tagline: { type: String, required: true },
    defaults: { type: Object, required: true },
    limits: { type: Object, required: true },
});

const form = useForm({
    mode: props.defaults.mode,
    turn_seconds: props.defaults.turnSeconds,
    boats_per_player: props.defaults.boatsPerPlayer,
});

const boatOptions = [];
for (let n = props.limits.minBoatsPerPlayer; n <= props.limits.maxBoatsPerPlayer; n++) boatOptions.push(n);
</script>

<template>
    <Head :title="pageTitle()" />
    <main class="min-h-screen bg-sky-950 px-6 py-12 text-sky-50">
        <div class="mx-auto max-w-3xl">
            <a href="/" class="text-sm text-sky-300 hover:text-sky-100">&larr; All games</a>
            <h1 class="text-center font-title text-4xl font-bold sm:text-6xl">{{ appName }}</h1>
            <p class="mt-3 text-center text-xl italic text-amber-200">{{ tagline }}</p>

            <div class="mt-10 grid gap-6 md:grid-cols-2">
                <section class="rounded-xl bg-sky-900 p-6">
                    <h2 class="text-2xl font-semibold">Students</h2>
                    <p class="mt-2 text-sky-200">Your teacher will show a game code on the board.</p>
                    <Link :href="`${BASE}/join`" class="mt-6 inline-block rounded-lg bg-amber-400 px-5 py-3 text-lg font-semibold text-sky-950 hover:bg-amber-300">
                        Join a game
                    </Link>
                </section>

                <section class="rounded-xl bg-sky-900 p-6">
                    <h2 class="text-2xl font-semibold">Teachers</h2>
                    <form class="mt-4 space-y-4" @submit.prevent="form.post(`${BASE}/games`)">
                        <fieldset>
                            <legend class="text-sm font-medium text-sky-200">Game type</legend>
                            <label class="mt-1 flex items-center gap-2">
                                <input v-model="form.mode" type="radio" value="classroom" />
                                Classroom (3 civilizations per side)
                            </label>
                            <label class="flex items-center gap-2">
                                <input v-model="form.mode" type="radio" value="test" />
                                Test (small groups, from 4 students)
                            </label>
                        </fieldset>

                        <label class="block">
                            <span class="text-sm font-medium text-sky-200">Seconds to enter moves each turn</span>
                            <input
                                v-model.number="form.turn_seconds"
                                type="number"
                                :min="limits.minTurnSeconds"
                                :max="limits.maxTurnSeconds"
                                class="mt-1 w-full rounded-md border-0 px-3 py-2 text-sky-950"
                            />
                            <span v-if="form.errors.turn_seconds" class="text-sm text-rose-300">{{ form.errors.turn_seconds }}</span>
                        </label>

                        <label class="block">
                            <span class="text-sm font-medium text-sky-200">Boats per student</span>
                            <select v-model.number="form.boats_per_player" class="mt-1 w-full rounded-md border-0 px-3 py-2 text-sky-950">
                                <option v-for="n in boatOptions" :key="n" :value="n">{{ n }}</option>
                            </select>
                            <span v-if="form.errors.boats_per_player" class="text-sm text-rose-300">{{ form.errors.boats_per_player }}</span>
                        </label>

                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full rounded-lg bg-amber-400 px-5 py-3 text-lg font-semibold text-sky-950 hover:bg-amber-300 disabled:opacity-50"
                        >
                            Create a game
                        </button>
                    </form>
                </section>
            </div>
        </div>
    </main>
</template>
