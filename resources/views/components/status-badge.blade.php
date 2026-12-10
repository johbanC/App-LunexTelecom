@props(['status'])

@php
    [$label, $classes] = match ($status) {
        'received' => ['Recibida', 'bg-emerald-100 text-emerald-800 ring-emerald-200'],
        'expired' => ['Expirada', 'bg-slate-100 text-slate-600 ring-slate-200'],
        'cancelled' => ['Cancelada', 'bg-rose-100 text-rose-800 ring-rose-200'],
        default => ['Pendiente', 'bg-amber-100 text-amber-800 ring-amber-200'],
    };
@endphp

<span {{ $attributes->class(["inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset", $classes]) }}>{{ $label }}</span>
