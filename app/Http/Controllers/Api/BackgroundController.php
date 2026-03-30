<?php

namespace App\Http\Controllers\Api;

use App\Models\Background;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class BackgroundController extends Controller
{
    public function indexAction(Request $request)
    {
        try {
            $bg_type = $request->input('params.bg_type');
            $isKioskMode = filter_var($request->input('params.is_kiosk_mode', false), FILTER_VALIDATE_BOOLEAN);

            $query = Background::query()
                ->where('is_active', 1)
                ->orderBy('created_at', 'desc');

            if ($bg_type) {
                $query->where('camera_type', $bg_type);
            }

            $query->where($isKioskMode ? 'render_in_kiosk' : 'render_in_app', 1);

            $response = $query->get();

            return response()->json([
                'status' => 'true',
                'message' => 'Background fetched successfully',
                'data' => $response
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'false',
                'message' => 'Failed to fetch backgrounds',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
