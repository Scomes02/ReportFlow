<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductionDemoCredentialsTest extends TestCase
{
    public function test_production_login_does_not_show_local_demo_credentials(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->withoutVite()
            ->get('/login')
            ->assertOk()
            ->assertDontSee('Credenciales de prueba')
            ->assertDontSee('password</strong>', false);
    }
}
