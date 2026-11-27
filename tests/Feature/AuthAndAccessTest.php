<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_cannot_access_protected_web_or_api_routes(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/shipments')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');

        $this->getJson('/api/user')->assertStatus(401)->assertJson(['success' => false]);
        $this->getJson('/api/shipments')->assertStatus(401)->assertJson(['success' => false]);
    }

    public function test_user_can_login_with_valid_credentials_and_fails_with_invalid_credentials(): void
    {
        $user = User::create([
            'name' => 'Test Operator',
            'email' => 'op@test.local',
            'role' => User::ROLE_OPERATOR,
            'password' => Hash::make('Secret@123'),
            'is_active' => true,
        ]);

        // Web invalid login
        $this->post('/login', [
            'email' => 'op@test.local',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Web valid login
        $this->post('/login', [
            'email' => 'op@test.local',
            'password' => 'Secret@123',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        // API invalid login
        $this->postJson('/api/login', [
            'email' => 'op@test.local',
            'password' => 'wrong-password',
        ])->assertStatus(401)->assertJson(['success' => false]);

        // API valid login
        $response = $this->postJson('/api/login', [
            'email' => 'op@test.local',
            'password' => 'Secret@123',
        ]);
        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'data' => ['user', 'token', 'token_type']]);
    }

    public function test_api_register_assigns_customer_role_and_blocks_privileged_actions(): void
    {
        $registerResponse = $this->postJson('/api/register', [
            'name' => 'New Customer',
            'email' => 'newcust@test.local',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
            'role' => 'admin', // Must be ignored by server
        ]);

        $registerResponse->assertStatus(201);
        $this->assertEquals('customer', $registerResponse->json('data.user.role'));

        $token = $registerResponse->json('data.token');

        // Customer cannot create carriers or shipments
        $this->withToken($token)->postJson('/api/carriers', [
            'name' => 'Unauthorized Carrier',
            'code' => 'UNAUTH',
            'service_type' => 'SEA',
        ])->assertStatus(403);

        $this->withToken($token)->postJson('/api/shipments', [])->assertStatus(403);
    }

    public function test_operator_cannot_access_admin_only_routes(): void
    {
        $operator = User::create([
            'name' => 'Op User',
            'email' => 'operator@test.local',
            'role' => User::ROLE_OPERATOR,
            'password' => Hash::make('Password@123'),
            'is_active' => true,
        ]);

        $this->actingAs($operator)->get('/admin/users')->assertStatus(403);
        $this->actingAs($operator)->get('/admin/audit-logs')->assertStatus(403);
        $this->actingAs($operator)->get('/carriers')->assertStatus(403);
        $this->actingAs($operator)->get('/locations')->assertStatus(403);

        $this->actingAs($operator, 'sanctum')->postJson('/api/carriers', [
            'name' => 'Test',
            'code' => 'TST',
            'service_type' => 'SEA',
        ])->assertStatus(403);
    }

    public function test_customer_can_only_view_own_shipments_on_web_and_api(): void
    {
        $cust1 = User::create([
            'name' => 'Cust 1', 'email' => 'c1@test.local', 'role' => User::ROLE_CUSTOMER,
            'password' => Hash::make('Password@123'), 'is_active' => true,
        ]);
        $cust2 = User::create([
            'name' => 'Cust 2', 'email' => 'c2@test.local', 'role' => User::ROLE_CUSTOMER,
            'password' => Hash::make('Password@123'), 'is_active' => true,
        ]);

        $carrier = Carrier::create(['name' => 'Maersk', 'code' => 'MAEU', 'service_type' => 'SEA']);
        $origin = Location::create(['name' => 'Jakarta', 'code' => 'IDJKT', 'city' => 'Jakarta', 'country' => 'Indonesia', 'type' => 'PORT']);
        $dest = Location::create(['name' => 'Singapore', 'code' => 'SGSIN', 'city' => 'Singapore', 'country' => 'Singapore', 'type' => 'PORT']);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-TEST-0001',
            'customer_id' => $cust1->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'General',
            'weight' => 1000,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(3),
            'current_status' => Shipment::STATUS_CREATED,
        ]);

        // Owner allowed
        $this->actingAs($cust1)->get("/shipments/{$shipment->id}")->assertStatus(200);
        $this->actingAs($cust1, 'sanctum')->getJson("/api/shipments/{$shipment->id}")->assertStatus(200);

        // Other customer forbidden
        $this->actingAs($cust2)->get("/shipments/{$shipment->id}")->assertStatus(403);
        $this->actingAs($cust2, 'sanctum')->getJson("/api/shipments/{$shipment->id}")->assertStatus(403);

        // Global map isolates shipments per customer
        $this->actingAs($cust1)->get('/map')->assertStatus(200)->assertSee('CT-TEST-0001');
        $this->actingAs($cust2)->get('/map')->assertStatus(200)->assertDontSee('CT-TEST-0001');
    }
}
