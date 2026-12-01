<?php

namespace App\Http\Controllers\Paciente;

use App\Http\Controllers\Controller;
use App\Models\Estudio;
use App\Services\HistorialPacienteService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PacientePortalController extends Controller
{
    public function __construct(
        private readonly HistorialPacienteService $historialService
    ) {}

    /**
     * Muestra el Documento de Entrega Oficial del Informe:
     * - Semáforo del proceso del paciente con explicación estandarizada automática
     * - Historial evolutivo del paciente (Timeline)
     * - Informe técnico oficial firmado digitalmente por el especialista
     * - Formato optimizado para visualización y descarga / impresión directa en PDF
     */
    public function verInforme(Request $request, int $id): View
    {
        // El enlace del portal es personal y caduca: sin firma válida no se
        // entrega ningún dato clínico, incluso si se conoce el ID del estudio.
        if (! $request->hasValidSignature()) {
            abort(403, 'Este enlace no es válido o ya expiró. Solicitá uno nuevo al hospital.');
        }

        $estudio = Estudio::with(['tipoEstudio.especialidad', 'medico', 'tecnico', 'archivos'])
            ->findOrFail($id);

        if (! $estudio->estaListoParaEntregar()) {
            abort(403, 'El informe todavía no está listo para entregar al paciente.');
        }

        $lineaTiempo = $this->historialService->obtenerLineaDeTiempo($estudio->paciente_dni, $estudio->id);
        $semaforo = $estudio->semaforo_salud;

        return view('portal.informe-paciente', compact('estudio', 'lineaTiempo', 'semaforo'));
    }
}
