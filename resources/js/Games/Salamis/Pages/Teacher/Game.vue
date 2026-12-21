<script setup>
import { Head, router, usePage, usePoll } from '@inertiajs/vue3';
import { computed, reactive, ref, watch } from 'vue';
import Board from '../../Components/Board.vue';
import InfoTip from '@/Shared/Components/InfoTip.vue';
import Results from '../../Components/Results.vue';
import { clock, useCountdown } from '@/Shared/Composables/useCountdown.js';
import { BASE, pageTitle } from '../../meta.js';

const props = defineProps({
    game: { type: Object, required: true },
    civilizations: { type: Array, required: true },
    totals: { type: Object, required: true },
    problems: { type: Array, required: true },
    board: { type: Object, required: true },
    boats: { type: Array, required: true },
    placement: { type: Object, required: true },
    turn: { type: Object, required: true },
    lastTurn: { type: Object, default: null },
    joinUrl: { type: String, required: true },
    recoveryUrl: { type: String, required: true },
    rejoin: { type: Object, default: null },
    results: { type: Object, default: null },
});

usePoll(2000, { only: ['game', 'civilizations', 'totals', 'problems', 'boats', 'placement', 'turn', 'lastTurn', 'results'] });

const page = usePage();
const errors = computed(() => page.props.errors ?? {});
const inLobby = computed(() => props.game.status === 'lobby');
const placing = computed(() => props.game.status === 'placement');
const playing = computed(() => props.game.status === 'playing');
const finished = computed(() => props.game.status === 'finished');
const entering = computed(() => playing.value && props.game.turnPhase === 'entry');
const secondsLeft = useCountdown(() => props.game);
const base = computed(() => `${BASE}/games/${props.game.code}/teacher`);
const sides = [
    { value: 'greek', label: 'Greek', classes: 'bg-sky-500 text-white' },
    { value: 'persian', label: 'Persian', classes: 'bg-amber-500 text-sky-950' },
];

const unplacedByCiv = computed(() => {
    const out = {};
    for (const b of props.boats) if (b.row === null || !b.facing) (out[b.civilization] ??= []).push(b.label);
    return out;
});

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
const mergeInto = (civ, event) => {
    const target = props.civilizations.find((c) => String(c.id) === event.target.value);
    event.target.value = '';
    if (target && confirm(`Move ${civ.name}'s ${civ.students.length} student(s) into ${target.name}?`)) {
        send('post', `${base.value}/civilizations/${civ.id}/name`, { name: target.name });
    }
};
const setSide = (civ, side) => send('post', `${base.value}/civilizations/${civ.id}/side`, { side: civ.side === side ? null : side });
const removeStudent = (civ, student) => {
    if (confirm(`Remove this ${civ.name} student from the game?`)) send('delete', `${base.value}/players/${student.id}`);
};
const start = () => {
    if (confirm('Start the game? Students can no longer join or change civilizations.')) send('post', `${base.value}/start`);
};

// ---- Turns ----
// The teacher can keep the turn length or type a new one before each turn (Jason).
const nextSeconds = ref(props.game.turnSeconds);
watch(() => props.game.turnSeconds, (s) => (nextSeconds.value = s));
const beginTurn = () => send('post', `${base.value}/turns`, { turn_seconds: nextSeconds.value });
const endTurn = () => {
    if (confirm('End this turn now? Any command not entered becomes "Stay".')) send('post', `${base.value}/turns/end`);
};
const toggleLastTurn = () => send('post', `${base.value}/last-turn`, { declared: !props.game.lastTurnDeclared });

// ---- Rejoin codes ----
const showRejoin = ref(null);
watch(() => props.rejoin, (r) => (showRejoin.value = r), { immediate: true });
const issueRejoin = (student) => send('post', `${base.value}/players/${student.id}/rejoin`);

// ---- Scores and results ----
const scoreboard = computed(() => [...props.civilizations].sort((a, b) => b.score - a.score));
const showResults = ref(false);
// Opens once the last turn's moves have been replayed on the board.
watch(() => !!props.results, (has) => { if (has) setTimeout(() => (showResults.value = true), 3500); }, { immediate: true });
const eventText = (e) => ({
    explosion: `💥 ${e.label} exploded`,
    kill: `${e.killerLabel} sank ${e.victimLabel}`,
    flip_kill: `🪙 ${e.killerLabel} won a flip, sank ${e.victimLabel}`,
    flip_no_effect: `🪙 ${e.killerLabel} won a flip vs ${e.victimLabel} (already sunk)`,
})[e.type] ?? '';
</script>

<template>
    <Head :title="pageTitle(`Game ${game.code}`)" />

    <!-- After start: the board fills almost the whole screen; details stay small. -->
    <main v-if="!inLobby" class="flex h-screen gap-3 overflow-hidden bg-sky-950 p-3 text-sky-50">
        <div class="flex min-w-0 flex-1 items-center justify-center">
            <div class="aspect-square h-full max-w-full">
                <Board :board="board" :boats="boats" :last-turn="lastTurn" />
            </div>
        </div>

        <aside class="flex w-60 shrink-0 flex-col gap-3 overflow-y-auto text-sm">
            <div class="rounded-lg bg-sky-900 p-3">
                <p class="text-sky-300">Game</p>
                <p class="font-mono text-2xl font-bold tracking-widest">{{ game.code }}</p>
            </div>

            <p v-if="game.lastTurnDeclared" class="rounded-lg bg-rose-700 p-2 text-center font-bold">LAST TURN</p>

            <!-- Placement -->
            <div v-if="placing" class="space-y-3 rounded-lg bg-sky-900 p-3">
                <div>
                    <p class="font-semibold">Placing boats</p>
                    <p class="text-2xl font-bold">{{ placement.placed }} / {{ placement.total }}</p>
                    <ul v-if="placement.placed < placement.total" class="mt-1 space-y-1 text-sky-200">
                        <li v-for="(labels, civ) in unplacedByCiv" :key="civ">
                            <span class="font-semibold text-sky-50">{{ civ }}:</span> {{ labels.join(' ') }}
                        </li>
                    </ul>
                </div>
                <label class="flex items-center justify-between gap-2">
                    <span>Seconds for this turn</span>
                    <input v-model.number="nextSeconds" type="number" min="10" max="600" class="w-20 rounded px-2 py-1 text-right text-sky-950" />
                </label>
                <p v-if="errors.turn_seconds" class="text-xs text-rose-300">{{ errors.turn_seconds }}</p>
                <button
                    type="button"
                    :disabled="busy || !!turn.beginProblem"
                    class="w-full rounded-lg bg-emerald-500 px-3 py-3 text-lg font-bold text-sky-950 hover:bg-emerald-400 disabled:cursor-not-allowed disabled:opacity-40"
                    @click="beginTurn"
                >
                    Begin turn 1
                </button>
                <p v-if="turn.beginProblem" class="text-xs text-sky-300">{{ turn.beginProblem }}</p>
            </div>

            <!-- Turn running -->
            <div v-else-if="entering" class="space-y-3 rounded-lg bg-sky-900 p-3">
                <div class="flex items-baseline justify-between">
                    <p class="text-lg font-bold">Turn {{ game.turnNumber }}</p>
                    <p class="font-mono text-4xl font-bold" :class="secondsLeft <= 10 ? 'text-rose-300' : ''">{{ clock(secondsLeft ?? 0) }}</p>
                </div>
                <div>
                    <p>Boats with both commands: <strong>{{ turn.entered }} / {{ turn.movable }}</strong></p>
                    <ul class="mt-1 space-y-0.5 text-sky-200">
                        <li v-for="civ in civilizations" :key="civ.id" class="flex justify-between">
                            <span>{{ civ.name }}</span><span>{{ civ.entered }} / {{ civ.movable }}</span>
                        </li>
                    </ul>
                </div>
                <button
                    type="button"
                    :disabled="busy"
                    class="w-full rounded-lg bg-amber-400 px-3 py-2 font-bold text-sky-950 hover:bg-amber-300 disabled:opacity-40"
                    @click="endTurn"
                >
                    End turn now
                </button>
            </div>

            <!-- Turn done (or game over) -->
            <div v-else-if="playing || finished" class="space-y-3 rounded-lg bg-sky-900 p-3">
                <p class="text-lg font-bold">{{ finished ? 'Game over' : `Turn ${game.turnNumber} done` }}</p>
                <p class="text-sky-300">
                    {{ lastTurn?.firstSide === 'persian' ? 'Persian moved first, then Greek.' : 'Greek moved first, then Persian.' }}
                </p>
                <ul v-if="lastTurn?.events?.length" class="max-h-40 space-y-0.5 overflow-y-auto text-xs text-sky-100">
                    <li v-for="(e, i) in lastTurn.events" :key="i">{{ eventText(e) }}</li>
                </ul>
                <p v-else class="text-xs text-sky-400">No hits this turn.</p>
                <template v-if="!finished">
                    <label class="flex items-center justify-between gap-2">
                        <span>Seconds for this turn</span>
                        <input v-model.number="nextSeconds" type="number" min="10" max="600" class="w-20 rounded px-2 py-1 text-right text-sky-950" />
                    </label>
                    <p v-if="errors.turn_seconds" class="text-xs text-rose-300">{{ errors.turn_seconds }}</p>
                </template>
                <button
                    v-if="!finished"
                    type="button"
                    :disabled="busy || !!turn.beginProblem"
                    class="w-full rounded-lg bg-emerald-500 px-3 py-3 text-lg font-bold text-sky-950 hover:bg-emerald-400 disabled:opacity-40"
                    @click="beginTurn"
                >
                    Begin turn {{ game.turnNumber + 1 }}
                </button>
                <button
                    v-else
                    type="button"
                    class="w-full rounded-lg bg-amber-400 px-3 py-3 text-lg font-bold text-sky-950 hover:bg-amber-300"
                    @click="showResults = true"
                >
                    Show results
                </button>
            </div>

            <!-- Scores: the teacher sees every civilization (students see only their own) -->
            <div v-if="playing || finished" class="rounded-lg bg-sky-900 p-3">
                <p class="font-semibold">Scores</p>
                <ul class="mt-1 space-y-0.5">
                    <li v-for="civ in scoreboard" :key="civ.id" class="flex justify-between">
                        <span :class="civ.side === 'persian' ? 'text-amber-300' : 'text-sky-300'">{{ civ.name }}</span>
                        <span class="font-bold">{{ civ.score }}</span>
                    </li>
                </ul>
            </div>

            <p v-if="errors.turn" class="rounded-lg bg-rose-900/70 p-2">{{ errors.turn }}</p>

            <button
                v-if="playing"
                type="button"
                :disabled="busy"
                class="rounded-lg border border-rose-400 px-3 py-2 font-semibold text-rose-200 hover:bg-rose-900/50 disabled:opacity-40"
                @click="toggleLastTurn"
            >
                {{ game.lastTurnDeclared ? 'Cancel last-turn announcement' : 'Declare last turn' }}
            </button>

            <details class="rounded-lg bg-sky-900 p-3">
                <summary class="cursor-pointer font-semibold">
                    Students
                    <InfoTip dark label="About rejoin codes">
                        If a student closes their game page, click <strong>Rejoin code</strong> next to their boats. They go to the
                        join page, open "Lost your game page?", and type the game code and the rejoin code. They get the same boats
                        back. The code works once, for 10 minutes, and their old page link stops working.
                    </InfoTip>
                </summary>
                <div v-for="civ in civilizations" :key="civ.id" class="mt-2">
                    <p class="font-semibold" :class="civ.side === 'persian' ? 'text-amber-300' : 'text-sky-300'">{{ civ.name }}</p>
                    <ul class="space-y-1">
                        <li v-for="student in civ.students" :key="student.id" class="flex items-center justify-between gap-2">
                            <span class="font-mono">{{ student.boats.join(' ') }}</span>
                            <button
                                type="button"
                                :disabled="busy"
                                class="rounded bg-sky-950 px-2 py-0.5 text-xs hover:bg-sky-800"
                                @click="issueRejoin(student)"
                            >
                                {{ student.rejoinPending ? 'New code' : 'Rejoin code' }}
                            </button>
                        </li>
                    </ul>
                </div>
            </details>

            <div class="mt-auto text-sky-400">
                <details>
                    <summary class="cursor-pointer">
                        Teacher recovery link
                        <InfoTip dark label="About the teacher recovery link">
                            This link reopens this teacher screen in another browser or computer, for example if this browser
                            closes or you switch laptops. Anyone with the link controls the game, so keep it private: don't project
                            it, and don't share it with students.
                        </InfoTip>
                    </summary>
                    <code class="mt-1 block break-all text-xs">{{ recoveryUrl }}</code>
                </details>
            </div>
        </aside>

        <!-- Final results, shown after the last turn's moves are replayed -->
        <div v-if="showResults && results" class="fixed inset-0 z-30 flex items-center justify-center overflow-y-auto bg-sky-950/85 p-6" @click.self="showResults = false">
            <div class="w-full max-w-2xl space-y-3">
                <Results :results="results" />
                <p class="text-center">
                    <button type="button" class="rounded-lg bg-sky-700 px-6 py-2 font-semibold text-white" @click="showResults = false">Show the board</button>
                </p>
            </div>
        </div>

        <!-- Rejoin code, shown big so the student can copy it from the projector -->
        <div v-if="showRejoin" class="fixed inset-0 z-30 flex items-center justify-center bg-sky-950/80 p-6" @click.self="showRejoin = null">
            <div class="max-w-lg space-y-4 rounded-2xl bg-white p-8 text-center text-slate-900 shadow-2xl">
                <p class="text-lg">Rejoin code for <strong>{{ showRejoin.civilization }}</strong>, boats <strong class="font-mono">{{ showRejoin.boats }}</strong></p>
                <p class="font-mono text-7xl font-bold tracking-widest">{{ showRejoin.code }}</p>
                <p class="text-slate-600">
                    On the join page, open <strong>"Lost your game page?"</strong> and enter game code
                    <strong class="font-mono">{{ game.code }}</strong> and this code. It works once, for {{ showRejoin.minutes }} minutes.
                </p>
                <button type="button" class="rounded-lg bg-sky-700 px-6 py-2 font-semibold text-white" @click="showRejoin = null">Done</button>
            </div>
        </div>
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
            <p v-else-if="civilizations.length > 1" class="rounded-lg bg-sky-50 px-4 py-2 text-sm text-sky-900">
                <strong>Two groups that are really one team?</strong> Use "Merge into…" on one of them, or rename it to match the
                other. Capitals and extra spaces don't matter.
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
                            v-if="drafts[civ.id] === undefined"
                            type="button"
                            class="text-sm text-sky-700 underline"
                            title="Fix a typo. Using another civilization's name merges the two."
                            @click="startRename(civ)"
                        >
                            Rename
                        </button>
                    </div>

                    <select
                        v-if="civilizations.length > 1"
                        class="mt-2 w-full rounded border border-slate-300 px-2 py-1 text-sm text-slate-600"
                        :disabled="busy"
                        @change="mergeInto(civ, $event)"
                    >
                        <option value="">Merge into…</option>
                        <option v-for="other in civilizations.filter((c) => c.id !== civ.id)" :key="other.id" :value="other.id">
                            {{ other.name }}
                        </option>
                    </select>

                    <div class="mt-3 flex gap-2">
                        <button
                            v-for="s in sides"
                            :key="s.value"
                            type="button"
                            :disabled="busy"
                            class="flex-1 rounded-md border px-3 py-1.5 font-semibold"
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
                            </span>
                            <button type="button" class="text-sm text-rose-600" @click="removeStudent(civ, student)">Remove</button>
                        </li>
                    </ul>
                </article>
            </div>

            <details class="text-sm text-slate-500">
                <summary class="cursor-pointer">
                    Teacher recovery link
                    <InfoTip label="About the teacher recovery link">
                        This link reopens this teacher screen in another browser or computer, for example if this browser closes
                        or you switch laptops. Anyone with the link controls the game, so keep it private: don't project it, and
                        don't share it with students.
                    </InfoTip>
                </summary>
                <code class="mt-1 block break-all rounded bg-white p-2">{{ recoveryUrl }}</code>
            </details>
        </div>
    </main>
</template>
