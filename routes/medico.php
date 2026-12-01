<?php

use App\Http\Controllers\Medico\MedicoController;
use Illuminate\Support\Facades\Route;

// 1. Worklist de Estudios (URL: /medico/estudios)
Route::get('/estudios', [MedicoController::class, 'index'])->name('estudios.index');

// 2. Redirección por si entran a /medico a secas
Route::get('/', function () {
    return redirect()->route('medico.estudios.index');
});

// 3. Mis Informes (URL: /medico/mis-informes)
Route::get('/mis-informes', [MedicoController::class, 'misInformes'])->name('mis-informes');

// 4. Pantalla dedicada para Informar Estudio (URL: /medico/estudios/{id}/informar)
Route::get('/estudios/{id}/informar', [MedicoController::class, 'informar'])->name('estudios.informar');
// 5. Procesar y guardar el informe firmado (URL: /medico/estudios/{id}/informar)
Route::post('/estudios/{id}/informar', [MedicoController::class, 'guardarInforme'])->name('estudios.informar.guardar');

// 6. Visualizar archivos adjuntos y visor DICOM
Route::get('/estudios/{id}/archivos/{archivoId}', [MedicoController::class, 'verArchivo'])->name('estudios.archivos.ver');
Route::get('/estudios/{id}/dicom-viewer', [MedicoController::class, 'dicomViewer'])->name('estudios.dicom.viewer');
Route::post('/estudios/{id}/adjuntar-externo', [MedicoController::class, 'adjuntarEstudioExterno'])->name('estudios.adjuntar-externo');

// 7. Rechazar Estudio, devolverlo al técnico con un motivo (URL: /medico/estudios/{id}/rechazar)
Route::post('/estudios/{id}/rechazar', [MedicoController::class, 'rechazarEstudio'])->name('estudios.rechazar');

// 8. Editar Informe (URL: /medico/informes/{id})
Route::put('/informes/{id}', [MedicoController::class, 'updateInforme'])->name('informes.update');

// 9. Añadir Adenda (URL: /medico/estudios/{id}/adendas)
Route::post('/estudios/{id}/adendas', [MedicoController::class, 'guardarAdenda'])->name('adendas.store');

// 10. Dictado por voz médico inteligente (Whisper Local)
Route::post('/dictado/transcribir', [MedicoController::class, 'transcribirDictado'])
    ->middleware('throttle:10,1')
    ->name('dictado.transcribir');
Route::get('/dictado/estado', [MedicoController::class, 'estadoDictado'])->name('dictado.estado');
Route::post('/dictado/iniciar', [MedicoController::class, 'iniciarServicioDictado'])
    ->middleware('throttle:3,1')
    ->name('dictado.iniciar');

