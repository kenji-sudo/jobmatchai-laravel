<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Employers must finish their company profile before using the employer portal. */
class EnsureCompanyProfile
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->role === UserRole::Employer && ! $user->companyProfile) {
            return redirect()->route('employer.company')->with('status', 'Set up your company profile first.');
        }

        return $next($request);
    }
}
