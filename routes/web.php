<?php

use App\Http\Controllers\Admin\GeneralController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/
Route::get('update-auction', [GeneralController::class, 'updateAuctionNotification']);
Route::get('ganrate-unique_id', [GeneralController::class, 'genrateUniqueId']);
Route::get('update-auction-badge', [GeneralController::class, 'updateAuctioBadge']);

Route::post("check-sub", function () {
    return AndroidSubsNotification();
});

Route::get('product-auto-approve', function () {
    Artisan::call('products:auto-approve');
    //0 0 * * * curl http://theaxelapps.in/dev/lekhan/product-auto-approve
});


Route::get('product-auction-end', function () {
    Artisan::call('auction:process');
    //0 0 * * * curl http://theaxelapps.in/dev/lekhan/product-auction-end
});


Route::post("v2/check-ios-sub", function () {
    return appleJWSDecoder();
});


Route::redirect('/', 'admin/login')->name('dashboard');


