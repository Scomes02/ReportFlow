<?php

namespace Tests\Feature\Paciente;

use App\Enums\EstadoEstudio;
use App\Enums\SemaforoSalud;
use App\Models\Especialidad;
use App\Models\Estudio;
use App\Models\TipoEstudio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PacientePortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_del_paciente_muestra_informe_oficial_y_descarga(): void
    {
        $medico = User::factory()->create(['role' => 'medico', 'name' => 'Dr. Fernando Rossi']);
        $tecnico = User::factory()->create(['role' => 'tecnico']);

        $especialidad = Especialidad::create(['nombre' => 'Radiología', 'slug' => 'radiologia']);
        $tipo = TipoEstudio::create(['nombre' => 'Radiografía de Tórax', 'especialidad_id' => $especialidad->id]);

        $estudio = Estudio::create([
            'paciente_nombre' => 'Roberto Álvarez',
            'paciente_dni' => '28451236',
            'paciente_edad' => 46,
            'tipo_estudio_id' => $tipo->id,
            'region_anatomica' => 'torax',
            'tecnico_id' => $tecnico->id,
            'medico_id' => $medico->id,
            'estado' => EstadoEstudio::Informado,
            'fecha_estudio' => now(),
            'firmado_at' => now(),
            'informe' => 'Silueta cardíaca dentro de límites normales. Parénquima pulmonar sin infiltrados.',
            'informe_paciente' => 'Tu radiografía no muestra alteraciones y no requiere tratamiento.',
            'resumen_evolucion' => 'El resultado se mantiene estable respecto del control anterior.',
            'semaforo_salud' => SemaforoSalud::Favorable,
            'semaforo_evolucion' => 'verde',
        ]);

        Estudio::create([
            'paciente_nombre' => 'Roberto Álvarez',
            'paciente_dni' => '28451236',
            'paciente_edad' => 45,
            'tipo_estudio_id' => $tipo->id,
            'tecnico_id' => $tecnico->id,
            'medico_id' => $medico->id,
            'estado' => EstadoEstudio::Informado,
            'fecha_estudio' => now()->subYear(),
            'firmado_at' => now()->subYear(),
            'informe' => 'Estudio de control previo.',
            'semaforo_salud' => SemaforoSalud::Estable,
            'semaforo_evolucion' => 'azul',
        ]);

        $response = $this->get($this->urlFirmada($estudio->id));

        $response->assertStatus(200);
        $response->assertSee('Informe de Diagnóstico Médico');
        $response->assertSee('Roberto Álvarez');
        $response->assertSee('Dr. Fernando Rossi');
        $response->assertSee('Imprimir / Descargar PDF');

        // La vista muestra lo que el controlador calcula.
        $response->assertSee('Tu estado general de salud');
        $response->assertSee('Evolución Favorable / Normal');
        $response->assertSee(SemaforoSalud::Favorable->explicacionPaciente());
        $response->assertSee('Explicación en lenguaje claro');
        $response->assertSee('Tu radiografía no muestra alteraciones y no requiere tratamiento.');
        $response->assertSee('Resumen de tu evolución');
        $response->assertSee('El resultado se mantiene estable respecto del control anterior.');
        $response->assertSee('Tus estudios anteriores');
        $response->assertSee('Estudio actual');
        $response->assertSee('Estable sin cambios');
    }

    public function test_portal_rechaza_url_sin_firma(): void
    {
        $estudio = $this->crearEstudio();

        $this->get(route('paciente.informe', $estudio->id))->assertForbidden();
    }

    public function test_portal_rechaza_estudio_que_todavia_no_esta_informado(): void
    {
        $estudio = $this->crearEstudio(['estado' => EstadoEstudio::Nuevo, 'firmado_at' => null]);

        $this->get($this->urlFirmada($estudio->id))->assertForbidden();
    }

    public function test_call_center_no_muestra_semaforo_por_privacidad_clinica_y_muestra_boton_ver_imprimir(): void
    {
        $this->freezeTime();

        $callcenterUser = User::factory()->create(['role' => 'callcenter']);
        $medico = User::factory()->create(['role' => 'medico']);
        $tecnico = User::factory()->create(['role' => 'tecnico']);

        $especialidad = Especialidad::create(['nombre' => 'Cardiología', 'slug' => 'cardiologia']);
        $tipo = TipoEstudio::create(['nombre' => 'Electrocardiograma', 'especialidad_id' => $especialidad->id]);

        $estudio = Estudio::create([
            'paciente_nombre' => 'Carlos Gardel',
            'paciente_dni' => '12345678',
            'paciente_edad' => 50,
            'tipo_estudio_id' => $tipo->id,
            'tecnico_id' => $tecnico->id,
            'medico_id' => $medico->id,
            'estado' => EstadoEstudio::Informado,
            'fecha_estudio' => now(),
            'firmado_at' => now(),
            'informe' => 'Ritmo sinusal regular.',
            'semaforo_salud' => SemaforoSalud::Estable,
            'semaforo_evolucion' => 'azul',
        ]);

        $response = $this->actingAs($callcenterUser)->get(route('callcenter.informes'));

        $response->assertStatus(200);
        $response->assertDontSee('Evolución (Semáforo)');
        $response->assertSee('Ver / Imprimir');
        $response->assertSee($this->urlFirmada($estudio->id));
        $response->assertSee('rel="noopener noreferrer"', false);
    }

    private function urlFirmada(int $id): string
    {
        return URL::signedRoute('paciente.informe', ['id' => $id], now()->addDays(7));
    }

    private function crearEstudio(array $atributos = []): Estudio
    {
        $especialidad = Especialidad::firstOrCreate(
            ['slug' => 'radiologia'],
            ['nombre' => 'Radiología']
        );
        $tipo = TipoEstudio::firstOrCreate(
            ['nombre' => 'Radiografía de Tórax'],
            ['especialidad_id' => $especialidad->id]
        );

        return Estudio::create(array_merge([
            'paciente_nombre' => 'Paciente Prueba',
            'paciente_dni' => '28451236',
            'paciente_edad' => 46,
            'tipo_estudio_id' => $tipo->id,
            'tecnico_id' => User::factory()->create(['role' => 'tecnico'])->id,
            'medico_id' => User::factory()->create(['role' => 'medico'])->id,
            'estado' => EstadoEstudio::Informado,
            'fecha_estudio' => now(),
            'firmado_at' => now(),
            'informe' => 'Informe firmado de prueba.',
        ], $atributos));
    }
}
