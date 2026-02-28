<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Models\Notification;
use App\Models\User;
use App\Models\UserSubscription;
use App\Services\ReferralService;
use App\Services\ValidationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends ResponseController
{
    protected $validationService;
    protected $referralService;
    public $user_subscribe_obj;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
        $this->referralService = new ReferralService();
        $this->user_subscribe_obj = new UserSubscription();
    }

    public function getProfile(Request $request)
    {
        return ResponseHelper::send(200, __('api.success'), $this->get_user_data());
    }

    public function editProfile(Request $request)
    {
        $userId = $request->user()->id;
        $this->directValidation([
            'name' => ['required', 'string', 'max:100'],
            'country_code' => ['required', 'max:10'],
            'mobile' => $this->validationService->mobileRules($request, $userId),
            'profile_image' => ['nullable', 'image'],
            'bod' => ['required', 'date_format:Y-m-d'],
            'city' => ['required', 'max:255'],
        ]);
        $user = $request->user();
        // Check if profile image exists in the request and upload
        if ($request->hasFile('profile_image')) {
            $imagePath = upload_file('profile_image', 'profile_images');

            // Optionally delete the old profile image
            if ($user->profile_image) {
                un_link_file($user->profile_image);
            }


            // Update user profile with new image path
            // $user->profile_image = $imagePath;
        }
        $username = generateUsername($request->input('name'));
        $user->update([
            'name' => $request->input('name'),
            'username' => $username,
            'country_code' => $request->input('country_code'),
            'mobile' => $request->input('mobile'),
            'bod' => $request->input('bod'),
            'city' => $request->input('city'),
        ]);
        return ResponseHelper::send(200, __('api.success_profile_update'), $this->get_user_data());
    }

    public function updateEmail(Request $request)
    {
        $userId = $request->user()->id;
        $this->directValidation([
            'email' => $this->validationService->emailUniqueRules($userId),
        ]);

        $user = $request->user();
        $user->update(['email' => $request->email]);

        return ResponseHelper::send(200, __('api.success_change_email'), $this->get_user_data());
    }

    public function updateMobile(Request $request)
    {
        $userId = $request->user()->id;
        $this->directValidation([
            'country_code' => ['required', 'max:10'],
            'mobile' => $this->validationService->mobileRules($request, $userId),
        ]);

        $user = $request->user();
        $user->update(['country_code'=> $request->country_code, 'mobile' => $request->mobile]);

        return ResponseHelper::send(200, __('api.success_profile_update'), $this->get_user_data());
    }

    public function notificationFlag(Request $request)
    {
        $this->directValidation([
            'notification_enabled' => ['required', 'in:yes,no'],
        ]);

        $user = $request->user();
        $user->update(['notification' => $request->notification_enabled]);

        return ResponseHelper::send(200, __('api.success_profile_update'), $this->get_user_data());
    }

    public function notificationList(Request $request)
    {
        $userId = $request->user()->id;
        $limit = $request->limit ?? 50;
        $offset = $request->offset ?? 1;
        $notifications = Notification::where(['user_id' => $userId])->latest()->limit($limit)->offset($offset)->get();
        Notification::where(['user_id' => $userId])->latest()->limit($limit)->offset($offset)->update(['read' => 1]);
        return ResponseHelper::send(200, __('api.success'), $notifications);
    }

    public function getUserList(Request $request)
    {
        $limit = $request->limit ?? 10;
        $offset = $request->offset ?? 0;
        $search = $request->input('search', '');
        $family_id = $request->input('family_id', '');
        $userId = $request->user()->id;

        // $members = FamilyMember::where('family_id', $family_id)->get()->pluck('member_id')->toArray();
        $query = User::where('id', '!=', $userId)->Type()->Active();
        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('country_code', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere(DB::raw('CONCAT_WS(" ", country_code, mobile)'), 'like', "%{$search}%");
            });
        }
        // $data = $query->whereNotIn('id', $members)->List()
        //     ->limit($limit)
        //     ->offset($offset)
        //     ->latest()
        //     ->get();

        // return ResponseHelper::send(200, __('api.success'), $data);
    }

    // Interest list completed
    public function interestList(Request $request)
    {
        return ResponseHelper::send(200, __('api.success_interest_list'), $this->get_all_interest());
    }

    // Banner list completed
    public function bannerList(Request $request)
    {
        return ResponseHelper::send(200, __('api.success_banner_list'), $this->get_all_banner());
    }

    // Category list completed
    public function categoryList(Request $request)
    {
        return ResponseHelper::send(200, __('api.success_category_list'), $this->get_all_category());
    }

    // Sub category list completed
    public function subCategoryList(Request $request)
    {
        $category_id = $request->category_id;

        return ResponseHelper::send(200, __('api.success_subcategory_list'), $this->get_all_subcategory($category_id));
    }

    // Store subscription
    public function storeSubscription(Request $request)
    {
        $valid = $this->directValidation([
            'transaction_id' => ['required'],
            //'payments_status' => ['required'],
            'type' => ['required'],
            'currency' => ['required'],
            'purchase_token' => ['required'],
            'package_name' => ['required'],
            "plan_id" => ['required'],
        ]);

        $receiptData = $request->payment_receipt;
        $user_data = $request->user();
        $userId = $user_data->id;
        $user_subscribe = null;

        if ($request->type == 'ios') {
            if (!empty($receiptData)) {

                $result = validateReceipt($receiptData);
                if ($result['status'] !== 0) {
                    return ResponseHelper::send(412, 'api.error_invalid_receipt', $result['status']);
                }

                $latestReceiptInfo = $result['latest_receipt_info'] ?? [];
                if (empty($latestReceiptInfo)) {
                    return ResponseHelper::send(412, 'api.error_no_subscription_info_found', true);
                }

                // Pick the most recent subscription
                $latestSub = collect($latestReceiptInfo)->sortByDesc('expires_date_ms')->first();

                $originalTransactionId = $latestSub['original_transaction_id'] ?? null;

                if (!$originalTransactionId) {
                    return ResponseHelper::send(412, 'api.error_invalid_transaction_id', true);
                }

                $user_subscribe = null;

                // Check if this Apple ID is already linked to another user
                $user_subscribe = UserSubscription::where('purchase_token', $originalTransactionId)->where("status", 'active')->first();

                if ($user_subscribe && $user_subscribe->user_id !== $userId) {
                    return ResponseHelper::send(412, 'api.error_subscription_already_linked', true);
                }
            }
        }

        // if($request->type == 'ios'){
        //     $current_running_plan = $this->user_subscribe_obj->where("status",'active')->where(['purchase_token' => $request->purchase_token])->first();
        //     if($current_running_plan){
        //         $this->sendError(__('api.err_old_plan_is_running'));
        //     }
        // }
        $request_data = $request->all();
        unset($request_data['total_credit']);
        unset($request_data['payment_receipt']);
        $request_data['user_id'] = $user_data->id;

        if (!empty($request->purchase_token)) {
            $user_subscribe = $this->user_subscribe_obj->where("purchase_token", $request->purchase_token)->whereNull("user_id")->first();
        }

        $subscription = $this->user_subscribe_obj->saveSubscription($request_data, 0, $user_subscribe);

        if ($subscription) {
            $this->user_subscribe_obj->where(['user_id' => $user_data->id])->where("id", '<>', $subscription->id)->update(['status' => 'inactive']);
            $user_data->is_subscribe = "yes";
            $user_data->purchase_token = $request->purchase_token;
            $user_data->last_purchase_device = $request->type;
            $user_data->save();
        }
        return ResponseHelper::send(200, __('api.success'), $this->get_user_data());
    }

    public function restore_plan(Request $request)
    {
        $user =  $request->user();
        $is_check = $request->ischeck;
        if (!empty($is_check) && $is_check == "yes") {
            $not_add_subscriptions = UserSubscription::where("purchase_token", request()->purchase_token ?? "")->whereNull("user_id")->get();
            if ($not_add_subscriptions->count() > 0) {
                foreach ($not_add_subscriptions as $not_add_subscription) {
                    $not_add_subscription->user_id = $user->id ?? 0;
                    $not_add_subscription->save();
                }
                $user->purchase_token = request()->purchase_token ?? "";
                $user->is_subscribe = "yes";
                $user->save();
            }
            $this->sendResponse(200, __('api.success_plan_restore'), $this->get_user_data());
        } else {
            if ($request->type == "ios") {
                $this->directValidation([
                    'purchase_token' => ['required', Rule::exists('user_subscriptions', 'purchase_token')],
                ], ["transaction_id.exists" => "Not active any plan"]);
            } else {
                $this->directValidation([
                    'purchase_token' => ['required', Rule::exists('user_subscriptions', 'purchase_token')],
                ], ["purchase_token.exists" => "Not active any plan"]);
            }
            if ($request->type == "ios") {
                $current_plan_info  = $this->user_subscribe_obj->where('purchase_token', $request->purchase_token)->orderBy('id', 'DESC')->first();
            } else {
                $current_plan_info  = $this->user_subscribe_obj->where('purchase_token', $request->purchase_token)->orderBy('id', 'DESC')->first();
            }

            if ($current_plan_info) {
                $carbon_now = Carbon::now();
                $plan_ends_at = Carbon::parse($current_plan_info->plan_end_at);

                if ($plan_ends_at->greaterThanOrEqualTo($carbon_now)) {
                    $is_subscribe = true;
                } else {
                    $is_subscribe = false;
                }
                if ($is_subscribe) {
                    $current_user = User::where('id', $current_plan_info->user_id)->first();
                    if ($current_user) {
                        $current_user->update([
                            'is_subscribe' => "no",
                            "purchase_token" => "",
                        ]);
                    }
                    $user->update([
                        'is_subscribe' => 'yes',
                        "purchase_token" => $request->purchase_token,
                        "last_purchase_device" => $request->type,
                    ]);
                    $current_plan_info->update([
                        'user_id' => $user->id,
                    ]);
                }
                $this->sendResponse(200, __('api.success_plan_restore'), $this->get_user_data());
            }
        }
        $this->sendError(__('api.err_something_went_wrong'));
    }

    public function getReferralStats(Request $request)
    {
        $user = $request->user();
        $stats = $this->referralService->getReferralStats($user);
        return ResponseHelper::send(200, __('api.success'), $stats);
    }

    public function getReferredUsers(Request $request)
    {
        $user = $request->user();
        $limit = $request->limit ?? 50;
        $offset = $request->offset ?? 0;

        $referredUsers = $this->referralService->getReferredUsers($user, $limit, $offset);
        return ResponseHelper::send(200, __('api.success'), $referredUsers);
    }

    public function validateReferralCode(Request $request)
    {
        $this->directValidation([
            'referral_code' => ['required', 'string', 'max:20'],
        ]);

        $referrer = User::where('referral_code', $request->referral_code)->first();

        if (!$referrer) {
            return ResponseHelper::send(412, __('api.error_invalid_code', ['attribute' => 'referral code']));
        }

        if ($request->user()->id === $referrer->id) {
            return ResponseHelper::send(412, __('api.error_cannot_use_own_referral_code'));
        }

        return ResponseHelper::send(200, __('api.success'), [
            'is_valid' => true,
            'referrer_name' => $referrer->first_name . ' ' . $referrer->last_name,
            'reward_amount' => $this->referralService->getReferralRewardAmount(),
        ]);
    }
}
