<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ValidatePrinterIP
{
   public function handle(Request $request, Closure $next)
    {
        $allowedIps = ['122.179.88.187'];

        $ip = $request->ip();
        Log::info("Incoming request from IP: $ip");

        if (in_array($ip, $allowedIps)) {
            return $next($request);
        }

        abort(403, 'Access denied: Your are not authorized to access this resource.');
    }
}
