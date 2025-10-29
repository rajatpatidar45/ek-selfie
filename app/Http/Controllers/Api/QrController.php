<?php

namespace App\Http\Controllers\Api;

use App\Services\QrService;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;


class QrController extends Controller
{
    protected $qrService;

    public function __construct(QrService $qrService)
    {
        $this->qrService = $qrService;
    }

    public function generateQr($id)
    {
        Log::info("Generating QR for ID: " . $id);
        try {
            $qrUrl = $this->qrService->generate($id);

            return response()->json([
                'success' => true,
                'qr_url' => $qrUrl,
            ]);
        } catch (\Exception $e) {
            Log::error('QR generation failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'QR generation failed.',
            ], 500);
        }
    }
}
