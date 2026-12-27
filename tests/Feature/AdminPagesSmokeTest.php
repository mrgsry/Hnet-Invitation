<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Smoke render seluruh halaman admin — memastikan semua Blade ter-compile
 * dan komponen UI tampil tanpa error (docs/04 §8).
 */
class AdminPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    private Category $category;

    private Template $template;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Smoke',
            'email' => 'smoke-admin-'.uniqid().'@khitan.test',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->customer = User::create([
            'name' => 'Smoke Customer',
            'email' => 'smoke-cust-'.uniqid().'@khitan.test',
            'password' => Hash::make('Password123!'),
            'role' => 'customer',
            'is_active' => true,
        ]);

        $this->category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan']);

        $this->template = Template::create([
            'category_id' => $this->category->id,
            'name' => 'KhitanClassic',
            'slug' => 'khitan-classic-'.uniqid(),
            'folder_path' => 'khitan-classic',
            'price' => '149000',
            'is_featured' => true,
        ]);
    }

    private function withOrder(): Order
    {
        $order = Order::create([
            'order_code' => 'ORD-SMOKE-'.substr(md5(uniqid()), 0, 6),
            'user_id' => $this->customer->id,
            'template_id' => $this->template->id,
            'setup_mode' => 'assisted',
            'status' => 'review',
            'amount' => '149000.00',
            'paid_at' => now(),
            'verified_by' => $this->admin->id,
            'verified_at' => now(),
        ]);

        Invitation::create([
            'user_id' => $this->customer->id,
            'template_id' => $this->template->id,
            'order_id' => $order->id,
            'slug' => 'smoke-'.substr(md5(uniqid()), 0, 8),
            'title' => 'Undangan Smoke',
            'child_name' => 'Anak Smoke',
            'status' => 'draft',
        ]);

        return $order;
    }

    public function test_semua_halaman_admin_ter_render(): void
    {
        $order = $this->withOrder();
        $invitation = $order->invitation;

        $pages = [
            '/admin',
            '/admin/kategori',
            '/admin/kategori/create',
            '/admin/kategori/'.$this->category->id.'/edit',
            '/admin/template',
            '/admin/template/create',
            '/admin/template/'.$this->template->id.'/edit',
            '/admin/undangan',
            '/admin/undangan?status=draft',
            '/admin/undangan?q=Smoke',
            '/admin/undangan/'.$invitation->slug,
            '/admin/undangan/'.$invitation->slug.'/edit',
            '/admin/order',
            '/admin/order?tab=dibayar',
            '/admin/order/'.$order->id,
            '/admin/pengerjaan',
            '/admin/pengerjaan/'.$order->id,
            '/admin/customer',
            '/admin/customer/'.$this->customer->id,
            '/admin/pengaturan',
        ];

        foreach ($pages as $page) {
            $this->actingAs($this->admin)->get($page)->assertOk();
        }
    }
}
