<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class PrinterAgentDiscoveryController extends Controller
{
    private const CACHE_KEY = 'printer_agent_registry_v1';

    public function register(Request $request): JsonResponse
    {
        // Log::info('inside controller');
        Log::info('Printer agent registration request', [
            'ip' => $request->ip(),
            'ips' => $request->ips(),
            'x_forwarded_for' => $request->header('X-Forwarded-For'),
            'x_real_ip' => $request->header('X-Real-IP'),
            'cf_ip' => $request->header('CF-Connecting-IP'),
        ]);
        $expectedToken = (string) env('PRINTER_AGENT_TOKEN', '');
        if ($expectedToken !== '') {
            $providedToken = (string) $request->header('X-Printer-Agent-Token', '');
            if (!hash_equals($expectedToken, $providedToken)) {
                return response()->json(['message' => 'Unauthorized agent'], 401);
            }
        }

        $validator = Validator::make($request->all(), [
            'agent_id' => 'required|string|max:100',
            'port' => 'nullable|integer|min:1|max:65535',
            'ws_urls' => 'required|array|min:1',
            'ws_urls.*' => 'string|max:255',
            'host_ips' => 'nullable|array',
            'host_ips.*' => 'string|max:100',
            'booth_name' => 'required|string|max:100',
            'printer_name' => 'required|string|max:100',
        ]);

        if ($validator->fails()) {
            Log::warning('Validation failed for printer agent registration request.', [
                'errors' => $validator->errors(),
            ]);
            return response()->json([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $payload = $validator->validated();

        try {
            $registry = $this->pruneStaleAgents($this->readRegistry());
            $agentId = $payload['agent_id'];
            $now = now()->timestamp;

            $safeWsUrls = collect($payload['ws_urls'])
                ->filter(fn($url) => is_string($url) && preg_match('/^wss?:\/\//i', $url))
                ->map(fn($url) => trim($url))
                ->filter()
                ->unique()
                ->values()
                ->all();

            $registry[$agentId] = [
                'agent_id' => $agentId,
                'port' => $payload['port'] ?? null,
                'ws_urls' => $safeWsUrls,
                'host_ips' => array_values(array_unique($payload['host_ips'] ?? [])),
                'booth_name' => $payload['booth_name'],
                'printer_name' => $payload['printer_name'],
                'last_seen' => $now,
            ];

            Cache::put(self::CACHE_KEY, $registry, now()->addDay());

            return response()->json([
                'ok' => true,
                'agent_id' => $agentId,
                'last_seen' => $now,
            ]);
        } catch (Throwable $e) {
            Log::error('Error during printer agent registration.', [
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'message' => 'An error occurred during registration.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function active(): JsonResponse
    {
        $registry = $this->pruneStaleAgents($this->readRegistry());
        Cache::put(self::CACHE_KEY, $registry, now()->addDay());

        $agents = collect($registry)
            ->sortByDesc('last_seen')
            ->values()
            ->all();

        $wsUrls = collect($agents)
            ->pluck('ws_urls')
            ->flatten()
            ->filter()
            ->unique()
            ->values()
            ->all();

        return response()->json([
            'ws_urls' => $wsUrls,
            'agents' => $agents,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    private function readRegistry(): array
    {
        $stored = Cache::get(self::CACHE_KEY, []);
        return is_array($stored) ? $stored : [];
    }

    private function pruneStaleAgents(array $registry): array
    {
        $ttlSeconds = max((int) env('PRINTER_AGENT_TTL_SECONDS', 45), 10);
        $cutoff = now()->timestamp - $ttlSeconds;

        return collect($registry)
            ->filter(function ($agent) use ($cutoff) {
                return is_array($agent)
                    && isset($agent['last_seen'])
                    && (int) $agent['last_seen'] >= $cutoff;
            })
            ->toArray();
    }
}
