<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless($request->user(), 403);

        // Administrators always have access to role-protected back-office flows.
        // This also keeps access reliable if a route's role list is cached from
        // an older release.
        if ($request->user()->role === 'admin') {
            return $next($request);
        }

        abort_unless(in_array($request->user()->role, $roles, true), 403);

        return $next($request);
    }
}
