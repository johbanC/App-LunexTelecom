<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImageRequest;
use App\Models\ImageUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use ZipArchive;

class UploadFileController extends Controller
{
    public function show(ImageRequest $imageRequest, ImageUpload $upload)
    {
        $this->ensureBelongs($imageRequest, $upload);

        // Content-Type comes from the type detected on upload (never from the client) and
        // nosniff stops the browser from reinterpreting the bytes as something executable.
        // response()->file() supports HTTP Range requests, which Safari/iOS need to play videos
        // and which let agents skip around inside a long recording.
        return response()->file(Storage::disk('local')->path($upload->path), [
            'Content-Type' => $upload->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ])->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $upload->original_name, Str::ascii($upload->original_name));
    }

    public function download(ImageRequest $imageRequest, ImageUpload $upload)
    {
        $this->ensureBelongs($imageRequest, $upload);

        return Storage::disk('local')->download($upload->path, $upload->original_name, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function zip(ImageRequest $imageRequest)
    {
        $uploads = $imageRequest->uploads()->oldest()->get();
        abort_if($uploads->isEmpty(), 404);

        $tmp = tempnam(sys_get_temp_dir(), 'ev');
        $zip = new ZipArchive;
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($uploads as $i => $upload) {
            $absolute = Storage::disk('local')->path($upload->path);
            if (is_file($absolute)) {
                $zip->addFile($absolute, sprintf('%02d-%s', $i + 1, Str::of($upload->original_name)->basename()));
            }
        }
        $zip->close();

        $name = Str::slug("ticket-{$imageRequest->ticket_number}-cliente-{$imageRequest->customer_id}").'.zip';

        return response()->download($tmp, $name)->deleteFileAfterSend(true);
    }

    public function destroy(ImageRequest $imageRequest, ImageUpload $upload): RedirectResponse
    {
        $this->ensureBelongs($imageRequest, $upload);

        Storage::disk('local')->delete($upload->path);
        $upload->delete();

        return back()->with('status', 'Archivo eliminado.');
    }

    private function ensureBelongs(ImageRequest $imageRequest, ImageUpload $upload): void
    {
        abort_unless($upload->image_request_id === $imageRequest->id, 404);
    }
}
