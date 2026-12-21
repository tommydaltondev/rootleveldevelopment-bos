<?php

namespace Tests\Feature;

use App\Enums\Facing;
use App\Enums\GameMode;
use App\Enums\GameStatus;
use App\Enums\Side;
use App\Enums\TurnPhase;
use App\Game\Lobby;
use App\Game\Placement;
use App\Models\Boat;
use App\Models\Civilization;
use App\Models\Game;
use App\Models\Move;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TurnTest extends TestCase
{
    use RefreshDatabase;

    private Game $game;

    private string $teacherToken;

    /** @var array<string, list<string>> */
    private array $tokens = [];

    protected function setUp(): void
    {
        parent::setUp();

        [$this->game, $this->teacherToken] = Lobby::create(GameMode::Test, 30, 2);
        foreach (['Athens', 'Athens', 'Persia', 'Persia'] as $name) {
            [, $token] = Lobby::join($this->game, $name);
            $this->tokens[$name][] = $token;
        }
        Lobby::assignSide(Civilization::where('name', 'Athens')->firstOrFail(), Side::Greek);
        Lobby::assignSide(Civilization::where('name', 'Persia')->firstOrFail(), Side::Persian);
        Lobby::start($this->game);
    }

    private function teacher(): self
    {
        return $this->withSession(['teacher_games.'.$this->game->id => $this->teacherToken]);
    }

    private function boat(string $label): Boat
    {
        return Boat::where('game_id', $this->game->id)
            ->where('side', $label[0] === 'G' ? 'greek' : 'persian')
            ->where('number', (int) substr($label, 1))->firstOrFail();
    }

    private function placeAll(): void
    {
        $spots = ['G1' => [14, 3], 'G2' => [16, 16], 'G3' => [12, 8], 'G4' => [13, 0], 'P1' => [0, 4], 'P2' => [2, 2], 'P3' => [4, 8], 'P4' => [3, 16]];
        foreach ($spots as $label => [$row, $col]) {
            $boat = $this->boat($label);
            Placement::place($boat->player, $boat, $row, $col, $boat->side === Side::Greek ? Facing::North : Facing::South);
        }
    }

    private function enter(string $label, array $commands)
    {
        $boat = $this->boat($label);
        $token = $this->tokenFor($boat->player);

        return $this->post("/play/{$token}/boats/{$boat->id}/commands", ['commands' => $commands]);
    }

    private function tokenFor(Player $player): string
    {
        // Each seat token is known from setUp; find which one belongs to this player.
        foreach ($this->tokens as $list) {
            foreach ($list as $token) {
                if (Player::findByToken($token)?->id === $player->id) {
                    return $token;
                }
            }
        }
        $this->fail('No token for player');
    }

    public function test_turn_one_cannot_begin_until_every_boat_is_placed(): void
    {
        $this->teacher()->post("/games/{$this->game->code}/teacher/turns")->assertSessionHasErrors('turn');
        $this->assertSame(GameStatus::Placement, $this->game->fresh()->status);

        $this->placeAll();
        $this->teacher()->post("/games/{$this->game->code}/teacher/turns")->assertSessionHasNoErrors();

        $game = $this->game->fresh();
        $this->assertSame([GameStatus::Playing, 1, TurnPhase::Entry], [$game->status, $game->turn_number, $game->turn_phase]);
        $this->assertEqualsWithDelta(30, now()->diffInSeconds($game->turn_ends_at), 2); // the teacher's turn length
        $this->assertSame(8, Move::where('turn_number', 1)->count());
    }

    public function test_students_cannot_begin_or_end_turns(): void
    {
        $this->placeAll();
        $this->post("/games/{$this->game->code}/teacher/turns")->assertForbidden();
    }

    public function test_full_turn_commands_blanks_and_end_early(): void
    {
        $this->placeAll();
        $this->teacher()->post("/games/{$this->game->code}/teacher/turns");

        $this->enter('G1', ['r', 'f'])->assertSessionHasNoErrors();  // 14,3 N -> E -> 14,4
        $this->enter('G3', ['f', null])->assertSessionHasNoErrors(); // 12,8 N -> 11,8; blank -> 0
        $this->enter('P1', ['f', 'f'])->assertSessionHasNoErrors();  // 0,4 S -> 2,4
        $this->enter('P2', ['X', 'f'])->assertSessionHasErrors('commands');
        // G2, G4, P2, P3, P4 enter nothing: both blanks become 0.

        $this->teacher()->post("/games/{$this->game->code}/teacher/turns/end")->assertSessionHasNoErrors();

        $game = $this->game->fresh();
        $this->assertSame(TurnPhase::Review, $game->turn_phase);

        $g1 = $this->boat('G1');
        $this->assertSame([14, 4, Facing::East], [$g1->row, $g1->col, $g1->facing]);
        $this->assertSame([11, 8], [$this->boat('G3')->row, $this->boat('G3')->col]);
        $this->assertSame([2, 4], [$this->boat('P1')->row, $this->boat('P1')->col]);
        $this->assertSame([16, 16, Facing::North], [$this->boat('G2')->row, $this->boat('G2')->col, $this->boat('G2')->facing]);

        $g3move = Move::where('boat_id', $this->boat('G3')->id)->firstOrFail();
        $this->assertSame(['f', '0'], [$g3move->command_1, $g3move->command_2]);
        $this->assertSame('0', Move::where('boat_id', $this->boat('P4')->id)->value('command_1'));

        // Commands are refused once the turn has ended.
        $this->enter('G1', ['f', 'f'])->assertSessionHasErrors('commands');
    }

    public function test_the_timer_running_out_resolves_the_turn_like_end_early(): void
    {
        $this->placeAll();
        $this->teacher()->post("/games/{$this->game->code}/teacher/turns");
        $this->enter('P1', ['f', '0']);

        // 30-second turn plus the 2-second network grace period: not resolved yet at 31 s.
        $this->travel(31)->seconds();
        $this->teacher()->get("/games/{$this->game->code}/teacher")
            ->assertInertia(fn (Assert $page) => $page->where('game.turnPhase', 'entry'));

        $this->travel(2)->seconds();
        $this->teacher()->get("/games/{$this->game->code}/teacher")
            ->assertInertia(fn (Assert $page) => $page
                ->where('game.turnPhase', 'review')
                ->where('lastTurn.number', 1)
                ->where('lastTurn.firstSide', 'greek')
                ->where('lastTurn.from.'.$this->boat('P1')->id.'.row', 0)
            );

        $this->assertSame(1, $this->boat('P1')->row);
    }

    public function test_a_boat_that_hits_the_edge_is_stuck_for_the_rest_of_the_game(): void
    {
        $this->placeAll();
        $this->teacher()->post("/games/{$this->game->code}/teacher/turns");
        $this->enter('G2', ['r', 'f']); // 16,16 facing east: off the board
        $this->teacher()->post("/games/{$this->game->code}/teacher/turns/end");

        $this->assertTrue($this->boat('G2')->stuck);
        $this->assertSame([16, 16], [$this->boat('G2')->row, $this->boat('G2')->col]);

        $this->teacher()->post("/games/{$this->game->code}/teacher/turns")->assertSessionHasNoErrors();
        $this->enter('G2', ['l', 'f'])->assertSessionHasErrors('commands');
    }

    public function test_turn_two_shows_persian_first(): void
    {
        $this->placeAll();
        foreach ([1, 2] as $n) {
            $this->teacher()->post("/games/{$this->game->code}/teacher/turns")->assertSessionHasNoErrors();
            $this->teacher()->post("/games/{$this->game->code}/teacher/turns/end")->assertSessionHasNoErrors();
        }

        $this->teacher()->get("/games/{$this->game->code}/teacher")
            ->assertInertia(fn (Assert $page) => $page->where('game.turnNumber', 2)->where('lastTurn.firstSide', 'persian'));
    }

    public function test_a_new_turn_cannot_begin_while_one_is_running(): void
    {
        $this->placeAll();
        $this->teacher()->post("/games/{$this->game->code}/teacher/turns");
        $this->teacher()->post("/games/{$this->game->code}/teacher/turns")->assertSessionHasErrors('turn');
    }

    public function test_students_see_only_their_own_commands_and_the_teacher_sees_only_counts(): void
    {
        $this->placeAll();
        $this->teacher()->post("/games/{$this->game->code}/teacher/turns");
        $this->enter('G1', ['f', 'r']);
        $this->enter('P1', ['l', 'l']);

        $this->get('/play/'.$this->tokens['Athens'][0])
            ->assertInertia(fn (Assert $page) => $page
                ->where('seat.boats.0.label', 'G1')
                ->where('seat.boats.0.commands', ['f', 'r'])
                ->has('seat.boats', 2)
                ->missing('boats')
            );

        $this->teacher()->get("/games/{$this->game->code}/teacher")
            ->assertInertia(fn (Assert $page) => $page
                ->where('turn.entered', 2)
                ->where('turn.movable', 8)
                ->missing('boats.0.commands')
            );
    }

    public function test_declare_last_turn_reaches_students(): void
    {
        $this->placeAll();
        $this->teacher()->post("/games/{$this->game->code}/teacher/turns");
        $this->teacher()->post("/games/{$this->game->code}/teacher/last-turn", ['declared' => true])->assertSessionHasNoErrors();

        $this->get('/play/'.$this->tokens['Persia'][0])
            ->assertInertia(fn (Assert $page) => $page->where('game.lastTurnDeclared', true));
    }

    public function test_placement_is_locked_once_turns_begin(): void
    {
        $this->placeAll();
        $this->teacher()->post("/games/{$this->game->code}/teacher/turns");
        $g1 = $this->boat('G1');

        $this->post('/play/'.$this->tokens['Athens'][0]."/boats/{$g1->id}/place", ['row' => 15, 'col' => 0, 'facing' => 'north'])
            ->assertSessionHasErrors('placement');
    }
}
