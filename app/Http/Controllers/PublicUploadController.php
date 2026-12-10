<?php

namespace App\Http\Controllers;

use App\Models\ImageRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PublicUploadController extends Controller
{
    /** Types accepted from customers. Detected from file content, not from the extension. */
    private const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/heic', 'image/heif'];

    public function show(Request $request, string $uuid)
    {
        $imageRequest = ImageRequest::where('uuid', $uuid)->firstOrFail();
        $this->applyLocale($request);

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
            'justSent' => $request->boolean('sent'),
            'lang' => App::getLocale(),
        ]);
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
                return response()->json(['message' => __('You have reached the maximum number of photos.')], 422);
            }

            $validator = Validator::make($request->all(), [
                'files' => ['required', 'array', 'max:'.$remaining],
                'files.*' => ['file', 'mimetypes:'.implode(',', self::ALLOWED_MIMES), 'max:15360'],
                'note' => ['nullable', 'string', 'max:1000'],
            ], [
                'files.required' => __('Select at least one photo.'),
                'files.max' => __('You can only add :max more photo(s).', ['max' => $remaining]),
                'files.*.mimetypes' => __('Only photos are accepted (JPG, PNG, WEBP or HEIC).'),
                'files.*.max' => __('Each photo must be smaller than 15 MB.'),
                'files.*.file' => __('The file could not be uploaded. Please try again.'),
                'files.*.uploaded' => __('The file could not be uploaded. Please try again.'),
            ]);

            if ($validator->fails()) {
                return response()->json(['message' => $validator->errors()->first()], 422);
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
