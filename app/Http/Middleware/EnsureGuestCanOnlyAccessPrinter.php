<?php

namespace App\Http\Middleware;

use App\Utils\Constants;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureGuestCanOnlyAccessPrinter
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
        $user = Auth::user();

        if (!$user || $user->role !== Constants::ROLE_GUEST) {
            return $next($request);
        }

        $routeName = optional($request->route())->getName();

        if (in_array($routeName, ['printer.index', 'printer.stats', 'printer.update'], true)) {
            return $next($request);
        }

        return redirect()->route('printer.index');
    }
}
