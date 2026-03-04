<?php


use App\Http\Controllers\Api\AppSettingsController;
use App\Http\Controllers\Api\ArtistApiController;
use App\Http\Controllers\Api\GuestcamClientController;
use App\Http\Controllers\Api\ImageUploadController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\CombinationController;
use App\Http\Controllers\FilterController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\TeamController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BackgroundController;
use App\Http\Controllers\Api\CloudinarySignatureController;
use App\Http\Controllers\Api\QrController;
use App\Http\Controllers\Api\StatController;
use App\Http\Controllers\Api\PrinterAgentDiscoveryController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\Api\PrinterController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
    // Route::options('/client-media', function () {
    //     $allowedOrigins = [
    //         'https://dev-selfie-v2.onmymobile.be',
    //         'https://dev-kiosk-selfie-v2.onmymobile.be',
    //     ];

    //     $origin = request()->headers->get('Origin');

    //     if (in_array($origin, $allowedOrigins)) {
    //         return response()->noContent()
    //             ->header('Access-Control-Allow-Origin', $origin)
    //             ->header('Access-Control-Allow-Methods', 'POST, GET, OPTIONS')
    //             ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization')
    //             ->header('Access-Control-Allow-Credentials', 'true');
    //     }

    //     return response()->noContent();
    // });

Route::post('upload', [ImageUploadController::class, "upload"]);
Route::get('app_settings', [AppSettingsController::class, "index"]);
Route::get('get-fields', [GuestcamClientController::class, "getFields"]);
Route::post('client-media', [GuestcamClientController::class, "mediaObjects"]);
Route::group(['middleware' => 'XssSanitizer'], function() {
    Route::post('user-register', [GuestcamClientController::class, "register"]);
    Route::post('token', [UserController::class, "token"]);
});

Route::get('artists', [ArtistApiController::class, "index"]);

Route::get('artists/{artist}', [ArtistApiController::class, "show"]);

Route::get('medias', [MediaController::class, "getApiMedias"]);

Route::get('teams', [TeamController::class, "getApiTeams"]);
Route::get('filters', [FilterController::class, "getApiFilters"]);

Route::middleware('auth:sanctum')->group( function () {
    Route::get('artists/search', [ArtistApiController::class, "search"]);
    Route::post('artists', [ArtistApiController::class, "store"]);
    Route::delete('artists/{artist}', [ArtistApiController::class, "destroy"]);
    Route::patch('artists/{artist}', [ArtistApiController::class, "update"]);
});

Route::post('register', [UserController::class, "register"]);
Route::post('login', [UserController::class, "login"]);
Route::get('/backgrounds', [BackgroundController::class, "indexAction"]);
Route::get('/cloudinary/signature', [CloudinarySignatureController::class, "generateSignature"]);
Route::get('/generate-qr/{id}', [QrController::class, 'generateQr']);
Route::get('/stats', [StatController::class, 'index']);
Route::post('/stats/store', [StatController::class, 'store']);
Route::post('player-media-count/create', [StatController::class, 'storePlayerMediaCount']);
Route::get('player-media-count/{player_id}/{type}', [StatController::class, 'getPlayerMediaCount']);
Route::middleware('auth:sanctum')->group( function () {
    Route::post('/update-mp4', [VideoController::class, 'mp4Callback']);
    Route::get('/check-webm', [VideoController::class, 'checkWebmSupport']);
});
Route::post('/get-videos', [VideoController::class, 'getVideos'])->name('get.videos');
Route::get('app_settings/value', [AppSettingsController::class, "show"]);
Route::get('app_settings/gif', [AppSettingsController::class, "gif"]);
Route::post('printer-agents/register', [PrinterAgentDiscoveryController::class, 'register']);
Route::get('printer-agents/active', [PrinterAgentDiscoveryController::class, 'active']);
Route::post('printer-agents/heartbeat', [PrinterController::class, 'heartbeat']);
Route::get('printer-agents/stats', [PrinterController::class, 'stats']);
Route::post('printer-agents/refill-reset', [PrinterController::class, 'refillReset']);

// Backward-compatible aliases.
Route::post('printer/heartbeat', [PrinterController::class, 'heartbeat']);
Route::get('printer/stats', [PrinterController::class, 'stats']);
Route::post('printer/refill-reset', [PrinterController::class, 'refillReset']);
