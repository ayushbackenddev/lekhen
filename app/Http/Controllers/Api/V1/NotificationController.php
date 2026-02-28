<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\ValidationService;
use Illuminate\Http\Request;

class NotificationController extends ResponseController
{
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    // Notification on/off API
    public function notificationPreference(Request $request)
    {
        $this->directValidation([
            'notification' => ['required'],
        ]);

        $user = $request->user();
        $user_id = $user->id;
        $notificationStatus = $request->notification;

        $user = User::findOrFail($user_id);
        $user->notification = $notificationStatus;
        $user->save();

        return ResponseHelper::send(200, __('api.success_notification_preference_updated'), $this->get_user_data($token=null));
    }

    // Notification list API
    Public function notificationList(Request $request)
    {
        $user = $request->user();
        $user_id = $user->id;
        $limit = $request->limit ?? 50;
        $offset = $request->offset ?? 1;

        return ResponseHelper::send(200, __('api.success_notification_list'), $this->get_notification_list($user_id,$limit,$offset));
    }
}
