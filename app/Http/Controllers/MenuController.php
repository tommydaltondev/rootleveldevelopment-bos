<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/** The home page: a card for every visible game in config/games.php. */
class MenuController extends Controller
{
    public function __invoke(): Response
    {
        $games = collect(config('games.games', []))
            ->filter(fn (array $game) => $game['visible'] ?? false)
            ->map(fn (array $game, string $slug) => [
                'slug' => $slug,
                'title' => $game['title'],
                'tagline' => $game['tagline'] ?? null,
                'description' => $game['description'] ?? null,
                'players' => $game['players'] ?? null,
                'url' => url($slug),
            ])
            ->values();

        return Inertia::render('Menu', [
            'siteName' => config('games.site_name'),
            'games' => $games,
        ]);
    }
}
