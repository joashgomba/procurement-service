<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\JwtVerifier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateJwtOrPayload
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1) Gateway payload header
        $payloadHeader = $request->header('X-Auth-Payload');
        if (is_string($payloadHeader) && $payloadHeader !== '') {
            $payload = $this->decodeB64Json($payloadHeader);
            $this->storePayload($request, $payload);
            return $next($request);
        }

        // 2) Bearer JWT
        $auth = (string) $request->header('Authorization', '');
        if (preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
            $jwt = trim($m[1]);
            $secret = (string) config('services.jwt.secret', env('JWT_SECRET', ''));

            if ($secret === '') {
                return response()->json(['message' => 'JWT_SECRET not configured'], 500);
            }

            try {
                $claims = (new JwtVerifier($secret))->decode($jwt);

                $payload = [
                    'user_id' => (int) ($claims['sub'] ?? $claims['user_id'] ?? 0),
                    'company_id' => (int) ($claims['company_id'] ?? 0),
                    'access_token' => $jwt,
                    'token_type' => 'bearer',
                ];

                if ($payload['user_id'] <= 0 || $payload['company_id'] <= 0) {
                    return response()->json(['message' => 'JWT missing user_id/company_id'], 401);
                }

                $this->storePayload($request, $payload);
                return $next($request);
            } catch (\Throwable $e) {
                return response()->json(['message' => 'Invalid token', 'error' => $e->getMessage()], 401);
            }
        }

        // 3) Local/dev fallback from env (no browser/session/cookie dependency)
        if (app()->environment(['local', 'development'])) {
            $devB64 = (string) env('PROCUREMENT_DEV_AUTH_PAYLOAD', '');
            if ($devB64 !== '') {
                $payload = $this->decodeB64Json($devB64);
                $payload['user_id'] = (int) ($payload['user_id'] ?? 1);
                $payload['company_id'] = (int) ($payload['company_id'] ?? 1);
                $this->storePayload($request, $payload);
                return $next($request);
            }
        }

        return response()->json(['message' => 'Unauthenticated'], 401);
    }

    /**
     * @return array<string,mixed>
     */
    private function decodeB64Json(string $b64): array
    {
        $json = base64_decode($b64, true);
        if ($json === false) {
            throw new \RuntimeException('Payload is not valid base64.');
        }

        $payload = json_decode($json, true);
        if (!is_array($payload)) {
            throw new \RuntimeException('Payload JSON invalid.');
        }

        return $payload;
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function storePayload(Request $request, array $payload): void
    {
        $request->attributes->set('auth_payload', $payload);
        $request->attributes->set('company_id', (int) ($payload['company_id'] ?? 0));
        $request->attributes->set('user_id', (int) ($payload['user_id'] ?? 0));
    }
}