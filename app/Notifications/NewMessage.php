<?php
namespace App\Notifications;

use App\Models\Message;
use Illuminate\Notifications\Notification;

class NewMessage extends Notification
{
    public function __construct(private Message $message) {}

    public function via(object $notifiable): array { return ['database']; }

    public function toArray(object $notifiable): array
    {
        return ['message_id' => $this->message->id, 'sender_id' => $this->message->sender_id];
    }
}
