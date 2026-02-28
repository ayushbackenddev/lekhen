<?php

use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\BiddingRuleController;
use App\Http\Controllers\Admin\LostAndFoundController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\GeneralController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ReferralController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\GuestController;
use App\Http\Controllers\Admin\InfoController;
use App\Http\Controllers\Admin\InterestController;
use App\Http\Controllers\Admin\MinimumWalletBalanceController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SubAdminController;
use App\Http\Controllers\Admin\SubCategoryController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\Admin\WithdrawController;
use Illuminate\Support\Facades\Artisan;

use App\Http\Controllers\Admin\SellerAchievementController;
/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
|
| Here is where you can register admin routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/clear-all', function () {
    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('route:clear');
    Artisan::call('view:clear');
    Artisan::call('optimize:clear'); // clears compiled files

    return response()->json([
        'status' => true,
        'message' => 'All caches (config, route, view, optimize) cleared successfully.'
    ]);
});

Route::group(['middleware' => 'guest'], function () {
    Route::get('login', [GuestController::class, 'getLogin'])->name('login');
    Route::post('login', [GuestController::class, 'postLogin'])->name('login.post');
    Route::get('forgot-password', [GuestController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('forgot-password', [GuestController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('reset-password/{token}', [GuestController::class, 'showResetForm'])->name('password.reset');
    Route::post('reset-password', [GuestController::class, 'reset'])->name('password.update');
});

Route::group(['middleware' => ['auth']], function () {
    Route::get('/sub-dashboard', [GeneralController::class, 'subDashboard'])->name('sub-dashboard');
});

Route::group(['middleware' => ['auth', 'is_admin']], function () {
    Route::get('/', [GeneralController::class, 'dashboard'])->name('dashboard');
    // Route::get('/sub-dashboard', [GeneralController::class, 'subDashboard'])->name('sub-dashboard');

    Route::get('/logout', [GeneralController::class, 'logout'])->name('logout');
    // Profile
    Route::get('profile', [GeneralController::class, 'getProfile'])->name('profile');
    Route::post('profile', [GeneralController::class, 'updateProfile'])->name('profile.update');
    // Change Password
    Route::get('change-password', [GeneralController::class, 'showChangePasswordForm'])->name('change-password');
    Route::post('change-password', [GeneralController::class, 'updatePassword'])->name('change-password.update');
    // Site Settings
    Route::get('site-settings', [GeneralController::class, 'getSetting'])->name('site-settings');
    Route::post('site-settings', [GeneralController::class, 'settingUpdate'])->name('site-settings.update');
    // Version Settings
    Route::get('version-settings', [GeneralController::class, 'getVersionSetting'])->name('version-settings');
    Route::get('version-index', [GeneralController::class, 'VersionList'])->name('version.index');
    // Credentials
    Route::get('credentials', [GeneralController::class, 'getCredentials'])->name('credentials');
    Route::post('credentials', [GeneralController::class, 'credentialsUpdate'])->name('credentials.update');

    // Contents
    Route::resource('contents', ContentController::class);

    // Terms Condition (Bid)
    Route::resource('bid', ContentController::class);

    // Users
    Route::resource('users', UserController::class);
    Route::get('users/update-status/{id}', [UserController::class, 'updateStatus'])->name('users.update-status');
    Route::get('users/update-bid-status/{id}', [UserController::class, 'updateBidStatus'])->name('users.update-bid-status');
    Route::get('user/{id}/subscriptions', [UserController::class, 'subscriptions'])->name('users.subscriptions');
    Route::get('user/{id}/wallet', [UserController::class, 'wallet'])->name('users.wallet');
    Route::get('user/{id}/orders', [UserController::class, 'orders'])->name('users.orders');
    Route::get('user/{id}/ratings', [UserController::class, 'ratingReview'])->name('users.ratings');

    // Interest
    Route::resource('interests', InterestController::class);
    Route::get('interests/update-status/{id}', [InterestController::class, 'updateStatus'])->name('interests.update-status');

    // Referrals
    Route::get('referrals', [ReferralController::class, 'index'])->name('referrals.index');

    // Banner
    Route::resource('banners', BannerController::class);
    Route::get('banners/update-status/{id}', [BannerController::class, 'updateStatus'])->name('banners.update-status');

    // Lost And Found
    Route::resource('lost-and-found', LostAndFoundController::class)->only(['index','show','destroy']);

    // Info
    Route::resource('info-settings', InfoController::class);
    Route::get('info-settings/terms-conditions', [InfoController::class, 'termsConditions'])->name('info-settings.terms-conditions');
    Route::get('info-settings/update-status/{id}', [InfoController::class, 'updateStatus'])->name('info-settings.update-status');

    // Order Cancel Reason
    Route::resource('order-cancel-reason', OrderController::class);

    // Info
    Route::resource('withdraws', WithdrawController::class);
    Route::get('withdraws/update-status/{id}', [WithdrawController::class, 'updateStatus'])->name('withdraws.update-status');


    // Category
    Route::resource('category', CategoryController::class);
    Route::post('category/re-order', [CategoryController::class, 'reOrder'])->name('category.re-order');


    // Sub-Category
    Route::resource('subcategory', SubCategoryController::class);
    Route::post('subcategory/re-order', [SubCategoryController::class, 'reOrder'])->name('subcategory.re-order');

    // Subscription
    Route::resource('subscription', SubscriptionController::class);

    // Permission
    Route::resource('permission', PermissionController::class);

    // Sub-Admin
    Route::resource('sub-admin', SubAdminController::class);
    Route::get('sub-admin/update-status/{id}', [SubAdminController::class, 'updateStatus'])->name('sub-admin.update-status');

    // Minimum Wallet Balance
    Route::get('minimum-wallet-balance', [MinimumWalletBalanceController::class, 'showMinimumWalletBalanceForm'])->name('minimum-wallet-balance');
    Route::post('minimum-wallet-balance', [MinimumWalletBalanceController::class, 'updateMinimumWalletBalance'])->name('minimum-wallet-balance.update');

    // Bidding Terms & Condition
    Route::get('bidding-terms-conditions', [BiddingRuleController::class, 'termsConditions'])->name('bidding-terms-conditions');
    Route::patch('bidding-terms-conditions/{content}', [BiddingRuleController::class, 'updateTermsConditions'])->name('bidding-terms-conditions.update');
    // Minimum Wallet Balance
    Route::get('penalty-unpaid-invoice', [BiddingRuleController::class, 'showPenaltyUnpaidInvoiceForm'])->name('penalty-unpaid-invoice');
    Route::post('penalty-unpaid-invoice', [BiddingRuleController::class, 'updatePenaltyUnpaidInvoice'])->name('penalty-unpaid-invoice.update');
    // Minimum Wallet Balance
    // Seller Achievements
    Route::get('seller-achievements', [SellerAchievementController::class, 'index'])->name('seller-achievements.index');
    Route::get('auction-product-withdraw-charge', [BiddingRuleController::class, 'showAuctionProductWithdrawForm'])->name('auction-product-withdraw-charge');
    Route::post('auction-product-withdraw-charge', [BiddingRuleController::class, 'updateAuctionProductWithdraw'])->name('auction-product-withdraw-charge.update');

    // Products (Auction & Selling)
    Route::get('product/auction-products', [ProductController::class, 'auctionProducts'])->name('product.auction-products');
    Route::get('product/selling-products', [ProductController::class, 'sellingProducts'])->name('product.selling-products');
    Route::get('product/product-details/{id}', [ProductController::class, 'productDetails'])->name('product.product-details');
    Route::post('product/update-status', [ProductController::class, 'updateStatus'])->name('product.update-status');
    Route::post('product/reviews/{id}', [ProductController::class, 'destroy'])->name('product.reviews.delete');

    // Approve & Reject (Product)
    Route::post('products/approve', [ProductController::class, 'approve'])->name('products.approve');
    Route::post('products/reject', [ProductController::class, 'reject'])->name('products.reject');
});
Route::get('user-availability-checker', [GeneralController::class, 'availabilityCheckerUser'])->name('user-availability-checker');
Route::get('availability-checker', [GeneralController::class, 'availabilityChecker'])->name('availability-checker');
