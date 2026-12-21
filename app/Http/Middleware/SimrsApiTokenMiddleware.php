<?php

namespace App\Http\Middleware;

use App\Models\SimrsApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SimrsApiTokenMiddleware
{
    public function handle(Request $request, Closure $next, ?string $ability = null): Response
    {
        $bearer = $request->bearerToken() ?: $request->header('X-SIMRS-TOKEN');

        if (! $bearer) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Token API SIMRS diperlukan (Bearer atau X-SIMRS-TOKEN).',
            ], 401);
        }

        $token = SimrsApiToken::query()
            ->with('user')
            ->where('token_hash', hash('sha256', $bearer))
            ->where('is_active', true)
            ->first();

        if (! $token || ($token->expires_at && $token->expires_at->isPast())) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Token API SIMRS tidak valid atau sudah kedaluwarsa.',
            ], 401);
        }

        if ($ability && is_array($token->abilities) && ! in_array('*', $token->abilities, true) && ! in_array($ability, $token->abilities, true)) {
            return response()->json([
                'success' => false,
                'message' => "Forbidden: Token tidak memiliki hak akses {$ability}.",
            ], 403);
        }

        $token->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('simrs_api_token', $token);

        return $next($request);
    }
}
