@extends('layouts.admin')

@section('title', 'Acceso no permitido')

@section('content')
    <div class="mx-auto max-w-lg rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center">
        <h1 class="text-xl font-semibold text-amber-900">Acceso solo desde la oficina</h1>
        <p class="mt-2 text-sm text-amber-800">
            Esta herramienta solo se puede usar desde los puestos de trabajo autorizados. Desde esta conexión no tienes acceso.
            Si estás en la oficina y ves este mensaje, avísale al administrador.
        </p>
        <p class="mt-4 text-xs text-amber-700">Tu conexión: {{ $ip }}</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button class="text-sm text-amber-900 underline">Salir</button>
        </form>
    </div>
@endsection
