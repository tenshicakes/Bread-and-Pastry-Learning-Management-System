<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $account = $request->user();

        if (! $account) {
            return redirect()->route('login');
        }

        if (! in_array($account->role, $roles, true)) {
            abort(403, 'Access Denied: Your role (' . strtoupper($account->role) . ') does not have permission to access this resource.');
        }

        return $next($request);
    }
}   