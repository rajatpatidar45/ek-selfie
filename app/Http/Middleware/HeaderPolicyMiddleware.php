<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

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

        $csp = "default-src 'self' https://*;"
             . "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://*; "
             . "style-src 'self' https://*;"
             . "img-src 'self' data: blob: https://*;"
             . "media-src 'self' https://*;"
             . "connect-src 'self' blob: https://*;"
             . "font-src 'self' data: https://*;";

        $response->header('Permissions-Policy', 'geolocation=(self), microphone=(), camera=(self)');
        $response->header('Content-Security-Policy', $csp);
        $response->header('Strict-Transport-Security', 'max-age=31536000; includeSubdomains');

        // if (!$request->secure() && App::environment('production')) {
        //     return redirect()->secure($request->getRequestUri(), 301);
        // }
        return $response;
    }
}
