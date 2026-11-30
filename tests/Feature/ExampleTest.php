<?php

namespace Tests\Feature;

use Database\Seeders\CargoTraceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_pages_render_for_authenticated_roles(): void
    {
        $this->seed(CargoTraceSeeder::class);

        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertStatus(200);
        $this->get('/register')->assertStatus(200);

        $admin = \App\Models\User::where('email', 'admin@cargotrace.local')->firstOrFail();
        $shipment = \App\Models\Shipment::firstOrFail();

        $this->actingAs($admin)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('href="' . route('shipments.index') . '"', false)
            ->assertSee('id="hamburger-btn"', false);
        $this->actingAs($admin)->get('/shipments')->assertStatus(200);
        $this->actingAs($admin)->get('/map')->assertStatus(200)->assertSee('global-world-map');
        $this->actingAs($admin)->get('/shipments/create')->assertStatus(200);
        $this->actingAs($admin)->get("/shipments/{$shipment->id}")->assertStatus(200);
        $this->actingAs($admin)->get("/shipments/{$shipment->id}/edit")->assertStatus(200);
        $this->actingAs($admin)->get("/shipments/{$shipment->id}/timeline")->assertStatus(200);
        $this->actingAs($admin)->get("/shipments/{$shipment->id}/map")->assertStatus(200);
        $this->actingAs($admin)->get('/carriers')->assertStatus(200);
        $this->actingAs($admin)->get('/locations')->assertStatus(200);
        $this->actingAs($admin)->get('/exceptions')->assertStatus(200);
        $this->actingAs($admin)->get('/notifications')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/users')->assertStatus(200);
        $this->actingAs($admin)->get('/admin/audit-logs')->assertStatus(200);

        // Bilingual switcher verification (ID -> EN) including map page
        $this->actingAs($admin)->get('/lang/id')->assertRedirect();
        $this->actingAs($admin)->get('/dashboard')->assertStatus(200)->assertSee('Dasbor Operasional');
        $this->actingAs($admin)->get("/shipments/{$shipment->id}/map")
            ->assertStatus(200)
            ->assertSee('<meta name="app-locale" content="id">', false)
            ->assertSee('Peta Rute Pelacakan');

        $this->actingAs($admin)->get('/lang/en')->assertRedirect();
        $this->actingAs($admin)->get('/dashboard')->assertStatus(200)->assertSee('Operations Dashboard');
        $this->actingAs($admin)->get("/shipments/{$shipment->id}/map")
            ->assertStatus(200)
            ->assertSee('<meta name="app-locale" content="en">', false)
            ->assertSee('Tracking Route Map');
    }
}
