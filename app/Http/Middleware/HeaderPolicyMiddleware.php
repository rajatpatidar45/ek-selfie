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
  

        // view()->share('nonce', $nonce);

        
        // if (!$request->secure() && App::environment('production')) {
        //     return redirect()->secure($request->getRequestUri(), 301);
        // }
                

        $nonce = base64_encode(random_bytes(16));
        $connectSrc = "connect-src 'self' blob: https: wss: wss://192.168.29.247:8080 https://192.168.29.247:8080;";
        $csp = "default-src 'self';"
             . "script-src 'self' 'unsafe-eval' 'nonce-{$nonce}';"
             . "style-src 'self' https://*;"
             . "img-src 'self' data: blob: https://*;"
             . "media-src 'self' blob: https://*;"
             . "base-uri 'self';"
             . $connectSrc
             . "font-src 'self' data: https://*;";

 
        $request->attributes->set('nonce', $nonce);
        $response = $next($request);
        if(config('services.app_env') === 'production'){
            $response->header('Permissions-Policy', 'geolocation=(self), microphone=(), camera=(self)');
            $response->header('Content-Security-Policy', $csp);
        }
        $response->header('Strict-Transport-Security', 'max-age=31536000; includeSubdomains');
        return $response;
    }
}
