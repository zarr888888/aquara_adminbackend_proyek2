<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RecognizeHerokuHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        // Only the Heroku web process opts in. Its router sets the public port.
        if (getenv('SAMUDERA_HEROKU_WEB') === '1'
            && $request->headers->all('x-forwarded-port') === ['443']) {
            $request->server->set('HTTPS', 'on');
        }

        return $next($request);
    }
}