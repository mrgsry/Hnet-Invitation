<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChatMessageRequest;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\ChatService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Antrean chat pelanggan (docs/04): percakapan per pesanan — fase bot
 * dijawab asisten otomatis, fase live ditangani admin di halaman ini.
 */
class ChatController extends Controller
{
    public function __construct(private ChatService $chats) {}

    public function index(): View
    {
        $conversations = ChatConversation::query()
            ->with(['order.template', 'user', 'lastMessage'])
            ->withCount(['messages as unread_count' => fn ($query) => $query
                ->where('sender_role', 'customer')
                ->whereNull('read_at')])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('admin.chat.index', ['conversations' => $conversations]);
    }

    public function show(ChatConversation $conversation): View
    {
        $conversation->load(['order.template', 'user', 'admin']);

        $this->chats->markRead($conversation, 'admin');

        return view('admin.chat.show', [
            'conversation' => $conversation,
            'messages' => $conversation->messages()->get(),
        ]);
    }

    public function store(ChatMessageRequest $request, ChatConversation $conversation): RedirectResponse
    {
        $this->chats->replyFromAdmin($conversation, $request->user(), (string) $request->validated('body'));

        return back()->with('status', 'Balasan terkirim ke customer.');
    }

    public function fetch(Request $request, ChatConversation $conversation): JsonResponse
    {
        $after = (int) $request->query('after', 0);

        $messages = $conversation->messages()
            ->where('id', '>', $after)
            ->orderBy('id')
            ->get();

        $this->chats->markRead($conversation, 'admin');

        return response()->json([
            'status' => $conversation->status,
            'messages' => $messages->map(fn (ChatMessage $message) => [
                'id' => $message->id,
                'sender_role' => $message->sender_role,
                'author' => $message->authorName(),
                'body' => $message->body,
                'time' => $message->created_at?->format('H:i'),
            ]),
        ]);
    }
}
