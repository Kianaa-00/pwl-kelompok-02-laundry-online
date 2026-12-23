<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_on_protected_web_routes(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.datapesan'))->assertRedirect(route('login'));
        $this->get(route('admin.kasir'))->assertRedirect(route('login'));
        $this->get(route('admin.laporan'))->assertRedirect(route('login'));
        $this->get(route('pesan'))->assertRedirect(route('login'));
    }

    public function test_guest_gets_401_on_protected_api_routes(): void
    {
        $order = Order::factory()->create();

        $this->getJson(route('api.orders.index'))->assertUnauthorized();
        $this->getJson(route('api.orders.show', ['resi' => $order->resi]))->assertUnauthorized();
    }

    public function test_pelanggan_gets_403_on_admin_routes(): void
    {
        $pelanggan = User::factory()->pelanggan()->create();

        $this->actingAs($pelanggan)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($pelanggan)->get(route('admin.datapesan'))->assertForbidden();
        $this->actingAs($pelanggan)->get(route('admin.kasir'))->assertForbidden();
        $this->actingAs($pelanggan)->get(route('admin.laporan'))->assertForbidden();

        $order = Order::factory()->create(['user_id' => $pelanggan->id]);

        $this->actingAs($pelanggan)
            ->patch(route('admin.pesanan.update', ['id' => $order->id]), [
                'status' => 'Selesai',
            ])
            ->assertForbidden();
    }

    public function test_idor_pelanggan_cannot_view_other_users_order_web_and_api(): void
    {
        $owner = User::factory()->pelanggan()->create();
        $attacker = User::factory()->pelanggan()->create();

        $order = Order::factory()->create([
            'user_id' => $owner->id,
            'resi' => 'AMAR-IDOR01',
        ]);

        // Web IDOR check
        $this->actingAs($attacker)
            ->get(route('lacak.detail', ['resi' => $order->resi]))
            ->assertForbidden();

        // API IDOR check
        Sanctum::actingAs($attacker);
        $this->getJson(route('api.orders.show', ['resi' => $order->resi]))
            ->assertForbidden();

        // Owner still allowed
        $this->actingAs($owner)
            ->get(route('lacak.detail', ['resi' => $order->resi]))
            ->assertOk();
    }

    public function test_xss_payload_is_escaped_in_order_tracking_view(): void
    {
        $owner = User::factory()->pelanggan()->create();
        $service = Service::factory()->create();
        $payload = '<script>alert("XSS")</script>';

        $order = Order::factory()->create([
            'user_id' => $owner->id,
            'resi' => 'AMAR-XSS001',
            'customer_name' => $payload,
            'notes' => $payload,
        ]);

        $order->orderDetail()->create([
            'service_id' => $service->id,
            'weight' => 2.0,
            'unit_price' => $service->price_per_kg,
            'subtotal' => 2.0 * $service->price_per_kg,
        ]);

        $response = $this->actingAs($owner)
            ->get(route('lacak.detail', ['resi' => $order->resi]))
            ->assertOk();

        $response->assertDontSee($payload, false);
        $response->assertSee('&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;', false);
    }

    public function test_user_password_is_hashed_and_not_plaintext(): void
    {
        $user = User::factory()->create([
            'password' => 'RahasiaKuat123!',
        ]);

        $this->assertNotSame('RahasiaKuat123!', $user->password);
        $this->assertTrue(Hash::check('RahasiaKuat123!', $user->password));
    }

    public function test_login_endpoint_is_rate_limited_after_repeated_failures(): void
    {
        User::factory()->create([
            'email' => 'uji-throttle@amarlaundry.com',
            'password' => 'PasswordBenar123!',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.process'), [
                'email' => 'uji-throttle@amarlaundry.com',
                'password' => 'PasswordSalah!',
            ]);
        }

        $this->post(route('login.process'), [
            'email' => 'uji-throttle@amarlaundry.com',
            'password' => 'PasswordSalah!',
        ])->assertStatus(429);
    }

    public function test_mass_assignment_cannot_escalate_role_or_order_status(): void
    {
        $user = new User();
        $user->fill([
            'name' => 'Pelanggan Biasa',
            'email' => 'mass@amarlaundry.com',
            'password' => 'PasswordAman123!',
            'role' => 'admin',
        ]);

        $this->assertNotSame('admin', $user->role);

        $order = new Order();
        $order->fill([
            'customer_name' => 'Budi',
            'whatsapp' => '081234567890',
            'address' => 'Jl. Contoh No. 1',
            'user_id' => 999,
            'status' => 'Selesai',
        ]);

        $this->assertNull($order->user_id);
        $this->assertNotSame('Selesai', $order->status);
    }
}