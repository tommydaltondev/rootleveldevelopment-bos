<?php

namespace Tests\Feature\Salamis;

use App\Games\Salamis\Enums\GameStatus;
use App\Games\Salamis\Models\Boat;
use App\Games\Salamis\Models\Civilization;
use App\Games\Salamis\Models\Game;
use App\Games\Salamis\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LobbyTest extends TestCase
{
    use RefreshDatabase;

    private function createGame(array $overrides = []): Game
    {
        $this->post('/salamis/games', array_merge([
            'mode' => 'test',
            'turn_seconds' => 90,
            'boats_per_player' => 2,
        ], $overrides))->assertRedirect();

        return Game::latest('id')->firstOrFail();
    }

    /** Join as a student (seats do not use the session) and return the seat token. */
    private function joinAs(Game $game, string $civName): string
    {
        $response = $this->post('/salamis/join', [
            'code' => strtolower($game->code),
            'civilization_name' => $civName,
        ]);
        $response->assertRedirect();

        return basename(parse_url($response->headers->get('Location'), PHP_URL_PATH));
    }

    private function civ(Game $game, string $name): Civilization
    {
        return Civilization::where('game_id', $game->id)->where('name', $name)->firstOrFail();
    }

    public function test_teacher_creates_a_game_and_sees_the_lobby(): void
    {
        $game = $this->createGame(['mode' => 'classroom', 'turn_seconds' => 120, 'boats_per_player' => 3]);

        $this->assertSame(GameStatus::Lobby, $game->status);
        $this->assertSame(120, $game->turn_seconds);
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{6}$/', $game->code);

        $this->get("/salamis/games/{$game->code}/teacher")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Salamis/Pages/Teacher/Game')
                ->where('game.code', $game->code)
                ->where('game.status', 'lobby')
                ->where('game.boatsPerPlayer', 3)
                ->has('recoveryUrl')
            );
    }

    public function test_other_browsers_cannot_open_the_teacher_page(): void
    {
        $game = $this->createGame();

        $this->flushSession();
        $this->get("/salamis/games/{$game->code}/teacher")->assertForbidden();
        $this->post("/salamis/games/{$game->code}/teacher/start")->assertForbidden();
    }

    public function test_recovery_link_restores_teacher_access_and_wrong_key_is_rejected(): void
    {
        $game = $this->createGame();
        $recoveryUrl = $this->get("/salamis/games/{$game->code}/teacher")->inertiaProps('recoveryUrl');
        $key = explode('key=', $recoveryUrl)[1];

        $this->flushSession();
        $this->get("/salamis/games/{$game->code}/teacher?key=wrong")->assertForbidden();
        $this->get("/salamis/games/{$game->code}/teacher?key={$key}")->assertRedirect("/salamis/games/{$game->code}/teacher");
        $this->get("/salamis/games/{$game->code}/teacher")->assertOk();
    }

    public function test_matching_civilization_names_are_grouped(): void
    {
        $game = $this->createGame();

        $this->joinAs($game, 'Athens');
        $this->joinAs($game, '  athens ');
        $this->joinAs($game, 'ATHENS');
        $this->joinAs($game, 'Sparta');

        $this->assertSame(2, Civilization::where('game_id', $game->id)->count());
        $this->assertSame(3, $this->civ($game, 'Athens')->players()->count());
    }

    public function test_join_rejects_unknown_codes_and_blank_names(): void
    {
        $game = $this->createGame();

        $this->post('/salamis/join', ['code' => 'ZZZZZZ', 'civilization_name' => 'Athens'])->assertSessionHasErrors('code');
        $this->post('/salamis/join', ['code' => $game->code, 'civilization_name' => '   '])->assertSessionHasErrors('civilization_name');
    }

    public function test_game_is_limited_to_36_students(): void
    {
        $game = $this->createGame();
        for ($i = 1; $i <= 36; $i++) {
            $this->joinAs($game, 'Civ '.(($i % 6) + 1));
        }

        $this->post('/salamis/join', ['code' => $game->code, 'civilization_name' => 'Civ 1'])
            ->assertSessionHasErrors('civilization_name');
        $this->assertSame(36, Player::where('game_id', $game->id)->count());
    }

    public function test_renaming_to_an_existing_name_merges_civilizations(): void
    {
        $game = $this->createGame();
        $this->joinAs($game, 'Athens');
        $this->joinAs($game, 'Athnes'); // typo

        $this->post("/salamis/games/{$game->code}/teacher/civilizations/{$this->civ($game, 'Athnes')->id}/name", ['name' => 'athens'])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Civilization::where('game_id', $game->id)->count());
        $this->assertSame(2, $this->civ($game, 'Athens')->players()->count());
    }

    public function test_teacher_cannot_change_another_games_civilization(): void
    {
        $gameA = $this->createGame();
        $this->joinAs($gameA, 'Athens');
        $civA = $this->civ($gameA, 'Athens');

        $gameB = $this->createGame(); // the session now holds teacher access to both games

        $this->post("/salamis/games/{$gameB->code}/teacher/civilizations/{$civA->id}/side", ['side' => 'greek'])
            ->assertNotFound();
    }

    public function test_starting_allocates_contiguous_boat_ids_by_side(): void
    {
        $game = $this->createGame(['boats_per_player' => 2]);
        $this->joinAs($game, 'Athens');
        $this->joinAs($game, 'Athens');
        $this->joinAs($game, 'Persia');
        $this->joinAs($game, 'Persia');

        $this->post("/salamis/games/{$game->code}/teacher/civilizations/{$this->civ($game, 'Athens')->id}/side", ['side' => 'greek']);
        $this->post("/salamis/games/{$game->code}/teacher/civilizations/{$this->civ($game, 'Persia')->id}/side", ['side' => 'persian']);
        $this->post("/salamis/games/{$game->code}/teacher/start")->assertSessionHasNoErrors();

        $this->assertSame(GameStatus::Placement, $game->fresh()->status);

        $labels = fn (Civilization $civ) => $civ->players->flatMap(fn (Player $p) => $p->boats->map->label())->all();
        $this->assertSame(['G1', 'G2', 'G3', 'G4'], $labels($this->civ($game, 'Athens')->load('players.boats')));
        $this->assertSame(['P1', 'P2', 'P3', 'P4'], $labels($this->civ($game, 'Persia')->load('players.boats')));
    }

    public function test_start_is_refused_until_the_setup_is_valid(): void
    {
        $game = $this->createGame();
        $this->joinAs($game, 'Athens');
        $this->joinAs($game, 'Athens');

        $this->post("/salamis/games/{$game->code}/teacher/start")->assertSessionHasErrors('start');

        $this->assertSame(GameStatus::Lobby, $game->fresh()->status);
        $this->assertSame(0, Boat::count());
    }

    public function test_joining_is_closed_after_the_game_starts(): void
    {
        $game = $this->createGame();
        foreach (['Athens', 'Athens', 'Persia', 'Persia'] as $name) {
            $this->joinAs($game, $name);
        }
        $this->post("/salamis/games/{$game->code}/teacher/civilizations/{$this->civ($game, 'Athens')->id}/side", ['side' => 'greek']);
        $this->post("/salamis/games/{$game->code}/teacher/civilizations/{$this->civ($game, 'Persia')->id}/side", ['side' => 'persian']);
        $this->post("/salamis/games/{$game->code}/teacher/start");

        $this->post('/salamis/join', ['code' => $game->code, 'civilization_name' => 'Athens'])
            ->assertSessionHasErrors('civilization_name');
    }

    public function test_student_sees_only_their_own_seat_and_boats(): void
    {
        $game = $this->createGame();
        $athensToken = $this->joinAs($game, 'Athens');
        foreach (['Athens', 'Persia', 'Persia'] as $name) {
            $this->joinAs($game, $name);
        }
        $this->post("/salamis/games/{$game->code}/teacher/civilizations/{$this->civ($game, 'Athens')->id}/side", ['side' => 'greek']);
        $this->post("/salamis/games/{$game->code}/teacher/civilizations/{$this->civ($game, 'Persia')->id}/side", ['side' => 'persian']);
        $this->post("/salamis/games/{$game->code}/teacher/start");

        $this->get("/salamis/play/{$athensToken}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Salamis/Pages/Student/Play')
                ->where('seat.civilization', 'Athens')
                ->where('seat.side', 'greek')
                ->where('seat.boats.0.label', 'G1')
                ->where('seat.boats.1.label', 'G2')
                ->has('seat.boats', 2)
                ->missing('civilizations')
                ->missing('totals')
                ->missing('boats')
            );
    }

    public function test_removed_student_sees_seat_missing_page(): void
    {
        $game = $this->createGame();
        $token = $this->joinAs($game, 'Athens');
        $player = Player::where('game_id', $game->id)->firstOrFail();

        $this->delete("/salamis/games/{$game->code}/teacher/players/{$player->id}")->assertSessionHasNoErrors();

        $this->assertSame(0, Civilization::where('game_id', $game->id)->count());
        $this->get("/salamis/play/{$token}")->assertInertia(fn (Assert $page) => $page->component('Salamis/Pages/Student/SeatMissing'));
    }
}
