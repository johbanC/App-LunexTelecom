@extends('layouts.admin')

@section('title', 'Solicitudes')

@section('content')
    @php
        $tabs = ['' => 'Todas', 'pending' => 'Pendientes', 'unopened' => 'Sin abrir', 'received' => 'Recibidas', 'expired' => 'Expiradas', 'cancelled' => 'Canceladas'];
    @endphp

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold">Solicitudes de imágenes</h1>
            <p class="mt-1 text-sm text-slate-500">Cada solicitud genera un enlace para que el cliente suba fotos o videos del error.</p>
        </div>
        <form method="GET" class="flex gap-2">
            @if ($status) <input type="hidden" name="status" value="{{ $status }}"> @endif
            <input type="search" name="q" value="{{ $term }}" placeholder="Buscar ticket o ID de cliente"
                   class="w-64 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            <button class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm hover:bg-slate-50">Buscar</button>
        </form>
    </div>

    <div class="mb-4 flex flex-wrap gap-1 border-b border-slate-200">
        @foreach ($tabs as $key => $label)
            @php $active = ($status ?? '') === $key; @endphp
            <a href="{{ route('admin.requests.index', array_filter(['status' => $key ?: null, 'q' => $term])) }}"
               class="-mb-px border-b-2 px-3 py-2 text-sm {{ $active ? 'border-indigo-600 font-medium text-indigo-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                {{ $label }} <span class="ml-1 rounded-full bg-slate-100 px-1.5 text-xs text-slate-600">{{ $counts[$key ?: 'all'] }}</span>
            </a>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Ticket</th>
                    <th class="px-4 py-3">ID del cliente</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3">Enlace</th>
                    <th class="px-4 py-3">Archivos</th>
                    <th class="hidden px-4 py-3 md:table-cell">Creada</th>
                    <th class="hidden px-4 py-3 md:table-cell">Agente</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($requests as $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium">
                            <a href="{{ route('admin.requests.show', $r) }}" class="text-indigo-700 hover:underline">#{{ $r->ticket_number }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $r->customer_id }}</td>
                        <td class="px-4 py-3"><x-status-badge :status="$r->displayStatus()" /></td>
                        <td class="px-4 py-3">
                            @if ($r->wasOpened())
                                <span class="inline-flex items-center gap-1.5 text-emerald-700" title="Primera vez: {{ $r->firstOpenedAt()->format('d/m/Y H:i') }}">
                                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span> Abierto
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 text-slate-500" title="El cliente aún no ha abierto el enlace">
                                    <span class="h-2 w-2 rounded-full bg-slate-300"></span> Sin abrir
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $r->uploads_count }}</td>
                        <td class="hidden px-4 py-3 text-slate-500 md:table-cell" title="{{ $r->created_at }}">{{ $r->created_at->diffForHumans() }}</td>
                        <td class="hidden px-4 py-3 text-slate-500 md:table-cell">{{ $r->creator?->name }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.requests.show', $r) }}" class="text-sm text-indigo-700 hover:underline">Abrir</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-12 text-center text-slate-500">No hay solicitudes todavía.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $requests->links() }}</div>
@endsection
