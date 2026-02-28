<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Api\V1\AuctionProductController;
use App\Http\Controllers\Controller;
use App\Models\
{
    Product,
    Review
};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;

class ProductController extends Controller
{
    // Selling Products
    public function sellingProducts()
    {
        if (request()->ajax()) {
            $sellingProducts = Product::with([
                'category:id,category_name',
                'subcategory:id,subcategory_name',
                'user:id,first_name,last_name,nickname,user_type'
            ])->where('in_auction', 0)->orderBy('created_at','desc');
            return DataTables::of($sellingProducts)
                ->addIndexColumn()
                ->addColumn('seller_name', function ($row) {
                    return $row->user ? $row->user->first_name . ' ' . $row->user->last_name : '-';
                })

                // 📅 Date
                ->addColumn('date', function ($row) {
                    return $row->created_at
                        ? $row->created_at->format('d/m/Y')
                        : '-';
                })

                ->addColumn('user_plan', function ($row) {
                    if($row->user->user_type==2)
                    {
                        $user_plan = "Community";
                    } else if($row->user->user_type==3) {
                        $user_plan = "Business";
                    } else {
                        $user_plan = "Free";
                    }

                    return $user_plan;
                })

                ->addColumn('category_name', function ($row) {
                    return $row->category->category_name ?? '-';
                })

                ->addColumn('subcategory_name', function ($row) {
                    return $row->subcategory->subcategory_name ?? '-';
                })

                ->addColumn('product_condition', function ($row) {
                    if ($row->product_type == 1) {
                        return '<span class="badge bg-success">New</span>';
                    }

                    if ($row->product_type == 0) {
                        return '<span class="badge bg-secondary">Old</span>';
                    }
                })

                ->addColumn('status', function ($row) {
                    switch ($row->product_status) {
                        case 'active':
                            return '<span class="badge bg-success">Active</span>';

                        case 'paused':
                            return '<span class="badge bg-warning text-dark">Paused</span>';

                        case 'cancelled':
                            return '<span class="badge bg-danger">Cancelled</span>';

                        case 'removed':
                            return '<span class="badge bg-dark">Removed</span>';

                        default:
                            return '-';
                    }
                })

                ->addColumn('view', function ($row) {
                    return '
                        <a href="'.route('admin.product.product-details', $row->id).'"
                        class="btn btn-sm btn-outline-primary">
                            <i class="mdi mdi-eye"></i>
                        </a>
                    ';
                })

                ->addColumn('action', function($row) {
                    $params = [
                        'id' => $row->id,
                        'url' => [
                            'view' => route('admin.product.product-details', $row->id),
                        ]
                    ];

                    // Generate action buttons using the helper function
                    return generate_actions_buttons($params, 'users');
                })
                ->rawColumns(['product_condition', 'status', 'view', 'action'])
                ->make(true);
        }

        return view('admin.products.selling_products', [
            'title' => "Selling Products",
            'breadcrumbs' => [
                'Selling Products' => route('admin.product.selling-products'),
            ]
        ]);
    }

    // Auction Products
    // public function auctionProducts()
    // {
    //     if (request()->ajax()) {
    //         $auctionProducts = Product::with([
    //             'category:id,category_name',
    //             'subcategory:id,subcategory_name',
    //             'user:id,first_name,last_name'
    //         ])->where(['in_auction' => 1])->get();
    //         return DataTables::of($auctionProducts)
    //             ->addIndexColumn()
    //             ->addColumn('seller_name', function ($row) {
    //                 return $row->user ? $row->user->first_name . ' ' . $row->user->last_name : '-';
    //             })

    //             ->addColumn('user_plan', function ($row) {
    //                 if($row->user->user_type==2)
    //                 {
    //                     $user_plan = "Community";
    //                 } else if($row->user->user_type==3) {
    //                     $user_plan = "Business";
    //                 } else {
    //                     $user_plan = "Free";
    //                 }

    //                 return $user_plan;
    //             })

    //             ->addColumn('category_name', function ($row) {
    //                 return $row->category->category_name ?? '-';
    //             })

    //             ->addColumn('subcategory_name', function ($row) {
    //                 return $row->subcategory->subcategory_name ?? '-';
    //             })

    //             ->addColumn('status', function ($row) {
    //                 switch ($row->product_status) {
    //                     case 'active':
    //                         return '<span class="badge bg-success">Active</span>';

    //                     case 'in_review':
    //                         return '<span class="badge bg-warning text-dark">In-review</span>';

    //                     case 'cancelled':
    //                         return '<span class="badge bg-danger">Rejected</span>';

    //                     default:
    //                         return '-';
    //                 }
    //             })

    //             ->addColumn('view', function ($row) {
    //                 return '
    //                     <a href="'.route('admin.product.product-details', $row->id).'"
    //                     class="btn btn-sm btn-outline-primary">
    //                         <i class="mdi mdi-eye"></i>
    //                     </a>
    //                 ';
    //             })

    //             // ->editColumn('auction_end_time', function ($row) {
    //             //     return \Carbon\Carbon::parse($row->auction_end_time)
    //             //         ->format('d M Y h:i a');
    //             // })

    //             ->addColumn('action', function($row) {
    //                 $params = [
    //                     'id' => $row->id,
    //                     'url' => [
    //                         'view' => route('admin.product.product-details', $row->id),
    //                     ]
    //                 ];

    //                 // Generate action buttons using the helper function
    //                 return generate_actions_buttons($params, 'users');
    //             })

    //             // ->addColumn('action', function ($row) {
    //             //     // ✅ Approved
    //             //     if ($row->product_status === 'active') {
    //             //         return '<span class="badge bg-success">Approved</span>';
    //             //     }

    //             //     // ❌ Rejected
    //             //     if ($row->product_status === 'rejected') {
    //             //         return '<span class="badge bg-danger">Rejected</span>';
    //             //     }

    //             //     if($row->product_status === 'in_review') {
    //             //         return '
    //             //             <button class="btn btn-sm btn-success approve-btn"
    //             //                 data-id="'.$row->id.'">
    //             //                 Approve
    //             //             </button>

    //             //             <button class="btn btn-sm btn-danger reject-btn"
    //             //                 data-id="'.$row->id.'">
    //             //                 Reject
    //             //             </button>
    //             //         ';
    //             //     }
    //             // })
    //             ->rawColumns(['status', 'view', 'action'])
    //             ->make(true);
    //     }

    //     return view('admin.products.auction_products', [
    //         'title' => "Auction Products",
    //         'breadcrumbs' => [
    //             'Auction Products' => route('admin.product.auction-products'),
    //         ]
    //     ]);
    // }

    public function auctionProducts()
    {
        if (request()->ajax()) {

            $auctionProducts = Product::with([
                'category:id,category_name',
                'subcategory:id,subcategory_name',
                'user:id,first_name,last_name,user_type',
                'bids' // relation required
            ])->where('in_auction', 1)->orderBy('created_at','desc');

            return DataTables::of($auctionProducts)
                ->addIndexColumn()

                // 📅 Date
                ->addColumn('date', function ($row) {
                    return $row->created_at
                        ? $row->created_at->format('d/m/Y')
                        : '-';
                })

                // 👤 Seller Name
                ->addColumn('seller_name', function ($row) {
                    return $row->user
                        ? $row->user->first_name . ' ' . $row->user->last_name
                        : '-';
                })
                ->addColumn('winning_price', function ($row) {
                    if($row->buyNowOrder){
                        return  isset($row->buy_it_now_price) ? number_format($row->buy_it_now_price) . ' F' : '-';
                    }else{
                        return isset($row->winningBid->amount) ? number_format($row->winningBid->amount) . ' F' : '-';
                    }
                })
                ->addColumn('winning_type', function ($row) {
                   if($row->buyNowOrder){
                        return  isset($row->buy_it_now_price) ? '<span class="badge bg-info">Buy It Now</span>' : '-';
                    }else{
                        return isset($row->winningBid->amount) ? '<span class="badge bg-success">Bid Won</span>' : '-';
                    }
                })

                // 🏷 User Plan
                ->addColumn('user_plan', function ($row) {
                    return match ($row->user->user_type ?? null) {
                        2 => 'Community',
                        3 => 'Business',
                        default => 'Free',
                    };
                })

                // ⏱ Timer (Remaining Time)
                ->addColumn('timer', function ($row) {
                    // ⛔ Auction ended (flag or time)
                    if (
                        $row->auction_end == 1 ||
                        ($row->auction_end_time && Carbon::now()->greaterThanOrEqualTo($row->auction_end_time))
                    ) {
                        return '<span class="badge bg-secondary">00:00:00</span>';
                    }

                    // ⛔ No end time
                    if (!$row->auction_end_time) {
                        return '-';
                    }

                    // ✅ Live auction
                    $now = Carbon::now();
                    $end = Carbon::parse($row->auction_end_time);

                    return '<span class="badge bg-warning text-dark">'
                        . $now->diff($end)->format('%d:%H:%I:%S') .
                    '</span>';
                })

                // 💰 Starting Bid Price
                ->addColumn('bid_start_price', fn($row) => number_format($row->bid_start_price ?? 0))

                // 🛒 Buy It Now Price
                ->addColumn('buy_it_now_price', fn($row) => number_format($row->buy_it_now_price ?? 0))

                // // 🔘 Buy It Now On/Off
                // ->addColumn('buy_now_status', function ($row) {
                //     return $row->buy_it_now_price
                //         ? '<span class="badge bg-success">ON</span>'
                //         : '<span class="badge bg-secondary">OFF</span>';
                // })

                // 💵 Last Bid Price
                ->addColumn('last_bid_price', function ($row) {
                    $lastBid = $row->bids->sortByDesc('amount')->first();
                    return $lastBid ? number_format($lastBid->amount) : '-';
                })

                // // 👥 Live Users (unique bidders)
                // ->addColumn('live_users', function ($row) {
                //     return $row->bids
                //         ? $row->bids->pluck('user_id')->unique()->count()
                //         : 0;
                // })

                // // 🔨 Bids Made
                // ->addColumn('bids_made', function ($row) {
                //     return $row->bids ? $row->bids->count() : 0;
                // })

                // 👁 View
                ->addColumn('view', function ($row) {
                    return '
                        <a href="'.route('admin.product.product-details', $row->id).'"
                        class="btn btn-sm btn-outline-primary">
                            <i class="mdi mdi-eye"></i>
                        </a>
                    ';
                })

                // ✅ Status
                ->addColumn('status', function ($row) {

                    $now = \Carbon\Carbon::now();

                    // ❌ Expired auction
                    if (
                        $row->auction_end == 1 ||
                        ($row->auction_end_time && $now->greaterThanOrEqualTo($row->auction_end_time))
                    ) {
                        return '<span class="badge bg-danger">Auction Ended</span>';
                    }

                    // 🕒 Scheduled auction (start time not yet reached & product is active)
                    if (
                        $row->product_status === 'active' &&
                        $row->auction_start_time &&
                        $now->lessThan(\Carbon\Carbon::parse($row->auction_start_time))
                    ) {
                        return '<span class="badge bg-warning text-dark">Scheduled</span>';
                    }

                    // 🟢 Active auction (started and not ended)
                    if ($row->product_status === 'active') {
                        return '<span class="badge bg-success">Active</span>';
                    }

                    // 🟡 In Review / 🔴 Rejected
                    return match ($row->product_status) {
                        'in_review' => '<span class="badge bg-primary">In Review</span>',
                        'rejected'  => '<span class="badge bg-danger">Rejected</span>',
                        default     => '-',
                    };
                })

                ->rawColumns([
                    'timer',
                    'winning_type',
                    // 'buy_now_status',
                    'status',
                    'view'
                ])
                ->make(true);
        }

        return view('admin.products.auction_products');
    }

    public function productDetails(Request $request)
    {
        // $productDetail = Product::where('id',$request->id)
        //     ->whereNull('deleted_at')
        //     ->with(['user','images','category','subcategory','fields'])
        //     ->first();

        // return view('admin.products.product_detail',  [
        //     'title' => "Product Detail",
        //     'data' => $productDetail,
        //     'breadcrumbs' => [
        //         'Selling Products' => route('admin.product.selling-products'),
        //         'View' => route('admin.product.product-details', $productDetail->id),
        //     ]
        // ]);

        $data = Product::with([
            'images',
            'user',
            'category',
            'subcategory',
            'fields',
            'winningBid.user',
            'buyNowOrder.order.user',
            'reviews.user'
        ])
        ->withAvg('reviews', 'rating')
        ->findOrFail($request->id);

         // ⭐ SELLER RATING (given by buyers)
        $sellerRating = Review::where('review_to', $data->user_id)
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as total')
            ->first();

        return view('admin.products.product_detail', compact('data', 'sellerRating'));
    }

    // Update product status
    public function updateStatus(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'status' => 'required|in:active,pause,cancel,removed'
        ]);

        $product = Product::findOrFail($request->product_id);

        // REMOVED → SOFT DELETE
        if ($request->status === 'removed') {

            $product->product_status = 'removed';
            $product->save();

            $product->delete(); // 👈 soft delete

            return response()->json([
                'status'   => 'removed',
                'message'  => 'Product removed successfully.',
                'redirect' => route('admin.product.selling-products')
            ]);
        }

        // NORMAL STATUS UPDATE
        $product->update([
            'product_status' => $request->status
        ]);

        //darpan code starts for pause play functionality start
        if ($request->status === 'pause') {
            $product->pause_time = Carbon::now()->format('Y-m-d H:i:s');
        } elseif ($request->status === 'active' && $product->pause_time) {
            $playTime=Carbon::now()->format('Y-m-d H:i:s');
            $product->play_time = $playTime;
            if($product->auction_end==1){     // aution end time has been passed
                // as discussed with ayush it will be automatically done by cron job so wee do not need to do anything here

            }else{
                // aution end time has not been passed
                $pauseDuration = Carbon::parse($playTime)->diffInSeconds(Carbon::parse($product->pause_time));
                $product->auction_end_time = Carbon::parse($product->auction_end_time)->addSeconds($pauseDuration);
            }
        }
        $product->save();
        //darpan code starts for pause play functionality ends



        return response()->json([
            'status'  => 'success',
            'message' => 'Product status updated successfully.'
        ]);
    }

    // Approve product
    public function approve(Request $request)
    {
        $product = Product::where('id',$request->product_id)->first();

        Product::where('id', $request->product_id)
            ->update([
                'product_status' => 'active'
            ]);

        $data = [
            'push_title' => "Product Approved",
            'push_message' => "Your product {$product->title} is been approved by admin.",
            'push_type' => 12,
            'object_id' => $product->id,
            'from_user_id' => 1, // set if needed
        ];

        send_push($product->user_id, $data, true);

        return response()->json(['success' => true]);
    }

    // Reject product
    public function reject(Request $request)
    {
        $request->validate([
            'reject_reason' => 'required|string|max:255',
        ]);

        $product = Product::where('id',$request->product_id)->first();

        Product::where('id', $request->product_id)
            ->update([
                'product_status' => 'rejected',
                'reject_reason' => $request->reject_reason
            ]);

        $data = [
            'push_title' => "Product Rejected",
            'push_message' => "Your product {$product->title} is been rejected by admin.",
            'push_type' => 13,
            'object_id' => $product->id,
            'from_user_id' => 1, // set if needed
        ];

        send_push($product->user_id, $data, true);

        return response()->json(['success' => true]);
    }

    // Delete review
    public function destroy($id)
    {
        $review = Review::findOrFail($id);
        $review->delete();

        return response()->json([
            'message' => 'Review deleted successfully'
        ]);
    }
}
