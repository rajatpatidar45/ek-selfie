<?php

namespace App\Http\Controllers\Api;

use App\Models\Background;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class BackgroundController extends Controller
{
    public function indexAction(Request $request)
    {
        $response = Background::all();
        return response()->json([
            'status' => 'true',
            'message' => 'Background fetched successfully',
            'data' => $response
        ]);
    }
}
