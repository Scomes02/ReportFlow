<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // En MySQL no se puede MODIFY una columna con FK: primero se quita la
        // restricción, se cambia la columna y luego se restaura la FK.
        Schema::table('estudios', function (Blueprint $table) {
            $table->dropForeign(['tecnico_id']);
        });

        Schema::table('estudios', function (Blueprint $table) {
            $table->boolean('es_externo')->default(false)->after('estado');
            $table->string('institucion_origen')->nullable()->after('es_externo');
            $table->foreignId('tecnico_id')->nullable()->change();
        });

        Schema::table('estudios', function (Blueprint $table) {
            $table->foreign('tecnico_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('estudios', function (Blueprint $table) {
            $table->dropForeign(['tecnico_id']);
        });

        Schema::table('estudios', function (Blueprint $table) {
            $table->foreignId('tecnico_id')->nullable(false)->change();
            $table->dropColumn(['es_externo', 'institucion_origen']);
        });

        Schema::table('estudios', function (Blueprint $table) {
            $table->foreign('tecnico_id')->references('id')->on('users')->restrictOnDelete();
        });
    }
};
