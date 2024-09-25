<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class HeaderPolicyMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // return $next($request);
  
        $response = $next($request);

        $csp = "default-src 'self';"
             . "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://*;"
             . "style-src 'self' https://*;"
             . "img-src 'self' data: https://*;"
             . "font-src 'self' https://*;";

        $response->header('Permissions-Policy', 'geolocation=(self), microphone=(), camera=(self)');
        // $response->header('Content-Security-Policy', $csp);

        return $response;
    }
}
