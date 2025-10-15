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
            if ($bg_type) {
                $response = Background::where(['camera_type' => $bg_type, 'is_active' => 1])->orderBy('created_at', 'desc')->get();
            } else {
                $response = Background::orderBy('created_at', 'desc')->get();
            }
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
