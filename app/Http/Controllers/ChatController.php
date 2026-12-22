<?php
namespace App\Http\Controllers;

use App\Events\MessageRead;
use App\Events\MessageSent;
use App\Http\Requests\SendMessageRequest;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NewMessage;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request, ?User $user = null)
    {
        $me = $request->user()->id;
        abort_if($user?->id === $me, 404);
        if ($user) $this->markRead($me, $user->id);

        $last = Message::query()
            ->where(fn ($q) => $q->where('sender_id', $me)->orWhere('receiver_id', $me))
            ->selectRaw('CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS peer_id, MAX(id) AS last_id', [$me])
            ->groupBy('peer_id')->pluck('last_id', 'peer_id');
        $search = trim((string) $request->query('q'));
        $contacts = $search !== ''
            ? User::whereKeyNot($me)->where('name', 'like', "%{$search}%")->limit(20)->get()
            : User::whereKey($last->keys())->get()->sortByDesc(fn ($u) => $last[$u->id]);

        return view('chat.index', [
            'peer' => $user,
            'contacts' => $contacts,
            'previews' => Message::whereKey($last->values())->pluck('message', 'id'),
            'last' => $last,
            'unread' => Message::where('receiver_id', $me)->where('is_read', false)
                ->selectRaw('sender_id, COUNT(*) AS total')->groupBy('sender_id')->pluck('total', 'sender_id'),
            'messages' => $user ? Message::where(fn ($q) => $q->where(['sender_id' => $me, 'receiver_id' => $user->id])
                    ->orWhere(fn ($q) => $q->where(['sender_id' => $user->id, 'receiver_id' => $me])))
                ->latest('id')->limit(100)->get()->reverse()->values() : collect(),
        ]);
    }

    public function store(SendMessageRequest $request, User $user)
    {
        $message = Message::create(['sender_id' => $request->user()->id, 'receiver_id' => $user->id, 'message' => $request->validated('message')])->refresh();
        $user->notify(new NewMessage($message));
        $this->broadcastSafely(new MessageSent($message));

        return response()->json($message, 201);
    }

    public function read(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 404);
        $this->markRead($request->user()->id, $user->id);

        return response()->noContent();
    }

    private function markRead(int $me, int $sender): void
    {
        if (Message::where(['sender_id' => $sender, 'receiver_id' => $me, 'is_read' => false])->update(['is_read' => true])) {
            $this->broadcastSafely(new MessageRead($me, $sender));
        }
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
