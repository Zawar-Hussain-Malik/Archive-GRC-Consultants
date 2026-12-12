<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreConversationMessageRequest;
use App\Http\Requests\StoreConversationThreadRequest;
use App\Models\ConversationThread;
use App\Models\Engagement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ConversationController extends Controller
{
    public function index(Request $request): View
    {
        $client = $request->user('client')->client;
        $threads = $client->conversationThreads()
            ->with(['engagement', 'messages' => fn ($query) => $query->latest()->limit(1)])
            ->withCount(['messages as unread_messages_count' => fn ($query) => $query->where('sender_type', 'admin')->whereNull('read_by_client_at')])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->paginate(15)
            ->withQueryString();

        return view('portal.conversations.index', compact('client', 'threads'));
    }

    public function create(Request $request): View
    {
        $this->ensureCanWrite($request);
        $client = $request->user('client')->client;

        return view('portal.conversations.create', [
            'client' => $client,
            'engagements' => $client->engagements()->get(),
            'selectedEngagement' => $request->integer('engagement'),
        ]);
    }

    public function store(StoreConversationThreadRequest $request): RedirectResponse
    {
        $this->ensureCanWrite($request);
        $clientUser = $request->user('client');
        $validated = $request->validated();
        $this->ensureEngagementBelongsToClient($validated['engagement_id'] ?? null, $clientUser->client_id);

        $thread = DB::transaction(function () use ($validated, $clientUser): ConversationThread {
            $thread = ConversationThread::create([
                'client_id' => $clientUser->client_id,
                'engagement_id' => $validated['engagement_id'] ?? null,
                'created_by_client_user_id' => $clientUser->id,
                'subject' => $validated['subject'],
                'priority' => $validated['priority'],
                'status' => 'awaiting_consultant',
                'last_message_at' => now(),
            ]);
            $thread->messages()->create([
                'client_user_id' => $clientUser->id,
                'sender_type' => 'client',
                'body' => $validated['body'],
                'read_by_client_at' => now(),
            ]);

            return $thread;
        });

        return redirect()->route('portal.conversations.show', $thread)->with('success', 'Your query has been sent.');
    }

    public function show(Request $request, ConversationThread $thread): View
    {
        $this->ensureThreadBelongsToClient($thread, $request->user('client')->client_id);
        $thread->messages()->where('sender_type', 'admin')->whereNull('read_by_client_at')->update(['read_by_client_at' => now()]);
        $thread->load(['client', 'engagement', 'messages.clientUser', 'messages.adminUser']);

        return view('portal.conversations.show', compact('thread'));
    }

    public function reply(StoreConversationMessageRequest $request, ConversationThread $thread): RedirectResponse
    {
        $this->ensureCanWrite($request);
        $clientUser = $request->user('client');
        $this->ensureThreadBelongsToClient($thread, $clientUser->client_id);

        $thread->messages()->create([
            'client_user_id' => $clientUser->id,
            'sender_type' => 'client',
            'body' => $request->validated('body'),
            'read_by_client_at' => now(),
        ]);
        $thread->update(['status' => 'awaiting_consultant', 'resolved_at' => null, 'last_message_at' => now()]);

        return back()->with('success', 'Reply sent.');
    }

    public function resolve(Request $request, ConversationThread $thread): RedirectResponse
    {
        $this->ensureCanWrite($request);
        $this->ensureThreadBelongsToClient($thread, $request->user('client')->client_id);
        $thread->update(['status' => 'resolved', 'resolved_at' => now()]);

        return back()->with('success', 'Conversation marked resolved.');
    }

    private function ensureCanWrite(Request $request): void
    {
        abort_if($request->user('client')->role === 'viewer', 403);
    }

    private function ensureThreadBelongsToClient(ConversationThread $thread, int $clientId): void
    {
        abort_unless($thread->client_id === $clientId, 404);
    }

    private function ensureEngagementBelongsToClient(?int $engagementId, int $clientId): void
    {
        if ($engagementId) {
            abort_unless(Engagement::whereKey($engagementId)->where('client_id', $clientId)->exists(), 404);
        }
    }
}
