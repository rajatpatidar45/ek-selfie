<?php

use App\Http\Controllers\AdminsController;
use App\Http\Controllers\AppSettingController;
use App\Http\Controllers\ArtistController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\CombinationController;
use App\Http\Controllers\FilterController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\VideosController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PrinterController;
use App\Http\Controllers\PrinterUserController;
use App\Http\Controllers\ActivityLogController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BackgroundController;
use App\Http\Controllers\AppSetting;
use App\Http\Controllers\VideoController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


Auth::routes(['register' => false]);

// Route::get('/validate_2fa', [OtpController::class, 'indexAction'])->name('2fa');
// Route::post('/validate_2fa', [OtpController::class, 'verifyAction'])->name('2fa.verify');
// Route::post('/validate_2fa/resend', [OtpController::class, 'resendAction'])->name('2fa.resend');

Route::group(['prefix' => 'admin','middleware' => ['auth', '2fa', 'XssSanitizer', 'guest.printer.only']], function() {
    // Route::get('/', function(){
    //     return redirect()->route('artists.index');
    // })->name('admin');
    
    Route::get('/',[ArtistController::class,'index'])->name('dashboard.index');
    // Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
    // Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/artists', [ArtistController::class, 'index'])->name('artists.index');
    Route::get('/admins', [App\Http\Controllers\AdminsController::class, 'index'])->name('admins.index');
    Route::get('/app-settings', [AppSettingController::class, 'index'])->name('app_settings');
    Route::get('/gallery', [App\Http\Controllers\GalleryController::class, 'index'])->name('gallery');
    Route::post('/app_settings/store', [AppSettingController::class, 'store'])->name('app_settings.store');
    Route::post('/app_settings/update', [AppSettingController::class, 'update'])->name('app_settings.update');
    
    /** Artist */
    Route::get('/artists/create', [ArtistController::class, 'create'])->name('artist.create');
    Route::post('/artists/store', [ArtistController::class, 'store'])->middleware('header-policy')->name('artist.store');
    Route::get('/artist/{artist}', [ArtistController::class, 'view'])->name('artist.view');
    Route::get('/artist/{artist}/edit', [ArtistController::class, 'edit'])->name('artist.edit');
    Route::post('/artist/{artist_id}/update', [ArtistController::class, 'update'])->middleware('header-policy')->name('artist.update');
    Route::post('/artist/{artist_id}/upload-media', [ArtistController::class, 'uploadMedia'])->middleware('header-policy')->name('artist.uploadMedia');
    Route::get('/artist/{artist}/delete', [ArtistController::class, 'delete'])->name('artist.delete');

    /**************** Filters routes ********************/
    Route::group(['prefix' => 'filters'], function() {
        Route::get('/', [FilterController::class, 'indexAction'])->name('filters.index');
        Route::get('/create', [FilterController::class, 'createAction'])->name('filter.create');
        Route::post('/store', [FilterController::class, 'storeAction'])->middleware('header-policy')->name('filter.store');
        Route::get('/{filter}/edit', [FilterController::class, 'editAction'])->name('filter.edit');
        Route::post('/{filter}/update', [FilterController::class, 'updateAction'])->middleware('header-policy')->name('filter.update');
        Route::post('/{filter}/delete', [FilterController::class, 'deleteAction'])->name('filter.delete');
    });

    /*************** Teams related path ****************/
    Route::group(['prefix' => 'teams'], function() {
        Route::get('/', [TeamController::class, 'indexAction'])->name('teams.index');
        Route::get('/create', [TeamController::class, 'createAction'])->name('team.create');
        Route::post('/store', [TeamController::class, 'storeAction'])->name('team.store');
        Route::get('/{team}/edit', [TeamController::class, 'editAction'])->name('team.edit');
        Route::post('/{team}/update', [TeamController::class, 'updateAction'])->name('team.update');
        Route::post('/{team}/delete', [TeamController::class, 'deleteAction'])->name('team.delete');
    });

    /*************** Media related path ****************/
    Route::group(['prefix' => 'media'], function() {
        Route::get('/', [MediaController::class, 'indexAction'])->name('media.index');
        Route::get('/create', [MediaController::class, 'createAction'])->name('media.create');
        Route::post('/store', [MediaController::class, 'storeAction'])->middleware('header-policy')->name('media.store');
        Route::get('/{media}/edit', [MediaController::class, 'editAction'])->name('media.edit');
        Route::post('/{media}/update', [MediaController::class, 'updateAction'])->middleware('header-policy')->name('media.update');
        Route::post('/{media}/delete', [MediaController::class, 'deleteAction'])->name('media.delete');
    });

     /*************** Media2 (Videos) related path ****************/
    // Route::group(['prefix' => 'videos'], function() {
    //     Route::get('/', [VideosController::class, 'indexAction'])->name('videos.index');
    //     Route::get('/create', [VideosController::class, 'createAction'])->name('videos.create');
    //     Route::post('/store', [VideosController::class, 'storeAction'])->middleware('header-policy')->name('videos.store');
    //     Route::get('/{video}/edit', [VideosController::class, 'editAction'])->name('videos.edit');
    //     Route::post('/{video}/update', [VideosController::class, 'updateAction'])->middleware('header-policy')->name('videos.update');
        Route::post('/{video}/delete', [VideosController::class, 'deleteAction'])->name('videos.delete');
    // });

     /*************** Background related path ****************/
    Route::group(['prefix' => 'background'], function() {
        Route::get('/', [BackgroundController::class, 'indexAction'])->name('background.index');
        Route::post('/store', [BackgroundController::class, 'storeAction'])->name('background.store');
        Route::get('/{id}/edit', [BackgroundController::class, 'editAction'])->name('background.edit');
        Route::post('/update', [BackgroundController::class, 'updateAction'])->name('background.update');
        Route::delete('/{id}/destroy', [BackgroundController::class, 'destroyAction'])->name('background.destroy');
    });

     /*************** Analytics related path ****************/
    Route::group(['prefix' => 'analytics'], function() {
        Route::get('/', [AdminsController::class, 'Analytics'])->name('analytics.index');
        Route::get('/combination-data/{player_id}/{type}', [AdminsController::class, 'combinationData'])->name('analytics.data');
        Route::get('/position-data/{player_id}/{type}', [AdminsController::class, 'positionData'])->name('analytics.position');
        Route::get('/export-stats', [AdminsController::class, 'export'])->name('analytics.export');
    });

    Route::group(['prefix' => 'activity-logs'], function() {
        Route::get('/', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    });
    // Route::get('/video', [VideoController::class, 'indexAction'])->name('video.index');
    Route::get('/printer', [PrinterController::class, 'index'])->name('printer.index');
    Route::get('/printer/alerts', [PrinterController::class, 'alerts'])->name('printer.alerts.index');
    Route::post('/printer/store', [PrinterController::class, 'store'])->name('printer.store');
    Route::post('/printer/{printer}/alerts', [PrinterController::class, 'updateAlertRecipients'])->name('printer.alerts.update');
    Route::get('/printer/stats', [PrinterController::class, 'stats'])->name('printer.stats');
    Route::post('/printer/update', [PrinterController::class, 'updateToggle'])->name('printer.update');
    Route::post('/printer/{printer}/delete', [PrinterController::class, 'destroy'])->name('printer.destroy');
    Route::get('/printer/users', [PrinterUserController::class, 'index'])->name('printer.users.index');
    Route::post('/printer/users/store', [PrinterUserController::class, 'store'])->name('printer.users.store');
    Route::post('/printer/users/{user}/delete', [PrinterUserController::class, 'destroy'])->name('printer.users.destroy');

    /** Admins */
    Route::post('/admin/store', [App\Http\Controllers\AdminsController::class, 'store'])->name('admin.store');

    Route::get('/users/{user}/destroy',[UserController::class, 'destroy'])->name('users.destroy');

    /**zip */
    Route::get('/zip-download', [App\Http\Controllers\ZipController::class, 'dispatchZipCreation'])->name('zip.download');
    Route::get('/download-zip/{folderName}', [App\Http\Controllers\ZipController::class, 'downloadZip'])->name('download-zip');
    Route::get('/zips', [App\Http\Controllers\ZipController::class, 'zipShow'])->name('zip');
    Route::get('/zips/download/{id}', [App\Http\Controllers\ZipController::class, 'zipDownload'])->name('download.zip');

    Route::get('/user/search/images', [UserController::class, 'searchImageByUser'])->name('user.image');
    Route::get('/image/delete/{id}', [App\Http\Controllers\GalleryController::class, 'imageDelete'])->name('image.delete');

});

 Route::post('/verify-passcode', [AppSettingController::class, 'verifyPasscode'])->name('verifypasscode');
 
//  Route::get('/video-page', [VideoController::class, 'index'])->name('video.page');
//  Route::post('/get-videos', [VideoController::class, 'getVideos'])->name('get.videos');

// Route::fallback(function () {
Route::middleware(['header-policy'])->group(function () {
    Route::any('{any?}', [HomeController::class, 'index'])->where('any', '.*')->name('home');
});
