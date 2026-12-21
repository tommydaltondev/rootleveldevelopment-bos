<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    appName: { type: String, required: true },
});
</script>

<template>
    <Head title="Welcome" />
    <main class="flex min-h-screen flex-col items-center justify-center gap-4 bg-sky-950 p-8 text-center text-sky-50">
        <h1 class="text-4xl font-bold tracking-tight sm:text-6xl">{{ appName }}</h1>
        <p class="max-w-xl text-lg text-sky-200">
            A classroom strategy game. Teacher and student screens are coming soon.
        </p>
    </main>
</template>
