<?php

namespace App\Http\Controllers;

use App\Models\Notification;

class UserController extends Controller
{
    public function dashboard()
    {
        return view('user.dashboard');
    }

    public function notifications()
    {
        $notifications = Notification::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('user.notifications', compact('notifications'));
    }
}
