<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Helpers\ResponseHelper;
use App\Models\Address;
use App\Models\Banner;
use App\Models\Bid;
use App\Models\Cart;
use App\Models\CartProduct;
use App\Models\Category;
use App\Models\City;
use App\Models\Country;
use App\Models\InfoSetting;
use App\Models\Interest;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Review;
use App\Models\SubCategory;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WishlistProduct;
use App\Services\AchievementService;
use App\Services\ValidationService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ResponseController extends Controller
{
    public $errors;
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->errors = null;
        $this->validationService = $validationService;
    }

    public function directValidation(array $rules, array $messages = [], $data = null)
    {
        $data = $data ?? request()->all(); // Use null coalescing to get data.
        $validator = Validator::make($data, $rules, $messages);

        // Check if validation fails
        if ($validator->fails()) {
            $this->errors = $validator->errors(); // Capture all error messages
            return $this->sendError(); // Call sendError to handle the response
        }

        // Return validated data if successful.
        return $validator->validated();
    }

    public function sendError($message = null, $array = true)
    {
        // Use the captured errors if any
        $message = $this->errors ? $this->errors->first() : ($message ?: __('api.err_something_went_wrong'));

        // Send the response with the error messages
        return ResponseHelper::send(412, $message, ($array) ? [] : new \stdClass());
    }

    public function sendResponse($status, $message, $result = null, $extra = null)
    {
        return ResponseHelper::send($status, $message, $result, $extra);
    }

    // User all data (Using for:- login, signup, notificationPreference, setUpProfileStep1, setUpProfileStep2, setUpProfileStep3,
    // setUpProfileStep4, setUpProfileStep5, getProfileData, changePassword, getProfile, editProfile, updateEmail, updateMobile,
    // notificationFlag)
    public function get_user_data($token = null)
    {
        // Retrieve only the required fields (signup fields) from the user
        $user_data = User::where('id', Auth::id())->with('userInterests.interest','social_logins')->first();
        // $walletBalance = Wallet::where('user_id',Auth::id())->latest()->first('total_amount');
        $walletBalance = getWalletBalance($user_data->id);

        $subscription = $user_data->subscriptions;
        $is_subscribe = false;

        $plan_ends_at = "";
        if(isset($subscription) && $subscription->count() > 0){
            $latest_sub = $user_data->subscriptions()->latest()->first();
            $carbon_now = Carbon::now();
            $plan_ends_at = Carbon::parse($latest_sub->plan_end_at)->format('d M Y');
            if(!empty($latest_sub->plan_end_at)){
                if(Carbon::parse($latest_sub->plan_end_at)->greaterThanOrEqualTo($carbon_now)){
                    $is_subscribe = true;
                }
            }
        }
        else{
            $latest_sub = null;
        }

        if($user_data->is_subscribe == "yes"){
            // if(Carbon::parse($user_data->expiry_date)->gte($carbon_now)){
            //     $is_subscribe = true;
            // }
            if(strtolower($user_data->purchase_by) == "admin"){
                $is_subscribe = true;
                $plan_ends_at = Carbon::parse($user_data->expiry_date)->format('d M Y');
            }
        }
        else{
            $is_subscribe = false;
        }

        $refer_info = InfoSetting::where("type","refer")->latest()->get();
        $donate_info = InfoSetting::where("type","donate")->latest()->get();
        $service= New AchievementService();
        $myLeaderboard=$service->getUserHistory($user_data->id);
        return [
            'id' => $user_data->id,
            'first_name' => $user_data->first_name ?? '',
            'last_name' => $user_data->last_name ?? '',
            'nickname' => $user_data->nickname ?? '',
            'email' => $user_data->email ?? '',
            'country_code' => $user_data->country_code,
            'mobile' => $user_data->mobile,
            'profile_image' => $user_data->profile_image,
            'bod' => $user_data->bod ?? '',
            "unique_id" => $user_data->unique_id ?? '',
            'gender' => $user_data->gender ?? '',
            'national_id_number' => $user_data->national_id_number ?? '',
            'latitude' => $user_data->latitude ?? '',
            'longitude' => $user_data->longitude ?? '',
            'address_line_1' => $user_data->address_line_1 ?? '',
            'address_line_2' => $user_data->address_line_2 ?? '',
            'country' => $user_data->country ?? '',
            'city' => $user_data->city ?? '',
            'linkedln_url' => $user_data->linkedln_url ?? '',
            'facebook_url' => $user_data->facebook_url ?? '',
            'instagram_url' => $user_data->instagram_url ?? '',
            'twitter_url' => $user_data->twitter_url ?? '',
            'other_url' => $user_data->other_url ?? '',
            'user_type' => $user_data->user_type ?? '',
            'profile_steps' => $user_data->profile_steps ?? '',
            'profile_status' => $user_data->profile_status ?? '',
            'notification' => $user_data->notification,
            'created_at' => $user_data->created_at ?? '',
            'token' => $token ?? '',
            'interests' => $user_data->userInterests->map(function ($userInterest) {
                return [
                    'id' => $userInterest->interest?->id,
                    'name' => $userInterest->interest?->name,
                ];
            }),
            'wallet_balance' => $walletBalance ? number_format($walletBalance, 2, '.', '') : "0.00",

            // "wallet_balance" => $user_data->wallet ?? "0",
            'language' => $user_data->language,
            "is_add_bid_product" => $user_data->is_add_bid_product,
            "auction_badges" => $user_data->auction_badges ?? 0,
            "selling_badges" => $user_data->selling_badges ?? 0,
            "is_subscribe" => $is_subscribe,
            "latest_sub" => $latest_sub,
            'refral_code' => $user_data->referral_code ?? '',
            "refer_info" => $refer_info,
            "donate_info" => $donate_info,
            'is_social_login' => ($user_data->social_logins && count($user_data->social_logins)>0) ? 1 : 0,
            'my_leaderboard' => $myLeaderboard,
        ];
    }

    // All interest (Using for:- interestList)
    public function get_all_interest()
    {
        $allInterest = Interest::where('status', 0)->whereNull('deleted_at')->get(['id', 'name', 'image']);

        $allInterest->transform(function ($interest) {
            return [
                'id' => $interest->id,
                'name' => $interest->name,
                'image' => !empty($interest->image) ? url($interest->image) : '',
            ];
        });

        return $allInterest;
    }

    // All banner (Using for:- home, bannerList)
    public function get_all_banner()
    {
        $allBanner = Banner::where('status', 0)->whereNull('deleted_at')->get(['id', 'url', 'banner_image']);

        $allBanner->transform(function ($banner) {
            return [
                'id' => $banner->id,
                'url' => $banner->url,
                'banner_image' => url($banner->banner_image),
            ];
        });

        return $allBanner;
    }

    // All country (Using for:- country)
    public function get_all_country()
    {
       // $allCountry = Country::where('flag',1)->get(['id', 'name']);
        $allCountry = Country::where('region','Africa')->get(['id', 'name']);
        return $allCountry;
    }

    // All city (Using for:- city)
    public function get_city($country_id)
    {
        $allCity = City::where('country_id', $country_id)
            ->get(['id', 'name']);

        return $allCity;
    }

    // All category (Using for:- home, categoryList)
    public function get_all_category()
    {
        $categories = Category::where('status', 0)
            ->whereNull('deleted_at')
            ->orderBy('position', 'asc')   // 👈 position-wise sorting
            ->get(['id', 'category_name', 'category_image']);

        return $categories->map(function ($category) {
            return [
                'id' => $category->id,
                'category_name' => $category->category_name,
                'category_image' => url($category->category_image),
            ];
        });
    }

    // All subcategory (Using for:- subCategoryList)
    public function get_all_subcategory($category_id)
    {
        $subcategories = SubCategory::where('status', 0)->whereNull('deleted_at')->where('category_id', $category_id)->with('category')
            ->get(['id', 'category_id', 'subcategory_name', 'subcategory_image']);

        $subcategories->transform(function ($subcategory) {
            return [
                'id' => $subcategory->id,
                'category_name' => $subcategory->category->category_name,
                'subcategory_name' => $subcategory->subcategory_name,
                'subcategory_image' => url($subcategory->subcategory_image),
            ];
        });

        return $subcategories;
    }

    // Product already in wishlist or not (Using for:- addToWishlist, removeFromWishlist)
    public function checkProductAlreadyWishlist($user_id, $product_id)
    {
        $alreadyExist = WishlistProduct::where('user_id', $user_id)
            ->where('product_id', $product_id)
            ->get();

        return $alreadyExist;
    }

    // Address list (Using for:- addressList)
    public function get_address_list($user_id)
    {
        $addresses = Address::whereNull('deleted_at')
            ->where('user_id', $user_id)
            ->get();

        return $addresses;
    }

    // Address detail (Using for:- editAddress)
    public function get_address($user_id,$address_id)
    {
        $addresses = Address::whereNull('deleted_at')
            ->where('user_id', $user_id)
            ->where('id', $address_id)
            ->get();

        return $addresses;
    }

    // Product review list (Using for:- productReviewList)
    public function getProductReviewList($product_id,$limit,$offset)
    {
        $limit = $limit ?? 10;
        $offset = $offset ?? 1;

        $productReviews = Review::where('product_id', $product_id)
            ->with(['user' => function ($q) {
                $q->withTrashed(); // fetch active + soft deleted users
            }])
            ->latest()
            ->limit($limit)
            ->offset(($offset - 1) * $limit)
            ->get();

        $reviews = $productReviews->map(function ($review) {
            return [
                'id'          => $review->id,
                'user_id'     => $review->user_id,
                'user_name'  => ($review->user->first_name ?? '') . ' ' . ($review->user->last_name ?? ''),
                'user_image' => $review->user->profile_image ?? '',
                'rating'      => number_format($review->rating, 1),
                'description' => $review->description,
                'date'  => $review->created_at ?? null,
            ];
        });

        return $reviews;
    }

    // User is exist or not
    public function checkUserExist($country_code=null,$value)
    {
        $checkUserExist = User::where('email', $value);
        if($country_code)
        {
            $checkUserExist->where('country_code',$country_code);
        }
        $checkUserExist->whereNull('deleted_at');
        $checkUserExist->first();

        return $checkUserExist;
    }

    // Product data (Using for:- addProduct, addToWishlist)
    public function get_product_data($user_id,$product_id)
    {
        $productData = Product::with(['images'])
            ->whereNull('deleted_at')
            ->where('user_id', $user_id)
            ->where('id', $product_id)
            ->first();

        return $productData;
    }

    // Product data (Using for:- productDetailForVariantProduct)
    public function product_detail($user_id,$product_id)
    {
        $productData = Product::with([
            'category:id,category_name,category_image,status',
            'subcategory:id,subcategory_name,subcategory_image,status',
            'images',
            'fields',
        ])
        ->whereNull('deleted_at')
        ->whereNull('product_id')
        ->where('user_id', $user_id)
        ->where('id', $product_id)
        ->first();

        return $productData;
    }

    // Product data with all details (Using for:- productDetail)
    // public function get_product_detail($product_id,$user_id)
    // {
    //     $subcategoryId = Product::where('id', $product_id)->value('subcategory_id');

    //     $productData = Product::with([
    //         'images',
    //         'fields',
    //         'variantProducts' => function ($q) {
    //             $q->with(['images', 'fields', 'wishlists']);
    //         },
    //         'similarProducts' => function ($q) use ($product_id, $subcategoryId, $user_id) {
    //             $q->where('id', '!=', $product_id)
    //                 ->where('subcategory_id', $subcategoryId)
    //                 ->where('user_id', '!=', $user_id)
    //                 ->where('in_auction',0)
    //                 ->with(['images', 'fields', 'wishlists']);
    //         },
    //         'user:id,first_name,last_name,user_type,nickname,profile_image',
    //         'category:id,category_name,category_image,status',
    //         'subcategory:id,subcategory_name,subcategory_image,status',
    //         'reviews.user' => function ($q) {
    //             $q->select('id', 'first_name', 'last_name', 'profile_image')->withTrashed();
    //         },
    //         'wishlists' => function ($query) use ($user_id) {
    //             $query->where('user_id', $user_id);
    //         },
    //     ])
    //     ->whereNull('deleted_at')
    //     ->withAvg('reviews', 'rating')
    //     ->withCount('reviews')
    //     ->where('id', $product_id)
    //     ->first();

    //     $topBids = Bid::with([
    //         'user:id,first_name,last_name,profile_image'
    //     ])
    //     ->where('product_id', $product_id)
    //     ->orderByDesc('amount')
    //     ->limit(3)
    //     ->get()
    //     ->map(function ($bid) {
    //         return [
    //             'bid_id'     => $bid->id,
    //             'amount'     => number_format($bid->amount, 2, '.', ''),
    //             'user_id'    => $bid->user_id,
    //             'user_name'  => trim(($bid->user->first_name ?? '') . ' ' . ($bid->user->last_name ?? '')),
    //             'user_image' => $bid->user->profile_image ?? '',
    //             'bid_time'   => $bid->created_at,
    //         ];
    //     });

    //     if (!$productData) {
    //         return null; // or handle not found
    //     }

    //     if ($productData->user) {
    //         $userTypeMap = [
    //             1 => 'Free',
    //             2 => 'Community',
    //             3 => 'Business',
    //         ];

    //         $productData->user->user_type = $userTypeMap[$productData->user->user_type] ?? 'Free';
    //     }

    //     // Format main product rating
    //     $productData->reviews_avg_rating = format_rating($productData->reviews_avg_rating);

    //     // Wishlist flag for main product
    //     $productData->is_wishlisted = $productData->wishlists->isNotEmpty() ? 1 : 0;
    //     unset($productData->wishlists);

    //     // Flatten reviews (main product)
    //     if ($productData->reviews) {
    //         $productData->reviews->transform(function ($review) {
    //             if ($review->user) {
    //                 $review->first_name    = $review->user->first_name;
    //                 $review->last_name     = $review->user->last_name;
    //                 $review->profile_image = $review->user->profile_image;
    //             }
    //             unset($review->user);
    //             return $review;
    //         });
    //     }

    //     // Format rating & wishlist for similar products
    //     if ($productData->similarProducts) {
    //         $productData->similarProducts->each(function ($product) use ($user_id) {
    //             $product->reviews_avg_rating = format_rating($product->reviews_avg_rating ?? null);
    //             $product->is_wishlisted = $product->wishlists->where('user_id', $user_id)->isNotEmpty() ? 1 : 0;
    //             unset($product->wishlists);
    //         });
    //     }

    //     // Format rating & wishlist for variant products
    //     if ($productData->variantProducts) {
    //         $productData->variantProducts->each(function ($product) use ($user_id) {
    //             $product->reviews_avg_rating = format_rating($product->reviews_avg_rating ?? null);
    //             $product->is_wishlisted = $product->wishlists->where('user_id', $user_id)->isNotEmpty() ? 1 : 0;
    //             unset($product->wishlists);
    //         });
    //     }

    //     if ($productData->in_auction == 0) {
    //         $productData->reject_reason = '';
    //     }

    //     // ✅ Attach total bids to product object
    //     $productData->topBids = $topBids;

    //     return $productData;
    // }

    public function get_product_detail($product_id, $user_id)
    {
        $subcategoryId = Product::where('id', $product_id)->value('subcategory_id');

        $productData = Product::with([
            'images',
            'fields',
            'variantProducts' => function ($q) {
                $q->with(['images', 'fields', 'wishlists']);
            },
            'similarProducts' => function ($q) use ($product_id, $subcategoryId, $user_id) {
                $q->where('id', '!=', $product_id)
                    ->where('subcategory_id', $subcategoryId)
                    ->where('user_id', '!=', $user_id)
                    ->where('in_auction', 0)
                    ->with(['images', 'fields', 'wishlists']);
            },
            'user:id,first_name,last_name,user_type,nickname,profile_image',
            'category:id,category_name,category_image,status',
            'subcategory:id,subcategory_name,subcategory_image,status',
            'wishlists' => function ($query) use ($user_id) {
                $query->where('user_id', $user_id);
            },
        ])
        ->whereNull('deleted_at')
        ->withAvg('reviews', 'rating')
        ->withCount('reviews')
        ->where('id', $product_id)
        ->first();

        if (!$productData) {
            return null;
        }

        /* ================= BASIC FORMATTING ================= */
        $productData->reviews_avg_rating = format_rating($productData->reviews_avg_rating);
        $productData->is_wishlisted = $productData->wishlists->isNotEmpty() ? 1 : 0;
        unset($productData->wishlists);

        if ($productData->in_auction == 0) {
            $productData->reject_reason = '';
        }

        /* ================= SELLER REVIEWS ================= */
        $productData->seller_reviews = Review::with([
                'user:id,first_name,last_name,profile_image'
            ])
            ->where('review_to', $productData->user_id) // seller id
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($review) {
                return [
                    'id'          => $review->id,
                    'user_id'     => $review->user_id ?? '',
                    'product_id'  => $review->product_id ?? '',
                    'rating'      => format_rating($review->rating),
                    'description' => $review->description,
                    'created_at'  => Carbon::parse($review->created_at)->format('d M Y'),
                    'updated_at'  => $review->updated_at,
                    'deleted_at'  => $review->deleted_at,
                    'first_name'    => $review->user->first_name ?? '',
                    'last_name'     => $review->user->last_name ?? '',
                    'profile_image' => $review->user->profile_image ?? '',
                ];
            });

        /* ================= PRODUCT REVIEWS (WITH TRASHED) ================= */
        $productData->reviews = Review::withTrashed()
            ->with([
                'user:id,first_name,last_name,profile_image'
            ])
            ->where('product_id', $product_id)
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($review) {
                return [
                    'id'            => $review->id,
                    'user_id'       => $review->user_id ?? '',
                    'product_id'    => $review->product_id ?? '',
                    'rating'        => format_rating($review->rating),
                    'description'   => $review->description,
                    'created_at'    => Carbon::parse($review->created_at)->format('d M Y'),
                    'updated_at'    => $review->updated_at,
                    'deleted_at'    => $review->deleted_at,
                    'first_name'    => $review->user->first_name ?? '',
                    'last_name'     => $review->user->last_name ?? '',
                    'profile_image' => $review->user->profile_image ?? '',
                ];
            });

        /* ================= SALES DATA ================= */
        $salesStats = DB::table('order_products as op')
            ->join('orders as o', 'o.id', '=', 'op.order_id')
            ->join('products as p', 'p.id', '=', 'op.product_id')
            ->where('op.product_id', $product_id)
            ->selectRaw('
                COALESCE(SUM(op.quantity), 0) as total_sold_quantity,

                COALESCE(
                    SUM(
                        op.quantity * COALESCE(
                            op.special_price,
                            op.bid_won_price,
                            p.buy_it_now_price
                        )
                    ),
                    0
                ) as product_revenue
            ')
            ->first();

        $productData->total_sold_quantity = (int) $salesStats->total_sold_quantity;
        $productData->product_revenue = number_format(
            $salesStats->product_revenue,
            2,
            '.',
            ''
        );

        $productData->total_sold_quantity = (int) $salesStats->total_sold_quantity;
        $productData->product_revenue = number_format($salesStats->product_revenue, 2, '.', '');

        /* ================= SALES HISTORY ================= */
        $productData->sales_history = DB::table('order_products as op')
            ->join('orders as o', 'o.id', '=', 'op.order_id')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->join('products as p', 'p.id', '=', 'op.product_id')
            ->where('op.product_id', $product_id)
            ->orderByDesc('o.created_at')
            ->select([
                DB::raw("CONCAT(u.first_name, ' ', u.last_name) as buyer_name"),
                'op.quantity as sold_quantity',

                /* ✅ Unit price with FINAL fallback */
                DB::raw('
                    COALESCE(
                        op.special_price,
                        op.bid_won_price,
                        p.buy_it_now_price
                    ) as unit_price
                '),

                /* ✅ Total amount with FINAL fallback */
                DB::raw('
                    (op.quantity * COALESCE(
                        op.special_price,
                        op.bid_won_price,
                        p.buy_it_now_price
                    )) as total_amount
                '),

                'o.created_at as sold_at'
            ])
            ->get();

        /* ================= TOP BIDS (AUCTION) ================= */
        $productData->topBids = Bid::with(['user:id,first_name,last_name,profile_image'])
            ->where('product_id', $product_id)
            ->orderByDesc('amount')
            ->limit(3)
            ->get()
            ->map(function ($bid) {
                return [
                    'bid_id'     => $bid->id,
                    'amount'     => number_format($bid->amount, 2, '.', ''),
                    'user_id'    => $bid->user_id,
                    'user_name'  => trim(($bid->user->first_name ?? '') . ' ' . ($bid->user->last_name ?? '')),
                    'user_image' => $bid->user->profile_image ?? '',
                    'current_winner' => $bid->is_current,
                    'is_payment_done' => $bid->is_payment_done,
                    'bid_time'   => $bid->created_at,
                    'payment_time' => $bid->auction_won_time ? Carbon::parse($bid->auction_won_time)->addHours(48) : '',
                ];
            });

        /* ================= BUY IT NOW BUYER ================= */
        $buyItNowOrder = DB::table('orders as o')
            ->join('users as u', 'u.id', '=', 'o.user_id')
            ->where('o.is_buy_it_now', 1)
            ->whereExists(function ($q) use ($product_id) {
                $q->select(DB::raw(1))
                    ->from('order_products as op')
                    ->whereColumn('op.order_id', 'o.id')
                    ->where('op.product_id', $product_id);
            })
            ->select(
                'u.first_name',
                'u.last_name'
            )
            ->latest('o.created_at')
            ->first();

        $productData->buy_it_now_by = $buyItNowOrder
            ? trim($buyItNowOrder->first_name . ' ' . $buyItNowOrder->last_name)
            : '';

        /* ================= AWARDED TO (AUCTION / ORDER) ================= */
        $awardedTo = '';

        /* 1️⃣ Check auction_wons first */
        $auctionAward = DB::table('auction_wons as aw')
            ->join('users as u', 'u.id', '=', 'aw.user_id')
            ->where('aw.product_id', $product_id)
            ->where('aw.is_awarded_to', 1)
            ->select('u.first_name', 'u.last_name')
            ->first();

        if ($auctionAward) {
            $awardedTo = trim($auctionAward->first_name . ' ' . $auctionAward->last_name);
        } else {
            /* 2️⃣ Fallback to orders */
            $orderAward = DB::table('orders as o')
                ->join('order_products as op', 'op.order_id', '=', 'o.id')
                ->join('users as u', 'u.id', '=', 'o.user_id')
                ->where('op.product_id', $product_id)
                ->where('o.is_awarded_to', 1)
                ->select('u.first_name', 'u.last_name')
                ->latest('o.created_at')
                ->first();

            $awardedTo = $orderAward
                ? trim($orderAward->first_name . ' ' . $orderAward->last_name)
                : '';
        }

        $productData->awarded_to = $awardedTo;

        /* ================= SELLER AVG RATING ================= */
        $sellerAvgRating = DB::table('reviews')
            ->where('review_to', $productData->user_id) // seller id
            ->whereNull('deleted_at')
            ->avg('rating');

        /* Force 2 decimal places */
        $productData->user->average_rating = number_format($sellerAvgRating ?? 0, 2,'.','');

        /* ================= AUCTION RESTART FLAG ================= */
        // Check if payment already done
        $paymentDoneExists = Bid::where('product_id', $product_id)
            ->where('is_payment_done', 1)
            ->exists();

        // Get latest winning bid (is_won = 1)
        $winningBid = Bid::where('product_id', $product_id)
            ->where('is_won', 1)
            ->orderByDesc('auction_won_time')
            ->first();

        if ($productData->in_auction == 0) {
            $productData->auction_restart = 0; // don't restart
        } elseif ($paymentDoneExists) {
            $productData->auction_restart = 0; // don't restart
        } elseif ($winningBid && $winningBid->auction_won_time) {
            $expiryTime = Carbon::parse($winningBid->auction_won_time)->addHours(48);
            // If 48 hours passed → auction restart
            $productData->auction_restart = now('UTC')->greaterThan($expiryTime) ? 1 : 0; // restart
        } else {
            // No winner yet → auction can restart
            $productData->auction_restart = 0; // restart
        }

        return $productData;
    }

    // Product data with all details (Using for:- editProduct)
    public function edit_product_detail($user_id,$product_id)
    {
        $productData = Product::with([
                'images',
                'fields',
                'variantProducts',
                'category:id,category_name,category_image,status',
                'subcategory:id,subcategory_name,subcategory_image,status',
            ])
            ->whereNull('deleted_at')
            ->where('user_id', $user_id)
            ->where('id', $product_id)
            ->first();

        return $productData;
    }

    // Product list (Using for:- productList)
    public function get_products($user_id,$in_auction)
    {
        $productList = Product::with(['images'])
            ->where('user_id', $user_id)
            ->where('in_auction',$in_auction)
            ->withAvg('reviews', 'rating')
            ->whereNull('deleted_at')
            ->whereNull('product_id')
            ->get();

        // format extra attributes per product
        $productList->transform(function ($product) {
            // Format rating
            $product->reviews_avg_rating = format_rating($product->reviews_avg_rating);

            // Wishlist flag
            $product->is_wishlisted = $product->wishlists->isNotEmpty() ? 1 : 0;

            // Remove relation data if not needed
            unset($product->wishlists);

            return $product;
        });

        return $productList;
    }

    // Wishlist product list (Using for:- wishlistList)
    public function get_wishlist_products($user_id,$limit,$offset)
    {
        $limit = $limit ?? 10;
        $offset = $offset ?? 1;

        $productIds = WishlistProduct::where('user_id', $user_id)
            ->pluck('product_id');

        $products = Product::with(['images']) // 'user', 'category:id,category_name,category_image,status', 'subcategory:id,subcategory_name,subcategory_image,status'
            ->whereIn('id', $productIds)
            ->whereNull('deleted_at')
            ->withAvg('reviews', 'rating')
            ->limit($limit)
            ->offset(($offset - 1) * $limit)
            ->get();

        // format extra attributes per product
        $products->transform(function ($product) {
            // Format rating
            $product->reviews_avg_rating = format_rating($product->reviews_avg_rating);

            // Wishlist flag
            $product->is_wishlisted = $product->wishlists->isNotEmpty() ? 1 : 0;

            // Remove relation data if not needed
            unset($product->wishlists);

            return $product;
        });

        return $products;
    }

    // Recommedede product list (exclude my add products) for home page
    // public function getProducts($userID,$limit,$offset)
    // {
    //     $limit = $limit ?? 18;
    //     $offset = $offset ?? 1;

    //     $products = Product::notOwnedBy($userID)
    //         // ->where('in_auction', '=', 0)
    //         ->where('auction_end',0)
    //         ->where('product_status','active')
    //         ->whereNull('deleted_at')
    //         ->with(['images'])
    //         ->withAvg('reviews', 'rating')
    //         ->with(['wishlists' => function ($query) use ($userID) {
    //             $query->where('user_id', $userID);
    //         }])
    //         ->limit($limit)
    //         ->offset(($offset - 1) * $limit)
    //         ->get();

    //     $products->map(function ($product) {
    //         $product->reviews_avg_rating = format_rating($product->reviews_avg_rating);
    //         $product->is_wishlisted = $product->wishlists->isNotEmpty() ? 1 : 0;
    //         unset($product->wishlists);
    //         return $product;
    //     });

    //     return $products;
    // }

    public function getProducts($userID)//$limit,$offset
    {
        // $limit  = $limit ?? 18;
        // $offset = $offset ?? 1;
        $nowUtc = Carbon::now('UTC');

        $products = Product::notOwnedBy($userID)
            ->where('product_status', 'active')
            ->whereNull('deleted_at')

            // 🔥 MAIN FIX
            ->where(function ($q) use ($nowUtc) {
                // Normal products
                $q->where('in_auction', 0)

                // OR live auction products
                ->orWhere(function ($aq) use ($nowUtc) {
                    $aq->where('in_auction', 1)
                        ->where('auction_end', 0)
                        ->where('auction_start_time', '<=', $nowUtc)
                        ->where('auction_end_time', '>=', $nowUtc);
                });
            })

            ->with(['images'])
            ->withAvg('reviews', 'rating')
            ->with(['wishlists' => function ($query) use ($userID) {
                $query->where('user_id', $userID);
            }])
            ->limit(18) //$limit
            // ->offset(($offset - 1) * $limit)
            ->get();

        $products->map(function ($product) {
            $product->reviews_avg_rating = format_rating($product->reviews_avg_rating);
            $product->is_wishlisted = $product->wishlists->isNotEmpty() ? 1 : 0;
            unset($product->wishlists);
            return $product;
        });

        return $products;
    }

    // All product list (exclude my add products) for home page
    // public function getSellingProducts($userID,$limit,$offset)
    // {
    //     $limit = $limit ?? 50;
    //     $offset = $offset ?? 1;

    //     $products = Product::notOwnedBy($userID)
    //         // ->where('in_auction', 0)
    //         ->where('auction_end',0)
    //         ->where('product_status', 'active')
    //         ->whereNull('deleted_at')
    //         ->with(['images'])
    //         ->withAvg('reviews', 'rating')
    //         ->limit($limit)
    //         ->offset(($offset - 1) * $limit)
    //         ->get();

    //     $products->map(function ($product) {
    //         $product->reviews_avg_rating = format_rating($product->reviews_avg_rating);
    //         $product->is_wishlisted = $product->wishlists->isNotEmpty() ? 1 : 0;
    //         unset($product->wishlists);
    //         return $product;
    //     });

    //     return $products;
    // }

    public function getSellingProducts($userID, $limit, $offset)
    {
        $limit  = $limit ?? 50;
        $offset = $offset ?? 1;
        $nowUtc = Carbon::now('UTC');

        $products = Product::notOwnedBy($userID)
            ->where('product_status', 'active')
            ->whereNull('deleted_at')

            // 🔥 MAIN LOGIC
            ->where(function ($q) use ($nowUtc) {

                // Normal selling products
                $q->where('in_auction', 0)

                // OR live auction products
                ->orWhere(function ($aq) use ($nowUtc) {
                    $aq->where('in_auction', 1)
                        ->where('auction_end', 0)
                        ->where('auction_start_time', '<=', $nowUtc)
                        ->where('auction_end_time', '>=', $nowUtc);
                });
            })

            ->with(['images'])
            ->withAvg('reviews', 'rating')
            ->limit($limit)
            ->offset(($offset - 1) * $limit)
            ->get();

        $products->map(function ($product) {
            $product->reviews_avg_rating = format_rating($product->reviews_avg_rating);
            $product->is_wishlisted = $product->wishlists->isNotEmpty() ? 1 : 0;
            unset($product->wishlists);
            return $product;
        });

        return $products;
    }

    // User data (Using for:- home)
    public function getUserData($userID)
    {
        return User::find($userID);
    }

    // Notification list (Using for:- notificationList)
    public function get_notification_list($user_id,$limit,$offset)
    {
        $limit = $limit ?? 10;
        $offset = $offset ?? 1;

        $notificationList = Notification::where('user_id',$user_id)->limit($limit)->offset(($offset - 1) * $limit)->latest()->get();

        return $notificationList;
    }

    // Cart count (Using for:- home)
    public function getCartCount($userID)
    {
        $cart = Cart::where('user_id', $userID)->first();
        if(!empty($cart))
        {
            return CartProduct::where('cart_id',$cart->id)->count();
        }
        else
        {
            return 0;
        }
    }

    // Notification count (Using for:- home)
    public function getNotificationCount($userID)
    {
        // return Notification::where('user_id', $userID)
        //     ->whereNull('read')
        //     ->count(); // or 0 if not implemented
        return 0;
    }

    // Products based on category & subcategory id (Using for:- exploreProducts)
    public function getAllProducts($userID,$categoryID,$subcategoryID)
    {
        $allProduct = Product::notOwnedBy($userID)
            ->where('in_auction','=',0)
            ->where('category_id',$categoryID)
            ->where('subcategory_id',$subcategoryID)
            ->whereNull('deleted_at')
            ->with(['images'])
            ->get();

        return $allProduct;
    }
}
