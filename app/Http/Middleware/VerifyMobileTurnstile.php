<?php

namespace App\Http\Middleware;

use App\Support\Turnstile;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class VerifyMobileTurnstile
{
    public function handle(Request $request, Closure $next, string $action): Response
    {
        if (! Turnstile::enabled('mobile')) {
            return $next($request);
        }
        $token = ($request->isJson() ? $request->json() : $request->request)->all()['captcha_token'] ?? null;
        $request->request->remove('captcha_token');
        $request->json()->remove('captcha_token');
        $request->query->remove('captcha_token');
        $result = app(Turnstile::class)->verify($token, $action, 'mobile');

        return $result === 'ok' ? $next($request) : response()->json([
            'message' => Turnstile::message($result),
            'errors' => ['captcha_token' => [Turnstile::message($result)]],
        ], $result === 'unavailable' ? 503 : 422, ['Cache-Control' => 'no-store']);
    }
}