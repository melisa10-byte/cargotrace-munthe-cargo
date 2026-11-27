<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\SystemSetting;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CargoTraceSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default System Threshold Settings
        SystemSetting::setValue('delay_threshold_hours', '0', 'Minimum delay hours to flag shipment as delayed');
        SystemSetting::setValue('low_delay_max_hours', '6', 'Maximum hours for LOW delay severity');
        SystemSetting::setValue('medium_delay_max_hours', '24', 'Maximum hours for MEDIUM delay severity');

        // 2. Demo Users (3 Roles)
        $admin = User::updateOrCreate(
            ['email' => 'admin@cargotrace.local'],
            [
                'name' => 'Aulia Rahman (Admin)',
                'role' => User::ROLE_ADMIN,
                'phone' => '+62-21-5550101',
                'company_name' => 'CargoTrace HQ',
                'is_active' => true,
                'password' => Hash::make('Admin@12345'),
            ]
        );

        $operator = User::updateOrCreate(
            ['email' => 'operator@cargotrace.local'],
            [
                'name' => 'Budi Santoso (Operator)',
                'role' => User::ROLE_OPERATOR,
                'phone' => '+62-21-5550102',
                'company_name' => 'CargoTrace Operations',
                'is_active' => true,
                'password' => Hash::make('Operator@12345'),
            ]
        );

        $customer1 = User::updateOrCreate(
            ['email' => 'customer1@cargotrace.local'],
            [
                'name' => 'Siti Hartono',
                'role' => User::ROLE_CUSTOMER,
                'phone' => '+62-21-5550201',
                'company_name' => 'PT Nusantara Exports',
                'is_active' => true,
                'password' => Hash::make('Customer@12345'),
            ]
        );

        $customer2 = User::updateOrCreate(
            ['email' => 'customer2@cargotrace.local'],
            [
                'name' => 'Daniel Tan',
                'role' => User::ROLE_CUSTOMER,
                'phone' => '+65-6555-0302',
                'company_name' => 'Pacific Rim Retail Pte Ltd',
                'is_active' => true,
                'password' => Hash::make('Customer@12345'),
            ]
        );

        // 3. Carriers
        $carriersData = [
            ['name' => 'Maersk Line', 'code' => 'MAEU', 'service_type' => 'SEA', 'contact_email' => 'ops@maersk-demo.local', 'contact_phone' => '+45-3363-3363'],
            ['name' => 'Singapore Airlines Cargo', 'code' => 'SQC', 'service_type' => 'AIR', 'contact_email' => 'cargo@sq-demo.local', 'contact_phone' => '+65-6542-3333'],
            ['name' => 'DHL Global Forwarding', 'code' => 'DHLGF', 'service_type' => 'MULTIMODAL', 'contact_email' => 'tracking@dhl-demo.local', 'contact_phone' => '+49-228-1820'],
            ['name' => 'CMA CGM', 'code' => 'CMDU', 'service_type' => 'SEA', 'contact_email' => 'support@cmacgm-demo.local', 'contact_phone' => '+33-4-8891-9000'],
            ['name' => 'Nippon Express', 'code' => 'NXJP', 'service_type' => 'LAND', 'contact_email' => 'dispatch@nx-demo.local', 'contact_phone' => '+81-3-6251-1111'],
        ];

        $carriers = [];
        foreach ($carriersData as $row) {
            $carriers[$row['code']] = Carrier::updateOrCreate(['code' => $row['code']], [...$row, 'is_active' => true]);
        }

        // 4. Locations with real coordinates
        $locationsData = [
            ['name' => 'Port of Tanjung Priok', 'code' => 'IDJKT', 'city' => 'Jakarta', 'country' => 'Indonesia', 'type' => 'PORT', 'latitude' => -6.1025, 'longitude' => 106.8805],
            ['name' => 'Port of Singapore', 'code' => 'SGSIN', 'city' => 'Singapore', 'country' => 'Singapore', 'type' => 'PORT', 'latitude' => 1.2644, 'longitude' => 103.8220],
            ['name' => 'Port of Rotterdam', 'code' => 'NLRTM', 'city' => 'Rotterdam', 'country' => 'Netherlands', 'type' => 'PORT', 'latitude' => 51.9244, 'longitude' => 4.4777],
            ['name' => 'Port of Hamburg', 'code' => 'DEHAM', 'city' => 'Hamburg', 'country' => 'Germany', 'type' => 'PORT', 'latitude' => 53.5413, 'longitude' => 9.9841],
            ['name' => 'Port of Shanghai', 'code' => 'CNSHA', 'city' => 'Shanghai', 'country' => 'China', 'type' => 'PORT', 'latitude' => 31.2304, 'longitude' => 121.4737],
            ['name' => 'Port of Los Angeles', 'code' => 'USLAX', 'city' => 'Los Angeles', 'country' => 'United States', 'type' => 'PORT', 'latitude' => 33.7405, 'longitude' => -118.2720],
            ['name' => 'Port Botany', 'code' => 'AUSYD', 'city' => 'Sydney', 'country' => 'Australia', 'type' => 'PORT', 'latitude' => -33.9715, 'longitude' => 151.2244],
            ['name' => 'Narita Cargo Hub', 'code' => 'JPNRT', 'city' => 'Tokyo', 'country' => 'Japan', 'type' => 'AIRPORT', 'latitude' => 35.7720, 'longitude' => 140.3929],
        ];

        $locations = [];
        foreach ($locationsData as $row) {
            $locations[$row['code']] = Location::updateOrCreate(['code' => $row['code']], $row);
        }

        if (Shipment::count() > 0) {
            return;
        }

        $etaService = app(EtaService::class);
        $now = now();

        // Shipment 1: IN_TRANSIT + Delayed HIGH (36h) + OPEN CUSTOMS_HOLD
        $s1 = new Shipment([
            'shipment_number' => 'CT-20261120-SEA1',
            'reference_number' => 'PO-IND-8810',
            'customer_id' => $customer1->id,
            'carrier_id' => $carriers['MAEU']->id,
            'origin_location_id' => $locations['IDJKT']->id,
            'destination_location_id' => $locations['NLRTM']->id,
            'cargo_type' => 'Industrial Coffee & Cocoa Beans',
            'weight' => 18500.00,
            'volume' => 33.20,
            'expected_departure' => $now->copy()->subDays(10),
            'expected_arrival' => $now->copy()->addDays(4),
            'estimated_arrival' => $now->copy()->addDays(5)->addHours(12), // +36h HIGH delay
            'actual_departure' => $now->copy()->subDays(10)->addHours(3),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'current_location' => 'Port of Singapore Transshipment Hub',
            'notes' => 'Temperature-controlled 40ft container.',
            'created_by' => $operator->id,
        ]);
        $etaService->applyToShipment($s1)->save();
        $s1->items()->createMany([
            ['item_name' => 'Arabica Green Beans Grade A', 'sku' => 'COF-001', 'quantity' => 200, 'unit' => 'BAGS', 'weight' => 12000],
            ['item_name' => 'Fermented Cocoa Beans', 'sku' => 'COC-014', 'quantity' => 130, 'unit' => 'BAGS', 'weight' => 6500],
        ]);
        TrackingEvent::create([
            'shipment_id' => $s1->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'CREATED',
            'occurred_at' => $now->copy()->subDays(12), 'location_id' => $locations['IDJKT']->id,
            'location_name' => 'Port of Tanjung Priok, Jakarta', 'latitude' => -6.1025, 'longitude' => 106.8805,
            'description' => 'Shipment order created and container allocated.', 'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s1->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'BOOKED',
            'occurred_at' => $now->copy()->subDays(11), 'location_id' => $locations['IDJKT']->id,
            'location_name' => 'Port of Tanjung Priok, Jakarta', 'latitude' => -6.1025, 'longitude' => 106.8805,
            'description' => 'Booking confirmed with Maersk Line vessel.', 'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s1->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'PICKED_UP',
            'occurred_at' => $now->copy()->subDays(10), 'location_id' => $locations['IDJKT']->id,
            'location_name' => 'Port of Tanjung Priok, Jakarta', 'latitude' => -6.1025, 'longitude' => 106.8805,
            'description' => 'Container gated in and loaded onto feeder vessel.', 'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s1->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'IN_TRANSIT',
            'occurred_at' => $now->copy()->subDays(7), 'location_id' => $locations['SGSIN']->id,
            'location_name' => 'Port of Singapore Transshipment Hub', 'latitude' => 1.2644, 'longitude' => 103.8220,
            'description' => 'Arrived at Singapore hub awaiting customs inspection.', 'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s1->id, 'event_type' => 'EXCEPTION', 'status' => 'IN_TRANSIT',
            'occurred_at' => $now->copy()->subDays(6), 'location_id' => $locations['SGSIN']->id,
            'location_name' => 'Port of Singapore Transshipment Hub', 'latitude' => 1.2644, 'longitude' => 103.8220,
            'description' => '[EXCEPTION: CUSTOMS_HOLD | HIGH] Phytosanitary certificate verification required.', 'created_by' => $operator->id,
        ]);
        ShipmentException::create([
            'shipment_id' => $s1->id, 'exception_type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'status' => 'OPEN',
            'title' => 'Phytosanitary Document Inspection Hold',
            'description' => 'Singapore customs requested original phytosanitary certificate verification before mainline vessel loading.',
            'detected_at' => $now->copy()->subDays(6), 'reported_by' => $operator->id,
        ]);

        // Shipment 2: IN_TRANSIT + Delayed MEDIUM (14h) + INVESTIGATING WEATHER_DELAY
        $s2 = new Shipment([
            'shipment_number' => 'CT-20261122-AIR2',
            'reference_number' => 'PO-PAC-3321',
            'customer_id' => $customer2->id,
            'carrier_id' => $carriers['SQC']->id,
            'origin_location_id' => $locations['CNSHA']->id,
            'destination_location_id' => $locations['USLAX']->id,
            'cargo_type' => 'Consumer Electronics',
            'weight' => 4200.50,
            'volume' => 12.80,
            'expected_departure' => $now->copy()->subDays(3),
            'expected_arrival' => $now->copy()->addDays(1),
            'estimated_arrival' => $now->copy()->addDays(1)->addHours(14), // +14h MEDIUM delay
            'actual_departure' => $now->copy()->subDays(3)->addHours(2),
            'current_status' => Shipment::STATUS_IN_TRANSIT,
            'current_location' => 'Narita Cargo Hub, Tokyo',
            'created_by' => $operator->id,
        ]);
        $etaService->applyToShipment($s2)->save();
        $s2->items()->create([
            'item_name' => 'Smart Display Modules', 'sku' => 'ELC-409', 'quantity' => 450, 'unit' => 'CTNS', 'weight' => 4200.50,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s2->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'CREATED',
            'occurred_at' => $now->copy()->subDays(4), 'location_id' => $locations['CNSHA']->id,
            'location_name' => 'Port of Shanghai, Shanghai', 'latitude' => 31.2304, 'longitude' => 121.4737,
            'description' => 'Air freight airway bill generated.', 'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s2->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'IN_TRANSIT',
            'occurred_at' => $now->copy()->subDays(2), 'location_id' => $locations['JPNRT']->id,
            'location_name' => 'Narita Cargo Hub, Tokyo', 'latitude' => 35.7720, 'longitude' => 140.3929,
            'description' => 'Transferred at Narita transit hub.', 'created_by' => $operator->id,
        ]);
        ShipmentException::create([
            'shipment_id' => $s2->id, 'exception_type' => 'WEATHER_DELAY', 'severity' => 'MEDIUM', 'status' => 'INVESTIGATING',
            'title' => 'Trans-Pacific Headwind & Storm Reroute',
            'description' => 'Flight rescheduled by 14 hours due to severe turbulence corridor over North Pacific.',
            'detected_at' => $now->copy()->subDay(), 'reported_by' => $operator->id,
        ]);

        // Shipment 3: DELIVERED On Time (Customer 1)
        $s3 = new Shipment([
            'shipment_number' => 'CT-20261110-DEL3',
            'reference_number' => 'PO-IND-7704',
            'customer_id' => $customer1->id,
            'carrier_id' => $carriers['DHLGF']->id,
            'origin_location_id' => $locations['IDJKT']->id,
            'destination_location_id' => $locations['AUSYD']->id,
            'cargo_type' => 'Textiles & Apparel',
            'weight' => 7800.00,
            'volume' => 19.50,
            'expected_departure' => $now->copy()->subDays(16),
            'expected_arrival' => $now->copy()->subDays(2),
            'estimated_arrival' => $now->copy()->subDays(2)->subHours(4),
            'actual_departure' => $now->copy()->subDays(16),
            'actual_arrival' => $now->copy()->subDays(2)->subHours(4),
            'current_status' => Shipment::STATUS_DELIVERED,
            'current_location' => 'Port Botany, Sydney',
            'created_by' => $operator->id,
        ]);
        $etaService->applyToShipment($s3)->save();
        TrackingEvent::create([
            'shipment_id' => $s3->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'CREATED',
            'occurred_at' => $now->copy()->subDays(17), 'location_id' => $locations['IDJKT']->id,
            'location_name' => 'Port of Tanjung Priok, Jakarta', 'latitude' => -6.1025, 'longitude' => 106.8805,
            'description' => 'Shipment registered.', 'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s3->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'IN_TRANSIT',
            'occurred_at' => $now->copy()->subDays(12), 'location_id' => $locations['SGSIN']->id,
            'location_name' => 'Port of Singapore, Singapore', 'latitude' => 1.2644, 'longitude' => 103.8220,
            'description' => 'Departed Singapore toward Sydney.', 'created_by' => $operator->id,
        ]);
        TrackingEvent::create([
            'shipment_id' => $s3->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'DELIVERED',
            'occurred_at' => $now->copy()->subDays(2)->subHours(4), 'location_id' => $locations['AUSYD']->id,
            'location_name' => 'Port Botany, Sydney', 'latitude' => -33.9715, 'longitude' => 151.2244,
            'description' => 'Delivered and signed by consignee.', 'created_by' => $operator->id,
        ]);
        ShipmentException::create([
            'shipment_id' => $s3->id, 'exception_type' => 'DOCUMENTATION_ISSUE', 'severity' => 'LOW', 'status' => 'RESOLVED',
            'title' => 'Packing List Weight Typo Corrected',
            'description' => 'Minor gross weight discrepancy corrected prior to customs clearance.',
            'detected_at' => $now->copy()->subDays(13), 'resolved_at' => $now->copy()->subDays(12),
            'resolution_notes' => 'Revised commercial packing list uploaded and approved.',
            'reported_by' => $operator->id, 'resolved_by' => $operator->id,
        ]);

        // Shipment 4: PICKED_UP + Delayed LOW (4h) (Customer 2)
        $s4 = new Shipment([
            'shipment_number' => 'CT-20261125-PKP4',
            'reference_number' => 'PO-PAC-4012',
            'customer_id' => $customer2->id,
            'carrier_id' => $carriers['CMDU']->id,
            'origin_location_id' => $locations['SGSIN']->id,
            'destination_location_id' => $locations['DEHAM']->id,
            'cargo_type' => 'Medical Diagnostic Kits',
            'weight' => 3100.00,
            'volume' => 9.40,
            'expected_departure' => $now->copy()->subDay(),
            'expected_arrival' => $now->copy()->addDays(12),
            'estimated_arrival' => $now->copy()->addDays(12)->addHours(4), // +4h LOW delay
            'actual_departure' => $now->copy()->subHours(18),
            'current_status' => Shipment::STATUS_PICKED_UP,
            'current_location' => 'Port of Singapore, Singapore',
            'created_by' => $operator->id,
        ]);
        $etaService->applyToShipment($s4)->save();
        TrackingEvent::create([
            'shipment_id' => $s4->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'PICKED_UP',
            'occurred_at' => $now->copy()->subHours(18), 'location_id' => $locations['SGSIN']->id,
            'location_name' => 'Port of Singapore, Singapore', 'latitude' => 1.2644, 'longitude' => 103.8220,
            'description' => 'Cargo picked up from warehouse and staged at terminal.', 'created_by' => $operator->id,
        ]);

        // Shipment 5: BOOKED On Time (Customer 1)
        $s5 = new Shipment([
            'shipment_number' => 'CT-20261126-BKD5',
            'reference_number' => 'PO-IND-9025',
            'customer_id' => $customer1->id,
            'carrier_id' => $carriers['NXJP']->id,
            'origin_location_id' => $locations['JPNRT']->id,
            'destination_location_id' => $locations['IDJKT']->id,
            'cargo_type' => 'Precision Robotics Parts',
            'weight' => 1450.00,
            'volume' => 5.10,
            'expected_departure' => $now->copy()->addDay(),
            'expected_arrival' => $now->copy()->addDays(5),
            'estimated_arrival' => $now->copy()->addDays(5),
            'current_status' => Shipment::STATUS_BOOKED,
            'current_location' => 'Narita Cargo Hub, Tokyo',
            'created_by' => $operator->id,
        ]);
        $etaService->applyToShipment($s5)->save();
        TrackingEvent::create([
            'shipment_id' => $s5->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'BOOKED',
            'occurred_at' => $now->copy()->subHours(6), 'location_id' => $locations['JPNRT']->id,
            'location_name' => 'Narita Cargo Hub, Tokyo', 'latitude' => 35.7720, 'longitude' => 140.3929,
            'description' => 'Space booked with Nippon Express.', 'created_by' => $operator->id,
        ]);

        // Shipment 6: CREATED On Time (Customer 2)
        $s6 = new Shipment([
            'shipment_number' => 'CT-20261127-NEW6',
            'reference_number' => 'PO-PAC-5110',
            'customer_id' => $customer2->id,
            'carrier_id' => $carriers['MAEU']->id,
            'origin_location_id' => $locations['NLRTM']->id,
            'destination_location_id' => $locations['SGSIN']->id,
            'cargo_type' => 'Specialty Chemicals',
            'weight' => 9600.00,
            'volume' => 16.00,
            'expected_departure' => $now->copy()->addDays(2),
            'expected_arrival' => $now->copy()->addDays(20),
            'estimated_arrival' => $now->copy()->addDays(20),
            'current_status' => Shipment::STATUS_CREATED,
            'current_location' => 'Port of Rotterdam, Rotterdam',
            'created_by' => $operator->id,
        ]);
        $etaService->applyToShipment($s6)->save();
        TrackingEvent::create([
            'shipment_id' => $s6->id, 'event_type' => 'STATUS_UPDATE', 'status' => 'CREATED',
            'occurred_at' => $now->copy()->subHours(2), 'location_id' => $locations['NLRTM']->id,
            'location_name' => 'Port of Rotterdam, Rotterdam', 'latitude' => 51.9244, 'longitude' => 4.4777,
            'description' => 'Shipment created and awaiting carrier booking.', 'created_by' => $operator->id,
        ]);

        // Notifications & Audit Logs
        Notification::create([
            'user_id' => $customer1->id,
            'shipment_id' => $s1->id,
            'type' => 'EXCEPTION_REPORTED',
            'title' => "Exception on {$s1->shipment_number}: CUSTOMS_HOLD",
            'message' => 'Phytosanitary Document Inspection Hold detected at Port of Singapore. ETA revised (+36h).',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $customer2->id,
            'shipment_id' => $s2->id,
            'type' => 'DELAY_ALERT',
            'title' => "Delay Alert: {$s2->shipment_number}",
            'message' => 'Trans-Pacific storm reroute caused a 14h MEDIUM delay.',
            'is_read' => false,
        ]);

        AuditLog::create([
            'actor_id' => $admin->id,
            'action' => 'SYSTEM_SEEDED',
            'entity_type' => 'System',
            'entity_id' => null,
            'description' => 'Initial demonstration dataset seeded for CargoTrace.',
            'ip_address' => '127.0.0.1',
        ]);
    }
}
