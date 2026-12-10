<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImageRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ImageRequestController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $term = $request->query('q');

        $requests = ImageRequest::query()
            ->withCount('uploads')
            ->with('creator:id,name')
            ->search($term)
            ->withDisplayStatus($status)
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = ['all' => ImageRequest::search($term)->count()];
        foreach ([ImageRequest::STATUS_PENDING, ImageRequest::STATUS_RECEIVED, ImageRequest::DISPLAY_EXPIRED, ImageRequest::STATUS_CANCELLED] as $s) {
            $counts[$s] = ImageRequest::search($term)->withDisplayStatus($s)->count();
        }

        return view('admin.requests.index', compact('requests', 'counts', 'status', 'term'));
    }

    public function create(Request $request)
    {
        return view('admin.requests.create', [
            'prefill' => $request->only(['customer_id', 'ticket_number']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'string', 'max:100'],
            'ticket_number' => ['required', 'string', 'max:50'],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'note' => ['nullable', 'string', 'max:500'],
            'locale' => ['required', Rule::in(array_keys(ImageRequest::LOCALES))],
            'expires_in_days' => ['required', 'integer', Rule::in([1, 3, 7, 14, 30])],
        ]);

        $imageRequest = ImageRequest::create([
            'customer_id' => trim($data['customer_id']),
            'ticket_number' => trim($data['ticket_number']),
            'customer_name' => $data['customer_name'] ?? null,
            'customer_phone' => $data['customer_phone'] ?? null,
            'note' => $data['note'] ?? null,
            'locale' => $data['locale'],
            'status' => ImageRequest::STATUS_PENDING,
            'expires_at' => now()->addDays((int) $data['expires_in_days']),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.requests.show', $imageRequest)
            ->with('status', 'Solicitud creada. Copia el enlace y envíaselo al cliente.');
    }

    public function show(ImageRequest $imageRequest)
    {
        $imageRequest->load(['uploads' => fn ($q) => $q->oldest(), 'creator:id,name']);

        return view('admin.requests.show', ['req' => $imageRequest]);
    }

    public function cancel(ImageRequest $imageRequest): RedirectResponse
    {
        $imageRequest->update(['status' => ImageRequest::STATUS_CANCELLED]);

        return back()->with('status', 'Solicitud cancelada. El enlace dejó de funcionar.');
    }

    /** Re-opens a cancelled/expired request for another 7 days. */
    public function reopen(ImageRequest $imageRequest): RedirectResponse
    {
        $imageRequest->update([
            'status' => $imageRequest->uploads()->exists() ? ImageRequest::STATUS_RECEIVED : ImageRequest::STATUS_PENDING,
            'expires_at' => now()->addDays(7),
        ]);

        return back()->with('status', 'Enlace activo por 7 días más.');
    }
}
