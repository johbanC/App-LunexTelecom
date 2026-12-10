@extends('layouts.admin')

@section('title', 'Ticket #'.$req->ticket_number)

@section('content')
    @php $display = $req->displayStatus(); @endphp

    <div class="mb-6">
        <a href="{{ route('admin.requests.index') }}" class="text-sm text-slate-500 hover:text-slate-800">← Solicitudes</a>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold">Ticket #{{ $req->ticket_number }}</h1>
            <x-status-badge :status="$display" />
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Left: link + details --}}
        <div class="space-y-6 lg:col-span-1">
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Enlace para el cliente</h2>

                @if ($req->isOpen())
                    <input id="link" readonly value="{{ $req->publicUrl() }}"
                           class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-700" onclick="this.select()">
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" data-copy="#link" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-indigo-700">Copiar enlace</button>
                        <button type="button" data-copy-text="{{ $req->shareMessage() }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Copiar mensaje</button>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">Vence el {{ $req->expires_at->format('d/m/Y H:i') }} ({{ $req->expires_at->diffForHumans() }}).</p>
                @else
                    <p class="text-sm text-slate-600">
                        {{ $display === 'cancelled' ? 'La solicitud fue cancelada y el enlace ya no funciona.' : 'El enlace expiró el '.$req->expires_at->format('d/m/Y H:i').'.' }}
                    </p>
                @endif

                <div class="mt-4 border-t border-slate-100 pt-3 text-sm">
                    @if ($req->wasOpened())
                        <p class="flex items-center gap-1.5 font-medium text-emerald-700"><span class="h-2 w-2 rounded-full bg-emerald-500"></span> El cliente ya abrió el enlace</p>
                        <p class="mt-1 text-xs text-slate-500">
                            Primera vez: {{ $req->firstOpenedAt()->format('d/m/Y H:i') }}
                            @if ($req->last_opened_at && $req->last_opened_at->gt($req->firstOpenedAt()->copy()->addMinutes(1)))
                                · Última vez: {{ $req->last_opened_at->format('d/m/Y H:i') }}
                            @endif
                            @if ($req->open_count > 1)
                                · {{ $req->open_count }} visitas
                            @endif
                        </p>
                    @else
                        <p class="flex items-center gap-1.5 font-medium text-slate-600"><span class="h-2 w-2 rounded-full bg-slate-300"></span> El cliente aún no ha abierto el enlace</p>
                        @if ($req->isOpen())
                            <p class="mt-1 text-xs text-slate-500">Creado {{ $req->created_at->diffForHumans() }}. Si pasa mucho tiempo, vuelve a enviárselo.</p>
                        @endif
                    @endif
                </div>

                <div class="mt-4 flex gap-3 border-t border-slate-100 pt-4 text-sm">
                    @if (! $req->isOpen())
                        <form method="POST" action="{{ route('admin.requests.reopen', $req) }}">@csrf
                            <button class="text-indigo-700 hover:underline">Reactivar 7 días</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.requests.reopen', $req) }}">@csrf
                            <button class="text-indigo-700 hover:underline">Extender 7 días</button>
                        </form>
                        <form method="POST" action="{{ route('admin.requests.cancel', $req) }}" onsubmit="return confirm('¿Cancelar la solicitud? El enlace dejará de funcionar.')">@csrf
                            <button class="text-rose-600 hover:underline">Cancelar solicitud</button>
                        </form>
                    @endif
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-slate-500">Datos</h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">ID del cliente</dt><dd class="font-medium">{{ $req->customer_id }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Creada</dt><dd>{{ $req->created_at->format('d/m/Y H:i') }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Por</dt><dd>{{ $req->creator?->name }}</dd></div>
                    @if ($req->received_at)
                        <div class="flex justify-between gap-4"><dt class="text-slate-500">Primera subida</dt><dd>{{ $req->received_at->format('d/m/Y H:i') }}</dd></div>
                    @endif
                </dl>
                @if ($req->note)
                    <div class="mt-4 border-t border-slate-100 pt-3">
                        <p class="mb-1 text-xs font-medium text-slate-500">Instrucción enviada</p>
                        <p class="whitespace-pre-line text-sm text-slate-700">{{ $req->note }}</p>
                    </div>
                @endif
            </section>
        </div>

        {{-- Right: images --}}
        <div class="lg:col-span-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-500">
                        Archivos recibidos ({{ $req->uploads->count() }}/{{ \App\Models\ImageRequest::MAX_FILES }})
                    </h2>
                    @if ($req->uploads->isNotEmpty())
                        <a href="{{ route('admin.uploads.zip', $req) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">Descargar todas (ZIP)</a>
                    @endif
                </div>

                @if ($req->customer_note)
                    <div class="mb-4 rounded-lg border border-indigo-100 bg-indigo-50 px-4 py-3">
                        <p class="mb-1 text-xs font-medium text-indigo-700">Nota del cliente</p>
                        <p class="whitespace-pre-line text-sm text-slate-800">{{ $req->customer_note }}</p>
                    </div>
                @endif

                @if ($req->uploads->isEmpty())
                    <div class="rounded-lg border border-dashed border-slate-300 px-4 py-12 text-center text-sm text-slate-500">
                        Aún no hay archivos. Cuando el cliente suba fotos o videos aparecerán aquí; recarga la página para verlos.
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                        @foreach ($req->uploads as $upload)
                            <figure class="group overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                @if ($upload->isVideo())
                                    {{-- Plays right here; the browser asks for byte ranges, which the file route supports. --}}
                                    <video controls playsinline preload="metadata" class="aspect-square w-full bg-black object-contain">
                                        <source src="{{ route('admin.uploads.show', [$req, $upload]) }}" type="{{ $upload->mime_type }}">
                                        Tu navegador no puede reproducir este video; usa «Bajar».
                                    </video>
                                @else
                                    <a href="{{ route('admin.uploads.show', [$req, $upload]) }}" target="_blank" rel="noopener">
                                        <img src="{{ route('admin.uploads.show', [$req, $upload]) }}" alt="{{ $upload->original_name }}" loading="lazy"
                                             class="aspect-square w-full object-cover" onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'flex aspect-square items-center justify-center text-xs text-slate-500',textContent:'Sin vista previa'}))">
                                    </a>
                                @endif
                                <figcaption class="flex items-center justify-between gap-2 px-3 py-2 text-xs text-slate-500">
                                    <span class="truncate" title="{{ $upload->original_name }}">
                                        {{ $upload->isVideo() ? 'Video · ' : '' }}{{ $upload->created_at->format('d/m H:i') }} ·
                                        {{ $upload->size >= 1048576 ? number_format($upload->size / 1048576, 1).' MB' : number_format($upload->size / 1024, 0).' KB' }}
                                    </span>
                                    <span class="flex shrink-0 gap-2">
                                        <a href="{{ route('admin.uploads.download', [$req, $upload]) }}" class="text-indigo-700 hover:underline">Bajar</a>
                                        <form method="POST" action="{{ route('admin.uploads.destroy', [$req, $upload]) }}" onsubmit="return confirm('¿Eliminar este archivo?')">
                                            @csrf @method('DELETE')
                                            <button class="text-rose-600 hover:underline">Borrar</button>
                                        </form>
                                    </span>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-copy], [data-copy-text]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const text = btn.dataset.copyText ?? document.querySelector(btn.dataset.copy).value;
                try { await navigator.clipboard.writeText(text); } catch { const i = document.querySelector('#link'); i.select(); document.execCommand('copy'); }
                const old = btn.textContent;
                btn.textContent = '¡Copiado!';
                setTimeout(() => (btn.textContent = old), 1500);
            });
        });
    </script>
@endsection
