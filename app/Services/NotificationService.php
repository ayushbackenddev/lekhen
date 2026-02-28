<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    /**
     * Store in-app notification (DB based)
     */
    public static function send($userId, $title, $message)
    {
        if (!$userId) {
            return false;
        }

        // Save in database
        Notification::create([
            'user_id' => $userId,
            'title'   => $title,
            'message' => $message,
        ]);

        return true;
    }
}
