<?php

namespace Tests\Feature\Salamis;

use App\Games\Salamis\Enums\Facing;
use App\Games\Salamis\Enums\GameMode;
use App\Games\Salamis\Enums\Side;
use App\Games\Salamis\Lobby;
use App\Games\Salamis\Models\Boat;
use App\Games\Salamis\Models\Civilization;
use App\Games\Salamis\Models\Game;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PlacementTest extends TestCase
{
    use RefreshDatabase;

    private Game $game;

    /** @var array<string, string> civilization name => list of seat tokens */
    private array $tokens = [];

    protected function setUp(): void
    {
        parent::setUp();

        [$this->game] = Lobby::create(GameMode::Test, 90, 2);
        foreach (['Athens', 'Athens', 'Persia', 'Persia'] as $name) {
            [, $token] = Lobby::join($this->game, $name);
            $this->tokens[$name][] = $token;
        }
        Lobby::assignSide(Civilization::where('name', 'Athens')->firstOrFail(), Side::Greek);
        Lobby::assignSide(Civilization::where('name', 'Persia')->firstOrFail(), Side::Persian);
        Lobby::start($this->game);
    }

    private function boat(string $label): Boat
    {
        return Boat::where('game_id', $this->game->id)
            ->where('side', $label[0] === 'G' ? 'greek' : 'persian')
            ->where('number', (int) substr($label, 1))
            ->firstOrFail();
    }

    private function place(string $token, Boat $boat, int $row, int $col, string $facing = 'north')
    {
        return $this->post("/salamis/play/{$token}/boats/{$boat->id}/place", compact('row', 'col', 'facing'));
    }

    public function test_student_places_a_boat_in_their_start_zone(): void
    {
        $this->place($this->tokens['Athens'][0], $this->boat('G1'), 14, 3, 'east')
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $g1 = $this->boat('G1');
        $this->assertSame([14, 3, Facing::East], [$g1->row, $g1->col, $g1->facing]);
    }

    public function test_boats_must_start_at_least_four_from_the_center_line_on_their_own_side(): void
    {
        $athens = $this->tokens['Athens'][0];

        $this->place($athens, $this->boat('G1'), 11, 3)->assertSessionHasErrors('placement'); // too close to center
        $this->place($athens, $this->boat('G1'), 2, 3)->assertSessionHasErrors('placement');  // Persian side
        $this->place($this->tokens['Persia'][0], $this->boat('P1'), 5, 3)->assertSessionHasErrors('placement');

        $this->assertNull($this->boat('G1')->row);
    }

    public function test_coordinates_and_facing_are_validated(): void
    {
        $athens = $this->tokens['Athens'][0];

        $this->place($athens, $this->boat('G1'), 17, 3)->assertSessionHasErrors('row');
        $this->place($athens, $this->boat('G1'), 14, 3, 'up')->assertSessionHasErrors('facing');
    }

    public function test_boats_may_share_a_starting_intersection(): void
    {
        $this->place($this->tokens['Athens'][0], $this->boat('G1'), 14, 3)->assertSessionHasNoErrors();
        $this->place($this->tokens['Athens'][1], $this->boat('G3'), 14, 3)->assertSessionHasNoErrors();

        $this->assertSame(2, Boat::where('row', 14)->where('col', 3)->count());
    }

    public function test_a_student_cannot_place_someone_elses_boat(): void
    {
        $this->place($this->tokens['Athens'][0], $this->boat('G3'), 14, 3)->assertNotFound(); // teammate's boat
        $this->place($this->tokens['Athens'][0], $this->boat('P1'), 2, 3)->assertNotFound();  // enemy boat

        $this->assertNull($this->boat('G3')->row);
    }

    public function test_placement_is_only_possible_after_the_game_starts(): void
    {
        [$lobbyGame] = Lobby::create(GameMode::Test, 90, 2);
        [, $token] = Lobby::join($lobbyGame, 'Thebes');

        // No boats exist yet in the lobby, so any boat id is not this student's.
        $this->place($token, $this->boat('G1'), 14, 3)->assertNotFound();
    }

    public function test_teacher_sees_all_boats_and_placement_progress(): void
    {
        $this->place($this->tokens['Athens'][0], $this->boat('G1'), 14, 3)->assertSessionHasNoErrors();
        $this->place($this->tokens['Persia'][0], $this->boat('P1'), 2, 8, 'south')->assertSessionHasNoErrors();

        $key = 'teacher_games.'.$this->game->id;
        // Re-create the teacher session with a fresh token for this game.
        $token = Game::newToken();
        $this->game->update(['teacher_token_hash' => Game::hashToken($token)]);

        $this->withSession([$key => $token])
            ->get("/salamis/games/{$this->game->code}/teacher")
            ->assertInertia(fn (Assert $page) => $page
                ->component('Salamis/Pages/Teacher/Game')
                ->where('placement.placed', 2)
                ->where('placement.total', 8)
                ->has('boats', 8)
                ->where('board.size', 17)
                ->where('board.startZones.greek.firstRow', 12)
                ->where('board.startZones.persian.lastRow', 4)
            );
    }

    public function test_student_board_shows_only_their_own_boats(): void
    {
        $this->place($this->tokens['Persia'][0], $this->boat('P1'), 2, 8, 'south');

        $this->get('/salamis/play/'.$this->tokens['Athens'][0])
            ->assertInertia(fn (Assert $page) => $page
                ->component('Salamis/Pages/Student/Play')
                ->has('seat.boats', 2)
                ->where('seat.boats.0.label', 'G1')
                ->where('seat.boats.1.label', 'G2')
                ->missing('boats')
            );
    }
}
