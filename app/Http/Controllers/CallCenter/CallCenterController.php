<?php

namespace App\Http\Controllers\CallCenter;

use App\Http\Controllers\Controller;
use App\Mail\AvisoInformeListo;
use App\Models\Estudio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class CallCenterController extends Controller
{
    /**
     * Call Center solo puede ver informes YA CERRADOS (firmados por el
     * médico) -acá no importa qué estudios están "nuevos" o "rechazados",
     * porque todavía no hay nada que entregarle al paciente. Y no se le
     * muestra el texto del informe: eso es información clínica, no de
     * recepción/atención al público.
     */
    public function index(Request $request): View
    {
        $dni = trim((string) $request->query('dni', ''));
        $dniValido = preg_match('/^\d{7,9}$/', $dni) === 1;

        $informes = Estudio::query()
            ->where('estado', 'informado')
            ->with(['tipoEstudio', 'medico'])
            ->when($dni !== '', function ($query) use ($dni, $dniValido) {
                // Búsqueda exacta: un DNI inválido (por ejemplo "%") no debe
                // convertirse en un comodín que liste todos los informes.
                $dniValido
                    ? $query->where('paciente_dni', $dni)
                    : $query->whereRaw('1 = 0');
            })
            ->latest('firmado_at')
            ->paginate(15)
            ->withQueryString();

        return view('callcenter.informes', compact('informes', 'dni', 'dniValido'));
    }

    /**
     * Envía al paciente un correo con el informe médico completo ya firmado,
     * para que pueda leerlo y descargarlo sin tener que concurrir al hospital.
     */
    public function enviarAviso(Request $request, int $id): RedirectResponse
    {
        $estudio = Estudio::findOrFail($id);

        if (! $estudio->estaListoParaEntregar()) {
            return back()->with('error', 'Ese informe todavía no está firmado, no se le puede avisar al paciente.');
        }

        $email = trim((string) $estudio->paciente_email);

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'El paciente no tiene un email válido cargado. Actualizá el contacto antes de enviar el informe.');
        }

        // Condición atómica: sólo el request que logra pasar aviso_enviado_at
        // de NULL a una fecha puede enviar. Así dos POST concurrentes (o un
        // doble clic) no generan dos correos ni sobrescriben la fecha original.
        $enviadoAt = now();
        $reclamado = Estudio::whereKey($id)
            ->whereNull('aviso_enviado_at')
            ->update([
                'aviso_enviado_at' => $enviadoAt,
                'aviso_enviado_por' => $request->user()->id,
            ]);

        if ($reclamado !== 1) {
            return back()->with('error', 'El aviso ya fue enviado anteriormente. No se reenvió el correo.');
        }

        try {
            Mail::to($email)->send(new AvisoInformeListo($estudio));
        } catch (Throwable $e) {
            // Se deshace la marca para permitir un nuevo intento.
            Estudio::whereKey($id)
                ->where('aviso_enviado_at', $enviadoAt->format('Y-m-d H:i:s'))
                ->update([
                    'aviso_enviado_at' => null,
                    'aviso_enviado_por' => null,
                ]);

            report($e);

            return back()->with('error', 'No se pudo enviar el correo. Revisá la configuración de mail e intentá nuevamente.');
        }

        return back()->with(
            'success',
            "Informe enviado por correo a {$estudio->paciente_nombre} ({$email})."
        );
    }
}
