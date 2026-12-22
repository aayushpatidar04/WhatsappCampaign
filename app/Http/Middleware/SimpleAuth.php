<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SimpleAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check()) {
            return $next($request);
        }

        // Skip auth for webhook routes
        if ($request->is('webhook/*')) {
            return $next($request);
        }

        // Skip auth for login routes
        if ($request->is('login') || $request->is('login/*')) {
            return $next($request);
        }

        return redirect()->route('login');
    }
}