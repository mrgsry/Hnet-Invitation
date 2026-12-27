<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Live chat per pesanan (docs/07 §2b):
 * - bot membalas maksimal 3 giliran lalu menawarkan handoff;
 * - handoff mengubah status ke live dan bot berhenti membalas;
 * - admin membalas dari antrean chat; customer melihat balasan via fetch;
 * - akses hanya pemilik order (404 untuk orang lain, 401 untuk tamu).
 */
class ChatTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $stranger;

    private User $admin;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->makeUser('customer', 'pemilik');
        $this->stranger = $this->makeUser('customer', 'lain');
        $this->admin = $this->makeUser('admin', 'admin');

        $category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan']);
        $template = Template::create([
            'category_id' => $category->id,
            'name' => 'KhitanClassic',
            'slug' => 'khitan-classic',
            'is_active' => true,
        ]);

        $this->order = Order::create([
            'order_code' => 'KHN-CHAT01',
            'user_id' => $this->owner->id,
            'template_id' => $template->id,
            'setup_mode' => 'self_service',
            'status' => 'pending',
            'amount' => 150000,
            'assisted_fee' => 0,
            'unique_amount' => 150123,
        ]);
    }

    public function test_customer_kirim_pesan_lalu_dibot_balas_dengan_konteks_pesanan(): void
    {
        $this->actingAs($this->owner)
            ->postJson('/app/order/'.$this->order->id.'/chat', ['body' => 'kak, berapa harga bayarnya?'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $conversation = ChatConversation::query()->where('order_id', $this->order->id)->firstOrFail();
        $this->assertSame(1, $conversation->bot_exchanges);
        $this->assertSame('bot', $conversation->status);
        $this->assertNotNull($conversation->last_message_at);

        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => $conversation->id,
            'sender_role' => 'customer',
            'body' => 'kak, berapa harga bayarnya?',
        ]);

        $botReply = ChatMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('sender_role', 'bot')
            ->first();

        $this->assertNotNull($botReply);
        $this->assertStringContainsString('150.123', $botReply->body);
    }

    public function test_setelah_tiga_giliran_bot_menawarkan_handoff_dan_berhenti_setelah_live(): void
    {
        foreach (['halo', 'status pesanan saya gimana?', 'tolong cek dong'] as $body) {
            $this->actingAs($this->owner)
                ->postJson('/app/order/'.$this->order->id.'/chat', ['body' => $body])
                ->assertOk();
        }

        $conversation = ChatConversation::query()->where('order_id', $this->order->id)->firstOrFail();
        $this->assertSame(3, $conversation->bot_exchanges);
        $this->assertTrue($conversation->shouldOfferHandoff());

        $this->actingAs($this->owner)
            ->getJson('/app/order/'.$this->order->id.'/chat/fetch')
            ->assertOk()
            ->assertJsonPath('show_handoff', true);

        $this->actingAs($this->owner)
            ->postJson('/app/order/'.$this->order->id.'/chat/admin')
            ->assertOk()
            ->assertJsonPath('status', 'live');

        $conversation->refresh();
        $this->assertSame('live', $conversation->status);

        // Pesan setelah live tidak dibalas bot lagi.
        $this->actingAs($this->owner)
            ->postJson('/app/order/'.$this->order->id.'/chat', ['body' => 'masih ada pertanyaan nih'])
            ->assertOk();

        $conversation->refresh();
        $this->assertSame(3, $conversation->bot_exchanges);

        // 3 jawaban bot + 1 penawaran handoff + 1 konfirmasi handoff.
        $this->assertSame(5, ChatMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('sender_role', 'bot')
            ->count());
    }

    public function test_admin_membalas_dan_customer_melihat_balasan_via_fetch(): void
    {
        $this->actingAs($this->owner)
            ->postJson('/app/order/'.$this->order->id.'/chat/admin')
            ->assertOk();

        $conversation = ChatConversation::query()->where('order_id', $this->order->id)->firstOrFail();

        // Customer menulis, admin melihat di antrean chat dengan badge belum dibaca.
        $this->actingAs($this->owner)
            ->postJson('/app/order/'.$this->order->id.'/chat', ['body' => 'tolong bantu revisi alamat ya'])
            ->assertOk();

        $this->actingAs($this->admin)
            ->get('/admin/chat')
            ->assertOk()
            ->assertSee('KHN-CHAT01');

        // Admin membalas via form → pesan tersimpan ber-role admin.
        $this->actingAs($this->admin)
            ->post('/admin/chat/'.$conversation->id, ['body' => 'Siap, kami bantu revisi alamatnya.'])
            ->assertRedirect();

        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => $conversation->id,
            'sender_role' => 'admin',
            'body' => 'Siap, kami bantu revisi alamatnya.',
        ]);

        $conversation->refresh();
        $this->assertSame('live', $conversation->status);
        $this->assertNotNull($conversation->admin_id);

        // Membuka halaman chat menandai pesan customer terbaca.
        $this->actingAs($this->admin)
            ->get('/admin/chat/'.$conversation->id)
            ->assertOk()
            ->assertSee('tolong bantu revisi alamat ya');

        $unread = ChatMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('sender_role', 'customer')
            ->whereNull('read_at')
            ->count();

        $this->assertSame(0, $unread);

        // Customer melihat balasan admin lewat polling fetch.
        $this->actingAs($this->owner)
            ->getJson('/app/order/'.$this->order->id.'/chat/fetch?after=0')
            ->assertOk()
            ->assertJsonFragment(['body' => 'Siap, kami bantu revisi alamatnya.'])
            ->assertJsonPath('status', 'live');
    }

    public function test_customer_lain_dan_tamu_dilarang_mengakses_chat(): void
    {
        $this->actingAs($this->stranger)
            ->postJson('/app/order/'.$this->order->id.'/chat', ['body' => 'halo'])
            ->assertNotFound();

        $this->actingAs($this->stranger)
            ->getJson('/app/order/'.$this->order->id.'/chat/fetch')
            ->assertNotFound();

        // Tamu sungguhan (guard dibersihkan — actingAs sebelumnya masih melekat) → 401.
        auth('web')->logout();

        $this->postJson('/app/order/'.$this->order->id.'/chat', ['body' => 'halo'])
            ->assertUnauthorized();

        $this->actingAs($this->admin)
            ->getJson('/admin/chat/999999')
            ->assertNotFound();
    }

    public function test_pesan_kosong_ditolak_validasi(): void
    {
        $this->actingAs($this->owner)
            ->postJson('/app/order/'.$this->order->id.'/chat', ['body' => '   '])
            ->assertStatus(422);

        // Tidak ada percakapan maupun pesan yang terbentuk.
        $this->assertSame(0, ChatConversation::query()->count());
        $this->assertSame(0, ChatMessage::query()->count());
    }

    public function test_rate_limit_chat_send_aktif_setelah_20_pesan_per_menit(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($this->owner)
                ->postJson('/app/order/'.$this->order->id.'/chat', ['body' => 'pesan ke-'.$i])
                ->assertOk();
        }

        $this->actingAs($this->owner)
            ->postJson('/app/order/'.$this->order->id.'/chat', ['body' => 'pesan ke-21'])
            ->assertStatus(429);
    }

    private function makeUser(string $role, string $tag): User
    {
        return User::create([
            'name' => $role.'-'.$tag,
            'email' => $role.'.'.$tag.'@contoh.test',
            'password' => 'rahasia123',
            'role' => $role,
            'is_active' => true,
        ]);
    }
}
