<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_salamis_start_page_renders_through_inertia(): void
    {
        $this->get('/salamis')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Salamis/Pages/Home')
                ->where('appName', 'The Battle of Salamis')
                ->where('tagline', 'It is September 480 BC')
            );
    }
}
