<?php

namespace App\Games\Salamis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Games\Salamis\Enums\Facing;
use App\Games\Salamis\Command;
use App\Games\Salamis\Lobby;
use App\Games\Salamis\Placement;
use App\Games\Salamis\Presenter;
use App\Games\Salamis\Rejoin;
use App\Games\Salamis\Rules;
use App\Games\Salamis\Turns;
use App\Games\Salamis\Models\Game;
use App\Games\Salamis\Models\Player;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Student joining and the student's own screen. Each seat has a private link
 * (/play/{token}), so every browser tab can be a different student; this lets
 * one tester run several students.
 */
class StudentController extends Controller
{
    public function showJoin(Request $request): Response
    {
        return Inertia::render('Salamis/Pages/Student/Join', [
            'code' => strtoupper((string) $request->query('code', '')),
            'maxNameLength' => Rules::CIVILIZATION_NAME_MAX_LENGTH,
            'appName' => Rules::TITLE,
            'tagline' => Rules::TAGLINE,
        ]);
    }

    public function join(Request $request): RedirectResponse
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'exists:games,code'],
            'civilization_name' => ['required', 'string', 'max:'.Rules::CIVILIZATION_NAME_MAX_LENGTH, 'regex:/\S/u'],
        ], [
            'code.exists' => 'No game has that code. Check the code on the teacher\'s screen.',
        ]);

        $game = Game::where('code', $data['code'])->firstOrFail();
        [, $token] = Lobby::join($game, $data['civilization_name']);

        return redirect()->route('salamis.play.show', $token);
    }

    public function placeBoat(Request $request, string $token, int $boat): RedirectResponse
    {
        $player = Player::findByToken($token) ?? abort(404);
        $data = $request->validate([
            'row' => ['required', 'integer', 'min:0', 'max:'.(Rules::BOARD_INTERSECTIONS - 1)],
            'col' => ['required', 'integer', 'min:0', 'max:'.(Rules::BOARD_INTERSECTIONS - 1)],
            'facing' => ['required', Rule::enum(Facing::class)],
        ]);

        Placement::place(
            $player,
            $player->boats()->whereKey($boat)->firstOrFail(),
            (int) $data['row'],
            (int) $data['col'],
            Facing::from($data['facing']),
        );

        return redirect()->route('salamis.play.show', $token);
    }

    public function enterCommands(Request $request, string $token, int $boat): RedirectResponse
    {
        $player = Player::findByToken($token) ?? abort(404);
        $data = $request->validate([
            'commands' => ['present', 'array', 'size:'.Command::PER_TURN],
            'commands.*' => ['nullable', 'string', 'max:1'],
        ]);

        Turns::enter($player, $player->boats()->whereKey($boat)->firstOrFail(), $data['commands'][0], $data['commands'][1]);

        return redirect()->route('salamis.play.show', $token);
    }

    public function rejoin(Request $request): RedirectResponse
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'exists:games,code'],
            'rejoin_code' => ['required', 'string', 'max:12'],
        ], [
            'code.exists' => 'No game has that code. Check the code on the teacher\'s screen.',
        ]);

        $game = Game::where('code', $data['code'])->firstOrFail();

        return redirect()->route('salamis.play.show', Rejoin::redeem($game, $data['rejoin_code']));
    }

    public function play(string $token): Response
    {
        $player = Player::findByToken($token);

        if ($player === null) {
            return Inertia::render('Salamis/Pages/Student/SeatMissing');
        }

        Turns::resolveIfDue($player->game);
        $player->unsetRelation('game');

        return Inertia::render('Salamis/Pages/Student/Play', Presenter::student($player, $token));
    }
}
