<?php

namespace App\Http\Controllers;

use App\Models\FuelPrice;
use App\Models\Message;
use App\Models\Place;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdminController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', User::class);

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $stats = [
            'users' => User::count(),
            'admins' => (int) ($roleCounts[User::ROLE_ADMIN] ?? 0),
            'locals' => (int) ($roleCounts[User::ROLE_LOCAL] ?? 0),
            'travelers' => (int) ($roleCounts[User::ROLE_TRAVELER] ?? 0),
            'places' => Place::count(),
            'messages' => Message::count(),
            'unread_messages' => Message::where('is_read', false)->count(),
            'fuel_records' => FuelPrice::count(),
        ];

        $recentMessages = Message::with(['sender', 'receiver'])->latest('id')->limit(5)->get();

        return view('admin.dashboard', compact('stats', 'recentMessages'));
    }

    public function messages(Request $request)
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->query('q'));
        $type = (string) $request->query('type');

        if (! in_array($type, ['text', 'image', 'video', 'audio'], true)) {
            $type = '';
        }

        $messages = Message::query()
            ->with(['sender', 'receiver'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('message', 'like', "%{$search}%")
                        ->orWhereHas('sender', fn ($q) => $q
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('receiver', fn ($q) => $q
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->when($type !== '', fn ($query) => $query->where('type', $type))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.messages', compact('messages', 'search', 'type'));
    }
}
