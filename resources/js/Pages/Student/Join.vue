<script setup>
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    code: { type: String, default: '' },
    maxNameLength: { type: Number, required: true },
});

const form = useForm({
    code: props.code,
    civilization_name: '',
});
</script>

<template>
    <Head title="Join a game" />
    <main class="flex min-h-screen items-center justify-center bg-sky-950 p-6 text-sky-50">
        <form class="w-full max-w-md space-y-5 rounded-xl bg-sky-900 p-8" @submit.prevent="form.post('/join')">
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
    </main>
</template>
