<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreConversationMessageRequest;
use App\Models\ConversationThread;
use App\Services\PortalNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConversationController extends Controller
{
    public function index(Request $request): View
    {
        $threads = ConversationThread::query()
            ->with(['client', 'engagement', 'messages' => fn ($query) => $query->latest()->limit(1)])
            ->withCount(['messages as unread_messages_count' => fn ($query) => $query->where('sender_type', 'client')->whereNull('read_by_admin_at')])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($inner) => $inner->where('subject', 'like', $search)->orWhereHas('client', fn ($client) => $client->where('company', 'like', $search)));
            })
            ->latest('last_message_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.conversations.index', compact('threads'));
    }

    public function show(ConversationThread $thread): View
    {
        $thread->messages()->where('sender_type', 'client')->whereNull('read_by_admin_at')->update(['read_by_admin_at' => now()]);
        $thread->load(['client', 'engagement', 'createdByClientUser', 'messages.clientUser', 'messages.adminUser']);

        return view('admin.conversations.show', compact('thread'));
    }

    public function reply(StoreConversationMessageRequest $request, ConversationThread $thread, PortalNotificationService $notifications): RedirectResponse
    {
        $admin = $request->user();
        $thread->messages()->create([
            'admin_user_id' => $admin->id,
            'sender_type' => 'admin',
            'body' => $request->validated('body'),
            'read_by_admin_at' => now(),
        ]);
        $thread->update(['status' => 'awaiting_client', 'resolved_at' => null, 'last_message_at' => now()]);

        $notifications->notifyClient(
            $thread->client,
            'conversation_reply',
            'New reply: '.$thread->subject,
            str($request->validated('body'))->limit(180)->toString(),
            route('portal.conversations.show', $thread),
            ['thread_id' => $thread->id],
        );

        return back()->with('success', 'Reply sent to the client portal.');
    }

    public function resolve(ConversationThread $thread): RedirectResponse
    {
        $thread->update(['status' => 'resolved', 'resolved_at' => now()]);

        return back()->with('success', 'Conversation resolved.');
    }

    public function reopen(ConversationThread $thread): RedirectResponse
    {
        $thread->update(['status' => 'open', 'resolved_at' => null]);

        return back()->with('success', 'Conversation reopened.');
    }
}
