<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.users', ['users' => User::orderBy('name')->paginate(20)]);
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

        $user->forceFill([
            'email_verified_at' => $user->email_verified_at ?? now(),
            'email_verification_code' => null,
            'email_verification_code_expires_at' => null,
        ])->save();

        return back()->with('status', 'Email verified.');
    }
}
