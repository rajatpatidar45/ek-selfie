<?php

namespace App\Http\Middleware;

use App\Models\AppSettings;
use App\Models\PrinterAllowedIp;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ValidatePrinterIP
{
    private const LEGACY_ALLOWED_IPS = ['122.179.88.187'];
    private const SETTING_KEY = 'printer_ip_middleware_enabled';

    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();
        Log::info("Incoming request from IP: $ip");

        $setting = AppSettings::query()->where('key', self::SETTING_KEY)->value('value');
        $middlewareConfigured = !is_null($setting);
        $middlewareEnabled = !$middlewareConfigured || (string) $setting === '1';

        if (!$middlewareEnabled) {
            return $next($request);
        }

        $allowedIps = PrinterAllowedIp::query()
            ->pluck('ip_address')
            ->filter()
            ->map(fn ($allowedIp) => trim((string) $allowedIp))
            ->values()
            ->all();

        if (!$middlewareConfigured && empty($allowedIps)) {
            $allowedIps = self::LEGACY_ALLOWED_IPS;
        }

        if (in_array($ip, $allowedIps)) {
            return $next($request);
        }

        abort(403, 'Access denied: Your are not authorized to access this resource.');
    }
}
