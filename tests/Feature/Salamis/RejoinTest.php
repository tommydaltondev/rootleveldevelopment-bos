<?php

namespace Tests\Feature\Salamis;

use App\Games\Salamis\Enums\GameMode;
use App\Games\Salamis\Enums\Side;
use App\Games\Salamis\Lobby;
use App\Games\Salamis\Models\Civilization;
use App\Games\Salamis\Models\Player;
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
        $this->post("/salamis/games/{$game->code}/teacher/players/{$player->id}/rejoin")->assertForbidden();

        $response = $this->withSession(['teacher_games.'.$game->id => $teacherToken])
            ->post("/salamis/games/{$game->code}/teacher/players/{$player->id}/rejoin");
        $code = session('rejoin')['code'];
        $this->assertSame('G1 G2', session('rejoin')['boats']);
        $response->assertRedirect();

        $this->post('/salamis/rejoin', ['code' => strtolower($game->code), 'rejoin_code' => strtolower($code)])->assertRedirect();
        $newUrl = $this->post('/salamis/rejoin', ['code' => $game->code, 'rejoin_code' => $code])->assertSessionHasErrors('rejoin_code');

        $player->refresh();
        $this->assertNull($player->rejoin_code_hash);

        // The old page link no longer works.
        $this->get("/salamis/play/{$oldToken}")->assertInertia(fn (Assert $page) => $page->component('Salamis/Pages/Student/SeatMissing'));
    }

    public function test_rejoin_codes_expire(): void
    {
        [$game, $teacherToken] = Lobby::create(GameMode::Test, 60, 2);
        [$player] = Lobby::join($game, 'Athens');

        $this->withSession(['teacher_games.'.$game->id => $teacherToken])
            ->post("/salamis/games/{$game->code}/teacher/players/{$player->id}/rejoin");
        $code = session('rejoin')['code'];

        $this->travel(11)->minutes();
        $this->post('/salamis/rejoin', ['code' => $game->code, 'rejoin_code' => $code])->assertSessionHasErrors('rejoin_code');
    }

    public function test_a_code_from_one_game_does_not_work_in_another(): void
    {
        [$game, $teacherToken] = Lobby::create(GameMode::Test, 60, 2);
        [$other] = Lobby::create(GameMode::Test, 60, 2);
        [$player] = Lobby::join($game, 'Athens');

        $this->withSession(['teacher_games.'.$game->id => $teacherToken])
            ->post("/salamis/games/{$game->code}/teacher/players/{$player->id}/rejoin");

        $this->post('/salamis/rejoin', ['code' => $other->code, 'rejoin_code' => session('rejoin')['code']])->assertSessionHasErrors('rejoin_code');
    }
}
