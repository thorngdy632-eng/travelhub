<?php
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('user.{id}', fn ($user, $id) => $user->id === (int) $id);
Broadcast::channel('conversation.{a}.{b}', fn ($user, $a, $b) => in_array($user->id, [(int) $a, (int) $b], true));
Broadcast::channel('online', fn ($user) => ['id' => $user->id]);
