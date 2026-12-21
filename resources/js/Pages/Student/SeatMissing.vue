<script setup>
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Seat not found" />
    <main class="flex min-h-screen items-center justify-center bg-sky-950 p-6 text-center text-sky-50">
        <div class="max-w-md space-y-4">
            <h1 class="text-3xl font-bold">This seat is not in a game</h1>
            <p class="text-sky-200">Your teacher may have removed it, or the link is wrong.</p>
            <Link href="/join" class="inline-block rounded-lg bg-amber-400 px-5 py-3 text-lg font-semibold text-sky-950 hover:bg-amber-300">
                Join again
            </Link>
        </div>
    </main>
</template>
