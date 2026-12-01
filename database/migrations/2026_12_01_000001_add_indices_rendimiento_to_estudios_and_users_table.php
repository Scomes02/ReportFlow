<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Índices para los filtros más frecuentes (worklist, búsqueda por paciente y
 * permisos por rol). No se agrega UNIQUE sobre study_instance_uid: los datos
 * de demostración de seeders anteriores contienen UIDs repetidos y la
 * migración debe poder aplicarse sobre bases existentes.
 */
return new class extends Migration
{
    public function up(): void
    {
        // SQLite no aplica la longitud de VARCHAR (y no permite acortar la
        // columna sin reconstruir la tabla), por eso el ajuste a varchar(20)
        // se hace solo en los motores que respetan la longitud declarada.
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('estudios', function (Blueprint $table) {
                $table->string('paciente_dni', 20)->change();
            });
        }

        Schema::table('estudios', function (Blueprint $table) {
            $table->index('estado', 'estudios_estado_idx');
            $table->index(['paciente_dni', 'fecha_estudio'], 'estudios_paciente_dni_fecha_estudio_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('role', 'users_role_idx');
        });
    }

    public function down(): void
    {
        Schema::table('estudios', function (Blueprint $table) {
            $table->dropIndex('estudios_estado_idx');
            $table->dropIndex('estudios_paciente_dni_fecha_estudio_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_idx');
        });

        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('estudios', function (Blueprint $table) {
                $table->string('paciente_dni', 255)->change();
            });
        }
    }
};
