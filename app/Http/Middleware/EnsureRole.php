<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('role:employer') or 'role:job_seeker,admin'. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $allowed = array_map(fn ($r) => UserRole::from($r), $roles);

        abort_unless($user && $user->hasRole(...$allowed), 403, 'This page is not available for your account type.');

        return $next($request);
    }
}
