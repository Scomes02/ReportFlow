<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProductionDemoCredentialsTest extends TestCase
{
    public function test_production_login_keeps_shared_credentials_hidden_by_default(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['app.public_demo_access' => false]);

        $this->withoutVite()
            ->get('/login')
            ->assertOk()
            ->assertSee('medico@reportflow.local')
            ->assertSee('DEMO_USER_PASSWORD')
            ->assertDontSee('password</strong>', false)
            ->assertDontSee("value='password'", false);
    }

    public function test_public_demo_mode_shows_shared_login_credentials(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'app.public_demo_access' => true,
            'app.demo_user_password' => 'password',
        ]);

        $this->withoutVite()
            ->get('/login')
            ->assertOk()
            ->assertSee('Credenciales de prueba')
            ->assertSee('Contraseña:')
            ->assertSee('password</strong>', false);
    }
}
