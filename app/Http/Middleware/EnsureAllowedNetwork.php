<?php

namespace App\Http\Middleware;

use App\Models\AllowedIp;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Agents may use the panel only from the registered office networks; administrators may work from anywhere. */
class EnsureAllowedNetwork
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_admin && ! AllowedIp::permits($request->ip())) {
            return response()->view('errors.network', ['ip' => $request->ip()], 403);
        }

        return $next($request);
    }
}
