<?php

namespace App\Services;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Alur live chat per pesanan (docs/07 §2b):
 * - fase `bot`: auto-responder menangani maksimal 3 giliran, lalu
 *   menawarkan tombol "Chat langsung dengan Admin";
 * - fase `live`: pesan masuk ke antrean chat admin, bot berhenti membalas.
 */
class ChatService
{
    public function __construct(private ChatBotResponder $responder) {}

    public function ensureFor(Order $order): ChatConversation
    {
        // `status` diisi eksplisit agar atribut model yang baru dibuat
        // mencerminkan nilai default DB (bot) — penting untuk cabang fase bot.
        return ChatConversation::query()->firstOrCreate(
            ['order_id' => $order->getKey()],
            ['user_id' => $order->user_id, 'status' => 'bot']
        );
    }

    public function sendFromCustomer(Order $order, string $body): ChatMessage
    {
        return DB::transaction(function () use ($order, $body): ChatMessage {
            $conversation = $this->ensureFor($order);

            $message = $conversation->messages()->create([
                'sender_role' => 'customer',
                'user_id' => $order->user_id,
                'body' => $body,
            ]);
            $this->touch($conversation);

            if ($conversation->status === 'bot' && ! $conversation->botLimitReached()) {
                $conversation->increment('bot_exchanges');
                $conversation->refresh();

                $this->botSay($conversation, $this->responder->replyFor($order, $body));

                if ($conversation->shouldOfferHandoff()) {
                    $this->botSay($conversation, $this->responder->handoffOffer());
                }
            }

            return $message;
        });
    }

    public function requestAdmin(Order $order): ChatConversation
    {
        $conversation = $this->ensureFor($order);

        if ($conversation->status === 'live') {
            return $conversation;
        }

        $conversation->forceFill(['status' => 'live'])->save();
        $this->botSay($conversation, $this->responder->handoffAck());

        return $conversation;
    }

    public function replyFromAdmin(ChatConversation $conversation, User $admin, string $body): ChatMessage
    {
        return DB::transaction(function () use ($conversation, $admin, $body): ChatMessage {
            $message = $conversation->messages()->create([
                'sender_role' => 'admin',
                'user_id' => $admin->getKey(),
                'body' => $body,
            ]);

            $conversation->forceFill([
                'status' => 'live',
                'admin_id' => $admin->getKey(),
                'last_message_at' => now(),
            ])->save();

            return $message;
        });
    }

    /**
     * Tandai terbaca dari sisi pembaca: admin membaca pesan customer,
     * customer membaca pesan bot/admin.
     */
    public function markRead(ChatConversation $conversation, string $viewer): void
    {
        $roles = $viewer === 'admin' ? ['customer'] : ['bot', 'admin'];

        $conversation->messages()
            ->whereIn('sender_role', $roles)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /**
     * Badge sidebar admin — hanya fase live; fase bot ditangani bot sendiri.
     */
    public static function unreadForAdmin(): int
    {
        return ChatMessage::query()
            ->where('sender_role', 'customer')
            ->whereNull('read_at')
            ->whereHas('conversation', fn ($query) => $query->where('status', 'live'))
            ->count();
    }

    /**
     * Konteks widget chat untuk view (dipakai controller via spread).
     */
    public function contextFor(Order $order): array
    {
        $conversation = $this->ensureFor($order);

        return [
            'chatConversation' => $conversation,
            'chatMessages' => $conversation->messages()->get(),
            'chatShowHandoff' => $conversation->shouldOfferHandoff(),
        ];
    }

    private function botSay(ChatConversation $conversation, string $body): void
    {
        $conversation->messages()->create([
            'sender_role' => 'bot',
            'user_id' => null,
            'body' => $body,
        ]);
        $this->touch($conversation);
    }

    private function touch(ChatConversation $conversation): void
    {
        $conversation->forceFill(['last_message_at' => now()])->save();
    }
}
