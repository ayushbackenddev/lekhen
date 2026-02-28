<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\AuctionWon;
use App\Models\AuctionWonProduct;
use App\Models\Bid;
use App\Models\Wallet;
use App\Models\BiddingWalletRule;
use App\Models\GeneralSetting;
use App\Models\InfoSetting;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductField;
use App\Models\User;
use App\Services\ValidationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class AuctionProductController extends ResponseController
{
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    public function auctionProductListSelling(Request $request)
    {
        $user = $request->user();
        $userID = $user->id;
        $nowUtc = Carbon::now('UTC');

        $limit  = $request->limit ?? 50;
        $offset = $request->offset ?? 1;
        $status = $request->status; // active | expired | scheduled | in_review | rejected

        $query = Product::where('user_id', $userID)
            ->whereNull('deleted_at')
            ->with(['images'])
            ->withAvg('reviews', 'rating')
            ->with(['wishlists' => function ($q) use ($userID) {
                $q->where('user_id', $userID);
            }]);

        /** -------------------------------
         *  STATUS FILTERS (STRICT)
         *  ------------------------------- */
        if ($status === 'scheduled') {
            // $query->where('product_status', 'active')
            //     ->where('auction_start_time', '>', $nowUtc);

            $query->where('product_status', 'active')
                ->where('auction_start_time', '>', $nowUtc)
                ->where(function ($q) {
                    $q->whereNull('auction_end')
                    ->orWhere('auction_end', '!=', 1);
                });
        } elseif ($status === 'active') {
            // $query->where('product_status', 'active')
            //     ->where('auction_start_time', '<=', $nowUtc)
            //     ->where('auction_end_time', '>=', $nowUtc);

            $query->where('product_status', 'active')
                ->where('auction_start_time', '<=', $nowUtc)
                ->where('auction_end_time', '>=', $nowUtc)
                ->where(function ($q) {
                    $q->whereNull('auction_end')
                    ->orWhere('auction_end', '!=', 1);
                });
        } elseif ($status === 'expired') {
            $query->where(function ($q) use ($nowUtc) {
                $q->where('auction_end_time', '<', $nowUtc)
                    ->orWhere('auction_end', 1);
            });
        } elseif (in_array($status, ['in_review', 'rejected'])) {
            // $query->where('product_status', $status)
            //     ->where('in_auction', 1)
            //     ->where('auction_end_time', '>=', $nowUtc); // 👈 exclude ended auctions

            $query->where('product_status', $status)
                ->where('in_auction', 1)
                ->where(function ($q) {
                    $q->whereNull('auction_end')
                    ->orWhere('auction_end', '!=', 1);
                });
        }

        // Pagination
        $products = $query->limit($limit)
            ->offset(($offset - 1) * $limit)
            ->get();

        $products->map(function ($product) {
            $product->reviews_avg_rating = $product->reviews_avg_rating
                ? number_format((float)$product->reviews_avg_rating, 1)
                : '0.0';

            $product->is_wishlisted = $product->wishlists->isNotEmpty() ? 1 : 0;
            unset($product->wishlists);

            return $product;
        });

        return ResponseHelper::send(200, __('api.success_get_product'), $products);
    }

    // Auction Product List API (Auction Buying) -> (Done)
    public function auctionProductListBuying(Request $request)
    {
        $user = $request->user();
        $userID = $user->id;
        $nowUtc = Carbon::now('UTC');
        $limit = $request->limit ?? 50;
        $offset = $request->offset ?? 1;

        // Mark expired auctions as ended
        Product::where('auction_end_time', '<', $nowUtc)
            ->where('auction_end', 0)
            ->update(['auction_end' => 1]);

        $auction_products = Product::notOwnedBy($userID)
            ->where('auction_start_time', '<=', $nowUtc)
            ->where('auction_end_time', '>=', $nowUtc)
            ->where('product_status', 'active')
            ->where('auction_end', 0)
            ->whereNull('deleted_at')
            ->with(['images'])
            ->withAvg('reviews', 'rating')
            ->with(['wishlists' => function ($query) use ($userID) {
                $query->where('user_id', $userID);
            }])
            ->limit($limit)
            ->offset(($offset - 1) * $limit)
            ->get();

        $auction_products->map(function ($product) {
            // Format reviews_avg_rating
            $product->reviews_avg_rating = $product->reviews_avg_rating
                ? number_format((float)$product->reviews_avg_rating, 1, '.', '')
                : number_format(0, 1, '.', '');

            // Check wishlist
            $product->is_wishlisted = $product->wishlists->isNotEmpty() ? 1 : 0;
            unset($product->wishlists);
            return $product;
        });

        // $activeAuctionCount = DB::table('bids')
        //     ->join('products', 'bids.product_id', '=', 'products.id')
        //     ->where('bids.user_id', $user->id)
        //     ->where(function ($q) use ($nowUtc) {
        //         $q->where('products.auction_end_time', '>=', $nowUtc)
        //         ->orWhere('products.auction_end', 0);
        //     })
        //     ->distinct('products.id')
        //     ->count('products.id');

        $activeAuctionCount = DB::table('bids')
            ->join('products', 'bids.product_id', '=', 'products.id')
            ->where('bids.user_id', $user->id)
            ->where(function ($q) use ($nowUtc) {
                $q->where('products.auction_end_time', '>=', $nowUtc)
                ->orWhere('products.auction_end', 0);
            })
            ->distinct('products.id')
            ->count('products.id');

        // $endedProductsCount = DB::table('bids')
        //     ->join('products', 'bids.product_id', '=', 'products.id')
        //     ->join('auction_won_products', 'bids.product_id', '=', 'auction_won_products.product_id')
        //     ->where('bids.user_id', $user->id)
        //     ->where('auction_wons.user_id', $user->id)
        //     ->where('products.auction_end_time', '<', $nowUtc)
        //     ->distinct('products.id')
        //     ->count('products.id');

        // // 1. Ended Won count: user is highest bidder, auction ended, and has NOT paid
        // $endedWonCount = DB::table('products')
        //     ->join('bids', 'products.id', '=', 'bids.product_id')
        //     ->where('bids.user_id', $user->id)
        //     ->where('products.auction_end_time', '<', $nowUtc)

        //     // User is highest bidder
        //     ->whereExists(function ($q) use ($user) {
        //         $q->select(DB::raw(1))
        //             ->from('bids as b2')
        //             ->whereColumn('b2.product_id', 'products.id')
        //             ->orderByDesc('b2.amount')
        //             ->limit(1)
        //             ->where('b2.user_id', $user->id);
        //     })

        //     // Exclude if user already paid (i.e. order exists for this product and user)
        //     ->whereNotExists(function ($q) use ($user) {
        //         $q->select(DB::raw(1))
        //             ->from('order_products')
        //             ->join('orders', 'orders.id', '=', 'order_products.order_id')
        //             ->whereColumn('order_products.product_id', 'products.id')
        //             ->where('orders.user_id', $user->id);
        //     })

        //     // ->distinct('products.id')
        //     ->count('products.id');

        // // 2. Ended Lost count: user bid, auction ended, and either did not win or already paid
        // $endedLostCount = DB::table('products')
        //     ->join('bids', 'products.id', '=', 'bids.product_id')
        //     ->where('bids.user_id', $user->id)
        //     ->where('products.auction_end_time', '<', $nowUtc)

        //     // Only consider products that the user has NOT paid for
        //     ->whereNotExists(function ($q) use ($user) {
        //         $q->select(DB::raw(1))
        //             ->from('order_products')
        //             ->join('orders', 'orders.id', '=', 'order_products.order_id')
        //             ->whereColumn('order_products.product_id', 'products.id')
        //             ->where('orders.user_id', $user->id);
        //     })

        //     // And the user is NOT the highest bidder
        //     ->whereNotExists(function ($q) use ($user) {
        //         $q->select(DB::raw(1))
        //             ->from('bids as b2')
        //             ->whereColumn('b2.product_id', 'products.id')
        //             ->orderByDesc('b2.amount')
        //             ->limit(1)
        //             ->where('b2.user_id', $user->id);
        //     })

        //     // ->distinct('products.id')
        //     ->count('products.id');

        /* ================= WON BID (PAYMENT NOT DONE) ================= */
        $wonUnpaidCount = DB::table('bids')
            ->join('products', 'products.id', '=', 'bids.product_id')
            ->where('bids.user_id', $user->id)
            ->where('bids.is_won', 1)
            ->where('bids.is_payment_done', 0)
            ->where('products.auction_end_time', '<', $nowUtc)
            ->count();

        /* ================= WON BID (PAYMENT DONE) ================= */
        $wonPaidCount = DB::table('bids')
            ->join('products', 'products.id', '=', 'bids.product_id')
            ->where('bids.user_id', $user->id)
            ->where('bids.is_won', 1)
            ->where('bids.is_payment_done', 1)
            ->where('products.auction_end_time', '<', $nowUtc)
            ->count();

        /* ================= LOST BID COUNT ================= */
        $lostBidCount = DB::table('bids')
            ->join('products', 'products.id', '=', 'bids.product_id')
            ->where('bids.user_id', $user->id)
            ->where('bids.is_won', 0)
            ->where('products.auction_end_time', '<', $nowUtc)
            ->count();

        // Combined total
        $endedProductsCount = $wonUnpaidCount + $wonPaidCount + $lostBidCount;

        $auctionMessage = GeneralSetting::where('unique_name', 'AUCTION_TAB_MSG')->first();

        $auctionProducts = [
            'active' => $activeAuctionCount,
            'ended' => $endedProductsCount,
            'auction_products' => $auction_products,
            'auction_message' => $auctionMessage->value,
        ];

        $info_settings = InfoSetting::where("type",'auction')->where("status",'active')->get();

        $user->auction_badges = 0;
        $user->save();
        return ResponseHelper::send(200, __('api.success_get_product'), $auctionProducts,['info_settings' => $info_settings]);
    }

    public function myBidProductList(Request $request)
    {
        $user   = $request->user();
        $status = $request->status ?? 'active'; // active | ended
        $now    = \Carbon\Carbon::now('UTC');

        $products = Product::with(['images'])
            ->whereHas('bids', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->withMax('bids as highest_bid', 'amount')
            ->when($status === 'active', function ($q) use ($now) {
                $q->where('auction_end_time', '>=', $now)
                ->where('auction_end', 0);
            })
            ->when($status === 'ended', function ($q) use ($now) {
                $q->where('auction_end_time', '<', $now)
                ->where('auction_end', 1);
            })
            ->get();

        $data = $products->map(function ($product) use ($user, $status) {

            $result = $product->toArray();
            $result['status']         = $status;
            $result['result']         = '';
            $result['payment_status'] = null;

            // 👉 ONLY FOR ENDED AUCTIONS
            if ($status === 'ended') {

                // Get CURRENT USER bid for this product
                $userBid = DB::table('bids')
                    ->where('product_id', $product->id)
                    ->where('user_id', $user->id)
                    ->orderByDesc('amount')
                    ->first();

                if (!$userBid) {
                    return $result;
                }

                if ((int) $userBid->is_won === 1 && (int) $userBid->is_awarded_to === 0) {
                    return null; // ❌ remove from result set
                }

                // Check if already recorded in auction_won_products
                $auctionWonProductDetail = DB::table('auction_won_products')
                    ->where('product_id', $product->id)
                    ->first();

                $auction_won_id = $auctionWonProductDetail->order_id ?? '';
                // $result['is_awarded_to'] = $auctionWonProductDetail->is_awarded_to ?? 0;

                // ✅ FINAL DECISION (ONLY is_won)
                $result['result'] = ((int) $userBid->is_won === 1) ? 'Won' : 'Lost';

                // Payment status only if WON
                if ((int) $userBid->is_won === 1) {
                    $result['payment_status'] = ((int) $userBid->is_payment_done === 1)
                        ? 'Paid'
                        : 'Pending';

                    if($userBid->is_payment_done === 0) {
                        $result['auction_won_id'] = $auction_won_id;
                    } else {
                        $result['auction_won_id'] = '';
                    }
                } else {
                    $result['payment_status'] = '';
                    $result['auction_won_id'] = '';
                }
            }

            return $result;
        })->filter()->values();

        return response()->json([
            'status'  => 200,
            'message' => __('api.success_bid_fetch_successfully'),
            'data'    => $data->values()
        ]);
    }

    // Auction Product Detail (Auction Buying) -> (Done)
    public function auctionProductDetail(Request $request)
    {
        $user = $request->user();
        $id = $request->product_id;
        $nowUtc = Carbon::now('UTC');

        $product = Product::with(['images:id,product_id,image', 'user:id,first_name,last_name,nickname,user_type,profile_image',
            'fields:id,product_id,attribute,value'])
            ->where('id', $id)
            ->where('in_auction',1)
            ->first();

        if(empty($product))
        {
            return ResponseHelper::send(412, __('api.error_auction_product_detail'), []);
        }

        // if($product->product_status != 'active') {
        //      return ResponseHelper::send(412, __('api.error_auction_product_not_active'), []);
        // }

        $sellerDetail = $product->user ?? '';

        // ✅ Auction end check and update
        if ($product->auction_end_time < $nowUtc && $product->auction_end == 0) {
            $product->auction_end = 1;
            $product->save();
        }

        // ✅ Prevent showing details of ended auctions
        if ($product->auction_end == 1) {
            return ResponseHelper::send(412, __('api.error_auction_has_ended'), []);
        }

        // Highest bid
        $highestBid = Bid::where('product_id', $product->id)->max('amount');

        // Total bids
        $totalBids = Bid::where('product_id', $product->id)->count();

        // User’s bid (if logged in)
        $userBid = null;
        if ($user) {
            $userLastBid = Bid::where('product_id', $product->id)
                ->where('user_id', $user->id)
                ->latest()
                ->first();

            $userBid = [
                'has_bid' => $userLastBid ? true : false,
                'last_bid_amount' => $userLastBid ? number_format($userLastBid->amount, 2, '.', '') : "0.00",
            ];
        }

        // Time remaining
        $timeRemaining = Carbon::parse($product->auction_end_time)->diffForHumans($nowUtc, [
            'parts' => 2,
            'short' => true,
        ]);

        $topBids = Bid::with([
            'user:id,first_name,last_name,profile_image'
        ])
        ->where('product_id', $product->id)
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
                'bid_time'   => $bid->created_at,
            ];
        });

        $response = [
            'product_id'        => $product->id,
            'title'             => $product->title,
            'description'       => $product->description,
            'category'          => $product->category->category_name ?? '',
            'subcategory'       => $product->subcategory->subcategory_name ?? '',
            'product_type'      => $product->product_type,
            'product_status'    => $product->product_status,
            'product_status'    => $product->product_status,
            'auction_start_time'=> $product->auction_start_time,
            'auction_end_time'  => $product->auction_end_time,
            'time_remaining'    => $timeRemaining,
            'bid_start_price'   => $product->bid_start_price !== null ? number_format($product->bid_start_price, 2, '.', '') : "0.00",
            'last_bid_price'    => $highestBid !== null ? number_format($highestBid, 2, '.', '') : "0.00",
            'buy_it_now_price'  => $product->buy_it_now_price !== null ? number_format($product->buy_it_now_price, 2, '.', '') : "0.00",
            'total_bids'        => $totalBids,
            'is_live'           => $nowUtc->between($product->auction_start_time, $product->auction_end_time),
            'user_type'         => $product->user->user_type_label,
            'images'            => $product->images,
            'fields'            => $product->fields,
            'user_bid'          => $userBid,
            'top_bids'          => $topBids,
            'user'              => $sellerDetail, // Showing Seller Detail
        ];

        return ResponseHelper::send(200, __('api.success_auction_product_detail'), $response);
    }

    public function checkingLiveAuctionDetails(Request $request)
    {
        $user = $request->user();
        $product_id = $request->product_id;

        // check & load product details
        $product = Product::find($product_id);
        if (!$product) {
            return ResponseHelper::send(412, __('api.error_no_product_found'), []);
        }

        // // Check if the product has already been purchased by any user
        // $productHasBeenPurchased = OrderProduct::where('product_id', $product_id)->exists();

        // // Check if the product has been won in auction
        // $productHasBeenAuctioned = AuctionWonProduct::where('product_id', $product_id)->exists();

        // if ($productHasBeenPurchased || $productHasBeenAuctioned) {
        //     return ResponseHelper::send(412, __('api.error_product_is_no_longer_available'));
        // }

        // fetching highest/last max bid
        $lastBid = Bid::where('product_id', $product_id)
            ->orderBy('amount', 'DESC')
            ->first();

        // fetching top 3 bids
        $topBids = Bid::with(['user:id,first_name,last_name,profile_image'])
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

        // fetching total bid count
        $totalBidCount = Bid::where('product_id', $product_id)->count();

        // Track viewers with cache
        $viewers = cache()->get("product_viewers_{$product_id}", []);
        if ($user) {
            // Store the user's timestamp in the viewers array
            $viewers[$user->id] = now()->timestamp;

            // Set cache expiration to 10 seconds
            cache()->put("product_viewers_{$product_id}", $viewers, now()->addSeconds(10));
        }

        // Filter active viewers from the cache (those who visited in the last 10 seconds)
        $activeViewers = collect($viewers)->filter(function ($timestamp) {
            return $timestamp >= now()->subSeconds(10)->timestamp;
        });

        // checking user has bid & fetching its bid amount
        $userBid = null;
        if ($user) {
            $userLastBid = Bid::where('product_id', $product->id)
                ->where('user_id', $user->id)
                ->latest()
                ->first();

            $userBid = [
                'has_bid' => $userLastBid ? true : false,
                'last_bid_amount' => $userLastBid ? number_format($userLastBid->amount, 2, '.', '') : "0.00",
            ];
        }

        if($product->product_status=='active') {
            // Check if the product has already been purchased by any user
            $productHasBeenPurchased = OrderProduct::where('product_id', $product_id)->exists();

            // Check if the product has been won in auction
            $productHasBeenAuctioned = AuctionWonProduct::where('product_id', $product_id)->exists();

            if ($productHasBeenPurchased || $productHasBeenAuctioned) {
                // End the auction and send "Lost" status to all users who participated
                if ($product) {
                    if($product->auction_end == 0)
                    {
                        // Mark the auction as ended
                        $product->auction_end = 1;
                        $product->save();
                    }

                    // // Notify all bidders with "Lost" status
                    // $bidders = Bid::where('product_id', $product_id)->get();
                    // foreach ($bidders as $bidder) {
                    //     // Send notification or update status to "Lost"
                    //     $auctionStatus = 'Lost';
                    //     // Example: Bid::where('id', $bidder->id)->update(['status' => 'Lost']);
                    // }

                    // Response: Auction ended and all users are notified
                    $response = [
                        'last_bid_price' => $lastBid ? number_format($lastBid->amount, 2, '.', '') : "0.00",
                        'total_bid_count' => $totalBidCount,
                        'total_user_count' => $activeViewers->count(), // live auction user count
                        'auction_status' => 'Lost',
                        'auction_won_id' => '',
                        'userBid' => $userBid,
                        'topBids' => $topBids,
                        'product_status' => $product->product_status,
                    ];

                    // Response: Auction ended and all users are notified
                    return ResponseHelper::send(200, __('api.success'), $response);
                }
            }


            // Mark auction as ended
            if ($product->auction_end_time < now() && $product->auction_end == 0) {
                $product->auction_end = 1;
                $product->save();
            }

            if ($product->auction_end == 1 && !$lastBid) {
                return ResponseHelper::send(412, __('api.error_auction_has_ended'), []);
            }

            // Determine auction status
            $auctionEnded = $product->auction_end_time && now()->greaterThanOrEqualTo($product->auction_end_time);

            // Fetch auction winner if any
            $auctionWonProductDetail = AuctionWonProduct::where('product_id', $product->id)->first();
            if($auctionWonProductDetail) {
                $auction_won_id = $auctionWonProductDetail->order_id ?? '';
            }

            // Declare winner if auction completed and no winner declared yet
            if ($auctionEnded && $lastBid) {
                $auction_status = $user && $user->id == $lastBid->user_id ? 'Won' : 'Lost';

                // auction is win then add data into temporary table
                if($auction_status == 'Won' && !$auctionWonProductDetail) {
                    // 1. All products are available — create a new cart
                    $auction_won = new AuctionWon();
                    $auction_won->user_id = $user->id;
                    $auction_won->product_id = $product->id;
                    $auction_won->seller_id = $product->user_id;
                    $auction_won->save();

                    $auction_won_id = $auction_won->id;

                    $auction_won_product = new AuctionWonProduct();
                    $auction_won_product->order_id = $auction_won_id;
                    $auction_won_product->seller_id = $product->user_id;
                    $auction_won_product->product_id = $product->id;
                    $auction_won_product->category_id = $product->category_id;
                    $auction_won_product->subcategory_id = $product->subcategory_id;
                    $auction_won_product->title = $product->title;
                    $auction_won_product->description = $product->description;
                    $auction_won_product->product_quantity = $product->quantity;
                    $auction_won_product->quantity = 1; // from previous order
                    $auction_won_product->in_auction = $product->in_auction;
                    $auction_won_product->auction_start_time = $product->auction_start_time;
                    $auction_won_product->auction_end_time = $product->auction_end_time;
                    $auction_won_product->bid_start_price = $product->bid_start_price;
                    $auction_won_product->buy_it_now_price = $product->buy_it_now_price;
                    $auction_won_product->bid_won_price = $lastBid ? number_format($lastBid->amount, 2, '.', '') : "0.00";
                    $auction_won_product->save();

                    // ✅ Mark highest bid as winner
                    Bid::where('id', $lastBid->id)->update([
                        'is_won' => 1,
                        'is_current' => 1,
                        'auction_won_time' => Carbon::now(),
                    ]);

                    sendNotification($lastBid->user_id, 'Auction Won', "Congratulations! You won the auction for {$product->title}.", $product->id);
                }
                else{
                    $losers = Bid::where('product_id', $product->id)
                        //->where('user_id', '!=', $user->id)
                        ->pluck('user_id')
                        ->unique();

                    foreach ($losers as $loserId) {
                        sendNotification($loserId, 'Auction Lost', 'Sorry, better luck next time.', $product->id);
                    }

                    // Seller notify
                    sendNotification($product->user_id, 'Product Sold', "test won the auction for {$product->title}.", $product->id);
                }
            } else {
                $auction_status = '';
            }
        }
        else {
            $auction_status = '';
        }

        // Response data
        $response = [
            'last_bid_price' => $lastBid ? number_format($lastBid->amount, 2, '.', '') : "0.00",
            'total_bid_count' => $totalBidCount,
            'total_user_count' => $activeViewers->count(), // live auction user count
            'auction_status' => $auction_status,
            'auction_won_id' => $auction_won_id ?? '',
            'auction_end' => $product->auction_end, // 0:Live, 1:End
            'userBid' => $userBid,
            'topBids' => $topBids,
            'product_status' => $product->product_status,
        ];

        // Return response based on auction status
        if($auction_status == 'Won') {
            return ResponseHelper::send(200, __('api.success_won_auction'), $response);
        }

        return ResponseHelper::send(200, __('api.success'), $response);
    }

    // Invoice before payment
    public function invoiceBeforePayment(Request $request)
    {
        $this->directValidation([
            'auction_won_id' => ['required_without:product_id', 'exists:auction_wons,id'],
            'product_id' => ['required_without:auction_won_id', 'exists:products,id'],
        ]);

        $user = $request->user();
        $auction_won_id = $request->auction_won_id;
        $product_id = $request->product_id;

        if($product_id) {
            $product = Product::with(['user'])
                ->where('id', $product_id)
                ->first();

            $product_images = ProductImage::where('product_id',$product->id)->first();
        }

        if($auction_won_id) {
            $auctionDetail = AuctionWon::with(['auctionWonProduct', 'user'])
                ->where('id', $auction_won_id)
                ->where('user_id', $user->id)
                ->firstOrFail();

            $product = $auctionDetail->auctionWonProduct->first();
            $product_images = ProductImage::where('product_id',$product->product_id)->first();
        }

        // Example auction deposit = 10%
        $bidPercent = BiddingWalletRule::where('is_active',1)->first();
        $depositPercent = $bidPercent ? $bidPercent->min_wallet_percent : 0;

        // if($product->in_auction == 1 && $auction_won_id)
        // {
        //     $finalPrice = $product->buy_it_now_price;
        //     $bid_won_price = $auctionDetail->auctionWonProduct[0]->bid_won_price;
        //     $discount = $finalPrice - $bid_won_price;

        //     // If bid_won_price is greater than buy_it_now_price, set deposit amount to 0 and show bid_won_price as total amount
        //     if ($bid_won_price > $finalPrice) {
        //         $totalAmount = $bid_won_price;
        //         $depositAmount = 0;
        //         $discount = 0; // No discount if bid_won_price is greater than final price
        //     } else {
        //         $totalAmount = $finalPrice;
        //         $depositAmount = ($finalPrice * $depositPercent) / 100;
        //     }
        // }
        // else
        // {
        //     $finalPrice = $product->buy_it_now_price;
        //     $bid_won_price = $finalPrice;
        //     $discount = "0.00";
        //     $totalAmount = $finalPrice;
        //     $depositAmount = ($finalPrice * $depositPercent) / 100;
        // }

        if($product->in_auction == 1 && $auction_won_id)
        {
            if($product->buy_it_now_price < $auctionDetail->auctionWonProduct[0]->bid_won_price)
            {
                $finalPrice = $auctionDetail->auctionWonProduct[0]->bid_won_price;
                // $depositAmount = ($finalPrice * $depositPercent) / 100;
                $bid_won_price = $finalPrice;
                $discount = "0.00";
            }
            else
            {
                $finalPrice = $product->buy_it_now_price;
                // $depositAmount = ($finalPrice * $depositPercent) / 100;
                $bid_won_price = $auctionDetail->auctionWonProduct[0]->bid_won_price;
                $discount = $finalPrice - $bid_won_price;
            }
        }
        else
        {
            $finalPrice = $product->buy_it_now_price;
            // $depositAmount = ($finalPrice * $depositPercent) / 100;
            $bid_won_price = $finalPrice;
            $discount = "0.00";
        }

        // Generate random ID as fallback
        $invoiceId = strtoupper(uniqid());

        // Use either auction detail ID or fallback
        $invoiceDate = isset($auctionDetail) ? $auctionDetail->created_at->format('d/m/Y') : now()->format('d/m/Y');
        $auctionID = isset($auctionDetail) ? '#'.$auctionDetail->id : '';

        // $data = [
        //     'invoice_detail' => '#'.$invoiceId,
        //     'date' => $invoiceDate, //->timezone('Asia/Kolkata')
        //     'buyer' => $user->first_name. ' ' . $user->last_name,
        //     'auction_item' => $product->title,
        //     'image' => $product_images ? $product_images->image : '',
        //     'auction_id' => $auctionID,
        //     'description' => [
        //         'final_product_price' => number_format($finalPrice, 2, '.', ''),
        //         'deposit_amount' => number_format($depositAmount, 2, '.', ''),
        //         'total_amount' => number_format($totalAmount, 2, '.', ''),
        //     ],
        // ];

        $address = Address::where('user_id', $user->id)->where('primary_address', 1)->first();

        $deliveryAddress = $address ? [
            'name' => $user->first_name . ' ' . $user->last_name,
            'tag' => $address->preference ?? 'home',
            'address_line' => $address->street_address,
            'city' => $address->city,
            'country' => $address->country,
            'phone' => $address->country_code_primary . $address->primary_number,
        ] : null;

        $data = [
            'invoice_detail' => '#'.$invoiceId,
            'date' => $invoiceDate, //->timezone('Asia/Kolkata')
            'buyer' => $user->first_name. ' ' . $user->last_name,
            'auction_item' => $product->title,
            'image' => $product_images ? $product_images->image : '',
            'auction_id' => $auctionID,
            'delivery_address' => $deliveryAddress,
            'description' => [
                'final_product_price' => number_format($finalPrice, 2, '.', ''),
                'deposit_amount' => number_format($discount, 2, '.', ''),
                'total_amount' => number_format($bid_won_price, 2, '.', ''),
            ],
        ];

        return ResponseHelper::send(200, __('api.success_invoice_fetch_successfully'), $data);
    }

    // public function manualAssignWinner(Request $request)
    // {
    //     $request->validate([
    //         'product_id' => 'required|integer',
    //         'bid_id'     => 'required|integer',
    //         'user_id'    => 'required|integer',
    //     ]);

    //     $productId = $request->product_id;
    //     $bidId     = $request->bid_id;
    //     $userId    = $request->user_id;

    //     try {
    //         DB::transaction(function () use ($productId, $bidId, $userId) {
    //             /* -------------------------------------------------
    //             | 1️⃣ Check current winner
    //             -------------------------------------------------*/
    //             $currentWinner = Bid::where('product_id', $productId)
    //                 ->where('is_won', 1)
    //                 ->where('is_current', 1)
    //                 ->whereNull('deleted_at')
    //                 ->first();

    //             if ($currentWinner) {
    //                 // ❌ Payment already done → cannot change winner
    //                 if ($currentWinner->is_payment_done == 1) {
    //                     return ResponseHelper::send(200, __('api.success_winner_can_not_changed'));
    //                 }

    //                 // ❌ 48 hours not passed → cannot change
    //                 if ($currentWinner->auction_won_time) {
    //                     $expiryTime = Carbon::parse($currentWinner->auction_won_time)->addHours(48);

    //                     if (Carbon::now('UTC')->lt($expiryTime)) {
    //                         return ResponseHelper::send(200, __('api.success_wait_48_hours'));
    //                     }
    //                 }

    //                 // Remove old winner
    //                 $currentWinner->update([
    //                     'is_won' => 0,
    //                     'is_current' => 0,
    //                     'auction_won_time' => null
    //                 ]);
    //             }

    //             /* -------------------------------------------------
    //             | 2️⃣ Validate selected bid WITH user_id
    //             -------------------------------------------------*/
    //             $selectedBid = Bid::where('id', $bidId)
    //                 ->where('product_id', $productId)
    //                 ->where('user_id', $userId)
    //                 ->whereNull('deleted_at')
    //                 ->first();

    //             if (!$selectedBid) {
    //                 return ResponseHelper::send(412, __('api.error_invalid_bid_or_user'));
    //             }

    //             /* -------------------------------------------------
    //             | 3️⃣ Safety: reset all winners for product
    //             -------------------------------------------------*/
    //             Bid::where('product_id', $productId)->update([
    //                 'is_won' => 0,
    //                 'is_current' => 0,
    //             ]);

    //             /* -------------------------------------------------
    //             | 4️⃣ Assign new winner (MANUAL)
    //             -------------------------------------------------*/
    //             $selectedBid->update([
    //                 'is_won' => 1,
    //                 'is_current' => 1,
    //                 'auction_won_time' => Carbon::now('UTC')
    //             ]);
    //         });

    //         return ResponseHelper::send(200, __('api.success_new_winner_assign'));
    //     } catch (\Exception $e) {
    //         return ResponseHelper::send(412, $e->getMessage());
    //     }
    // }


    public function manualAssignWinner(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer',
            'bid_id'     => 'required|integer',
            'user_id'    => 'required|integer',
        ]);

        $productId = $request->product_id;
        $bidId     = $request->bid_id;
        $userId    = $request->user_id;

        try {
            DB::transaction(function () use ($productId, $bidId, $userId) {

                /* -------------------------------------------------
                | 1️⃣ Check current winner
                -------------------------------------------------*/
                $currentWinner = Bid::where('product_id', $productId)
                    ->where('is_won', 1)
                    ->where('is_current', 1)
                    ->whereNull('deleted_at')
                    ->first();

                if ($currentWinner) {

                    // ❌ Payment already done → cannot change winner
                    if ($currentWinner->is_payment_done == 1) {
                        throw new \Exception(__('api.success_winner_can_not_changed'));
                    }

                    // ❌ 48 hours not passed → cannot change
                    if ($currentWinner->auction_won_time) {
                        $expiryTime = Carbon::parse($currentWinner->auction_won_time)->addHours(48);

                        if (Carbon::now('UTC')->lt($expiryTime)) {
                            throw new \Exception(__('api.success_wait_48_hours'));
                        }
                    }

                    // Reset old winner bid
                    $currentWinner->update([
                        'is_won' => 0,
                        'is_current' => 0,
                        'auction_won_time' => null
                    ]);
                }

                /* -------------------------------------------------
                | 2️⃣ Validate selected bid WITH user_id
                -------------------------------------------------*/
                $selectedBid = Bid::where('id', $bidId)
                    ->where('product_id', $productId)
                    ->where('user_id', $userId)
                    ->whereNull('deleted_at')
                    ->first();

                if (!$selectedBid) {
                    throw new \Exception(__('api.error_invalid_bid_or_user'));
                }

                /* -------------------------------------------------
                | 3️⃣ Reset all bids for safety
                -------------------------------------------------*/
                Bid::where('product_id', $productId)->update([
                    'is_won' => 0,
                    'is_current' => 0,
                ]);

                /* -------------------------------------------------
                | 4️⃣ Assign new winner
                -------------------------------------------------*/
                $selectedBid->update([
                    'is_won' => 1,
                    'is_current' => 1,
                    'auction_won_time' => Carbon::now('UTC')
                ]);

                /* -------------------------------------------------
                | 5️⃣ REMOVE OLD AUCTION DATA (IMPORTANT)
                -------------------------------------------------*/
                DB::table('auction_wons')
                    ->where('product_id', $productId)
                    ->delete();

                DB::table('auction_won_products')
                    ->where('product_id', $productId)
                    ->delete();

                /* -------------------------------------------------
                | 6️⃣ INSERT INTO auction_wons
                -------------------------------------------------*/
                $product = Product::findOrFail($productId);

                DB::table('auction_wons')->insert([
                    'seller_id'        => $product->user_id ?? '',
                    'product_id'       => $productId,
                    'user_id'          => $userId,
                    'bid_id'           => $bidId,
                    'priority'         => 1,
                    'auction_won_time' => Carbon::now('UTC'),
                    'status'           => 'Pending',
                    'payment_method'   => 'COD',
                    'is_awarded_to'    => 1,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);

                /* -------------------------------------------------
                | 7️⃣ INSERT INTO auction_won_products
                -------------------------------------------------*/

                DB::table('auction_won_products')->insert([
                    'product_id'        => $productId,
                    'bid_id'            => $bidId,
                    'auction_won_time'  => Carbon::now('UTC'),
                    'title'             => $product->title,
                    'description'       => $product->description,
                    'auction_start_time'=> $product->auction_start_time,
                    'auction_end_time'  => $product->auction_end_time,
                    'product_quantity'  => $product->total_quantity,
                    'quantity'          => 1,
                    'price'             => $product->price,
                    'special_price'     => $product->special_price,
                    'bid_start_price'   => $product->bid_start_price,
                    'buy_it_now_price'  => $product->buy_it_now_price,
                    'product_type'      => $product->product_type,
                    'in_auction'        => $product->in_auction,
                    'bid_won_price'     => $selectedBid->amount,
                    'is_awarded_to'     => 1,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            });

            return ResponseHelper::send(200, __('api.success_new_winner_assign'));

        } catch (\Exception $e) {
            return ResponseHelper::send(412, $e->getMessage());
        }
    }

    public function acceptReject(Request $request)
    {
        $request->validate([
            'bid_id'    => 'required|integer',
            'type'      => 'required|in:accept,reject',
        ]);

        $bid_id = $request->bid_id;
        $type = $request->type;

        $bid = Bid::where('id',$bid_id)->first();

        if(!empty($bid))
        {
            if($bid->is_awarded_to === 0 && $type === 'accept')
            {
                DB::beginTransaction();
                try {
                    // 1. Mark the bid as awarded
                    Bid::where('id', $bid_id)
                        ->update(['is_awarded_to' => 1]);

                    $product_id = $bid->product_id;

                    // 2. Update or create the record in auction_wons
                    $auctionWon = AuctionWon::updateOrCreate(
                        ['product_id' => $product_id],
                        ['is_awarded_to' => 1]
                    );

                    // 3. Update related records in auction_won_products
                    AuctionWonProduct::where('product_id', $product_id)
                        ->update(['is_awarded_to' => 1]);

                    DB::commit();
                    return ResponseHelper::send(200, __('api.success_winner_decleared'));

                } catch (\Exception $e) {
                    DB::rollBack();
                    return ResponseHelper::send(412, __('api.error_something_went_wrong'));
                }

                // if accept then update the is_awarded_to column from 0 to 1 in bids, auction_wons & auction_won_products table.
            }

            if($type==='reject')
            {
                // DB::beginTransaction();
                // try {
                //     // 1. Fetch the product_id from the bids table
                //     $product_id = $bid->product_id;

                //     // 2. Find the related auction_won record by bid_id
                //     $auctionWon = AuctionWon::where('product_id', $product_id)->first();

                //     if (!empty($auctionWon)) {
                //         // 3. Delete related auction_won_products records first (child records)
                //         AuctionWonProduct::where('auction_won_id', $auctionWon->id)
                //             ->where('product_id', $product_id)
                //             ->delete();

                //         // 4. Delete the auction_won record itself
                //         $auctionWon->delete();
                //     }

                //     // 5. Reset is_awarded_to back to 0 on the bid (optional, based on your flow)
                //     Bid::where('id', $bid_id)
                //         ->update(['is_awarded_to' => 0]);

                //     DB::commit();
                //     return ResponseHelper::send(200, __('api.success_winner_rejected'));

                // } catch (\Exception $e) {
                //     DB::rollBack();
                //     return ResponseHelper::send(412, __('api.error_something_went_wrong'));
                // }

                // if reject then fetch product_id from bids table & delete that product data from auction_wons & auction_won_products.
                return ResponseHelper::send(200, __('api.success_winner_rejected'));
            }
        } else {
            return ResponseHelper::send(200, __('api.error_bid_id_wrong'));
        }
    }
}
