@extends('layouts.public')

@section('content')
    <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center">
        <h1 class="text-xl font-semibold">
            {{ $reason === 'expired' ? __('This link has expired') : __('This request was cancelled') }}
        </h1>
        <p class="mt-3 text-sm text-slate-600">
            {{ $reason === 'expired' ? __('Please contact our support team and ask for a new link.') : __('Please contact our support team if you still need to send photos.') }}
        </p>
    </div>
@endsection
