<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\DeliveryOtp;
use Carbon\Carbon;

class OrderDeliveryController extends ResponseController
{
    // Send OTP Order Delivery
    public function sendOtpDelivery(Request $request)
    {
        $request->validate([
            'order_id' => 'required',
            // 'email' => 'required',
        ]);

        $order_id = $request->order_id;
        $email = $request->email;

        $order = Order::findOrFail($order_id);
        $user_id = $order->user_id;

        if($order->status==='Shipped')
        {
            // Generate fresh OTP
            $otp = rand(1000, 9999);

            // Check if there is already existing OTP (not expired)
            $existingOtp = DeliveryOtp::where('order_id', $order_id)
                ->where('is_used', 0)
                ->first();

            if ($existingOtp) {
                // UPDATE existing OTP
                $existingOtp->update([
                    'otp' => $otp,
                    'expires_at' => now()->addMinutes(2)
                ]);
            } else {
                // CREATE new OTP entry
                DeliveryOtp::create([
                    'order_id' => $order_id,
                    'otp' => $otp,
                    'expires_at' => now()->addMinutes(2)
                ]);
            }

            // Push Notification
            $title = "Delivery OTP";
            $message = "Your delivery OTP is: " . $otp;

            $data = [
                'push_type' => 11,
                'push_title' => $title,
                'push_message' => $message,
                'object_id' => $order_id
            ];

            send_push($user_id, $data);

            // Email (uncomment if needed)
            // \Mail::to($email)->send(new DeliveryOtpMail($otp));

            return response()->json([
                'status'  => 200,
                'message' => __('api.success_send_otp'),
                'otp'     => $message,
            ]);
        }
        else {
            return response()->json([
                'status'  => 412,
                'message' => __('api.error_can_not_send_otp'),
                'otp'     => '',
            ]);
        }

        
    }

    // Verify OTP Order Delivery
    public function verifyOtpDelivery(Request $request)
    {
        $request->validate([
            'order_id' => 'required',
            'otp' => 'required'
        ]);

        $order_id = $request->order_id;
        $otp = $request->otp;
        $currentTime = now()->format('Y-m-d h:i:s');

        $otpRecord = DeliveryOtp::where('order_id', $order_id)
            ->where('is_used', 0)
            ->first();

        // ->where('otp', $otp)
        // ->where('expires_at', '>=', $currentTime)

        // OTP is invalid
        if ((string)$otpRecord->otp !== (string)$otp) {
            return ResponseHelper::send(412, __('api.error_invalid_otp'));
        }

        // OTP is expired
        if ($otpRecord && ($currentTime >= $otpRecord->expires_at)) {
            return ResponseHelper::send(412, __('api.error_otp_expired'));
        }

        // Mark OTP used
        // $otpRecord->update(['is_used' => 1]);
        $otpRecord->delete();

        // Mark order delivered
        $order = Order::find($order_id);
        $order->delivery_verified = 1;
        $order->delivery_time = $currentTime;
        // $order->otp = $otp;
        $order->save();

        return ResponseHelper::send(200, __('api.success_order_delivered'));
    }
}
