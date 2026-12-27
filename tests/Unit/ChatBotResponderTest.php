<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Services\ChatBotResponder;
use Tests\TestCase;

/**
 * Auto-responder chat (docs/07 §2b): jawaban berbasis keyword memakai
 * konteks pesanan — nominal unik, batas bayar, status, mode layanan.
 */
class ChatBotResponderTest extends TestCase
{
    private Order $order;

    private ChatBotResponder $bot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->order = Order::make([
            'order_code' => 'KHN-TEST01',
            'setup_mode' => 'self_service',
            'status' => 'pending',
            'amount' => 150000,
            'assisted_fee' => 0,
            'unique_amount' => 150123,
        ]);
        $this->order->expires_at = now()->addDays(2);

        $this->bot = new ChatBotResponder;
    }

    public function test_pertanyaan_harga_dijawab_dengan_nominal_unik(): void
    {
        $reply = $this->bot->replyFor($this->order, 'kak, berapa harga bayarnya? transfer ke mana?');

        $this->assertStringContainsString('150.123', $reply);
        $this->assertStringContainsString('KHN-TEST01', $reply);
        $this->assertStringContainsString('unggah bukti', $reply);
    }

    public function test_pertanyaan_status_menyebut_kondisi_pesanan(): void
    {
        $this->order->status = 'waiting_verification';

        $reply = $this->bot->replyFor($this->order, 'status pesanan saya gimana ya?');

        $this->assertStringContainsString('verifikasi', $reply);
        $this->assertStringContainsString('KHN-TEST01', $reply);
    }

    public function test_revisi_pada_mode_kerjakan_sendiri_mengarahkan_ke_editor(): void
    {
        $reply = $this->bot->replyFor($this->order, 'mau ubah nama anak di undangan, bisa edit sendiri?');

        $this->assertStringContainsString('Kerjakan Sendiri', $reply);
    }

    public function test_permintaan_pembatalan_mengarahkan_ke_admin(): void
    {
        $reply = $this->bot->replyFor($this->order, 'kalau batal bisa refund nggak?');

        $this->assertStringContainsString('pembatalan', $reply);
        $this->assertStringContainsString('admin', $reply);
    }

    public function test_pesan_umum_dijawab_fallback(): void
    {
        $reply = $this->bot->replyFor($this->order, 'halo kak');

        $this->assertNotEmpty($reply);
        $this->assertStringContainsString('spesifik', $reply);
    }

    public function test_penawaran_dan_persetujuan_handoff_menyebut_admin(): void
    {
        $this->assertStringContainsString('Admin', $this->bot->handoffOffer());
        $this->assertStringContainsString('admin', $this->bot->handoffAck());
    }
}
