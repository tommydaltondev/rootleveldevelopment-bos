<?php

namespace Tests\Feature;

use App\Enums\GameMode;
use App\Enums\Side;
use App\Game\Lobby;
use App\Models\Civilization;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RejoinTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_student_who_lost_their_page_gets_the_same_seat_back_once(): void
    {
        [$game, $teacherToken] = Lobby::create(GameMode::Test, 60, 2);
        [, $oldToken] = Lobby::join($game, 'Athens');
        Lobby::join($game, 'Athens');
        Lobby::join($game, 'Persia');
        Lobby::join($game, 'Persia');
        Lobby::assignSide(Civilization::where('name', 'Athens')->firstOrFail(), Side::Greek);
        Lobby::assignSide(Civilization::where('name', 'Persia')->firstOrFail(), Side::Persian);
        Lobby::start($game);
        $player = Player::findByToken($oldToken);

        // Students cannot create rejoin codes.
        $this->post("/games/{$game->code}/teacher/players/{$player->id}/rejoin")->assertForbidden();

        $response = $this->withSession(['teacher_games.'.$game->id => $teacherToken])
            ->post("/games/{$game->code}/teacher/players/{$player->id}/rejoin");
        $code = session('rejoin')['code'];
        $this->assertSame('G1 G2', session('rejoin')['boats']);
        $response->assertRedirect();

        $this->post('/rejoin', ['code' => strtolower($game->code), 'rejoin_code' => strtolower($code)])->assertRedirect();
        $newUrl = $this->post('/rejoin', ['code' => $game->code, 'rejoin_code' => $code])->assertSessionHasErrors('rejoin_code');

        $player->refresh();
        $this->assertNull($player->rejoin_code_hash);

        // The old page link no longer works.
        $this->get("/play/{$oldToken}")->assertInertia(fn (Assert $page) => $page->component('Student/SeatMissing'));
    }

    public function test_rejoin_codes_expire(): void
    {
        [$game, $teacherToken] = Lobby::create(GameMode::Test, 60, 2);
        [$player] = Lobby::join($game, 'Athens');

        $this->withSession(['teacher_games.'.$game->id => $teacherToken])
            ->post("/games/{$game->code}/teacher/players/{$player->id}/rejoin");
        $code = session('rejoin')['code'];

        $this->travel(11)->minutes();
        $this->post('/rejoin', ['code' => $game->code, 'rejoin_code' => $code])->assertSessionHasErrors('rejoin_code');
    }

    public function test_a_code_from_one_game_does_not_work_in_another(): void
    {
        [$game, $teacherToken] = Lobby::create(GameMode::Test, 60, 2);
        [$other] = Lobby::create(GameMode::Test, 60, 2);
        [$player] = Lobby::join($game, 'Athens');

        $this->withSession(['teacher_games.'.$game->id => $teacherToken])
            ->post("/games/{$game->code}/teacher/players/{$player->id}/rejoin");

        $this->post('/rejoin', ['code' => $other->code, 'rejoin_code' => session('rejoin')['code']])->assertSessionHasErrors('rejoin_code');
    }
}
