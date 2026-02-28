<?php

use App\Http\Controllers\Api\V1\AddressController;
use App\Http\Controllers\Api\V1\AuctionProductController;
use App\Http\Controllers\Api\V1\BidController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\V1\GuestController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\OrderDeliveryController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\WalletController;
use App\Http\Controllers\Api\V1\LostAndFoundController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/
Route::prefix('V1')->group(function () {
    // Auth Flow, Country List, City List, Content & Version Check API
        Route::post('login', [GuestController::class, 'login']);
        Route::post('signup', [GuestController::class, 'signup']);
        Route::post('send-otp', [GuestController::class, 'sendOtp']);
        Route::post('verify-otp', [GuestController::class, 'verifyOtp']);
        Route::post('reset-password', [GuestController::class, 'resetPassword']);
        Route::get('content/{slug}', [GuestController::class, 'getContent']);
        Route::post('version-checker', [GuestController::class, 'versionChecker']);
        Route::post('forgot-password', [GuestController::class, 'forgotPassword']);
        Route::get('country', [GuestController::class, 'country']);
        Route::post('city', [GuestController::class, 'city']);

        Route::post('check-social-ability', [GuestController::class, 'checkSocialAbility']);
        Route::post('social-register', [GuestController::class, 'socialRegister']);

    Route::middleware('auth:sanctum', 'check.user.status')->group(function () {
        Route::get('profile', [UserController::class, 'getProfile']);
        Route::put('profile', [UserController::class, 'editProfile']);
        Route::post('notification-flag', [UserController::class, 'notificationFlag']);
        Route::post('notifications', [UserController::class, 'notificationList']);
        Route::put('change-email', [UserController::class, 'updateEmail']);
        Route::put('change-mobile', [UserController::class, 'updateMobile']);

        Route::post('store_subscription', [UserController::class, 'storeSubscription']);
        Route::post('restore_plan', [UserController::class, 'restore_plan']);

        // Change Password, Logout & Delete Account Flow
            Route::post('change-password', [ProfileController::class, 'changePassword']);
            Route::post('logout', [ProfileController::class, 'logout']);
            Route::delete('delete-account', [ProfileController::class, 'deleteAccount']);
            Route::post('update-language', [ProfileController::class, 'updateLanguage']);

        // New API's (Interest, Banner, Category & Subcategory List API)
            Route::post('interest-list', [UserController::class, 'interestList']);
            Route::post('banner-list', [UserController::class, 'bannerList']);
            Route::post('category-list', [UserController::class, 'categoryList']);
            Route::post('subcategory-list', [UserController::class, 'subCategoryList']);

        // Profile Flow, Update Mobile & Update Email Flow
            Route::post('step-1', [ProfileController::class, 'setUpProfileStep1']);
            Route::post('step-2', [ProfileController::class, 'setUpProfileStep2']);
            Route::post('step-3', [ProfileController::class, 'setUpProfileStep3']);
            Route::post('step-4', [ProfileController::class, 'setUpProfileStep4']);
            Route::post('step-5', [ProfileController::class, 'setUpProfileStep5']);
            Route::post('get-profile-data', [ProfileController::class, 'getProfileData']);
            Route::post('send-otp-change', [ProfileController::class, 'sendOtpForEmailOrMobileUpdate']);
            Route::post('verify-otp-change', [ProfileController::class, 'verifyOtpForEmailOrMobileUpdate']);

        // Address Flow
            Route::post('add-address', [AddressController::class, 'addAddress']);
            Route::post('update-address', [AddressController::class, 'updateAddress']);
            Route::post('delete-address', [AddressController::class, 'deleteAddress']);
            Route::post('address-list', [AddressController::class, 'addressList']);
            Route::post('edit-address', [AddressController::class, 'editAddress']);
            Route::post('make-primary', [AddressController::class, 'makeAddressPrimary']);

        // Product Flow, Wishlist Flow, Explore Flow, Review Flow & Home Flow
            Route::post('add-product', [ProductController::class, 'addProduct']);
            Route::post('edit-product', [ProductController::class, 'editProduct']);
            Route::post('update-product', [ProductController::class, 'updateProduct']);
            Route::post('delete-product', [ProductController::class, 'deleteProduct']);
            Route::post('product-detail', [ProductController::class, 'productDetail']);
            Route::post('add-to-wishlist', [ProductController::class, 'addToWishlist']);
            Route::post('wishlist-list', [ProductController::class, 'wishlistList']);
            Route::post('remove-from-wishlist', [ProductController::class, 'removeFromWishlist']);
            Route::post('explore-products', [ProductController::class, 'exploreProducts']);
            Route::get('explore-info', [ProductController::class, 'exploreInfo']);
            Route::post('give-review', [ProductController::class, 'reviewProduct']);
            Route::post('review-list', [ProductController::class, 'productReviewList']);
            Route::post('home', [ProductController::class, 'home']);
            Route::get('selling-product-list', [ProductController::class, 'sellingProductList']);
            Route::post('active-product-list', [ProductController::class, 'activeProductList']);
            Route::get('ended-product-list', [ProductController::class, 'endedProductList']);
            Route::post('product-list', [ProductController::class, 'productList']);
            Route::post('product-detail-for-variant', [ProductController::class, 'productDetailForVariantProduct']);
            Route::post('show-product-rating', [ProductController::class, 'showProductRating']);
            Route::post('search', [ProductController::class, 'search']);
            Route::post('delete-image', [ProductController::class, 'deleteImage']);

            Route::post('auction-selling-product-list', [AuctionProductController::class, 'auctionProductListSelling']);
            Route::get('auction-buying-product-list', [AuctionProductController::class, 'auctionProductListBuying']);
            Route::post('my-bid-product-list', [AuctionProductController::class, 'myBidProductList']);
            Route::post('auction-product-detail', [AuctionProductController::class, 'auctionProductDetail']);
            Route::post('live-checking', [AuctionProductController::class, 'checkingLiveAuctionDetails']);
            Route::post('invoice-before-payment', [AuctionProductController::class, 'invoiceBeforePayment']);
            Route::post('manual-assign-winner', [AuctionProductController::class, 'manualAssignWinner']);
            Route::post('accept-reject', [AuctionProductController::class, 'acceptReject']);

        // Cart Flow
            Route::post('add-to-cart', [CartController::class, 'addToCart']);
            Route::post('remove-from-cart', [CartController::class, 'removeFromCart']);
            Route::get('cart-data', [CartController::class, 'cartData']);
            Route::post('update-quantity', [CartController::class, 'updateQuantity']);
            Route::post('checkout', [CartController::class, 'checkout']);

        // Order Flow
            Route::post('my-orders', [OrderController::class, 'myOrders']);
            Route::post('order-detail', [OrderController::class, 'orderDetail']);
            Route::post('cancel-order', [OrderController::class, 'cancelOrder']);
            Route::post('change-order-status', [OrderController::class, 'changeOrderStatus']);
            Route::post('repeat-order', [OrderController::class, 'repeatOrder']);
            Route::post('invoice-after-payment', [OrderController::class, 'invoiceAfterPayment']);
            Route::get('invoice/pdf/{orderId}', [OrderController::class, 'downloadInvoice']);
            Route::get('order-cancel-reason', [OrderController::class, 'orderCancelReasonList']);

        // Notification List
            Route::post('notification-list', [NotificationController::class, 'notificationList']);
            Route::post('notification-preference', [NotificationController::class, 'notificationPreference']);

        // Chat flow
            Route::post('send-message', [ChatController::class, 'sendMessage']);
            Route::post('chat-list', [ChatController::class, 'chatList']);
            Route::post('chat-history', [ChatController::class, 'chatHistory']);
            Route::post('chat-delete', [ChatController::class, 'deleteChat']);

        // Bids
            Route::post('place-update-bid', [BidController::class, 'placeOrUpdateBid']);

        // Wallet
            Route::post('add-amount-to-wallet', [WalletController::class, 'addAmountToWallet']);
            Route::post('withdraw-request', [WalletController::class, 'withdrawRequest']);
            Route::post('wallet-history', [WalletController::class, 'walletHistory']);

        // Referral
            Route::get('referral-stats', [UserController::class, 'getReferralStats']);
            Route::post('referred-users', [UserController::class, 'getReferredUsers']);
            Route::post('validate-referral-code', [UserController::class, 'validateReferralCode']);

        // Order Delivery (send_otp, verify_otp)
            Route::post('send-otp-delivery', [OrderDeliveryController::class, 'sendOtpDelivery']);
            Route::post('verify-otp-delivery', [OrderDeliveryController::class, 'verifyOtpDelivery']);

            Route::post('change-status', [ProductController::class, 'changeProductStatus']);

        // Lost and Found
            Route::post('lost-found-create', [LostAndFoundController::class, 'create']);
            Route::get('lost-found-list', [LostAndFoundController::class, 'listItems']);
            Route::post('lost-found-detail', [LostAndFoundController::class, 'detail']);
            Route::post('lost-found-edit', [LostAndFoundController::class, 'edit']);
            Route::post('lost-found-delete', [LostAndFoundController::class, 'delete']);
            Route::get('lost-found-my-items', [LostAndFoundController::class, 'myItems']);

        // leaderboard
            Route::post('leaderboard', [GuestController::class, 'leaderboard']);
    });

    Route::post('update-flag', [GuestController::class, 'updateCountryFlag']);
});
