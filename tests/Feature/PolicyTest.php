<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Invitation;
use App\Models\Order;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Otorisasi objek lintas customer (docs/08 §Otorisasi): resource milik
 * customer A tidak boleh terbuka oleh customer B — 404, bukan 403
 * (anti-enumeration). Admin boleh membuka semuanya.
 */
class PolicyTest extends TestCase
{
    use RefreshDatabase;

    private User $customerA;

    private User $customerB;

    private User $admin;

    private Order $orderA;

    private Invitation $invitationA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customerA = User::create([
            'name' => 'Customer A', 'email' => 'a@khitan.test', 'password' => bcrypt('password123'),
            'role' => 'customer', 'is_active' => true,
        ]);
        $this->customerB = User::create([
            'name' => 'Customer B', 'email' => 'b@khitan.test', 'password' => bcrypt('password123'),
            'role' => 'customer', 'is_active' => true,
        ]);
        $this->admin = User::create([
            'name' => 'Admin', 'email' => 'admin@khitan.test', 'password' => bcrypt('password123'),
            'role' => 'admin', 'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Khitanan', 'slug' => 'khitanan-policy']);
        $template = Template::create([
            'name' => 'Khitan Classic — Policy', 'slug' => 'khitan-classic-policy',
            'folder_path' => 'khitan-classic', 'category_id' => $category->id,
            'price' => 99000, 'is_active' => true,
        ]);

        $this->orderA = Order::create([
            'order_code' => 'INV-TEST-0001', 'user_id' => $this->customerA->id,
            'template_id' => $template->id, 'setup_mode' => 'self_service',
            'status' => 'waiting_verification', 'amount' => 149000, 'work_status' => 'todo',
        ]);
        $this->invitationA = Invitation::create([
            'user_id' => $this->customerA->id, 'template_id' => $template->id,
            'order_id' => $this->orderA->id, 'title' => 'Undangan A',
            'slug' => 'undangan-policy-a1', 'status' => 'published',
            'child_name' => 'Anak A',
        ]);
    }

    public function test_customer_b_terblokir_dari_order_customer_a(): void
    {
        $this->actingAs($this->customerB)
            ->get(route('customer.order.show', $this->orderA))->assertNotFound();

        $this->actingAs($this->customerB)
            ->post(route('customer.order.proof', $this->orderA))->assertNotFound();

        $this->actingAs($this->customerB)
            ->get(route('customer.order.brief.show', $this->orderA))->assertNotFound();
    }

    public function test_customer_b_terblokir_dari_undangan_customer_a(): void
    {
        $this->actingAs($this->customerB)
            ->get(route('customer.invitation.show', $this->invitationA))->assertNotFound();

        $this->actingAs($this->customerB)
            ->get(route('customer.invitation.edit', $this->invitationA))->assertNotFound();

        $this->actingAs($this->customerB)
            ->get(route('customer.gallery.index', $this->invitationA))->assertNotFound();

        $this->actingAs($this->customerB)
            ->post(route('customer.broadcast.links', $this->invitationA), ['message' => 'halo'])
            ->assertNotFound();
    }

    public function test_customer_a_membuka_miliknya_sendiri(): void
    {
        $this->actingAs($this->customerA)
            ->get(route('customer.order.show', $this->orderA))->assertOk();

        $this->actingAs($this->customerA)
            ->get(route('customer.invitation.show', $this->invitationA))->assertOk();
    }

    public function test_admin_membuka_semua_objek_customer(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.orders.show', $this->orderA))->assertOk();

        $this->actingAs($this->admin)
            ->get(route('admin.invitations.show', $this->invitationA))->assertOk();
    }
}
