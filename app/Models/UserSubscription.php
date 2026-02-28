<?php

namespace App\Models;

use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class UserSubscription extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function saveSubscription($data=[],$user_subscription_id=0,$user_subscription=null){
        if(!empty($user_subscription)){
            //
        }
        else if($user_subscription_id > 0){
            $user_subscription = $this->find($user_subscription_id);
        }
        else{
            $user_subscription = new UserSubscription();
        }
        $user_subscription->fill($data);
        $user_subscription->save();

        return $user_subscription;
    }
    public static function CheckSubscription($subscription, $purchaseToken, $notificationType)
    {
        Log::info(json_encode($subscription));

        $order = UserSubscription::with(['user'])->where('purchase_token', $purchaseToken)->latest("id")->first();
        
        $send_push = 0;

        if ($notificationType == "SUBSCRIPTION_PURCHASED") {
             $orderId = $subscription->orderId;
             $autoRenewing = ($subscription->autoRenewing == false) ? 'lite' : 'pro';

             $mil = $subscription->startTimeMillis;
             $seconds = $mil / 1000;
             $start_date = date("Y-m-d H:i:s", $seconds);

             $mil = $subscription->expiryTimeMillis;
             $seconds = $mil / 1000;
             $end_date = date("Y-m-d H:i:s", $seconds);

             //$unique_id = genUniqueStr('orders', 'unique_id', 'ORD', 7);
             $price = number_to_dec($subscription->priceAmountMicros / 1000000);
             UserSubscription::create([
                 'user_id' => $order->user_id ?? null,
                 'amount' => ($subscription->paymentState == 2) ? number_to_dec(0) : $price,
                 'transaction_id' => $orderId ?? '',
                 'type' => $order->type ?? null,
                 'currency' => $subscription->currency ?? 'USD',
                 'plan_start_at' => $start_date,
                 'plan_end_at' => $end_date,
                 'plan_id' => $order->plan_id ?? '',
                 'plan' => $order->plan ?? '',
                 'package_name' => $order->package_name ?? '',
                 'purchase_token' => $purchaseToken ?? '',
                 'type' => $order->type ?? 'android',
                 //'payment_method' => ($subscription->paymentState == 2) ? 'Free' : 'Subscription',
                 'payments_status' => ($subscription->acknowledgementState == 1) ? 'Completed' : 'Pending',
                 'last_action' => $notificationType,
             ]);
             if ($order) {
                User::where('id', $order->user_id)->update(['is_subscribe' => "yes"]);
             }
        }
        if (!in_array($notificationType, ["SUBSCRIPTION_RESTARTED","SUBSCRIPTION_EXPIRED", "SUBSCRIPTION_REVOKED", "SUBSCRIPTION_CANCELED", "SUBSCRIPTION_PURCHASED"])) {
            if ($order) {
                if ($subscription->orderId) {
                    $current_user_id = $order->user_id;
                    if(empty($order->user_id)){
                        // $current_user = User::where("purchase_token",$order->purchase_token)->first();
                        // $current_user_id = $current_user->id ?? 0;
                    }
                    //if($current_user_id > 0){
                        $orderId = $subscription->orderId;
                        $autoRenewing = ($subscription->autoRenewing == false) ? 'lite' : 'pro';

                        $mil = $subscription->startTimeMillis;
                        $seconds = $mil / 1000;
                        $start_date = date("Y-m-d H:i:s", $seconds);

                        $mil = $subscription->expiryTimeMillis;
                        $seconds = $mil / 1000;
                        $end_date = date("Y-m-d H:i:s", $seconds);
                        $price = number_to_dec($subscription->priceAmountMicros / 1000000);
                        $referral_price = $price * $order->referral_bonus / 100;
                        UserSubscription::create([
                            'user_id' => $order->user_id,
                            'amount' => ($subscription->paymentState == 2) ? number_to_dec(0) : $price,
                            'transaction_id' => $orderId ?? '',
                            'type' => $order->type,
                            'currency' => $order->currency ?? '$',
                            'plan_start_at' => $start_date,
                            'plan_end_at' => $end_date,
                            'plan_id' => $order->plan_id ?? '',
                            'plan' => $order->plan ?? '',
                            'package_name' => $order->package_name ?? '',
                            'purchase_token' => $order->purchase_token ?? '',
                            'type' => $order->type ?? 'android',
                        // 'payment_method' => ($subscription->paymentState == 2) ? 'Free' : 'Subscription',
                            'payments_status' => ($subscription->acknowledgementState == 1) ? 'Completed' : 'Pending',
                            'last_action' => $notificationType,
                        ]);
                        User::where('id', $order->user_id)->update(['is_subscribe' => "yes"]);

                    //}
                    
                }
            } else {
                if ($subscription->orderId) {
                    $orderId = $subscription->orderId;
                    $autoRenewing = ($subscription->autoRenewing == false) ? 'lite' : 'pro';

                    $mil = $subscription->startTimeMillis;
                    $seconds = $mil / 1000;
                    $start_date = date("Y-m-d H:i:s", $seconds);

                    $mil = $subscription->expiryTimeMillis;
                    $seconds = $mil / 1000;
                    $end_date = date("Y-m-d H:i:s", $seconds);

                    //$unique_id = genUniqueStr('orders', 'unique_id', 'ORD', 7);
                    $price = number_to_dec($subscription->priceAmountMicros / 1000000);
                    $referral_bonus = $order->referral_bonus ?? 0;
                    $referral_price = $price * $referral_bonus / 100;
                    $order = UserSubscription::create([
                        'user_id' => $order->user_id,
                        'amount' => ($subscription->paymentState == 2) ? number_to_dec(0) : $price,
                        'transaction_id' => $orderId ?? '',
                        'type' => $order->type,
                        'currency' =>  $order->currency ?? '$',
                        'plan_start_at' => $start_date,
                        'plan_end_at' => $end_date,
                        'plan_id' => $order->plan_id ?? '',
                        'plan' => $order->plan ?? '',
                        'package_name' => $order->package_name ?? '',
                        'purchase_token' => $order->purchase_token ?? '',
                        'type' => $order->type ?? '',
                        'status' => 'active',
                        //'payment_method' => ($subscription->paymentState == 2) ? 'Free' : 'Subscription',
                        'payments_status' => ($subscription->acknowledgementState == 1) ? 'Completed' : 'Pending',
                      //  'acknowled' => $subscription->acknowledgementState,
                        'last_action' => $notificationType,
                    ]);
                    User::where('id', $order->user_id)->update(['is_subscribe' => "yes"]);
                }
            }
        }


        if ($order) {
            switch ($notificationType) {
                case "SUBSCRIPTION_RENEWED":
                case "SUBSCRIPTION_PURCHASED":
                case "SUBSCRIPTION_RECOVERED":
                    $data = array(
      //                  "membership" => "pro",
                    );
                    break;
                case "SUBSCRIPTION_CANCELED":
                case "SUBSCRIPTION_IN_GRACE_PERIOD":
                case "SUBSCRIPTION_ON_HOLD":
                case "SUBSCRIPTION_RESTARTED":
                case "SUBSCRIPTION_PRICE_CHANGE_CONFIRMED":
                case "SUBSCRIPTION_DEFERRED":
                case "SUBSCRIPTION_PAUSED":
                case "SUBSCRIPTION_PAUSE_SCHEDULE_CHANGED":
                    break;
                case "SUBSCRIPTION_EXPIRED":
                case "SUBSCRIPTION_REVOKED":
                    User::where("id", $order->user_id)->update(['is_subscribe'=>"no"]);
                    break;
                default:
                    $data = [];
                    break;
            }



//            if (!empty($data))
//                User::where("id", $order->user_id)->update($data);

        }
    }
        /**
     * @param $notificationType
     * @param $data
     * @return void
     */
    public static function CheckIOSSubscription($notificationType, $data, $sdata)
    {
        Log::info(json_encode($data));

        Log::info("notification_type    ======> ".$notificationType);
        $order = UserSubscription::with(['user'])->where('purchase_token', $data->originalTransactionId)->latest("id")->first();

        if ($notificationType == "SUBSCRIBED" || $notificationType == 'DID_RENEW' || $notificationType == 'DID_CHANGE_RENEWAL_STATUS') {
             $orderId = $data->transactionId;
             $autoRenewing = ($sdata->autoRenewStatus == 0) ? 'lite' : 'pro';

             $mil = $data->purchaseDate;
             $seconds = $mil / 1000;
             $start_date = date("Y-m-d H:i:s", $seconds);

             $mil = $data->expiresDate;
             $seconds = $mil / 1000;
             $end_date = date("Y-m-d H:i:s", $seconds);

             //$unique_id = genUniqueStr('orders', 'unique_id', 'ORD', 7);
             $price = number_to_dec($data->price / 1000);
             UserSubscription::updateOrCreate(['purchase_token' => $data->originalTransactionId,'transaction_id' => $orderId],[
                'user_id' => $order->user_id ?? null,
                 'amount' => $price,
                 'transaction_id' => $orderId ?? '',
                 //'type' => $order->type ?? null,
                 'currency' => $order->currency ?? "$",
                 'plan_start_at' => $start_date,
                 'plan_end_at' => $end_date,
                 'plan_id' => $order->plan_id ?? '',
                 'plan' => $order->plan ?? '',
                 'package_name' => $order->package_name ?? '',
                 'purchase_token' => $order->purchase_token ?? $data->originalTransactionId,
                 'type' => 'ios',
               //  'payment_method' => 'Subscription',
                 'payments_status' => 'succeeded',
                 'last_action' => $notificationType,
             ]);
             if ($order) {
               $order->status = 'inactive';
                $order->save();
                 User::where('id', $order->user_id)->update(['is_subscribe' => "yes"]);
             }
            try{
                $user = User::find($order->user_id);
                $subscription = $user->subscriptions()->latest()->first();
                //( $user,$subscription);

            }catch(Exception $e){

            }
         }
        

        if ($notificationType == "EXPIRED") {

            $mil = $data->expiresDate;
            $seconds = $mil / 1000;
            $end_date = date("Y-m-d H:i:s", $seconds);

            $order->status = 'inactive';
            $order->save();

            $update_data = [
                "is_subscribe" => 'no',
            ];
            $order->user()->update($update_data);
        }

    }

    public function CheckIOSSubscriptionBU($notificationType, $data)
    {
        $order = UserSubscription::where('purchase_token', $data->originalTransactionId)->latest()->first();
        // TestInApp::create([
        //     'subscription' => $notificationType,
        //     'purchase_token' => $data->originalTransactionId,
        //     'notification_type' => json_encode($data, true),
        // ]);
        $order->update([
            "last_action" => $notificationType,
            "status" => $notificationType == "DID_RENEW" ? "active" : "inactive"
        ]);

        $update_data = [
            "membership" => 'lite',
        ];

        if ($notificationType == "DID_RENEW") {

            $mil = $data->expiresDate;
            $seconds = $mil / 1000;
            $end_date = date("Y-m-d H:i:s", $seconds);

            $update_data = [
                "membership" => 'pro',
            ];
        }
    }
    public function user(){
        return $this->hasOne(User::class, 'id', 'user_id')->withTrashed();
    }
}
