<?php

namespace App\Http\Controllers;

use App\Models\ImageRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PublicUploadController extends Controller
{
    /** Types accepted from customers. Detected from file content, not from the extension. */
    private const IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/heic', 'image/heif'];

    /** mp4/m4v (Android, iPhone), quicktime (.mov from iPhone), webm (desktop browsers), 3gpp (older Android). */
    private const VIDEO_MIMES = ['video/mp4', 'video/x-m4v', 'video/quicktime', 'video/webm', 'video/3gpp'];

    public const MAX_IMAGE_KB = 15360;  // 15 MB

    public const MAX_VIDEO_KB = 102400; // 100 MB

    public function show(Request $request, string $uuid)
    {
        $imageRequest = ImageRequest::where('uuid', $uuid)->firstOrFail();
        $this->applyLocale($request);

        if ($this->isRealVisit($request)) {
            $imageRequest->recordOpen();
        }

        if ($imageRequest->status === ImageRequest::STATUS_CANCELLED) {
            return response()->view('public.unavailable', ['reason' => 'cancelled'], 410);
        }

        // A link that already received photos stays viewable (customer can see what was sent),
        // but an expired one with no way to add more is shown as expired.
        if ($imageRequest->isExpired()) {
            return response()->view('public.unavailable', ['reason' => 'expired'], 410);
        }

        return view('public.upload', [
            'req' => $imageRequest,
            'uploadedCount' => $imageRequest->uploads()->count(),
            'videosRemaining' => $imageRequest->remainingVideoSlots(),
            'justSent' => $request->boolean('sent'),
            'lang' => App::getLocale(),
        ]);
    }

    /**
     * Only a person's browser counts as "opened": not link previews (SMS/WhatsApp/iMessage fetch the page to
     * draw a card), crawlers, HEAD checks, the redirect after an upload, or an agent testing the link while signed in.
     */
    private function isRealVisit(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->boolean('sent') || $request->user()) {
            return false;
        }

        $agent = (string) $request->userAgent();

        return $agent !== '' && ! preg_match(
            '/bot|crawl|spider|slurp|preview|facebookexternalhit|facebot|whatsapp|telegram|slack|discord|skype|linkedin|pinterest|applebot|twitter|embedly|curl|wget|python|java\/|go-http|headless|monitor|uptime|lighthouse|postman/i',
            $agent,
        );
    }

    public function store(Request $request, string $uuid): JsonResponse
    {
        $this->applyLocale($request);

        return DB::transaction(function () use ($request, $uuid) {
            // Lock the row so two parallel uploads can't both slip past the file limit.
            $imageRequest = ImageRequest::where('uuid', $uuid)->lockForUpdate()->firstOrFail();

            if (! $imageRequest->isOpen()) {
                return response()->json(['message' => __('This link is no longer available.')], 410);
            }

            $remaining = $imageRequest->remainingSlots();
            if ($remaining < 1) {
                return response()->json(['message' => __('You have reached the maximum number of files.')], 422);
            }

            $validator = Validator::make($request->all(), [
                'files' => ['required', 'array', 'max:'.$remaining],
                'files.*' => [
                    'file',
                    'mimetypes:'.implode(',', [...self::IMAGE_MIMES, ...self::VIDEO_MIMES]),
                    'max:'.self::MAX_VIDEO_KB,
                    // Photos are re-compressed by the browser, so a huge "photo" is not a real photo.
                    function (string $attribute, mixed $file, \Closure $fail) {
                        if ($file instanceof UploadedFile
                            && str_starts_with((string) $file->getMimeType(), 'image/')
                            && $file->getSize() > self::MAX_IMAGE_KB * 1024) {
                            $fail(__('Each photo must be smaller than 15 MB and each video smaller than 100 MB.'));
                        }
                    },
                ],
                'note' => ['nullable', 'string', 'max:1000'],
            ], [
                'files.required' => __('Select at least one file.'),
                'files.max' => __('You can only add :max more file(s).', ['max' => $remaining]),
                'files.*.mimetypes' => __('Only photos and videos are accepted (JPG, PNG, WEBP, HEIC, MP4, MOV or WEBM).'),
                'files.*.max' => __('Each photo must be smaller than 15 MB and each video smaller than 100 MB.'),
                'files.*.file' => __('The file could not be uploaded. Please try again.'),
                'files.*.uploaded' => __('The file is too large or could not be uploaded. Please try again.'),
            ]);

            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
            }

            $newVideos = collect($request->file('files'))
                ->filter(fn (UploadedFile $f) => str_starts_with((string) $f->getMimeType(), 'video/'))
                ->count();

            if ($newVideos > $imageRequest->remainingVideoSlots()) {
                return response()->json([
                    'message' => __('You can send up to :max videos.', ['max' => ImageRequest::MAX_VIDEOS]),
                ], 422);
            }

            foreach ($request->file('files') as $file) {
                $imageRequest->uploads()->create([
                    'path' => $file->store("evidence/{$imageRequest->uuid}", 'local'),
                    'original_name' => mb_substr(basename((string) $file->getClientOriginalName()), 0, 200),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            }

            $update = ['status' => ImageRequest::STATUS_RECEIVED, 'received_at' => $imageRequest->received_at ?? now()];
            if (filled($request->input('note'))) {
                $update['customer_note'] = trim($request->input('note'));
            }
            $imageRequest->update($update);

            return response()->json([
                'uploaded' => count($request->file('files')),
                'total' => $imageRequest->uploads()->count(),
            ]);
        });
    }

    /**
     * The customer picks the language on the page (?lang=). Without a choice, use the language
     * of their browser if we support it, otherwise English.
     */
    private function applyLocale(Request $request): void
    {
        $supported = array_keys(ImageRequest::LOCALES);
        $lang = (string) $request->input('lang', $request->query('lang'));

        App::setLocale(in_array($lang, $supported, true)
            ? $lang
            : ($request->getPreferredLanguage($supported) ?? 'en'));
    }
}
