<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductionDemoCredentialsTest extends TestCase
{
    public function test_production_login_shows_demo_users_without_the_local_password(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->withoutVite()
            ->get('/login')
            ->assertOk()
            ->assertSee('medico@reportflow.local')
            ->assertSee('DEMO_USER_PASSWORD')
            ->assertDontSee('password</strong>', false)
            ->assertDontSee("value='password'", false);
    }
}
