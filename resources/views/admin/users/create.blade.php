@extends('layouts.admin')

@section('title', 'Nuevo usuario')

@section('content')
    @php $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500'; @endphp

    <div class="mx-auto max-w-lg">
        <h1 class="text-2xl font-semibold">Nuevo usuario</h1>
        <p class="mt-1 mb-6 text-sm text-slate-500">El sistema genera una contraseña temporal y te la muestra una sola vez. El usuario deberá cambiarla al entrar.</p>

        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6">
            @csrf

            <div>
                <label for="name" class="mb-1 block text-sm font-medium">Nombre <span class="text-rose-600">*</span></label>
                <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" autofocus class="{{ $input }}">
                @error('name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="email" class="mb-1 block text-sm font-medium">Correo <span class="text-rose-600">*</span></label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" class="{{ $input }}">
                @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" name="is_admin" value="1" @checked(old('is_admin')) class="mt-0.5 rounded border-slate-300">
                <span>
                    <span class="font-medium">Es administrador</span>
                    <span class="block text-slate-500">Puede crear usuarios y restablecer contraseñas. Déjalo sin marcar para un agente normal.</span>
                </span>
            </label>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('admin.users.index') }}" class="text-sm text-slate-500 hover:text-slate-800">Cancelar</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Crear usuario</button>
            </div>
        </form>
    </div>
@endsection
