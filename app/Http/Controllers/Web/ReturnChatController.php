<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ReturnRequest;
use App\Services\ReturnWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReturnChatController extends Controller
{
    public function store(Request $request, ReturnRequest $return, ReturnWorkflowService $returnWorkflowService): RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $return->loadMissing('order.customer', 'chat.messages.sender');

        $canParticipate = $user->isAdmin()
            || $user->isWarehouseManager()
            || ($user->isCustomer() && $return->order->customer_id === $user->id);

        if (! $canParticipate) {
            abort(403);
        }

        if (! $return->is_active) {
            return back()->withErrors(['message' => 'This return request is disabled and chat is locked.']);
        }

        if (! $return->chat && $return->status !== 'rejected') {
            return back()->withErrors(['message' => 'Chat becomes available after the return is rejected.']);
        }

        $chat = $returnWorkflowService->ensureChatExists($return);
        $chat->messages()->create([
            'sender_id' => $user->id,
            'message' => $validated['message'],
        ]);

        return back()->with('status', 'Message sent.');
    }
}
