<?php

namespace App\Http\Controllers;

use App\Models\Notification;

class DeliveryController extends Controller
{
    public function dashboard()
    {
        return view('delivery.dashboard');
    }

    public function notifications()
    {
        $notifications = Notification::where('role_target', 'delivery_agent')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('delivery.notifications', compact('notifications'));
    }

    public function markDelivered($id)
    {
        Notification::where('id', $id)->update([
            'is_read' => 1
        ]);

        return back();
    }
}
