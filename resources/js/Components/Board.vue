<script setup>
import { computed } from 'vue';

/**
 * The 17 x 17 intersection board. Row 0 is north (Persian start side) at the
 * top; row 16 is south (Greek start side). Boats sit on intersections.
 */
const props = defineProps({
    board: { type: Object, required: true }, // { size, center, startZones }
    boats: { type: Array, default: () => [] }, // [{ id, label, side, row, col, facing }]
    zone: { type: Object, default: null }, // { firstRow, lastRow } shaded and clickable
    selectedId: { type: Number, default: null },
});

const emit = defineEmits(['pick']);

const GAP = 10;
const MARGIN = 9;
const last = computed(() => props.board.size - 1);
const span = computed(() => last.value * GAP);
const view = computed(() => span.value + MARGIN * 2);
const pos = (i) => MARGIN + i * GAP;
const lines = computed(() => Array.from({ length: props.board.size }, (_, i) => i));

const rotation = { north: 0, east: 90, south: 180, west: 270 };
const colors = {
    greek: { fill: '#e0f2fe', stroke: '#075985', text: '#0c4a6e' },
    persian: { fill: '#fbbf24', stroke: '#78350f', text: '#451a03' },
};

// Boats sharing an intersection are fanned out slightly so every ID stays readable.
const placed = computed(() => {
    const groups = {};
    for (const b of props.boats) {
        if (b.row === null || b.col === null) continue;
        (groups[`${b.row},${b.col}`] ??= []).push(b);
    }
    const out = [];
    for (const group of Object.values(groups)) {
        group.forEach((b, i) => {
            const shift = (i - (group.length - 1) / 2) * 4.2;
            // Alternate labels above/below so neighbouring IDs do not overlap.
            out.push({ ...b, x: pos(b.col) + shift, y: pos(b.row), labelAbove: group.length > 1 && i % 2 === 0 });
        });
    }
    return out;
});

const zoneCells = computed(() => {
    if (!props.zone) return [];
    const cells = [];
    for (let r = props.zone.firstRow; r <= props.zone.lastRow; r++) {
        for (let c = 0; c <= last.value; c++) cells.push({ r, c });
    }
    return cells;
});
</script>

<template>
    <svg :viewBox="`0 0 ${view} ${view}`" class="h-full w-full select-none" role="img" aria-label="Game board">
        <rect :width="view" :height="view" fill="#0c4a6e" rx="3" />

        <!-- start zone -->
        <rect
            v-if="zone"
            :x="pos(0) - GAP / 2"
            :y="pos(zone.firstRow) - GAP / 2"
            :width="span + GAP"
            :height="(zone.lastRow - zone.firstRow) * GAP + GAP"
            fill="#38bdf8"
            opacity="0.18"
        />

        <!-- grid -->
        <g stroke="#7dd3fc" stroke-width="0.35" opacity="0.55">
            <line v-for="i in lines" :key="`h${i}`" :x1="pos(0)" :x2="pos(last)" :y1="pos(i)" :y2="pos(i)" />
            <line v-for="i in lines" :key="`v${i}`" :y1="pos(0)" :y2="pos(last)" :x1="pos(i)" :x2="pos(i)" />
        </g>
        <line
            :x1="pos(0)" :x2="pos(last)" :y1="pos(board.center)" :y2="pos(board.center)"
            stroke="#e0f2fe" stroke-width="0.5" stroke-dasharray="1.5 1.5" opacity="0.6"
        />

        <!-- side labels -->
        <text :x="view / 2" :y="MARGIN * 0.62" text-anchor="middle" font-size="3.6" fill="#fde68a" font-weight="700">PERSIAN (NORTH)</text>
        <text :x="view / 2" :y="view - MARGIN * 0.3" text-anchor="middle" font-size="3.6" fill="#e0f2fe" font-weight="700">GREEK (SOUTH)</text>

        <!-- statue on its tiny island at the central intersection (placeholder until the art is approved) -->
        <g :transform="`translate(${pos(board.center)} ${pos(board.center)})`">
            <title>Greek statue on the tiny central island</title>
            <ellipse rx="4.2" ry="3" fill="#a16207" opacity="0.9" />
            <rect x="-0.9" y="-5.5" width="1.8" height="5" fill="#f5f5f4" />
            <circle cy="-6.4" r="1.2" fill="#f5f5f4" />
        </g>

        <!-- clickable intersections in the start zone -->
        <g v-if="zone">
            <circle
                v-for="cell in zoneCells"
                :key="`z${cell.r}-${cell.c}`"
                :cx="pos(cell.c)"
                :cy="pos(cell.r)"
                r="4.4"
                fill="transparent"
                class="cursor-pointer hover:fill-sky-300/40"
                @click="emit('pick', { row: cell.r, col: cell.c })"
            />
        </g>

        <!-- boats -->
        <g v-for="b in placed" :key="b.id" :transform="`translate(${b.x} ${b.y})`" class="pointer-events-none">
            <circle v-if="b.id === selectedId" r="4.6" fill="none" stroke="#facc15" stroke-width="0.9" />
            <path
                d="M0,-3.6 L2.6,2.6 L0,1.4 L-2.6,2.6 Z"
                :transform="`rotate(${rotation[b.facing] ?? 0})`"
                :fill="colors[b.side].fill"
                :stroke="colors[b.side].stroke"
                stroke-width="0.5"
            />
            <text
                :y="b.labelAbove ? -4.6 : 6.4"
                text-anchor="middle"
                font-size="3.1"
                font-weight="700"
                :fill="colors[b.side].fill"
                :stroke="colors[b.side].text"
                stroke-width="0.25"
                paint-order="stroke"
            >{{ b.label }}</text>
        </g>
    </svg>
</template>
