<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Solicitudes de imágenes') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ route('admin.requests.index') }}" class="text-base font-semibold text-slate-900">
                {{ config('app.name') }}
            </a>
            <nav class="flex items-center gap-4 text-sm">
                <a href="{{ route('admin.requests.index') }}" class="text-slate-600 hover:text-slate-900">Solicitudes</a>
                @if (auth()->user()->is_admin)
                    <a href="{{ route('admin.users.index') }}" class="text-slate-600 hover:text-slate-900">Usuarios</a>
                    <a href="{{ route('admin.security.index') }}" class="text-slate-600 hover:text-slate-900">Seguridad</a>
                @endif
                <a href="{{ route('admin.requests.create') }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 font-medium text-white hover:bg-indigo-700">Nueva solicitud</a>
                <a href="{{ route('password.change') }}" class="hidden text-slate-400 hover:text-slate-700 sm:inline" title="Cambiar contraseña">{{ auth()->user()->name }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-slate-500 hover:text-slate-900">Salir</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif

        @yield('content')
    </main>
</body>
</html>
