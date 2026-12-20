<?php

namespace App\Support;

use Firebase\JWT\JWK;
use Google\Auth\AccessToken;
use Google\Auth\OAuth2;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GoogleIdToken
{
    public function verify(string $token, array $options): array
    {
        if (substr_count($token, '.') !== 2) {
            throw new \UnexpectedValueException('Malformed Google credential.');
        }
        $jwks = Cache::get('mobile-auth:google-rs256');
        if (! is_array($jwks)) {
            $response = Http::acceptJson()->connectTimeout(3)->timeout(6)->withoutRedirecting()
                ->get(AccessToken::FEDERATED_SIGNON_CERT_URL);
            $jwks = $response->json();
            abort_unless($response->ok() && is_array($jwks['keys'] ?? null), 503, 'Verifikasi Google tidak tersedia.');
            $age = 0;
            if (preg_match('/(?:^|,)\s*max-age=(\d+)/i', (string) $response->header('Cache-Control'), $matches)) {
                $age = min(300, (int) $matches[1]);
            }
            if ($age > 0) {
                Cache::put('mobile-auth:google-rs256', $jwks, $age);
            }
        }

        $rsa = array_values(array_filter($jwks['keys'], fn ($key) => is_array($key)
            && ($key['kty'] ?? null) === 'RSA' && ($key['alg'] ?? null) === 'RS256'));
        $oauth = new OAuth2(['audience' => $options['audience']]);
        $oauth->setIdToken($token);

        return (array) $oauth->verifyIdToken(JWK::parseKeySet(['keys' => $rsa]), ['RS256']);
    }
}
