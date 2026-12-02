{{--
    Sidebar compartido por todos los roles. Cambia sus links según
    auth()->user()->role -nunca según qué URL estás mirando-, así que
    lo que ves acá siempre refleja fielmente con qué usuario estás
    logueado en este momento.
--}}
<aside x-data="{ menuAbierto: false }" class="w-full md:w-56 bg-white border-b md:border-b-0 md:border-r border-gray-200 p-3 md:p-4 shrink-0 flex flex-col">
    <div class="flex items-center justify-between gap-3 mb-2 md:mb-6">
        <img src="{{ asset('images/logo-hu-uso-diario.png') }}" alt="Hospital Universitario" class="h-8 md:h-10 w-auto max-w-[70%] object-contain object-left">
        <button type="button" @click="menuAbierto = !menuAbierto" :aria-expanded="menuAbierto.toString()"
                aria-controls="navegacion-principal"
                class="md:hidden inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-bold text-brandPrimario shadow-sm active:bg-blue-50">
            <i class="fas fa-bars" aria-hidden="true"></i>
            <span x-text="menuAbierto ? 'Cerrar' : 'Menú'">Menú</span>
        </button>
    </div>

    <nav id="navegacion-principal" :class="menuAbierto ? 'flex' : 'hidden'"
         class="flex-col gap-1 md:flex md:space-y-1 md:gap-0">
        @if (auth()->user() && auth()->user()->role === 'tecnico')
            <a href="{{ route('tecnico.estudios.index') }}"
                class="flex items-center px-3 py-3 md:py-2 rounded-lg text-sm font-bold {{ request()->routeIs('tecnico.*') ? 'text-brandPrimario bg-blue-50' : 'text-gray-600 hover:bg-gray-50' }}">
                <i class="fas fa-upload w-5 text-center mr-2"></i>
                Mis Estudios
            </a>
        @endif

        @if (auth()->user() && auth()->user()->role === 'medico')
            <a href="{{ route('medico.estudios.index') }}"
                class="flex items-center px-3 py-3 md:py-2 rounded-lg text-sm font-bold {{ request()->routeIs('medico.estudios.index') ? 'text-brandPrimario bg-blue-50' : 'text-gray-600 hover:bg-gray-50' }}">
                <i class="fas fa-stethoscope w-5 text-center mr-2"></i>
                Worklist Médico
            </a>
            <a href="{{ route('medico.mis-informes') }}"
                class="flex items-center px-3 py-3 md:py-2 rounded-lg text-sm font-bold {{ request()->routeIs('medico.mis-informes') ? 'text-brandPrimario bg-blue-50' : 'text-gray-600 hover:bg-gray-50' }}">
                <i class="fas fa-file-signature w-5 text-center mr-2"></i>
                Mis Informes
            </a>
        @endif

        @if (auth()->user() && auth()->user()->role === 'rrhh')
            <a href="{{ route('rrhh.dashboard') }}"
                class="flex items-center px-3 py-3 md:py-2 rounded-lg text-sm font-bold {{ request()->routeIs('rrhh.dashboard') ? 'text-brandPrimario bg-blue-50' : 'text-gray-600 hover:bg-gray-50' }}">
                <i class="fas fa-chart-pie w-5 text-center mr-2"></i>
                Dashboard Productividad
            </a>
            <a href="{{ route('rrhh.especialidades') }}"
                class="flex items-center px-3 py-3 md:py-2 rounded-lg text-sm font-bold {{ request()->routeIs('rrhh.especialidades') || request()->routeIs('rrhh.medicos*') ? 'text-brandPrimario bg-blue-50' : 'text-gray-600 hover:bg-gray-50' }}">
                <i class="fas fa-folder-open w-5 text-center mr-2"></i>
                Especialidades
            </a>
            <a href="{{ route('rrhh.archivo') }}"
                class="flex items-center px-3 py-3 md:py-2 rounded-lg text-sm font-bold {{ request()->routeIs('rrhh.archivo*') ? 'text-brandPrimario bg-blue-50' : 'text-gray-600 hover:bg-gray-50' }}">
                <i class="fas fa-archive w-5 text-center mr-2"></i>
                Archivo General
            </a>
        @endif

        @if (auth()->user() && auth()->user()->role === 'callcenter')
            <a href="{{ route('callcenter.informes') }}"
                class="flex items-center px-3 py-3 md:py-2 rounded-lg text-sm font-bold {{ request()->routeIs('callcenter.*') ? 'text-brandPrimario bg-blue-50' : 'text-gray-600 hover:bg-gray-50' }}">
                <i class="fas fa-headset w-5 text-center mr-2"></i>
                Informes Listos
            </a>
        @endif
    </nav>

    <!-- Logout -->
    <div :class="menuAbierto ? 'block' : 'hidden'"
         class="mt-2 pt-3 border-t border-gray-200 md:mt-auto md:block md:pt-4">
        @if(auth()->user())
            <p class="px-3 text-[11px] text-gray-400 font-semibold uppercase tracking-wide mb-1">
                {{ \App\Enums\RolUsuario::tryFrom(auth()->user()->role)?->label() ?? auth()->user()->role }}
                @if(auth()->user()->role === 'medico' && auth()->user()->especialidad)
                    <span class="block text-[10px] text-[#003764] font-medium capitalize">
                        {{ auth()->user()->especialidad->nombre }}
                    </span>
                @endif
            </p>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="flex items-center w-full px-3 py-3 md:py-2 rounded-lg text-sm font-bold text-red-600 hover:bg-red-50 transition">
                <i class="fas fa-sign-out-alt w-5 text-center mr-2"></i>
                Cerrar Sesión
            </button>
        </form>
    </div>
</aside>