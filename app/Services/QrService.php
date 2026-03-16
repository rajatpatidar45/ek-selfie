<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrService
{
    /**
     * Generate a QR code image for a given ID.
     *
     * @param string|int $id
     * @return string Public URL to the QR image
     */
    public function generate($id)
    {
        Log::info("inside generate in QrService");
        Log::info("id: {$id}");
        $cryptData = Crypt::encrypt($id);

        // The URL encoded inside the QR
        // $shareUrl = "https://share.selfie-app.be/share/{$cryptData}";
        // $shareUrl = "http://127.0.0.1:8003/share/{$id}";
        $GUESTCAM_SHARE_PAGE_URL = config('guestcamclient.guestcam_share_page_url');
        $GUESTCAM_EVENT_NAME = config('guestcamclient.event_name');
        $GUESTCAM_CLIENT_NAME = config('guestcamclient.client_name');
        $shareUrl = "{$GUESTCAM_SHARE_PAGE_URL}/{$GUESTCAM_CLIENT_NAME}/{$GUESTCAM_EVENT_NAME}/{$id}";
        // $qrCode = QrCode::format('png')
        //     ->size(512)
        //     ->generate($shareUrl, null, 'gd');

        $qrCode = QrCode::size(512)
            ->format('png')
            ->style('square')
            ->errorCorrection('H')
            ->generate($shareUrl);

        $outputFile = 'qrimage/' . time() . '_' . $id . '.png';
        Storage::disk('public')->put($outputFile, $qrCode);

        return asset('storage/' . $outputFile);
    }
}

