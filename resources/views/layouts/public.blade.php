<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('Lunex Telecom Support') }}</title>
    @vite(['resources/css/app.css', 'resources/js/upload.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-xl items-center justify-between gap-3 px-4 py-3">
            <span class="text-sm font-semibold">{{ __('Lunex Telecom Support') }}</span>
            <nav class="flex items-center gap-1 text-sm" aria-label="{{ __('Language') }}">
                @foreach (\App\Models\ImageRequest::LOCALES as $code => $name)
                    <a href="{{ request()->url() }}?lang={{ $code }}"
                       class="rounded-md px-2 py-1 {{ app()->getLocale() === $code ? 'bg-indigo-600 font-medium text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $name }}</a>
                @endforeach
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-xl px-4 py-6">
        @yield('content')
    </main>
</body>
</html>
