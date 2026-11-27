<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ShipmentAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;
    private User $customer;
    private Carrier $carrier;
    private Location $origin;
    private Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::create([
            'name' => 'Operator', 'email' => 'op@cargotrace.test', 'role' => User::ROLE_OPERATOR,
            'password' => Hash::make('Password@123'), 'is_active' => true,
        ]);
        $this->customer = User::create([
            'name' => 'Customer', 'email' => 'cust@cargotrace.test', 'role' => User::ROLE_CUSTOMER,
            'password' => Hash::make('Password@123'), 'is_active' => true,
        ]);
        $this->carrier = Carrier::create(['name' => 'DHL', 'code' => 'DHL', 'service_type' => 'AIR']);
        $this->origin = Location::create([
            'name' => 'Port Jakarta', 'code' => 'IDJKT', 'city' => 'Jakarta', 'country' => 'Indonesia',
            'type' => 'PORT', 'latitude' => -6.1025, 'longitude' => 106.8805,
        ]);
        $this->destination = Location::create([
            'name' => 'Port Rotterdam', 'code' => 'NLRTM', 'city' => 'Rotterdam', 'country' => 'Netherlands',
            'type' => 'PORT', 'latitude' => 51.9244, 'longitude' => 4.4777,
        ]);
    }

    public function test_operator_can_crud_shipment_via_api_and_validation_is_enforced(): void
    {
        // Validation check (same origin & destination + negative weight)
        $this->actingAs($this->operator, 'sanctum')->postJson('/api/shipments', [
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->origin->id,
            'cargo_type' => 'Electronics',
            'weight' => -10,
            'expected_departure' => now()->toDateTimeString(),
            'expected_arrival' => now()->subDay()->toDateTimeString(),
        ])->assertStatus(422)->assertJsonValidationErrors(['destination_location_id', 'weight', 'expected_arrival']);

        // Create valid shipment
        $createRes = $this->actingAs($this->operator, 'sanctum')->postJson('/api/shipments', [
            'shipment_number' => 'CT-API-1001',
            'reference_number' => 'REF-900',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Electronics',
            'weight' => 1250.5,
            'volume' => 4.2,
            'expected_departure' => now()->toDateTimeString(),
            'expected_arrival' => now()->addDays(5)->toDateTimeString(),
            'items' => [
                ['item_name' => 'Server Rack', 'sku' => 'SRV-1', 'quantity' => 2, 'weight' => 1250.5],
            ],
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.shipment_number', 'CT-API-1001')
            ->assertJsonPath('data.current_status', 'CREATED');

        $shipmentId = $createRes->json('data.id');

        // Read & filter
        $this->actingAs($this->operator, 'sanctum')
            ->getJson('/api/shipments?search=CT-API-1001')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);

        // Update
        $this->actingAs($this->operator, 'sanctum')
            ->patchJson("/api/shipments/{$shipmentId}", [
                'cargo_type' => 'Medical Equipment',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.cargo_type', 'Medical Equipment');

        // Delete
        $this->actingAs($this->operator, 'sanctum')
            ->deleteJson("/api/shipments/{$shipmentId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('shipments', ['id' => $shipmentId]);
    }

    public function test_lifecycle_transitions_are_enforced_and_tracking_events_are_append_only(): void
    {
        $createRes = $this->actingAs($this->operator, 'sanctum')->postJson('/api/shipments', [
            'shipment_number' => 'CT-LIFE-2001',
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_location_id' => $this->origin->id,
            'destination_location_id' => $this->destination->id,
            'cargo_type' => 'Machinery',
            'weight' => 3000,
            'expected_departure' => now()->toDateTimeString(),
            'expected_arrival' => now()->addDays(7)->toDateTimeString(),
        ]);

        $shipmentId = $createRes->json('data.id');

        // Invalid jump: CREATED -> DELIVERED must fail with 422
        $this->actingAs($this->operator, 'sanctum')
            ->postJson("/api/shipments/{$shipmentId}/tracking", [
                'status' => Shipment::STATUS_DELIVERED,
                'occurred_at' => now()->addMinute()->toDateTimeString(),
                'location_name' => 'Rotterdam',
                'description' => 'Attempted illegal skip',
            ])->assertStatus(422);

        // Valid sequence: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
        $t = now()->addMinutes(5);
        foreach ([Shipment::STATUS_BOOKED, Shipment::STATUS_PICKED_UP, Shipment::STATUS_IN_TRANSIT, Shipment::STATUS_DELIVERED] as $idx => $nextStatus) {
            $this->actingAs($this->operator, 'sanctum')
                ->postJson("/api/shipments/{$shipmentId}/tracking", [
                    'status' => $nextStatus,
                    'occurred_at' => $t->copy()->addMinutes($idx * 10)->toDateTimeString(),
                    'location_name' => "Checkpoint {$nextStatus}",
                    'latitude' => 10.0 + $idx,
                    'longitude' => 50.0 + $idx,
                    'description' => "Progressed to {$nextStatus}",
                ])->assertStatus(201);
        }

        // DELIVERED is terminal: cannot transition back
        $this->actingAs($this->operator, 'sanctum')
            ->postJson("/api/shipments/{$shipmentId}/tracking", [
                'status' => Shipment::STATUS_IN_TRANSIT,
                'occurred_at' => $t->copy()->addHour()->toDateTimeString(),
                'location_name' => 'Reopen attempt',
                'description' => 'Should fail',
            ])->assertStatus(422);

        // Verify append-only history preserved (1 initial CREATED + 4 transitions = 5 events)
        $trackingRes = $this->actingAs($this->operator, 'sanctum')
            ->getJson("/api/shipments/{$shipmentId}/tracking");
        $trackingRes->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('current_status', 'DELIVERED')
            ->assertJsonPath('current_location', 'Checkpoint DELIVERED');
    }
}
