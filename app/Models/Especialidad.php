<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Especialidad médica (Cardiología, Neumonología, ...).
 *
 * Se modela como tabla -y no como enum fijo, tal como en el prototipo-
 * porque el hospital va a sumar especialidades sin que eso implique
 * un deploy de código: alcanza con un INSERT + sus tipos de estudio.
 */
class Especialidad extends Model
{
    use HasFactory;
    protected $table = 'especialidades';

    protected $fillable = [
        'nombre',
        'slug',
    ];

    protected static function booted(): void
    {
        static::creating(function (Especialidad $especialidad) {
            if (empty($especialidad->slug) && !empty($especialidad->nombre)) {
                $especialidad->slug = \Illuminate\Support\Str::slug($especialidad->nombre);
            }
        });
    }

    public function tiposEstudio(): HasMany
    {
        return $this->hasMany(TipoEstudio::class);
    }

    public function estudios(): HasManyThrough
    {
        // Los estudios no guardan especialidad_id: se accede a través de tipos_estudio.
        return $this->hasManyThrough(
            Estudio::class,
            TipoEstudio::class,
            'especialidad_id',
            'tipo_estudio_id',
            'id',
            'id'
        );
    }

    /**
     * Médicos asignados a esta especialidad
     */
    public function medicos(): HasMany
    {
        return $this->hasMany(User::class, 'especialidad_id')->where('role', 'medico');
    }

    /**
     * Relación con estudios informados a través de tipos_estudio
     * Esta relación usa hasManyThrough para obtener los estudios
     * de una especialidad a través de tipos_estudio
     */
    public function estudiosInformados()
    {
        return $this->hasManyThrough(
            Estudio::class,
            TipoEstudio::class,
            'especialidad_id', // Foreign key en tipos_estudio
            'tipo_estudio_id', // Foreign key en estudios
            'id',              // Local key en especialidades
            'id'               // Local key en tipos_estudio
        )->where('estado', 'informado');
    }
}