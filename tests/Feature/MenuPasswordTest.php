<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MenuPasswordTest extends TestCase
{
    private function withPassword(): void
    {
        config(['games.menu_auth.user' => 'jason', 'games.menu_auth.password' => 'test-only-password']);
    }

    private function basic(string $user, string $password): array
    {
        return ['Authorization' => 'Basic '.base64_encode("{$user}:{$password}")];
    }

    public function test_menu_and_guide_ask_for_the_sign_in_box(): void
    {
        $this->withPassword();

        foreach (['/', '/guide'] as $url) {
            $this->get($url)->assertStatus(401)->assertHeader('WWW-Authenticate');
            $this->get($url, $this->basic('jason', 'wrong'))->assertStatus(401);
            $this->get($url, $this->basic('someone', 'test-only-password'))->assertStatus(401);
            $this->get($url, $this->basic('jason', 'test-only-password'))->assertOk();
        }
    }

    public function test_students_never_see_the_sign_in_box(): void
    {
        $this->withPassword();

        $this->get('/salamis/join')->assertOk();
        $this->get('/salamis')->assertOk();
        $this->get('/join')->assertRedirect('/salamis/join');
    }

    public function test_production_stays_closed_if_the_password_is_not_set(): void
    {
        config(['games.menu_auth.user' => null, 'games.menu_auth.password' => null]);
        $this->app['env'] = 'production';

        $this->get('/')->assertStatus(503);
        $this->get('/salamis/join')->assertOk();
    }

    public function test_the_guide_renders_its_markdown(): void
    {
        $this->get('/guide')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guide')
                ->where('html', fn ($html) => str_contains($html, '<h1>Getting started (for Jason)</h1>')
                    && str_contains($html, 'ssh bos-deploy')
                    && ! str_contains($html, '<script'))
            );
    }
}
