<?php

// Only the "pages" section is set here; every other Inertia setting keeps the
// package default (Laravel merges top-level keys).
//
// Page names: "Menu" is resources/js/Pages/Menu.vue; a game's pages are named
// "{Game}/Pages/..." and live in resources/js/Games/{Game}/Pages/.
// resources/js/app.js resolves names the same way.

return [

    'pages' => [

        'ensure_pages_exist' => false,

        'paths' => [
            resource_path('js/Pages'),
            resource_path('js/Games'),
        ],

        'extensions' => ['js', 'jsx', 'svelte', 'ts', 'tsx', 'vue'],

    ],

];
