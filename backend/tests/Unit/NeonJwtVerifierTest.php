<?php

namespace Tests\Unit;

use App\Services\NeonJwtVerifier;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class NeonJwtVerifierTest extends TestCase
{
    public function test_verifies_asymmetric_rs256_neon_auth_jwt_via_jwks(): void
    {
        $res = openssl_pkey_new([
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ]);
        openssl_pkey_export($res, $privateKeyPem);
        $details = openssl_pkey_get_details($res);

        $n = rtrim(strtr(base64_encode($details['rsa']['n']), '+/', '-_'), '=');
        $e = rtrim(strtr(base64_encode($details['rsa']['e']), '+/', '-_'), '=');

        $jwksUrl = 'https://auth.neon-test.example.com/.well-known/jwks.json';
        config()->set('neon.jwks_url', $jwksUrl);
        config()->set('neon.enable_dev_auth', false);
        Cache::flush();

        Http::fake([
            $jwksUrl => Http::response([
                'keys' => [
                    [
                        'kty' => 'RSA',
                        'kid' => 'neon-key-1',
                        'use' => 'sig',
                        'alg' => 'RS256',
                        'n' => $n,
                        'e' => $e,
                    ],
                ],
            ], 200),
        ]);

        $jwt = JWT::encode([
            'sub' => 'neon-user-uuid-123',
            'email' => 'neonstudent@slitsolutions.in',
            'name' => 'Neon Student',
            'iat' => time(),
            'exp' => time() + 3600,
        ], $privateKeyPem, 'RS256', 'neon-key-1');

        $verifier = new NeonJwtVerifier();
        $claims = $verifier->verify($jwt);

        $this->assertSame('neon_auth', $claims['_auth_provider']);
        $this->assertSame('neon-user-uuid-123', $claims['sub']);
        $this->assertSame('neonstudent@slitsolutions.in', $claims['email']);
    }

    public function test_rejects_tampered_jwt(): void
    {
        $verifier = new NeonJwtVerifier();
        $token = $verifier->issueLocalToken(1, 'admin@slitsolutions.in', 'super_admin');
        $tampered = substr($token, 0, -4) . 'xxxx';

        $this->expectException(RuntimeException::class);
        try {
            $verifier->verify($tampered);
        } catch (\Throwable $e) {
            throw new RuntimeException($e->getMessage(), 0, $e);
        }
    }
}
