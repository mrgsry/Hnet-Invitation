<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        return User::create([
            'name' => 'Pengguna '.ucwords($role),
            'email' => $role.'-'.uniqid().'@khitan.test',
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_customer_terlarang_mengakses_admin(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)->get('/admin')->assertForbidden();
    }

    public function test_admin_melihat_ringkasan_dan_kartu_statistik(): void
    {
        $admin = $this->makeUser('admin');

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertOk();
        $response->assertSee('Ringkasan');
        $response->assertSee('Pendapatan bulan ini');
        $response->assertSee('Undangan aktif');
        $response->assertSee('Pengerjaan aktif');
    }

    public function test_dashboard_memuat_order_yang_menunggu_verifikasi(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer');

        Order::create([
            'order_code' => 'ORD-TEST-001',
            'user_id' => $customer->id,
            'template_id' => null,
            'setup_mode' => 'self_service',
            'status' => 'waiting_verification',
            'amount' => '119000.00',
        ]);

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertOk();
        $response->assertSee('ORD-TEST-001');
        $response->assertSee($customer->name);
    }

    public function test_sidebar_menampilkan_badge_jumlah_verifikasi(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer');

        Order::create([
            'order_code' => 'ORD-TEST-002',
            'user_id' => $customer->id,
            'status' => 'waiting_verification',
        ]);

        Order::create([
            'order_code' => 'ORD-TEST-003',
            'user_id' => $customer->id,
            'status' => 'waiting_verification',
        ]);

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertOk();
        $response->assertSee('bg-red-500', false); // badge menu Order muncul
    }
}
