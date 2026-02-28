<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Http\Controllers\Controller;
use App\Models\Chat;
use App\Models\InfoSetting;
use App\Models\User;
use App\Services\ValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Polyfill\Intl\Idn\Info;

class ChatController extends ResponseController
{
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    // Send message & Create chat completed
    public function sendMessage(Request $request)
    {
        try {
            $this->directValidation([
                'receiver_id' => ['required','exists:users,id'],
                'message'     => ['required','string'],
            ]);

            $sender = $request->user();
            $receiverId = $request->receiver_id;
            $messageText = $request->message;

            // 🚫 Prevent sending message to self
            if ($sender->id === $receiverId) {
                return ResponseHelper::send(
                    412,
                    __('api.error_cannot_message_self')
                );
            }

            DB::transaction(function () use ($sender, $receiverId, $messageText, &$chat) {

                // 1️⃣ Save message
                $chat = Chat::create([
                    'sender_id'   => $sender->id,
                    'receiver_id' => $receiverId,
                    'message'     => $messageText,
                    'is_read'     => 0,
                ]);

                User::where('id', $receiverId)
                    ->update(['message_badges' => 1]);
            });

            // 3️⃣ Fetch updated badge count
            $badgeCount = User::where('id', $receiverId)->value('message_badges');

            // 4️⃣ Push payload
            $payload = [
                'user_id'        => $receiverId,
                'from_user_id'   => $sender->id,
                'full_name'      => $sender->first_name.' '.$sender->last_name,
                'profile_image'  => url($sender->profile_image),
                'push_type'      => 4,
                'push_title'     => $sender->first_name.' sent you a message',
                'push_message'   => $messageText,
                'badge'          => $badgeCount, // 🔥 important
                'object_id'      => 0,
            ];

            send_push($receiverId, $payload, true);

            return ResponseHelper::send(200, __('api.success_message_sent'), $chat);

        } catch (\Exception $e) {
            return ResponseHelper::send(412, __('api.error_something_went_wrong'));
        }
    }

    // Chat list completed
    public function chatList(Request $request)
    {
        try {
            $user = $request->user();
            $userId = $user->id;
            $limit = $request->limit ?? 10;
            $offset = $request->offset ?? 1;
            $search = $request->search;

            $chats = Chat::where(function ($q) use ($userId) {
                    $q->where('sender_id', $userId)
                    ->orWhere('receiver_id', $userId);
                })
                ->where(function ($q) use ($userId) {
                    $q->whereNull('deleted_by')
                    ->orWhereRaw('JSON_CONTAINS(deleted_by, ? ) = 0', ['['.$userId.']']);
                })
                ->orderBy('created_at', 'desc')
                ->get()
                ->groupBy(function ($chat) use ($userId) {
                    return $chat->sender_id == $userId ? $chat->receiver_id : $chat->sender_id;
                });

            $data = [];
            $hasUnread = false; // 🔥 IMPORTANT

            foreach ($chats as $otherUserId => $messages) {

                $otherUser = User::find($otherUserId);
                if (!$otherUser) {
                    continue;
                }

                if ($search && !str_contains(
                    strtolower($otherUser->first_name . ' ' . $otherUser->last_name),
                    strtolower($search)
                )) {
                    continue;
                }

                $lastMessage = $messages->sortByDesc('created_at')->first();

                $unreadCount = $messages->where('sender_id', $otherUserId)
                    ->where('receiver_id', $userId)
                    ->where('is_read', 0)
                    ->count();

                // 🔥 If ANY unread found
                if ($unreadCount > 0) {
                    $hasUnread = true;
                }

                $data[] = [
                    'user_id'       => $otherUser->id,
                    'name'          => empty($otherUser->nickname) ? ($otherUser->first_name . ' ' . $otherUser->last_name) : $otherUser->nickname,
                    'profile_image' => $otherUser->profile_image ?? '',
                    'last_message'  => $lastMessage->message,
                    'time'          => $lastMessage->created_at->locale('en')->diffForHumans(),
                    'unread_count'  => $unreadCount,
                ];
            }

            // 🔥 FINAL BADGE UPDATE (binary)
            User::where('id', $userId)->update([
                'message_badges' => $hasUnread ? 1 : 0
            ]);

            $paginatedData = array_slice($data, ($offset - 1) * $limit, $limit);
            if (empty($paginatedData)) {
                $paginatedData = [];
            }

            $info_settings = InfoSetting::where("type",'chat')
                ->where("status",'active')
                ->get();

            return ResponseHelper::send(
                200,
                __('api.success_chat_list_fetched'),
                $paginatedData,
                ['info_settings' => $info_settings]
            );

        } catch (\Exception $e) {
            return ResponseHelper::send(412, __('api.error_something_went_wrong'));
        }
    }

    // Chat history detail with a user completed
    public function chatHistory(Request $request)
    {
        try {
            $this->directValidation([
                'receiver_id' => ['required', 'exists:users,id'],
            ]);

            $receiver_id = $request->receiver_id;
            $user = $request->user();
            $userID = $user->id;

            // 🔥 1️⃣ Mark messages as read INSTANTLY
            Chat::where('sender_id', $receiver_id)
                ->where('receiver_id', $userID)
                ->where('is_read', 0)
                ->where(function ($q) use ($userID) {
                    $q->whereNull('deleted_by')
                    ->orWhereRaw('JSON_CONTAINS(deleted_by, ?) = 0', ['[' . $userID . ']']);
                })
                ->update(['is_read' => 1]);

            $this->updateMessageBadge($userID);

            // Fetch chat history where current user is involved & hasn't deleted the chat
            $chatDetail = Chat::where(function ($query) use ($userID, $receiver_id) {
                    $query->where('sender_id', $userID)
                        ->where('receiver_id', $receiver_id);
                })
                ->orWhere(function ($query) use ($userID, $receiver_id) {
                    $query->where('sender_id', $receiver_id)
                        ->where('receiver_id', $userID);
                })
                ->where(function ($q) use ($userID) {
                    $q->whereNull('deleted_by')
                    ->orWhereRaw('JSON_CONTAINS(deleted_by, ?) = 0', ['[' . $userID . ']']);
                })
                ->orderBy('created_at', 'asc') // Oldest first
                ->get();

            // Format response
            $messages = [];
            foreach ($chatDetail as $chat) {
                $messages[] = [
                    'id'          => $chat->id,
                    'sender_id'   => $chat->sender_id,
                    'receiver_id' => $chat->receiver_id,
                    'message'     => $chat->message,
                    'is_read'     => $chat->is_read,
                    // 'time'        => $chat->created_at->locale('en')->diffForHumans(),
                    'time'        => $chat->created_at,
                ];
            }

            return ResponseHelper::send(200, __('api.success_chat_history_fetched'), $messages);

        } catch (\Exception $e) {
            return ResponseHelper::send(412, __('api.error_something_went_wrong'));
        }
    }

    // Delete chat completed
    public function deleteChat(Request $request)
    {
        try {
            $user = $request->user();
            $userId = $user->id;
            $receiver_id = $request->receiver_id;

            $chats = Chat::where(function ($q) use ($userId, $receiver_id) {
                    $q->where('sender_id', $userId)->where('receiver_id', $receiver_id);
                })
                ->orWhere(function ($q) use ($userId, $receiver_id) {
                    $q->where('sender_id', $receiver_id)->where('receiver_id', $userId);
                })
                ->get();

            foreach ($chats as $chat) {
                $deletedBy = $chat->deleted_by ?? [];

                if (!is_array($deletedBy)) {
                    $deletedBy = json_decode($deletedBy, true);
                }

                if (!in_array($userId, $deletedBy)) {
                    $deletedBy[] = $userId;
                }

                $chat->deleted_by = $deletedBy;
                $chat->save();
            }

            return ResponseHelper::send(200, __('api.success_chat_deleted'));

        } catch (\Exception $e) {
            return ResponseHelper::send(412, __('api.error_something_went_wrong'));
        }
    }

    private function updateMessageBadge($userId)
    {
        $hasUnread = Chat::where('receiver_id', $userId)
            ->where('is_read', 0)
            ->where(function ($q) use ($userId) {
                $q->whereNull('deleted_by')
                ->orWhereRaw('JSON_CONTAINS(deleted_by, ?) = 0', ['['.$userId.']']);
            })
            ->exists();

        User::where('id', $userId)->update([
            'message_badges' => $hasUnread ? 1 : 0
        ]);
    }
}
