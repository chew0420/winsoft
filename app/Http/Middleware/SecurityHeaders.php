<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $response = $next($request);

        // Prevent MIME type sniffing
        $response->headers->set(
            'X-Content-Type-Options',
            'nosniff'
        );

        // Prevent external websites from framing the application
        $response->headers->set(
            'X-Frame-Options',
            'SAMEORIGIN'
        );

        // Limit referrer information exposure
        $response->headers->set(
            'Referrer-Policy',
            'strict-origin-when-cross-origin'
        );

        // Restrict unnecessary browser features
        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=()'
        );

        // Apply a baseline CSP without replacing existing policies
        if (
            !$response->headers->has(
                'Content-Security-Policy'
            )
        ) {
            $response->headers->set(
                'Content-Security-Policy',
                "base-uri 'self'; object-src 'none'; frame-ancestors 'self'"
            );
        }

        // Prevent sensitive authenticated responses from being cached
        $isAuthenticated =
            $request->hasSession() &&
            $request->session()->has('LoggedUserId');

        if (
            $isAuthenticated ||
            $request->is('login', 'register', 'logout')
        ) {
            $response->headers->set(
                'Cache-Control',
                'private, no-store, max-age=0'
            );
        }

        return $response;
    }
}