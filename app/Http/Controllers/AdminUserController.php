<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Place;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.users', ['users' => User::orderBy('name')->paginate(20)]);
    }

    public function show(User $user)
    {
        Gate::authorize('viewAny', User::class);

        $stats = [
            'places' => Place::where('user_id', $user->id)->count(),
            'messages_sent' => Message::where('sender_id', $user->id)->count(),
            'favorites' => DB::table('favorites')->where('user_id', $user->id)->count(),
        ];

        $recentPlaces = Place::where('user_id', $user->id)->latest()->limit(5)->get();

        return view('admin.user-show', compact('user', 'stats', 'recentPlaces'));
    }

    public function update(Request $request, User $user)
    {
        Gate::authorize('update', $user);
        $data = $request->validate(['role' => ['required', Rule::in(array_keys(User::ROLE_LABELS))]]);
        $user->forceFill($data)->save();

        return back()->with('status', 'Role updated.');
    }

    public function destroy(User $user)
    {
        Gate::authorize('delete', $user);
        $user->delete();

        return back()->with('status', 'User deleted.');
    }

    public function verifyEmail(User $user)
    {
        Gate::authorize('viewAny', User::class);

        $user->markEmailVerifiedCleanly();

        return back()->with('status', 'Email verified.');
    }

    public function showResetPassword(User $user)
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.reset-password', compact('user'));
    }

    public function resetPassword(Request $request, User $user)
    {
        Gate::authorize('viewAny', User::class);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->password = $data['password'];
        $user->setRememberToken(Str::random(60));
        $user->save();

        return redirect()->route('admin.users.index')
            ->with('status', __('Password reset for :name.', ['name' => $user->name]));
    }
}
