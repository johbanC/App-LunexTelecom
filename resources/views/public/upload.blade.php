@extends('layouts.public')

@section('content')
    @php
        $remaining = max(0, \App\Models\ImageRequest::MAX_FILES - $uploadedCount);
        $btn = 'flex items-center justify-center gap-2 rounded-xl px-4 py-4 text-base font-semibold shadow-sm active:scale-[0.99]';
    @endphp

    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold leading-tight">{{ __('Send us photos or videos of the problem') }}</h1>
            <p class="mt-2 inline-block rounded-full bg-slate-200 px-3 py-1 text-sm font-medium text-slate-700">
                {{ __('Ticket :number', ['number' => '#'.$req->ticket_number]) }}
            </p>
        </div>

        @if ($justSent && $uploadedCount > 0)
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                <p class="font-semibold text-emerald-900">✓ {{ __('Thank you! We received your files.') }}</p>
                <p class="mt-1 text-sm text-emerald-800">{{ __('Our team will review them and get back to you. You can add more files below if needed.') }}</p>
            </div>
        @endif

        @if ($req->hasInstructions())
            <div class="rounded-xl border border-indigo-100 bg-indigo-50 p-4">
                <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-indigo-700">{{ __('Message from our team') }}</p>
                @if ($req->presetTexts())
                    <ul class="list-disc space-y-1 pl-5 text-slate-800">
                        @foreach ($req->presetTexts() as $text)
                            <li>{{ __($text) }}</li>
                        @endforeach
                    </ul>
                @endif
                {{-- Free text written by the agent: shown exactly as typed, it is not translated. --}}
                @if ($req->note)
                    <p class="{{ $req->presetTexts() ? 'mt-2 ' : '' }}whitespace-pre-line text-slate-800">{{ $req->note }}</p>
                @endif
            </div>
        @endif

        @if ($remaining > 0)
            <form id="upload-form" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5" novalidate>
                <div class="space-y-1 text-sm text-slate-600">
                    <p>{{ __('Select photos or videos. You can add up to :max files in total.', ['max' => $remaining]) }}</p>
                    @if ($videosRemaining > 0)
                        <p class="text-slate-500">{{ __('Videos: up to :videos, each up to 100 MB. Short clips are best.', ['videos' => $videosRemaining]) }}</p>
                    @endif
                </div>

                {{-- "capture" opens the camera directly on phones; the gallery input lets them pick existing photos/videos. --}}
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="{{ $btn }} cursor-pointer bg-indigo-600 text-white hover:bg-indigo-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8a2 2 0 0 1 2-2h1.5l1.2-1.8A1 1 0 0 1 8.5 4h7a1 1 0 0 1 .8.2L17.5 6H19a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8Z"/><circle cx="12" cy="12.5" r="3.5"/></svg>
                        {{ __('Take a photo') }}
                        <input id="input-camera" type="file" accept="image/*" capture="environment" class="sr-only">
                    </label>
                    @if ($videosRemaining > 0)
                        <label class="{{ $btn }} cursor-pointer bg-rose-600 text-white hover:bg-rose-700">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="6" width="13" height="12" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="m15.5 10.5 6-3.5v10l-6-3.5"/></svg>
                            {{ __('Record a video') }}
                            <input id="input-video" type="file" accept="video/*" capture="environment" class="sr-only">
                        </label>
                    @endif
                    <label class="{{ $btn }} cursor-pointer border border-slate-300 bg-white text-slate-800 hover:bg-slate-50 {{ $videosRemaining > 0 ? 'sm:col-span-2' : '' }}">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.7"/><path stroke-linecap="round" stroke-linejoin="round" d="m21 16-5-5-8 9"/></svg>
                        {{ __('Choose from gallery') }}
                        <input id="input-gallery" type="file" accept="{{ $videosRemaining > 0 ? 'image/*,video/*' : 'image/*' }}" multiple class="sr-only">
                    </label>
                </div>

                <div id="preview-box" class="hidden">
                    <p class="mb-2 text-sm font-medium">{{ __('Files ready to send') }}</p>
                    <div id="preview-grid" class="grid grid-cols-3 gap-2 sm:grid-cols-4"></div>
                </div>

                <div>
                    <label for="note" class="mb-1 block text-sm font-medium">{{ __('Describe what you see (optional)') }}</label>
                    <textarea id="note" rows="3" maxlength="1000"
                              placeholder="{{ __('For example: the error appears when I turn on the machine') }}"
                              class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-base focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"></textarea>
                </div>

                <div id="upload-error" role="alert" class="hidden rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800"></div>

                <div id="progress" class="hidden">
                    <div class="h-2 overflow-hidden rounded-full bg-slate-200"><div id="progress-bar" class="h-full w-0 rounded-full bg-indigo-600 transition-all"></div></div>
                    <p id="progress-text" class="mt-2 text-center text-sm text-slate-600"></p>
                </div>

                <button id="submit-btn" type="submit" disabled
                        class="w-full rounded-xl bg-emerald-600 px-4 py-4 text-base font-semibold text-white shadow-sm hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300">
                    {{ __('Send files') }}
                </button>

                <noscript><p class="text-sm text-rose-700">{{ __('Please turn on JavaScript to upload files.') }}</p></noscript>
            </form>

            @php
                $uploadConfig = [
                    'url' => route('public.store', $req->uuid),
                    'pageUrl' => route('public.show', $req->uuid),
                    'csrf' => csrf_token(),
                    'lang' => $lang,
                    'remaining' => $remaining,
                    'videosRemaining' => $videosRemaining,
                    'maxVideoMb' => intdiv(\App\Http\Controllers\PublicUploadController::MAX_VIDEO_KB, 1024),
                    'i18n' => [
                        'remove' => __('Remove'),
                        'preparing' => __('Preparing files…'),
                        'sending' => __('Sending… :percent%'),
                        'failed' => __('Something went wrong. Please check your connection and try again.'),
                        'onlyMedia' => __('Only photos and videos are accepted (JPG, PNG, WEBP, HEIC, MP4, MOV or WEBM).'),
                        'maxReached' => __('You have reached the maximum number of files.'),
                        'maxVideos' => __('You can send up to :max videos.', ['max' => \App\Models\ImageRequest::MAX_VIDEOS]),
                        'tooLarge' => __('Each photo must be smaller than 15 MB and each video smaller than 100 MB.'),
                    ],
                ];
            @endphp
            <script type="application/json" id="upload-config">{!! json_encode($uploadConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
        @else
            <div class="rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-700">{{ __('You have reached the maximum number of files.') }}</div>
        @endif

        @if ($uploadedCount > 0)
            <p class="text-center text-sm text-slate-500">{{ __('Files sent so far: :count of :max', ['count' => $uploadedCount, 'max' => \App\Models\ImageRequest::MAX_FILES]) }}</p>
        @endif

        <p class="pt-2 text-center text-xs text-slate-400">🔒 {{ __('Your files are sent securely and only our support team can see them.') }}</p>
    </div>
@endsection
