@extends('layouts.admin')

@section('title', 'Seguridad')

@section('content')
    @php
        $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
        $proxyHint = $forwardedFor && $remoteAddr !== $currentIp;
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-semibold">Seguridad</h1>
        <p class="mt-1 text-sm text-slate-500">Desde qué conexiones pueden entrar los agentes. Los administradores siempre pueden entrar desde cualquier lugar.</p>
    </div>

    @if ($ips->isEmpty())
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <strong>Restricción desactivada.</strong> Mientras la lista esté vacía, los agentes pueden entrar desde cualquier lugar.
            En cuanto agregues una IP, solo podrán entrar desde las de la lista.
        </div>
    @else
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
            <strong>Restricción activa.</strong> Los agentes solo pueden entrar desde las conexiones de la lista ({{ $ips->count() }}).
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-1">
            <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Agregar IP</h2>

            <form method="POST" action="{{ route('admin.security.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="ip" class="mb-1 block text-sm font-medium">IP o rango <span class="text-rose-600">*</span></label>
                    <input id="ip" name="ip" value="{{ old('ip') }}" required maxlength="50" placeholder="203.0.113.7  o  203.0.113.0/24" class="{{ $input }}">
                    @error('ip') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="label" class="mb-1 block text-sm font-medium">Nombre (opcional)</label>
                    <input id="label" name="label" value="{{ old('label') }}" maxlength="100" placeholder="Ej.: Oficina principal" class="{{ $input }}">
                    @error('label') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <button class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Agregar</button>
            </form>

            <div class="mt-5 border-t border-slate-100 pt-4 text-sm">
                <p class="text-slate-500">Tu conexión ahora mismo:</p>
                <p class="mt-1 font-mono text-base font-semibold">{{ $currentIp }}</p>
                <button type="button" data-fill-ip="{{ $currentIp }}" class="mt-2 text-indigo-700 hover:underline">Usar esta IP en el formulario</button>
                <p class="mt-3 text-xs text-slate-500">
                    Para registrar la oficina, abre este panel <strong>desde un computador de la oficina</strong> y usa el botón de arriba.
                    Las oficinas suelen tener una IP pública fija; pídele a quien administra la red que te la confirme.
                </p>
                @if ($proxyHint)
                    <p class="mt-3 rounded-lg border border-amber-200 bg-amber-50 p-2 text-xs text-amber-900">
                        Ojo: el servidor recibe tu conexión a través de un intermediario ({{ $remoteAddr }}; reenviado: {{ $forwardedFor }}).
                        Si la IP de arriba no es la tuya, hay que configurar <code>TRUSTED_PROXIES</code> en el servidor antes de confiar en esta lista.
                    </p>
                @endif
            </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white lg:col-span-2">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">IP o rango</th>
                        <th class="px-4 py-3">Nombre</th>
                        <th class="hidden px-4 py-3 md:table-cell">Agregada</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($ips as $entry)
                        <tr>
                            <td class="px-4 py-3 font-mono">
                                {{ $entry->ip }}
                                @if (\Symfony\Component\HttpFoundation\IpUtils::checkIp($currentIp, $entry->ip))
                                    <span class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 font-sans text-xs text-emerald-800">tu conexión</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $entry->label ?? '—' }}</td>
                            <td class="hidden px-4 py-3 text-slate-500 md:table-cell">{{ $entry->created_at->format('d/m/Y') }}@if ($entry->creator) · {{ $entry->creator->name }}@endif</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.security.destroy', $entry) }}" onsubmit="return confirm('¿Quitar {{ $entry->ip }} de la lista? Los agentes dejarán de poder entrar desde esa conexión.')">
                                    @csrf @method('DELETE')
                                    <button class="text-rose-600 hover:underline">Quitar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">Aún no hay IP registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>

    <script>
        document.querySelectorAll('[data-fill-ip]').forEach((btn) =>
            btn.addEventListener('click', () => {
                const field = document.getElementById('ip');
                field.value = btn.dataset.fillIp;
                field.focus();
            }));
    </script>
@endsection
