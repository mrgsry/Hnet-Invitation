<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChatMessageRequest;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Live chat per pesanan (docs/07 §2b) — fetch/poll JSON, kirim pesan,
 * dan permintaan handoff ke admin. Widget memakai fetch + CSRF meta
 * (vanilla JS, tanpa library — docs/05).
 */
class ChatController extends Controller
{
    public function __construct(private ChatService $chats) {}

    public function fetch(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOrder($request, $order);

        $conversation = $this->chats->ensureFor($order);
        $after = (int) $request->query('after', 0);

        $messages = $conversation->messages()
            ->where('id', '>', $after)
            ->orderBy('id')
            ->get();

        $this->chats->markRead($conversation, 'customer');

        return response()->json([
            'status' => $conversation->status,
            'show_handoff' => $conversation->shouldOfferHandoff(),
            'messages' => $messages->map(fn (ChatMessage $message) => $this->present($message)),
        ]);
    }

    public function store(ChatMessageRequest $request, Order $order): JsonResponse|RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        $this->chats->sendFromCustomer($order, (string) $request->validated('body'));

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('status', 'Pesan terkirim — asisten atau admin akan membalas di sini.');
    }

    public function handoff(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        $conversation = $this->chats->requestAdmin($order);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => $conversation->status]);
        }

        return back()->with('status', 'Permintaan chat terkirim — admin akan segera menyambung.');
    }

    private function present(ChatMessage $message): array
    {
        return [
            'id' => $message->id,
            'sender_role' => $message->sender_role,
            'author' => $message->authorName(),
            'body' => $message->body,
            'time' => $message->created_at?->format('H:i'),
        ];
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()?->getKey(), 404);
    }
}
