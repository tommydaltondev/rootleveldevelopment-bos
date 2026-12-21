<script setup>
import { Head, router, usePage, usePoll } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import Board from '../../Components/Board.vue';

const props = defineProps({
    game: { type: Object, required: true },
    civilizations: { type: Array, required: true },
    totals: { type: Object, required: true },
    problems: { type: Array, required: true },
    board: { type: Object, required: true },
    boats: { type: Array, required: true },
    placement: { type: Object, required: true },
    joinUrl: { type: String, required: true },
    recoveryUrl: { type: String, required: true },
});

usePoll(2000, { only: ['game', 'civilizations', 'totals', 'problems', 'boats', 'placement'] });

const unplacedByCiv = computed(() => {
    const out = {};
    for (const b of props.boats) if (b.row === null || !b.facing) (out[b.civilization] ??= []).push(b.label);
    return out;
});

const page = usePage();
const errors = computed(() => page.props.errors ?? {});
const inLobby = computed(() => props.game.status === 'lobby');
const base = computed(() => `/games/${props.game.code}/teacher`);
const sides = [
    { value: 'greek', label: 'Greek', classes: 'bg-sky-500 text-white' },
    { value: 'persian', label: 'Persian', classes: 'bg-amber-500 text-sky-950' },
];

// Rename drafts are local so the 2-second refresh does not overwrite typing.
const drafts = reactive({});
const busy = ref(false);
const send = (method, url, data = {}) => {
    busy.value = true;
    router[method](url, data, { preserveScroll: true, onFinish: () => (busy.value = false) });
};

const startRename = (civ) => (drafts[civ.id] = civ.name);
const cancelRename = (civ) => delete drafts[civ.id];
const saveRename = (civ) => {
    const name = drafts[civ.id];
    delete drafts[civ.id];
    if (name && name.trim() && name !== civ.name) send('post', `${base.value}/civilizations/${civ.id}/name`, { name });
};
const setSide = (civ, side) => send('post', `${base.value}/civilizations/${civ.id}/side`, { side: civ.side === side ? null : side });
const removeStudent = (civ, student) => {
    if (confirm(`Remove this ${civ.name} student from the game?`)) send('delete', `${base.value}/players/${student.id}`);
};
const start = () => {
    if (confirm('Start the game? Students can no longer join or change civilizations.')) send('post', `${base.value}/start`);
};
</script>

<template>
    <Head :title="`Game ${game.code}`" />

    <!-- After start: the board fills almost the whole screen; details stay small. -->
    <main v-if="!inLobby" class="flex h-screen gap-3 overflow-hidden bg-sky-950 p-3 text-sky-50">
        <div class="flex min-w-0 flex-1 items-center justify-center">
            <div class="aspect-square h-full max-w-full">
                <Board :board="board" :boats="boats" />
            </div>
        </div>
        <aside class="flex w-56 shrink-0 flex-col gap-3 overflow-y-auto text-sm">
            <div class="rounded-lg bg-sky-900 p-3">
                <p class="text-sky-300">Game</p>
                <p class="font-mono text-2xl font-bold tracking-widest">{{ game.code }}</p>
            </div>
            <div class="rounded-lg bg-sky-900 p-3">
                <p class="font-semibold">Placing boats</p>
                <p class="text-2xl font-bold">{{ placement.placed }} / {{ placement.total }}</p>
                <p v-if="placement.placed === placement.total" class="text-emerald-300">All boats placed.</p>
                <ul v-else class="mt-2 space-y-1 text-sky-200">
                    <li v-for="(labels, civ) in unplacedByCiv" :key="civ">
                        <span class="font-semibold text-sky-50">{{ civ }}:</span> {{ labels.join(' ') }}
                    </li>
                </ul>
            </div>
            <p class="rounded-lg bg-sky-900 p-3 text-sky-300">Turns, the timer and scores come next.</p>
            <details class="text-sky-400">
                <summary class="cursor-pointer">Teacher recovery link</summary>
                <code class="mt-1 block break-all text-xs">{{ recoveryUrl }}</code>
            </details>
        </aside>
    </main>

    <main v-else class="min-h-screen bg-slate-100 p-6 text-slate-900">
        <div class="mx-auto max-w-6xl space-y-6">
            <header class="flex flex-wrap items-end justify-between gap-4 rounded-xl bg-sky-950 p-6 text-sky-50">
                <div>
                    <p class="text-sm uppercase tracking-wide text-sky-300">Join at {{ joinUrl }}</p>
                    <p class="font-mono text-6xl font-bold tracking-widest sm:text-8xl">{{ game.code }}</p>
                </div>
                <dl class="grid grid-cols-2 gap-x-6 gap-y-1 text-right text-sky-200">
                    <dt>Game type</dt><dd class="font-semibold text-sky-50">{{ game.mode === 'classroom' ? 'Classroom' : 'Test' }}</dd>
                    <dt>Turn length</dt><dd class="font-semibold text-sky-50">{{ game.turnSeconds }} s</dd>
                    <dt>Boats per student</dt><dd class="font-semibold text-sky-50">{{ game.boatsPerPlayer }}</dd>
                    <dt>Students</dt><dd class="font-semibold text-sky-50">{{ totals.students }} / {{ totals.maxStudents }}</dd>
                </dl>
            </header>

            <section class="flex flex-wrap items-center justify-between gap-4 rounded-xl bg-white p-6 shadow">
                <div class="space-y-1">
                    <p>
                        Greek boats: <strong>{{ totals.boats.greek }} / {{ totals.maxBoatsPerSide }}</strong>
                        &nbsp;·&nbsp;
                        Persian boats: <strong>{{ totals.boats.persian }} / {{ totals.maxBoatsPerSide }}</strong>
                    </p>
                    <ul v-if="problems.length" class="list-disc pl-5 text-sm text-rose-700">
                        <li v-for="p in problems" :key="p">{{ p }}</li>
                    </ul>
                    <p v-else class="text-sm font-semibold text-emerald-700">Ready to start.</p>
                    <p v-if="errors.start" class="text-sm text-rose-700">{{ errors.start }}</p>
                </div>
                <button
                    type="button"
                    :disabled="busy || problems.length > 0"
                    class="rounded-lg bg-emerald-600 px-6 py-3 text-lg font-semibold text-white hover:bg-emerald-500 disabled:cursor-not-allowed disabled:opacity-40"
                    @click="start"
                >
                    Start game
                </button>
            </section>

            <p v-if="!civilizations.length" class="rounded-xl bg-white p-6 text-center text-lg text-slate-600 shadow">
                Waiting for students to join...
            </p>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <article v-for="civ in civilizations" :key="civ.id" class="rounded-xl bg-white p-5 shadow">
                    <div class="flex items-start justify-between gap-2">
                        <form v-if="drafts[civ.id] !== undefined" class="flex flex-1 gap-2" @submit.prevent="saveRename(civ)">
                            <input v-model="drafts[civ.id]" class="min-w-0 flex-1 rounded border px-2 py-1" maxlength="40" />
                            <button class="rounded bg-sky-700 px-3 text-white">Save</button>
                            <button type="button" class="rounded px-2 text-slate-500" @click="cancelRename(civ)">Cancel</button>
                        </form>
                        <h2 v-else class="text-xl font-bold">{{ civ.name }}</h2>
                        <button
                            v-if="inLobby && drafts[civ.id] === undefined"
                            type="button"
                            class="text-sm text-sky-700 underline"
                            title="Fix a typo. Using another civilization's name merges the two."
                            @click="startRename(civ)"
                        >
                            Rename
                        </button>
                    </div>

                    <div class="mt-3 flex gap-2">
                        <button
                            v-for="s in sides"
                            :key="s.value"
                            type="button"
                            :disabled="!inLobby || busy"
                            class="flex-1 rounded-md border px-3 py-1.5 font-semibold disabled:cursor-default"
                            :class="civ.side === s.value ? s.classes : 'bg-white text-slate-600'"
                            @click="setSide(civ, s.value)"
                        >
                            {{ s.label }}
                        </button>
                    </div>

                    <p class="mt-3 text-sm text-slate-500">{{ civ.students.length }} student(s)</p>
                    <ul class="mt-1 space-y-1">
                        <li v-for="(student, i) in civ.students" :key="student.id" class="flex items-center justify-between rounded bg-slate-50 px-2 py-1">
                            <span>
                                Student {{ i + 1 }}
                                <span v-if="student.typedName !== civ.name" class="text-xs text-slate-400">(typed "{{ student.typedName }}")</span>
                                <span v-if="student.boats.length" class="ml-2 font-mono font-semibold">{{ student.boats.join(' ') }}</span>
                            </span>
                            <button v-if="inLobby" type="button" class="text-sm text-rose-600" @click="removeStudent(civ, student)">Remove</button>
                        </li>
                    </ul>
                </article>
            </div>

            <details class="text-sm text-slate-500">
                <summary class="cursor-pointer">Teacher recovery link</summary>
                <p class="mt-2">Opens this teacher page in another browser. Do not show it to students.</p>
                <code class="mt-1 block break-all rounded bg-white p-2">{{ recoveryUrl }}</code>
            </details>
        </div>
    </main>
</template>
