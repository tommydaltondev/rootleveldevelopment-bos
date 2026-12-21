<script setup>
import { Head } from '@inertiajs/vue3';

// The guide's text is resources/content/guide.md, turned into HTML on the server.
defineProps({
    siteName: { type: String, required: true },
    html: { type: String, required: true },
    updated: { type: String, default: '' },
});
</script>

<template>
    <Head :title="`Guide - ${siteName}`" />
    <main class="min-h-screen bg-sky-950 px-6 py-10 text-sky-50">
        <div class="mx-auto max-w-3xl">
            <a href="/" class="text-sm text-sky-300 hover:text-sky-100">&larr; All games</a>
            <article class="guide mt-4 rounded-xl bg-white p-6 text-slate-800 sm:p-10" v-html="html" />
            <p v-if="updated" class="mt-4 text-center text-sm text-sky-300">Last updated {{ updated }}</p>
        </div>
    </main>
</template>

<style scoped>
.guide :deep(h1) { font-size: 2rem; font-weight: 700; line-height: 1.2; margin-bottom: 1rem; }
.guide :deep(h2) { font-size: 1.5rem; font-weight: 700; margin: 2.5rem 0 0.75rem; padding-top: 1.5rem; border-top: 1px solid #e2e8f0; }
.guide :deep(h3) { font-size: 1.15rem; font-weight: 700; margin: 1.5rem 0 0.5rem; }
.guide :deep(p) { margin: 0.75rem 0; line-height: 1.65; }
.guide :deep(ul), .guide :deep(ol) { margin: 0.75rem 0 0.75rem 1.5rem; line-height: 1.65; }
.guide :deep(ul) { list-style: disc; }
.guide :deep(ol) { list-style: decimal; }
.guide :deep(li) { margin: 0.3rem 0; }
.guide :deep(a) { color: #0369a1; text-decoration: underline; }
.guide :deep(strong) { font-weight: 700; }
.guide :deep(code) { background: #f1f5f9; border-radius: 4px; padding: 0.1rem 0.35rem; font-size: 0.95em; }
.guide :deep(pre) { background: #0f172a; color: #e2e8f0; border-radius: 8px; padding: 0.9rem 1.1rem; margin: 0.75rem 0; overflow-x: auto; }
.guide :deep(pre code) { background: none; padding: 0; color: inherit; font-size: 1rem; }
.guide :deep(blockquote) { border-left: 4px solid #f59e0b; background: #fffbeb; padding: 0.5rem 1rem; margin: 1rem 0; }
.guide :deep(table) { border-collapse: collapse; margin: 1rem 0; width: 100%; }
.guide :deep(th), .guide :deep(td) { border: 1px solid #cbd5e1; padding: 0.4rem 0.6rem; text-align: left; vertical-align: top; }
.guide :deep(th) { background: #f1f5f9; }
.guide :deep(hr) { margin: 2rem 0; border-color: #e2e8f0; }
</style>
