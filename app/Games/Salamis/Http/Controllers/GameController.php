<?php

namespace App\Games\Salamis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Games\Salamis\Enums\GameMode;
use App\Games\Salamis\Lobby;
use App\Games\Salamis\Rules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GameController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('Salamis/Pages/Home', [
            'appName' => Rules::TITLE,
            'tagline' => Rules::TAGLINE,
            'defaults' => [
                'mode' => GameMode::Classroom->value,
                'turnSeconds' => Rules::DEFAULT_TURN_SECONDS,
                'boatsPerPlayer' => Rules::DEFAULT_BOATS_PER_PLAYER,
            ],
            'limits' => [
                'minTurnSeconds' => Rules::MIN_TURN_SECONDS,
                'maxTurnSeconds' => Rules::MAX_TURN_SECONDS,
                'minBoatsPerPlayer' => Rules::MIN_BOATS_PER_PLAYER,
                'maxBoatsPerPlayer' => Rules::MAX_BOATS_PER_PLAYER,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::enum(GameMode::class)],
            'turn_seconds' => ['required', 'integer', 'min:'.Rules::MIN_TURN_SECONDS, 'max:'.Rules::MAX_TURN_SECONDS],
            'boats_per_player' => ['required', 'integer', 'min:'.Rules::MIN_BOATS_PER_PLAYER, 'max:'.Rules::MAX_BOATS_PER_PLAYER],
        ]);

        [$game, $token] = Lobby::create(
            GameMode::from($data['mode']),
            (int) $data['turn_seconds'],
            (int) $data['boats_per_player'],
        );

        TeacherController::rememberTeacher($request, $game, $token);

        return redirect()->route('salamis.teacher.show', $game);
    }
}
