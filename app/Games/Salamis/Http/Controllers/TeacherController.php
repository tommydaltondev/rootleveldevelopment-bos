<?php

namespace App\Games\Salamis\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Games\Salamis\Enums\Side;
use App\Games\Salamis\Lobby;
use App\Games\Salamis\Presenter;
use App\Games\Salamis\Rejoin;
use App\Games\Salamis\Rules;
use App\Games\Salamis\Turns;
use App\Games\Salamis\Models\Civilization;
use App\Games\Salamis\Models\Game;
use App\Games\Salamis\Models\Player;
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

            return redirect()->route('salamis.teacher.show', $game);
        }

        $token = $this->authorizeTeacher($request, $game);
        Turns::resolveIfDue($game);
        $game->refresh();

        return Inertia::render('Salamis/Pages/Teacher/Game', [
            ...Presenter::teacher($game),
            'joinUrl' => route('salamis.join.show'),
            'recoveryUrl' => route('salamis.teacher.show', $game).'?key='.$token,
            // Shown once, right after the teacher asks for it.
            'rejoin' => $request->session()->get('rejoin'),
        ]);
    }

    public function renameCivilization(Request $request, Game $game, Civilization $civilization): RedirectResponse
    {
        $this->authorizeTeacher($request, $game);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:'.Rules::CIVILIZATION_NAME_MAX_LENGTH, 'regex:/\S/u'],
        ]);

        Lobby::renameCivilization($civilization, $data['name']);

        return redirect()->route('salamis.teacher.show', $game);
    }

    public function assignSide(Request $request, Game $game, Civilization $civilization): RedirectResponse
    {
        $this->authorizeTeacher($request, $game);
        $data = $request->validate([
            'side' => ['nullable', Rule::enum(Side::class)],
        ]);

        Lobby::assignSide($civilization, isset($data['side']) ? Side::from($data['side']) : null);

        return redirect()->route('salamis.teacher.show', $game);
    }

    public function removePlayer(Request $request, Game $game, Player $player): RedirectResponse
    {
        $this->authorizeTeacher($request, $game);
        Lobby::removePlayer($player);

        return redirect()->route('salamis.teacher.show', $game);
    }

    public function start(Request $request, Game $game): RedirectResponse
    {
        $this->authorizeTeacher($request, $game);
        Lobby::start($game);

        return redirect()->route('salamis.teacher.show', $game);
    }

    public function beginTurn(Request $request, Game $game): RedirectResponse
    {
        $this->authorizeTeacher($request, $game);
        // The teacher may keep the turn length or type a new one before each turn (Jason).
        $data = $request->validate([
            'turn_seconds' => ['nullable', 'integer', 'min:'.Rules::MIN_TURN_SECONDS, 'max:'.Rules::MAX_TURN_SECONDS],
        ]);
        Turns::begin($game, isset($data['turn_seconds']) ? (int) $data['turn_seconds'] : null);

        return redirect()->route('salamis.teacher.show', $game);
    }

    public function endTurn(Request $request, Game $game): RedirectResponse
    {
        $this->authorizeTeacher($request, $game);
        Turns::endEarly($game);

        return redirect()->route('salamis.teacher.show', $game);
    }

    public function declareLastTurn(Request $request, Game $game): RedirectResponse
    {
        $this->authorizeTeacher($request, $game);
        $data = $request->validate(['declared' => ['required', 'boolean']]);
        Turns::declareLastTurn($game, (bool) $data['declared']);

        return redirect()->route('salamis.teacher.show', $game);
    }

    /** A short single-use code for a student who lost their page. */
    public function issueRejoin(Request $request, Game $game, Player $player): RedirectResponse
    {
        $this->authorizeTeacher($request, $game);
        $code = Rejoin::issue($player);

        return redirect()->route('salamis.teacher.show', $game)->with('rejoin', [
            'playerId' => $player->id,
            'boats' => $player->boats->map->label()->implode(' '),
            'civilization' => $player->civilization->name,
            'code' => $code,
            'minutes' => Rejoin::VALID_MINUTES,
        ]);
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
