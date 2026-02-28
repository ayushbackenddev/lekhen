<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use App\Models\AuctionWon;
use App\Models\AuctionWonProduct;
use App\Models\Category;
use App\Models\InfoSetting;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductField;
use App\Models\ProductImage;
use App\Models\Review;
use App\Models\User;
use App\Models\Bid;
use App\Models\Wallet;
use App\Models\WishlistProduct;
use App\Services\ValidationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\GeneralSetting;
use Illuminate\Support\Facades\DB;
use App\Models\AuctionWithdrawCharge;

class ProductController extends ResponseController
{
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    // Product list based on user id Completed
    public function productList(Request $request)
    {
        $user = $request->user();
        $in_auction = $request->in_auction;

        $productData = $this->get_products($user->id, $in_auction);

        if (empty($productData)) {
            return ResponseHelper::send(412, __('api.error_no_product_found'), $productData);
        }

        return ResponseHelper::send(200, __('api.success_get_product'), $productData);
    }

    // Product list based on user id Completed
    public function productDetailForVariantProduct(Request $request)
    {
        $this->directValidation([
            'product_id' => ['required'],
        ]);

        $user = $request->user();
        $product_id = $request->product_id;

        $productDetail = $this->product_detail($user->id, $product_id);

        if (empty($productDetail)) {
            return ResponseHelper::send(412, __('api.error_no_product_found'), $productDetail);
        }

        return ResponseHelper::send(200, __('api.success_product_detail'), $productDetail);
    }

    // Add product Completed
    public function addProduct(Request $request)
    {
        $this->directValidation([
            'category_id' => ['required'],
            'subcategory_id' => ['required'],
            'title' => ['required'],
            'description' => ['required'],
            'quantity' => ['required'],
            'product_type' => ['required'], // 0:old, 1:new
            'in_auction' => ['required'], // 0:no, 1:yes
            'variant' => ['array'],
        ]);

        $user = $request->user();
        $user_id = $user->id;
        $in_auction = $request->in_auction;
        $product_id = $request->product_id;
        $variants = $request->input('variants');
        $user_type = $user->user_type;

        if ($request->hasFile('images')) {
            $this->directValidation([
                'images'   => ['required', 'array'],
                'images.*' => ['image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
            ]);
        }

        if ($in_auction == 1) {
            $this->directValidation([
                'auction_start_time' => ['required'],
                'auction_end_time' => ['required'],
                'bid_start_price' => ['required'],
                'buy_it_now_price' => ['required'],
            ]);
        } else {
            $this->directValidation([
                'price' => ['required'],
                'special_price' => ['required'],
            ]);
        }

        $product = new Product();
        if (!empty($product_id)) {
            $product->product_id = $product_id;
        }

        $product->user_id = $user_id;
        $product->category_id = $request->category_id;
        $product->subcategory_id = $request->subcategory_id;
        $product->product_type = $request->product_type;
        $product->title = $request->title;
        $product->description = $request->description;

        if ($in_auction == 0) {
            $product->price = $request->price;
            $product->special_price = $request->special_price;
            $product->product_status = 'active';
        }

        if ($in_auction == 1) {
            $product->auction_start_time = $request->auction_start_time;
            $product->auction_end_time   = $request->auction_end_time;
            $product->bid_start_price    = $request->bid_start_price;
            $product->buy_it_now_price   = $request->buy_it_now_price;

            // 🔥 IMPORTANT CONDITION
            if ($user_type == 3) {
                $product->product_status = 'active';
            } else {
                $product->product_status = 'in_review';
            }
        }

        $product->quantity = $request->quantity;
        $product->total_quantity = $request->quantity;
        $product->in_auction = $in_auction;
        $product->save();

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $uploadedImage) {
                if ($uploadedImage->isValid()) {
                    $imageName = time() . '_' . uniqid() . '.' . $uploadedImage->getClientOriginalExtension();
                    $uploadedImage->move(public_path('/uploads/product_images'), $imageName);
                    $path = 'uploads/product_images/' . $imageName;

                    // $path = $uploadedImage->store('uploads/product_images', 'public');

                    $Product_image = new ProductImage();
                    $Product_image->user_id = $user_id;
                    $Product_image->product_id = $product->id;
                    $Product_image->image = $path;
                    $Product_image->save();
                }
            }
        }

        // Save dynamic fields (attribute/value)
        if (!empty($variants)) {
            foreach ($variants as $key => $value) {
                $productField = new ProductField();
                $productField->product_id = $product->id;
                $productField->attribute = $variants[$key]['attribute'];
                $productField->value = $variants[$key]['value'];
                $productField->save();
            }
        }

        if ($in_auction == 1) {
            $all_users = User::where("type", 'user')->get();
            if ($all_users->count() > 0) {
                foreach ($all_users as $all_user) {
                    // $all_user->auction_badges = $all_user->auction_badges + 1;
                    // $all_user->save();
                }
            }
            $product->is_add_badge = "no";
            $product->save();
        } else {
            $all_users = User::where("type", 'user')->get();
            if ($all_users->count() > 0) {
                foreach ($all_users as $all_user) {
                    $all_user->selling_badges = $all_user->selling_badges + 1;
                    $all_user->save();
                }
            }
            $product->is_add_badge = "yes";
            $product->save();
        }

        return ResponseHelper::send(200, __('api.success_product_added'), $this->get_product_data($user_id, $product->id));
    }

    // Edit product Completed
    public function editProduct(Request $request)
    {
        $this->directValidation([
            'product_id' => ['required'],
        ]);

        $user = $request->user();
        $product_id = $request->product_id;

        $productData = $this->edit_product_detail($user->id, $product_id);

        if (empty($productData)) {
            return ResponseHelper::send(412, __('api.error_no_product_found'), $productData);
        }

        return ResponseHelper::send(200, __('api.success_product_edited'), $productData);
    }

    // Product details Completed
    public function productDetail(Request $request)
    {
        $this->directValidation([
            'product_id' => ['required'],
        ]);

        $user = $request->user();
        $user_id = $user->id;
        $product_id = $request->product_id;

        $productData = $this->get_product_detail($product_id, $user_id);

        if (empty($productData)) {
            return ResponseHelper::send(412, __('api.error_no_product_found'), $productData);
        }

        // Fetch penalty percentage (admin controlled)
        $setting = AuctionWithdrawCharge::where('is_active', 1)->first();
        $penaltyPercent = (int) ($setting->percent ?? 0);

        /** ----------------------------------
         *  ADD PENALTY DATA TO PRODUCT DETAIL
         * ---------------------------------*/
        $productData->auction_delete_penalty_percent = $penaltyPercent;

        return ResponseHelper::send(200, __('api.success_product_detail'), $productData);
    }

    // Delete product Completed
    public function deleteProduct(Request $request)
    {
        $this->directValidation([
            'product_id' => ['required'],
        ]);

        $user = $request->user();
        $productId = $request->product_id;

        // Fetch product (normal or auction)
        $product = Product::where('user_id', $user->id)
            ->where('id', $productId)
            ->first();

        if (!$product) {
            return ResponseHelper::send(412, __('api.error_no_product_found'));
        }

        DB::transaction(function () use ($user, $product, $productId) {

            /** ==================================================
             *  AUCTION PRODUCT PENALTY LOGIC
             * ==================================================*/
            if ($product->in_auction == 1) {

                $nowUtc = Carbon::now('UTC');

                $auctionStarted = $product->auction_start_time &&
                    Carbon::parse($product->auction_start_time)->lte($nowUtc);

                $hasBids = Bid::where('product_id', $productId)->exists();

                if ($auctionStarted && $hasBids) {

                    // 🔹 Fetch admin auction withdraw charge
                    $charge = AuctionWithdrawCharge::where('is_active', 1)->first();

                    if ($charge && $charge->percent > 0) {

                        $baseAmount = $product->buy_it_now_price ?? 0;
                        $penaltyAmount = ($baseAmount * $charge->percent) / 100;

                        if ($penaltyAmount > 0) {
                            // 🔻 Deduct wallet balance
                            $user->decrement('wallet', $penaltyAmount);

                            // 🧾 Wallet history entry
                            Wallet::create([
                                'user_id'      => $user->id,
                                'amount'       => $penaltyAmount,
                                'total_amount' => $penaltyAmount,
                                'type'         => 0, // debit
                                'status'       => 0, // pending
                            ]);
                        }
                    }
                }
            }
        });

        /** ==================================================
         *  AUCTION PRODUCT LOGIC
         * ==================================================*/
        // if ($product->in_auction == 1) {

        //     $nowUtc = Carbon::now('UTC');

        //     $auctionStarted = $product->auction_start_time <= $nowUtc;
        //     $hasBids = Bid::where('product_id', $productId)->exists();

        //     // Apply penalty ONLY if auction started and has bids
        //     if ($auctionStarted && $hasBids) {

        //         // TODO: replace with admin setting later
        //         $data = GeneralSetting::where('unique_name', 'AUCTION_PRODUCT_CHARGE')->first();
        //         $penaltyPercent = $data->value;

        //         $baseAmount = $product->buy_it_now_price ?? 0;
        //         $penaltyAmount = ($baseAmount * $penaltyPercent) / 100;

        //         if ($penaltyAmount > 0) {

        //             if ($user->wallet < $penaltyAmount) {
        //                 return ResponseHelper::send(
        //                     412,
        //                     __('api.error_insufficient_wallet')
        //                 );
        //             }

        //             // Deduct wallet
        //             $user->decrement('wallet', $penaltyAmount);

        //             // Wallet history
        //             Wallet::create([
        //                 'user_id' => $user->id,
        //                 // 'product_id' => $productId,
        //                 'amount' => $penaltyAmount,
        //                 'type' => 1, // debit
        //             ]);
        //         }
        //     }
        // }

        /** ==================================================
         *  DELETE PRODUCT (NORMAL + AUCTION)
         * ==================================================*/
        ProductImage::where('product_id', $productId)->delete();
        ProductField::where('product_id', $productId)->delete();
        $product->delete();

        return ResponseHelper::send(200, __('api.success_product_deleted'));
    }

    public function updateProduct(Request $request)
    {
        $this->directValidation([
            'main_product_id' => ['required'],
            'product_type'    => ['required'],
        ]);

        $user = $request->user();

        $product_id      = $request->product_id;       // parent product id
        $main_product_id = $request->main_product_id;  // current product id
        $variants        = $request->input('variants');

        $checkProductExist = $this->edit_product_detail($user->id, $main_product_id);

        if (empty($checkProductExist)) {
            return ResponseHelper::send(200, __('api.error_no_product_found'));
        }

        $product = Product::findOrFail($main_product_id);

        /**
         * --------------------------------------------------
         * BASIC FIELDS (update only if present)
         * --------------------------------------------------
         */
        $product->user_id        = $user->id;
        $product->product_id     = $product_id ?? $checkProductExist->product_id;
        $product->category_id    = $request->category_id ?? $product->category_id;
        $product->subcategory_id = $request->subcategory_id ?? $product->subcategory_id;
        $product->title          = $request->title ?? $product->title;
        $product->description    = $request->description ?? $product->description;
        $product->product_type   = $request->product_type;
        $product->price          = $request->price ?? $product->price;
        $product->special_price  = $request->special_price ?? $product->special_price;
        $product->total_quantity = $request->quantity ?? $product->total_quantity;
        $product->quantity = $request->quantity ?? $product->quantity;
        $product->in_auction     = $request->in_auction ?? $product->in_auction;

        /**
         * --------------------------------------------------
         * AUCTION RESTART LOGIC 🔁
         * --------------------------------------------------
         */
        if ($request->in_auction == 1 && $request->restart_auction == 1) {

            // 🔹 Reset auction timings (only if sent)
            if ($request->auction_start_time) {
                $product->auction_start_time = $request->auction_start_time;
            }

            if ($request->auction_end_time) {
                $product->auction_end_time = $request->auction_end_time;
            }

            if ($request->bid_start_price) {
                $product->bid_start_price = $request->bid_start_price;
            }

            if ($request->buy_it_now_price) {
                $product->buy_it_now_price = $request->buy_it_now_price;
            }

            // 🔹 Reset auction status
            $product->product_status = 'in_review';
            $product->auction_end   = 0;

            // 🔹 CLEAR OLD AUCTION DATA (IMPORTANT)
            DB::transaction(function () use ($product) {

                // Remove winners
                AuctionWon::where('product_id', $product->id)->delete();
                AuctionWonProduct::where('product_id', $product->id)->delete();

                // Remove bids
                Bid::where('product_id', $product->id)->delete();
            });
        }

        /**
         * --------------------------------------------------
         * NORMAL AUCTION UPDATE (no restart)
         * --------------------------------------------------
         */
        if ($request->in_auction == 1 && $request->restart_auction == 0) {

            if ($request->auction_start_time) {
                $product->auction_start_time = $request->auction_start_time;
            }

            if ($request->auction_end_time) {
                $product->auction_end_time = $request->auction_end_time;
            }

            if ($request->bid_start_price) {
                $product->bid_start_price = $request->bid_start_price;
            }

            if ($request->buy_it_now_price) {
                $product->buy_it_now_price = $request->buy_it_now_price;
            }

            // If rejected → back to review
            if ($product->product_status === 'rejected') {
                $product->product_status = 'in_review';
                $product->reject_reason  = '';
            }
        }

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

        /**
         * --------------------------------------------------
         * DYNAMIC FIELDS
         * --------------------------------------------------
         */
        if (!empty($variants)) {

            $product->fields()->delete();

            foreach ($variants as $variant) {
                ProductField::create([
                    'product_id' => $product->id,
                    'attribute'  => $variant['attribute'],
                    'value'      => $variant['value'],
                ]);
            }
        }

        return ResponseHelper::send(
            200,
            __('api.success_product_updated'),
            $this->get_product_data($user->id, $product->id)
        );
    }

    // Wishlist product list Completed
    public function wishlistList(Request $request)
    {
        $user = $request->user();
        $user_id = $user->id;
        $limit = $request->limit ?? 50;
        $offset = $request->offset ?? 1;

        $wishlistProducts = $this->get_wishlist_products($user_id, $limit, $offset);

        if ($wishlistProducts->isEmpty()) {
            return ResponseHelper::send(412, __('api.error_wishlist_empty'));
        } else {
            return ResponseHelper::send(200, __('api.success_wishlist_product_list'), $wishlistProducts);
        }
    }

    // Review product Completed
    public function reviewProduct(Request $request)
    {
        $this->directValidation([
            'product_id'  => ['exists:products,id'],
            'review_to'    => ['exists:users,id'], // seller id
            'buyer_id'    => ['exists:users,id'], // buyer id
            'rating'      => ['required', 'numeric', 'min:0', 'max:5'],
            'description' => ['required', 'string'],
        ]);

        $user = $request->user();

        if ($user->id == $request->review_to || $user->id == $request->buyer_id) {
            return ResponseHelper::send(412, __('api.error_can_not_rate_yourself'));
        }

        // Check duplicate review by same user on same product
        $existing = Review::where('user_id', $user->id)
            ->where('product_id', $request->product_id)
            ->first();

        if ($existing) {
            return ResponseHelper::send(412, __('api.error_review_already_submitted'));
        }

        // Check duplicate review by same user on same (seller)
        $alreadyReviewed = Review::where('user_id', $user->id)
            ->where('review_to', $request->review_to)
            ->first();

        // Check duplicate review by same user on same (buyer)
        $alreadyReviewedBuyer = Review::where('user_id', $user->id)
            ->where('buyer_id', $request->buyer_id)
            ->first();

        if ($alreadyReviewed || $alreadyReviewedBuyer) {
            return ResponseHelper::send(412, __('api.error_review_already_submitted'));
        }

        $review = new Review();
        $review->user_id = $user->id; // user who gives review
        if(!empty($request->review_to)) {
            $review->review_to = $request->review_to; // seller id
        }
        if(!empty($request->buyer_id)) {
            $review->buyer_id = $request->buyer_id; // buyer id
        }
        $review->product_id = $request->product_id;
        $review->rating = $request->rating;
        $review->description = $request->description;
        $review->save();

        return ResponseHelper::send(200, __('api.success_review_submited'));
    }

    // Review product list Completed
    public function productReviewList(Request $request)
    {
        $this->directValidation([
            'product_id'  => ['required', 'exists:products,id'],
        ]);

        $product_id = $request->product_id;
        $limit = $request->limit ?? 50;
        $offset = $request->offset ?? 1;

        return ResponseHelper::send(200, __('api.success_review_list'), $this->getProductReviewList($product_id, $limit, $offset));
    }

    // Home Completed
    public function home(Request $request)
    {
        $user = $request->user();
        $userID = $user->id;
        $limit = $request->limit;
        $offset = $request->offset;

        $userData = $this->getUserData($userID);

        // Force message_badges to 0 if null
        $userData->message_badges = $user->message_badges ?? 0;

        $data = [
            'user' => $userData,
            'banners' => $this->get_all_banner(),
            'categories' => $this->get_all_category(),
            'products' => $this->getProducts($userID), //$limit,$offset
            'selling_products' => $this->getSellingProducts($userID, $limit, $offset),
            'cartCount' => $this->getCartCount($userID),
            'notificationCount' => $this->getNotificationCount($userID),
        ];

        return ResponseHelper::send(200, __('api.success'), $data);
    }

    // Add product to wishlist Completed
    public function addToWishlist(Request $request)
    {
        $this->directValidation([
            'product_id' => ['required'],
        ]);

        $user = $request->user();
        $user_id = $user->id;
        $product_id = $request->input('product_id');

        $alreadyWishlist = $this->checkProductAlreadyWishlist($user_id, $product_id);
        if ($alreadyWishlist->isEmpty() == true) {
            $wishlist = new WishlistProduct();
            $wishlist->user_id = $user_id;
            $wishlist->product_id = $product_id;
            $wishlist->save();

            return ResponseHelper::send(200, __('api.success_wishlist_product'), $this->get_product_data($user_id, $product_id));
        } else {
            return ResponseHelper::send(412, __('api.error_product_exist'));
        }
    }

    // Remove wishlist product Completed
    public function removeFromWishlist(Request $request)
    {
        $this->directValidation([
            'product_id' => ['required'],
        ]);

        $user = $request->user();
        $user_id = $user->id;
        $product_id = $request->input('product_id');

        $alreadyWishlist = $this->checkProductAlreadyWishlist($user_id, $product_id);

        if ($alreadyWishlist->isEmpty()) {
            return ResponseHelper::send(412, __('api.error_product_not_in_wishlist'));
        } else {
            $alreadyWishlist->each->delete();
            return ResponseHelper::send(200, __('api.success_product_removed'));
        }
    }

    // Explore products Completed
    public function exploreProducts(Request $request)
    {
        $this->directValidation([
            'category_id'  => ['required', 'exists:categories,id'],
            'subcategory_id'  => ['required', 'exists:sub_categories,id'],
        ]);

        $category_id = $request->category_id;
        $subcategory_id = $request->subcategory_id;
        $user = $request->user();

        $explore_info = InfoSetting::where("type", "explore")->latest()->get();
        $allProducts = $this->getAllProducts($user->id, $category_id, $subcategory_id);

        if (count($allProducts) > 0) {
            return ResponseHelper::send(200, __('api.success_get_product'), $allProducts);
        } else {
            return ResponseHelper::send(412, __('api.error_no_product_found'), $allProducts);
        }
    }

    // Selling Product List API
    public function sellingProductList(Request $request)
    {
        $user = $request->user();
        $userID = $user->id;
        $nowUtc = Carbon::now('UTC');
        $limit = $request->limit ?? 50;
        $offset = $request->offset ?? 1;

        $products = Product::where('user_id', '!=', $userID)
            ->whereNull('deleted_at')
            ->whereNull('auction_start_time')
            ->whereNull('auction_end_time')
            ->where('product_status', 'active')
            ->with(['images'])
            ->withAvg('reviews', 'rating')
            ->with(['wishlists' => function ($query) use ($userID) {
                $query->where('user_id', $userID);
            }])
            ->limit($limit)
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

        // Active product count (without auction)
        $activeProductsCount = Product::withTrashed()
            ->where('user_id', $userID)
            ->whereNull('auction_start_time')
            ->whereNull('auction_end_time')
            ->count();

        // Sold order count (without auction)
        $pastOrderCount = Order::leftJoin('order_products', 'order_products.order_id', '=', 'orders.id')
            ->where('orders.seller_id', $userID)
            ->where('orders.status', '=', 'Completed')
            ->where('order_products.in_auction', 0)
            ->whereNull('orders.deleted_at')
            ->distinct(['orders.user_id', 'order_products.product_id'])
            ->count('order_products.product_id');

        $sellingMessage = GeneralSetting::where('unique_name', 'SELLING_TAB_MSG')->first();

        $auctionProducts = [
            'active_products' => $activeProductsCount,
            'past_orders' => $pastOrderCount, // showing sold orders
            'products' => $products,
            'selling_message' => empty($sellingMessage) ? ' ' : $sellingMessage->value,
        ];

        $info_settings = InfoSetting::where("type", 'selling')->where("status", 'active')->get();

        $user->selling_badges = 0;
        $user->save();

        return ResponseHelper::send(200, __('api.success_get_product'), $auctionProducts, ['info_settings' => $info_settings]);
    }

    // Active Product List API (Selling)
    public function activeProductList(Request $request)
    {
        $user = $request->user();
        $userID = $user->id;
        $nowUtc = Carbon::now('UTC');
        $limit = $request->limit ?? 50;
        $offset = $request->offset ?? 1;
        $status = $request->status;

        $activeProducts = Product::withTrashed()
            ->where('user_id', $userID)
            ->where('product_status', $status)
            // Apply deleted_at filter ONLY if status is NOT removed
            ->when($status !== 'removed', function ($q) {
                $q->whereNull('deleted_at');
            })
            ->whereNull('auction_start_time')
            ->whereNull('auction_end_time')
            ->where('in_auction', 0)
            ->with(['images'])
            ->withAvg('reviews', 'rating')
            ->with(['wishlists' => function ($query) use ($userID) {
                $query->where('user_id', $userID);
            }])
            ->limit($limit)
            ->offset(($offset - 1) * $limit)
            ->get();

        $activeProducts->map(function ($product) {
            // Format reviews_avg_rating
            $product->reviews_avg_rating = $product->reviews_avg_rating
                ? number_format((float)$product->reviews_avg_rating, 1, '.', '')
                : number_format(0, 1, '.', '');

            // Check wishlist
            $product->is_wishlisted = $product->wishlists->isNotEmpty() ? 1 : 0;
            unset($product->wishlists);
            return $product;
        });

        if (count($activeProducts) == 0) {
            return ResponseHelper::send(200, __('api.error_no_product_found'), $activeProducts);
        } else {
            return ResponseHelper::send(200, __('api.success_get_product'), $activeProducts);
        }
    }

    // Sold Product List API (Selling)
    public function endedProductList(Request $request)
    {
        $user = $request->user();
        $userID = $user->id;
        $nowUtc = Carbon::now('UTC');
        $limit = $request->limit ?? 50;
        $offset = $request->offset ?? 1;

        // Sold order list (without auction)
        // $soldProducts = Order::leftJoin('order_products', 'order_products.order_id', '=', 'orders.id')
        //     ->where('orders.seller_id', $userID)
        //     ->where('order_products.in_auction', 0)
        //     ->whereNull('orders.deleted_at')
        //     ->distinct(['orders.user_id', 'order_products.product_id'])
        //     ->limit($limit)
        //     ->offset(($offset - 1) * $limit)
        //     ->get();

        $soldProducts = Order::leftJoin('order_products', 'order_products.order_id', '=', 'orders.id')
            ->where('orders.seller_id', $userID)
            ->where('order_products.in_auction', 0)
            ->where('orders.status', 'Completed')
            ->whereNull('orders.deleted_at')
            ->select(
                'orders.*',
                'order_products.product_id',
                'order_products.category_id',
                'order_products.subcategory_id',
                'order_products.title',
                'order_products.description',
                'order_products.quantity',
                'order_products.price',
                'order_products.special_price',
                'order_products.product_type'
            )
            ->distinct('order_products.product_id')
            ->limit($limit)
            ->offset(($offset - 1) * $limit)
            ->get();

        // ADD IMAGES + RATING
        foreach ($soldProducts as $product) {

            // Replace id with product_id
            $product->id = $product->product_id;

            // product images
            $product->images = \App\Models\ProductImage::where('product_id', $product->id)->get();

            // average rating
            $rating = \App\Models\Review::where('product_id', $product->id)->avg('rating');
            $product->reviews_avg_rating = $rating ? number_format($rating, 1) : "0.0";

            // review count
            $product->reviews_count = \App\Models\Review::where('product_id', $product->id)->count();
        }

        if (count($soldProducts) == 0) {
            return ResponseHelper::send(200, __('api.error_ended_product'), $soldProducts);
        } else {
            return ResponseHelper::send(200, __('api.success_get_product'), $soldProducts);
        }
    }

    // Show product rating
    public function showProductRating(Request $request)
    {

        $this->directValidation([
            'product_id' => ['required'],
        ]);

        $user = $request->user();
        $product_id = $request->product_id;

        //$review = Review::where('product_id',$product_id)->where('user_id',$user->id)->get();
        $review = Review::with([
            'product' => function ($query) {
                $query->select('id', 'product_status');
            }
        ])
            ->where('product_id', $product_id)
            ->where('user_id', operator: $user->id)
            ->get();

        return ResponseHelper::send(200, __('api.success_review_get'), $review);
    }

    // Search API (to find products)
    public function search(Request $request)
    {
        $user = $request->user();
        $user_id = $user->id;
        $limit = $request->limit ?? 50;
        $offset = $request->offset ?? 1;

        $query = Product::query()
            ->where('user_id', '!=', $user_id)
            ->where('product_status', 'active')
            ->where('in_auction', 0);

        $query->with(['images']);
        $query->withAvg('reviews', 'rating')
            ->with(['wishlists' => function ($query) use ($user_id) {
                $query->where('user_id', $user_id);
            }]);

        // Keyword Search
        if ($request->filled('keyword')) {
            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%$keyword%")
                    ->orWhere('description', 'like', "%$keyword%") // Optional

                    // Category name match
                    ->orWhereHas('category', function ($cat) use ($keyword) {
                        $cat->where('category_name', 'like', "%$keyword%");
                    })

                    // Subcategory name match
                    ->orWhereHas('subcategory', function ($sub) use ($keyword) {
                        $sub->where('subcategory_name', 'like', "%$keyword%");
                    });
            });
        }

        // Category Filter
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Sub-category Filter
        if ($request->filled('subcategory_id')) {
            $query->where('subcategory_id', $request->subcategory_id);
        }

        // Price Range Filter
        if ($request->filled('min_price') && $request->filled('max_price')) {
            $query->whereBetween('price', [$request->min_price, $request->max_price]);
        }

        // Sorting (Top selling pending)
        switch ($request->sort_by) {
            case 'newest':
                $query->orderBy('created_at', 'desc');
                break;
            case 'price_low_to_high':
                $query->orderBy('price', 'asc');
                break;
            case 'price_high_to_low':
                $query->orderBy('price', 'desc');
                break;
            // case 'top_selling':
            //     $query->orderBy('sales_count', 'desc');
            //     break;
            default:
                $query->orderBy('created_at', 'desc');
        }

        // Fetch results
        $products = $query->limit($limit)->offset(($offset - 1) * $limit)->get();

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

        if ($products->isEmpty()) {
            return ResponseHelper::send(200, __('api.error_no_product_found'), $products);
        }

        return ResponseHelper::send(200, __('api.success_products_fetched'), $products);
    }

    public function deleteImage(Request $request)
    {
        try {
            $user = $request->user();
            $user_id = $user->id;
            $id = $request->id;

            $productImage = ProductImage::where('id', $id)->first();

            if (!$productImage) {
                return ResponseHelper::send(412, __('api.error_no_image_found'));
            }

            // Delete file from disk
            if (file_exists(public_path($productImage->image))) {
                unlink(public_path($productImage->image));
            }

            // Delete from DB
            ProductImage::where('product_id', $productImage->product_id)->where('id', $id)->delete();

            return ResponseHelper::send(200, __('api.success_image_deleted'));
        } catch (\Exception $e) {
            return ResponseHelper::send(500, __('api.error_something_went_wrong'));
        }
    }

    public function changeProductStatus(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'status'     => 'required|in:in_review,active,rejected',
        ]);

        $product = Product::where('id', $request->product_id)->first();

        $product->update([
            'product_status' => $request->status,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Product status updated successfully',
            'data'    => [
                'product_id'     => $product->id,
                'product_status' => $product->product_status,
            ]
        ]);
    }

    public function exploreInfo(Request $request)
    {
        $user = $request->user();
        $explore_info = InfoSetting::where("type", "explore")->latest()->get();

        return ResponseHelper::send(200, __('api.success'), $explore_info);
    }
}
