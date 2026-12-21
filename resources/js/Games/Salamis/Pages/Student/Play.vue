<script setup>
import { Head, router, usePage, usePoll } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import Board from '../../Components/Board.vue';
import Results from '../../Components/Results.vue';
import { clock, useCountdown } from '@/Shared/Composables/useCountdown.js';
import { pageTitle } from '../../meta.js';

const props = defineProps({
    game: { type: Object, required: true },
    seat: { type: Object, required: true },
    board: { type: Object, required: true },
    placeUrl: { type: String, required: true },
    lastTurn: { type: Object, default: null },
    results: { type: Object, default: null },
    boatsLeft: { type: Number, default: 0 },
});

usePoll(2000, { only: ['game', 'seat', 'lastTurn', 'results', 'boatsLeft'] });

const page = usePage();
const error = computed(() => {
    const e = page.props.errors ?? {};
    return e.placement ?? e.commands ?? e.row ?? e.facing ?? null;
});
const sideLabel = computed(() => ({ greek: 'Greek', persian: 'Persian' })[props.seat.side] ?? null);
const zone = computed(() => (props.seat.side ? props.board.startZones[props.seat.side] : null));
const placing = computed(() => props.game.status === 'placement');
const finished = computed(() => props.game.status === 'finished');
const playing = computed(() => props.game.status === 'playing' || finished.value);
const entering = computed(() => playing.value && props.game.turnPhase === 'entry');
const secondsLeft = useCountdown(() => props.game);
const timeUp = computed(() => entering.value && secondsLeft.value === 0);

// ---- Placement ----
// Laid out as a compass in a 3 x 3 grid.
const directions = [
    { value: 'north', label: 'North', arrow: '↑', cell: 'col-start-2 row-start-1' },
    { value: 'west', label: 'West', arrow: '←', cell: 'col-start-1 row-start-2' },
    { value: 'east', label: 'East', arrow: '→', cell: 'col-start-3 row-start-2' },
    { value: 'south', label: 'South', arrow: '↓', cell: 'col-start-2 row-start-3' },
];

// Facing used when a boat is first placed: toward the other side (a convenience; students can change it).
const defaultFacing = computed(() => (props.seat.side === 'greek' ? 'north' : 'south'));

const selectedId = ref(props.seat.boats.find((b) => b.row === null)?.id ?? props.seat.boats[0]?.id ?? null);
const selected = computed(() => props.seat.boats.find((b) => b.id === selectedId.value) ?? null);
const placedCount = computed(() => props.seat.boats.filter((b) => b.row !== null && b.facing).length);
const saving = ref(false);

const save = (boat, row, col, facing) => {
    saving.value = true;
    router.post(`${props.placeUrl}/${boat.id}/place`, { row, col, facing }, {
        preserveScroll: true,
        only: ['seat', 'errors'],
        onFinish: () => (saving.value = false),
        onSuccess: () => {
            // Move on to the next unplaced boat.
            const next = props.seat.boats.find((b) => b.row === null);
            if (next && boat.row === null) selectedId.value = next.id;
        },
    });
};

const pick = ({ row, col }) => {
    if (!placing.value || !selected.value || saving.value) return;
    save(selected.value, row, col, selected.value.facing ?? defaultFacing.value);
};

const turn = (facing) => {
    const b = selected.value;
    if (!b || b.row === null || saving.value) return;
    save(b, b.row, b.col, facing);
};

// ---- Turn entry ----
const commandChoices = [
    { value: 'f', label: 'Forward', icon: '↑' },
    { value: 'l', label: 'Left', icon: '↺' },
    { value: 'r', label: 'Right', icon: '↻' },
    { value: '0', label: 'Stay', icon: '0' },
];

// Taps show at once; the 2-second refresh does not undo a choice that is still saving.
const drafts = reactive({});
const commandsFor = (boat) => drafts[boat.id] ?? boat.commands ?? [null, null];

const choose = (boat, slot, value) => {
    if (!entering.value || timeUp.value || boat.fate) return;
    const next = [...commandsFor(boat)];
    next[slot] = next[slot] === value ? null : value; // tap again to clear
    drafts[boat.id] = next;
    router.post(`${props.placeUrl}/${boat.id}/commands`, { commands: next }, {
        preserveScroll: true,
        only: ['seat', 'game', 'errors'],
        onFinish: () => {
            if (JSON.stringify(drafts[boat.id]) === JSON.stringify(next)) delete drafts[boat.id];
        },
    });
};

const readyCount = computed(() => props.seat.boats.filter((b) => commandsFor(b).every((c) => c !== null)).length);

// What happened to this student's boats in the last turn, in plain words.
const eventText = (e) => ({
    explosion: `💥 ${e.label} crashed and exploded!`,
    kill: `${e.killerLabel} sank ${e.victimLabel}.`,
    flip_kill: `🪙 Coin flip: ${e.killerLabel} won and sank ${e.victimLabel}.`,
    flip_no_effect: `🪙 Coin flip: ${e.killerLabel} won against ${e.victimLabel}, but ${e.victimLabel} was already sunk.`,
})[e.type] ?? '';
const facingWord = { north: 'north', east: 'east', south: 'south', west: 'west' };
</script>

<template>
    <Head :title="pageTitle(seat.civilization)" />
    <main class="min-h-screen bg-sky-950 p-4 text-sky-50 sm:p-6">
        <div class="mx-auto max-w-5xl space-y-4">
            <header class="flex flex-wrap items-baseline justify-between gap-2 rounded-xl bg-sky-900 px-5 py-4">
                <div>
                    <h1 class="text-2xl font-bold">{{ seat.civilization }}</h1>
                    <p :class="seat.side === 'persian' ? 'text-amber-300' : 'text-sky-300'">
                        {{ sideLabel ? `${sideLabel} side` : 'Waiting for the teacher to choose your side' }}
                        <span v-if="seat.boats.length" class="ml-2 font-mono font-semibold text-sky-50">{{ seat.boats.map((b) => b.label).join(' ') }}</span>
                    </p>
                </div>
                <div class="text-right">
                    <p v-if="playing" class="text-2xl font-bold">Score: {{ seat.score }}</p>
                    <p class="text-sm text-sky-400">Game {{ game.code }} · keep this page open</p>
                </div>
            </header>

            <Results v-if="finished && results" :results="results" :highlight="seat.civilization" />

            <p v-if="game.lastTurnDeclared && playing && !finished" class="rounded-xl bg-rose-700 px-5 py-3 text-center text-xl font-bold">
                Last turn! The teacher has announced this is the final turn.
            </p>

            <section v-if="game.status === 'lobby'" class="rounded-xl bg-sky-900 p-6 text-lg">
                You're in! Wait for your teacher to start the game.
            </section>

            <div v-else class="grid gap-4 lg:grid-cols-[1fr_20rem]">
                <div class="aspect-square w-full rounded-xl bg-sky-900 p-2">
                    <Board
                        :board="board"
                        :boats="seat.boats"
                        :zone="placing ? zone : null"
                        :selected-id="placing ? selectedId : null"
                        :last-turn="lastTurn"
                        @pick="pick"
                    />
                </div>

                <!-- Placement -->
                <aside v-if="placing" class="space-y-4">
                    <section class="rounded-xl bg-sky-900 p-4">
                        <h2 class="font-semibold">Place your boats ({{ placedCount }} / {{ seat.boats.length }})</h2>
                        <p class="mt-1 text-sm text-sky-300">
                            Choose a boat, then tap a spot in the shaded rows. You can move boats until the teacher starts the first turn.
                        </p>
                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <button
                                v-for="b in seat.boats"
                                :key="b.id"
                                type="button"
                                class="rounded-lg px-3 py-2 text-left font-mono text-xl font-bold"
                                :class="b.id === selectedId ? 'bg-yellow-400 text-sky-950' : 'bg-sky-950'"
                                @click="selectedId = b.id"
                            >
                                {{ b.label }}
                                <span class="block font-sans text-xs font-normal">{{ b.row === null ? 'not placed' : `facing ${b.facing}` }}</span>
                            </button>
                        </div>
                    </section>

                    <section v-if="selected" class="rounded-xl bg-sky-900 p-4">
                        <h2 class="font-semibold">{{ selected.label }} faces</h2>
                        <div class="mt-2 grid grid-cols-3 grid-rows-3 gap-2 text-lg">
                            <button
                                v-for="d in directions"
                                :key="d.value"
                                type="button"
                                :disabled="selected.row === null || saving"
                                class="rounded-lg px-1 py-2 font-semibold disabled:opacity-30"
                                :class="[d.cell, selected.facing === d.value ? 'bg-yellow-400 text-sky-950' : 'bg-sky-950']"
                                :title="d.label"
                                @click="turn(d.value)"
                            >
                                {{ d.arrow }}<span class="block text-xs">{{ d.label }}</span>
                            </button>
                        </div>
                        <p v-if="selected.row === null" class="mt-2 text-sm text-sky-300">Place the boat first.</p>
                    </section>

                    <p v-if="placedCount === seat.boats.length" class="rounded-xl bg-emerald-800 p-3">
                        All your boats are placed. Wait for the teacher to begin turn 1.
                    </p>
                </aside>

                <!-- Turns -->
                <aside v-else-if="playing" class="space-y-4">
                    <p v-if="boatsLeft === 0" class="rounded-xl bg-slate-700 p-4">
                        All your boats are gone. Help your teammates plan their moves!
                    </p>

                    <section class="flex items-center justify-between rounded-xl bg-sky-900 p-4">
                        <h2 class="text-xl font-bold">Turn {{ game.turnNumber }}{{ finished ? ' (final)' : '' }}</h2>
                        <p v-if="entering" class="font-mono text-4xl font-bold" :class="secondsLeft <= 10 ? 'text-rose-300' : ''">
                            {{ clock(secondsLeft ?? 0) }}
                        </p>
                    </section>

                    <template v-if="entering">
                        <p class="text-sm text-sky-300">
                            Choose two commands for each boat. They happen in order. Anything left blank becomes "Stay".
                            <span class="font-semibold text-sky-50">{{ readyCount }} / {{ seat.boats.length }} ready</span>
                        </p>
                        <p v-if="timeUp" class="rounded-lg bg-rose-900/70 p-3 font-semibold">Time's up! Moving boats...</p>

                        <section v-for="b in seat.boats" :key="b.id" class="rounded-xl bg-sky-900 p-3">
                            <p class="flex items-baseline justify-between">
                                <span class="font-mono text-xl font-bold">{{ b.label }}</span>
                                <span class="text-sm text-sky-300">facing {{ facingWord[b.facing] }}</span>
                            </p>
                            <div class="mt-2 space-y-2">
                                <div v-for="slot in [0, 1]" :key="slot" class="flex items-center gap-1">
                                    <span class="w-5 text-sm text-sky-400">{{ slot + 1 }}</span>
                                    <button
                                        v-for="c in commandChoices"
                                        :key="c.value"
                                        type="button"
                                        :disabled="timeUp"
                                        class="flex-1 rounded-md px-1 py-2 text-center font-semibold disabled:opacity-40"
                                        :class="commandsFor(b)[slot] === c.value ? 'bg-yellow-400 text-sky-950' : 'bg-sky-950'"
                                        @click="choose(b, slot, c.value)"
                                    >
                                        {{ c.icon }}<span class="block text-[0.65rem] leading-tight">{{ c.label }}</span>
                                    </button>
                                </div>
                            </div>
                        </section>
                    </template>

                    <section v-else class="space-y-2 rounded-xl bg-sky-900 p-4">
                        <p class="font-semibold">Turn {{ game.turnNumber }} is done.</p>
                        <ul v-if="lastTurn?.events?.length" class="space-y-1">
                            <li v-for="(e, i) in lastTurn.events" :key="i" class="rounded bg-sky-950 px-3 py-2">{{ eventText(e) }}</li>
                        </ul>
                        <p v-else class="text-sky-300">No hits on your boats this turn.</p>
                        <p class="text-xs text-sky-400">
                            Blue ring: made a kill. Red: sunk.
                            {{ lastTurn?.firstSide === 'greek' ? 'Greek boats moved first, then Persian.' : 'Persian boats moved first, then Greek.' }}
                        </p>
                        <p v-if="!finished" class="text-sm text-sky-300">Wait for the teacher to begin the next turn.</p>
                    </section>
                </aside>
            </div>

            <p v-if="error" class="rounded-lg bg-rose-900/60 p-3 text-sm">{{ error }}</p>
        </div>
    </main>
</template>
