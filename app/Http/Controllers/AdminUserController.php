<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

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
        $data = $request->validate(['role' => ['required', 'in:admin,traveler']]);
        $user->forceFill($data)->save();
        return back()->with('status', 'Role updated.');
    }

    public function destroy(User $user)
    {
        Gate::authorize('delete', $user);
        $user->delete();
        return back()->with('status', 'User deleted.');
    }
}
