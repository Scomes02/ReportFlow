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
}
