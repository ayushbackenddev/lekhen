<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use App\Models\BiddingWalletRule;
use App\Models\Cart;
use App\Models\CartProduct;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Review;
use App\Models\OrderCancelReason;
use App\Models\OrderProduct;
use App\Models\User;
use App\Services\ValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class OrderController extends ResponseController
{
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    // My order list
    // public function myOrders(Request $request)
    // {
    //     $user = $request->user();
    //     $status = $request->status ? ucfirst($request->status) : 'Pending';
    //     $search = $request->search;
    //     $screen_name = $request->screen_name; // manage_order, my_order

    //     if($screen_name === 'manage_order') {
    //         $orders = Order::with(['orderProducts.productImages', 'orderProducts.productFields'])
    //             ->where('seller_id', $user->id)
    //             ->where('status', $status) // Pending, Confirm, Shipped, Completed, Cancelled
    //             ->when($search, function ($q) use ($search) {
    //                 $q->where('order_number', 'LIKE', "%{$search}%");
    //             })
    //             ->orderByDesc('id')
    //             ->get();
    //     } else {
    //         $orders = Order::with(['orderProducts.productImages', 'orderProducts.productFields'])
    //             ->where('user_id', $user->id)
    //             ->where('status', $status) // Pending, Confirm, Shipped, Completed, Cancelled
    //             ->when($search, function ($q) use ($search) {
    //                 $q->where('order_number', 'LIKE', "%{$search}%");
    //             })
    //             ->orderByDesc('id')
    //             ->get();
    //     }

    //     $data = $orders->map(function ($order) {
    //         $newSubTotalPrice = (($order->discount < 0 && $order->sub_total_amount < $order->total_amount) ? number_format($order->total_amount, 2, '.', '') : number_format($order->sub_total_amount, 2, '.', '')) ?? "0.00";
    //         $newDiscountPrice = ($order->discount < 0 ? "0.00" : number_format($order->discount, 2, '.', '')) ?? "0.00";
    //         $newTotalAmount = (($order->discount < 0 && $order->sub_total_amount > $order->total_amount) ? number_format($order->sub_total_amount, 2, '.', '') : number_format($order->total_amount, 2, '.', '')) ?? "0.00";

    //         return [
    //             'id' => $order->id,
    //             'order_number' => $order->order_number,
    //             'sub_total' => $newSubTotalPrice,
    //             'discount' => $newDiscountPrice,
    //             'total_amount' => $newTotalAmount,
    //             'status' => $order->status,
    //             'created_at' => $order->created_at->timezone(auth()->user()->timezone ?? 'Asia/Kolkata')->format('d M, Y h:i A'),
    //             'products' => $order->orderProducts->map(function ($product) {
    //                 return [
    //                     'product_id' => $product->product_id,
    //                     'title' => $product->title,
    //                     'quantity' => $product->quantity,
    //                     'special_price' => ($product->in_auction == 1) ? $product->bid_won_price : $product->special_price,
    //                     'in_auction' => $product->in_auction,
    //                     'image' => $product->productImages->first()->image ?? null,
    //                     'fields' => $product->productFields ? $product->productFields->map(function ($field) {
    //                         return [
    //                             'attribute' => $field->attribute,
    //                             'value' => $field->value,
    //                         ];
    //                     }) : [],
    //                 ];
    //             }),
    //         ];
    //     });

    //     return ResponseHelper::send(200, __('api.success_order_list'), $data);
    // }

    public function myOrders(Request $request)
    {
        $user = $request->user();
        $status = $request->status ? ucfirst($request->status) : 'Pending';
        $search = $request->search;
        $screen_name = $request->screen_name; // manage_order, my_order

        $query = Order::with(['orderProducts.productImages', 'orderProducts.productFields'])
            ->where('status', $status);

        if ($screen_name === 'manage_order') {
            $query->where('seller_id', $user->id);
        } else {
            $query->where('user_id', $user->id);
        }

        /* ---------------- ADVANCED SEARCH ---------------- */
        $query->when($search, function ($q) use ($search) {
            $q->where(function ($qq) use ($search) {

                // Order number
                $qq->where('order_number', 'LIKE', "%{$search}%")

                    // Buyer name
                    ->orWhere('full_name', 'LIKE', "%{$search}%")

                    // Buyer address fields
                    ->orWhere('street_address', 'LIKE', "%{$search}%")
                    ->orWhere('city', 'LIKE', "%{$search}%")
                    ->orWhere('country', 'LIKE', "%{$search}%")
                    ->orWhere('pincode', 'LIKE', "%{$search}%")

                    // Order total / subtotal
                    ->orWhere('total_amount', 'LIKE', "%{$search}%")
                    ->orWhere('sub_total_amount', 'LIKE', "%{$search}%")

                    // Date search
                    ->orWhereDate('created_at', $search)

                    // Product title / price
                    ->orWhereHas('orderProducts', function ($p) use ($search) {
                        $p->where('title', 'LIKE', "%{$search}%")
                        ->orWhere('price', 'LIKE', "%{$search}%")
                        ->orWhere('special_price', 'LIKE', "%{$search}%")
                        ->orWhere('bid_won_price', 'LIKE', "%{$search}%");
                    });
            });
        });

        $orders = $query->orderByDesc('id')->get();

        /* ---------------- RESPONSE ---------------- */
        $data = $orders->map(function ($order) {

            $newSubTotalPrice = (($order->discount < 0 && $order->sub_total_amount < $order->total_amount)
                ? number_format($order->total_amount, 2, '.', '')
                : number_format($order->sub_total_amount, 2, '.', '')) ?? "0.00";

            $newDiscountPrice = ($order->discount < 0
                ? "0.00"
                : number_format($order->discount, 2, '.', '')) ?? "0.00";

            $newTotalAmount = (($order->discount < 0 && $order->sub_total_amount > $order->total_amount)
                ? number_format($order->sub_total_amount, 2, '.', '')
                : number_format($order->total_amount, 2, '.', '')) ?? "0.00";

            return [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'sub_total' => $newSubTotalPrice,
                'discount' => $newDiscountPrice,
                'total_amount' => $newTotalAmount,
                'status' => $order->status,
                'created_at' => $order->created_at
                    ->timezone(auth()->user()->timezone ?? 'Asia/Kolkata')
                    ->format('d M, Y h:i A'),
                'products' => $order->orderProducts->map(function ($product) {
                    return [
                        'product_id' => $product->product_id,
                        'title' => $product->title,
                        'quantity' => $product->quantity,
                        'special_price' => ($product->in_auction == 1)
                            ? $product->bid_won_price
                            : $product->special_price,
                        'in_auction' => $product->in_auction,
                        'image' => $product->productImages->first()->image ?? null,
                        'fields' => $product->productFields
                            ? $product->productFields->map(function ($field) {
                                return [
                                    'attribute' => $field->attribute,
                                    'value' => $field->value,
                                ];
                            })
                            : [],
                    ];
                }),
            ];
        });

        return ResponseHelper::send(200, __('api.success_order_list'), $data);
    }

    // Order detail
    public function orderDetail(Request $request)
    {
        $this->directValidation([
            'order_id' => ['required'],
        ]);

        $user = $request->user();
        $order_id = $request->order_id;
        $screen_name = $request->screen_name;

        if($screen_name === 'manage_order') {
            $order = Order::with(['orderProducts.productImages', 'orderProducts.productFields'])
                ->where('seller_id', $user->id)
                ->findOrFail($order_id);
        } else {
            $order = Order::with(['orderProducts.productImages', 'orderProducts.productFields','orderOtp'])
                ->where('user_id', $user->id)
                ->findOrFail($order_id);
        }

        $seller = User::select('id','first_name','last_name','profile_image')
            ->where('id', $order->seller_id)
            ->first();

        $sellerAvgRating = Review::where('review_to', $order->seller_id)
            ->whereNull('deleted_at')
            ->avg('rating');

        $sellerAvgRating = number_format($sellerAvgRating ?? 0, 2, '.', '');

        $sellerDetails = [
            'id'             => $seller->id ?? '',
            'first_name'     => $seller->first_name ?? '',
            'last_name'      => $seller->last_name ?? '',
            'profile_image'  => $seller->profile_image ?? '',
            'average_rating' => $sellerAvgRating,
        ];

        // user details
        $user = User::select('id','first_name','last_name','profile_image')
            ->where('id', $order->user_id)
            ->first();

        $userAvgRating = Review::where('review_to', $order->user_id)
            ->whereNull('deleted_at')
            ->avg('rating');

        $userAvgRating = number_format($userAvgRating ?? 0, 2, '.', '');

        $userDetails = [
            'id'             => $user->id ?? '',
            'first_name'     => $user->first_name ?? '',
            'last_name'      => $user->last_name ?? '',
            'profile_image'  => $user->profile_image ?? '',
            'average_rating' => $userAvgRating,
        ];

        /* ---------------- PRICE CALCULATIONS ---------------- */
        $newSubTotalPrice = (($order->discount < 0 && $order->sub_total_amount < $order->total_amount) ? number_format($order->total_amount, 2, '.', '') : number_format($order->sub_total_amount, 2, '.', '')) ?? "0.00";
        $newDiscountPrice = ($order->discount < 0 ? "0.00" : number_format($order->discount, 2, '.', '')) ?? "0.00";
        $newTotalAmount = (($order->discount < 0 && $order->sub_total_amount > $order->total_amount) ? number_format($order->sub_total_amount, 2, '.', '') : number_format($order->total_amount, 2, '.', '')) ?? "0.00";

        /* ---------------- BUILD ADDRESS FROM ORDERS TABLE ---------------- */
        $deliveryAddress = [
            'id'                     => $order->address_id,
            'user_id'                => $order->user_id,
            'country'                => $order->country,
            'city'                   => $order->city,
            'full_name'              => $order->full_name,
            'country_code_primary'   => $order->country_code_primary,
            'primary_number'         => $order->primary_number,
            'country_code_secondary' => $order->country_code_secondary,
            'secondary_number'       => $order->secondary_number,
            'street_address'         => $order->street_address,
            'pincode'                => $order->pincode,
            'preference'             => $order->preference,
            'primary_address'        => 1
        ];

        /* ---------------- RESPONSE ---------------- */
        $data = [
            'order_id'        => $order->order_number,
            'seller_id'       => $order->seller_id,
            'seller_details'  => $sellerDetails,
            'user_details'    => $userDetails,
            'ordered_at'      => $order->created_at
                ->timezone(auth()->user()->timezone ?? 'Asia/Kolkata')
                ->format('d M, Y h:i A'),
            'status'          => $order->status,
            'payment_method'  => $order->payment_method,
            'delivery_address'=> $deliveryAddress,
            'items'           => $order->orderProducts->map(function ($p) {

                $review = Review::where('product_id', $p->product_id)
                    ->where('user_id', Auth::id())
                    ->first();

                return [
                    'product_id'     => $p->product_id,
                    'title'          => $p->title,
                    'quantity'       => $p->quantity,
                    'special_price'  => ($p->in_auction == 1)
                                        ? $p->bid_won_price
                                        : $p->special_price,
                    'in_auction'     => $p->in_auction,
                    'image'          => $p->productImages->first()->image ?? null,
                    'fields'         => $p->productFields
                        ? $p->productFields->map(function ($field) {
                            return [
                                'attribute' => $field->attribute,
                                'value'     => $field->value,
                            ];
                        })
                        : [],
                    'review_rating'  => $review,
                ];
            }),
            'cancel_reason' => $order->reason ?? '',
            'sub_total'     => $newSubTotalPrice,
            'discount'      => $newDiscountPrice,
            'total'         => $newTotalAmount,
            'otp'           => $order->orderOtp->otp ?? '',
        ];

        return ResponseHelper::send(200, __('api.success_order_detail'), $data);
    }

    // Cancel order
    // public function cancelOrder(Request $request)
    // {
    //     $this->directValidation([
    //         'order_id' => ['required','exists:orders,id'],
    //         'reason' => ['required','string','max:255'],
    //         'comment' => ['nullable','string']
    //     ]);

    //     $user = $request->user();
    //     $order_id = $request->order_id;

    //     $order = Order::where('id', $order_id)
    //         ->where('user_id', $user->id)
    //         ->first();

    //     // $order = Order::where('user_id', $user->id)
    //     //     ->whereIn('status', ['Pending', 'Confirm']) // only cancellable orders
    //     //     ->where('id', $order_id)
    //     //     ->first();

    //     /* ---------------- BUY IT NOW CHECK (TOP PRIORITY) ---------------- */
    //     if (!$order || $order->is_buy_it_now == 1) {
    //         return ResponseHelper::send(
    //             412,
    //             __('api.error_buy_it_now_order_cannot_be_cancelled')
    //         );
    //     }

    //     /* ---------------- STATUS CHECK ---------------- */
    //     if (!in_array($order->status, ['Pending', 'Confirm'])) {
    //         return ResponseHelper::send(
    //             412,
    //             __('api.error_order_cannot_be_cancelled')
    //         );
    //     }

    //     // if (!$order) {
    //     //     return ResponseHelper::send(
    //     //         412,
    //     //         __('api.error_order_cannot_be_cancelled') // or custom message
    //     //     );
    //     // }

    //     $order->status = 'Cancelled';
    //     $order->reason = $request->reason;
    //     $order->comment = $request->comment;
    //     $order->save();

    //     $userID = $user->id;
    //     $receiver_id = $user->id;
    //     $userName = $user->first_name . ' ' . $user->last_name;
    //     $userProfileImage = url($user->profile_image);
    //     $payload = '';
    //     $title = 'Your order ' . $order->order_number . ' has been cancelled.';
    //     $push_message = "Order Cancelled";

    //     if($user->id == $order->user_id){
    //         $userID = $order->seller_id;
    //         $receiver_id = $order->user_id;
    //     }
    //     else{
    //         $userID = $order->user_id;
    //         $receiver_id = $order->seller_id;
    //     }

    //     $payload = array(
    //         'user_id' => $userID,
    //         'from_user_id' => $receiver_id, // send name & image also
    //         'full_name' => $userName,
    //         'profile_image' => $userProfileImage,
    //         'push_type' => 7,
    //         'push_title' => $title,
    //         'push_message' => $push_message,
    //         'object_id' => 0,
    //     );

    //     send_push($userID, $payload, true);

    //     return ResponseHelper::send(200, __('api.success_order_cancel'));
    // }

    public function cancelOrder(Request $request)
    {
        $this->directValidation([
            'order_id' => ['required', 'exists:orders,id'],
            'reason'   => ['required', 'string', 'max:255'],
            'comment'  => ['nullable', 'string'],
        ]);

        $user = $request->user();

        DB::beginTransaction();

        try {

            $order = Order::where('id', $request->order_id)
                ->where('user_id', $user->id)
                ->first();

            /* ---------- BUY IT NOW CHECK ---------- */
            if (!$order || $order->buy_it_now == 1) {
                return ResponseHelper::send(
                    412,
                    __('api.error_buy_it_now_order_cannot_be_cancelled')
                );
            }

            /* ---------- STATUS CHECK ---------- */
            if (!in_array($order->status, ['Pending', 'Confirm'])) {
                return ResponseHelper::send(
                    412,
                    __('api.error_order_cannot_be_cancelled')
                );
            }

            /* ---------- UPDATE ORDER ---------- */
            $order->status  = 'Cancelled';
            $order->reason  = $request->reason;
            $order->comment = $request->comment;
            $order->save();

            /* ---------- RESTORE PRODUCT STOCK ---------- */
            $orderProducts = OrderProduct::where('order_id', $order->id)->get();

            foreach ($orderProducts as $item) {
                Product::where('id', $item->product_id)
                    ->increment('quantity', $item->quantity);
            }

            /* ---------- PUSH NOTIFICATION ---------- */
            $userID = $user->id;
            $receiver_id = $user->id;

            if ($user->id == $order->user_id) {
                $userID = $order->seller_id;
                $receiver_id = $order->user_id;
            } else {
                $userID = $order->user_id;
                $receiver_id = $order->seller_id;
            }

            $payload = [
                'user_id'        => $userID,
                'from_user_id'   => $receiver_id,
                'full_name'      => $user->first_name . ' ' . $user->last_name,
                'profile_image'  => url($user->profile_image),
                'push_type'      => 7,
                'push_title'   => 'Order Cancelled',
                'push_message'     => 'Your order ' . $order->order_number . ' has been cancelled.',
                'object_id'      => 0,
            ];

            send_push($userID, $payload, true);

            DB::commit();

            return ResponseHelper::send(200, __('api.success_order_cancel'));

        } catch (\Exception $e) {
            DB::rollBack();
            return ResponseHelper::send(500, $e->getMessage());
        }
    }

    // Change order status
    public function changeOrderStatus(Request $request)
    {
        $this->directValidation([
            'order_id' => ['required', 'exists:orders,id'],
            'status'   => ['required'],
        ]);

        $user = $request->user();
        $order = Order::findOrFail($request->order_id);

        //darpan code start  for if product is in auction than status can not be changed
        $firstOrderProduct=OrderProduct::where('order_id', $order->id)->first();
        if($firstOrderProduct->in_auction == 1){
            return ResponseHelper::send(412, 'You cannot cancel an order for an auction product');
        }
        //darpan code end
        // Normalize status
        $newStatus     = strtolower(trim($request->status));
        $currentStatus = strtolower(trim($order->status));

        // Allowed transitions only
        $allowedTransitions = [
            'pending' => ['confirm', 'cancelled'],
            'confirm' => ['shipped', 'cancelled'],
            'shipped' => ['completed'],
            'completed' => [],       // final
            'cancelled' => [],       // final
        ];

        // Invalid transition
        if (
            !isset($allowedTransitions[$currentStatus]) ||
            !in_array($newStatus, $allowedTransitions[$currentStatus])
        ) {
            return ResponseHelper::send(
                412,
                'You cannot change order status from ' .
                ucfirst($currentStatus) . ' to ' . ucfirst($newStatus)
            );
        }

        DB::transaction(function () use ($order, $newStatus, $currentStatus) {

            /* ---------- RESTORE PRODUCT STOCK ---------- */
            if ($newStatus === 'cancelled' && $currentStatus !== 'cancelled') {

                $orderProducts = OrderProduct::where('order_id', $order->id)->get();

                foreach ($orderProducts as $item) {
                    Product::where('id', $item->product_id)
                        ->increment('quantity', $item->quantity);
                }
            }

            // UPDATE STATUS
            $order->status = $newStatus;
            $order->save();
        });

        // PUSH NOTIFICATION
        $userName = $user->first_name . ' ' . $user->last_name;
        $userProfileImage = url($user->profile_image);

        if ($user->id == $order->user_id) {
            $notifyUserId = $order->seller_id;
            $fromUserId   = $order->user_id;
        } else {
            $notifyUserId = $order->user_id;
            $fromUserId   = $order->seller_id;
        }

        $payload = [
            'user_id'       => $notifyUserId,
            'from_user_id'  => $fromUserId,
            'full_name'     => $userName,
            'profile_image' => $userProfileImage,
            'push_type'     => 6,
            'push_title'    => 'Order Status Updated',
            'push_message'  => 'Order ' . $order->order_number . ' is now ' . ucfirst($newStatus),
            'object_id'     => $order->id,
        ];

        send_push($notifyUserId, $payload, true);

        return ResponseHelper::send(
            200,
            __('api.success_order_status_updated')
        );
    }

    // Repeat Order
    public function repeatOrder(Request $request)
    {
        $this->directValidation([
            'order_id' => ['required'],
        ]);

        $user = $request->user();
        $user_id = $user->id;
        $order_id = $request->order_id;

        // Check if user already has a cart (must be empty to repeat an order)
        $existingCart = Cart::where('user_id', $user_id)->first();
        if (!empty($existingCart)) {
            return ResponseHelper::send(412, __('api.error_cart_not_empty'));
        }

        // Fetch the order and its products
        $order = Order::where('user_id', $user_id)
            ->where('id', $order_id)
            ->with(['orderProducts'])
            ->first();

        if (empty($order)) {
            return ResponseHelper::send(404, __('api.error_order_not_found'));
        }

        // 1. Validate availability of all products in the order
        $unavailableProducts = [];

        foreach ($order->orderProducts as $orderProduct) {
            $product = Product::find($orderProduct->product_id);

            if (!$product || $product->quantity < $orderProduct->quantity) {
                $unavailableProducts[] = [
                    'product_id' => $orderProduct->product_id,
                    'requested_quantity' => $orderProduct->quantity,
                    'available_quantity' => $product->quantity ?? 0,
                ];
            }
        }

        // If any product is unavailable, return an error
        if (!empty($unavailableProducts)) {
            return ResponseHelper::send(412, __('api.error_product_unavailable'), [
                'unavailable_products' => $unavailableProducts
            ]);
        }

        // 2. All products are available — create a new cart
        $cart = new Cart();
        $cart->user_id = $user_id;
        $cart->seller_id = $order->seller_id;
        $cart->save();

        // 3. Add all products to the cart
        foreach ($order->orderProducts as $orderProduct) {
            $product = Product::find($orderProduct->product_id);

            $cartProduct = new CartProduct();
            $cartProduct->cart_id = $cart->id;
            $cartProduct->seller_id = $order->seller_id;
            $cartProduct->product_id = $product->id;
            $cartProduct->category_id = $product->category_id;
            $cartProduct->subcategory_id = $product->subcategory_id;
            $cartProduct->product_type = $product->product_type;
            $cartProduct->title = $product->title;
            $cartProduct->description = $product->description;
            $cartProduct->product_quantity = $product->quantity;
            $cartProduct->quantity = $orderProduct->quantity; // from previous order
            $cartProduct->in_auction = $product->in_auction;

            if ($product->in_auction == 0) {
                $cartProduct->price = $product->price;
                $cartProduct->special_price = $product->special_price;
            } else {
                $cartProduct->auction_start_time = $product->auction_start_time;
                $cartProduct->auction_end_time = $product->auction_end_time;
                $cartProduct->bid_start_price = $product->bid_start_price;
                $cartProduct->buy_it_now_price = $product->buy_it_now_price;
                $cartProduct->bid_won_price = $product->bid_won_price ?? 0; // Optional: fetch from bids table
            }

            $cartProduct->save();
        }

        return ResponseHelper::send(200, __('api.success_order_repeated'));
    }

    // generate & download pdf
    public function downloadInvoice($orderId)
    {
        $order = Order::with(['orderProducts', 'user', 'sellerName'])->findOrFail($orderId);

        $product = $order->orderProducts->first();
        $bidPercent = BiddingWalletRule::where('is_active',1)->first();
        $depositPercent = $bidPercent ? $bidPercent->min_wallet_percent : 0;

        // if ($product->in_auction == 1) {
        //     $finalPrice = ($product->buy_it_now_price ?? $product->bid_start_price) * $product->quantity;
        //     $depositAmount = ($finalPrice * $depositPercent) / 100;
        // } else {
        //     $finalPrice = $product->special_price * $product->quantity;
        //     $depositAmount = ($finalPrice * $depositPercent) / 100;
        // }

        // // $totalAmount = $finalPrice - $depositAmount;
        // $totalAmount = $order->total_amount;

        if($product->in_auction == 1 && $orderId)
        {
            if($product->buy_it_now_price < $order->orderProducts[0]->bid_won_price)
            {
                $finalPrice = $order->orderProducts[0]->bid_won_price;
                // $depositAmount = ($finalPrice * $depositPercent) / 100;
                $bid_won_price = $finalPrice;
                $discount = "0.00";
            }
            else
            {
                $finalPrice = $product->buy_it_now_price;
                // $depositAmount = ($finalPrice * $depositPercent) / 100;
                $bid_won_price = $finalPrice;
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

        $data = [
            'total_amount'   => number_format($bid_won_price, 2, '.', ''),
            'order_no'       => $order->order_number,
            'date'           => $order->created_at->format('d M Y, H:i'),
            'payment_method' => $order->payment_method,
            'sender_name'    => $order->sellerName->first_name.' '.$order->sellerName->last_name,
        ];

        $pdf = Pdf::loadView('pdf.invoice', $data);

        return $pdf->download('invoice_'.$order->order_number.'.pdf');
    }

    // Invoice after payment
    public function invoiceAfterPayment(Request $request)
    {
        $this->directValidation([
            'order_id' => ['required','exists:orders,id'],
        ]);

        $user = $request->user();
        $orderId = $request->order_id;

        $order = Order::with(['orderProducts', 'user', 'sellerName'])
            ->where('id', $orderId)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $product = $order->orderProducts->first();
        $product_images = ProductImage::where('product_id',$product->product_id)->first();

        // Example auction deposit = 10%
        $bidPercent = BiddingWalletRule::where('is_active',1)->first();
        $depositPercent = $bidPercent ? $bidPercent->min_wallet_percent : 0;

        // if($product->in_auction == 1)
        // {
        //     $finalPrice = ($product->buy_it_now_price ?? $product->bid_start_price) * $product->quantity;
        //     $depositAmount = ($finalPrice * $depositPercent) / 100;
        // }
        // else
        // {
        //     $finalPrice = $product->special_price * $product->quantity;
        //     $depositAmount = ($finalPrice * $depositPercent) / 100;
        // }

        // // $totalAmount = $finalPrice - $depositAmount;
        // $totalAmount = $order->total_amount;

        if($product->in_auction == 1 && $orderId)
        {
            if($product->buy_it_now_price < $order->orderProducts[0]->bid_won_price)
            {
                $finalPrice = $order->orderProducts[0]->bid_won_price;
                // $depositAmount = ($finalPrice * $depositPercent) / 100;
                $bid_won_price = $finalPrice;
                $discount = "0.00";
            }
            else
            {
                $finalPrice = $product->buy_it_now_price;
                // $depositAmount = ($finalPrice * $depositPercent) / 100;
                $bid_won_price = is_null($order->orderProducts[0]->bid_won_price) ? $finalPrice : $order->orderProducts[0]->bid_won_price;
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

        $data = [
            'total_amount' => number_format($bid_won_price, 2, '.', ''),
            'order_no' => '#'.$order->order_number,
            'date' => $order->created_at->format('d M Y, H:i'), //->timezone('Asia/Kolkata')
            'payment_method' => $order->payment_method,
            'auction_item' => $product ? $product->title : '',
            'image' => $product_images ? $product_images->image : '',
            'sender_name' => $order->sellerName->first_name. ' ' . $order->sellerName->last_name,
            'invoice_url'        => url('api/V1/invoice/pdf/'.$order->id),
            // 'description' => [
            //     'final_price' => $finalPrice,
            //     'deposit_amount' => $depositAmount,
            //     'total_amount' => $totalAmount,
            // ],
        ];

        return ResponseHelper::send(200, __('api.success_invoice_fetch_successfully'), $data);
    }

    public function orderCancelReasonList()
    {
        $orderCancelReasonList = OrderCancelReason::whereNull('deleted_at')->get();
        return ResponseHelper::send(200, __('api.success_list_get_successfully'), $orderCancelReasonList);
    }
}
