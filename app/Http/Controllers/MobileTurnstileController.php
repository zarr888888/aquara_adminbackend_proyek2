<?php

namespace App\Http\Controllers;

use App\Support\Turnstile;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class MobileTurnstileController
{
    public function __invoke(Request $request, string $action): Response
    {
        abort_unless(Turnstile::enabled('mobile') && $request->isSecure()
            && $request->getHost() === strtolower(trim((string) config('services.turnstile.mobile_hostname')))
            && in_array($action, Turnstile::MOBILE, true), 404);

        $nonce = base64_encode(random_bytes(18));

        return response()->view('auth.mobile-turnstile', [
            'siteKey' => config('services.turnstile.site_key'),
            'action' => $action,
            'nonce' => $nonce,
        ], 200, [
            'Cache-Control' => 'no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; script-src 'nonce-{$nonce}' https://challenges.cloudflare.com; frame-src https://challenges.cloudflare.com; connect-src https://challenges.cloudflare.com; style-src 'nonce-{$nonce}'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'",
        ]);
    }
}