<?php
namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class MessageRead implements ShouldBroadcastNow
{
    public function __construct(public int $readerId, private int $senderId) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('user.'.$this->senderId)];
    }
}
