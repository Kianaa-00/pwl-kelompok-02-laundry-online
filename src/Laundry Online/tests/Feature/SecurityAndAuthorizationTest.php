<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $email, string $whatsapp, string $role): User
    {
        $user = new User([
            'name'     => ucfirst($role) . ' Test',
            'email'    => $email,
            'whatsapp' => $whatsapp,
            'password' => 'Rahasia#2026',
        ]);
        $user->role = $role;
        $user->save();

        return $user;
    }

    public function test_guest_can_register_and_role_is_forced_pelanggan(): void
    {
        $response = $this->post('/register', [
            'name'                  => 'Pelanggan Baru',
            'email'                 => 'baru@amarlaundry.test',
            'whatsapp'              => '081299990001',
            'password'              => 'Kuat#2026',
            'password_confirmation' => 'Kuat#2026',
            'role'                  => 'admin', // upaya mass assignment
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', [
            'email' => 'baru@amarlaundry.test',
            'role'  => 'pelanggan',
        ]);
    }

    public function test_wrong_password_returns_generic_error(): void
    {
        $this->createUserWithRole('u@amarlaundry.test', '081200001111', 'pelanggan');

        $response = $this->from('/login')->post('/login', [
            'email'    => 'u@amarlaundry.test',
            'password' => 'SalahTotal123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_customer_cannot_access_admin_and_gets_403(): void
    {
        $customer = $this->createUserWithRole('c@amarlaundry.test', '081200002222', 'pelanggan');

        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_customer_cannot_view_other_customers_order_idor(): void
    {
        $owner = $this->createUserWithRole('a@amarlaundry.test', '081200003333', 'pelanggan');
        $other = $this->createUserWithRole('b@amarlaundry.test', '081200004444', 'pelanggan');
        $service = Service::create([
            'name' => 'Express', 'description' => '3 jam', 'price_per_kg' => 15000, 'duration' => '3 Jam', 'is_active' => true,
        ]);

        $order = new Order([
            'resi' => 'AMAR-9001', 'customer_name' => 'Owner', 'whatsapp' => '081200003333', 'address' => 'Jl. A',
        ]);
        $order->user_id = $owner->id;
        $order->status = 'Sedang Dicuci';
        $order->save();
        $order->orderDetail()->create(['service_id' => $service->id, 'weight' => 2, 'unit_price' => 15000, 'subtotal' => 30000]);

        $this->actingAs($other)->get('/lacak/AMAR-9001')->assertForbidden();
        $this->actingAs($owner)->get('/lacak/AMAR-9001')->assertOk();
    }

    public function test_api_requires_sanctum_and_filters_ownership(): void
    {
        $owner = $this->createUserWithRole('api1@amarlaundry.test', '081200005555', 'pelanggan');
        $other = $this->createUserWithRole('api2@amarlaundry.test', '081200006666', 'pelanggan');
        $service = Service::create([
            'name' => 'Reguler', 'description' => '1 hari', 'price_per_kg' => 8000, 'duration' => '1 Hari', 'is_active' => true,
        ]);

        $order = new Order([
            'resi' => 'AMAR-9002', 'customer_name' => 'Owner API', 'whatsapp' => '081200005555', 'address' => 'Jl. B',
        ]);
        $order->user_id = $owner->id;
        $order->status = 'Menunggu Antar';
        $order->save();
        $order->orderDetail()->create(['service_id' => $service->id, 'weight' => 3, 'unit_price' => 8000, 'subtotal' => 24000]);

        $this->getJson('/api/orders')->assertUnauthorized();

        Sanctum::actingAs($other);
        $this->getJson('/api/orders')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/orders/AMAR-9002')->assertForbidden();
    }
}
