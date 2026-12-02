@extends('layouts.app')

@section('titulo', 'Call Center - Informes Listos')

@section('contenido')
<div class="space-y-6">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm flex items-center gap-2 shadow-sm">
            <i class="fas fa-check-circle text-emerald-600"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg text-sm flex items-center gap-2 shadow-sm">
            <i class="fas fa-exclamation-circle text-red-600"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div>
        <h2 class="text-xl font-bold text-gray-800 tracking-tight">Informes Listos para Entregar</h2>
        <p class="text-xs text-gray-500 mt-0.5">Solo se muestran estudios ya firmados por el médico. Buscá por DNI para ubicar a un paciente puntual.</p>
    </div>

    @if($dni !== '' && ! $dniValido)
        <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg text-sm">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            Ingresá un DNI válido: solo números, entre 7 y 9 dígitos, sin puntos ni espacios.
        </div>
    @endif

    <form method="GET" action="{{ route('callcenter.informes') }}" class="w-full max-w-md flex flex-col sm:flex-row gap-2">
        <input type="text" name="dni" value="{{ $dni }}" placeholder="Buscar por DNI del paciente..."
               class="w-full min-h-11 sm:flex-1 border border-gray-300 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-brandPrimario/20 focus:border-brandPrimario focus:outline-none">
        <button type="submit"
                class="min-h-11 bg-brandPrimario hover:opacity-90 text-white px-4 py-2 rounded-xl text-sm font-bold shadow-sm">
            <i class="fas fa-search mr-1"></i> Buscar
        </button>
        @if($dni !== '')
            <a href="{{ route('callcenter.informes') }}"
               class="min-h-11 inline-flex items-center justify-center bg-gray-100 hover:bg-gray-200 text-gray-600 px-4 py-2 rounded-xl text-sm font-bold">
                Limpiar
            </a>
        @endif
    </form>

    <div class="hidden md:block bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="overflow-x-auto">
        <table class="w-full min-w-[700px] text-left">
            <thead class="bg-gray-50 text-xs text-gray-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Paciente</th>
                    <th class="px-4 py-3">DNI</th>
                    <th class="px-4 py-3">Tipo de Estudio</th>
                    <th class="px-4 py-3">Médico</th>
                    <th class="px-4 py-3">Fecha Firma</th>
                    <th class="px-4 py-3 text-end">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($informes as $informe)
                    <tr class="text-sm hover:bg-gray-50/60 transition-colors" x-data="{ modalAbierto: false }">
                        <td class="px-4 py-3 font-bold text-brandPrimario">{{ $informe->paciente_nombre }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $informe->paciente_dni }}</td>
                        <td class="px-4 py-3">{{ $informe->tipoEstudio->nombre ?? 'N/A' }}</td>
                        <td class="px-4 py-3">{{ $informe->medico->name ?? 'Sin asignar' }}</td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ $informe->firmado_at?->format('d/m/Y - H:i') ?? 'N/A' }}</td>
                        <td class="px-4 py-3 text-end space-x-1.5 whitespace-nowrap">
                            <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('paciente.informe', ['id' => $informe->id], now()->addDays(7)) }}"
                               target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-1 bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-full text-xs font-bold shadow-sm transition-all">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Ver / Imprimir</span>
                            </a>
                            <button @click="modalAbierto = true"
                                    class="bg-brandSecundario hover:opacity-90 text-white px-3 py-1.5 rounded-full text-xs font-bold shadow-sm">
                                <i class="fas fa-address-card mr-1"></i> Contacto
                            </button>

                            {{-- Modal con datos de contacto y envío del informe por correo --}}
                            <template x-teleport="body">
                                <div x-show="modalAbierto" x-cloak
                                     class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
                                    <div @click.outside="modalAbierto = false"
                                         class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden text-start border border-gray-100">

                                        <div class="bg-brandPrimario text-white px-5 py-4 flex justify-between items-center">
                                            <h3 class="font-bold text-sm">Datos de contacto del paciente</h3>
                                            <button @click="modalAbierto = false" class="text-white/70 hover:text-white text-lg leading-none">&times;</button>
                                        </div>

                                        <div class="p-6 space-y-4">
                                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 text-sm space-y-1.5">
                                                <p><i class="fas fa-user w-5 text-gray-400"></i> <strong>{{ $informe->paciente_nombre }}</strong></p>
                                                <p><i class="fas fa-id-card w-5 text-gray-400"></i> DNI: {{ $informe->paciente_dni }}</p>
                                                <p><i class="fas fa-phone w-5 text-gray-400"></i> {{ $informe->paciente_telefono ?? 'Sin teléfono cargado' }}</p>
                                                <p><i class="fas fa-envelope w-5 text-gray-400"></i> {{ $informe->paciente_email ?? 'Sin email cargado' }}</p>
                                                <p class="pt-1 border-t border-gray-200 mt-2 text-gray-600">
                                                    <i class="fas fa-file-medical w-5 text-gray-400"></i> {{ $informe->tipoEstudio->nombre ?? 'Estudio' }} — firmado por {{ $informe->medico->name ?? 'N/A' }}
                                                </p>
                                            </div>

                                            <p class="text-xs text-gray-500">
                                                Al confirmar, se enviará a <strong>{{ $informe->paciente_email ?? 'el email del paciente' }}</strong> un correo con el informe médico completo, para que no tenga que concurrir al hospital a retirarlo.
                                            </p>

                                            @if($informe->aviso_enviado_at)
                                                <p class="text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-3 py-2">
                                                    <i class="fas fa-check-circle mr-1"></i>
                                                    Informe enviado el {{ $informe->aviso_enviado_at->format('d/m/Y - H:i') }}.
                                                </p>
                                            @endif

                                            <form method="POST" action="{{ route('callcenter.informes.enviar', $informe->id) }}" class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                                                @csrf
                                                <button type="button" @click="modalAbierto = false"
                                                        class="px-4 py-2 rounded-lg text-xs font-semibold text-gray-600 hover:bg-gray-100">
                                                    Cerrar
                                                </button>
                                                @unless($informe->aviso_enviado_at)
                                                    @if($informe->paciente_email)
                                                        <button type="submit"
                                                                class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2 rounded-lg text-xs font-bold shadow-sm">
                                                            <i class="fas fa-paper-plane mr-1"></i> Enviar informe al paciente
                                                        </button>
                                                    @else
                                                        <span class="text-xs text-red-600 font-semibold self-center">
                                                            Sin email cargado
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="text-xs text-emerald-700 font-semibold self-center">
                                                        Aviso ya enviado
                                                    </span>
                                                @endunless
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-sm text-gray-400">
                            @if($dni !== '')
                                No se encontró ningún informe cerrado para el DNI "{{ $dni }}".
                            @else
                                Todavía no hay informes firmados en el sistema.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </div>
    </div>

    <div class="space-y-3 md:hidden">
        @forelse ($informes as $informe)
            <article class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm" x-data="{ modalAbierto: false }">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] font-mono text-gray-400">DNI {{ $informe->paciente_dni }}</p>
                        <h3 class="mt-1 break-words text-base font-bold leading-snug text-brandPrimario">{{ $informe->paciente_nombre }}</h3>
                    </div>
                    @if($informe->aviso_enviado_at)
                        <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-bold text-emerald-700">Enviado</span>
                    @else
                        <span class="shrink-0 rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-bold text-blue-700">Listo</span>
                    @endif
                </div>

                <div class="mt-3 space-y-2 border-t border-gray-100 pt-3 text-sm">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wide text-gray-400">Estudio</p>
                        <p class="font-medium text-gray-800">{{ $informe->tipoEstudio->nombre ?? 'N/A' }}</p>
                    </div>
                    <div class="flex items-start justify-between gap-3 text-xs">
                        <span class="text-gray-400">Médico</span>
                        <span class="text-right font-medium text-gray-700">{{ $informe->medico->name ?? 'Sin asignar' }}</span>
                    </div>
                    <div class="flex items-start justify-between gap-3 text-xs">
                        <span class="text-gray-400">Fecha de firma</span>
                        <time class="text-right text-gray-700">{{ $informe->firmado_at?->format('d/m/Y - H:i') ?? 'N/A' }}</time>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-2 min-[380px]:grid-cols-2">
                    <a href="{{ \Illuminate\Support\Facades\URL::signedRoute('paciente.informe', ['id' => $informe->id], now()->addDays(7)) }}"
                       target="_blank" rel="noopener noreferrer"
                       class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-bold text-white shadow-sm hover:bg-emerald-700">
                        <i class="fas fa-eye" aria-hidden="true"></i> Ver informe
                    </a>
                    <button type="button" @click="modalAbierto = true"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brandSecundario px-3 py-2 text-xs font-bold text-white shadow-sm hover:opacity-90">
                        <i class="fas fa-address-card" aria-hidden="true"></i> Contacto y envío
                    </button>
                </div>

                <template x-teleport="body">
                    <div x-show="modalAbierto" x-cloak
                         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-3 sm:p-4">
                        <div @click.outside="modalAbierto = false"
                             class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl border border-gray-100 bg-white text-start shadow-2xl">
                            <div class="flex items-center justify-between bg-brandPrimario px-4 py-3.5 text-white sm:px-5">
                                <h3 class="text-sm font-bold">Contacto del paciente</h3>
                                <button type="button" @click="modalAbierto = false" aria-label="Cerrar"
                                        class="rounded-lg px-2 py-1 text-xl leading-none text-white/80 hover:bg-white/10 hover:text-white">&times;</button>
                            </div>
                            <div class="space-y-4 p-4 sm:p-5">
                                <div class="space-y-2 rounded-xl border border-gray-200 bg-gray-50 p-3 text-sm">
                                    <p><strong>{{ $informe->paciente_nombre }}</strong></p>
                                    <p class="text-xs text-gray-600">DNI: {{ $informe->paciente_dni }}</p>
                                    <p class="break-all text-xs text-gray-600">{{ $informe->paciente_email ?? 'Sin email cargado' }}</p>
                                    <p class="text-xs text-gray-600">{{ $informe->paciente_telefono ?? 'Sin teléfono cargado' }}</p>
                                </div>
                                <p class="text-xs leading-relaxed text-gray-500">
                                    El informe médico se enviará al correo del paciente. Verificá que la dirección sea correcta antes de confirmar.
                                </p>
                                @if($informe->aviso_enviado_at)
                                    <p class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-800">
                                        Informe enviado el {{ $informe->aviso_enviado_at->format('d/m/Y - H:i') }}.
                                    </p>
                                @endif
                                <div class="flex flex-col-reverse gap-2 border-t border-gray-100 pt-3 sm:flex-row sm:justify-end">
                                    <button type="button" @click="modalAbierto = false"
                                            class="min-h-11 rounded-xl px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-100">Cerrar</button>
                                    @unless($informe->aviso_enviado_at)
                                        @if($informe->paciente_email)
                                            <form method="POST" action="{{ route('callcenter.informes.enviar', $informe->id) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="min-h-11 w-full rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow-sm hover:bg-emerald-700 sm:w-auto">
                                                    <i class="fas fa-paper-plane mr-1" aria-hidden="true"></i> Enviar informe
                                                </button>
                                            </form>
                                        @else
                                            <p class="self-center text-xs font-semibold text-red-600">Falta cargar el email</p>
                                        @endif
                                    @endunless
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </article>
        @empty
            <div class="rounded-2xl border border-gray-200 bg-white px-4 py-10 text-center text-sm text-gray-500 shadow-sm">
                @if($dni !== '')
                    No se encontró ningún informe cerrado para el DNI "{{ $dni }}".
                @else
                    Todavía no hay informes firmados en el sistema.
                @endif
            </div>
        @endforelse
    </div>

    <div class="mt-2">
        {{ $informes->links() }}
    </div>
</div>
@endsection