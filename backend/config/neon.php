<?php

return [
    'auth_url' => env('NEON_AUTH_URL', ''),
    'jwks_url' => env('NEON_AUTH_JWKS_URL', ''),
    'issuer' => env('NEON_AUTH_ISSUER', ''),
    'audience' => env('NEON_AUTH_AUDIENCE', ''),
    'jwks_cache_ttl' => (int) env('NEON_JWKS_CACHE_TTL', 3600),
    'enable_dev_auth' => filter_var(env('ENABLE_DEV_AUTH', true), FILTER_VALIDATE_BOOLEAN),
    'jwt_secret' => env('JWT_SECRET', env('APP_KEY', 'sl-it-solutions-dev-secret-key')),
    'jwt_ttl_seconds' => (int) env('JWT_TTL_SECONDS', 86400),
];
