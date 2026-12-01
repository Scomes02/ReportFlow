<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\CodigoDobleFactor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules\Password;
use Throwable;

class AuthController extends Controller
{
    /** Intentos fallidos antes de bloquear al usuario. */
    private const MAX_INTENTOS = 5;

    /** Minutos de bloqueo tras agotar los intentos. */
    private const MINUTOS_BLOQUEO = 15;

    /** Cooldown entre reenvíos de OTP, en segundos. */
    private const SEGUNDOS_REENVIO = 60;

    /**
     * Mostrar el formulario de login
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Procesar el login primario (email + contraseña)
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', Password::defaults()],
        ]);

        $claveIntentos = $this->claveIntentosLogin($request);

        if ($this->estaBloqueado($claveIntentos)) {
            return back()->withErrors([
                'email' => $this->mensajeBloqueo($claveIntentos),
            ]);
        }

        if (! Auth::validate($credentials)) {
            $this->registrarFallo($claveIntentos);

            $mensaje = $this->estaBloqueado($claveIntentos)
                ? $this->mensajeBloqueo($claveIntentos)
                : 'Las credenciales no coinciden con nuestros registros.';

            return back()->withErrors(['email' => $mensaje]);
        }

        $user = User::where('email', $credentials['email'])->first();

        if (! $user) {
            $this->registrarFallo($claveIntentos);

            return back()->withErrors([
                'email' => 'Las credenciales no coinciden con nuestros registros.',
            ]);
        }

        $this->limpiarIntentos($claveIntentos);

        // Si el usuario tiene 2FA habilitado (por defecto activo)
        if ($user->two_factor_enabled) {
            $request->session()->put([
                'auth.2fa.user_id' => $user->id,
                'auth.2fa.remember' => $request->boolean('remember'),
            ]);

            $this->enviarCodigo($request, $user);

            return redirect()->route('2fa.challenge');
        }

        // Si 2FA está deshabilitado para este usuario, ingresa directo
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return $this->redirectBasedOnRole($user);
    }

    /**
     * Muestra la pantalla de verificación 2FA
     */
    public function show2FA(Request $request)
    {
        $userId = $request->session()->get('auth.2fa.user_id');

        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::find($userId);

        if (! $user) {
            $request->session()->forget($this->clavesSesion2FA());

            return redirect()->route('login');
        }

        // El OTP en claro sólo existe en sesión cuando el modo demo está habilitado.
        $codigoDemo = $this->demoHabilitado()
            ? $request->session()->get('auth.2fa.demo_code')
            : null;

        $mostrarDemo = $this->demoHabilitado() && ! empty($codigoDemo);
        $emailOculto = preg_replace('/(?<=.{2}).(?=.*@)/u', '*', $user->email);

        return view('auth.two-factor', compact('user', 'codigoDemo', 'mostrarDemo', 'emailOculto'));
    }

    /**
     * Procesa y valida el código 2FA ingresado
     */
    public function verify2FA(Request $request)
    {
        $userId = $request->session()->get('auth.2fa.user_id');

        if (! $userId) {
            return redirect()->route('login');
        }

        $request->validate([
            'codigo' => ['required', 'string'],
        ], [
            'codigo.required' => 'Ingresá el código de verificación de 6 dígitos.',
        ]);

        $user = User::find($userId);

        if (! $user) {
            $request->session()->forget($this->clavesSesion2FA());

            return redirect()->route('login');
        }

        $claveIntentos = $this->claveIntentos2FA($user->id);

        if ($this->estaBloqueado($claveIntentos)) {
            return back()->withErrors(['codigo' => $this->mensajeBloqueo($claveIntentos)]);
        }

        $codigoIngresado = trim(str_replace(' ', '', (string) $request->input('codigo')));

        // Validar y borrar el OTP en una sola actualización condicional.
        if (! $user->consumirCodigo2FA($codigoIngresado)) {
            $this->registrarFallo($claveIntentos);

            $mensaje = $this->estaBloqueado($claveIntentos)
                ? $this->mensajeBloqueo($claveIntentos)
                : 'El código de verificación es incorrecto o ha expirado.';

            return back()->withErrors(['codigo' => $mensaje]);
        }

        $this->limpiarIntentos($claveIntentos);
        $remember = (bool) $request->session()->get('auth.2fa.remember', false);
        $request->session()->forget($this->clavesSesion2FA());

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return $this->redirectBasedOnRole($user);
    }

    /**
     * Reenvía un nuevo código 2FA
     */
    public function resend2FA(Request $request)
    {
        $userId = $request->session()->get('auth.2fa.user_id');

        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::find($userId);

        if (! $user) {
            $request->session()->forget($this->clavesSesion2FA());

            return redirect()->route('login');
        }

        $restante = $this->segundosParaReenvio($user);

        if ($restante > 0) {
            return back()->withErrors([
                'codigo' => "Debes esperar {$restante} segundos antes de solicitar otro código.",
            ]);
        }

        $this->enviarCodigo($request, $user);

        return back()->with('status', 'Te hemos enviado un nuevo código de verificación.');
    }

    /**
     * Cancela la verificación 2FA y regresa al login
     */
    public function cancel2FA(Request $request)
    {
        $request->session()->forget($this->clavesSesion2FA());

        return redirect()->route('login');
    }

    /**
     * Cerrar sesión
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    /**
     * Genera, persiste y envía el OTP. El código en claro nunca se guarda en
     * la base: sólo se conserva en sesión cuando el modo demo está habilitado.
     */
    private function enviarCodigo(Request $request, User $user): void
    {
        $codigo = $user->generarCodigo2FA();

        $request->session()->put([
            'auth.2fa.user_id' => $user->id,
            'auth.2fa.remember' => $request->session()->get('auth.2fa.remember', false),
        ]);

        if ($this->demoHabilitado()) {
            $request->session()->put('auth.2fa.demo_code', $codigo);
        } else {
            $request->session()->forget('auth.2fa.demo_code');
        }

        Cache::forget($this->claveIntentos2FA($user->id));
        Cache::put(
            $this->claveReenvio($user->id),
            now()->addSeconds(self::SEGUNDOS_REENVIO),
            now()->addSeconds(self::SEGUNDOS_REENVIO)
        );

        try {
            Mail::to($user->email)->send(new CodigoDobleFactor($codigo, $user));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * El modo demo requiere un flag explícito; en producción está limitado al acceso demo público.
     */
    private function demoHabilitado(): bool
    {
        return (bool) config('app.two_factor_demo', false)
            && (
                app()->environment(['local', 'testing'])
                || config('app.public_demo_access', false)
            );
    }

    /**
     * @return array<int, string>
     */
    private function clavesSesion2FA(): array
    {
        return ['auth.2fa.user_id', 'auth.2fa.remember', 'auth.2fa.demo_code'];
    }

    private function claveIntentosLogin(Request $request): string
    {
        $email = mb_strtolower(trim((string) $request->input('email')));

        return 'auth:login:intentos:'.sha1($email);
    }

    private function claveIntentos2FA(int $userId): string
    {
        return "auth:2fa:intentos:{$userId}";
    }

    private function claveReenvio(int $userId): string
    {
        return "auth:2fa:reenvio:{$userId}";
    }

    /**
     * @return array{intentos: int, bloqueado_hasta: int|null}
     */
    private function estadoIntentos(string $clave): array
    {
        $estado = Cache::get($clave, ['intentos' => 0, 'bloqueado_hasta' => null]);

        return [
            'intentos' => (int) ($estado['intentos'] ?? 0),
            'bloqueado_hasta' => isset($estado['bloqueado_hasta'])
                ? (int) $estado['bloqueado_hasta']
                : null,
        ];
    }

    private function estaBloqueado(string $clave): bool
    {
        $hasta = $this->estadoIntentos($clave)['bloqueado_hasta'];

        return $hasta !== null && now()->getTimestamp() < $hasta;
    }

    private function registrarFallo(string $clave): void
    {
        $estado = $this->estadoIntentos($clave);
        $intentos = $estado['intentos'] + 1;
        $bloqueadoHasta = $intentos >= self::MAX_INTENTOS
            ? now()->addMinutes(self::MINUTOS_BLOQUEO)->getTimestamp()
            : null;

        Cache::put($clave, [
            'intentos' => $intentos,
            'bloqueado_hasta' => $bloqueadoHasta,
        ], now()->addMinutes(self::MINUTOS_BLOQUEO));
    }

    private function limpiarIntentos(string $clave): void
    {
        Cache::forget($clave);
    }

    private function mensajeBloqueo(string $clave): string
    {
        $hasta = $this->estadoIntentos($clave)['bloqueado_hasta'] ?? now()->getTimestamp();
        $minutos = max(1, (int) ceil(($hasta - now()->getTimestamp()) / 60));

        return "Demasiados intentos fallidos. Intentá nuevamente en {$minutos} minutos.";
    }

    private function segundosParaReenvio(User $user): int
    {
        $hasta = Cache::get($this->claveReenvio($user->id));

        if (! $hasta) {
            return 0;
        }

        return max(0, $hasta->getTimestamp() - now()->getTimestamp());
    }

    /**
     * Redirigir según el rol del usuario
     */
    private function redirectBasedOnRole($user)
    {
        switch ($user->role) {
            case 'tecnico':
                return redirect()->intended('/tecnico/estudios');
            case 'medico':
                return redirect()->intended('/medico/estudios');
            case 'rrhh':
            case 'admin':
                return redirect()->intended(route('rrhh.dashboard'));
            case 'callcenter':
                return redirect()->intended('/callcenter/informes');
            default:
                return redirect()->intended('/');
        }
    }
}
