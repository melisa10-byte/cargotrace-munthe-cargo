<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ExternalApiService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EtaAndExceptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_deterministic_eta_and_delay_severity_rules(): void
    {
        $etaService = app(EtaService::class);
        $expected = Carbon::parse('2026-12-01 12:00:00');

        // On time
        $onTime = $etaService->evaluate($expected, Carbon::parse('2026-12-01 12:00:00'));
        $this->assertFalse($onTime['is_delayed']);
        $this->assertEquals('NONE', $onTime['delay_severity']);

        // 0-6 hours => LOW
        $low = $etaService->evaluate($expected, Carbon::parse('2026-12-01 16:00:00'));
        $this->assertTrue($low['is_delayed']);
        $this->assertEquals(4.0, $low['delay_hours']);
        $this->assertEquals('LOW', $low['delay_severity']);

        // >6-24 hours => MEDIUM
        $medium = $etaService->evaluate($expected, Carbon::parse('2026-12-02 06:00:00'));
        $this->assertTrue($medium['is_delayed']);
        $this->assertEquals(18.0, $medium['delay_hours']);
        $this->assertEquals('MEDIUM', $medium['delay_severity']);

        // >24 hours => HIGH
        $high = $etaService->evaluate($expected, Carbon::parse('2026-12-03 00:00:00'));
        $this->assertTrue($high['is_delayed']);
        $this->assertEquals(36.0, $high['delay_hours']);
        $this->assertEquals('HIGH', $high['delay_severity']);

        // Configurable group threshold (e.g. 12 hours)
        SystemSetting::setValue('delay_threshold_hours', '12');
        $belowThreshold = $etaService->evaluate($expected, Carbon::parse('2026-12-01 20:00:00'));
        $this->assertFalse($belowThreshold['is_delayed']);
        $this->assertEquals(8.0, $belowThreshold['delay_hours']);
    }

    public function test_exception_reporting_and_resolution_workflow(): void
    {
        $operator = User::create([
            'name' => 'Op', 'email' => 'op-ex@test.local', 'role' => User::ROLE_OPERATOR,
            'password' => Hash::make('Password@123'), 'is_active' => true,
        ]);
        $customer = User::create([
            'name' => 'Cust', 'email' => 'cust-ex@test.local', 'role' => User::ROLE_CUSTOMER,
            'password' => Hash::make('Password@123'), 'is_active' => true,
        ]);
        $carrier = Carrier::create(['name' => 'Maersk', 'code' => 'MAEU', 'service_type' => 'SEA']);
        $origin = Location::create(['name' => 'JKT', 'code' => 'IDJKT', 'city' => 'Jakarta', 'country' => 'Indonesia', 'type' => 'PORT']);
        $dest = Location::create(['name' => 'RTM', 'code' => 'NLRTM', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'type' => 'PORT']);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-EX-3001',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_location_id' => $origin->id,
            'destination_location_id' => $dest->id,
            'cargo_type' => 'Coffee',
            'weight' => 5000,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(5),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
        ]);

        // Report exception + revised ETA (+30h -> HIGH delay)
        $reportRes = $this->actingAs($operator, 'sanctum')
            ->postJson("/api/shipments/{$shipment->id}/exceptions", [
                'exception_type' => 'CUSTOMS_HOLD',
                'severity' => 'HIGH',
                'title' => 'Customs Inspection Hold',
                'description' => 'Pending clearance document.',
                'estimated_arrival' => $shipment->expected_arrival->copy()->addHours(30)->toDateTimeString(),
            ]);

        $reportRes->assertStatus(201)->assertJsonPath('data.status', 'OPEN');
        $exceptionId = $reportRes->json('data.id');

        $shipment->refresh();
        $this->assertTrue($shipment->is_delayed);
        $this->assertEquals('HIGH', $shipment->delay_severity);

        // Move OPEN -> INVESTIGATING -> RESOLVED
        $this->actingAs($operator, 'sanctum')
            ->patchJson("/api/exceptions/{$exceptionId}", ['status' => 'INVESTIGATING'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'INVESTIGATING');

        $resolveRes = $this->actingAs($operator, 'sanctum')
            ->patchJson("/api/exceptions/{$exceptionId}", [
                'status' => 'RESOLVED',
                'resolution_notes' => 'Documents cleared.',
            ]);
        $resolveRes->assertStatus(200)->assertJsonPath('data.status', 'RESOLVED');
        $this->assertNotNull($resolveRes->json('data.resolved_at'));

        // Cannot reopen resolved exception
        $this->actingAs($operator, 'sanctum')
            ->patchJson("/api/exceptions/{$exceptionId}", ['status' => 'OPEN'])
            ->assertStatus(422);
    }

    public function test_external_geocoding_and_weather_apis_handle_success_responses(): void
    {
        $service = app(ExternalApiService::class);

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                ['display_name' => 'Port of Singapore', 'lat' => '1.2644', 'lon' => '103.8220', 'type' => 'harbour'],
            ], 200),
            'api.open-meteo.com/*' => Http::response([
                'current' => ['temperature_2m' => 29.4, 'wind_speed_10m' => 12.1, 'weather_code' => 2, 'time' => '2026-11-27T12:00'],
            ], 200),
        ]);

        $geoOk = $service->geocode('Port of Singapore');
        $this->assertTrue($geoOk['success']);
        $this->assertEquals(1.2644, $geoOk['data'][0]['latitude']);

        $weatherOk = $service->getWeather(1.2644, 103.8220);
        $this->assertTrue($weatherOk['success']);
        $this->assertEquals(29.4, $weatherOk['data']['temperature_c']);
    }

    public function test_external_geocoding_and_weather_apis_handle_errors_timeouts_and_empty_data(): void
    {
        $service = app(ExternalApiService::class);

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([], 200),
            'api.open-meteo.com/*' => Http::response(['error' => true], 500),
        ]);

        $geoEmpty = $service->geocode('UnknownPlaceXYZ');
        $this->assertFalse($geoEmpty['success']);

        $weatherFail = $service->getWeather(0, 0);
        $this->assertFalse($weatherFail['success']);
    }
}
