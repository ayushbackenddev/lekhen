<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuctionWon;
use App\Models\AuctionWonProduct;
use App\Models\Banner;
use App\Models\Bid;
use App\Models\Category;
use App\Models\Content;
use App\Models\Credential;
use App\Models\GeneralSetting;
use App\Models\Interest;
use App\Models\Product;
use App\Models\SubCategory;
use App\Models\User;
use App\Models\VersionHistory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Yajra\DataTables\DataTables;

class GeneralController extends Controller
{
    public function dashboard() {
        $user = auth()->user();

        // ✅ Main Admin Dashboard
        if ($user->can('admin.dashboard.view')) {
            $userCount = User::where('type', 'user')->whereNull('deleted_at')->count();
            $bannerCount = Banner::whereNull('deleted_at')->count();
            $contentCount = Content::where('type','normal')->count();
            $interestCount = Interest::whereNull('deleted_at')->count();
            $categoryCount = Category::whereNull('deleted_at')->count();
            $subCateroryCount = SubCategory::whereNull('deleted_at')->count();
            $totalProduct = Product::whereNull('deleted_at')->count();
            $auctionProductCount = Product::where('in_auction', 1)->whereNull('deleted_at')->count();
            $sellingProductCount = Product::where('in_auction', 0)->whereNull('deleted_at')->count();
            $freeUserCount = User::where('type', 'user')->where('user_type', 1)->whereNull('deleted_at')->count();
            $communityUserCount = User::where('type', 'user')->where('user_type', 2)->whereNull('deleted_at')->count();
            $businessUserCount = User::where('type', 'user')->where('user_type', 3)->whereNull('deleted_at')->count();

            // Get user registration count by month
            $usersByMonth = User::selectRaw('MONTH(created_at) as month, COUNT(*) as count')
                ->where('type', 'user')
                ->whereNull('deleted_at')
                ->whereYear('created_at', Carbon::now()->year)
                ->groupBy('month')
                ->pluck('count', 'month')
                ->toArray();

            // Create array with all 12 months (fill missing with 0)
            $monthlyUsers = [];
            for ($i = 1; $i <= 12; $i++) {
                $monthlyUsers[] = $usersByMonth[$i] ?? 0;
            }

            $usersByPlan = User::select(
                'user_type',
                DB::raw('COUNT(*) as total')
            )
            ->where('type','user')
            ->groupBy('user_type')
            ->get()
            ->pluck('total', 'user_type');

            // Ensure all plans exist even if count = 0
            $plans = [1, 2, 3];
            $finalData = [];

            foreach ($plans as $plan) {
                $finalData[$plan] = $usersByPlan[$plan] ?? 0;
            }

            return view('admin.general.dashboard', [
                'title' => __('admin.dashboard'),
                'userCount' => $userCount,
                'bannerCount' => $bannerCount,
                'contentCount' => $contentCount,
                'interestCount' => $interestCount,
                'categoryCount' => $categoryCount,
                'subCateroryCount' => $subCateroryCount,
                'monthlyUsers' => $monthlyUsers,
                'finalData' => $finalData,
                'totalProduct' => $totalProduct,
                'auctionProductCount' => $auctionProductCount,
                'sellingProductCount' => $sellingProductCount,
                'freeUserCount' => $freeUserCount,
                'communityUserCount' => $communityUserCount,
                'businessUserCount' => $businessUserCount,
            ]);
        }

        // ✅ Sub Admin Temporary Dashboard
        if ($user->type === 'sub-admin') {
            return view('admin.general.sub-admin'); // temp dashboard blade
        }

        $userCount = User::where('type', 'user')->whereNull('deleted_at')->count();
        $bannerCount = Banner::whereNull('deleted_at')->count();
        $contentCount = Content::where('type','normal')->count();
        $interestCount = Interest::whereNull('deleted_at')->count();
        $categoryCount = Category::whereNull('deleted_at')->count();
        $subCateroryCount = SubCategory::whereNull('deleted_at')->count();
        $totalProduct = Product::whereNull('deleted_at')->count();
        $auctionProductCount = Product::where('in_auction', 1)->whereNull('deleted_at')->count();
        $sellingProductCount = Product::where('in_auction', 0)->whereNull('deleted_at')->count();
        $freeUserCount = User::where('type', 'user')->where('user_type', 1)->whereNull('deleted_at')->count();
        $communityUserCount = User::where('type', 'user')->where('user_type', 2)->whereNull('deleted_at')->count();
        $businessUserCount = User::where('type', 'user')->where('user_type', 3)->whereNull('deleted_at')->count();

        // Get user registration count by month
        $usersByMonth = User::selectRaw('MONTH(created_at) as month, COUNT(*) as count')
            ->where('type', 'user')
            ->whereNull('deleted_at')
            ->whereYear('created_at', Carbon::now()->year)
            ->groupBy('month')
            ->pluck('count', 'month')
            ->toArray();

        // Create array with all 12 months (fill missing with 0)
        $monthlyUsers = [];
        for ($i = 1; $i <= 12; $i++) {
            $monthlyUsers[] = $usersByMonth[$i] ?? 0;
        }

        $usersByPlan = User::select(
            'user_type',
            DB::raw('COUNT(*) as total')
        )
        ->where('type','user')
        ->groupBy('user_type')
        ->get()
        ->pluck('total', 'user_type');

        // Ensure all plans exist even if count = 0
        $plans = [1, 2, 3];
        $finalData = [];

        foreach ($plans as $plan) {
            $finalData[$plan] = $usersByPlan[$plan] ?? 0;
        }

        return view('admin.general.dashboard', [
            'title' => __('admin.dashboard'),
            'userCount' => $userCount,
            'bannerCount' => $bannerCount,
            'contentCount' => $contentCount,
            'interestCount' => $interestCount,
            'categoryCount' => $categoryCount,
            'subCateroryCount' => $subCateroryCount,
            'monthlyUsers' => $monthlyUsers,
            'finalData' => $finalData,
            'totalProduct' => $totalProduct,
            'auctionProductCount' => $auctionProductCount,
            'sellingProductCount' => $sellingProductCount,
            'freeUserCount' => $freeUserCount,
            'communityUserCount' => $communityUserCount,
            'businessUserCount' => $businessUserCount,
        ]);
    }

    public function subDashboard()
    {
        return view('admin.general.sub-admin');
    }

    public function getProfile(Request $request) {
        return view('admin.general.profile', [
            'title' => __('admin.profile'),
            'user' => $request->user(),
            'breadcrumbs' => [
                __('admin.profile') => route('admin.profile'),
            ]
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'profile_image' => ['file', 'image'],
            'name' => ['required', 'max:255'],
            'username' => ['required', 'max:255', 'regex:/^\S*$/u', Rule::unique('users')->ignore($user->id)->whereNull('deleted_at')],
            'email' => ['required', 'max:255', Rule::unique('users')->ignore($user->id)->whereNull('deleted_at')],
        ]);

        // Initialize profile image with the original one
        $profile_image = $user->getRawOriginal('profile_image');

        // Check if a new profile image is uploaded
        if ($request->hasFile('profile_image')) {
            $upload = upload_file('profile_image', 'profile_images');
            if ($upload) {
                un_link_file($profile_image);
                $profile_image = $upload;
            } else {
                flash_session('error', 'Profile image upload failed');
                return redirect()->back();
            }
        }
        $user->update([
            'first_name' => $request->name,
            'nickname' => $request->username,
            'email' => $request->email,
            'profile_image' => $profile_image,
        ]);

        flash_session('success', 'Profile Updated successfully');
        return redirect()->back();
    }

    public function showChangePasswordForm(Request $request) {
        return view('admin.general.change-password', [
            'title' => __('admin.change_password'),
            'user' => $request->user(),
            'breadcrumbs' => [
                __('admin.change_password') => route('admin.change-password'),
            ]
        ]);
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'opassword' => ['required'],
            'npassword' => ['required', 'min:6'],
        ]);
        if (Hash::check($request->opassword, $user->getAuthPassword())) {
            $is_update = $user->update(['password' => $request->npassword]);
            if ($is_update) {
                flash_session('success', __('admin.change_password_updated'));
            } else {
                flash_session('error', __('admin.change_password_updated'));
            }
        } else {
            flash_session('error', __('admin.change_password_not_match'));
        }
        return redirect()->back();
    }

    public function getSetting()
    {
        $fields = GeneralSetting::where(['status' => 'active', 'type' => 'general'])
            ->orderBy('order_number', 'DESC')
            ->get();

        $content = Content::where('slug','=','term-condition')->where('type','normal')->first();

        return view('admin.general.setting', [
            'title' => __('admin.site_settings'),
            'fields' => $fields,
            'content' => $content,
            'breadcrumbs' => [
                __('admin.site_settings') => route('admin.site-settings'),
            ]
        ]);
    }
    public function getInfoSetting()
    {


        return view('admin.info.create', [
            'title' => __('admin.info_settings'),
            'breadcrumbs' => [
                __('admin.info_settings') => route('admin.info-settings'),
            ]
        ]);
    }

    public function getVersionSetting()
    {
        $fields = GeneralSetting::where(['status' => 'active', 'type' => 'version'])
            ->orderBy('order_number', 'DESC')
            ->get();

        return view('admin.general.version-setting', [
            'title' => __('admin.version_settings'),
            'fields' => $fields,
            'breadcrumbs' => [
                __('admin.version_settings') => route('admin.version-settings'),
            ]
        ]);
    }

    public function VersionList()
    {
        if (request()->ajax()) {
            $users = VersionHistory::latest()->get();
            return DataTables::of($users)
                ->addIndexColumn()
                ->make(true);
        }
    }

    public function settingUpdate(Request $request)
    {
        // dd($request->all());
        $all_req = $request->except('_token');
        $settings = GeneralSetting::whereIn('id', array_keys($all_req))->get()->keyBy('id');
        foreach ($all_req as $key => $value) {
            if (!isset($settings[$key])) {
                continue;
            }
            $setting = $settings[$key];
            if ($request->hasFile($key)) {
                $request->validate([
                    $key => 'file|mimes:jpg,jpeg,png,pdf|max:2048', // Customize this validation as needed
                ]);
                $filePath = upload_file($key, 'admin_upload');

                if ($filePath) {
                    if ($setting->value) {
                        un_link_file($setting->value);
                    }
                    $setting->update(['value' => $filePath]);
                }
            } else {
                $setting->update(['value' => $value]);
            }
        }
        $g_setting = GeneralSetting::whereIn('unique_name', ['Android_Version', 'Android_Force_Update', 'IOS_Version', 'IOS_Force_Update'])->get();
        if (isset($g_setting)) {
            $android_version = $g_setting[0]['value'];
            $android_force_update = $g_setting[1]['value'];
            $ios_version = $g_setting[2]['value'];
            $ios_force_update = $g_setting[3]['value'];

            VersionHistory::updateOrCreate(
                ['version' => $android_version, 'type' => 'android'],
                ['version' => $android_version, 'type' => 'android', 'is_force' => $android_force_update,]
            );

            VersionHistory::updateOrCreate(
                ['version' => $ios_version, 'type' => 'ios'],
                ['version' => $ios_version, 'type' => 'ios', 'is_force' => $ios_force_update,]
            );
        }

        $getContent = Content::where('slug', 'term-condition')
            ->where('type', 'normal')
            ->first();

        if ($request->filled('details') && $getContent) {
            $getContent->content = $request->details;
            $getContent->save();
        }

        flash_session('success', __('admin.site_setting_updated'));
        return redirect()->back();
    }

    public function getCredentials()
    {
        $fields = Credential::get();

        return view('admin.general.credentials', [
            'title' => __('admin.credentials'),
            'fields' => $fields,
            'breadcrumbs' => [
                __('admin.credentials') => route('admin.credentials'),
            ]
        ]);
    }

    public function credentialsUpdate(Request $request)
    {
        $credentials = $request->input('credential', []);
        $submittedIds = array_filter($credentials['id']);
        Credential::whereNotIn('id', $submittedIds)->delete();

        foreach ($credentials['key'] as $index => $key) {
            if (!empty($key) && !empty($credentials['value'][$index])) {
                Credential::updateOrCreate(
                    ['id' => $credentials['id'][$index] ?? null],
                    ['key' => $key, 'value' => $credentials['value'][$index]]
                );
            }
        }
        flash_session('success', __('admin.credentials_updated'));
        return redirect()->back();
    }

    public function availabilityChecker(Request $request)
    {
        $count = 0;
        $type = $request->type;
        $val = $request->val;
        $user_id = Auth::id() ?? 0;
        if ($type == "username" || $type == "email") {
            $count = User::where($type, $val)->where('id', '!=', $user_id)->count();
        }
        return $count ? "false" : "true";
    }

    public function availabilityCheckerUser(Request $request)
    {
        $count = 0;
        $type = $request->type;
        $val = $request->val;
        $user_id = $request->id ?? 0;
        if ($type == "username" || $type == "email") {
            $count = User::where($type, $val)->where('id', '!=', $user_id)->count();
        }
        return $count ? "false" : "true";
    }

    public function logout()
    {
        // $name = get_dashboard_route_name();
        Auth::logout();
        return redirect()->route('admin.login');
    }

    public function updateAuctionNotification(Request $request){
        $now = Carbon::now();

        // Fetch all auctions that are marked in auction and not ended yet, and already started
        $products = Product::where('in_auction', 1)
            ->where('auction_start_time', '<=', $now)
            //->where('auction_end', 1)
            ->get();

        foreach ($products as $product) {
            try {
                // -----------------------------
                // 1. Auction Started (one-time)
                // -----------------------------
                if (empty($product->auction_started_notified) || $product->auction_started_notified == 0) {
                    //notifyAllUsers($product, 'Auction Started', "Auction for {$product->title} has started.");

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
                        notifyAllUsers($product, 'Auction Ended', "Auction for {$product->title} has ended.");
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
                        notifyAllUsers($product, 'Auction Ended', "Auction for {$product->title} has ended.");
                        continue;
                    }

                    // -----------------------------
                    // 3. Create auction_wons + auction_won_products inside transaction
                    // -----------------------------
                    DB::beginTransaction();
                    try {
                        $auction = new AuctionWon();
                        $auction->user_id = $winner->id;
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
                    sendNotification($winner->id, 'Auction Won', "Congratulations! You won the auction for {$product->title}.", $product->id);

                    // Losers (all bidders except winner — unique)
                    $losers = Bid::where('product_id', $product->id)
                        ->where('user_id', '!=', $winner->id)
                        ->pluck('user_id')
                        ->unique();

                    foreach ($losers as $loserId) {
                        sendNotification($loserId, 'Auction Lost', 'Sorry, better luck next time.', $product->id);
                    }

                    // Seller notify
                    sendNotification($product->user_id, 'Product Sold', "{$winner->name} won the auction for {$product->title}.", $product->id);
                }
            } catch (\Exception $e) {
                Log::error("Error processing product id {$product->id} in auction: " . $e->getMessage());
                // do not stop processing other products
                continue;
            }
        }

        return 0;
    }
    public function genrateUniqueId(Request $request){
        $users = User::where("type",'user')->get();
        if($users->count() > 0){
            foreach($users as $user){
                $unique_id = new_genUniqueStr('COM', '12', 'users', 'unique_id', true);
                $user->unique_id = $unique_id;
                $user->save();
            }
        }
        return 1;
    }
    public function updateAuctioBadge(){
        $nowUtc = Carbon::now('UTC');

        $auction_products = Product::where('auction_start_time', '<=', $nowUtc)
            ->where('auction_end_time', '>=', $nowUtc)
            ->where('product_status','active')
            ->where('auction_end', 0)
            ->where("is_add_badge",'no')
            ->whereNull('deleted_at')->get();


        foreach($auction_products as $auction_product){
            $all_users = User::where("type",'user')->get();
            if($all_users->count() > 0){
                foreach($all_users as $all_user){
                    $all_user->auction_badges = $all_user->auction_badges + 1;
                    $all_user->save();
                }
            }
            $auction_product->is_add_badge = "yes";
            $auction_product->save();
        }

        return true;


    }
}
