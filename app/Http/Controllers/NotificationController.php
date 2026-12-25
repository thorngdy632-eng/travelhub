<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function summary(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()->latest()->limit(6)->get();
        $senderIds = $notifications
            ->map(fn ($notification) => (int) data_get($notification->data, 'sender_id'))
            ->filter()
            ->unique()
            ->values();
        $senders = User::whereIn('id', $senderIds)->pluck('name', 'id');

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'notifications' => $notifications->map(function ($notification) use ($senders) {
                $senderId = (int) data_get($notification->data, 'sender_id');
                $senderName = $senders[$senderId] ?? null;

                return [
                    'id' => $notification->id,
                    'sender_id' => $senderId,
                    'sender_name' => $senderName,
                    'label' => $senderName
                        ? __(':name sent you a message', ['name' => $senderName])
                        : __('New message'),
                    'time' => $notification->created_at->diffForHumans(),
                    'read' => $notification->read_at !== null,
                    'url' => $senderId ? route('chat.show', $senderId) : route('chat.index'),
                ];
            })->values(),
        ]);
    }
}
