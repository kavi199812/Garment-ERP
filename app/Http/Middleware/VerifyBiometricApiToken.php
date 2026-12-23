<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects the biometric attendance push API using a shared Bearer token (BIOMETRIC_API_TOKEN).
 */
class VerifyBiometricApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $configured = (string) config('services.biometric.api_token', '');

        if ($configured === '') {
            return response()->json(['message' => 'Biometric API token is not configured.'], 503);
        }

        $provided = (string) $request->bearerToken();

        if ($provided === '' || ! hash_equals($configured, $provided)) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return $next($request);
    }
}
