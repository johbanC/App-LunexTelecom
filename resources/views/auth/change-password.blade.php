<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cambiar contraseña · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-8 font-sans text-slate-900 antialiased">
    @php $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500'; @endphp
    <div class="w-full max-w-sm">
        <h1 class="mb-1 text-center text-xl font-semibold">{{ config('app.name') }}</h1>
        <p class="mb-6 text-center text-sm text-slate-500">
            @if ($forced)
                Estás usando una contraseña temporal. Elige una nueva para continuar.
            @else
                Cambiar contraseña
            @endif
        </p>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="mb-1 block text-sm font-medium">{{ $forced ? 'Contraseña temporal' : 'Contraseña actual' }}</label>
                <input id="current_password" name="current_password" type="password" required autofocus autocomplete="current-password" class="{{ $input }}">
                @error('current_password') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm font-medium">Nueva contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="{{ $input }}">
                <p class="mt-1 text-xs text-slate-500">Mínimo 8 caracteres, con letras y números.</p>
                @error('password') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium">Repite la nueva contraseña</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="{{ $input }}">
            </div>

            <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700">Guardar contraseña</button>
        </form>

        <div class="mt-4 text-center text-sm">
            @if ($forced)
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="text-slate-500 hover:text-slate-800">Salir</button>
                </form>
            @else
                <a href="{{ route('admin.requests.index') }}" class="text-slate-500 hover:text-slate-800">Volver</a>
            @endif
        </div>
    </div>
</body>
</html>
