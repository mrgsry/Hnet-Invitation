<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role): User
    {
        return User::create([
            'name' => 'Pengguna '.ucwords($role),
            'email' => $role.'@khitan.test',
            'password' => Hash::make('Password123!'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/app')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_admin_membuka_admin_dan_terblokir_di_app(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/app')->assertForbidden();
    }

    public function test_customer_membuka_app_dan_terblokir_di_admin(): void
    {
        $customer = $this->makeUser('customer');

        $this->actingAs($customer)->get('/app')->assertOk();
        $this->actingAs($customer)->get('/admin')->assertForbidden();
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $user = $this->makeUser('customer');
        $user->update(['is_active' => false]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_nomor_wa_dinormalisasi_saat_registrasi(): void
    {
        $response = $this->post('/register', [
            'name' => 'Coba Normalisasi',
            'phone' => '0812-3456-7890',
            'email' => 'normalisasi@khitan.test',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $user = User::where('email', 'normalisasi@khitan.test')->first();

        $this->assertNotNull($user);
        $this->assertSame('6281234567890', $user->phone);
        $this->assertSame('customer', $user->role);
        $this->assertAuthenticatedAs($user);
    }
}
