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
                    <label for="customer_name" class="mb-1 block text-sm font-medium">Nombre del cliente</label>
                    <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" maxlength="150" class="{{ $input }}">
                    @error('customer_name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="customer_phone" class="mb-1 block text-sm font-medium">Teléfono</label>
                    <input id="customer_phone" name="customer_phone" value="{{ old('customer_phone') }}" maxlength="30" inputmode="tel" class="{{ $input }}">
                    @error('customer_phone') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="locale" class="mb-1 block text-sm font-medium">Idioma de la página del cliente</label>
                    <select id="locale" name="locale" class="{{ $input }}">
                        @foreach (\App\Models\ImageRequest::LOCALES as $code => $name)
                            <option value="{{ $code }}" @selected(old('locale', 'en') === $code)>{{ $name }}</option>
                        @endforeach
                    </select>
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

            <div>
                <label for="note" class="mb-1 block text-sm font-medium">Instrucción para el cliente</label>
                <textarea id="note" name="note" rows="3" maxlength="500" class="{{ $input }}"
                          placeholder="Ej.: Please send a photo of the error message and of the back label of the device.">{{ old('note') }}</textarea>
                <p class="mt-1 text-xs text-slate-500">Se muestra tal cual en la página del cliente. Escríbela en el idioma que elegiste arriba.</p>
                @error('note') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('admin.requests.index') }}" class="text-sm text-slate-500 hover:text-slate-800">Cancelar</a>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Crear y generar enlace</button>
            </div>
        </form>
    </div>
@endsection
