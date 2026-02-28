<?php

use App\Helpers\ResponseHelper;
use App\Models\ActivityLog;
use App\Models\Bid;
use App\Models\Device;
use App\Models\Notification;
use App\Models\Product;
use App\Models\PushLog;
use App\Models\User;
use App\Models\UserEmailLog;
use App\Models\UserSubscription;
use App\Models\Wallet;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

if (!function_exists('get_constants')) {
    function get_constants($name)
    {
        return config('constants.' . $name);
    }
}

// generating username
if (!function_exists('generateUsername')) {
    function generateUsername($name)
    {
        // Convert the name to a URL-friendly version
        $baseUsername = Str::slug($name);

        // Step 1: Check if username exists
        $username = $baseUsername;
        $counter = 1;

        // Step 2: Append a number to make it unique if needed
        while (User::where('username', $username)->exists()) {
            $username = $baseUsername . $counter;
            $counter++;
        }
        return $username;
    }
}

// get token from header
if (!function_exists('get_header_auth_token')) {
    function get_header_auth_token()
    {
        $full_token = request()->header('VAuthorization');
        return (substr($full_token, 0, 7) === 'Bearer ') ? substr($full_token, 7) : null;
    }
}

// check file is exist or not
if (!function_exists('checkFileExist')) {
    function checkFileExist($path = '', $no_image = 'no_image')
    {
        if (!empty($path) && file_exists(public_path($path))) {
            $url = url($path);  // This will return the full URL
        } else {
            if ($no_image == 'no_user_image') {
                $url = url('default/no_user_image.png');
            } else {
                $url = url('default/'.$no_image.'.png');
            }
        }
        return $url;
    }
}

// uploading a single file
if (!function_exists('upload_file')) {
    function upload_file($file_name = "", $path = "")
    {
        $file = "";
        $request = \request();

        // Check if file exists and path is provided
        if ($request->hasFile($file_name) && $path) {
            $path = config('constants.upload_paths.' . $path, 'default/path'); // Fallback in case config is not set
            $file = $request->file($file_name)->store($path, config('constants.upload_type', 'public'));
        } else {
            echo 'Provide Valid Const from web controller';
            die();
        }
        return $file;
    }
}

// unlink a file
if (!function_exists('un_link_file')) {
    function un_link_file($image_name = "")
    {
        $result = true; // Default to success
        if (!empty($image_name)) {
            try {
                // Get base URL and default images
                $default_url = URL::to('/');
                $default_images = config('constants.default');
                $file_name = str_replace($default_url, '', $image_name);
                $default_image_list = is_array($default_images) ? str_replace($default_url, '', array_values($default_images)) : [];
                if (!in_array($file_name, $default_image_list)) {
                    Storage::disk(get_constants('upload_type'))->delete($file_name);
                }
            } catch (Exception $exception) {
                // Log the exception for debugging
                Log::error('File Deletion Error: ' . $exception->getMessage());

                // Set result to false on failure
                $result = false;
            }
        } else {
            // If image name is empty, log and return a failure message
            Log::warning('Empty file name provided to un_link_file function');
            $result = false;
        }
        return $result;
    }
}

// get route name
if (!function_exists('get_dashboard_route_name')) {
    function get_dashboard_route_name()
    {
        $user = Auth::user();

        if ($user && $user->type == 'admin') {
            $name = 'admin.dashboard';
        }

        if ($user && $user->type == 'sub-admin') {
            $userPermissions = $user->getPermissionNames();

            foreach ($userPermissions as $perm => $route) {
                return $route;
            }
        }
        return $name;
    }
}

if (!function_exists('genUniqueStr')) {
    function genUniqueStr($table, $field = null, $length = 10, $prefix = null, $isAlphaNum = false)
    {
        // Define character sets
        $numeric = range(0, 9);
        $alpha = array_merge(range('a', 'z'), range('A', 'Z'));

        // Create character pool
        $characters = $numeric;
        if ($isAlphaNum) {
            $characters = array_merge($characters, $alpha);
        }

        $maxLen = max($length - strlen($prefix), 0);
        $attempts = 0;
        $token = '';

        do {
            $token = $prefix;

            // Generate token
            for ($i = 0; $i < $maxLen; $i++) {
                $token .= $characters[array_rand($characters)];
            }

            $attempts++;
            // Add a limit to prevent infinite loop (e.g., 10 attempts)
            if ($attempts > 10) {
                throw new Exception("Unable to generate a unique string after multiple attempts.");
            }

        } while (isTokenExist($token, $table, $field));
        return $token;
    }
}

// check if token is exist or not
if (!function_exists('isTokenExist')) {
    function isTokenExist($token, $table, $field)
    {
        return !empty($token) && DB::table($table)->where($field, $token)->exists();
    }
}

if (!function_exists('flash_session')) {
    function flash_session($type = '', $value = "")
    {
        session()->flash('message', ['type' => $type, 'text' => $value]);
    }
}

if (!function_exists('get_error_html')) {
    function get_error_html($error)
    {
        $content = '';
        if ($error->any() !== null && $error->any()) {
            foreach ($error->all() as $value) {
                flash_session('error', $value);
            }
        }
        return $content;
    }
}

if (! function_exists('is_active_module')) {
    function is_active_module($routes)
    {
        return in_array(Route::currentRouteName(), $routes) ? 'mm-active' : '';
    }
}

if (! function_exists('echo_extra_for_site_setting')) {
    function echo_extra_for_site_setting($extra = "")
    {
        $attributes = '';

        // Decode the extra attributes if JSON is valid
        $extraData = json_decode($extra, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($extraData)) {
            foreach ($extraData as $key => $value) {
                // Escape attribute name and value to prevent XSS
                $attributes .= htmlspecialchars($key) . '="' . htmlspecialchars($value) . '" ';
            }
        }
        return $attributes;
    }
}

if (! function_exists('get_fancy_box_html')) {
    function get_fancy_box_html($imagePath, $class = "avatar-sm")
    {
        if (!$imagePath) {
            return '';
        }

        return '<a data-fancybox="" href="' . $imagePath . '">
                <img class="img-thumbnail ' . $class . '" src="' . $imagePath . '" alt="No Image">
            </a>';
    }
}

if (! function_exists('get_generate_switch')) {
    function get_generate_switch($status, $id, $route)
    {
        $checked = $status == 'active' ? 'checked' : '';
        return '<div class="form-check form-switch form-switch-md mb-3" dir="ltr">
                    <input class="form-check-input status-switch" type="checkbox" id="SwitchCheckSizemd_' . $id . '" data-id="' . $id . '" data-url="' . $route . '" ' . $checked . '>
                </div>';
    }
}

if (! function_exists('get_generate_bid_switch')) {
    function get_generate_bid_switch($status, $id, $route)
    {
        $checked = $status == 'yes' ? 'checked' : '';
        return '<div class="form-check form-switch form-switch-md mb-3" dir="ltr">
                    <input class="form-check-input status-switch-bid" type="checkbox" id="BidSwitchCheckSizemd_' . $id . '" data-id="' . $id . '" data-url="' . $route . '" ' . $checked . '>
                </div>';
    }
}

// checking checked & generation division
if (! function_exists('get_check_status')) {
    function get_check_status($status, $id, $route)
    {
        $checked = $status == 0 ? 'checked' : '';
        return '<div class="form-check form-switch form-switch-md mb-3" dir="ltr">
                    <input class="form-check-input status-switch" type="checkbox" id="SwitchCheckSizemd_' . $id . '" data-id="' . $id . '" data-url="' . $route . '" ' . $checked . '>
                </div>';
    }
}

// generating auction buttons
if (! function_exists('generate_actions_buttons')) {
    function generate_actions_buttons($params = [], $module = null, $extra = [], $target = false)
    {
        $user = auth()->user();
        $operation = '';
        $targetAttr = $target ? 'target="_blank"' : '';

        $actions = [
            'edit' => [
                'icon' => 'mdi mdi-pencil',
                'class' => 'btn btn-sm btn-outline-success waves-effect waves-light btnEdit',
                'title' => 'Edit'
            ],
            'view' => [
                'icon' => 'mdi mdi-eye',
                'class' => 'btn btn-sm btn-outline-primary waves-effect waves-light btnView',
                'title' => 'View'
            ],
            'delete' => [
                'icon' => 'mdi mdi-trash-can',
                'class' => 'btn btn-sm btn-outline-danger waves-effect waves-light btnDelete',
                'title' => 'Delete',
                'data-confirm' => 'Are you sure you want to delete this item?',
            ]
        ];

        foreach ($actions as $action => $details) {
            // Check if URL for action exists
            if (!isset($params['url'][$action])) {
                continue;
            }

            // Permission check
            $hasPermission = false;

            if ($user->type == 'sub-admin') {
                $check_action = $action;

                if ($check_action === 'view') {
                    $check_action = 'show';
                }

                if ($check_action === 'delete') {
                    $primaryPermission   = 'admin' . '.' . $module . '.destroy';
                    $fallbackPermission  = 'admin' . '.' . $module . '.delete';
                } else {
                    $primaryPermission = 'admin' . '.' . $module . '.' . $check_action;
                    $fallbackPermission = null;
                }

                $hasPermission = $user->can($primaryPermission);

                // 🔁 Fallback if primary not found / not allowed
                if (! $hasPermission && $fallbackPermission) {
                    $hasPermission = $user->can($fallbackPermission);
                }
            } elseif ($module) {
                $hasPermission = true;
            }

            if ($hasPermission) {
                $operation .= sprintf(
                    '<a title="%s" href="%s" data-id="%s" class="font-size-14 me-2 %s" %s>
                        <i class="%s"></i>
                    </a>',
                    $details['title'],
                    $params['url'][$action],
                    $params['id'],
                    $details['class'],
                    $targetAttr,
                    $details['icon']
                );
            }
        }

        if (count($extra) > 0) {
            foreach ($extra as $key => $value) {
                $btn_id = "";
                $onclick = "";
                $data_type = "";
                $title = "";
                if (isset($value['title']) && !empty($value['title'])) {
                    $title = $value['title'];
                }
                if (!empty($value['btn_id'])) {
                    $btn_id = "id='" . $value['btn_id'] . "'";
                }
                if (!empty($value['onclick'])) {
                    $onclick = "onclick='" . $value['onclick'] . "'";
                }
                if (array_key_exists('data_type', $value) && !empty($value['data_type'])) {
                    $data_type = "data-type='" . $value['data_type'] . "'";
                }
                if (empty($value['btn_type'])) {
                    if (empty($value['btn_modal']))
                        $operation .= '<button  title="' . $title . '" data-url="' . $value['url'] . '" ' . $data_type . ' data-id="' . $value['data_id'] . '" ' . $btn_id . ' ' . $onclick . ' class="btn_space ' . $value['btn_class'] . ' btn-xs">' . $value['btn_name'] . '</button>';
                    else
                        $operation .= '<button type="button" class="btn_space ' . $value['btn_class'] . ' btn-xs" data-toggle="modal" ' . $btn_id . ' ' . $onclick . ' data-target="#' . $value['modal_id'] . '">' . $value['btn_name'] . '</button>';
                } else {
                    $operation .= '<a  title="' . $title . '" href="' . $value['url'] . '" data-id="' . $value['data_id'] . '" class="btn btn-sm btn-clean btn-icon btn-icon-md">
               ' . $value['btn_icon'] . '
            </a>';
                }
                //with icon button
            }
        }
        return $operation;
    }
}

if (! function_exists('get_badge_html')) {
    function get_badge_html($status)
    {
        if ($status == 'active') {
            $badge = '<span class="badge bg-success">'.ucfirst($status).'</span>';
        } else if ($status == 'inactive') {
            $badge = '<span class="badge bg-danger">'.ucfirst($status).'</span>';
        } else {
            $badge = '<span class="badge bg-primary">'.ucfirst($status).'</span>';
        }
        return $badge;
    }
}

if (!function_exists('register_user_email')) {
    function register_user_email($email,$method){
        // Check if environment is local
        if (app()->environment('local')) {
            // Static OTP for local environment (development)
            $otp = 123456;
        } else {
            // Random OTP for production/live environment
            $otp = rand(111111, 999999);
        }

        // Update or create user email log entry
        $user = UserEmailLog::updateOrCreate(
            [
                'email'  => $email,
                'method' => $method,
            ],
        );

        if ($user) {
            // Update OTP and timestamp
            $user->update([
                'otp' => $otp,
                'otp_expires_at' => now()->addMinutes(10),
            ]);

            // Temperory
                return $otp;
            // Temperory

            // // Send OTP email
            // Mail::to($user->email)->send(new User_Password_Send_OTP_Mail($otp));

            // return true;
        }
        return false;
    }
}

// send otp into whatsapp
if (!function_exists('send_otp_whatsapp')) {
    function send_otp_whatsapp($country_code,$number,$method)
    {
        try {
            // Check if environment is local
            if (app()->environment('local')) {
                // Static OTP for local environment (development)
                $otp = 123456;
            } else {
                // Random OTP for production/live environment
                $otp = rand(111111, 999999);
            }

            // Update or create user email log entry
            $user = UserEmailLog::updateOrCreate(
                [
                    'country_code' => $country_code,
                    'email'  => $number,
                    'method' => $method,
                ],
            );

            if ($user) {
                // Update OTP and timestamp
                $user->update([
                    'otp' => $otp,
                    'otp_expires_at' => now()->addMinutes(10),
                ]);

                return $otp;
            }

            // // Example with Twilio
            // $sid    = env('TWILIO_SID');
            // $token  = env('TWILIO_AUTH_TOKEN');
            // $from   = 'whatsapp:' . env('TWILIO_WHATSAPP_FROM'); // Your Twilio WhatsApp number

            // $twilio = new \Twilio\Rest\Client($sid, $token);

            // $twilio->messages->create(
            //     "whatsapp:+91{$number}", // destination number with country code
            //     [
            //         "from" => $from,
            //         "body" => "Your OTP for login is: $otp"
            //     ]
            // );

            // return ['otp' => $otp, 'via' => 'whatsapp']; // Only for development, remove OTP in production
        } catch (\Exception $e) {
            Log::error("WhatsApp OTP send failed: " . $e->getMessage());
            return false;
        }
    }
}

// send otp into mobile
if (!function_exists('send_otp_mobile')) {
    function send_otp_mobile($country_code,$mobile,$method)
    {
        try {
            // Check if environment is local
            if (app()->environment('local')) {
                // Static OTP for local environment (development)
                $otp = 123456;
            } else {
                // Random OTP for production/live environment
                $otp = rand(111111, 999999);
            }

           // Update or create user email log entry
            $user = UserEmailLog::updateOrCreate(
                [
                    'country_code' => $country_code,
                    'email'  => $mobile,
                    'method' => $method,
                ],
            );

            if ($user) {
                // Update OTP and timestamp
                $user->update([
                    'otp' => $otp,
                    'otp_expires_at' => now()->addMinutes(10),
                ]);

                return $otp;
            }

            // // Example API call (you can replace with actual SMS API provider)
            // $message = "Your OTP for login is: $otp";
            // $apiKey  = env('SMS_API_KEY');
            // $sender  = env('SMS_SENDER_ID');

            // $params = [
            //     'authkey' => $apiKey,
            //     'mobiles' => $mobile,
            //     'message' => $message,
            //     'sender'  => $sender,
            //     'route'   => 4,
            //     'country' => '91'
            // ];

            // $client = new \GuzzleHttp\Client();
            // $response = $client->get('https://api.msg91.com/api/sendhttp.php', [
            //     'query' => $params
            // ]);

            // // Optionally validate the response
            // return ['otp' => $otp, 'via' => 'mobile']; // Only for development, remove OTP in production
        } catch (\Exception $e) {
            Log::error("Mobile OTP send failed: " . $e->getMessage());
            return false;
        }
    }
}

// Format rating
if (!function_exists('format_rating')) {
    function format_rating($rating)
    {
        return number_format((float) $rating ?: 0, 1, '.', '');
    }
}

// fetching total wallet balance
if (!function_exists('getWalletBalance')) {
    function getWalletBalance($user_id) {
        $credit = Wallet::where('user_id', $user_id)->where('type', 1)->sum('amount');
        $debit = Wallet::where('user_id', $user_id)->where('type', 0)->sum('amount');
        return $credit - $debit;
    }
}


// Push Notification
if (!function_exists('send_push')) {
    function send_push($user_id = 0, $data = [], $notification_entry = false)
    {
        $user = User::where('id',$user_id)->first();

        if($user->notification==1) {
            $main_name = defined('site_name') ? site_name : env('APP_NAME');
            $push_data = [
                'user_id' => (string) $user_id,
                'from_user_id' => isset($data['from_user_id']) ? (string)$data['from_user_id'] : null,
                'full_name' => (isset($data['push_type']) && $data['push_type'] == 4 && isset($data['full_name']))
                    ? (string)$data['full_name']
                    : '',

                'profile_image' => (isset($data['push_type']) && $data['push_type'] == 4 && isset($data['profile_image']))
                    ? (string)$data['profile_image']
                    : '',
                'sound' => 'default',
                'push_type' => isset($data['push_type']) ? (string)$data['push_type'] : '0',
                'push_title' => $data['push_title'] ?? $main_name,
                'push_message' => $data['push_message'] ?? "",
                'object_id' => isset($data['object_id']) ? (string)$data['object_id'] : null,
                'extra' => isset($data['extra']) ? json_encode($data['extra'], true) : null
            ];

            $fcm_config_file = config('constants.firebase_credentials');

            $extra = [
                'title' => [],
                'message' => [],
            ];

            $push_data['extra'] = json_encode($extra);

            if ($fcm_config_file && file_exists($fcm_config_file)) {
                $credentials = json_decode(file_get_contents($fcm_config_file), true);
                if ($push_data['user_id'] !== $push_data['from_user_id']) {
                    $get_user_tokens = Device::get_user_tokens($user_id);
                    if (count($get_user_tokens)) {
                        foreach ($get_user_tokens as $value) {
                            $push_status = "Sent";
                            try {
                                $device_token = $value['device_token'];
                                if ($device_token) {
                                    $url = 'https://fcm.googleapis.com/v1/projects/' . $credentials['project_id'] . '/messages:send';
                                    $token = getAccessToken($credentials);
                                    $headers = [
                                        "Authorization: Bearer $token",
                                        'Content-Type: application/json'
                                    ];
                                    $payload = [
                                        'token' => $device_token,
                                        'notification' => [
                                            'title' => $push_data['push_title'],
                                            'body' => $push_data['push_message'],
                                        ],
                                        'data' => $push_data,
                                    ];
                                    $ch = curl_init();
                                    curl_setopt_array($ch, array(
                                        CURLOPT_URL => $url,
                                        CURLOPT_POST => true,
                                        CURLOPT_HTTPHEADER => $headers,
                                        CURLOPT_RETURNTRANSFER => true,
                                        CURLOPT_SSL_VERIFYPEER => false,
                                        CURLOPT_POSTFIELDS => json_encode(['message' => $payload]),
                                    ));
                                    $result = curl_exec($ch);
                                    if (curl_errno($ch)) {
                                        $push_status = 'Curl Error:' . curl_error($ch);
                                    }
                                    curl_close($ch);
                                    if (config('constants.push_log')) {
                                        PushLog::add_log($user_id, $push_data['from_user_id'], $push_data['push_type'], $push_status, json_encode($push_data), $result);
                                    }
                                } else {
                                    PushLog::add_log($user_id, $push_data['from_user_id'], $push_data['push_type'], "Token Is empty");
                                }
                            } catch (Exception $e) {
                                // dd($e->getMessage());
                                if (config('constants.push_log')) {
                                    PushLog::add_log($user_id, $push_data['from_user_id'], $push_data['push_type'], $e->getMessage());
                                }
                            }
                        }
                    } else {
                        if (config('constants.push_log')) {
                            PushLog::add_log($user_id, $push_data['from_user_id'], $push_data['push_type'], "Users Is not A Login With app");
                        }
                    }
                    if ($notification_entry) {
                        Notification::create([
                            'user_id' => $push_data['user_id'],
                            'from_user_id' => $push_data['from_user_id'],
                            'push_type' => $push_data['push_type'],
                            'title' => $push_data['push_title'],
                            'message' => $push_data['push_message'],
                            'object_id' => $data['object_id'] ?? null,
                            'extra' => (isset($data['extra']) && !empty($data['extra'])) ? json_encode($data['extra']) : null,
                        ]);
                    }
                } else {
                    if (config('constants.push_log')) {
                        PushLog::add_log($user_id, $push_data['from_user_id'], $push_data['push_type'], "User Cant Sent Push To Own Profile.");
                    }
                }
            } else {
                if (config('constants.push_log')) {
                    PushLog::add_log($user_id, $push_data['from_user_id'], $push_data['push_type'], "FCM config file not found");
                }
            }
        }
    }
}

if (!function_exists('getAccessToken')) {
    function getAccessToken($serviceAccountPath)
    {
        $client = new \Google\Client();
        $client->setAuthConfig($serviceAccountPath);
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
        $client->useApplicationDefaultCredentials();
        $token = $client->fetchAccessTokenWithAssertion();
        return $token['access_token'];
    }

    function sendNotification($userId, $title, $message, $objectId = null)
    {
        if (!$userId) {
            return;
        }

        try {
            // push_type: you can change numeric codes to your own mapping
            $data = [
                'push_title' => $title,
                'push_message' => $message,
                'push_type' => 1, // default type for auction notifications; change as needed
                'object_id' => $objectId,
                'from_user_id' => 1, // set if needed
            ];

            // send_push($user_id = 0, $data = [], $notification_entry = false)
            if (function_exists('send_push')) {
                send_push($userId, $data, true);
            } else {
                // fallback: log to DB notifications table if helper missing
                Notification::create([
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
    function notifyAllUsers(Product $product, $title, $message)
    {
        $userIds = Bid::where('product_id', $product->id)
            ->pluck('user_id')
            ->unique()
            ->filter() // remove nulls
            ->values();

        foreach ($userIds as $userId) {
            sendNotification($userId, $title, $message, $product->id);
        }
    }

    function number_to_dec($number = "", $show_number = 2, $separated = '.', $thousand_separator = "")
    {
        return number_format($number, $show_number, $separated, $thousand_separator);
    }

    function AndroidSubsNotification()
    {
        Log::info("success Lekhan=====================================");
        try {
            $data = request("message");
            Log::info($data);
            if ($data) {
                $decoded = json_decode(base64_decode($data['data']), true);

                if (isset($decoded['subscriptionNotification'])) {
                    $subscriptionStatus = subscriptionStatus();
                    $notificationType = $subscriptionStatus[$decoded['subscriptionNotification']["notificationType"] - 1];
                    $purchaseToken = $decoded['subscriptionNotification']["purchaseToken"];
                    $packageName = $decoded['packageName'];
                    $subscriptionId = $decoded['subscriptionNotification']['subscriptionId'];

                    $client = new \Google\Client();
                    $client->setAuthConfig(public_path('vibely.json'));
                    $client->AddScope(Google_Service_AndroidPublisher::ANDROIDPUBLISHER);

                    $androidPublisherService = new Google_Service_AndroidPublisher($client);
                    $subscription = $androidPublisherService->purchases_subscriptions->get($packageName, $subscriptionId, $purchaseToken);
                    // TestInApp::create([
                    //     'subscription' => json_encode($subscription, true),
                    //     'purchase_token' => $purchaseToken,
                    //     'notification_type' => $notificationType,
                    // ]);
                    Log::info("notificationType =========> ". $notificationType);
                    Log::info("purchaseToken =========> ". $purchaseToken);
                    Log::info("subscriptionId =========> ". $subscriptionId);

                    if ($subscription) {
                        UserSubscription::checkSubscription($subscription, $purchaseToken, $notificationType);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error($e->getMessage(), $e->getTrace());
        }
        return TRUE;
    }

    function subscriptionStatus()
    {
        return ["SUBSCRIPTION_RECOVERED",
            "SUBSCRIPTION_RENEWED",
            "SUBSCRIPTION_CANCELED",
            "SUBSCRIPTION_PURCHASED",
            "SUBSCRIPTION_ON_HOLD",
            "SUBSCRIPTION_IN_GRACE_PERIOD",
            "SUBSCRIPTION_RESTARTED",
            "SUBSCRIPTION_PRICE_CHANGE_CONFIRMED",
            "SUBSCRIPTION_DEFERRED",
            "SUBSCRIPTION_PAUSED",
            "SUBSCRIPTION_PAUSE_SCHEDULE_CHANGED",
            "SUBSCRIPTION_REVOKED",
            "SUBSCRIPTION_EXPIRED"];
    }

    function appleJWSDecoder()
    {
        Log::info("IOS success cosmos=====================================");
        $pem = file_get_contents(public_path('apple_root.pem'));
        $header_payload_secret = explode('.', request("signedPayload"));
        //dd($header_payload_secret);
        //------------------------------------------
        // Header
        //------------------------------------------
        //dd($header_payload_secret);
        $header = json_decode(base64_decode($header_payload_secret[0]));
        //dd($header);
        // TestInApp::create([
        //     'subscription' => '11',
        //     'purchase_token' => '22',
        //     'notification_type' => json_encode($header),
        // ]);

        $algorithm = $header->alg;
        $x5c = $header->x5c; // array
        $certificate = $x5c[0];
        $intermediate_certificate = $x5c[1];
        $root_certificate = $x5c[2];
        Log::info("certificate  ======> ".$certificate);

        $certificate =
            "-----BEGIN CERTIFICATE-----\n"
            . $certificate
            . "\n-----END CERTIFICATE-----";

        $intermediate_certificate =
            "-----BEGIN CERTIFICATE-----\n"
            . $intermediate_certificate
            . "\n-----END CERTIFICATE-----";

        $root_certificate =
            "-----BEGIN CERTIFICATE-----\n"
            . $root_certificate
            . "\n-----END CERTIFICATE-----";

        Log::info("root certificate  ======> ".$root_certificate);
        //------------------------------------------
        // Verify the notification request
        //------------------------------------------
        //dd(openssl_x509_verify($intermediate_certificate, $root_certificate));
        if (openssl_x509_verify($intermediate_certificate, $root_certificate) != 1) {
            echo 'Intermediate and Root certificate do not match';
            exit;
        }
        //dd(openssl_x509_verify($root_certificate, $pem));
        // Verify again with Apple root certificate
        if (openssl_x509_verify($root_certificate, $pem) == 1) {
            //------------------------------------------
            // Payload
            //------------------------------------------
            // https://developer.apple.com/documentation/appstoreservernotifications/notificationtype
            // https://developer.apple.com/documentation/appstoreservernotifications/subtype
            $payload = json_decode(base64_decode($header_payload_secret[1]));

            //Log::info("IOS PAYLOAD =====================================>".$payload);
            //dd($payload);
            $notificationType = $payload->notificationType;
            $subtype = $payload->subtype ?? '';

            $transactionInfo = $payload->data->signedTransactionInfo;
            $signedRenewalInfo = $payload->data->signedRenewalInfo;

            $ti = explode('.', $transactionInfo);
            $si = explode('.', $signedRenewalInfo);
            //dd($si);
            $data = json_decode(base64_decode($ti[1]));
            $sdata = json_decode(base64_decode($si[1]));
            //dd($data);

            if ($notificationType && $payload) {
                $transactionInfo = $payload->data->signedTransactionInfo;
                $ti = explode('.', $transactionInfo);

                $data = json_decode(base64_decode($ti[1]));
                //dd();
                // TestInApp::create([
                //         'subscription' => json_encode($data),
                //         'purchase_token' => json_encode($sdata),
                //         'notification_type' => $notificationType,
                //     ]);
                UserSubscription::CheckIOSSubscription($notificationType, $data, $sdata);
            }
        } else {
            Log::error("\nHeader is not valid");
        }
        // } catch (Exception $exception) {
        //     Log::error($exception->getMessage(), $exception->getTrace());
        //     exit;
        // }
    }

    function checker()
    {
        try {
            $client = new \Google\Client();
            $client->setAuthConfig(storage_path('app/public/couponclub-app-263006dd3a08.json'));
            $client->AddScope(Google_Service_AndroidPublisher::ANDROIDPUBLISHER);

            $postBody = new Google_Service_AndroidPublisher_SubscriptionPurchasesAcknowledgeRequest();
            $postBody->setDeveloperPayload("");

            $androidPublisherService = new Google_Service_AndroidPublisher($client);

            $subscription = $androidPublisherService->purchases_subscriptions->get(
                "com.app.couponclub",
                "discount_monthly_trail",
                "nlpajbpgnfklffbohhciblaa.AO-J1Ox7x8y1PDyREfR_C99D447N9ylZdLlRvbnKrXpzEhm0zr6pQLS94OAuLoTkQ_MTLds3uWJ1AtPUGnZAAGMLU2pbEeN_5Q"
            );
            // TestInApp::create([
            //     'subscription' => json_encode($subscription, true),
            // ]);
            $purchaseToken = (string)'fajloffebdfophpjfplikmih.AO-J1Ox7uygWphSfekoc6HhHaSTweVWPvfU1cw2vSPsNv_SJy-ScXrJvo6_AOLBcI1vshfEQudOAHhuPeFp_67Q3c8nMHU3-0w';
            $order = UserSubscription::with(['user'])->where('status', 'active')
                ->where("purchase_token", $purchaseToken)
                ->latest("id")
                ->first();

        } catch (Exception $exception) {
            Log::error($exception->getMessage(), $exception->getTrace());
            exit;
        }
    }

    function validateReceipt(string $receiptData)
    {
        $sandboxUrl = 'https://sandbox.itunes.apple.com/verifyReceipt';
        $productionUrl = 'https://buy.itunes.apple.com/verifyReceipt';
        $payload = [
            'receipt-data' => $receiptData,
            // If you have an Apple shared secret (for auto-renewing subs), include it here:
            'password' => "951c6e519e1446448df23324d6733992",
        ];

        // First try production
        $response = Http::post($productionUrl, $payload);
        $body = $response->json();

        // If receipt is from sandbox, Apple will tell us (status code 21007)
        if ($body['status'] === 21007) {
            $response = Http::post($sandboxUrl, $payload);
            $body = $response->json();
        }
        return $body;
    }

    function new_genUniqueStr($prefix = '', $length = 10, $table="", $field="", $isAlphaNum = false)
    {
        $arr = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0'];
        if ($isAlphaNum) {
            $arr = array_merge($arr, array(
                // 'a', 'b', 'c', 'd', 'e', 'f',
                // 'g', 'h', 'i', 'j', 'k', 'l',
                // 'm', 'n', 'o', 'p', 'r', 's',
                // 't', 'u', 'v', 'x', 'y', 'z',
                'A', 'B', 'C', 'D', 'E', 'F',
                'G', 'H', 'I', 'J', 'K', 'L',
                'M', 'N', 'O', 'P', 'R', 'S',
                'T', 'U', 'V', 'X', 'Y', 'Z'));
        }
        $token = $prefix;
        $maxLen = max(($length - strlen($prefix)), 0);
        for ($i = 0; $i < $maxLen; $i++) {
            $index = rand(0, count($arr) - 1);
            $token .= $arr[$index];
        }
        if (isTokenExist($token, $table, $field)) {
            return new_genUniqueStr($prefix, $length, $table, $field, $isAlphaNum);
        } else {
            return $token;
        }
    }

    function logActivity($module, $action, $description = null, $userId = null) {
        ActivityLog::create([
            'module' => $module,
            'action' => $action,
            'description' => $description,
            'user_id' => $userId,
            'admin_id' => auth()->id(),
            'ip_address' => request()->ip()
        ]);
    }
}
