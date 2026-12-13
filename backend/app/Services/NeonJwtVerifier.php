<?php

namespace App\Services;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class NeonJwtVerifier
{
    public function verify(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new RuntimeException('Malformed JWT token.');
        }

        $headerJson = base64_decode(strtr($parts[0], '-_', '+/'), true);
        $header = json_decode($headerJson ?: '{}', true);
        $alg = $header['alg'] ?? 'RS256';

        // 1. Verify Neon Auth Asymmetric JWT via JWKS endpoint
        $jwksUrl = $this->resolveJwksUrl();
        if ($alg !== 'HS256' && $jwksUrl !== '') {
            $jwks = $this->fetchJwks($jwksUrl);
            $keys = JWK::parseKeySet($jwks);
            $decoded = (array) JWT::decode($token, $keys);
            $this->validateClaims($decoded);
            $decoded['_auth_provider'] = 'neon_auth';

            return $decoded;
        }

        // 2. Verify Server-Signed HS256 JWT (for Local / Dev Auth when enabled)
        if ($alg === 'HS256' && config('neon.enable_dev_auth')) {
            $secret = (string) config('neon.jwt_secret');
            if ($secret === '') {
                throw new RuntimeException('JWT secret is not configured.');
            }
            $decoded = (array) JWT::decode($token, new Key($secret, 'HS256'));
            $decoded['_auth_provider'] = 'local_jwt';

            return $decoded;
        }

        throw new RuntimeException('Unsupported or unconfigured JWT verification mode.');
    }

    public function issueLocalToken(int $userId, string $email, string $roleSlug): string
    {
        $now = time();
        $payload = [
            'iss' => config('app.url', 'http://localhost'),
            'sub' => (string) $userId,
            'email' => $email,
            'role' => $roleSlug,
            'iat' => $now,
            'exp' => $now + (int) config('neon.jwt_ttl_seconds', 86400),
        ];

        return JWT::encode($payload, (string) config('neon.jwt_secret'), 'HS256');
    }

    private function resolveJwksUrl(): string
    {
        $explicit = trim((string) config('neon.jwks_url'));
        if ($explicit !== '' && !str_contains($explicit, 'ep-example')) {
            return $explicit;
        }

        $authUrl = rtrim(trim((string) config('neon.auth_url')), '/');
        if ($authUrl !== '' && !str_contains($authUrl, 'ep-example')) {
            return $authUrl . '/.well-known/jwks.json';
        }

        return '';
    }

    private function fetchJwks(string $jwksUrl): array
    {
        $ttl = (int) config('neon.jwks_cache_ttl', 3600);

        return Cache::remember('neon_auth_jwks_' . md5($jwksUrl), $ttl, function () use ($jwksUrl) {
            try {
                $response = Http::timeout(6)->acceptJson()->get($jwksUrl);
                if (!$response->successful()) {
                    throw new RuntimeException('Unable to fetch Neon Auth JWKS keys.');
                }
                $json = $response->json();
                if (!is_array($json) || empty($json['keys'])) {
                    throw new RuntimeException('Invalid JWKS payload from Neon Auth.');
                }

                return $json;
            } catch (Throwable $e) {
                throw new RuntimeException('Neon Auth JWKS fetch failed: ' . $e->getMessage());
            }
        });
    }

    private function validateClaims(array $claims): void
    {
        $expectedIssuer = trim((string) config('neon.issuer'));
        if ($expectedIssuer !== '' && (($claims['iss'] ?? '') !== $expectedIssuer)) {
            throw new RuntimeException('Invalid JWT issuer.');
        }

        $expectedAudience = trim((string) config('neon.audience'));
        if ($expectedAudience !== '') {
            $aud = $claims['aud'] ?? null;
            $matches = is_array($aud) ? in_array($expectedAudience, $aud, true) : $aud === $expectedAudience;
            if (!$matches) {
                throw new RuntimeException('Invalid JWT audience.');
            }
        }
    }
}
