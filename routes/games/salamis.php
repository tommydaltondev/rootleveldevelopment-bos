<?php

// The Battle of Salamis. Loaded by routes/web.php under the prefix /salamis
// with route names prefixed "salamis." (see config/games.php).

use App\Games\Salamis\Http\Controllers\GameController;
use App\Games\Salamis\Http\Controllers\StudentController;
use App\Games\Salamis\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

Route::get('/', [GameController::class, 'home'])->name('home');

// Teacher
Route::post('/games', [GameController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('games.store');

Route::scopeBindings()->prefix('/games/{game}/teacher')->name('teacher.')->group(function () {
    Route::get('/', [TeacherController::class, 'show'])->name('show');
    Route::post('/civilizations/{civilization}/name', [TeacherController::class, 'renameCivilization'])->name('civilizations.rename');
    Route::post('/civilizations/{civilization}/side', [TeacherController::class, 'assignSide'])->name('civilizations.side');
    Route::delete('/players/{player}', [TeacherController::class, 'removePlayer'])->name('players.remove');
    Route::post('/start', [TeacherController::class, 'start'])->name('start');
    Route::post('/players/{player}/rejoin', [TeacherController::class, 'issueRejoin'])->name('players.rejoin');
    Route::post('/turns', [TeacherController::class, 'beginTurn'])->name('turns.begin');
    Route::post('/turns/end', [TeacherController::class, 'endTurn'])->name('turns.end');
    Route::post('/last-turn', [TeacherController::class, 'declareLastTurn'])->name('turns.last');
});

// Students
Route::get('/join', [StudentController::class, 'showJoin'])->name('join.show');
// A whole class usually shares one school IP address, so this limit must allow 36+ joins a minute.
Route::post('/join', [StudentController::class, 'join'])
    ->middleware('throttle:200,1')
    ->name('join.store');
// Lost page: a single-use code from the teacher. Throttled per IP to stop guessing.
Route::post('/rejoin', [StudentController::class, 'rejoin'])
    ->middleware('throttle:30,1')
    ->name('rejoin');
Route::get('/play/{token}', [StudentController::class, 'play'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->name('play.show');
Route::post('/play/{token}/boats/{boat}/place', [StudentController::class, 'placeBoat'])
    ->where(['token' => '[A-Za-z0-9]{40}', 'boat' => '[0-9]+'])
    ->name('play.boats.place');
Route::post('/play/{token}/boats/{boat}/commands', [StudentController::class, 'enterCommands'])
    ->where(['token' => '[A-Za-z0-9]{40}', 'boat' => '[0-9]+'])
    ->name('play.boats.commands');
