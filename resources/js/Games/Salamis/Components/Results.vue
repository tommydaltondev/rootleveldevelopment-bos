<script setup>
/** Final scores, shown to everyone when the game ends (Jason). */
defineProps({
    results: { type: Object, required: true },
    highlight: { type: String, default: null }, // the viewer's civilization
});

const sideName = { greek: 'Greek', persian: 'Persian' };
</script>

<template>
    <section class="space-y-4 rounded-2xl bg-white p-6 text-slate-900 shadow-2xl">
        <div class="text-center">
            <p class="text-sm font-semibold uppercase tracking-widest text-slate-500">
                {{ results.endReason === 'wiped_out' ? 'One side has no boats left' : 'The last turn is over' }}
            </p>
            <h2 class="text-3xl font-black sm:text-4xl">
                {{ results.winners.length > 1 ? 'Tie!' : 'Winner' }}: {{ results.winners.join(' and ') }}
            </h2>
        </div>

        <p class="rounded-lg bg-amber-50 p-3 text-center">
            <strong>The statue:</strong>
            Greek {{ results.statue?.greek ?? 0 }}, Persian {{ results.statue?.persian ?? 0 }} boats beside it.
            <span v-if="results.statueWinner === 'tie'">A tie: no statue points.</span>
            <span v-else>Every {{ sideName[results.statueWinner] }} civilization gets 3 points.</span>
        </p>

        <table class="w-full text-left">
            <thead class="text-sm text-slate-500">
                <tr>
                    <th class="py-1">Civilization</th>
                    <th class="py-1 text-right">Boats sunk</th>
                    <th class="py-1 text-right">Statue</th>
                    <th class="py-1 text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="civ in results.civilizations"
                    :key="civ.name"
                    class="border-t"
                    :class="[civ.name === highlight ? 'bg-sky-50 font-semibold' : '', results.winners.includes(civ.name) ? 'text-emerald-700' : '']"
                >
                    <td class="py-2">
                        <span class="mr-2 inline-block h-3 w-3 rounded-full" :class="civ.side === 'persian' ? 'bg-amber-400' : 'bg-sky-400'" />
                        {{ civ.name }}
                        <span class="text-xs text-slate-400">{{ sideName[civ.side] }} · {{ civ.boatsLeft }} afloat</span>
                    </td>
                    <td class="py-2 text-right">{{ civ.kills }}</td>
                    <td class="py-2 text-right">{{ civ.statue }}</td>
                    <td class="py-2 text-right text-xl font-bold">{{ civ.total }}</td>
                </tr>
            </tbody>
        </table>
    </section>
</template>
