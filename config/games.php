<?php

/*
|--------------------------------------------------------------------------
| Game registry
|--------------------------------------------------------------------------
|
| Every game on this site, in menu order. The home page menu is built from
| this list, and each game's routes are loaded from routes/games/{slug}.php
| under the URL prefix /{slug} with route names prefixed "{slug}.".
|
| visible: false keeps a game off the menu while it is being built. Its
| pages still work at /{slug} for testing.
|
| A new game starts with game-shell/project-management/scripts/new-game.ps1,
| which adds a hidden entry here and a "coming soon" page at /{slug}.
| Conventions as the game is built:
|   PHP code      app/Games/{Name}/            namespace App\Games\{Name}
|   Vue pages     resources/js/Games/{Name}/Pages/   Inertia name "{Name}/Pages/..."
|   Routes        routes/games/{slug}.php
|   Tests         tests/Feature/{Name}/, tests/Unit/{Name}/
|   DB tables     prefixed "{slug}_" (The Battle of Salamis predates this
|                 rule and keeps its unprefixed tables: games, boats, ...)
|   Shared Vue    resources/js/Shared/ (InfoTip, useCountdown, ...)
|
*/

return [

    // Shown in browser tabs and at the top of the menu.
    'site_name' => 'Classroom Games',

    // Browser sign-in box for the menu (/) and the guide (/guide). Set only in the
    // server's .env, never in code. Unset: open locally, closed in production.
    'menu_auth' => [
        'user' => env('MENU_AUTH_USER'),
        'password' => env('MENU_AUTH_PASSWORD'),
    ],

    'games' => [

        'salamis' => [
            'title' => App\Games\Salamis\Rules::TITLE,
            'tagline' => App\Games\Salamis\Rules::TAGLINE,
            'description' => 'Greek and Persian fleets clash around the statue. The teacher runs the board on the projector; students steer their boats from Chromebooks.',
            'players' => '12 to 36 students',
            'visible' => true,
        ],

        // new-game.ps1 adds new games above this line.

    ],

];
