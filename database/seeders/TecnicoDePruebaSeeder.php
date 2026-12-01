<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TecnicoDePruebaSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'tecnico.prueba@reportflow.local'],
            [
                'name' => 'Técnico de Prueba',
                'password' => Hash::make(config('app.demo_user_password')),
            ]
        );

        if (config('app.public_demo_access')) {
            $user->forceFill([
                'password' => config('app.demo_user_password'),
                'two_factor_enabled' => (bool) config('app.two_factor_demo', false),
            ])->save();
        }
    }
}