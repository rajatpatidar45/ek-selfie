<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ValidatePrinterIP
{
   public function handle(Request $request, Closure $next)
    {
        $allowedIps = ['49.43.3.51','122.179.88.187'];

        $ip = $request->ip();

        if (in_array($ip, $allowedIps)) {
            return $next($request);
        }

        abort(403, 'Access denied: Your are not authorized to access this resource.');
    }
}
