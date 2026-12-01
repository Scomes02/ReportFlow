<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'email', 'password', 'role', 'especialidad_id'])]
#[Hidden(['password', 'remember_token', 'two_factor_code'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_expires_at' => 'datetime',
            'two_factor_enabled' => 'boolean',
        ];
    }

    /**
     * Genera un código de 6 dígitos seguro y define su vencimiento (10 min).
     *
     * En la base nunca se guarda el código en claro: se almacena un HMAC
     * truncado a 10 caracteres, que es el tamaño de la columna existente.
     */
    public function generarCodigo2FA(): string
    {
        $codigo = sprintf('%06d', random_int(100000, 999999));

        $this->forceFill([
            'two_factor_code' => $this->hashCodigo2FA($codigo),
            'two_factor_expires_at' => now()->addMinutes(10),
        ])->save();

        return $codigo;
    }

    /**
     * Hash determinista del código. La clave de la app actúa como pepper,
     * así el valor guardado no permite reconstruir el OTP.
     */
    public function hashCodigo2FA(string $codigo): string
    {
        return substr(hash_hmac('sha256', $codigo, (string) config('app.key')), 0, 10);
    }

    /**
     * Valida si el código proporcionado coincide y no está vencido.
     * No consume el código: para eso usar consumirCodigo2FA().
     */
    public function validarCodigo2FA(string $codigo): bool
    {
        if (empty($this->two_factor_code) || empty($this->two_factor_expires_at)) {
            return false;
        }

        if ($this->two_factor_expires_at->isPast()) {
            return false;
        }

        return hash_equals((string) $this->two_factor_code, $this->hashCodigo2FA($codigo));
    }

    /**
     * Valida y consume el código en una única actualización condicional.
     * Esto evita que dos request concurrentes acepten el mismo OTP.
     */
    public function consumirCodigo2FA(string $codigo): bool
    {
        $actualizados = static::query()
            ->whereKey($this->getKey())
            ->whereNotNull('two_factor_code')
            ->whereNotNull('two_factor_expires_at')
            ->where('two_factor_expires_at', '>', now())
            ->where('two_factor_code', $this->hashCodigo2FA($codigo))
            ->update([
                'two_factor_code' => null,
                'two_factor_expires_at' => null,
            ]);

        if ($actualizados === 1) {
            $this->forceFill([
                'two_factor_code' => null,
                'two_factor_expires_at' => null,
            ]);
        }

        return $actualizados === 1;
    }

    /**
     * Limpia los datos de verificación tras un inicio exitoso.
     */
    public function limpiarCodigo2FA(): void
    {
        $this->forceFill([
            'two_factor_code' => null,
            'two_factor_expires_at' => null,
        ])->save();
    }

    // ============================================
    // RELACIONES 
    // ============================================

    /**
     * Especialidad asignada al médico
     */
    public function especialidad(): BelongsTo
    {
        return $this->belongsTo(Especialidad::class, 'especialidad_id');
    }

    /**
     * Estudios donde este usuario es el técnico
     */
    public function estudiosComoTecnico(): HasMany
    {
        return $this->hasMany(Estudio::class, 'tecnico_id');
    }

    /**
     * Estudios donde este usuario es el médico
     */
    public function estudiosComoMedico(): HasMany
    {
        return $this->hasMany(Estudio::class, 'medico_id');
    }
}
