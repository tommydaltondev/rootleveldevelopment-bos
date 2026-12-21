<?php

namespace Tests\Feature;

use App\Games\Salamis\Enums\GameMode;
use App\Games\Salamis\Lobby;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_lists_the_visible_games(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Menu')
                ->where('siteName', config('games.site_name'))
                ->has('games', 1)
                ->where('games.0.slug', 'salamis')
                ->where('games.0.title', 'The Battle of Salamis')
                ->where('games.0.tagline', 'It is September 480 BC')
                ->where('games.0.url', url('salamis'))
            );
    }

    public function test_hidden_games_stay_off_the_menu(): void
    {
        config(['games.games.salamis.visible' => false]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('games', 0));
    }

    public function test_every_registered_game_has_a_start_page(): void
    {
        foreach (array_keys(config('games.games')) as $slug) {
            $this->get("/{$slug}")->assertOk();
        }
    }

    public function test_old_student_addresses_redirect_to_salamis(): void
    {
        $this->get('/join')->assertRedirect('/salamis/join')->assertStatus(301);
        $this->get('/join?code=ABC234')->assertRedirect('/salamis/join?code=ABC234');

        $token = str_repeat('a', 40);
        $this->get("/play/{$token}")->assertRedirect("/salamis/play/{$token}");
    }

    public function test_old_teacher_recovery_links_still_work(): void
    {
        [$game, $teacherToken] = Lobby::create(GameMode::Test, 90, 2);

        $this->get("/games/{$game->code}/teacher?key={$teacherToken}")
            ->assertRedirect("/salamis/games/{$game->code}/teacher?key={$teacherToken}");

        $this->get("/salamis/games/{$game->code}/teacher?key={$teacherToken}")
            ->assertRedirect("/salamis/games/{$game->code}/teacher");
        $this->get("/salamis/games/{$game->code}/teacher")->assertOk();
    }
}
