{{-- Placeholder simple; el logout completo con su ruta lo define la dupla de Auth --}}
<span class="max-w-[40%] shrink-0 truncate text-right text-xs text-white/80 sm:max-w-none">
    {{ auth()->user()->name ?? 'Usuario' }}
</span>