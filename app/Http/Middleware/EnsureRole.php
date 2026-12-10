<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** route middleware "role:Student,Alumni". Deactivated accounts are signed out on their next request. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest('/login');
        }
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            return redirect('/login')->with('Error', 'Your account has been deactivated.');
        }
        if ($roles && ! $user->hasRole(...$roles)) {
            abort(403, 'Your account does not have access to this page.');
        }

        return $next($request);
    }
}
