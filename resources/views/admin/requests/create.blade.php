@extends('layouts.admin')

@section('title', 'Nueva solicitud')

@section('content')
    @php
        $input = 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
        $v = fn ($key) => old($key, $prefill[$key] ?? '');
    @endphp

    <div class="mx-auto max-w-2xl">
        <h1 class="text-2xl font-semibold">Nueva solicitud de imágenes</h1>
        <p class="mt-1 mb-6 text-sm text-slate-500">Al crearla se genera un enlace único que le envías al cliente.</p>

        <form method="POST" action="{{ route('admin.requests.store') }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6">
            @csrf

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="customer_id" class="mb-1 block text-sm font-medium">ID del cliente <span class="text-rose-600">*</span></label>
                    <input id="customer_id" name="customer_id" value="{{ $v('customer_id') }}" required maxlength="100" class="{{ $input }}">
                    @error('customer_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ticket_number" class="mb-1 block text-sm font-medium">Número de ticket <span class="text-rose-600">*</span></label>
                    <input id="ticket_number" name="ticket_number" value="{{ $v('ticket_number') }}" required maxlength="50" class="{{ $input }}">
                    @error('ticket_number') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="expires_in_days" class="mb-1 block text-sm font-medium">El enlace vence en</label>
                    <select id="expires_in_days" name="expires_in_days" class="{{ $input }}">
                        @foreach ([1 => '1 día', 3 => '3 días', 7 => '7 días', 14 => '14 días', 30 => '30 días'] as $days => $label)
                            <option value="{{ $days }}" @selected((int) old('expires_in_days', 7) === $days)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <fieldset>
                <legend class="mb-1 block text-sm font-medium">¿Qué necesitas que te envíe el cliente?</legend>
                <p class="mb-2 text-xs text-slate-500">Marca lo que haga falta. El cliente lo verá traducido a inglés, hindi o español, según el idioma que elija en su página.</p>
                <div class="space-y-1 rounded-lg border border-slate-200 p-3">
                    @foreach (\App\Models\ImageRequest::PRESETS as $key => $preset)
                        <label class="flex cursor-pointer items-center gap-2 rounded px-1 py-1 text-sm hover:bg-slate-50">
                            <input type="checkbox" name="presets[]" value="{{ $key }}" @checked(in_array($key, (array) old('presets', []), true))
                                   class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            {{ $preset['label'] }}
                        </label>
                    @endforeach
                </div>
                @error('presets') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                @error('presets.*') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </fieldset>

            <div>
                <label for="note" class="mb-1 block text-sm font-medium">Otra instrucción (opcional)</label>
                <textarea id="note" name="note" rows="2" maxlength="500" class="{{ $input }}"
                          placeholder="Ej.: Please also send the photo with the machine turned on.">{{ old('note') }}</textarea>
                <p class="mt-1 text-xs text-slate-500">Esta sí se muestra tal cual, <strong>sin traducir</strong>, a todos los clientes. Úsala solo si lo anterior no alcanza y escríbela en inglés.</p>
                @error('note') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('admin.requests.index') }}" class="text-sm text-slate-500 hover:text-slate-800">Cancelar</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Crear y generar enlace</button>
            </div>
        </form>
    </div>
@endsection
