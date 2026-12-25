<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    public function create(User $user, User $receiver): bool
    {
        return ! $user->is($receiver);
    }

    public function forward(User $user, Message $message): bool
    {
        return $user->isAdmin() || $user->id === $message->sender_id || $user->id === $message->receiver_id;
    }

    public function update(User $user, Message $message): bool
    {
        return ($user->isAdmin() || $user->id === $message->sender_id) && $message->type === 'text';
    }

    public function delete(User $user, Message $message): bool
    {
        return $user->isAdmin() || $user->id === $message->sender_id;
    }
}
