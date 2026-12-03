<?php

namespace Ndeblauw\BlueAdmin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;

class UserLoginAsController extends Controller
{
    public function loginAs($id)
    {
        abort_if(session()->has('loginas'), 403, 'You are already impersonating a user.');

        $currentUserId = auth()->id();
        $user = User::findOrFail($id);
        abort_if((string) $user->getKey() === (string) $currentUserId, 403, 'You cannot impersonate your own account.');

        auth()->login($user);
        session()->put('loginas', $currentUserId);
        session()->regenerate();

        return redirect()->back();
    }

    public function stopLoginAs()
    {
        $id = session()->pull('loginas');
        abort_unless($id, 404);

        $user = User::findOrFail($id);
        auth()->login($user);
        session()->regenerate();

        return redirect()->route('admin.users.index');
    }
}
