<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\UserDocument;
use App\Models\UserEmailLog;
use App\Models\UserInterest;
use App\Services\ValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends ResponseController
{
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    // Setup profile step-1 completed
    public function setUpProfileStep1(Request $request)
    {
        $is_update = $request->input('is_update');

        // Conditional validation
        $rules = [
            'first_name' => ['max:100'],
            'last_name' => ['max:100'],
            'nickname' => ['max:100'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'transgender'])],
            // 'profile_image' => [
            //     'nullable',
            //     'image',
            //     'mimes:jpeg,png,jpg,gif',
            //     'max:2048',
            //     Rule::requiredIf(function () use ($is_update) {
            //         return $is_update == 0;
            //     }),
            // ],
            'is_update' => ['required'],
        ];

        if ($is_update == 0) {
            $rules = array_merge($rules, [
                'bod' => ['required', 'date'],
                'gender' => ['required', Rule::in(['male', 'female', 'transgender'])],
                'address_line_1' => ['required', 'string'],
                'address_line_2' => ['nullable', 'string'],
                'country' => ['required', 'string'],
                'city' => ['required', 'string'],
            ]);
        }

        $this->directValidation($rules);

        $user = $request->user();

        // if (is_array($request->profile_image)) {
        //     return ResponseHelper::send(400, 'Only one image can be allowed.');
        // }

        // Handle profile image
        $imgPath = null;
        if ($request->hasFile('profile_image')) {
            $image = $request->file('profile_image');
            $imageName = time() . '_' . uniqid() . '.' . $image->getClientOriginalExtension();
            $image->move(public_path('/uploads/users'), $imageName);
            $imgPath = 'uploads/users/' . $imageName;
        }

        // Build update array dynamically
        $data = [];
        foreach ([
            'first_name', 'last_name', 'nickname', 'bod', 'gender',
            'latitude', 'longitude', 'address_line_1', 'address_line_2',
            'country', 'city'
        ] as $field) {
            if ($request->filled($field)) {
                $data[$field] = $request->input($field);
            }
        }

        // Add profile image if uploaded
        if ($imgPath) {
            $data['profile_image'] = $imgPath;
        }

        // Profile step logic only for new entries
        if ($is_update == 0) {
            $data['profile_steps'] = 1;
            $data['profile_status'] = 1;
        }

        if (!empty($data)) {
            $user->update($data);
        }

        return ResponseHelper::send(200, __('api.success_profile_setup'), $this->get_user_data());
    }

    // Setup profile step-2 completed
    public function setUpProfileStep2(Request $request)
    {
        $is_update = $request->input('is_update');

        // Set validation rules conditionally
        $rules = [
            'is_update' => ['required'],
        ];

        if ($is_update == 1) {
            $rules = array_merge($rules, [
                'national_id_number' => ['required', 'string'],
                'user_type' => ['required'],
            ]);
        }

        $this->directValidation($rules);

        $user = $request->user();

        if ($user->user_type != 1) {
            $data = [];

            if ($request->filled('national_id_number')) {
                $data['national_id_number'] = $request->input('national_id_number');
            }

            if ($request->filled('user_type')) {
                $data['user_type'] = $request->input('user_type');
            }

            if ($is_update == 0) {
                $data['profile_steps'] = 2;
                $data['profile_status'] = 0;
            }

            if (!empty($data)) {
                $user->update($data);
            }

            return ResponseHelper::send(200, __('api.success_profile_setup'), $this->get_user_data());
        } else {
            return ResponseHelper::send(403, __('api.error_no_authority'));
        }
    }

    // Setup profile step-3 completed
    public function setUpProfileStep3(Request $request)
    {
        $is_update = $request->input('is_update');

        // Conditional validation rules
        $rules = [
            'is_update' => ['required'],
            'linkedln_url'  => ['nullable', 'url'],
            'facebook_url'  => ['nullable', 'url'],
            'instagram_url' => ['nullable', 'url'],
            'twitter_url'   => ['nullable', 'url'],
            'other_url'     => ['nullable', 'url'],
        ];

        $this->directValidation($rules);

        $user = $request->user();

        // if ($user->user_type != 1) {
            $data = [];

            foreach ([
                'linkedln_url',
                'facebook_url',
                'instagram_url',
                'twitter_url',
                'other_url'
            ] as $field) {
                if ($request->filled($field)) {
                    $data[$field] = $request->input($field);
                }
            }

            if ($is_update == 0) {
                $data['profile_steps'] = 3;
            }

            if (!empty($data)) {
                $user->update($data);
            }

            return ResponseHelper::send(200, __('api.success_profile_setup'), $this->get_user_data());
        // } else {
        //     return ResponseHelper::send(403, __('api.error_no_authority'));
        // }
    }

    // Setup profile step-4 completed
    public function setUpProfileStep4(Request $request)
    {
        $is_update = $request->input('is_update');

        // Conditional validation
        $rules = [
            'is_update' => ['required'],
        ];

        if ($is_update == 0) {
            $rules['interest_ids'] = ['required', 'string'];
        }

        $this->directValidation($rules);

        $user = $request->user();

        if ($user->user_type != 1) {
            $data = [];

            if ($request->filled('interest_ids')) {
                $interestIds = explode(',', $request->interest_ids);

                foreach ($interestIds as $interestId) {
                    if (!is_numeric($interestId)) {
                        return ResponseHelper::send(422, 'Invalid interest ID provided.');
                    }

                    $exists = UserInterest::where('user_id', $user->id)
                        ->where('interest_id', $interestId)
                        ->exists();

                    if (!$exists) {
                        $interest = new UserInterest();
                        $interest->user_id = $user->id;
                        $interest->interest_id = $interestId;
                        $interest->save();
                    }
                }

                if ($is_update == 0) {
                    $data['profile_steps'] = 4;
                }
            }

            if (!empty($data)) {
                $user->update($data);
            }

            return ResponseHelper::send(200, __('api.success_profile_setup'), $this->get_user_data());
        } else {
            return ResponseHelper::send(403, __('api.error_no_authority'));
        }
    }

    // Setup profile step-5 completed
    public function setUpProfileStep5(Request $request)
    {
        $is_update = $request->input('is_update');

        // Conditional validation
        $rules = [
            'is_update' => ['required'],
        ];

        if ($is_update == 0) {
            $rules = array_merge($rules, [
                'business_license_number' => ['required', 'string'],
                'business_doc' => ['required', 'file'],
                'commercial_address_proof' => ['required', 'file'],
                'photo_id_front' => ['required', 'file'],
                'photo_id_back' => ['nullable', 'file'],
                'national_id' => ['required', 'file'],
            ]);
        }

        $this->directValidation($rules);

        $user = $request->user();

        if ($user->user_type != 1) {
            $documentPaths = [];
            $uploadPath = 'uploads/users/documents/' . $user->id;

            $fileFields = ['business_doc', 'commercial_address_proof', 'photo_id_front', 'photo_id_back', 'national_id'];

            foreach ($fileFields as $field) {
                if (isset($request->$field) && is_array($request->$field)) {
                    return ResponseHelper::send(400, 'Only single file can be allowed.');
                }

                if ($request->hasFile($field)) {
                    $file = $request->file($field);
                    $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                    $file->move(public_path($uploadPath), $filename);
                    $documentPaths[$field] = $uploadPath . '/' . $filename;
                }
            }

            // Save document only if at least one field (text or file) is submitted
            if (
                $request->filled('business_license_number') ||
                !empty($documentPaths)
            ) {
                $userdocument = new UserDocument();
                $userdocument->user_id = $user->id;

                if ($request->filled('business_license_number')) {
                    $userdocument->business_license_number = $request->input('business_license_number');
                }

                $userdocument->business_doc = $documentPaths['business_doc'] ?? null;
                $userdocument->commercial_address_proof = $documentPaths['commercial_address_proof'] ?? null;
                $userdocument->photo_id_front = $documentPaths['photo_id_front'] ?? null;
                $userdocument->photo_id_back = $documentPaths['photo_id_back'] ?? null;
                $userdocument->national_id = $documentPaths['national_id'] ?? null;

                $userdocument->save();
            }

            // Update profile step and status only if is_update is 0
            if ($is_update == 0) {
                $user->update([
                    'profile_steps' => 5,
                    'profile_status' => 1,
                ]);
            }

            return ResponseHelper::send(200, __('api.success_profile_setup'), $this->get_user_data());
        } else {
            return ResponseHelper::send(403, __('api.error_no_authority'));
        }
    }

    // Profile details completed
    public function getProfileData(Request $request)
    {
        $user = $request->user();

        // Fetch latest personal access token
        $latestToken = DB::table('personal_access_tokens')
            ->where('tokenable_id', $user->id)
            ->orderByDesc('created_at')
            ->value('token'); // Or use 'id' for ordering if created_at not available

        return ResponseHelper::send(200, __('api.success_profile_detail'), $this->get_user_data($latestToken));
    }

    // Change password completed
    public function changePassword(Request $request)
    {
        $this->directValidation([
            'old_password' => $this->validationService->passwordRules(),
            'new_password' => $this->validationService->passwordRules(),
            'confirm_password' => ['required', 'same:new_password'],
        ]);

        // Password change logic
        $user = $request->user();
        if($request->old_password != $request->new_password) {
            if (Hash::check($request->old_password, $user->password)) {
                $user->update(['password' => $request->new_password]);

                $userID = $user->id;
                $userName = $user->first_name . ' ' . $user->last_name;
                $userProfileImage = url($user->profile_image);
                $payload = '';
                $title = "Password Updated";
                $push_message = "Your password has been updated successfully.";

                $payload = array(
                    'user_id' => $userID,
                    'from_user_id' => $userID, // send name & image also
                    'full_name' => $userName,
                    'profile_image' => $userProfileImage,
                    'push_type' => 8,
                    'push_title' => $title,
                    'push_message' => $push_message,
                    'object_id' => 0,
                );

                send_push($userID, $payload, true);

                return ResponseHelper::send(200, __('api.success_change_password'), $this->get_user_data());
            } else {
                return ResponseHelper::send(400, __('api.error_invalid_password'));
            }
        } else {
            return ResponseHelper::send(400, __('api.error_same_password'));
        }
    }

    // // Logout completed
    // public function logout(Request $request)
    // {
    //     $request->user()->tokens()->delete();
    //     $request->user()->currentAccessToken()->delete();
    //     return ResponseHelper::send(200, __('api.success_logout'));
    // }

    public function logout(Request $request)
    {
        $user = $request->user();

        // 🔥 Delete current access token (Sanctum / Passport)
        if ($user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        // 🔥 Clear device token
        Device::where('user_id', $user->id)->delete();

        return ResponseHelper::send(200, __('api.success_logout'));
    }

    // Delete account completed
    public function deleteAccount(Request $request)
    {
        $user = $request->user();

        // 1️⃣ Rename email before deleting
        if ($user->email) {
            $timestamp = time();
            $user->email = $user->email . '+deleted_' . $timestamp;
            $user->save();
        }

        // 2️⃣ Delete related social logins
        $user->social_logins()->delete();

        // 3️⃣ Delete current access token
        $user->currentAccessToken()->delete();

        // 4️⃣ Soft delete user account
        $user->delete();

        return ResponseHelper::send(200, __('api.success_delete_account'));
    }

    // Check email or mobile is not exist and send otp (Completed)
    public function sendOtpForEmailOrMobileUpdate(Request $request)
    {
        $this->directValidation([
            'value' => ['required', 'string'], // send email id or mobile number
            'method' => ['required', 'in:email,mobile'], // email or mobile
            'country_code' => Rule::requiredIf(in_array($request->method, ['mobile'])),
        ]);

        $value = $request->value;
        $method = $request->method;
        $country_code = $request->country_code;

        $otpSent = false;

        switch ($method) {
            case 'email':
                $this->directValidation([
                    'value' => $this->validationService->emailNotExistsRules(),
                ]);

                $otpSent = register_user_email($value, $method);
                break;

            case 'mobile':
                $this->directValidation([
                    'country_code' => ['required', 'max:10'],
                    'value' => $this->validationService->mobileNotExistsRules(),
                ]);

                $otpSent = send_otp_mobile($country_code, $value, $method);
                break;
        }

        if ($otpSent) {
            return response()->json([
                'status'  => 200,
                'message' => __('api.success_send_otp'),
                'data'    => $otpSent,
            ]);
        }

        return response()->json([
            'status'  => 412,
            'message' => __('api.error_something_went_wrong'),
            'data'    => "",
        ]);
    }

    // Verify otp & update email or mobile (Completed)
    public function verifyOtpForEmailOrMobileUpdate(Request $request)
    {
        $this->directValidation([
            'method' => ['required', 'in:email,mobile'],
            'value' => ['required', 'string'], // email or mobile
            'country_code' => Rule::requiredIf(in_array($request->method, ['mobile'])),
            'otp'    => ['required', 'numeric', 'digits:6'],
        ]);

        $user = $request->user();

        $value = $request->value;
        $method = $request->method;
        $otp = $request->otp;
        $country_code = $request->country_code;
        $currentTime = now()->format('Y-m-d h:i:s');

        if($method === "mobile")
        {
            $storedOtp = UserEmailLog::where('email',$value)
                ->where('country_code', $country_code)
                ->where('method', $method)
                ->where('otp_expires_at','>',$currentTime)
                ->first();
        }
        else
        {
            $storedOtp = UserEmailLog::where('email',$value)
                ->where('method', $method)
                ->where('otp_expires_at','>',$currentTime)
                ->first();
        }

        // OTP is invalid
        if (!$storedOtp) {
            return ResponseHelper::send(412, __('api.error_otp_expired'));
        }

        // Check if OTP matches
        if ((string)$storedOtp->otp !== (string)$otp) {
            return ResponseHelper::send(412, __('api.error_invalid_otp'));
        }

        if ($method === 'mobile') {
            $user->country_code = $country_code;
            $user->mobile = $value;
        } else {
            $user->email = $value;
        }
        $user->save();

        return ResponseHelper::send(200, __('api.success_otp_valid'));
    }

    // Update application language API
    public function updateLanguage(Request $request)
    {
        $request->validate([
            'language' => 'required|in:en,fr',
        ]);

        $user = $request->user();

        // Save preference
        $user->language = $request->language;
        $user->save();

        // Set locale for current request
        App::setLocale($request->language);

        return ResponseHelper::send(200, __('api.success_language_updated'), $user);
    }
}
