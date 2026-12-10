@extends('layouts.admin')

@section('title', 'Usuarios')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Usuarios</h1>
            <p class="mt-1 text-sm text-slate-500">Compañeros que pueden entrar al panel y crear solicitudes de imágenes.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Nuevo usuario</a>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Nombre</th>
                    <th class="px-4 py-3">Correo</th>
                    <th class="px-4 py-3">Rol</th>
                    <th class="px-4 py-3">Contraseña</th>
                    <th class="hidden px-4 py-3 md:table-cell">Creado</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium">
                            {{ $user->name }}
                            @if ($user->is(auth()->user())) <span class="ml-1 text-xs font-normal text-slate-400">(tú)</span> @endif
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $user->email }}</td>
                        <td class="px-4 py-3">
                            @if ($user->is_admin)
                                <span class="inline-flex rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800 ring-1 ring-inset ring-indigo-200">Administrador</span>
                            @else
                                <span class="text-slate-600">Agente</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($user->must_change_password)
                                <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-200">Temporal: aún no la cambia</span>
                            @else
                                <span class="text-slate-500">Definida por el usuario</span>
                            @endif
                        </td>
                        <td class="hidden px-4 py-3 text-slate-500 md:table-cell">{{ $user->created_at->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-right">
                            @unless ($user->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.users.reset', $user) }}"
                                      onsubmit="return confirm('¿Generar una contraseña temporal nueva para {{ $user->name }}? Se cerrará su sesión y la anterior dejará de funcionar.')">
                                    @csrf
                                    <button class="text-indigo-700 hover:underline">Restablecer contraseña</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
