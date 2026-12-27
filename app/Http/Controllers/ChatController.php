<?php

namespace App\Http\Controllers;

use App\Events\MessageDeleted;
use App\Events\MessageRead;
use App\Events\MessageSent;
use App\Events\MessageUpdated;
use App\Http\Requests\SendMessageRequest;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NewMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ChatController extends Controller
{
    public function index(Request $request, ?User $user = null)
    {
        $me = $request->user()->id;
        abort_if($user?->id === $me, 404);
        if ($user) {
            $this->markRead($request->user(), $user->id);
        }

        $last = Message::query()
            ->where(fn ($q) => $q->where('sender_id', $me)->orWhere('receiver_id', $me))
            ->selectRaw('CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS peer_id, MAX(id) AS last_id', [$me])
            ->groupBy('peer_id')->pluck('last_id', 'peer_id');
        $search = trim((string) $request->query('q'));

        if ($search !== '') {
            $contacts = User::query()
                ->whereKeyNot($me)
                ->where(fn ($q) => $q
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))
                ->orderBy('name')
                ->limit(20)
                ->get();
        } else {
            $contacts = User::whereKey($last->keys())->get()
                ->sortByDesc(fn (User $u) => $last[$u->id])
                ->values();

            // Opening a contact from a place starts a conversation before the first message is sent.
            if ($user && ! $contacts->contains(fn (User $u) => $u->is($user))) {
                $contacts->prepend($user);
            }
        }

        $lastMessages = Message::query()->whereKey($last->values())->get()->keyBy('id');

        return view('chat.index', [
            'peer' => $user,
            'contacts' => $contacts,
            'previews' => $lastMessages->map(fn (Message $message) => $message->preview),
            'last' => $last,
            'unread' => Message::where('receiver_id', $me)->where('is_read', false)
                ->selectRaw('sender_id, COUNT(*) AS total')->groupBy('sender_id')->pluck('total', 'sender_id'),
            'messages' => $user ? Message::where(fn ($q) => $q->where(['sender_id' => $me, 'receiver_id' => $user->id])
                ->orWhere(fn ($q) => $q->where(['sender_id' => $user->id, 'receiver_id' => $me])))
                ->latest('id')->limit(100)->get()->reverse()->values() : collect(),
        ]);
    }

    public function users(Request $request)
    {
        $me = $request->user()->id;
        $last = Message::query()
            ->where(fn ($q) => $q->where('sender_id', $me)->orWhere('receiver_id', $me))
            ->selectRaw('CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS peer_id, MAX(id) AS last_id', [$me])
            ->groupBy('peer_id')
            ->pluck('last_id', 'peer_id');

        $search = trim((string) $request->query('q'));

        $users = User::query()
            ->whereKey($last->keys())
            ->whereKeyNot($me)
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->get()
            ->sortByDesc(fn (User $u) => $last[$u->id] ?? 0)
            ->take(50)
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'role' => $u->roleLabel(),
            ])
            ->values();

        return response()->json(['users' => $users]);
    }

    public function store(SendMessageRequest $request, User $user)
    {
        $validated = $request->validated();
        $type = $validated['type'] ?? 'text';

        $attributes = [
            'sender_id' => $request->user()->id,
            'receiver_id' => $user->id,
            'type' => $type,
            'message' => (string) ($validated['message'] ?? ''),
        ];

        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attributes += [
                'attachment_path' => $file->store('chat', 'public'),
                'attachment_name' => $file->getClientOriginalName(),
                'attachment_mime' => $file->getMimeType(),
                'attachment_size' => $file->getSize(),
            ];
        }

        $message = Message::create($attributes)->refresh();
        $user->notify(new NewMessage($message));
        $this->broadcastSafely(new MessageSent($message));

        return response()->json($message, 201);
    }

    public function update(Request $request, Message $message)
    {
        Gate::authorize('update', $message);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $message->update(['message' => trim($data['message'])]);
        $message->refresh();

        $this->broadcastSafely(new MessageUpdated($message));

        return response()->json($message);
    }

    public function forward(Request $request, Message $message)
    {
        Gate::authorize('forward', $message);

        $data = $request->validate([
            'receiver_id' => [
                'required',
                'integer',
                'exists:users,id',
                Rule::notIn([$request->user()->id]),
            ],
        ]);

        $receiver = User::findOrFail($data['receiver_id']);

        $attributes = [
            'sender_id' => $request->user()->id,
            'receiver_id' => $receiver->id,
            'type' => $message->type ?? 'text',
            'message' => $message->message ?? '',
        ];

        if ($message->attachment_path && Storage::disk('public')->exists($message->attachment_path)) {
            $extension = pathinfo($message->attachment_path, PATHINFO_EXTENSION);
            $newPath = 'chat/'.Str::random(40).($extension !== '' ? '.'.$extension : '');
            Storage::disk('public')->copy($message->attachment_path, $newPath);

            $attributes += [
                'attachment_path' => $newPath,
                'attachment_name' => $message->attachment_name,
                'attachment_mime' => $message->attachment_mime,
                'attachment_size' => $message->attachment_size,
            ];
        }

        $forwarded = Message::create($attributes)->refresh();
        $receiver->notify(new NewMessage($forwarded));
        $this->broadcastSafely(new MessageSent($forwarded));

        return response()->json($forwarded, 201);
    }

    public function destroy(Request $request, Message $message)
    {
        Gate::authorize('delete', $message);

        $attachment = $message->attachment_path;
        $messageId = $message->id;
        $senderId = $message->sender_id;
        $receiverId = $message->receiver_id;

        $message->delete();

        if ($attachment) {
            Storage::disk('public')->delete($attachment);
        }

        $this->broadcastSafely(new MessageDeleted($messageId, $senderId, $receiverId));

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return back()->with('status', 'Deleted.');
    }

    public function read(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 404);
        $this->markRead($request->user(), $user->id);

        return response()->noContent();
    }

    public function messages(Request $request, User $user)
    {
        $me = $request->user()->id;
        abort_if($user->id === $me, 404);
        $after = max(0, (int) $request->query('after', 0));

        $messages = Message::query()
            ->where(function ($q) use ($me, $user) {
                $q->where(['sender_id' => $me, 'receiver_id' => $user->id])
                    ->orWhere(fn ($q) => $q->where(['sender_id' => $user->id, 'receiver_id' => $me]));
            })
            ->when($after > 0, fn ($q) => $q->where('id', '>', $after))
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();

        return response()->json($messages);
    }

    private function markRead(User $reader, int $senderId): void
    {
        if (Message::where(['sender_id' => $senderId, 'receiver_id' => $reader->id, 'is_read' => false])->update(['is_read' => true])) {
            $this->broadcastSafely(new MessageRead($reader->id, $senderId));
        }

        $reader->unreadNotifications()
            ->get()
            ->each(function ($notification) use ($senderId) {
                if ((int) ($notification->data['sender_id'] ?? 0) === $senderId) {
                    $notification->markAsRead();
                }
            });
    }

    /**
     * Real-time delivery is optional: if the Reverb daemon is temporarily
     * unavailable the message/read receipt is already stored in the database,
     * so a broadcast failure must not turn the request into a 500 error.
     */
    private function broadcastSafely(object $event): void
    {
        try {
            broadcast($event);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
