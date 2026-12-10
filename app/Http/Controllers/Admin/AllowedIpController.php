<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AllowedIp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AllowedIpController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.security.index', [
            'ips' => AllowedIp::query()->with('creator:id,name')->orderBy('label')->orderBy('ip')->get(),
            'currentIp' => $request->ip(),
            'remoteAddr' => $request->server('REMOTE_ADDR'),
            'forwardedFor' => $request->header('X-Forwarded-For'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ip' => ['required', 'string', 'max:50', Rule::unique('allowed_ips', 'ip')],
            'label' => ['nullable', 'string', 'max:100'],
        ], [
            'ip.unique' => 'Esa IP ya está en la lista.',
        ]);

        $ip = trim($data['ip']);

        if (! AllowedIp::isValidEntry($ip)) {
            return back()->withInput()->withErrors(['ip' => 'Escribe una IP válida (203.0.113.7) o un rango (203.0.113.0/24).']);
        }

        AllowedIp::create([
            'ip' => $ip,
            'label' => filled($data['label'] ?? null) ? trim($data['label']) : null,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'IP agregada. Desde ahora los agentes solo entran desde las IP de la lista.');
    }

    public function destroy(AllowedIp $allowedIp): RedirectResponse
    {
        $allowedIp->delete();

        return back()->with('status', AllowedIp::restrictionActive()
            ? 'IP eliminada.'
            : 'IP eliminada. La lista quedó vacía: ahora los agentes pueden entrar desde cualquier lugar.');
    }
}
