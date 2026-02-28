<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use App\Models\AuctionWonProduct;
use App\Models\Bid;
use App\Models\BiddingWalletRule;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\Wallet;
use App\Services\ValidationService;
use Illuminate\Http\Request;

class BidController extends ResponseController
{
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    // Place or Update Bid -> (Done)
    public function placeOrUpdateBid(Request $request)
    {
        // Validate request input
        $this->directValidation([
            'product_id' => ['required', 'exists:products,id'],
            'amount' => ['required', 'min:1']
        ]);

        $user = $request->user();
        $product_id = $request->product_id;
        $amount = $request->amount;

        // Fetch product details
        $product = Product::findOrFail($product_id);
        $bidPercent = BiddingWalletRule::where('is_active',1)->first();
        $percent = $bidPercent ? $bidPercent->min_wallet_percent : 0;

        // Own product bidding check
        if ($product->in_auction == 0) {
            return ResponseHelper::send(412, __('api.error_product_not_in_auction'));
        }

        // Own product bidding check
        if ($product->user_id == $user->id) {
            return ResponseHelper::send(412, __('api.error_bid_own_product'));
        }

        // Check if the product has already been won in auction
        $productWon = AuctionWonProduct::where('product_id', $product_id)
            ->exists();

        // Check if the product has already been purchased (exists in order_products)
        $productPurchased = OrderProduct::where('product_id', $product_id)
            ->exists();

        if ($productWon || $productPurchased) {
            return ResponseHelper::send(412, __('api.error_product_is_no_longer_available'));
        }

        // Minimum bid price check
        if ($amount < $product->bid_start_price) {
            $bidStartPriceMsg = 'Bid start price is: ' . $product->bid_start_price;
            return ResponseHelper::send(412, __('api.error_min_bid_price') . ' ' . $bidStartPriceMsg);
        }

        // Get the highest bid for this product
        $highestBid = Bid::where('product_id', $product_id)
            ->orderBy('amount', 'desc')
            ->first();

         // Check if the new bid is higher than the highest bid
        if ($highestBid && $amount <= $highestBid->amount) {
            return ResponseHelper::send(412, __('api.error_bid_amount_too_low') . ' ' . __('api.error_current_highest_bid') . ': ' . $highestBid->amount);
        }

        // Check if the user already placed a bid
        $existingBid = Bid::where('user_id', $user->id)
            ->where('product_id', $product_id)
            ->first();

        // Wallet balance check
        $wallet = Wallet::where('user_id', $user->id)->latest()->first();
        if (!$wallet) {
            return ResponseHelper::send(412, __('api.error_insufficient_wallet'));
        }

        // Wallet balance check (10% of bid amount)
        $requiredBalance = ($amount * $percent)/100; // 10% or other
        $walletBalance = $wallet->total_amount;
        $requiredBalanceMsg = 'Required minimum balance is: ' . $requiredBalance . ' in your wallet for this bid.';

        if ($walletBalance < $requiredBalance) {
            return ResponseHelper::send(412, __('api.error_insufficient_wallet') . ' ' . $requiredBalanceMsg);
        }

        if ($existingBid) {
            // Update the existing bid
            $existingBid->amount = $amount;
            $existingBid->save();

            return ResponseHelper::send(200, __('api.success_bid_updated'));
        } else {

            // Place a new bid
            $bid = new Bid();
            $bid->user_id = $user->id;
            $bid->product_id = $product_id;
            $bid->amount = $amount;
            $bid->save();

            return ResponseHelper::send(200, __('api.success_bid_placed_successfully', [
                'bid' => $bid
            ]));
        }
    }
}
