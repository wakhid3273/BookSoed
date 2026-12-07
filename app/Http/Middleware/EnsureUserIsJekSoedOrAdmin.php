<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsJekSoedOrAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || (! $user->isJekSoed() && ! $user->isAdmin())) {
            abort(403, 'Akses khusus operator '.config('checkshot.service_name', 'JekSoed').' atau admin.');
        }

        return $next($request);
    }
}
