<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\TecnicoDePruebaSeeder;
use Database\Seeders\UsuariosDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeederPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeders_use_the_configured_password(): void
    {
        config(['app.demo_user_password' => 'render-demo-password']);

        $this->seed([
            TecnicoDePruebaSeeder::class,
            UsuariosDemoSeeder::class,
        ]);

        foreach (['tecnico.prueba@reportflow.local', 'medico@reportflow.local'] as $email) {
            $user = User::where('email', $email)->firstOrFail();

            $this->assertTrue(Hash::check('render-demo-password', $user->password));
        }
    }

    public function test_public_demo_seeders_reset_the_shared_password_and_disable_two_factor(): void
    {
        config([
            'app.demo_user_password' => 'password',
            'app.public_demo_access' => true,
        ]);

        $user = User::factory()->create([
            'email' => 'tecnico.prueba@reportflow.local',
            'password' => 'old-password',
        ]);
        $user->forceFill(['two_factor_enabled' => true])->save();

        $this->seed([
            TecnicoDePruebaSeeder::class,
            UsuariosDemoSeeder::class,
        ]);

        foreach (['tecnico.prueba@reportflow.local', 'medico@reportflow.local'] as $email) {
            $demoUser = User::where('email', $email)->firstOrFail();

            $this->assertTrue(Hash::check('password', $demoUser->password));
            $this->assertFalse($demoUser->two_factor_enabled);
        }
    }

    public function test_public_demo_users_can_sign_in_with_the_shared_password(): void
    {
        config([
            'app.demo_user_password' => 'password',
            'app.public_demo_access' => true,
        ]);
        $this->seed([
            TecnicoDePruebaSeeder::class,
            UsuariosDemoSeeder::class,
        ]);

        $response = $this->post('/login', [
            'email' => 'medico@reportflow.local',
            'password' => 'password',
        ]);

        $response->assertRedirect('/medico/estudios');
        $this->assertAuthenticatedAs(User::where('email', 'medico@reportflow.local')->firstOrFail());
    }
}
