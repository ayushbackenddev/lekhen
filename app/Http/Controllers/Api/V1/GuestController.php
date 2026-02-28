<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Models\Content;
use App\Models\Country;
use App\Models\GeneralSetting;
use App\Models\SocialAccount;
use App\Models\UserEmailLog;
use App\Models\VersionHistory;
use App\Services\ReferralService;
use App\Services\TwilioService;
use App\Services\ValidationService;
use Illuminate\Http\Request;
use App\Models\User;
use App\Services\AchievementService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GuestController extends ResponseController
{
    protected $validationService;
    protected $twilioService;
    protected $referralService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
        $this->twilioService = new TwilioService();
        $this->referralService = new ReferralService();
    }

    // Login completed
    public function login(Request $request)
    {
        $this->directValidation([
            'email' => $this->validationService->emailExistsRules(),
            'password' => $this->validationService->passwordRules(),
        ], [
            'email.exists' => __('api.error_not_exists', ['attribute' => 'email']),
            'password.regex' => __('api.error_password'),
        ]);

        // Authentication logic
        $credentials = $request->only('email', 'password') + ['type' => 'user'];
        if (Auth::attempt($credentials)) {
            $user = Auth::user();

            // Check if the user is active
            if ($user->status === 'active') {
                $user->tokens()->delete();

                User::AddTokenToUser();
                // Generate API token
                $token = $user->createCustomToken('API Token', 60);
                return ResponseHelper::send(200, __('api.success_login'), $this->get_user_data($token));
            }

            // If the user is inactive, log out and return error response
            Auth::logout();
            return ResponseHelper::send(412, __('api.error_account_inactive'));
        }

        // If authentication fails, return invalid credentials response
        return ResponseHelper::send(412, __('api.error_invalid_credentials'));
    }

    // Sign up completed
    public function signup(Request $request)
    {
        // Validate request input
        if (
            $this->directValidation([
                'first_name' => ['required', 'max:100'],
                'last_name' => ['required', 'max:100'],
                'nickname' => ['max:100'],
                'email' => $this->validationService->emailUniqueRules(),
                'password' => $this->validationService->passwordRules(),
                'country_code' => ['required', 'max:10'],
                'mobile' => $this->validationService->mobileRules($request),
                'device_id' => ['required', 'max:255'],
                'device_token' => ['required', 'max:255'],
                'device_type' => ['required', 'in:android,ios'],
                'referral_code' => ['nullable', 'string', 'max:20'],
            ], [
                'email.unique' => __('api.error_already_taken', ['attribute' => 'email']),
                'mobile.unique' => __('api.error_already_taken', ['attribute' => 'mobile']),
                'password.regex' => __('api.error_password'),
            ])
        )
            ;

        // Check for soft-deleted user with the same email
        $softDeletedUser = User::onlyTrashed()
            ->where('email', $request->email)
            ->first();

        // If found, modify the email to avoid unique constraint conflict
        if ($softDeletedUser) {
            $softDeletedUser->email = $softDeletedUser->email . '+deleted_' . now()->timestamp;
            $softDeletedUser->save();
        }

        $unique_id = new_genUniqueStr('COM', '12', 'users', 'unique_id', true);


        // User creation and authentication logic
        $user = User::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'nickname' => $request->nickname,
            'email' => $request->email,
            'password' => $request->password,
            'country_code' => $request->country_code,
            'mobile' => $request->mobile,
            "unique_id" => $unique_id,
            'profile_status' => 0, // 0 => Incomplete, 1 => Complete
        ]);

        if ($user) {
            $referralCode = $this->referralService->generateReferralCode($user);
            // Process referral if referral code is provided
            if ($request->has('referral_code') && !empty($request->referral_code)) {
                $this->referralService->processReferral($user, $request->referral_code);
            }
            $user->referral_code = $referralCode;
            $user->save();

            // Log in the user after signup (Authenticate user)
            Auth::login($user);
            User::AddTokenToUser();
            // Generate token
            $token = $user->createCustomToken('API Token', 60);
            return ResponseHelper::send(200, __('api.success_register'), $this->get_user_data($token));
        }

        return ResponseHelper::send(412, __('api.error_something_wrong'));
    }

    // Check social account
    public function checkSocialAbility(Request $request)
    {
        $this->directValidation([
            'email' => $this->validationService->emailSocialUniqueRules($request->social_id),
            'type' => ['required', 'in:facebook,apple,google'],
            'social_id' => ['required', Rule::unique('social_accounts', 'provider_id')->ignore($request->email, 'email')->where('provider', $request->type)],
            'device_id' => ['required', 'max:255'],
            'device_type' => ['required', 'in:android,ios'],
            'device_token' => ['required', 'max:255'],
        ]);

        $type = $request->type;
        $social_id = $request->social_id;

        $user = $this->findUserByEmailOrSocial($request->email, $type, $social_id);

        if ($user && $user->status == "active") {
            Auth::loginUsingId($user->id);
            Auth::user()->social_logins()->updateOrCreate(
                ['provider' => $type, 'user_id' => $user->id],
                ['provider' => $type, 'provider_id' => $social_id]
            );
            //$this->linkSocialAccount($user->id, $request->provider_type, $request->social_id);
            //$token = User::AddTokenToUser();
            User::AddTokenToUser();
            $token = $user->createCustomToken('API Token', 60);
            return $this->sendResponse(200, __('api.success_login'), $this->get_user_data($token));
        }

        return $this->sendResponse(412, __('api.error_register_social'));
    }

    private function findUserByEmailOrSocial($email, $type, $social_id)
    {
        $user = null;

        if ($email) {
            $user = User::where('email', $email)->where('type', $type)->first();
            if ($user) {
                return $user;
            }
        }

        $socialAccount = SocialAccount::where(['provider' => $type, 'provider_id' => $social_id])
            ->has('user')
            ->with('user')
            ->first();

        return $socialAccount ? $socialAccount->user : null;
    }

    // Social account registration
    public function socialRegister(Request $request)
    {
        $valid = $this->directValidation([
            'type' => ['required', 'in:facebook,apple,google'],
            'social_id' => ['required', Rule::unique('social_accounts', 'provider_id')->where('provider', $request->type)],
            'first_name' => ['required', 'max:100'],
            'last_name' => ['required', 'max:100'],
            'email' => $this->validationService->emailUniqueRules(),
            'country_code' => ['required', 'max:10'],
            'mobile' => $this->validationService->mobileRules($request),
            'device_id' => ['required', 'max:255'],
            'device_token' => ['required', 'max:255'],
            'device_type' => ['required', 'in:android,ios'],
        ], [
            'email.unique' => __('api.error_already_taken', ['attribute' => 'email']),
            'mobile.unique' => __('api.error_already_taken', ['attribute' => 'mobile']),
        ]);

        $unique_id = new_genUniqueStr('COM', '12', 'users', 'unique_id', true);
        //$user->unique_id = $unique_id;

        $provider = $request->type;
        $social_id = $request->social_id;
        $user = User::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'nickname' => $request->nickname,
            'email' => $request->email,
            'country_code' => $request->country_code,
            'mobile' => $request->mobile,
            "unique_id" => $unique_id,
        ]);

        if ($user) {
            Auth::loginUsingId($user->id);
            User::AddTokenToUser();
            // Generate API token
            $token = $user->createCustomToken('API Token', 60);
            Auth::user()->social_logins()->updateOrCreate(
                ['provider' => $provider, 'user_id' => $user->id],
                ['provider' => $provider, 'provider_id' => $social_id, 'email' => $request->email]
            );
            return ResponseHelper::send(200, __('api.success_register'), $this->get_user_data($token));
        } else {
            return ResponseHelper::send(412, __('api.error_something_went_wrong'));
        }
    }

    // Send otp completed
    public function sendOtp(Request $request)
    {
        $this->directValidation([
            'country_code' => ['required', 'max:10'],
            'mobile' => $this->validationService->mobileRules($request),
            'email' => $this->validationService->emailUniqueRules(),
            'method' => ['required', 'in:email,whatsapp,mobile'],
            'referral_code' => ['nullable', 'string', 'max:20', Rule::exists('users', 'referral_code')->whereNull('deleted_at')],
        ]);

        $country_code = $request->country_code;
        $mobile = $request->mobile;
        $email = $request->email;
        $method = $request->method;

        $otpSent = false;

        switch ($method) {
            case 'email':
                // Validate email
                $this->directValidation([
                    'email' => $this->validationService->emailUniqueRules(),
                ]);

                $otpSent = register_user_email($email, $method);
                break;

            case 'whatsapp':
                // Validate mobile number format
                $this->directValidation([
                    'country_code' => ['required', 'max:10'],
                    'mobile' => $this->validationService->mobileRules($request),
                ]);

                $otpSent = send_otp_whatsapp($country_code, $mobile, $method);
                break;

            case 'mobile':
                // Validate mobile number format
                $this->directValidation([
                    'country_code' => ['required', 'max:10'],
                    'mobile' => $this->validationService->mobileRules($request),
                ]);

                $otpSent = send_otp_mobile($country_code, $mobile, $method);
                break;
        }

        if ($otpSent) {
            return response()->json([
                'status' => 200,
                'message' => "OTP sent successfully via $method.",
                'data' => $otpSent,
            ]);
        }

        return response()->json([
            'status' => 412,
            'message' => "Something went wrong while sending OTP via $method.",
            'data' => "",
        ]);
    }

    // Verify otp completed
    public function verifyOtp(Request $request)
    {
        $this->validate($request, [
            'method' => ['required', 'in:email,mobile,whatsapp'],
            'value' => ['required', 'string'], // email or number
            'otp' => ['required', 'numeric'],
        ]);

        $method = $request->method;
        $value = $request->value;
        $otp = $request->otp;
        $currentTime = now()->format('Y-m-d h:i:s');

        $storedOtp = UserEmailLog::where('email', $value)
            ->where('method', $method)
            ->where('otp_expires_at', '>', $currentTime)
            ->first();

        // OTP is expired
        if (!$storedOtp) {
            return ResponseHelper::send(412, __('api.error_otp_expired'));
        }

        // OTP is invalid
        if ((string) $storedOtp->otp !== (string) $otp) {
            return ResponseHelper::send(412, __('api.error_invalid_otp'));
        }

        // Proceed with next action
        return ResponseHelper::send(200, __('api.success_otp_valid'));
    }

    // Reset password completed (Add mobile phone condition in that)
    // public function resetPassword(Request $request)
    // {
    //     // Validate the incoming request
    //     $this->directValidation([
    //         'email' => $this->validationService->emailExistsRules(),
    //         'new_password' => $this->validationService->passwordRules(),
    //         'conf_new_password' => ['required', 'same:new_password'],
    //     ], [
    //         'conf_new_password.same' => __('api.error_password_mismatch'),
    //     ]);

    //     // Find the user by email
    //     $user = User::where(['email' => $request->email])->first();

    //     // Check if the user was found and proceed
    //     if ($user) {
    //         // Hash the new password before saving it
    //         $user->update(['password' => $request->new_password]);

    //         // Remove OTP logs after successful password reset
    //         UserEmailLog::where('email', $request->email)->delete();
    //         return ResponseHelper::send(200, __('api.success_reset_password'));
    //     }
    //     return ResponseHelper::send(412, __('api.error_something_went_wrong'));
    // }

    public function resetPassword(Request $request)
    {
        // Validate the incoming request
        $this->directValidation([
            'email' => ['required'],
            'new_password' => $this->validationService->passwordRules(),
            'conf_new_password' => ['required', 'same:new_password'],
        ], [
            'conf_new_password.same' => __('api.error_password_mismatch'),
        ]);

        $input = $request->email;

        // Determine if input is email or mobile
        if (filter_var($input, FILTER_VALIDATE_EMAIL)) {
            $user = User::where('email', $input)->first();
        } elseif (preg_match('/^[0-9]{8,15}$/', $input)) {
            $user = User::where('mobile', $input)->first();
        } else {
            return ResponseHelper::send(422, __('api.error_invalid_email_or_mobile'));
        }

        // Check if user found
        if ($user) {
            $user->update(['password' => $request->new_password]);

            // Remove OTP logs after successful password reset
            UserEmailLog::where(function ($query) use ($input) {
                $query->where('email', $input)
                    ->orWhere('email', $input);
            })->delete();

            return ResponseHelper::send(200, __('api.success_reset_password'));
        }

        return ResponseHelper::send(412, __('api.error_user_not_found'));
    }

    // Content (term-condition, privacy-policy, about-us) completed
    public function getContent($slug)
    {
        $validSlugs = ['term-condition', 'privacy-policy', 'about-us'];

        if (!in_array($slug, $validSlugs)) {
            return ResponseHelper::send(404, __('api.error_invalid_content_type'));
        }

        // Assuming content is stored in the database
        $content = Content::where('slug', $slug)->first();

        if ($content) {
            return ResponseHelper::send(200, __('api.success_get_content'), $content);
        }

        return ResponseHelper::send(404, __('api.error_content_not_found'));
    }

    // Version check completed
    public function versionChecker(Request $request)
    {
        $this->directValidation([
            'type' => ['required', 'in:android,ios'],
            'version' => ['required'],
        ]);

        // Fetch Help & Support Data
        // $support = GeneralSetting::where('unique_name', 'SUPPORT_EMAIL')
        //     ->orWhere('unique_name', 'SUPPORT_MOBILE')
        //     ->get(['value']);

        // Fetch Help & Support Data
        $support = GeneralSetting::whereIn('unique_name', ['SUPPORT_EMAIL', 'SUPPORT_MOBILE'])
            ->pluck('value', 'unique_name')
            ->toArray();

        // Fetch the latest version from the database based on type
        $latestVersion = VersionHistory::where('type', $request->type)
            ->orderBy('created_at', 'desc') // Assuming there's a timestamp to determine the latest version
            ->value('version');

        // Check if there's a forced update
        $isForceUpdate = VersionHistory::where([
            'type' => $request->type,
            'is_force' => '1'
        ])->where('version', '>', $request->version)->exists();

        $responseData = [
            'is_force_update' => $isForceUpdate ? 1 : 0,
            'support_email' => $support['SUPPORT_EMAIL'] ?? null,
            'support_mobile' => $support['SUPPORT_MOBILE'] ?? null,
        ];

        // Compare versions and determine response
        if (version_compare($request->version, $latestVersion, '<')) {
            // New version available
            return ResponseHelper::send(200, __('api.success_new_version_available'), array_merge($responseData, ['latest_version' => $latestVersion]));
        }

        // Up-to-date response
        return ResponseHelper::send(200, __('api.success_version_up_to_date'), $responseData);
    }

    // Country list completed
    public function country(Request $request)
    {
        return ResponseHelper::send(200, __('api.success_country_list'), $this->get_all_country());
    }

    // City list completed
    public function city(Request $request)
    {
        $country_id = $request->input('country_id');
        return ResponseHelper::send(200, __('api.success_city_list'), $this->get_city($country_id));
    }

    // Forgot password completed
    public function forgotPassword(Request $request)
    {
        $this->directValidation([
            'value' => ['required', 'string'], // email, whatsapp, or mobile number
            'method' => ['required', 'in:email,whatsapp,mobile'],
        ]);

        $value = $request->value;
        $method = $request->method;
        $country_code = $request->country_code;

        $otpSent = false;

        switch ($method) {
            case 'email':
                // Validate email
                $this->directValidation([
                    'value' => $this->validationService->emailExistsRules(),
                ]);

                $otpSent = register_user_email($value, $method);
                break;

            case 'mobile':
                // Validate mobile number format
                $this->directValidation([
                    'country_code' => ['required', 'max:10'],
                    'value' => $this->validationService->mobileExistsRules(),
                ]);

                $otpSent = send_otp_mobile($country_code, $value, $method);
                break;

            case 'whatsapp':
                // Validate mobile number format
                $this->directValidation([
                    'country_code' => ['required', 'max:10'],
                    'value' => $this->validationService->mobileRules($request),
                ]);

                $otpSent = send_otp_whatsapp($country_code, $value, $method);
                break;
        }

        if ($otpSent) {
            return response()->json([
                'status' => 200,
                'message' => "OTP sent successfully via $method.",
                'data' => $otpSent,
            ]);
        }

        return response()->json([
            'status' => 412,
            'message' => "Something went wrong while sending OTP via $method.",
            'data' => "",
        ]);
    }

    public function updateCountryFlag(Request $request)
    {
        Country::query()->update([
            'flag' => DB::raw("CASE WHEN id IN (42, 204) THEN 1 ELSE 0 END")
        ]);

        return response()->json([
            'status' => 200,
            'message' => "Flag updated successfully."
        ]);
    }

    public function leaderboard(AchievementService $service)
    {
        $quarter = ceil(now()->month / 3);
        $year = now()->year;

        return response()->json([
            'quarter' => "Q$quarter $year",
            'leaders' => $service->getLeaderboard($year, $quarter),
        ]);
    }
}
