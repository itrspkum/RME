<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        $required = array_filter(array_map('trim', explode('|', $permission)));

        $authorized = $user && collect($required)->contains(fn (string $code) => $user->hasPermission($code));

        if (! $authorized) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Anda tidak memiliki izin akses untuk fitur ini.'], 403);
            }

            abort(403, 'Akses ditolak: Anda tidak memiliki hak akses (' . $permission . ').');
        }

        return $next($request);
    }
}
