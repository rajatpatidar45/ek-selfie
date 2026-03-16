<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthorizePrinterAgent
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedToken = (string) env('PRINTER_AGENT_TOKEN');

        if ($expectedToken === '') {
            return $next($request);
        }

        $providedToken = (string) $request->header('X-Printer-Agent-Token', '');

        if (!hash_equals($expectedToken, $providedToken)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
