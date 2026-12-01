<?php

namespace App\Http\Controllers\Medico;

use App\Enums\EstadoEstudio;
use App\Http\Controllers\Controller;
use App\Models\Estudio;
use App\Services\Dcm4cheeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\Process\Process;

class MedicoController extends Controller
{
    /**
     * Cuántas horas, desde que se firma un informe, sigue siendo editable
     * directamente. Pasado ese límite, solo se puede agregar una adenda.
     */
    private const HORAS_LIMITE_EDICION = 24;

    public function __construct(
        private readonly Dcm4cheeService $pacsService,
        private readonly \App\Services\EnsambladoClinicoService $ensambladoService,
        private readonly \App\Services\HistorialPacienteService $historialService,
        private readonly \App\Services\CruceMultidisciplinarioService $cruceService,
        private readonly \App\Services\AlmacenamientoEstudioService $almacenamiento,
    ) {}

    /**
     * 1. WORKLIST: Muestra los estudios pendientes de informar de la especialidad del médico
     */
    public function index(): View
    {
        $medico = auth()->user()->load('especialidad');

        $estudios = Estudio::with(['tipoEstudio.especialidad', 'tecnico', 'archivos'])
            ->where('estado', 'nuevo')
            ->when($medico->especialidad_id, function ($query, $especialidadId) {
                $query->whereHas('tipoEstudio', function ($q) use ($especialidadId) {
                    $q->where('especialidad_id', $especialidadId);
                });
            }, function ($query) {
                // Si el médico aún no tiene especialidad asignada, no se le muestran estudios
                $query->whereRaw('1 = 0');
            })
            ->orderBy('fecha_estudio', 'desc')
            ->paginate(15);

        // Mapear cantidad de estudios previos por paciente para el badge del worklist
        $dnis = $estudios->pluck('paciente_dni')->unique()->filter();
        $conteoPreviosPorDni = Estudio::whereIn('paciente_dni', $dnis)
            ->where('estado', '!=', 'nuevo')
            ->select('paciente_dni', DB::raw('count(*) as total'))
            ->groupBy('paciente_dni')
            ->pluck('total', 'paciente_dni')
            ->all();

        $pacsOnline = $this->pacsService->verificarConexion();

        return view('medico.index', compact('estudios', 'medico', 'pacsOnline', 'conteoPreviosPorDni'));
    }

    /**
     * 2. MIS INFORMES: Muestra los estudios que este médico ya firmó,
     * junto con las adendas que ya tengan cargadas (para poder mostrarlas
     * en la vista sin disparar una consulta extra por cada fila).
     */
    public function misInformes(): View
    {
        $medico = auth()->user();

        $estudios = Estudio::with(['tipoEstudio', 'adendas' => function ($query) {
            $query->latest();
        }])
            ->where('medico_id', $medico->id)
            ->where('estado', 'informado')
            ->orderBy('firmado_at', 'desc')
            ->paginate(15);

        return view('medico.mis-informes', compact('estudios'));
    }

    /**
     * 3. PANTALLA DEDICADA DE INFORME CON VISOR DICOM / MULTIMEDIA
     */
    public function informar(int $id): View|RedirectResponse
    {
        $medico = auth()->user()->load('especialidad');
        $estudio = Estudio::with(['tipoEstudio.especialidad', 'tecnico', 'archivos'])->findOrFail($id);

        if ($estudio->estado === EstadoEstudio::Informado) {
            return redirect()
                ->route('medico.mis-informes')
                ->with('status', 'Este estudio ya ha sido informado y firmado.');
        }

        if ($medico->especialidad_id && $estudio->tipoEstudio?->especialidad_id !== $medico->especialidad_id) {
            return redirect()
                ->route('medico.estudios.index')
                ->with('error', 'No tiene permisos para acceder a un estudio de otra especialidad.');
        }

        $pacsInfo = null;
        $pacsSeries = [];
        $viewerUrl = null;
        $ohifUrl = null;

        if ($estudio->tieneDicom()) {
            $pacsInfo = $this->pacsService->consultarEstudio($estudio->study_instance_uid);
            $pacsSeries = $this->pacsService->consultarSeries($estudio->study_instance_uid);
            $viewerUrl = $this->pacsService->obtenerUrlVisor($estudio->study_instance_uid);
            $ohifUrl = $this->pacsService->obtenerUrlOhif($estudio->study_instance_uid);
        }

        // Historial longitudinal y cruces multidisciplinarios
        $lineaTiempo = $this->historialService->obtenerLineaDeTiempo($estudio->paciente_dni, $estudio->id);
        $estudioPrevio = $this->historialService->obtenerEstudioPrevioComparativo($estudio);
        $cruceMultidisciplinario = $this->cruceService->analizarCruces($estudio);
        $cruceResultados = $cruceMultidisciplinario;

        // Ensamblado clínico de imágenes y evaluación del estado general
        $mosaicoClinico = $this->ensambladoService->obtenerMosaicoYEstadoGeneral($estudio);

        // Tipos de estudio disponibles para adjuntar estudios previos aportados
        $tiposEstudio = \App\Models\TipoEstudio::with('especialidad')->orderBy('nombre')->get();

        return view('medico.informar', compact(
            'estudio',
            'medico',
            'pacsInfo',
            'pacsSeries',
            'viewerUrl',
            'ohifUrl',
            'mosaicoClinico',
            'lineaTiempo',
            'estudioPrevio',
            'cruceMultidisciplinario',
            'cruceResultados',
            'tiposEstudio'
        ));
    }

    /**
     * 4. GUARDAR INFORME FIRMADO
     */
    public function guardarInforme(Request $request, $id): RedirectResponse
    {
        $request->validate([
            'informe' => ['required', 'string', 'min:3'],
            'semaforo_salud' => ['nullable', 'string', 'in:favorable,estable,control_requerido,atencion_inmediata,verde,amarillo,naranja,rojo'],
            'semaforo_evolucion' => ['nullable', 'string'],
            'resumen_evolucion' => ['nullable', 'string', 'max:500'],
            'informe_paciente' => ['nullable', 'string'],
        ]);

        $medico = auth()->user();
        $estudio = Estudio::with('tipoEstudio')->findOrFail($id);

        if ($medico->especialidad_id && $estudio->tipoEstudio?->especialidad_id !== $medico->especialidad_id) {
            return redirect()
                ->route('medico.estudios.index')
                ->with('error', 'No tiene permisos para informar un estudio de otra especialidad.');
        }

        // No se puede firmar dos veces ni informar un estudio devuelto al técnico.
        if ($estudio->estado !== EstadoEstudio::Nuevo) {
            return redirect()
                ->route('medico.estudios.index')
                ->with('error', 'Este estudio ya no está pendiente de informe.');
        }

        $estudio->informe = $request->informe;

        // Mapeo semáforo de evolución del paciente
        $semaforoInput = $request->input('semaforo_salud') ?? $request->input('semaforo_evolucion', 'favorable');
        $valorSalud = $this->normalizarSemaforo($semaforoInput);

        if (\Illuminate\Support\Facades\Schema::hasColumn('estudios', 'semaforo_salud')) {
            $estudio->semaforo_salud = $valorSalud;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('estudios', 'semaforo_evolucion')) {
            $mapaEvolucion = [
                'favorable' => 'verde',
                'estable' => 'azul',
                'control_requerido' => 'amarillo',
                'atencion_inmediata' => 'rojo',
            ];
            $estudio->semaforo_evolucion = $mapaEvolucion[$valorSalud] ?? $semaforoInput;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('estudios', 'resumen_evolucion')) {
            $estudio->resumen_evolucion = $request->input('resumen_evolucion');
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('estudios', 'informe_paciente')) {
            $estudio->informe_paciente = $request->input('informe_paciente');
        }

        $estudio->estado = EstadoEstudio::Informado;
        $estudio->medico_id = $medico->id;
        $estudio->firmado_at = now();
        $estudio->motivo_rechazo = null; // si venía de un rechazo previo, se limpia
        $estudio->save();

        return redirect()
            ->route('medico.estudios.index')
            ->with('success', '✅ Estudio informado y firmado con éxito.');
    }

    /**
     * 4. RECHAZAR ESTUDIO: Desde la Worklist, en vez de informar.
     * Devuelve el estudio al técnico con un comentario obligatorio
     * explicando qué hay que corregir.
     */
    public function rechazarEstudio(Request $request, $id): RedirectResponse
    {
        $request->validate([
            'motivo_rechazo' => ['required', 'string', 'min:5'],
        ], [
            'motivo_rechazo.required' => 'Tenés que explicar el motivo del rechazo antes de guardar.',
            'motivo_rechazo.min' => 'El motivo es demasiado corto, agregá un poco más de detalle.',
        ]);

        $medico = auth()->user();
        $estudio = Estudio::with('tipoEstudio')->findOrFail($id);

        if ($medico->especialidad_id && $estudio->tipoEstudio?->especialidad_id !== $medico->especialidad_id) {
            return redirect()
                ->route('medico.estudios.index')
                ->with('error', 'No tiene permisos para rechazar un estudio de otra especialidad.');
        }

        if ($estudio->estado !== EstadoEstudio::Nuevo) {
            return redirect()
                ->route('medico.estudios.index')
                ->with('error', 'Este estudio ya no está pendiente de informe.');
        }

        $estudio->estado = EstadoEstudio::Rechazado;
        $estudio->motivo_rechazo = $request->motivo_rechazo;
        $estudio->medico_id = $medico->id; // queda registrado quién lo rechazó
        $estudio->informe = null;
        $estudio->firmado_at = null;
        $estudio->save();

        return redirect()
            ->route('medico.estudios.index')
            ->with('success', '↩️ Estudio rechazado y devuelto al técnico con tu comentario.');
    }

    /**
     * 5. EDITAR INFORME: Solo si pasaron menos de 24hs (Desde Mis Informes).
     * La ventana de 24hs se valida acá también -no solo en la vista-
     * porque un usuario podría mandar el POST directo sin pasar por el
     * botón deshabilitado, y eso no puede depender únicamente del frontend.
     */
    public function updateInforme(Request $request, $id): RedirectResponse
    {
        $request->validate([
            'informe' => ['required', 'string', 'min:3'],
        ]);

        // Buscamos el estudio asegurándonos de que pertenezca a este médico
        $estudio = Estudio::where('medico_id', auth()->id())
            ->where('estado', EstadoEstudio::Informado)
            ->findOrFail($id);

        if (! $this->dentroDeVentanaDeEdicion($estudio)) {
            return redirect()
                ->route('medico.mis-informes')
                ->with('error', 'Ya pasaron más de 24hs desde la firma: este informe solo admite adendas.');
        }

        $estudio->informe = $request->informe;
        $estudio->save();

        return redirect()
            ->route('medico.mis-informes')
            ->with('success', '✏️ Informe modificado correctamente.');
    }

    /**
     * 6. AÑADIR ADENDA: Si ya pasaron más de 24hs (Desde Mis Informes)
     */
    public function guardarAdenda(Request $request, $id): RedirectResponse
    {
        $request->validate([
            'contenido' => ['required', 'string', 'min:3'],
        ]);

        $estudio = Estudio::where('medico_id', auth()->id())
            ->where('estado', EstadoEstudio::Informado)
            ->findOrFail($id);

        // Las adendas son el mecanismo de corrección una vez cerrada la
        // ventana de edición directa (24hs desde la firma).
        if ($this->dentroDeVentanaDeEdicion($estudio)) {
            return redirect()
                ->route('medico.mis-informes')
                ->with('error', 'Dentro de las primeras 24hs podés editar el informe directamente; las adendas se usan después.');
        }

        DB::table('adendas')->insert([
            'estudio_id' => $estudio->id,
            'medico_id' => auth()->id(),
            'contenido' => $request->contenido,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('medico.mis-informes')
            ->with('success', '📎 Adenda agregada al informe correctamente.');
    }

    /**
     * 7. VISUALIZAR ARCHIVO DEL ESTUDIO
     * Permite al médico ver o descargar de forma segura el archivo adjunto (PDF, imagen, etc.)
     */
    public function verArchivo(int $id, int $archivoId)
    {
        $medico = auth()->user();
        $estudio = Estudio::with('tipoEstudio')->findOrFail($id);

        if ($medico->especialidad_id && $estudio->tipoEstudio?->especialidad_id !== $medico->especialidad_id) {
            // Permitir si es un estudio externo o si el médico atiende a este paciente en algún estudio
            $tieneAcceso = $estudio->es_externo || Estudio::where('paciente_dni', $estudio->paciente_dni)
                ->where(function ($q) use ($medico) {
                    $q->whereNull('medico_id')
                      ->orWhere('medico_id', $medico->id)
                      ->orWhereHas('tipoEstudio', function ($sub) use ($medico) {
                          $sub->where('especialidad_id', $medico->especialidad_id);
                      });
                })->exists();

            if (! $tieneAcceso) {
                abort(403, 'No tiene permisos para acceder a los archivos de este estudio.');
            }
        }

        $archivo = $estudio->archivos()->findOrFail($archivoId);

        if (! Storage::disk($archivo->disco)->exists($archivo->path)) {
            abort(404, 'El archivo físico no se encuentra disponible en el almacenamiento.');
        }

        // El MIME declarado por el cliente no es confiable: solo se sirven
        // inline los tipos seguros; cualquier otro se fuerza a descarga.
        $nombre = str_replace(['"', "\r", "\n", '\\', '/'], '_', basename($archivo->nombre_original ?: 'archivo'));
        $mime = strtolower($archivo->mime_type ?? '');
        $tiposInline = [
            'application/pdf',
            'application/dicom',
            'image/jpeg',
            'image/png',
            'image/webp',
            'image/gif',
            'image/bmp',
            'image/svg+xml',
        ];
        $esInline = in_array($mime, $tiposInline, true);
        $headers = [
            'Content-Disposition' => ($esInline ? 'inline' : 'attachment') . '; filename="' . $nombre . '"',
            'Content-Type' => $esInline ? $mime : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($mime === 'image/svg+xml') {
            $headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'; sandbox";
        }

        return Storage::disk($archivo->disco)->response(
            $archivo->path,
            $nombre,
            $headers
        );
    }

    /**
     * 8. VISOR DICOM FULLSCREEN / EMBED PROXY
     */
    public function dicomViewer(int $id): RedirectResponse
    {
        $medico = auth()->user();
        $estudio = Estudio::with('tipoEstudio')->findOrFail($id);

        if ($medico->especialidad_id && $estudio->tipoEstudio?->especialidad_id !== $medico->especialidad_id) {
            return redirect()
                ->route('medico.estudios.index')
                ->with('error', 'No tiene permisos para acceder a un estudio de otra especialidad.');
        }

        if (! $estudio->tieneDicom()) {
            return redirect()->back()->with('error', 'El estudio no posee identificador DICOM (StudyInstanceUID).');
        }

        // No existe la vista 'medico.dicom-viewer': el visor dual está en la
        // pantalla de informe. Se redirige allí en lugar de devolver un 500.
        return redirect()->route('medico.estudios.informar', $id);
    }

    /**
     * Convierte los valores históricos del semáforo a los del enum SemaforoSalud.
     * Evita guardar 'verde'/'rojo' en una columna con cast a enum (ValueError al leer).
     */
    private function normalizarSemaforo(?string $valor): string
    {
        return match ($valor) {
            'verde', 'favorable' => 'favorable',
            'azul', 'estable' => 'estable',
            'amarillo', 'naranja', 'control_requerido' => 'control_requerido',
            'rojo', 'atencion_inmediata' => 'atencion_inmediata',
            default => 'favorable',
        };
    }

    /**
     * Un informe es editable directamente mientras no hayan pasado
     * HORAS_LIMITE_EDICION desde que se firmó. Se centraliza acá para
     * que el Controller y (a futuro) cualquier otro lugar del código usen
     * exactamente la misma regla, en vez de recalcularla a mano en cada vista.
     */
    private function dentroDeVentanaDeEdicion(Estudio $estudio): bool
    {
        if (! $estudio->firmado_at) {
            return false;
        }

        return $estudio->firmado_at->diffInHours(now()) < self::HORAS_LIMITE_EDICION;
    }

    /**
     * 9. DICTADO POR VOZ MÉDICO CON WHISPER LOCAL
     */
    public function transcribirDictado(Request $request): JsonResponse
    {
        $request->validate([
            'audio' => ['required', 'file', 'mimes:webm,mp3,wav,m4a,ogg', 'max:15360'],
            'prompt' => ['nullable', 'string', 'max:500'],
        ]);

        $audioFile = $request->file('audio');
        $whisperUrl = config('services.whisper.url', 'http://127.0.0.1:8000');

        try {
            $response = Http::timeout(90)
                ->attach(
                    'audio',
                    file_get_contents($audioFile->getRealPath()),
                    $audioFile->getClientOriginalName() ?: 'dictado.webm'
                )
                ->post("{$whisperUrl}/transcribir", [
                    'prompt_personalizado' => $request->input('prompt')
                ]);

            if ($response->successful()) {
                return response()->json($response->json());
            }

            // El cuerpo del microservicio puede contener rutas internas: se
            // registra en el log y nunca se devuelve al navegador.
            Log::warning('Whisper respondió con error al transcribir dictado.', ['status' => $response->status()]);

            return response()->json([
                'exito' => false,
                'error' => 'No se pudo transcribir el audio. Intente nuevamente.',
            ], 500);

        } catch (\Exception $e) {
            Log::error('No se pudo contactar al microservicio de dictado.', ['message' => $e->getMessage()]);

            return response()->json([
                'exito' => false,
                'error' => 'El servicio de dictado no está disponible en este momento.',
            ], 503);
        }
    }

    /**
     * Estado del servicio Whisper local
     */
    public function estadoDictado(): JsonResponse
    {
        $whisperUrl = config('services.whisper.url', 'http://127.0.0.1:8000');

        try {
            $response = Http::timeout(2)->get("{$whisperUrl}/salud");
            if ($response->successful()) {
                return response()->json(['activo' => true, 'datos' => $response->json()]);
            }
        } catch (\Exception $e) {
            // Silencioso
        }

        return response()->json(['activo' => false]);
    }

    /**
     * Iniciar el microservicio local de Whisper si está inactivo
     */
    public function iniciarServicioDictado(): JsonResponse
    {
        $whisperUrl = config('services.whisper.url', 'http://127.0.0.1:8000');

        // 1. Si ya responde, no se necesita volver a levantarlo
        try {
            $response = Http::timeout(1)->get("{$whisperUrl}/salud");
            if ($response->successful()) {
                return response()->json([
                    'exito' => true,
                    'mensaje' => 'El servicio de dictado ya está activo.',
                    'activo' => true
                ]);
            }
        } catch (\Exception $e) {
            // Silencioso: está inactivo y procederemos a iniciarlo
        }

        // 2. Rutas del microservicio y logs
        $dirWhisper = base_path('servicios' . DIRECTORY_SEPARATOR . 'whisper');
        $scriptName = 'servidor_dictado.py';
        $logFile = base_path('servicios' . DIRECTORY_SEPARATOR . 'whisper' . DIRECTORY_SEPARATOR . 'servidor.log');

        if (! file_exists($dirWhisper . DIRECTORY_SEPARATOR . $scriptName)) {
            return response()->json([
                'exito' => false,
                'mensaje' => 'No se encontró el script del microservicio en ' . $dirWhisper,
                'activo' => false
            ], 404);
        }

        // 3. Lanzar en segundo plano con Symfony Process (sin popen ni shell
        //    armada a mano). Los argumentos van escapados y la salida al log.
        $python = PHP_OS_FAMILY === 'Windows' ? 'py' : 'python3';
        $comando = sprintf(
            '%s %s > %s 2>&1',
            escapeshellarg($python),
            escapeshellarg($scriptName),
            escapeshellarg($logFile)
        );

        if (PHP_OS_FAMILY === 'Windows') {
            // create_new_console evita que el proceso muera al terminar el request.
            $proceso = Process::fromShellCommandline($comando, $dirWhisper);
            $proceso->setOptions(['create_new_console' => true]);
            $proceso->start();
        } else {
            Process::fromShellCommandline("nohup {$comando} &", $dirWhisper)->run();
        }

        return response()->json([
            'exito' => true,
            'mensaje' => 'Iniciando el servicio de IA local en segundo plano...',
            'activo' => false
        ]);
    }

    /**
     * Adjunta un estudio previo externo traído/aportado por el paciente (PDF, imagen, DICOM)
     */
    public function adjuntarEstudioExterno(Request $request, int $id): RedirectResponse
    {
        $medico = auth()->user();
        $estudioActual = Estudio::with('tipoEstudio')->findOrFail($id);

        if ($medico->especialidad_id && $estudioActual->tipoEstudio?->especialidad_id !== $medico->especialidad_id) {
            abort(403, 'No tiene permisos para modificar el historial de un estudio de otra especialidad.');
        }

        $request->validate([
            'archivo' => ['required', 'file', 'mimes:pdf,dcm,jpg,jpeg,png,webp', 'max:51200'],
            'fecha_estudio' => ['required', 'date', 'before_or_equal:today'],
            'tipo_estudio_id' => ['required', 'exists:tipos_estudio,id'],
            'institucion_origen' => ['nullable', 'string', 'max:150'],
            'informe' => ['nullable', 'string', 'max:5000'],
            'semaforo_salud' => ['nullable', 'string', 'in:favorable,estable,control_requerido,atencion_inmediata,verde,amarillo,naranja,rojo'],
        ], [
            'archivo.required' => 'Debe seleccionar un archivo (PDF, DICOM o imagen).',
            'archivo.mimes' => 'El formato debe ser PDF, DICOM (.dcm), JPG, PNG o WEBP.',
            'archivo.max' => 'El archivo no puede exceder los 50MB.',
            'fecha_estudio.before_or_equal' => 'La fecha del estudio histórico no puede ser futura.',
        ]);

        $tipo = \App\Models\TipoEstudio::with('especialidad')->findOrFail($request->tipo_estudio_id);

        if ($medico->especialidad_id && $tipo->especialidad_id !== $medico->especialidad_id) {
            return redirect()
                ->route('medico.estudios.informar', $id)
                ->with('error', 'El tipo de estudio externo debe corresponder a su especialidad.');
        }

        $file = $request->file('archivo');
        $ext = strtolower($file->getClientOriginalExtension());
        $modalidad = match ($ext) {
            'pdf' => 'PDF',
            'dcm' => 'DICOM',
            default => 'CR',
        };

        $nuevoEstudio = Estudio::create([
            'paciente_nombre' => $estudioActual->paciente_nombre,
            'paciente_dni' => $estudioActual->paciente_dni,
            'paciente_edad' => $estudioActual->paciente_edad,
            'paciente_telefono' => $estudioActual->paciente_telefono,
            'paciente_email' => $estudioActual->paciente_email,
            'tipo_estudio_id' => $tipo->id,
            'region_anatomica' => $tipo->region_anatomica_defecto ?? $estudioActual->region_anatomica ?? 'general',
            'modalidad' => $modalidad,
            'es_externo' => true,
            'institucion_origen' => $request->institucion_origen ?: 'Aportado por el paciente',
            'estado' => EstadoEstudio::Informado,
            'fecha_estudio' => $request->fecha_estudio,
            'informe' => $request->informe ?: 'Estudio previo externo aportado por el paciente para comparativa.',
            'semaforo_salud' => $this->normalizarSemaforo($request->input('semaforo_salud')),
            'medico_id' => auth()->id(),
            'tecnico_id' => null,
            'firmado_at' => $request->fecha_estudio,
        ]);

        $this->almacenamiento->adjuntarArchivo($nuevoEstudio, $file);

        return redirect()
            ->route('medico.estudios.informar', $id)
            ->with('status', 'Estudio externo aportado por el paciente registrado con éxito. Se ha integrado a la Línea de Tiempo y al Visor Comparativo.');
    }
}