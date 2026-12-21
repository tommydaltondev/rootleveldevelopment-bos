<script setup>
import { ref } from 'vue';

/**
 * An (i) button that opens a short explanation just below it. Tap to open
 * (works on touch screens), tap again, "Got it" or Esc to close. Opens in
 * place rather than floating, so narrow sidebars never clip it.
 */
defineProps({
    label: { type: String, default: 'More information' },
    dark: { type: Boolean, default: false },
});

const open = ref(false);
</script>

<template>
    <span @keydown.esc="open = false">
        <button
            type="button"
            class="ml-1 inline-flex h-5 w-5 items-center justify-center rounded-full border align-middle font-serif text-xs font-bold italic leading-none"
            :class="dark ? 'border-sky-300 text-sky-200 hover:bg-sky-800' : 'border-slate-400 text-slate-500 hover:bg-slate-200'"
            :aria-label="label"
            :aria-expanded="open"
            @click.prevent.stop="open = !open"
        >
            i
        </button>
        <span
            v-if="open"
            role="note"
            class="mt-2 block cursor-default rounded-lg p-3 text-left text-xs font-normal leading-relaxed shadow-lg"
            :class="dark ? 'bg-white text-slate-800' : 'bg-slate-800 text-slate-50'"
            @click.prevent.stop
        >
            <slot />
            <button type="button" class="mt-2 block font-semibold underline" @click.prevent.stop="open = false">Got it</button>
        </span>
    </span>
</template>
