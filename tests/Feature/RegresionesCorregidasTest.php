<?php

namespace Tests\Feature;

use App\Enums\EstadoEstudio;
use App\Models\Especialidad;
use App\Models\Estudio;
use App\Models\TipoEstudio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class RegresionesCorregidasTest extends TestCase
{
    use RefreshDatabase;

    public function test_worklist_y_mis_informes_se_paginan_en_backend(): void
    {
        $especialidad = Especialidad::create(['nombre' => 'Cardiología', 'slug' => 'cardiologia']);
        $tipo = TipoEstudio::create(['nombre' => 'Electrocardiograma', 'especialidad_id' => $especialidad->id]);
        $tecnico = User::factory()->tecnico()->create();
        $medico = User::factory()->medico($especialidad->id)->create();

        for ($i = 1; $i <= 16; $i++) {
            foreach (['nuevo', 'informado'] as $estado) {
                Estudio::create([
                    'paciente_nombre' => "Paciente {$i} {$estado}",
                    'paciente_dni' => str_pad((string) $i, 8, '0', STR_PAD_LEFT).($estado === 'nuevo' ? 'A' : 'B'),
                    'paciente_edad' => 40,
                    'tipo_estudio_id' => $tipo->id,
                    'tecnico_id' => $tecnico->id,
                    'medico_id' => $estado === 'informado' ? $medico->id : null,
                    'estado' => $estado,
                    'fecha_estudio' => now(),
                    'firmado_at' => $estado === 'informado' ? now() : null,
                    'informe' => $estado === 'informado' ? 'Informe de prueba' : null,
                ]);
            }
        }

        $worklist = $this->actingAs($medico)->get(route('medico.estudios.index'));
        $worklist->assertStatus(200);
        $estudiosPendientes = $worklist->viewData('estudios');
        $this->assertInstanceOf(LengthAwarePaginator::class, $estudiosPendientes);
        $this->assertSame(15, $estudiosPendientes->perPage());
        $this->assertSame(16, $estudiosPendientes->total());

        $informes = $this->actingAs($medico)->get(route('medico.mis-informes'));
        $informes->assertStatus(200);
        $estudiosFirmados = $informes->viewData('estudios');
        $this->assertInstanceOf(LengthAwarePaginator::class, $estudiosFirmados);
        $this->assertSame(15, $estudiosFirmados->perPage());
        $this->assertSame(16, $estudiosFirmados->total());
    }

    public function test_listado_rrhh_de_informes_por_medico_ya_no_falla(): void
    {
        $rrhh = User::factory()->create(['role' => 'rrhh']);
        $especialidad = Especialidad::create(['nombre' => 'Cardiología', 'slug' => 'cardiologia']);
        $medico = User::factory()->medico($especialidad->id)->create(['name' => 'Doctora Prueba']);
        $tipo = TipoEstudio::create(['nombre' => 'Electrocardiograma', 'especialidad_id' => $especialidad->id]);
        $tecnico = User::factory()->tecnico()->create();

        Estudio::create([
            'paciente_nombre' => 'Paciente Visible',
            'paciente_dni' => '12345678',
            'paciente_edad' => 50,
            'tipo_estudio_id' => $tipo->id,
            'tecnico_id' => $tecnico->id,
            'medico_id' => $medico->id,
            'estado' => EstadoEstudio::Informado,
            'fecha_estudio' => now(),
            'firmado_at' => now(),
            'informe' => 'Informe firmado',
        ]);

        $response = $this->actingAs($rrhh)->get(route('rrhh.informes.medico', $medico->name));

        $response->assertStatus(200);
        $response->assertSee('Paciente Visible');
        $this->assertInstanceOf(LengthAwarePaginator::class, $response->viewData('informes'));
    }

    public function test_informes_de_medico_sin_especialidad_redirigen_en_lugar_de_fallar(): void
    {
        $rrhh = User::factory()->create(['role' => 'rrhh']);
        $medico = User::factory()->medico()->create(['name' => 'Medico Sin Especialidad']);

        $response = $this->actingAs($rrhh)->get(route('rrhh.informes.medico', $medico->name));

        $response->assertRedirect(route('rrhh.especialidades'));
    }

    public function test_visor_dicom_redirige_al_informe_en_lugar_de_renderizar_una_vista_inexistente(): void
    {
        $medico = User::factory()->medico()->create();
        $tecnico = User::factory()->tecnico()->create();
        $especialidad = Especialidad::create(['nombre' => 'Radiología', 'slug' => 'radiologia']);
        $tipo = TipoEstudio::create(['nombre' => 'Radiografía', 'especialidad_id' => $especialidad->id]);

        $estudio = Estudio::create([
            'paciente_nombre' => 'Paciente DICOM',
            'paciente_dni' => '87654321',
            'paciente_edad' => 45,
            'tipo_estudio_id' => $tipo->id,
            'tecnico_id' => $tecnico->id,
            'estado' => EstadoEstudio::Nuevo,
            'fecha_estudio' => now(),
            'study_instance_uid' => '1.2.840.113619.2.1.1234',
        ]);

        $response = $this->actingAs($medico)->get(route('medico.estudios.dicom.viewer', $estudio->id));

        $response->assertRedirect(route('medico.estudios.informar', $estudio->id));
    }

    public function test_conteo_de_informes_por_especialidad_usa_la_relacion_corregida(): void
    {
        $rrhh = User::factory()->create(['role' => 'rrhh']);
        $tecnico = User::factory()->tecnico()->create();
        $especialidad = Especialidad::create(['nombre' => 'Cardiología', 'slug' => 'cardiologia']);
        $tipo = TipoEstudio::create(['nombre' => 'Electrocardiograma', 'especialidad_id' => $especialidad->id]);

        Estudio::create([
            'paciente_nombre' => 'Paciente Informado',
            'paciente_dni' => '55555555',
            'paciente_edad' => 60,
            'tipo_estudio_id' => $tipo->id,
            'tecnico_id' => $tecnico->id,
            'estado' => EstadoEstudio::Informado,
            'fecha_estudio' => now(),
            'firmado_at' => now(),
        ]);

        $dashboard = $this->actingAs($rrhh)->get(route('rrhh.dashboard'));
        $dashboard->assertStatus(200);
        $this->assertEquals(1, $dashboard->viewData('especialidades')->first()->estudios_informados_count);

        $especialidades = $this->actingAs($rrhh)->get(route('rrhh.especialidades'));
        $especialidades->assertStatus(200);
        $this->assertEquals(1, $especialidades->viewData('especialidades')->first()->estudios_informados_count);
    }
}
