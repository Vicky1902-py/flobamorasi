<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!Auth::check()) {
            abort(403, 'Akses Ditolak. Anda tidak memiliki izin ke halaman ini.');
        }

        $allowedRoles = collect($roles)
            ->flatMap(fn ($item) => explode(',', $item))
            ->map(fn ($item) => trim($item))
            ->filter();

        $user = Auth::user();
        $hasAccess = $allowedRoles->contains(fn ($roleName) => $user->hasRole($roleName));

        if (!$hasAccess) {
            abort(403, 'Akses Ditolak. Anda tidak memiliki izin ke halaman ini.');
        }

        return $next($request);
    }
}