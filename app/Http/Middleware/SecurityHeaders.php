<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The same response headers the C# web app sets. */
class SecurityHeaders
{
    private const PRIVATE_PREFIXES = ['portal', 'register', 'login', 'registration', 'forgot-password', 'staff', 'dashboard'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $first = explode('/', trim($request->path(), '/'))[0];
        if (in_array($first, self::PRIVATE_PREFIXES, true)) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
