<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LogSessionState
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        $sessionCookieName = config('session.cookie');
        $setCookies = collect($response->headers->getCookies())->map(function ($cookie) {
            return [
                'name' => $cookie->getName(),
                'value_prefix' => substr((string) $cookie->getValue(), 0, 20),
                'expires' => $cookie->getExpiresTime(),
                'path' => $cookie->getPath(),
                'domain' => $cookie->getDomain(),
                'secure' => $cookie->isSecure(),
                'http_only' => $cookie->isHttpOnly(),
                'same_site' => $cookie->getSameSite(),
            ];
        })->values()->all();

        Log::info('Web session trace', [
            'path' => $request->path(),
            'method' => $request->method(),
            'full_url' => $request->fullUrl(),
            'session_id' => optional($request->session())->getId(),
            'session_cookie_name' => $sessionCookieName,
            'session_cookie_present' => $request->hasCookie($sessionCookieName),
            'session_cookie_value_prefix' => substr((string) $request->cookie($sessionCookieName), 0, 20),
            'request_cookie_names' => array_keys($request->cookies->all()),
            'response_set_cookies' => $setCookies,
            'user_agent' => $request->userAgent(),
            'ip' => $request->ip(),
            'referer' => $request->headers->get('referer'),
        ]);

        return $response;
    }
}
