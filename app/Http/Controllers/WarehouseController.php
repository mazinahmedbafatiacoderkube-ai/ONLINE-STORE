<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;

class WarehouseController extends Controller
{
    public function dashboard()
    {
        return view('warehouse.dashboard');
    }

    public function notifications()
    {
        $notifications = Notification::where('role_target', 'warehouse_manager')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('warehouse.notifications', compact('notifications'));
    }

    public function notifyDelivery()
    {
        $users = User::where('role', 'delivery_agent')->get();

        foreach ($users as $user) {
            Notification::create([
                'from_user_id' => auth()->id(),
                'role_target' => 'delivery_agent',
                'user_id' => $user->id,
                'title' => 'Delivery Task',
                'message' => 'Pick up order from warehouse',
                'type' => 'delivery'
            ]);
        }

        return back()->with('success', 'Sent to delivery agents');
    }
}
