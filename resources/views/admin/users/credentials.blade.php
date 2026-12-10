@extends('layouts.admin')

@section('title', $created ? 'Usuario creado' : 'Contraseña restablecida')

@section('content')
    @php
        $loginUrl = route('login');
        $message = "Hola {$user->name}, ya tienes acceso a Lunex Evidencias.\n\nEnlace: {$loginUrl}\nCorreo: {$user->email}\nContraseña temporal: {$password}\n\nAl entrar por primera vez el sistema te pedirá elegir tu propia contraseña.";
    @endphp

    <div class="mx-auto max-w-lg">
        <h1 class="text-2xl font-semibold">{{ $created ? 'Usuario creado' : 'Contraseña restablecida' }}</h1>

        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Esta contraseña <strong>solo se muestra ahora</strong>. Cópiala y envíasela a {{ $user->name }} por un canal privado.
            Si la pierdes, usa «Restablecer contraseña» para generar otra.
        </div>

        <div class="mt-4 space-y-3 rounded-2xl border border-slate-200 bg-white p-6">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Nombre</dt><dd class="font-medium">{{ $user->name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Correo</dt><dd>{{ $user->email }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Rol</dt><dd>{{ $user->is_admin ? 'Administrador' : 'Agente' }}</dd></div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-500">Contraseña temporal</dt>
                    <dd><code id="temp-password" class="rounded bg-slate-100 px-2 py-1 font-mono text-base font-semibold tracking-wide">{{ $password }}</code></dd>
                </div>
            </dl>

            <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                <button type="button" data-copy="{{ $message }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-indigo-700">Copiar mensaje con el acceso</button>
                <button type="button" data-copy="{{ $password }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Copiar solo la contraseña</button>
            </div>
        </div>

        <div class="mt-6 flex justify-between text-sm">
            <a href="{{ route('admin.users.index') }}" class="text-slate-500 hover:text-slate-800">← Volver a usuarios</a>
            @if ($created)
                <a href="{{ route('admin.users.create') }}" class="text-indigo-700 hover:underline">Crear otro usuario</a>
            @endif
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-copy]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const text = btn.dataset.copy;
                try {
                    await navigator.clipboard.writeText(text);
                } catch {
                    const ta = Object.assign(document.createElement('textarea'), { value: text });
                    document.body.append(ta); ta.select(); document.execCommand('copy'); ta.remove();
                }
                const old = btn.textContent;
                btn.textContent = '¡Copiado!';
                setTimeout(() => (btn.textContent = old), 1500);
            });
        });
    </script>
@endsection
