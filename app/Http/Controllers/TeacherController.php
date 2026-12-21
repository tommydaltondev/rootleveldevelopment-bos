<?php

namespace App\Http\Controllers;

use App\Enums\Side;
use App\Game\Lobby;
use App\Game\Presenter;
use App\Game\Rules;
use App\Models\Civilization;
use App\Models\Game;
use App\Models\Player;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Teacher screens and controls. Access is proven by a token kept in the
 * teacher's session, so the projected address bar never shows a secret.
 * The recovery link (?key=...) restores access in another browser.
 */
class TeacherController extends Controller
{
    public static function rememberTeacher(Request $request, Game $game, string $token): void
    {
        $request->session()->put(self::sessionKey($game), $token);
    }

    public function show(Request $request, Game $game): Response|RedirectResponse
    {
        if ($request->filled('key')) {
            abort_unless($game->teacherTokenMatches($request->query('key')), 403);
            self::rememberTeacher($request, $game, $request->query('key'));

            return redirect()->route('teacher.show', $game);
        }

        $token = $this->authorizeTeacher($request, $game);

        return Inertia::render('Teacher/Game', [
            ...Presenter::teacher($game),
            'joinUrl' => route('join.show'),
            'recoveryUrl' => route('teacher.show', $game).'?key='.$token,
        ]);
    }

    public function renameCivilization(Request $request, Game $game, Civilization $civilization): RedirectResponse
    {
        $this->authorizeTeacher($request, $game);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:'.Rules::CIVILIZATION_NAME_MAX_LENGTH, 'regex:/\S/u'],
        ]);

        Lobby::renameCivilization($civilization, $data['name']);

        return redirect()->route('teacher.show', $game);
    }

    public function assignSide(Request $request, Game $game, Civilization $civilization): RedirectResponse
    {
        $this->authorizeTeacher($request, $game);
        $data = $request->validate([
            'side' => ['nullable', Rule::enum(Side::class)],
        ]);

        Lobby::assignSide($civilization, isset($data['side']) ? Side::from($data['side']) : null);

        return redirect()->route('teacher.show', $game);
    }

    public function removePlayer(Request $request, Game $game, Player $player): RedirectResponse
    {
        $this->authorizeTeacher($request, $game);
        Lobby::removePlayer($player);

        return redirect()->route('teacher.show', $game);
    }

    public function start(Request $request, Game $game): RedirectResponse
    {
        $this->authorizeTeacher($request, $game);
        Lobby::start($game);

        return redirect()->route('teacher.show', $game);
    }

    /** @return string the teacher's raw token */
    private function authorizeTeacher(Request $request, Game $game): string
    {
        $token = $request->session()->get(self::sessionKey($game));
        abort_unless($game->teacherTokenMatches($token), 403, 'Only the teacher who created this game can open this page.');

        return $token;
    }

    private static function sessionKey(Game $game): string
    {
        return "teacher_games.{$game->id}";
    }
}
