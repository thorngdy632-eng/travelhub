<?php
namespace App\Http\Controllers;

use App\Http\Requests\ProfilePhotoRequest;
use Illuminate\Support\Facades\Storage;

class ProfilePhotoController extends Controller
{
    public function __invoke(ProfilePhotoRequest $request)
    {
        $user = $request->user();
        $old = $user->avatar;
        $user->forceFill(['avatar' => $request->file('photo')->store('avatars', 'public')])->save();
        if ($old) Storage::disk('public')->delete($old);

        return back();
    }
}
