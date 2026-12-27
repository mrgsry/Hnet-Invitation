<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use App\Services\InvitationRenderer;
use App\Services\InvitationSchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Schema merge tahan banting (docs/02 §11, docs/08 §4): JSON customer rusak,
 * kosong, atau bertipe salah tidak pernah melempar exception ke tamu —
 * renderer jatuh ke default tema / kolom terstruktur.
 */
class SchemaMergeTest extends TestCase
{
    use RefreshDatabase;

    private Invitation $invitation;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = User::create([
            'name' => 'Pemilik Uji', 'email' => 'schema@khitan.test', 'password' => bcrypt('password123'),
            'role' => 'customer', 'is_active' => true,
        ]);
        $category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan-schema']);
        $template = Template::create([
            'name' => 'Khitan Classic — Schema', 'slug' => 'khitan-classic-schema',
            'folder_path' => 'khitan-classic', 'category_id' => $category->id,
            'price' => 99000, 'is_active' => true,
        ]);

        $this->invitation = Invitation::create([
            'user_id' => $owner->id, 'template_id' => $template->id,
            'title' => 'Undangan Schema', 'slug' => 'undangan-schema-a1',
            'status' => 'draft',
        ]);
    }

    public function test_data_json_null_menghasilkan_config_valid(): void
    {
        $this->invitation->update(['data' => null]);

        $config = app(InvitationRenderer::class)->buildConfig($this->invitation->fresh());

        $this->assertIsArray($config);
        // Renderer selalu menyusun galeri & musik, apa pun isi data.
        $this->assertArrayHasKey('gallery', $config);
        $this->assertArrayHasKey('music', $config);
    }

    public function test_data_json_rusak_ditolak_constraint_database(): void
    {
        // docs/02 §11 ditegakkan dua lapis: kolom `data` punya CHECK JSON valid
        // di MySQL, sehingga JSON rusak tidak pernah sampai ke renderer.
        $this->expectException(\Illuminate\Database\QueryException::class);

        DB::table('invitations')
            ->where('id', $this->invitation->id)
            ->update(['data' => '{"child": {"name": "putus']);
    }

    public function test_data_bertipe_skalar_ditolak_constraint_database(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        DB::table('invitations')
            ->where('id', $this->invitation->id)
            ->update(['data' => 'bukan-json']);
    }

    public function test_data_kosong_array_menghasilkan_config_valid(): void
    {
        $this->invitation->update(['data' => []]);

        $config = app(InvitationRenderer::class)->buildConfig($this->invitation->fresh());

        $this->assertIsArray($config);
        $this->assertArrayHasKey('gallery', $config);
        $this->assertArrayHasKey('music', $config);
    }

    public function test_data_null_tidak_memutus_render_dan_kolom_menang(): void
    {
        $this->invitation->update(['child_name' => 'Anak Kolom', 'data' => null]);

        $config = app(InvitationRenderer::class)->buildConfig($this->invitation->fresh());

        $this->assertIsArray($config);
        $this->assertArrayHasKey('gallery', $config);
        $this->assertArrayHasKey('music', $config);

        // Kolom terstruktur (sumber kebenaran editor customer) menimpa default;
        // khusus event.dayLabel, JSON customer dijaga (docs/06 §4).
        $this->assertSame('Anak Kolom', $config['child']['name']);
    }

    public function test_placeholder_placeholder_schema_menang_dan_fallback_per_key(): void
    {
        // Placeholder eksplisit di schema selalu menang.
        $this->assertSame(
            'Isi sesukamu',
            InvitationSchema::placeholderFor(['key' => 'bebas', 'type' => 'text', 'placeholder' => 'Isi sesukamu'])
        );

        // Tanpa schema placeholder → contoh bawaan per key.
        $this->assertSame('Contoh: Rafa', InvitationSchema::placeholderFor(['key' => 'child.nickname', 'type' => 'text']));
        $this->assertSame('Contoh: 6281234567890', InvitationSchema::placeholderFor(['key' => 'rsvp.waNumber', 'type' => 'text']));

        // Key tak dikenal bertipe url → contoh generik URL.
        $this->assertSame('https://…', InvitationSchema::placeholderFor(['key' => 'sosial.ig', 'type' => 'url']));

        // Key tak dikenal bertipe lain (date, text) → tanpa placeholder.
        $this->assertNull(InvitationSchema::placeholderFor(['key' => 'event.dateISO', 'type' => 'date']));
        $this->assertNull(InvitationSchema::placeholderFor(['key' => 'tanpa-contoh', 'type' => 'text']));
    }
}
