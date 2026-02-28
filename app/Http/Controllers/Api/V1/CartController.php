<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\AuctionWon;
use App\Models\AuctionWonProduct;
use App\Models\Bid;
use App\Models\Cart;
use App\Models\CartProduct;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\Wallet;
use App\Services\ValidationService;
use Illuminate\Http\Request;

class CartController extends ResponseController
{
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    // Add to cart flow Completed
    public function addToCart(Request $request)
    {
        $this->directValidation([
            'product_id' => ['required'],
            'quantity' => ['required'],
        ]);

        $user = $request->user();
        $user_id = $user->id;
        $product_id = $request->product_id;

        // 1. Fetch product
        $product = Product::find($product_id);

        if (!$product) {
            return ResponseHelper::send(412, __('api.error_no_product_found'));
        }

        // 2. Check available quantity
        if ($request->quantity > $product->quantity) {
            return ResponseHelper::send(412, __('api.error_insufficient_quantity'), [
                'available_quantity' => $product->quantity
            ]);
        }

        // 3. Check if user already has a cart
        $cart = Cart::where('user_id', $user_id)->first();

        // // 4. Check if product already exists in cart_products for this cart
        // $cartProductData = CartProduct::where('cart_id', $cart->id)->get();

        if ($cart) {
            if($cart->seller_id != $product->user_id) {
                return ResponseHelper::send(412, __('api.error_different_seller'));
            }
        }

        if (!$cart) {
            // Create a new cart for user if not exists
            $cart = new Cart();
            $cart->user_id = $user_id;
            $cart->seller_id = $product->user_id;
            $cart->save();
        }

        // 5. Check if product already exists in cart_products for this cart
        $productExistsInCart = CartProduct::where('cart_id', $cart->id)
            ->where('product_id', $product_id)
            ->exists();

        if ($productExistsInCart) {
            return ResponseHelper::send(412, __('api.error_product_already_cart'));
        }

        // 6. Add product to cart_products
        $cartProduct = new CartProduct();
        $cartProduct->cart_id = $cart->id;
        $cartProduct->seller_id = $product->user_id;
        $cartProduct->product_id = $product->id;
        $cartProduct->category_id = $product->category_id;
        $cartProduct->subcategory_id = $product->subcategory_id;
        $cartProduct->product_type = $product->product_type;
        $cartProduct->title = $product->title;
        $cartProduct->description = $product->description;

        if ($product->in_auction == 0) {
            $cartProduct->price = $product->price;
            $cartProduct->special_price = $product->special_price;
        }

        if ($product->in_auction == 1) {
            $cartProduct->auction_start_time = $product->auction_start_time;
            $cartProduct->auction_end_time = $product->auction_end_time;
            $cartProduct->bid_start_price = $product->bid_start_price;
            $cartProduct->buy_it_now_price = $product->buy_it_now_price;
            $cartProduct->bid_won_price = $product->bid_won_price ?? 0; // take this from bids table
        }

        $cartProduct->product_quantity = $product->quantity;
        $cartProduct->quantity = $request->quantity;
        $cartProduct->in_auction = $product->in_auction;
        $cartProduct->save();

        return ResponseHelper::send(200, __('api.success_product_added_cart'));
    }

    // Delete from cart flow Completed
    public function removeFromCart(Request $request)
    {
        $this->directValidation([
            'cart_product_id' => ['required','exists:cart_products,id'],
        ]);

        $user = $request->user();
        $user_id = $user->id;
        $cart_product_id = $request->input('cart_product_id');

        $getCartProductData = CartProduct::where('id', $cart_product_id)->first();

        if (!$getCartProductData) {
            return ResponseHelper::send(412, __('api.error_something_went_wrong'));
        }

        $getCartProductData->delete();

        $checkCart = Cart::where('user_id', $user_id)->with(['cartProduct'])->first();

        if (empty($checkCart->cartProduct) || $checkCart->cartProduct->isEmpty()) {
            Cart::where('user_id', $user_id)->where('id', $checkCart->id)->delete();
        }

        return ResponseHelper::send(200, __('api.success_product_deleted_cart'));
    }

    // Cart data Completed
    public function cartData(Request $request)
    {
        $user = $request->user();
        $user_id = $user->id;

        $cart = Cart::with(['cartProduct.product.images'])
            ->where('user_id', $user_id)
            ->first();

        if (!$cart || $cart->cartProduct->isEmpty()) {
            return ResponseHelper::send(200, __('api.error_cart_empty'), [
                'cart_items' => [],
                'order_info' => [
                    'subtotal' => 0,
                    'discount' => 0,
                    'total' => 0,
                ],
            ]);
        }

        $subtotal = 0;
        $discount = 0;
        $cartData = [];

        foreach ($cart->cartProduct as $cartItem) {
            $product = $cartItem->product;

            if (!$product) {
                continue;
            }

            if ($product->in_auction == 1) {
                $price = $product->bid_start_price ?? 0;
                $special_price = $product->buy_it_now_price ?? 0;
            } else {
                $price = $product->price ?? 0;
                $special_price = $product->special_price ?? 0;
            }

            $offer_price = $special_price > 0 ? ($price - $special_price) : 0;
            $quantity = $cartItem->quantity;
            $in_auction = $product->in_auction;
            $seller_id = $cartItem->seller_id;

            $subtotal += $price * $quantity;
            $discount += $offer_price * $quantity;

            $cartData[] = [
                'id' => $cartItem->id,
                'seller_id' => $seller_id,
                'product_id' => $cartItem->product_id,
                'product_name' => $product->title,
                'image' => $product->images->first()->image ?? null,
                'size' => $cartItem->size ?? 'N/A',
                'color' => $cartItem->color ?? 'N/A',
                'price' => $price,
                'special_price' => $special_price,
                'in_auction' => $in_auction,
                'quantity' => $quantity,
            ];
        }

        $address = Address::where('user_id', $user_id)->where('primary_address', 1)->first();

        $deliveryAddress = $address ? [
            'name' => $user->first_name . ' ' . $user->last_name,
            'tag' => $address->preference ?? 'home',
            'address_line' => $address->street_address,
            'city' => $address->city,
            'country' => $address->country,
            'phone' => $address->country_code_primary . $address->primary_number,
        ] : null;

        $response = [
            'cart_id' => $cart->id,
            'cart_items' => $cartData,
            'delivery_address' => $deliveryAddress,
            'order_info' => [
                'subtotal' => round($subtotal, 2),
                'discount' => round($discount, 2),
                'total' => round($subtotal - $discount, 2),
            ],
        ];

        return ResponseHelper::send(200, __('api.success_cart_data'), $response);
    }

    // Update product quantity Completed
    public function updateQuantity(Request $request)
    {
        $this->directValidation([
            'cart_product_id' => ['required','exists:cart_products,id'],
            'action' => ['required','in:plus,minus'],
        ]);

        $cartItem = CartProduct::with('product')->find($request->cart_product_id);

        // Ensure the cart item belongs to the logged-in user
        if ($cartItem->cart->user_id !== auth()->id()) {
            return ResponseHelper::send(401, 'api.error_unauthorized_access');
        }

        $availableQty = $cartItem->product->quantity;

        if ($request->action === 'plus') {
            if ($cartItem->quantity >= $availableQty) {
                return ResponseHelper::send(412, 'api.error_cannot_increase_quantity');
            }
            $cartItem->quantity += 1;
        } elseif ($request->action === 'minus') {
            if ($cartItem->quantity <= 1) {
                return ResponseHelper::send(412, 'api.error_quantity_cannot_less_then_1');
            }
            $cartItem->quantity -= 1;
        }

        $cartItem->save();

        return ResponseHelper::send(200, 'api.success_cart_quantity_updated', [
            'cart_product_id' => $cartItem->id,
            'quantity' => $cartItem->quantity,
        ]);
    }

    // Checkout
    public function checkout(Request $request)
    {
        $user = $request->user();
        $user_id = $user->id;
        $auction_won_id = $request->auction_won_id;
        $payment_method = $request->input('payment_method');
        $product_id = $request->input('product_id');

        if (!$payment_method) {
            return ResponseHelper::send(412, 'api.error_payment_method_required');
        }

         // Fetch the user's primary address
        $address = Address::where('user_id', $user_id)->where('primary_address', 1)->whereNull('deleted_at')->first();

        if (empty($address)) {
            return ResponseHelper::send(412, __('api.error_add_select_address'));
        }

        // Buy it now flow
        if ($product_id) {

            // Fetch the product directly by product_id
            $product = Product::find($product_id);

            if (!$product) {
                return ResponseHelper::send(404, __('api.error_no_product_found'));
            }

            // Check if auction has ended before allowing Buy It Now
            if ($product->in_auction == 1 && $product->auction_end_time < now()) {
                return ResponseHelper::send(412, __('api.error_auction_has_ended'));
            }

            // Check if the product has already been purchased by any user
            $productHasBeenPurchased = OrderProduct::where('product_id', $product_id)->exists();

            // Check if the product has been won in auction
            $productHasBeenAuctioned = AuctionWonProduct::where('product_id', $product_id)->exists();

            if ($productHasBeenPurchased || $productHasBeenAuctioned) {
                return ResponseHelper::send(412, __('api.error_product_is_no_longer_available'));
            }

            $quantity = request()->input('quantity', 1);

            // if ($product->in_auction == 1) {
            //     // If the product is in auction, use the auction price (bid_now_price)
            //     $price = $product->buy_it_now_price ?? 0;
            //     $totalAmount = $price * $quantity;
            // } else {
            //     // If the product is not in auction, use the special price
            //     $special_price = $product->special_price ?? 0;
            //     $totalAmount = $special_price * $quantity;
            // }

            // // Calculate the sub-total amount (based on regular price or buy_it_now_price for auction products)
            // if ($product->in_auction == 1) {
            //     $subTotalAmount = $product->buy_it_now_price ?? 0 * $quantity;
            // } else {
            //     $subTotalAmount = $product->price ?? 0 * $quantity;
            // }

            // $discount = $subTotalAmount - $totalAmount;
            $totalAmount = $product->buy_it_now_price;
            $subTotalAmount = $product->buy_it_now_price;
            $discount = "0.00";

            // WALLET PAYMENT HANDLING
            if ($payment_method === 'wallet') {
                // Calculate wallet balance using helper
                $walletBalance = getWalletBalance($user_id);

                if ($walletBalance < $totalAmount) {
                    return ResponseHelper::send(412, __('api.error_insufficient_wallet'));
                }
            }

            // Create Order
            $order = new Order();
            $order->user_id = $user_id;
            $order->seller_id = $product->user_id; // Seller ID from the product table
            $order->address_id = $address->id;
            $order->country = $address->country;
            $order->city = $address->city;
            $order->full_name = $address->full_name;
            $order->country_code_primary = $address->country_code_primary;
            $order->primary_number = $address->primary_number;
            $order->country_code_secondary = $address->country_code_secondary;
            $order->secondary_number = $address->secondary_number;
            $order->street_address = $address->street_address;
            $order->pincode = $address->pincode;
            $order->preference = $address->preference;
            $order->order_number = 'ORD-' . strtoupper(uniqid());
            $order->total_amount = $totalAmount;
            $order->sub_total_amount = $subTotalAmount;
            $order->discount = $discount;
            $order->status = 'Pending';
            $order->payment_method = $payment_method;
            $order->is_buy_it_now = 1;
            $order->save();

            // Insert Order Product
            $orderProduct = new OrderProduct();
            $orderProduct->order_id = $order->id;
            $orderProduct->seller_id = $product->user_id;
            $orderProduct->product_id = $product->id;
            $orderProduct->category_id = $product->category_id;
            $orderProduct->subcategory_id = $product->subcategory_id;
            $orderProduct->title = $product->title;
            $orderProduct->description = $product->description;
            $orderProduct->auction_start_time = $product->auction_start_time;
            $orderProduct->auction_end_time = $product->auction_end_time;
            $orderProduct->product_quantity = $product->product_quantity;
            $orderProduct->quantity = $quantity;
            $orderProduct->price = $product->price;
            $orderProduct->special_price = $product->special_price;
            $orderProduct->bid_start_price = $product->bid_start_price;
            $orderProduct->buy_it_now_price = $product->buy_it_now_price;
            $orderProduct->product_type = $product->product_type;
            $orderProduct->in_auction = $product->in_auction;
            $orderProduct->bid_won_price = $product->bid_won_price;
            $orderProduct->is_buy_it_now = 1;
            $orderProduct->save();

            // After order is saved, handle wallet deduction
            if ($payment_method === 'wallet') {
                // Recalculate balance before saving the transaction
                $walletBalance = getWalletBalance($user_id);

                // Record the debit transaction
                $wallet = new Wallet();
                $wallet->user_id = $user_id;
                $wallet->order_id = $order->id;
                $wallet->amount = $totalAmount;
                $wallet->total_amount = $walletBalance - $totalAmount;
                $wallet->type = 0; // debit
                $wallet->status = 2; // completed
                $wallet->save();
            }

            // Update the auction_end column after payment is done
            if ($product->in_auction==1) {
                $product->auction_end = 1; // Mark auction as ended
                $product->save();
            }

            $userID = $user->id;
            $receiver_id = $user->id;
            $userName = $user->first_name . ' ' . $user->last_name;
            $userProfileImage = url($user->profile_image);
            $payload = '';
            $title = "Order Placed";
            $push_message = 'Your order ' . $order->order_number . ' has been placed successfully.';

            $payload = array(
                'user_id' => $userID,
                'from_user_id' => $receiver_id, // send name & image also
                'full_name' => $userName,
                'profile_image' => $userProfileImage,
                'push_type' => 5,
                'push_title' => $title,
                'push_message' => $push_message,
                'object_id' => 0,
            );

            send_push($userID, $payload, true);

            return ResponseHelper::send(200, __('api.success_order_placed_successfully'), [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'total_amount' => $order->total_amount,
            ]);
        }

        // Auction won flow
        if($auction_won_id) {
            // Fetch auction won data
            $auctionWonData = AuctionWon::with(['auctionWonProduct', 'auctionWonProduct.product'])
                ->where('user_id', $user_id)
                ->where('id',$auction_won_id)
                ->get();

            if ($auctionWonData->isEmpty()) {
                return ResponseHelper::send(412, __('api.error_no_auction_won'));
            }

            $subtotal = 0;
            $discount = 0;

            // Calculate total amount
            $totalAmount = $auctionWonData->sum(function ($auction) {
                return $auction->auctionWonProduct->sum(function ($auctionWonProduct) {
                    $product = $auctionWonProduct->product;
                    $quantity = $auctionWonProduct->quantity;

                    if ($product->in_auction == 1) {
                        $price = $auctionWonProduct->bid_won_price ?? 0;

                        return ($price * $quantity);
                    } else {
                        $special_price = $product->special_price ?? 0;

                        return ($special_price * $quantity);
                    }
                });
            });

            // Calculate sub-total amount
            $subTotalAmount = $auctionWonData->sum(function ($auction) {
                return $auction->auctionWonProduct->sum(function ($auctionWonProduct) {
                    $product = $auctionWonProduct->product;
                    $quantity = $auctionWonProduct->quantity;

                    if ($product->in_auction == 1) {
                        $price = $auctionWonProduct->buy_it_now_price ?? 0;

                        return ($price * $quantity);
                    } else {
                        $price = $product->price ?? 0;

                        return ($price * $quantity);
                    }
                });
            });

            $discount = $subTotalAmount - $totalAmount;

            // WALLET PAYMENT HANDLING
            if ($payment_method === 'wallet') {
                // Calculate wallet balance using helper
                $walletBalance = getWalletBalance($user_id);

                if ($walletBalance < $totalAmount) {
                    return ResponseHelper::send(412, __('api.error_insufficient_wallet'));
                }
            }

            // Create Order
            $order = new Order();
            $order->user_id = $user_id;
            $order->seller_id = $auctionWonData[0]->seller_id;
            $order->address_id = $address->id;
            $order->country = $address->country;
            $order->city = $address->city;
            $order->full_name = $address->full_name;
            $order->country_code_primary = $address->country_code_primary;
            $order->primary_number = $address->primary_number;
            $order->country_code_secondary = $address->country_code_secondary;
            $order->secondary_number = $address->secondary_number;
            $order->street_address = $address->street_address;
            $order->pincode = $address->pincode;
            $order->preference = $address->preference;
            $order->order_number = 'ORD-' . strtoupper(uniqid());
            $order->total_amount = $totalAmount;
            $order->sub_total_amount = $subTotalAmount;
            $order->discount = $discount;
            $order->status = 'Pending';
            $order->payment_method = $payment_method;
            $order->save();

            // Insert order products
            foreach ($auctionWonData as $item) {
                foreach ($item->auctionWonProduct as $key => $value) {
                    $orderProduct = new OrderProduct();
                    $orderProduct->order_id = $order->id;
                    $orderProduct->seller_id = $value->seller_id;
                    $orderProduct->product_id = $value->product_id;
                    $orderProduct->category_id = $value->category_id;
                    $orderProduct->subcategory_id = $value->subcategory_id;
                    $orderProduct->title = $value->title;
                    $orderProduct->description = $value->description;
                    $orderProduct->auction_start_time = $value->auction_start_time;
                    $orderProduct->auction_end_time = $value->auction_end_time;
                    $orderProduct->product_quantity = $value->product_quantity;
                    $orderProduct->quantity = $value->quantity;
                    $orderProduct->price = $value->price;
                    $orderProduct->special_price = $value->special_price;
                    $orderProduct->bid_start_price = $value->bid_start_price;
                    $orderProduct->buy_it_now_price = $value->buy_it_now_price;
                    $orderProduct->product_type = $value->product_type;
                    $orderProduct->in_auction = $value->in_auction;
                    $orderProduct->bid_won_price = $value->bid_won_price;
                    $orderProduct->save();

                    Bid::where('user_id', $user_id)
                        ->where('product_id', $value->product_id)
                        ->update([
                            'is_payment_done' => 1,
                        ]);
                }
            }

            // After order is saved, handle wallet deduction
            if ($payment_method === 'wallet') {
                // Recalculate balance before saving the transaction
                $walletBalance = getWalletBalance($user_id);

                // Record the debit transaction
                $wallet = new Wallet();
                $wallet->user_id = $user_id;
                $wallet->order_id = $order->id;
                $wallet->amount = $totalAmount;
                $wallet->total_amount = $walletBalance - $totalAmount;
                $wallet->type = 0; // debit
                $wallet->status = 2; // completed
                $wallet->save();
            }

            // Clear auction table
            AuctionWon::with(['auctionWonProduct'])->where('user_id', $user_id)->delete();

            $userID = $user->id;
            $receiver_id = $order->seller_id;
            $userName = $user->first_name . ' ' . $user->last_name;
            $userProfileImage = url($user->profile_image);
            $payload = '';
            $title = "Order Received";
            $push_message = 'You have received a order with order number ' . $order->order_number;

            $payload = array(
                'user_id' => $receiver_id,
                'from_user_id' => $userID, // send name & image also
                'full_name' => $userName,
                'profile_image' => $userProfileImage,
                'push_type' => 5,
                'push_title' => $title,
                'push_message' => $push_message,
                'object_id' => 0,
            );

            send_push($receiver_id, $payload, true);

            return ResponseHelper::send(200, __('api.success_order_placed_successfully'), [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'total_amount' => $order->total_amount,
            ]);
        }
        // Direct order
        else {
            if($payment_method == 'wallet') {
                return ResponseHelper::send(412, __('api.error_can_not_pay_wallet'));
            }

            // Fetch all cart table
            $cartData = Cart::with(['cartProduct', 'cartProduct.product'])
                ->where('user_id', $user_id)
                ->get();

            if ($cartData->isEmpty()) {
                return ResponseHelper::send(412, __('api.error_cart_empty'));
            }

            $subtotal = 0;
            $discount = 0;

            // Calculate total amount
            $totalAmount = $cartData->sum(function ($cart) {
                return $cart->cartProduct->sum(function ($cartProduct) {
                    $product = $cartProduct->product;
                    $quantity = $cartProduct->quantity;

                    if ($product->in_auction == 1) {
                        $price = $cartProduct->bid_now_price ?? 0;

                        return ($price * $quantity);
                    } else {
                        $special_price = $product->special_price ?? 0;

                        return ($special_price * $quantity);
                    }
                });
            });

            // Calculate sub-total amount
            $subTotalAmount = $cartData->sum(function ($cart) {
                return $cart->cartProduct->sum(function ($cartProduct) {
                    $product = $cartProduct->product;
                    $quantity = $cartProduct->quantity;

                    if ($product->in_auction == 1) {
                        $price = $cartProduct->buy_it_now_price ?? 0;

                        return ($price * $quantity);
                    } else {
                        $price = $product->price ?? 0;

                        return ($price * $quantity);
                    }
                });
            });

            $discount = $subTotalAmount - $totalAmount;

            // Create Order
            $order = new Order();
            $order->user_id = $user_id;
            $order->seller_id = $cartData[0]->seller_id;
            $order->address_id = $address->id;
            $order->country = $address->country;
            $order->city = $address->city;
            $order->full_name = $address->full_name;
            $order->country_code_primary = $address->country_code_primary;
            $order->primary_number = $address->primary_number;
            $order->country_code_secondary = $address->country_code_secondary;
            $order->secondary_number = $address->secondary_number;
            $order->street_address = $address->street_address;
            $order->pincode = $address->pincode;
            $order->preference = $address->preference;
            $order->order_number = 'ORD-' . strtoupper(uniqid());
            $order->total_amount = $totalAmount;
            $order->sub_total_amount = $subTotalAmount;
            $order->discount = $discount;
            $order->status = 'Pending';
            $order->payment_method = $payment_method;
            $order->save();

            // Insert order products
            foreach ($cartData as $item) {
                foreach ($item->cartProduct as $key => $value) {
                    $orderProduct = new OrderProduct();
                    $orderProduct->order_id = $order->id;
                    $orderProduct->seller_id = $value->seller_id;
                    $orderProduct->product_id = $value->product_id;
                    $orderProduct->category_id = $value->category_id;
                    $orderProduct->subcategory_id = $value->subcategory_id;
                    $orderProduct->title = $value->title;
                    $orderProduct->description = $value->description;
                    $orderProduct->auction_start_time = $value->auction_start_time;
                    $orderProduct->auction_end_time = $value->auction_end_time;
                    $orderProduct->product_quantity = $value->product_quantity;
                    $orderProduct->quantity = $value->quantity;
                    $orderProduct->price = $value->price;
                    $orderProduct->special_price = $value->special_price;
                    $orderProduct->bid_start_price = $value->bid_start_price;
                    $orderProduct->buy_it_now_price = $value->buy_it_now_price;
                    $orderProduct->product_type = $value->product_type;
                    $orderProduct->in_auction = $value->in_auction;
                    $orderProduct->bid_won_price = $value->bid_won_price;
                    $orderProduct->save();

                    $updatedQuantity = $value->product_quantity - $value->quantity;

                    $updateProduct = Product::find($value->product_id);
                    $updateProduct->quantity = $updatedQuantity;
                    $updateProduct->save();
                }
            }

            // Clear cart
            Cart::where('user_id', $user_id)->delete();

            $userID = $user->id;
            $receiver_id = $order->seller_id;
            $userName = $user->first_name . ' ' . $user->last_name;
            $userProfileImage = url($user->profile_image);
            $payload = '';
            $title = "Order Received";
            $push_message = 'You have received a order with order number ' . $order->order_number;

            $payload = array(
                'user_id' => $receiver_id,
                'from_user_id' => $userID, // send name & image also
                'full_name' => $userName,
                'profile_image' => $userProfileImage,
                'push_type' => 5,
                'push_title' => $title,
                'push_message' => $push_message,
                'object_id' => 0,
            );

            send_push($receiver_id, $payload, true);

            return ResponseHelper::send(200, __('api.success_order_placed_successfully'), [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'total_amount' => $order->total_amount,
            ]);
        }
    }
}
