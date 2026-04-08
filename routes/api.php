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
Route::group(['middleware' => 'XssSanitizer'], function () {
    Route::get('app_settings', [AppSettingsController::class, "index"]);
    Route::get('get-fields', [GuestcamClientController::class, "getFields"]);
    Route::post('client-media', [GuestcamClientController::class, "mediaObjects"]);
    Route::post('user-register', [GuestcamClientController::class, "register"]);
    Route::post('login', [UserController::class, "login"]); //for local system token login
    Route::get('artists', [ArtistApiController::class, "index"]);
    // Route::get('medias', [MediaController::class, "getApiMedias"]); //unused
    Route::get('teams', [TeamController::class, "getApiTeams"]);
    Route::get('filters', [FilterController::class, "getApiFilters"]);
    Route::get('/backgrounds', [BackgroundController::class, "indexAction"]);
    Route::get('/cloudinary/signature', [CloudinarySignatureController::class, "generateSignature"]);
    Route::get('/generate-qr/{id}', [QrController::class, 'generateQr']);
    Route::post('/stats/store', [StatController::class, 'store']);
    Route::post('/get-videos', [VideoController::class, 'getVideos'])->name('get.videos');
    Route::get('app_settings/value', [AppSettingsController::class, "show"]);
    Route::get('app_settings/gif', [AppSettingsController::class, "gif"]);
    Route::get('printer-agents/printer-details', [PrinterController::class, 'getDetails']); //node
    Route::get('printer-agents/active', [PrinterAgentDiscoveryController::class, 'active']); //app to server
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/update-mp4', [VideoController::class, 'mp4Callback']); //for mp4 video
        Route::get('/check-webm', [VideoController::class, 'checkWebmSupport']); //for mp4 video
        Route::group(['middleware' => ['validate.printer.IP', 'assigned.printer.user']], function() {
            Route::post('printer-agents/heartbeat', [PrinterController::class, 'heartbeat']); //node
            Route::post('printer-agents/refill-reset', [PrinterController::class, 'refillReset']); //node
            Route::post('printer-agents/register', [PrinterAgentDiscoveryController::class, 'register']); //node to server
            Route::post('printer-agents/printer-mail', [PrinterController::class, 'sendMail']); //node to server
        });
    });
});


// Route::get('artists/{artist}', [ArtistApiController::class, "show"]); //testing
// Route::middleware('auth:sanctum')->group( function () {
//     Route::get('artists/search', [ArtistApiController::class, "search"]); //testing
//     Route::post('artists', [ArtistApiController::class, "store"]); //testing
//     Route::delete('artists/{artist}', [ArtistApiController::class, "destroy"]); //testing
//     Route::patch('artists/{artist}', [ArtistApiController::class, "update"]); //testing
// });

// Route::post('player-media-count/create', [StatController::class, 'storePlayerMediaCount']); //no method in controller
// Route::get('player-media-count/{player_id}/{type}', [StatController::class, 'getPlayerMediaCount']); //no method in controller
// Route::get('/stats', [StatController::class, 'index']); //no method in controller
// Route::post('login', [UserController::class, "login"]); //no method in controller

// Route::post('upload', [ImageUploadController::class, "upload"]); //never called
// Route::post('register', [UserController::class, "register"]); //never called
