<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureInspectionApiAuthorized
{
    public function handle(Request $request, Closure $next, ?string $role = null): Response
    {
        $configuredToken = (string) config('services.inspection.api_token', '');
        $providedToken = (string) ($request->bearerToken() ?: $request->header('X-API-Key', ''));

        if ($configuredToken !== '' && $providedToken !== '' && hash_equals($configuredToken, $providedToken)) {
            return $next($request);
        }

        $user = Auth::guard('web')->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if ($user->is_active === false) {
            return response()->json([
                'message' => 'Akun Anda sedang nonaktif.',
            ], 403);
        }

        if ($role === 'admin' && ! $user->isAdmin()) {
            return response()->json([
                'message' => 'Akses ditolak. Hanya Admin yang diizinkan.',
            ], 403);
        }

        if (! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            $sessionToken = (string) $request->session()->token();
            $csrfHeader = (string) ($request->header('X-CSRF-TOKEN') ?: $request->input('_token', ''));

            if ($sessionToken === '' || $csrfHeader === '' || ! hash_equals($sessionToken, $csrfHeader)) {
                return response()->json([
                    'message' => 'CSRF token mismatch.',
                ], 419);
            }
        }

        return $next($request);
    }
}
