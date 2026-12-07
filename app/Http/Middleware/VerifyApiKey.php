<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->extractToken($request);

        if ($token === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'API key tidak ditemukan. Sertakan header Authorization: Bearer <token> atau X-API-Key.',
            ], 401);
        }

        if ($this->matchesConfiguredKey($token)) {
            return $next($request);
        }

        $apiToken = ApiToken::where('token_hash', hash('sha256', $token))->first();
        if ($apiToken && $apiToken->isValid()) {
            if ($apiToken->last_used_at === null || $apiToken->last_used_at->lt(now()->subMinute())) {
                $apiToken->forceFill(['last_used_at' => now()])->saveQuietly();
            }
            $request->attributes->set('api_token', $apiToken);
            return $next($request);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'API key tidak valid atau sudah kedaluwarsa.',
        ], 401);
    }

    private function extractToken(Request $request): ?string
    {
        $bearer = $request->bearerToken();
        if ($bearer !== null && trim($bearer) !== '') {
            return trim($bearer);
        }

        $headerKey = $request->header('X-API-Key');
        if (is_string($headerKey) && trim($headerKey) !== '') {
            return trim($headerKey);
        }

        return null;
    }

    private function matchesConfiguredKey(string $token): bool
    {
        $rawKeys = (string) config('services.external_api.keys', '');
        if ($rawKeys === '') {
            return false;
        }

        $keys = array_filter(array_map('trim', explode(',', $rawKeys)));
        foreach ($keys as $configuredKey) {
            if ($configuredKey !== '' && hash_equals($configuredKey, $token)) {
                return true;
            }
        }

        return false;
    }
}
