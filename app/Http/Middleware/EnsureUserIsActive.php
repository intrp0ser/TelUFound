<?php

/** TelUFound - Ends the session of an account that is no longer active. */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(403, __('Akun ini sedang dinonaktifkan.'));
            }

            return redirect()->route('login')->withErrors(['email' => __('Akun ini sedang dinonaktifkan.')]);
        }

        return $next($request);
    }
}
