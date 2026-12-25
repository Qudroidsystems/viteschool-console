<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        foreach ([
            'X-Content-Type-Options' => 'nosniff', 'X-Frame-Options' => 'DENY', 'Referrer-Policy' => 'same-origin',
            'Cache-Control' => 'no-store, private', 'X-Robots-Tag' => 'noindex, nofollow',
            // School logos come from the portals, everything else from here.
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' data: https: http:; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'",
        ] as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }
}
