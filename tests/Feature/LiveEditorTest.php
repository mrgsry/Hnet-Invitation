<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Live editor + canvas pratinjau (docs/04 editor):
 * - autosave memakai endpoint simpan yang sama (whitelist schema, features).
 * - pratinjau hanya pemilik (customer) / admin; stranger 404/403.
 * - isPreview: noindex, view_count tidak bertambah.
 */
class LiveEditorTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $stranger;

    private User $admin;

    private Invitation $invitation;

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
            'settings_schema' => [
                'groups' => [
                    [
                        'id' => 'anak',
                        'label' => 'Data Anak',
                        'fields' => [
                            ['key' => 'child.name', 'label' => 'Nama Anak', 'type' => 'text', 'max' => 100],
                            ['key' => 'sender.host', 'label' => 'Nama Keluarga', 'type' => 'text', 'max' => 100],
                        ],
                    ],
                    [
                        'id' => 'acara',
                        'label' => 'Acara',
                        'fields' => [
                            ['key' => 'event.dateISO', 'label' => 'Tanggal Acara', 'type' => 'date', 'required' => true, 'help' => 'Pilih tanggal hari-H.'],
                            ['key' => 'event.agenda', 'label' => 'Susunan Acara', 'type' => 'agenda'],
                            ['key' => 'features', 'label' => 'Fitur', 'type' => 'features'],
                        ],
                    ],
                ],
            ],
        ]);

        $this->invitation = Invitation::create([
            'user_id' => $this->owner->id,
            'template_id' => $template->id,
            'slug' => 'undangan-live-uji',
            'title' => 'Undangan Uji Live',
            'status' => 'published',
            'child_name' => 'Rafa Aditya',
        ]);
    }

    private function makeUser(string $role, string $tag): User
    {
        return User::create([
            'name' => 'Pengguna '.ucwords($tag),
            'email' => $tag.'@khitan.test',
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_autosave_pemilik_menyimpan_data_dan_pratinjau_memuat_nilai_baru(): void
    {
        $this->actingAs($this->owner)
            ->post('/app/undangan/'.$this->invitation->slug.'/data', [
                '_method' => 'PUT',
                'fields' => [
                    'child.name' => 'Rafa Pratama',
                    'sender.host' => 'Keluarga Pratama',
                ],
                'features' => ['countdown' => '0', 'music' => '1'],
            ])
            ->assertRedirect();

        $this->invitation->refresh();

        $this->assertSame('Rafa Pratama', $this->invitation->child_name);
        $this->assertFalse($this->invitation->features['countdown']);
        $this->assertTrue($this->invitation->features['music']);

        // Canvas pratinjau memuat nilai yang baru diketik + tetap noindex.
        $this->actingAs($this->owner)
            ->get('/app/undangan/'.$this->invitation->slug.'/pratinjau')
            ->assertOk()
            ->assertSee('Rafa Pratama', false)
            ->assertSee('noindex, nofollow', false);
    }

    public function test_autosave_membuang_key_di_luar_whitelist_schema(): void
    {
        $this->actingAs($this->owner)
            ->post('/app/undangan/'.$this->invitation->slug.'/data', [
                '_method' => 'PUT',
                'fields' => [
                    'child.name' => 'Rafa Pratama',
                    'evil.key' => '<script>alert(1)</script>',
                ],
            ])
            ->assertRedirect();

        $this->invitation->refresh();

        $this->assertSame('Rafa Pratama', $this->invitation->child_name);
        $this->assertArrayNotHasKey('evil.key', (array) $this->invitation->data);
    }

    public function test_tanggal_acara_date_picker_menyimpan_tanggal_dan_pertahankan_jam(): void
    {
        // Jam acara 08:00 sudah tersimpan; customer mengganti tanggal via date picker
        // (input type=date hanya memuat Y-m-d).
        $this->invitation->update(['event_date' => '2027-01-02 08:00:00']);

        $this->actingAs($this->owner)
            ->post('/app/undangan/'.$this->invitation->slug.'/data', [
                '_method' => 'PUT',
                'fields' => [
                    'event.dateISO' => '2027-03-10',
                ],
            ])
            ->assertRedirect();

        $this->invitation->refresh();

        // Tanggal berganti, jam 08:00 dipertahankan (countdown & tombol kalender tetap tepat waktu).
        $this->assertSame('2027-03-10 08:00:00', $this->invitation->event_date->format('Y-m-d H:i:s'));

        // Form editor merender date picker dengan nilai Y-m-d (bukan teks ISO bebas).
        $this->actingAs($this->owner)
            ->get('/app/undangan/'.$this->invitation->slug.'/edit')
            ->assertOk()
            ->assertSee('type="date"', false)
            ->assertSee('value="2027-03-10"', false);
    }

    public function test_pratinjau_customer_hanya_bisa_dibuka_pemilik(): void
    {
        // Tamu belum login → diarahkan ke login.
        $this->get('/app/undangan/'.$this->invitation->slug.'/pratinjau')->assertRedirect('/login');

        // Customer lain → 404 (anti-enumeration, bukan 403).
        $this->actingAs($this->stranger)
            ->get('/app/undangan/'.$this->invitation->slug.'/pratinjau')
            ->assertNotFound();

        $this->actingAs($this->owner)
            ->get('/app/undangan/'.$this->invitation->slug.'/pratinjau')
            ->assertOk();
    }

    public function test_pratinjau_admin_hanya_untuk_admin_dan_view_tidak_dihitung(): void
    {
        $route = '/admin/undangan/'.$this->invitation->slug.'/pratinjau';

        $this->actingAs($this->stranger)->get($route)->assertForbidden();

        $this->actingAs($this->admin)
            ->get($route)
            ->assertOk()
            ->assertSee('noindex, nofollow', false)
            ->assertSee('Rafa Aditya', false);

        // isPreview: view_count tidak bertambah walau undangan published.
        $this->assertSame(0, $this->invitation->fresh()->view_count);
    }

    public function test_response_pratinjau_customer_dan_admin_tidak_dicache_browser(): void
    {
        // Iframe pratinjau memakai src tanpa cache-buster saat editor dibuka;
        // tanpa no-store, galeri/latar/musik yang baru diupload tak tampil
        // karena browser memakai render lama dari cache HTTP.
        // Symfony ResponseHeaderBag menambahkan directive `private` otomatis,
        // jadi diverifikasi directive-nya, bukan string header persis.
        $customer = $this->actingAs($this->owner)
            ->get('/app/undangan/'.$this->invitation->slug.'/pratinjau')
            ->assertOk();

        $this->assertStringContainsString('no-store', (string) $customer->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $customer->headers->get('Pragma'));

        $admin = $this->actingAs($this->admin)
            ->get('/admin/undangan/'.$this->invitation->slug.'/pratinjau')
            ->assertOk();

        $this->assertStringContainsString('no-store', (string) $admin->headers->get('Cache-Control'));
        $this->assertSame('no-cache', $admin->headers->get('Pragma'));
    }

    public function test_form_editor_memuat_hidden_method_put_untuk_submit_manual(): void
    {
        // Tombol "Simpan Data Undangan" mensubmit form native; tanpa hidden
        // _method=PUT, POST polos ditolak 405 karena route hanya PUT.
        $this->actingAs($this->owner)
            ->get('/app/undangan/'.$this->invitation->slug.'/edit')
            ->assertOk()
            ->assertSee('name="_method" value="PUT"', false);

        $this->actingAs($this->admin)
            ->get('/admin/undangan/'.$this->invitation->slug.'/edit')
            ->assertOk()
            ->assertSee('name="_method" value="PUT"', false);
    }

    public function test_editor_agenda_bisa_ditambah_row_oriented_dan_minimal_satu_baris(): void
    {
        // Form editor menyediakan tombol tambah baris + template baris + nama
        // input row-oriented (kontrak server agenda.*.time / agenda.*.title).
        $this->actingAs($this->owner)
            ->get('/app/undangan/'.$this->invitation->slug.'/edit')
            ->assertOk()
            ->assertSee('Tambah Baris', false)
            ->assertSee('id="agenda-row-template"', false)
            ->assertSee('name="agenda[0][time]"', false);

        // Simpan susunan acara row-oriented: baris kosong dibuang otomatis.
        $this->actingAs($this->owner)
            ->post('/app/undangan/'.$this->invitation->slug.'/data', [
                '_method' => 'PUT',
                'agenda' => [
                    ['time' => '07.00', 'title' => 'Arak-arakan'],
                    ['time' => '', 'title' => ''],
                ],
            ])
            ->assertRedirect();

        $this->invitation->refresh();

        $this->assertCount(1, $this->invitation->agenda);
        $this->assertSame('Arak-arakan', $this->invitation->agenda[0]['title']);

        // Tampilan ulang editor menampilkan baris tersimpan.
        $this->actingAs($this->owner)
            ->get('/app/undangan/'.$this->invitation->slug.'/edit')
            ->assertOk()
            ->assertSee('name="agenda[0][time]" value="07.00"', false)
            ->assertSee('name="agenda[0][title]" value="Arak-arakan"', false);
    }
}
