<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { BASE, pageTitle } from '../../meta.js';

const props = defineProps({
    code: { type: String, default: '' },
    maxNameLength: { type: Number, required: true },
    appName: { type: String, required: true },
    tagline: { type: String, required: true },
});

const form = useForm({
    code: props.code,
    civilization_name: '',
});

// A student who closed their page gets back in with a code from the teacher.
const rejoin = useForm({ code: props.code, rejoin_code: '' });
</script>

<template>
    <Head :title="pageTitle('Join a game')" />
    <main class="flex min-h-screen flex-col items-center justify-center gap-6 bg-sky-950 p-6 text-sky-50">
        <header class="text-center">
            <p class="font-title text-2xl font-bold sm:text-3xl">{{ appName }}</p>
            <p class="italic text-amber-200">{{ tagline }}</p>
        </header>
        <form class="w-full max-w-md space-y-5 rounded-xl bg-sky-900 p-8" @submit.prevent="form.post(`${BASE}/join`)">
            <h1 class="text-3xl font-bold">Join a game</h1>

            <label class="block">
                <span class="text-sm font-medium text-sky-200">Game code (on the teacher's screen)</span>
                <input
                    v-model="form.code"
                    autocomplete="off"
                    autocapitalize="characters"
                    maxlength="8"
                    class="mt-1 w-full rounded-md border-0 px-3 py-3 font-mono text-2xl uppercase tracking-widest text-sky-950"
                />
                <span v-if="form.errors.code" class="text-sm text-rose-300">{{ form.errors.code }}</span>
            </label>

            <label class="block">
                <span class="text-sm font-medium text-sky-200">Your civilization's name</span>
                <input
                    v-model="form.civilization_name"
                    autocomplete="off"
                    :maxlength="maxNameLength"
                    class="mt-1 w-full rounded-md border-0 px-3 py-3 text-xl text-sky-950"
                />
                <span class="mt-1 block text-sm text-sky-300">Type it exactly like your teammates. Do not type your own name.</span>
                <span v-if="form.errors.civilization_name" class="text-sm text-rose-300">{{ form.errors.civilization_name }}</span>
            </label>

            <button
                type="submit"
                :disabled="form.processing"
                class="w-full rounded-lg bg-amber-400 px-5 py-3 text-lg font-semibold text-sky-950 hover:bg-amber-300 disabled:opacity-50"
            >
                Join
            </button>
        </form>

        <details class="w-full max-w-md rounded-xl bg-sky-900/60 p-5" :open="!!(rejoin.errors.rejoin_code || rejoin.errors.code)">
            <summary class="cursor-pointer font-semibold">Lost your game page? Rejoin with a code</summary>
            <form class="mt-4 space-y-4" @submit.prevent="rejoin.post(`${BASE}/rejoin`)">
                <p class="text-sm text-sky-300">Ask your teacher for a rejoin code. You get your same boats back.</p>
                <label class="block">
                    <span class="text-sm text-sky-200">Game code</span>
                    <input v-model="rejoin.code" autocomplete="off" autocapitalize="characters" maxlength="8"
                        class="mt-1 w-full rounded-md border-0 px-3 py-2 font-mono text-xl uppercase tracking-widest text-sky-950" />
                    <span v-if="rejoin.errors.code" class="text-sm text-rose-300">{{ rejoin.errors.code }}</span>
                </label>
                <label class="block">
                    <span class="text-sm text-sky-200">Rejoin code from your teacher</span>
                    <input v-model="rejoin.rejoin_code" autocomplete="off" autocapitalize="characters" maxlength="12"
                        class="mt-1 w-full rounded-md border-0 px-3 py-2 font-mono text-xl uppercase tracking-widest text-sky-950" />
                    <span v-if="rejoin.errors.rejoin_code" class="text-sm text-rose-300">{{ rejoin.errors.rejoin_code }}</span>
                </label>
                <button type="submit" :disabled="rejoin.processing"
                    class="w-full rounded-lg bg-sky-200 px-5 py-2 font-semibold text-sky-950 hover:bg-white disabled:opacity-50">
                    Rejoin
                </button>
            </form>
        </details>
    </main>
</template>
