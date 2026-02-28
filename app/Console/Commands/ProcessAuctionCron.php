<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use App\Models\Bid;
use App\Models\AuctionWon;
use App\Models\AuctionWonProduct;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessAuctionCron extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auction:process';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process all running auctions and send notifications.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();

        // Fetch all auctions that are marked in auction and not ended yet, and already started
        $products = Product::where('in_auction', 1)
            ->where('auction_start_time', '<=', $now)
            ->where('product_status','active')
            ->where('auction_end', 0)
            ->get();

        foreach ($products as $product) {
            try {
                // -----------------------------
                // 1. Auction Started (one-time)
                // -----------------------------
                if (empty($product->auction_started_notified) || $product->auction_started_notified == 0) {
                    //$this->notifyAllUsers($product, 'Auction Started', "Auction for {$product->title} has started.");

                    $product->auction_started_notified = 1;
                    $product->save();

                     $data = [
                        'push_title' => "Auction started",
                        'push_message' => "Auction for {$product->title} has started.",
                        'push_type' => 3,
                        'object_id' => $product->id,
                        'from_user_id' => 1, // set if needed
                    ];

                    if($product->product_status=='active'){
                        send_push($product->user_id, $data, true);
                    }
                }

                // -----------------------------
                // 2. Auction End Check
                // -----------------------------
                if ($now->greaterThanOrEqualTo($product->auction_end_time)) {

                    // mark auction as ended
                    $product->auction_end = 1;
                    $product->save();

                    // get highest bid
                    $lastBid = Bid::where('product_id', $product->id)
                        ->orderBy('amount', 'DESC')
                        ->first();

                    // No bids -> notify bidders/watchers (if any) and continue
                    if (!$lastBid) {
                        $this->notifyAllUsers($product, 'Auction Ended', "Auction for {$product->title} has ended.");
                        continue;
                    }

                    // If AuctionWonProduct already exists for this product, skip (avoid duplicate processing)
                    $alreadyDeclared = AuctionWonProduct::where('product_id', $product->id)->exists();
                    if ($alreadyDeclared) {
                        // still notify winner/losers only if needed, but we skip creating duplicates
                        continue;
                    }

                    // determine winner
                    $winner = User::find($lastBid->user_id);
                    if (!$winner) {
                        // if winner user not found, just notify end and continue
                        Log::warning("Auction winner user not found for bid id: {$lastBid->id}, product_id: {$product->id}");
                        $this->notifyAllUsers($product, 'Auction Ended', "Auction for {$product->title} has ended.");
                        continue;
                    }

                    // -----------------------------
                    // 3. Create auction_wons + auction_won_products inside transaction
                    // -----------------------------
                    DB::beginTransaction();
                    try {
                        $auction = new AuctionWon();
                        $auction->user_id = $winner->id;
                        $auction->product_id = $product->id;
                        $auction->seller_id = $product->user_id;
                        $auction->status = 'Pending';
                        $auction->payment_method = 'COD';
                        $auction->save();

                        $auctionWonProduct = new AuctionWonProduct();
                        $auctionWonProduct->order_id = $auction->id;
                        $auctionWonProduct->seller_id = $product->user_id;
                        $auctionWonProduct->product_id = $product->id;
                        $auctionWonProduct->category_id = $product->category_id;
                        $auctionWonProduct->subcategory_id = $product->subcategory_id;
                        $auctionWonProduct->title = $product->title;
                        $auctionWonProduct->description = $product->description;
                        $auctionWonProduct->auction_start_time = $product->auction_start_time;
                        $auctionWonProduct->auction_end_time = $product->auction_end_time;
                        $auctionWonProduct->product_quantity = $product->quantity;
                        $auctionWonProduct->quantity = 1;
                        $auctionWonProduct->price = $product->price;
                        $auctionWonProduct->special_price = $product->special_price ?? null;
                        $auctionWonProduct->bid_start_price = $product->bid_start_price ?? null;
                        $auctionWonProduct->buy_it_now_price = $product->buy_it_now_price ?? null;
                        $auctionWonProduct->bid_won_price = $lastBid->amount;
                        $auctionWonProduct->save();

                        // ✅ Mark highest bid as winner
                        Bid::where('id', $lastBid->id)->update([
                            'is_won' => 1,
                            'is_current' => 1,
                            'auction_won_time' => Carbon::now(),
                        ]);

                        DB::commit();
                    } catch (\Exception $e) {
                        DB::rollBack();
                        Log::error("Failed to create auction_won records for product {$product->id}: " . $e->getMessage());
                        // continue to next product
                        continue;
                    }

                    // -----------------------------
                    // 4. Notifications (use your helper send_push)
                    // -----------------------------
                    // Winner
                    $this->sendNotification($winner->id, 'Auction Won', "Congratulations! You won the auction for {$product->title}.", 9, $product->id);

                    // Losers (all bidders except winner — unique)
                    $losers = Bid::where('product_id', $product->id)
                        ->where('user_id', '!=', $winner->id)
                        ->pluck('user_id')
                        ->unique();

                    foreach ($losers as $loserId) {
                        $this->sendNotification($loserId, 'Auction Lost', 'Sorry, better luck next time.', 10, $product->id);
                    }

                    // Seller notify
                    $this->sendNotification($product->user_id, 'Product Sold', "{$winner->name} won the auction for {$product->title}.", $product->id);
                }
            } catch (\Exception $e) {
                Log::error("Error processing product id {$product->id} in auction: " . $e->getMessage());
                // do not stop processing other products
                continue;
            }
        }

        return 0;
    }

    /**
     * Send push + DB notification using existing helper send_push()
     *
     * @param int $userId
     * @param string $title
     * @param string $message
     * @param int|null $objectId
     * @return void
     */
    private function sendNotification($userId, $title, $message, $push_type, $objectId = null)
    {
        if (!$userId) {
            return;
        }

        try {
            // push_type: you can change numeric codes to your own mapping
            $data = [
                'push_title' => $title,
                'push_message' => $message,
                'push_type' => $push_type, // default type for auction notifications; change as needed
                'object_id' => $objectId,
                'from_user_id' => 1, // set if needed
            ];

            // send_push($user_id = 0, $data = [], $notification_entry = false)
            if (function_exists('send_push')) {
                send_push($userId, $data, true);
            } else {
                // fallback: log to DB notifications table if helper missing
                \App\Models\Notification::create([
                    'user_id' => $userId,
                    'from_user_id' => $data['from_user_id'] ?? null,
                    'push_type' => $data['push_type'],
                    'title' => $data['push_title'],
                    'message' => $data['push_message'],
                    'object_id' => $objectId,
                    'extra' => null,
                ]);
            }
        } catch (\Exception $e) {
            Log::error("sendNotification failed for user {$userId}: " . $e->getMessage());
        }
    }

    /**
     * Notify all unique bidders of the product
     *
     * @param Product $product
     * @param string $title
     * @param string $message
     * @return void
     */
    private function notifyAllUsers(Product $product, $title, $message)
    {
        $userIds = Bid::where('product_id', $product->id)
            ->pluck('user_id')
            ->unique()
            ->filter() // remove nulls
            ->values();

        foreach ($userIds as $userId) {
            $this->sendNotification($userId, $title, $message, $product->id);
        }
    }
}
