<!DOCTYPE html>
<html lang="es" class="min-h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('images/Solo-logo-hu-uso-diario.png') }}">
    <title>@yield('titulo', 'ReportFlow') · Hospital Universitario</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-gray-50 font-sans text-brandTexto">
    <div class="min-h-screen w-full flex flex-col md:h-screen md:flex-row">
        @include('components.sidebar')

        <main class="min-w-0 flex-1 flex flex-col md:overflow-y-auto">
            <header class="bg-brandPrimario text-white min-h-16 flex items-center justify-between gap-3 px-4 py-3 sm:px-6 md:h-16 md:py-0 shrink-0 shadow-md">
                <h1 class="min-w-0 text-sm leading-tight sm:text-lg font-black tracking-tight break-words">@yield('titulo', 'ReportFlow')</h1>
                @include('components.usuario-menu')
            </header>

            @if (session('status'))
                <div class="m-4 mb-0 sm:m-6 sm:mb-0 bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm rounded-lg px-4 py-3">
                    {{ session('status') }}
                </div>
            @endif

            <div class="min-w-0 p-3 sm:p-6">
                @yield('contenido')
            </div>
        </main>
    </div>
</body>
</html>