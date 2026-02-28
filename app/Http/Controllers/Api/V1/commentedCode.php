<?php

Class A{
    // ---------- Auction Product Controller ----------
    public function auctionProductListSelling(Request $request)
    {
        $user = $request->user();
        $userID = $user->id;
        $nowUtc = Carbon::now('UTC');
        $limit = $request->limit ?? 50;
        $offset = $request->offset ?? 1;
        $status = $request->status; // active | expired | scheduled | in_review | rejected

        $query = Product::where('user_id', $userID)
            ->whereNull('deleted_at')
            ->with(['images'])
            ->withAvg('reviews', 'rating')
            ->with(['wishlists' => function ($q) use ($userID) {
                $q->where('user_id', $userID);
            }])
            ->when(in_array($status, ['active', 'in_review', 'rejected']), function ($q) use ($status) {
                $q->where('product_status', $status);
            });

        // Apply status filter
        if ($status === 'active') {
            $query->where('auction_start_time', '<=', $nowUtc)
                ->where('auction_end_time', '>=', $nowUtc);
        } elseif ($status === 'expired') {
            $query->where('auction_end_time', '<', $nowUtc);
        } elseif ($status === 'scheduled') {
            $query->where('auction_start_time', '>', $nowUtc);
        }

        // Pagination
        $products = $query->limit($limit)
            ->offset(($offset - 1) * $limit)
            ->get();

        $products->map(function ($product) {
            // Format reviews_avg_rating
            $product->reviews_avg_rating = $product->reviews_avg_rating
                ? number_format((float)$product->reviews_avg_rating, 1, '.', '')
                : number_format(0, 1, '.', '');

            // Check wishlist
            $product->is_wishlisted = $product->wishlists->isNotEmpty() ? 1 : 0;
            unset($product->wishlists);
            return $product;
        });

        return ResponseHelper::send(200, __('api.success_get_product'), $products);
    }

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
            ->where('product_status', 'active')
            ->where('auction_end', 0)
            ->where('in_auction', 1)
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

        $activeAuctionCount = DB::table('bids')
            ->join('products', 'bids.product_id', '=', 'products.id')
            ->where('bids.user_id', $user->id)
            ->where('products.auction_end_time', '>=', $nowUtc)
            ->distinct('products.id')
            ->count('products.id');

        // 1. Ended Won count: user is highest bidder, auction ended, and has NOT paid
        $endedWonCount = DB::table('products')
            ->join('bids', 'products.id', '=', 'bids.product_id')
            ->where('bids.user_id', $user->id)
            ->where('products.auction_end_time', '<', $nowUtc)

            // User is highest bidder
            ->whereExists(function ($q) use ($user) {
                $q->select(DB::raw(1))
                    ->from('bids as b2')
                    ->whereColumn('b2.product_id', 'products.id')
                    ->orderByDesc('b2.amount')
                    ->limit(1)
                    ->where('b2.user_id', $user->id);
            })

            // Exclude if user already paid (i.e. order exists for this product and user)
            ->whereNotExists(function ($q) use ($user) {
                $q->select(DB::raw(1))
                    ->from('order_products')
                    ->join('orders', 'orders.id', '=', 'order_products.order_id')
                    ->whereColumn('order_products.product_id', 'products.id')
                    ->where('orders.user_id', $user->id);
            })

            // ->distinct('products.id')
            ->count('products.id');

        // 2. Ended Lost count: user bid, auction ended, and either did not win or already paid
        $endedLostCount = DB::table('products')
            ->join('bids', 'products.id', '=', 'bids.product_id')
            ->where('bids.user_id', $user->id)
            ->where('products.auction_end_time', '<', $nowUtc)

            // Only consider products that the user has NOT paid for
            ->whereNotExists(function ($q) use ($user) {
                $q->select(DB::raw(1))
                    ->from('order_products')
                    ->join('orders', 'orders.id', '=', 'order_products.order_id')
                    ->whereColumn('order_products.product_id', 'products.id')
                    ->where('orders.user_id', $user->id);
            })

            // And the user is NOT the highest bidder
            ->whereNotExists(function ($q) use ($user) {
                $q->select(DB::raw(1))
                    ->from('bids as b2')
                    ->whereColumn('b2.product_id', 'products.id')
                    ->orderByDesc('b2.amount')
                    ->limit(1)
                    ->where('b2.user_id', $user->id);
            })

            // ->distinct('products.id')
            ->count('products.id');

        // 3. Combined total
        $endedProductsCount = $endedWonCount + $endedLostCount;
            // dd("endedLostCount: ".$endedLostCount);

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
        $user = $request->user();
        $status = $request->status ?? 'active'; // active | ended
        $now = \Carbon\Carbon::now('UTC');

        $products = Product::with(['images'])
            ->whereHas('bids', function($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->withMax('bids as highest_bid', 'amount')
            // date:10Dec2025 (new condition)
            ->when($status === 'active', function($q) use ($now) {
                $q->where('auction_end_time', '>=', $now)
                ->where('auction_end', 0);
            })
            ->when($status === 'ended', function($q) use ($now) {
                $q->where('auction_end_time', '<', $now)
                ->where('auction_end', 1);
            })
            // end

            // ->when($status === 'active', function($q) use ($now) {
            //     $q->where('auction_end_time', '>=', $now);
            // }, function($q) use ($now) {
            //     $q->where('auction_end_time', '<', $now);
            // })
            ->get();

        $data = $products->map(function ($product) use ($user, $status) {

            // // Check if this product already exists in any order
            // $productOrdered = DB::table('order_products')
            //     ->join('orders', 'orders.id', '=', 'order_products.order_id')
            //     ->where('product_id', $product->id)
            //     ->where('user_id',$user->id)
            //     ->exists();

            // if ($status === 'ended' && $productOrdered) {
            //     // Skip this product from ended list if it was already ordered
            //     return null;
            // }

            $result = $product->toArray();
            $result['status'] = $status;
            $result['result'] = '';
            $result['auction_won_id'] = '';
            $result['payment_status'] = null;

            if ($status == 'ended') {
                $auctionEnded = $product->auction_end_time && now()->greaterThanOrEqualTo($product->auction_end_time);

                // Get last (highest) bid
                $lastBid = DB::table('bids')
                    ->where('product_id', $product->id)
                    ->orderByDesc('amount')
                    ->first();

                if (!$auctionEnded || !$lastBid) {
                    return $result;
                }

                // Check if auction_won_product exists
                $auctionWonProduct = DB::table('auction_won_products')
                    ->where('product_id', $product->id)
                    ->first();

                $userIsWinner = $lastBid->user_id == $user->id;

                if ($userIsWinner) {
                    // Create auction_won & auction_won_product only once
                    if (!$auctionWonProduct) {

                        $auctionWon = new AuctionWon();
                        $auctionWon->user_id   = $user->id;
                        $auctionWon->seller_id = $product->user_id;
                        $auctionWon->save();

                        $auctionWonProduct = new AuctionWonProduct();
                        $auctionWonProduct->order_id           = $auctionWon->id;
                        $auctionWonProduct->seller_id          = $product->user_id;
                        $auctionWonProduct->product_id         = $product->id;
                        $auctionWonProduct->category_id        = $product->category_id;
                        $auctionWonProduct->subcategory_id     = $product->subcategory_id;
                        $auctionWonProduct->title              = $product->title;
                        $auctionWonProduct->description        = $product->description;
                        $auctionWonProduct->product_quantity   = $product->quantity;
                        $auctionWonProduct->quantity           = 1;
                        $auctionWonProduct->in_auction         = $product->in_auction;
                        $auctionWonProduct->auction_start_time = $product->auction_start_time;
                        $auctionWonProduct->auction_end_time   = $product->auction_end_time;
                        $auctionWonProduct->bid_start_price    = $product->bid_start_price;
                        $auctionWonProduct->buy_it_now_price   = $product->buy_it_now_price;
                        $auctionWonProduct->bid_won_price      = number_format($lastBid->amount, 2, '.', '');
                        $auctionWonProduct->save();

                        $result['auction_won_id'] = $auctionWon->id;
                    } else {
                        $result['auction_won_id'] = $auctionWonProduct->order_id;
                    }


                    // Winner status
                    $result['result'] = 'Won';

                    if ((int) $lastBid->is_payment_done === 1) {
                        $result['payment_status'] = 'Paid';
                    } else {
                        $result['payment_status'] = 'Pending';
                    }

                } else {
                    // Lost bidder
                    $result['result'] = 'Lost';
                }

                // // Check if already recorded in auction_won_products
                // $auctionWonProductDetail = DB::table('auction_won_products')
                //     ->where('product_id', $product->id)
                //     ->first();

                // $auction_won_id = $auctionWonProductDetail->order_id ?? '';

                // if ($auctionEnded && $lastBid) {
                //     $userIsWinner = $user && $user->id == $lastBid->user_id;
                //     $auction_status = $userIsWinner ? 'Won' : 'Lost';

                //     if ($userIsWinner) {
                //         if (!$auctionWonProductDetail) {
                //             // ✅ Create auction_won
                //             $auction_won = new AuctionWon();
                //             $auction_won->user_id = $user->id;
                //             $auction_won->seller_id = $product->user_id;
                //             $auction_won->save();

                //             $auction_won_id = $auction_won->id;

                //             // ✅ Create auction_won_product
                //             $auction_won_product = new AuctionWonProduct();
                //             $auction_won_product->order_id = $auction_won->id;
                //             $auction_won_product->seller_id = $product->user_id;
                //             $auction_won_product->product_id = $product->id;
                //             $auction_won_product->category_id = $product->category_id;
                //             $auction_won_product->subcategory_id = $product->subcategory_id;
                //             $auction_won_product->title = $product->title;
                //             $auction_won_product->description = $product->description;
                //             $auction_won_product->product_quantity = $product->quantity;
                //             $auction_won_product->quantity = 1;
                //             $auction_won_product->in_auction = $product->in_auction;
                //             $auction_won_product->auction_start_time = $product->auction_start_time;
                //             $auction_won_product->auction_end_time = $product->auction_end_time;
                //             $auction_won_product->bid_start_price = $product->bid_start_price;
                //             $auction_won_product->buy_it_now_price = $product->buy_it_now_price;
                //             $auction_won_product->bid_won_price = $lastBid ? number_format($lastBid->amount, 2, '.', '') : "0.00";
                //             $auction_won_product->save();
                //         }

                //         $result['result'] = 'Won';
                //         $result['auction_won_id'] = $auction_won_id;
                //     } else {
                //         $result['result'] = 'Lost';
                //     }
                // }
            }

            return $result;
        });

        // Remove null values from map() where products were skipped due to already being ordered
        // $data = $response->filter();

        return response()->json([
            'status' => 200,
            'message' => __('api.success_bid_fetch_successfully'),
            'data' => $data->values()
        ]);
    }

    public function deleteAuctionProduct(Request $request)
    {
        $this->directValidation([
            'product_id' => ['required'],
        ]);

        $user = $request->user();
        $productId = $request->product_id;

        // Only AUCTION products can be deleted
        $product = Product::where('user_id', $user->id)
            ->where('id', $productId)
            ->where('in_auction', 1)
            ->first();

        if (!$product) {
            return ResponseHelper::send(
                412,
                __('api.error_normal_product_delete_not_allowed')
            );
        }

        $nowUtc = Carbon::now('UTC');

        $auctionStarted = $product->auction_start_time <= $nowUtc;
        $hasBids = Bid::where('product_id', $productId)->exists();

        /** ---------------------------
         *  APPLY PENALTY IF REQUIRED
         * --------------------------*/
        if ($auctionStarted && $hasBids) {

            // Admin controlled later
            $penaltyPercent = 5;

            $baseAmount = $product->buy_it_now_price ?? 0;
            $penaltyAmount = ($baseAmount * $penaltyPercent) / 100;

            if ($penaltyAmount > 0) {

                if ($user->wallet < $penaltyAmount) {
                    return ResponseHelper::send(
                        412,
                        __('api.insufficient_wallet_balance')
                    );
                }

                $user->decrement('wallet', $penaltyAmount);

                Wallet::create([
                    'user_id' => $user->id,
                    'product_id' => $productId,
                    'amount' => $penaltyAmount,
                    'type' => 1, // debit
                ]);
            }
        }

        /** ---------------------------
         *  DELETE AUCTION PRODUCT
         * --------------------------*/
        ProductImage::where('product_id', $productId)->delete();
        ProductField::where('product_id', $productId)->delete();
        $product->delete();

        return ResponseHelper::send(200, __('api.success_product_deleted'));
    }

    public function myBidProductList(Request $request)
    {
        $user = $request->user();
        $status = $request->status ?? 'active'; // active | ended
        $now = \Carbon\Carbon::now('UTC');

        // $products = Product::with(['images'])
        //     ->whereHas('bids', function($q) use ($user) {
        //         $q->where('user_id', $user->id);
        //     })
        //     ->withMax('bids as highest_bid', 'amount')
        //     // date:10Dec2025 (new condition)
        //     ->when($status === 'active', function($q) use ($now) {
        //         $q->where('auction_end_time', '>=', $now)
        //         ->where('auction_end', 0);
        //     })
        //     ->when($status === 'ended', function($q) use ($now) {
        //         $q->where('auction_end_time', '<', $now)
        //         ->where('auction_end', 1);
        //     })
        //     // end

        //     // ->when($status === 'active', function($q) use ($now) {
        //     //     $q->where('auction_end_time', '>=', $now);
        //     // }, function($q) use ($now) {
        //     //     $q->where('auction_end_time', '<', $now);
        //     // })
        //     ->get();

        /*
        |--------------------------------------------------------------------------
        | 1️⃣ Products where user placed bids
        |--------------------------------------------------------------------------
        */
        $bidProducts = Product::with(['images'])
            ->select('products.*', DB::raw('0 as is_payment_done'))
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

        /*
        |--------------------------------------------------------------------------
        | 2️⃣ Products coming from orders (auction products)
        |--------------------------------------------------------------------------
        */
        $orderProducts = Product::with(['images'])
            ->select('products.*', DB::raw('1 as is_payment_done'))
            ->whereIn('id', function ($q) use ($user) {
                $q->select('order_products.product_id')
                    ->from('order_products')
                    ->join('orders', 'orders.id', '=', 'order_products.order_id')
                    ->where('orders.user_id', $user->id)
                    ->where('order_products.in_auction', 1);
            })
            ->when($status === 'active', function ($q) {
                $q->where('auction_end', 0);
            })
            ->when($status === 'ended', function ($q) {
                $q->where('auction_end', 1);
            })
            ->get();

        /*
        |--------------------------------------------------------------------------
        | 3️⃣ Merge & remove duplicates
        |--------------------------------------------------------------------------
        */
        $products = $bidProducts
            ->merge($orderProducts)
            ->unique('id')
            ->values();

        /*
        |--------------------------------------------------------------------------
        | 4️⃣ Response mapping
        |--------------------------------------------------------------------------
        */
        $data = $products->map(function ($product) use ($user, $status) {

            $result = $product->toArray();

            $result['status'] = $status;
            $result['is_payment_done'] = (int) ($product->is_payment_done ?? 0);
            $result['result'] = '';
            $result['auction_won_id'] = '';

            if ($status === 'ended') {
                $lastBid = DB::table('bids')
                    ->where('product_id', $product->id)
                    ->orderByDesc('amount')
                    ->first();

                if ($lastBid) {
                    $result['result'] = $lastBid->user_id == auth()->id() ? 'Won' : 'Lost';
                }
            }

            return $result;
        });

        return response()->json([
            'status' => 200,
            'message' => __('api.success_bid_fetch_successfully'),
            'data' => $data
        ]);


        // $response = $products->map(function ($product) use ($user, $status) {

        //     // ✅ NEW: Check if this product already exists in any order
        //     $productOrdered = DB::table('order_products')
        //         ->join('orders', 'orders.id', '=', 'order_products.order_id')
        //         ->where('product_id', $product->id)
        //         ->where('user_id',$user->id)
        //         ->exists();

        //         // dd($productOrdered);

        //     if ($status === 'ended' && $productOrdered) {
        //         // ❌ Skip this product from ended list if it was already ordered
        //         return null;
        //     }

        //     $result = $product->toArray();
        //     $result['status'] = $status;
        //     $result['result'] = '';
        //     $result['auction_won_id'] = '';

        //     if ($status == 'ended') {
        //         $auctionEnded = $product->auction_end_time && now()->greaterThanOrEqualTo($product->auction_end_time);

        //         // Get last (highest) bid
        //         $lastBid = DB::table('bids')
        //             ->where('product_id', $product->id)
        //             ->orderByDesc('amount')
        //             ->first();

        //         // Check if already recorded in auction_won_products
        //         $auctionWonProductDetail = DB::table('auction_won_products')
        //             ->where('product_id', $product->id)
        //             ->first();

        //         $auction_won_id = $auctionWonProductDetail->order_id ?? '';

        //         if ($auctionEnded && $lastBid) {
        //             $userIsWinner = $user && $user->id == $lastBid->user_id;
        //             $auction_status = $userIsWinner ? 'Won' : 'Lost';

        //             if ($userIsWinner) {
        //                 if (!$auctionWonProductDetail) {
        //                     // ✅ Create auction_won
        //                     $auction_won = new AuctionWon();
        //                     $auction_won->user_id = $user->id;
        //                     $auction_won->seller_id = $product->user_id;
        //                     $auction_won->save();

        //                     $auction_won_id = $auction_won->id;

        //                     // ✅ Create auction_won_product
        //                     $auction_won_product = new AuctionWonProduct();
        //                     $auction_won_product->order_id = $auction_won->id;
        //                     $auction_won_product->seller_id = $product->user_id;
        //                     $auction_won_product->product_id = $product->id;
        //                     $auction_won_product->category_id = $product->category_id;
        //                     $auction_won_product->subcategory_id = $product->subcategory_id;
        //                     $auction_won_product->title = $product->title;
        //                     $auction_won_product->description = $product->description;
        //                     $auction_won_product->product_quantity = $product->quantity;
        //                     $auction_won_product->quantity = 1;
        //                     $auction_won_product->in_auction = $product->in_auction;
        //                     $auction_won_product->auction_start_time = $product->auction_start_time;
        //                     $auction_won_product->auction_end_time = $product->auction_end_time;
        //                     $auction_won_product->bid_start_price = $product->bid_start_price;
        //                     $auction_won_product->buy_it_now_price = $product->buy_it_now_price;
        //                     $auction_won_product->bid_won_price = $lastBid ? number_format($lastBid->amount, 2, '.', '') : "0.00";
        //                     $auction_won_product->save();
        //                 }

        //                 $result['result'] = 'Won';
        //                 $result['auction_won_id'] = $auction_won_id;
        //             } else {
        //                 $result['result'] = 'Lost';
        //             }
        //         }
        //     }

        //     return $result;
        // });

        // // Remove null values from map() where products were skipped due to already being ordered
        // $data = $response->filter();

        // return response()->json([
        //     'status' => 200,
        //     'message' => __('api.success_bid_fetch_successfully'),
        //     'data' => $data->values()
        // ]);
    }


    // ---------- Chat Controller ----------
    public function sendMessageOld(Request $request)
    {
        try {
            $this->directValidation([
                'receiver_id' => ['required','exists:users,id'],
                'message'     => ['required','string'],
            ]);

            $user = $request->user();
            $userID = $user->id;
            $userName = $user->first_name . ' ' . $user->last_name;
            $userProfileImage = url($user->profile_image);
            $receiver_id = $request->receiver_id;
            $payload = '';
            $title = $userName . ' has sent you a message.';
            $push_message = $request->message;

            $message = Chat::create([
                'sender_id'   => $userID,
                'receiver_id' => $receiver_id,
                'message'     => $push_message,
            ]);

            $payload = array(
                'user_id' => $receiver_id,
                'from_user_id' => $userID, // send name & image also
                'full_name' => $userName,
                'profile_image' => $userProfileImage,
                'push_type' => 4,
                'push_title' => $title,
                'push_message' => $push_message,
                'object_id' => 0,
            );

            send_push($receiver_id, $payload, true);

            return ResponseHelper::send(200, __('api.success_message_sent'), $message);

        } catch (\Exception $e) {
            return ResponseHelper::send(412, __('api.error_something_went_wrong'));
        }
    }

    public function chatListOld(Request $request)
    {
        try {
            $user = $request->user();
            $userId = $user->id;
            $limit = $request->limit ?? 10;
            $offset = $request->offset ?? 1;
            $search = $request->search;

            // Fetch chats where the current user is involved and has NOT deleted the message
            $chats = Chat::where(function ($q) use ($userId) {
                $q->where('sender_id', $userId)
                ->orWhere('receiver_id', $userId);
            })
            ->where(function ($q) use ($userId) {
                $q->whereNull('deleted_by')
                ->orWhereRaw('JSON_CONTAINS(deleted_by, ? ) = 0', ['[' . $userId . ']']);
            })
            ->orderBy('created_at', 'desc')
            ->offset(($offset - 1) * $limit)
            ->limit($limit)
            ->get()
            ->groupBy(function ($chat) use ($userId) {
                return $chat->sender_id == $userId ? $chat->receiver_id : $chat->sender_id;
            });

            $data = [];

            foreach ($chats as $otherUserId => $messages) {

                $otherUser = User::find($otherUserId);

                if (!$otherUser) {
                    continue;
                }

                if ($search && !str_contains(strtolower($otherUser->first_name . ' ' . $otherUser->last_name), strtolower($search))) {
                    continue;
                }

                $lastMessage = $messages->sortByDesc('created_at')->first();
                // $lastMessage = $messages->last();
                $otherUser = User::find($otherUserId);

                $unreadCount = $messages->where('sender_id', $otherUserId)
                                        ->where('receiver_id', $userId)
                                        ->where('is_read', 0)
                                        ->count();

                $data[] = [
                    'user_id'       => $otherUser->id,
                    'name'          => $otherUser->first_name . ' ' . $otherUser->last_name,
                    'profile_image' => $otherUser->profile_image ?? '',
                    'last_message'  => $lastMessage->message,
                    'time'          => $lastMessage->created_at->locale('en')->diffForHumans(),
                    'unread_count'  => $unreadCount,
                ];
            }

            $paginatedData = array_slice($data, ($offset - 1) * $limit, $limit);

            if(empty($paginatedData) == true)
            {
                $paginatedData = [];
            }

            $info_settings = InfoSetting::where("type",'chat')->where("status",'active')->get();

            return ResponseHelper::send(200, __('api.success_chat_list_fetched'), $paginatedData,['info_settings' => $info_settings]);
        } catch (\Exception $e) {
            return ResponseHelper::send(412, __('api.error_something_went_wrong'));
        }
    }


    // ---------- Product Controller ----------
    public function deleteProduct(Request $request)
    {
        $this->directValidation([
            'product_id' => ['required'],
        ]);

        $user = $request->user();
        $product_id = $request->product_id;

        // Delete record
        $product = Product::where('user_id',$user->id)->where('id',$product_id)->first();
        if($product)
        {
            ProductImage::where('product_id', $product_id)->delete();
            ProductField::where('product_id', $product_id)->delete();
            $product->delete();
            return ResponseHelper::send(200, __('api.success_product_deleted'));
        }
        else
        {
            return ResponseHelper::send(412, __('api.error_no_product_found'));
        }
    }

    public function updateProduct(Request $request)
    {
        $this->directValidation([
            'main_product_id' => ['required'],
            'product_type' => ['required'],
        ]);

        $user = $request->user();

        $product_id = $request->product_id; // (parent product id)
        $main_product_id = $request->main_product_id; // (current product id)
        $variants = $request->input('variants');

        $checkProductExist = $this->edit_product_detail($user->id,$main_product_id);

        if (empty($checkProductExist)) {
            return ResponseHelper::send(200, __('api.error_no_product_found'));
        }

        $product = Product::findOrFail($main_product_id);

        /**
         * --------------------------------------------------
         * BASIC FIELDS (always update if coming)
         * --------------------------------------------------
         */
        $product->user_id        = $user->id;
        $product->product_id     = $product_id ?? $checkProductExist->product_id;
        $product->category_id    = $request->category_id;
        $product->subcategory_id = $request->subcategory_id;
        $product->title          = $request->title;
        $product->description    = $request->description;
        $product->product_type   = $request->product_type;
        $product->price          = $request->price;
        $product->special_price  = $request->special_price;
        // $product->quantity       = $request->quantity;
        $product->total_quantity = $request->quantity;
        $product->in_auction     = $request->in_auction;

        /**
         * --------------------------------------------------
         * AUCTION FIELDS (only if product is in auction)
         * --------------------------------------------------
         */
        if ($request->in_auction == 1) {

            $product->auction_start_time = $request->auction_start_time;
            $product->auction_end_time   = $request->auction_end_time;
            $product->bid_start_price    = $request->bid_start_price;
            $product->buy_it_now_price   = $request->buy_it_now_price;

            /**
             * 👉 If rejected auction product → move back to in_review
             */
            if ($product->product_status === 'rejected') {
                $product->product_status = 'in_review';
                $product->reject_reason = '';
            }
        }

        // ❗ If NOT in auction → DO NOT TOUCH product_status

        $product->save();

        /**
         * --------------------------------------------------
         * IMAGES (append only)
         * --------------------------------------------------
         */
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                if ($file->isValid()) {
                    $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path('/uploads/product_images'), $filename);

                    ProductImage::create([
                        'user_id'    => $user->id,
                        'product_id' => $product->id,
                        'image'      => 'uploads/product_images/' . $filename,
                    ]);
                }
            }
        }

        if (!empty($variants)) {
            /**
             * --------------------------------------------------
             * DYNAMIC FIELDS
             * --------------------------------------------------
             */
            $product->fields()->delete();

            foreach ($variants as $variant) {
                ProductField::create([
                    'product_id' => $product->id,
                    'attribute'  => $variant['attribute'],
                    'value'      => $variant['value'],
                ]);
            }
        }

        return ResponseHelper::send(200, __('api.success_product_updated'), $this->get_product_data($user->id,$product->id));
    }
}

