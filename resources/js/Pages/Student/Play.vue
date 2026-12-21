<script setup>
import { Head, router, usePage, usePoll } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Board from '../../Components/Board.vue';

const props = defineProps({
    game: { type: Object, required: true },
    seat: { type: Object, required: true },
    board: { type: Object, required: true },
    placeUrl: { type: String, required: true },
});

usePoll(2000, { only: ['game', 'seat'] });

const page = usePage();
const error = computed(() => page.props.errors?.placement ?? page.props.errors?.row ?? page.props.errors?.facing ?? null);
const sideLabel = computed(() => ({ greek: 'Greek', persian: 'Persian' })[props.seat.side] ?? null);
const zone = computed(() => (props.seat.side ? props.board.startZones[props.seat.side] : null));
const placing = computed(() => props.game.status === 'placement');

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
    if (!selected.value || saving.value) return;
    save(selected.value, row, col, selected.value.facing ?? defaultFacing.value);
};

const turn = (facing) => {
    const b = selected.value;
    if (!b || b.row === null || saving.value) return;
    save(b, b.row, b.col, facing);
};
</script>

<template>
    <Head :title="seat.civilization" />
    <main class="min-h-screen bg-sky-950 p-4 text-sky-50 sm:p-6">
        <div class="mx-auto max-w-5xl space-y-4">
            <header class="flex flex-wrap items-baseline justify-between gap-2 rounded-xl bg-sky-900 px-5 py-4">
                <div>
                    <h1 class="text-2xl font-bold">{{ seat.civilization }}</h1>
                    <p :class="seat.side === 'greek' ? 'text-sky-300' : seat.side === 'persian' ? 'text-amber-300' : 'text-sky-300'">
                        {{ sideLabel ? `${sideLabel} side` : 'Waiting for the teacher to choose your side' }}
                    </p>
                </div>
                <p class="text-sm text-sky-400">Game {{ game.code }} · keep this page open</p>
            </header>

            <section v-if="game.status === 'lobby'" class="rounded-xl bg-sky-900 p-6 text-lg">
                You're in! Wait for your teacher to start the game.
            </section>

            <div v-else-if="placing" class="grid gap-4 lg:grid-cols-[1fr_18rem]">
                <div class="aspect-square w-full rounded-xl bg-sky-900 p-2">
                    <Board :board="board" :boats="seat.boats" :zone="zone" :selected-id="selectedId" @pick="pick" />
                </div>

                <aside class="space-y-4">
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

                    <p v-if="error" class="rounded-lg bg-rose-900/60 p-3 text-sm">{{ error }}</p>
                </aside>
            </div>
        </div>
    </main>
</template>
