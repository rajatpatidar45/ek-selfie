<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\StatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StatController extends Controller
{
    public function __construct(private StatService $statService)
    {
    }

    public function store(Request $request)
    {
        try {
            $result = $this->statService->store($request->all());

            return response()->json(
                collect($result)->except('code')->all(),
                $result['code'] ?? 200
            );
        } catch (\Exception $e) {
            Log::error('Error recording stat: ' . $e->getMessage());
            return response()->json(['message' => 'Error recording stat', 'error' => $e->getMessage()], 500);
        }
    }
}
