<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\TecnicoDePruebaSeeder;
use Database\Seeders\UsuariosDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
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
            'app.two_factor_demo' => false,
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
            'app.two_factor_demo' => false,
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

    public function test_public_demo_can_complete_the_visible_two_factor_challenge_in_production(): void
    {
        config([
            'app.demo_user_password' => 'password',
            'app.public_demo_access' => true,
            'app.two_factor_demo' => true,
        ]);
        Mail::fake();
        $this->seed([
            TecnicoDePruebaSeeder::class,
            UsuariosDemoSeeder::class,
        ]);
        $this->app->detectEnvironment(fn () => 'production');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);

        $this->post('/login', [
            'email' => 'medico@reportflow.local',
            'password' => 'password',
        ])->assertRedirect(route('2fa.challenge'));

        $codigo = session('auth.2fa.demo_code');
        $this->assertNotNull($codigo);

        $this->get(route('2fa.challenge'))
            ->assertOk()
            ->assertSee('Modo Demostración / Evaluación')
            ->assertSee($codigo);

        $this->post(route('2fa.verify'), ['codigo' => $codigo])
            ->assertRedirect('/medico/estudios');
        $this->assertAuthenticatedAs(User::where('email', 'medico@reportflow.local')->firstOrFail());
    }
}
