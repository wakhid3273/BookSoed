<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileLocation
{
    /**
     * Redirect student users without a profile location to the profile edit page.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user
            && $user->isStudent()
            && empty($user->location)
            && ! $request->routeIs('profile.*')
            && ! $request->routeIs('logout')
        ) {
            return redirect()->route('profile.edit')
                ->with('warning', 'Lengkapi lokasi (fakultas) Anda terlebih dahulu.');
        }

        return $next($request);
    }
}
