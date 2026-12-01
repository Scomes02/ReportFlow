<?php

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Autenticación
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLogin'])->middleware('throttle:60,1')->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Doble Factor de Autenticación (2FA)
Route::get('/login/2fa', [AuthController::class, 'show2FA'])->middleware('throttle:60,1')->name('2fa.challenge');
Route::post('/login/2fa', [AuthController::class, 'verify2FA'])->middleware('throttle:5,1')->name('2fa.verify');
Route::post('/login/2fa/reenviar', [AuthController::class, 'resend2FA'])->middleware('throttle:1,1')->name('2fa.resend');
Route::post('/login/2fa/cancelar', [AuthController::class, 'cancel2FA'])->name('2fa.cancel');

/*
|--------------------------------------------------------------------------
| Ruta pública raíz
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return redirect('/login');
});

// Portal del Paciente / Entrega de Informe con Semáforo e Historial
Route::get('/portal/paciente/estudio/{id}', [\App\Http\Controllers\Paciente\PacientePortalController::class, 'verInforme'])
    ->middleware('signed')
    ->name('paciente.informe');

/*
|--------------------------------------------------------------------------
| Rutas protegidas por autenticación + rol
|--------------------------------------------------------------------------
| Cada grupo exige estar logueado (middleware 'auth') Y tener el rol
| correspondiente (middleware 'role:xxx'). Si un usuario de otro rol
| entra a una de estas URLs -por link, por historial del navegador, o
| por escribirla a mano- el middleware 'role' lo redirige a SU propio
| módulo antes de que se renderice una sola línea de esa vista. Por eso
| nunca deberías "ver el módulo de RRHH" estando logueado como médico:
| lo que ves en ese caso es tu propio dashboard, con un aviso arriba.
*/
Route::middleware(['auth'])->group(function () {

    // TÉCNICO
    Route::prefix('tecnico')
        ->name('tecnico.')
        ->middleware('role:tecnico')
        ->group(base_path('routes/tecnico.php'));

    // MÉDICO
    Route::prefix('medico')
        ->name('medico.')
        ->middleware('role:medico')
        ->group(base_path('routes/medico.php'));

    // RRHH (los administradores también pueden auditar productividad)
    Route::prefix('rrhh')
        ->name('rrhh.')
        ->middleware('role:rrhh,admin')
        ->group(base_path('routes/rrhh.php'));

    // CALL CENTER
    Route::prefix('callcenter')
        ->name('callcenter.')
        ->middleware('role:callcenter')
        ->group(base_path('routes/callcenter.php'));
});

/*
|--------------------------------------------------------------------------
| Rutas de desarrollo (SOLO entorno local)
|--------------------------------------------------------------------------
| Atajos para loguearse como cada rol sin pasar por el formulario, útiles
| mientras se prueba en el entorno local. No existen fuera de 'local'.
*/
if (app()->environment('local') && config('app.dev_logins', false)) {

    // Doble condición: además del flag explícito, restringimos los atajos a IP local.
    Route::middleware(function (\Illuminate\Http\Request $request, $next) {
        $permitidas = config('app.dev_login_ips', ['127.0.0.1', '::1']);

        abort_unless(in_array($request->ip(), $permitidas, true), 403, 'Los accesos de desarrollo no están disponibles para esta IP.');

        return $next($request);
    })->group(function () {

    Route::get('/dev-login', function () {
        $user = \App\Models\User::firstOrCreate(
            ['email' => 'tecnico.prueba@reportflow.local'],
            [
                'name' => 'Técnico Prueba',
                'password' => bcrypt('password'),
                'role' => 'tecnico',
            ]
        );
        auth()->login($user);

        return redirect('/tecnico/estudios');
    });

    Route::get('/dev-login-medico', function () {
        $cardio = \App\Models\Especialidad::where('slug', 'cardiologia')->first();

        $user = \App\Models\User::firstOrCreate(
            ['email' => 'medico@reportflow.local'],
            [
                'name' => 'Dr. Juan Pérez',
                'password' => bcrypt('password'),
                'role' => 'medico',
                'especialidad_id' => $cardio?->id,
            ]
        );

        if ($cardio && ! $user->especialidad_id) {
            $user->especialidad_id = $cardio->id;
            $user->save();
        }

        auth()->login($user);

        return redirect('/medico/estudios');
    });

    Route::get('/dev-login-rrhh', function () {
        $user = \App\Models\User::firstOrCreate(
            ['email' => 'productividad@reportflow.local'],
            [
                'name' => 'Productividad - Administración',
                'password' => bcrypt('password'),
                'role' => 'rrhh',
            ]
        );
        auth()->login($user);

        return redirect('/rrhh/dashboard');
    });

    Route::get('/dev-login-callcenter', function () {
        $user = \App\Models\User::firstOrCreate(
            ['email' => 'callcenter@reportflow.local'],
            [
                'name' => 'Call Center - Recepción',
                'password' => bcrypt('password'),
                'role' => 'callcenter',
            ]
        );
        auth()->login($user);

        return redirect('/callcenter/informes');
    });

    });
}