<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard');
    }

    // 🔔 Admin notifications
    public function notifications()
    {
        $notifications = Notification::where('role_target', 'admin')
            ->latest()
            ->get();

        return view('admin.notifications', compact('notifications'));
    }

    // 🔔 Send notification to warehouse
    public function notifyWarehouse()
    {
        $users = User::where('role', 'warehouse_manager')->get();

        foreach ($users as $user) {
            Notification::create([
                'from_user_id' => Auth::id(),
                'role_target' => 'warehouse_manager',
                'user_id' => $user->id,
                'title' => 'Admin Alert',
                'message' => 'New order assigned from admin',
                'type' => 'order'
            ]);
        }

        return back()->with('success', 'Notification sent to warehouse');
    }
}