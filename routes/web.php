<?php

use App\Http\Controllers\MenuController;
use App\Http\Controllers\MovedToSalamisController;
use Illuminate\Support\Facades\Route;

// The game menu.
Route::get('/', MenuController::class)->name('home');

// Each game in config/games.php gets its routes from routes/games/{slug}.php,
// under the URL prefix /{slug} with route names prefixed "{slug}.".
foreach (array_keys(config('games.games', [])) as $slug) {
    $file = base_path("routes/games/{$slug}.php");
    if (is_file($file)) {
        Route::prefix($slug)->name("{$slug}.")->group($file);
    }
}

// Addresses from before the menu (2026-12-20) that teachers and students may
// still have open or bookmarked. They now live under /salamis.
Route::get('/join', MovedToSalamisController::class);
Route::get('/play/{token}', MovedToSalamisController::class)->where('token', '[A-Za-z0-9]{40}');
Route::get('/games/{code}/teacher', MovedToSalamisController::class)->where('code', '[A-Za-z0-9]{1,12}');
