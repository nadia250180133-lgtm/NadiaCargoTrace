<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with comprehensive, realistic logistics data.
     */
    public function run(): void
    {
        // Nonaktifkan foreign key checks untuk refresh data yang bersih
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        AuditLog::truncate();
        Notification::truncate();
        ShipmentException::truncate();
        TrackingEvent::truncate();
        ShipmentItem::truncate();
        Shipment::truncate();
        Location::truncate();
        Carrier::truncate();
        User::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $passwordHash = Hash::make('password');
        $now = Carbon::now();

        // =========================================================================
        // 1. MASTER USERS (Slide 5: RBAC Role-Based Access Control)
        // =========================================================================
        $admin = User::create([
            'name' => 'Nadia Maulida',
            'email' => 'admin@cargotrace.com',
            'password' => $passwordHash,
            'role' => User::ROLE_ADMIN,
            'phone' => '+6281122334455',
        ]);

        $operator1 = User::create([
            'name' => 'Sarah Johnson',
            'email' => 'sarah@cargotrace.com',
            'password' => $passwordHash,
            'role' => User::ROLE_OPERATOR,
            'phone' => '+14155552671',
        ]);

        $operator2 = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@cargotrace.com',
            'password' => $passwordHash,
            'role' => User::ROLE_OPERATOR,
            'phone' => '+6281298765432',
        ]);

        $customer1 = User::create([
            'name' => 'PT Global Industries',
            'email' => 'procurement@globalind.com',
            'password' => $passwordHash,
            'role' => User::ROLE_CUSTOMER,
            'phone' => '+622157901234',
        ]);

        $customer2 = User::create([
            'name' => 'Tech Solutions Corp',
            'email' => 'logistics@techsolutions.com',
            'password' => $passwordHash,
            'role' => User::ROLE_CUSTOMER,
            'phone' => '+13125559812',
        ]);

        // =========================================================================
        // 2. MASTER CARRIERS (4 Ekspedisi Global & Domestik)
        // =========================================================================
        $fastShip = Carrier::create([
            'code' => 'FSL',
            'name' => 'FastShip Logistics',
            'phone' => '+1 800 555 3278',
            'email' => 'dispatch@fastshiplogistics.com',
            'status' => true,
        ]);

        $cargoPro = Carrier::create([
            'code' => 'CPX',
            'name' => 'CargoPro Express',
            'phone' => '+65 6789 0123',
            'email' => 'support@cargopro-express.com',
            'status' => true,
        ]);

        $nusantara = Carrier::create([
            'code' => 'NFP',
            'name' => 'Nusantara Freight Partners',
            'phone' => '+62 21 8901 2345',
            'email' => 'operations@nusantarafreight.co.id',
            'status' => true,
        ]);

        $maersk = Carrier::create([
            'code' => 'MGL',
            'name' => 'Maersk Global Line',
            'phone' => '+45 3363 3363',
            'email' => 'cargotrace@maersk.com',
            'status' => true,
        ]);

        // =========================================================================
        // 3. MASTER LOCATIONS (Hub Pelabuhan & Terminal dengan GPS Asli)
        // =========================================================================
        $locJkt = Location::create([
            'name' => 'Tanjung Priok Container Port',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'latitude' => -6.1018310,
            'longitude' => 106.8837050,
        ]);

        $locSgp = Location::create([
            'name' => 'Port of Singapore Mega Hub',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'latitude' => 1.2644000,
            'longitude' => 103.8400000,
        ]);

        $locSha = Location::create([
            'name' => 'Port of Shanghai Yangshan Terminal',
            'city' => 'Shanghai',
            'country' => 'China',
            'latitude' => 31.2304160,
            'longitude' => 121.4737010,
        ]);

        $locRtd = Location::create([
            'name' => 'Port of Rotterdam Gateway',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'latitude' => 51.9554000,
            'longitude' => 4.1431000,
        ]);

        $locLa = Location::create([
            'name' => 'Port of Los Angeles (Pier 400)',
            'city' => 'Los Angeles',
            'country' => 'United States',
            'latitude' => 33.7431800,
            'longitude' => -118.2672540,
        ]);

        $locSf = Location::create([
            'name' => 'San Francisco Bay Logistics Center',
            'city' => 'San Francisco',
            'country' => 'United States',
            'latitude' => 37.7749295,
            'longitude' => -122.4194155,
        ]);

        $locChi = Location::create([
            'name' => 'Chicago Intermodal Freight Terminal',
            'city' => 'Chicago',
            'country' => 'United States',
            'latitude' => 41.8781136,
            'longitude' => -87.6297982,
        ]);

        $locDal = Location::create([
            'name' => 'Dallas Inland Cargo Hub',
            'city' => 'Dallas',
            'country' => 'United States',
            'latitude' => 32.7766642,
            'longitude' => -96.7969879,
        ]);

        // =========================================================================
        // 4. SHIPMENTS DATASET (18 Data Pengiriman Realistis)
        // =========================================================================
        $shipmentsData = [
            // 1. In Transit & Delayed (Customs Hold di Singapore)
            [
                'shipment_number' => 'SHP-2026-00101',
                'customer_id' => $customer1->id,
                'carrier_id' => $maersk->id,
                'origin_id' => $locJkt->id,
                'destination_id' => $locRtd->id,
                'cargo_type' => 'Integrated Circuits & Microchips',
                'weight' => 12500.00,
                'volume' => 42.00,
                'expected_departure' => $now->copy()->subDays(12),
                'expected_arrival' => $now->copy()->addDays(6),
                'estimated_arrival' => $now->copy()->addDays(7)->addHours(8), // +32h
                'current_status' => 'CUSTOMS_HOLD',
                'delay_status' => 'DELAYED',
                'delay_duration_hours' => 32,
                'items' => [
                    ['item_name' => 'Microcontroller IC-9900', 'quantity' => 15000, 'weight' => 5200.00, 'length' => 120, 'width' => 80, 'height' => 140, 'hs_code' => '8542.31.00'],
                    ['item_name' => 'Lithium Polymer Modules', 'quantity' => 3500, 'weight' => 7300.00, 'length' => 120, 'width' => 100, 'height' => 150, 'hs_code' => '8507.60.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(12), 'location_id' => $locJkt->id, 'location_name' => 'Tanjung Priok Berth 101', 'lat' => -6.101831, 'lng' => 106.883705, 'desc' => 'Container sealed and loaded on vessel MGL Sovereign.'],
                    ['status' => 'IN_TRANSIT', 'occurred_at' => $now->copy()->subDays(8), 'location_id' => $locSgp->id, 'location_name' => 'Strait of Malacca Checkpoint', 'lat' => 1.150000, 'lng' => 103.500000, 'desc' => 'Vessel transiting westbound through navigational lane.'],
                    ['status' => 'CUSTOMS_HOLD', 'occurred_at' => $now->copy()->subDays(3), 'location_id' => $locSgp->id, 'location_name' => 'Port of Singapore Customs Berth', 'lat' => 1.264400, 'lng' => 103.840000, 'desc' => 'Physical inspection mandated by Singapore Customs for hazardous cargo documentation verification.', 'is_exception' => true],
                ],
                'exception' => [
                    'type' => 'CUSTOMS_HOLD',
                    'severity' => 'HIGH',
                    'status' => 'INVESTIGATING',
                    'description' => 'Customs hold placed at Singapore transshipment due to hazardous material documentation re-check.',
                    'detected_at' => $now->copy()->subDays(3),
                ]
            ],

            // 2. In Transit & Delayed (Weather Delay di Pasifik)
            [
                'shipment_number' => 'SHP-2026-00102',
                'customer_id' => $customer2->id,
                'carrier_id' => $fastShip->id,
                'origin_id' => $locSha->id,
                'destination_id' => $locLa->id,
                'cargo_type' => 'Consumer Electronics & Smart Displays',
                'weight' => 18400.00,
                'volume' => 58.50,
                'expected_departure' => $now->copy()->subDays(9),
                'expected_arrival' => $now->copy()->addDays(4),
                'estimated_arrival' => $now->copy()->addDays(5)->addHours(6), // +30h
                'current_status' => 'IN_TRANSIT',
                'delay_status' => 'DELAYED',
                'delay_duration_hours' => 30,
                'items' => [
                    ['item_name' => 'OLED 4K Display Panels', 'quantity' => 2400, 'weight' => 11200.00, 'length' => 150, 'width' => 90, 'height' => 160, 'hs_code' => '8528.52.00'],
                    ['item_name' => 'Digital Audio Interfaces', 'quantity' => 4000, 'weight' => 7200.00, 'length' => 100, 'width' => 80, 'height' => 120, 'hs_code' => '8518.22.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(9), 'location_id' => $locSha->id, 'location_name' => 'Shanghai Yangshan Berth 3', 'lat' => 31.230416, 'lng' => 121.473701, 'desc' => 'Vessel departed berth with export clearance.'],
                    ['status' => 'IN_TRANSIT', 'occurred_at' => $now->copy()->subDays(4), 'location_id' => null, 'location_name' => 'Mid-Pacific Corridor (35°N 165°E)', 'lat' => 35.000000, 'lng' => 165.000000, 'desc' => 'Vessel reduced cruising speed to 9 knots to steer around cyclone weather front.', 'is_exception' => true],
                ],
                'exception' => [
                    'type' => 'WEATHER_DELAY',
                    'severity' => 'HIGH',
                    'status' => 'OPEN',
                    'description' => 'Severe pacific sea storm triggered 48-hour rerouting and reduced speed protocol.',
                    'detected_at' => $now->copy()->subDays(4),
                ]
            ],

            // 3. In Transit (On Time)
            [
                'shipment_number' => 'SHP-2026-00103',
                'customer_id' => $customer1->id,
                'carrier_id' => $cargoPro->id,
                'origin_id' => $locSgp->id,
                'destination_id' => $locJkt->id,
                'cargo_type' => 'Industrial Robotic Arm Sensors',
                'weight' => 8600.00,
                'volume' => 28.00,
                'expected_departure' => $now->copy()->subDays(2),
                'expected_arrival' => $now->copy()->addDays(2),
                'estimated_arrival' => $now->copy()->addDays(2),
                'current_status' => 'IN_TRANSIT',
                'delay_status' => 'ON_TIME',
                'delay_duration_hours' => 0,
                'items' => [
                    ['item_name' => 'Optical Torque Sensors', 'quantity' => 500, 'weight' => 2100.00, 'length' => 80, 'width' => 60, 'height' => 80, 'hs_code' => '9031.80.00'],
                    ['item_name' => 'Pneumatic Actuator Valves', 'quantity' => 1200, 'weight' => 6500.00, 'length' => 120, 'width' => 80, 'height' => 100, 'hs_code' => '8481.20.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(2), 'location_id' => $locSgp->id, 'location_name' => 'Jurong Port Logistics Facility', 'lat' => 1.264400, 'lng' => 103.840000, 'desc' => 'Cargo received and cleared for feeder vessel transfer.'],
                    ['status' => 'IN_TRANSIT', 'occurred_at' => $now->copy()->subHours(12), 'location_id' => null, 'location_name' => 'Karimata Strait Transit', 'lat' => -1.500000, 'lng' => 108.200000, 'desc' => 'Vessel cruising at nominal speed of 18 knots towards Jakarta.'],
                ],
            ],

            // 4. In Transit (On Time) - Domestik US
            [
                'shipment_number' => 'SHP-2026-00104',
                'customer_id' => $customer2->id,
                'carrier_id' => $fastShip->id,
                'origin_id' => $locLa->id,
                'destination_id' => $locDal->id,
                'cargo_type' => 'High-Performance Cloud Server Racks',
                'weight' => 14000.00,
                'volume' => 45.00,
                'expected_departure' => $now->copy()->subDays(3),
                'expected_arrival' => $now->copy()->addDays(1),
                'estimated_arrival' => $now->copy()->addDays(1),
                'current_status' => 'IN_TRANSIT',
                'delay_status' => 'ON_TIME',
                'delay_duration_hours' => 0,
                'items' => [
                    ['item_name' => '42U Server Racks with Liquid Cooling', 'quantity' => 20, 'weight' => 9000.00, 'length' => 120, 'width' => 100, 'height' => 200, 'hs_code' => '8471.50.00'],
                    ['item_name' => 'Fiber Optic Patch Cables & Switches', 'quantity' => 80, 'weight' => 5000.00, 'length' => 100, 'width' => 80, 'height' => 120, 'hs_code' => '8517.62.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(3), 'location_id' => $locLa->id, 'location_name' => 'LA Intermodal Terminal 2', 'lat' => 33.743180, 'lng' => -118.267254, 'desc' => 'Double-stack rail cars loaded.'],
                    ['status' => 'IN_TRANSIT', 'occurred_at' => $now->copy()->subDays(1), 'location_id' => null, 'location_name' => 'El Paso Rail Depot Junction', 'lat' => 31.761877, 'lng' => -106.485022, 'desc' => 'Train refueling completed, proceeding on Union Pacific corridor.'],
                ],
            ],

            // 5. In Transit & Delayed (Port Congestion di Rotterdam)
            [
                'shipment_number' => 'SHP-2026-00105',
                'customer_id' => $customer1->id,
                'carrier_id' => $maersk->id,
                'origin_id' => $locSha->id,
                'destination_id' => $locRtd->id,
                'cargo_type' => 'Solar PV Modules & Inverters',
                'weight' => 26500.00,
                'volume' => 74.00,
                'expected_departure' => $now->copy()->subDays(22),
                'expected_arrival' => $now->copy()->subDays(1),
                'estimated_arrival' => $now->copy()->addHours(16), // +40h
                'current_status' => 'IN_TRANSIT',
                'delay_status' => 'DELAYED',
                'delay_duration_hours' => 40,
                'items' => [
                    ['item_name' => 'Bifacial Solar Panels 550W', 'quantity' => 1200, 'weight' => 21000.00, 'length' => 220, 'width' => 110, 'height' => 150, 'hs_code' => '8541.43.00'],
                    ['item_name' => 'Hybrid Solar Inverters 15kW', 'quantity' => 110, 'weight' => 5500.00, 'length' => 100, 'width' => 80, 'height' => 120, 'hs_code' => '8504.40.84'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(22), 'location_id' => $locSha->id, 'location_name' => 'Shanghai Waigaoqiao Terminal', 'lat' => 31.230416, 'lng' => 121.473701, 'desc' => 'Departed origin port.'],
                    ['status' => 'IN_TRANSIT', 'occurred_at' => $now->copy()->subDays(3), 'location_id' => $locRtd->id, 'location_name' => 'Maasvlakte Anchorage Zone', 'lat' => 51.980000, 'lng' => 4.050000, 'desc' => 'Vessel waiting in outer anchorage due to high terminal berth utilization.', 'is_exception' => true],
                ],
                'exception' => [
                    'type' => 'PORT_CONGESTION',
                    'severity' => 'MEDIUM',
                    'status' => 'OPEN',
                    'description' => 'Rotterdam Maasvlakte terminal experiencing severe berth congestion, pilotage delayed by 40 hours.',
                    'detected_at' => $now->copy()->subDays(3),
                ]
            ],

            // 6. Delivered (On Time)
            [
                'shipment_number' => 'SHP-2026-00106',
                'customer_id' => $customer1->id,
                'carrier_id' => $nusantara->id,
                'origin_id' => $locJkt->id,
                'destination_id' => $locSgp->id,
                'cargo_type' => 'Sumatra Mandheling Green Coffee Beans',
                'weight' => 19500.00,
                'volume' => 52.00,
                'expected_departure' => $now->copy()->subDays(8),
                'expected_arrival' => $now->copy()->subDays(2),
                'estimated_arrival' => $now->copy()->subDays(2),
                'current_status' => 'DELIVERED',
                'delay_status' => 'ON_TIME',
                'delay_duration_hours' => 0,
                'items' => [
                    ['item_name' => 'Specialty Arabica Green Beans (Grade 1)', 'quantity' => 320, 'weight' => 19200.00, 'length' => 100, 'width' => 80, 'height' => 120, 'hs_code' => '0901.11.10'],
                    ['item_name' => 'Hessian Jute Bags Packaging', 'quantity' => 320, 'weight' => 300.00, 'length' => 100, 'width' => 80, 'height' => 40, 'hs_code' => '6305.10.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(8), 'location_id' => $locJkt->id, 'location_name' => 'Jakarta Green Hub Depot', 'lat' => -6.101831, 'lng' => 106.883705, 'desc' => 'Loaded into ventilated containers.'],
                    ['status' => 'IN_TRANSIT', 'occurred_at' => $now->copy()->subDays(5), 'location_id' => null, 'location_name' => 'Java Sea Northbound', 'lat' => -3.200000, 'lng' => 105.800000, 'desc' => 'Transiting Sunda Shelf.'],
                    ['status' => 'DELIVERED', 'occurred_at' => $now->copy()->subDays(2), 'location_id' => $locSgp->id, 'location_name' => 'Singapore Roastery Warehouse B3', 'lat' => 1.264400, 'lng' => 103.840000, 'desc' => 'Shipment delivered in excellent condition and signed by consignee.'],
                ],
            ],

            // 7. Delivered (On Time)
            [
                'shipment_number' => 'SHP-2026-00107',
                'customer_id' => $customer2->id,
                'carrier_id' => $cargoPro->id,
                'origin_id' => $locChi->id,
                'destination_id' => $locDal->id,
                'cargo_type' => 'Medical Diagnostic Imaging Systems',
                'weight' => 7400.00,
                'volume' => 32.00,
                'expected_departure' => $now->copy()->subDays(6),
                'expected_arrival' => $now->copy()->subDays(1),
                'estimated_arrival' => $now->copy()->subDays(1),
                'current_status' => 'DELIVERED',
                'delay_status' => 'ON_TIME',
                'delay_duration_hours' => 0,
                'items' => [
                    ['item_name' => 'Ultrasound Transducer Consoles', 'quantity' => 14, 'weight' => 4200.00, 'length' => 120, 'width' => 80, 'height' => 140, 'hs_code' => '9018.12.00'],
                    ['item_name' => 'Sterile Diagnostic Probe Accessories', 'quantity' => 150, 'weight' => 3200.00, 'length' => 100, 'width' => 80, 'height' => 100, 'hs_code' => '9018.19.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(6), 'location_id' => $locChi->id, 'location_name' => 'Chicago O\'Hare Cargo Hub', 'lat' => 41.878114, 'lng' => -87.629798, 'desc' => 'Air-ride climate-controlled truck dispatched.'],
                    ['status' => 'DELIVERED', 'occurred_at' => $now->copy()->subDays(1), 'location_id' => $locDal->id, 'location_name' => 'Texas Health Supply Center', 'lat' => 32.776664, 'lng' => -96.796988, 'desc' => 'Delivered, verified temperature log and accepted.'],
                ],
            ],

            // 8. In Transit (On Time)
            [
                'shipment_number' => 'SHP-2026-00108',
                'customer_id' => $customer1->id,
                'carrier_id' => $nusantara->id,
                'origin_id' => $locJkt->id,
                'destination_id' => $locSha->id,
                'cargo_type' => 'Export Grade Garments & Batik Textiles',
                'weight' => 15800.00,
                'volume' => 62.00,
                'expected_departure' => $now->copy()->subDays(4),
                'expected_arrival' => $now->copy()->addDays(5),
                'estimated_arrival' => $now->copy()->addDays(5),
                'current_status' => 'IN_TRANSIT',
                'delay_status' => 'ON_TIME',
                'delay_duration_hours' => 0,
                'items' => [
                    ['item_name' => 'Handcrafted Batik Silk Bolts', 'quantity' => 2500, 'weight' => 6800.00, 'length' => 120, 'width' => 80, 'height' => 100, 'hs_code' => '5007.20.00'],
                    ['item_name' => 'Ready-to-Wear Cotton Apparel', 'quantity' => 18000, 'weight' => 9000.00, 'length' => 120, 'width' => 100, 'height' => 150, 'hs_code' => '6109.10.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(4), 'location_id' => $locJkt->id, 'location_name' => 'Jakarta Marunda Terminal', 'lat' => -6.101831, 'lng' => 106.883705, 'desc' => 'Container sealed with high-security bolt.'],
                    ['status' => 'IN_TRANSIT', 'occurred_at' => $now->copy()->subDays(1), 'location_id' => null, 'location_name' => 'South China Sea Navigational Route', 'lat' => 12.000000, 'lng' => 112.500000, 'desc' => 'Vessel on steady course at 19 knots.'],
                ],
            ],

            // 9. In Transit & Delayed (Documentation Issue)
            [
                'shipment_number' => 'SHP-2026-00109',
                'customer_id' => $customer2->id,
                'carrier_id' => $fastShip->id,
                'origin_id' => $locSf->id,
                'destination_id' => $locChi->id,
                'cargo_type' => 'Precision CNC Cutting Tooling',
                'weight' => 9800.00,
                'volume' => 26.00,
                'expected_departure' => $now->copy()->subDays(4),
                'expected_arrival' => $now->copy()->addHours(12),
                'estimated_arrival' => $now->copy()->addDays(1)->addHours(4), // +16h
                'current_status' => 'IN_TRANSIT',
                'delay_status' => 'DELAYED',
                'delay_duration_hours' => 16,
                'items' => [
                    ['item_name' => 'Tungsten Carbide End Mills', 'quantity' => 3000, 'weight' => 4800.00, 'length' => 80, 'width' => 60, 'height' => 80, 'hs_code' => '8207.70.00'],
                    ['item_name' => 'Multi-axis Tool Holders & Collets', 'quantity' => 800, 'weight' => 5000.00, 'length' => 100, 'width' => 80, 'height' => 90, 'hs_code' => '8466.10.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(4), 'location_id' => $locSf->id, 'location_name' => 'Oakland Freight Rail Ramp', 'lat' => 37.774930, 'lng' => -122.419416, 'desc' => 'Dispatched on expedited rail express.'],
                    ['status' => 'IN_TRANSIT', 'occurred_at' => $now->copy()->subHours(18), 'location_id' => null, 'location_name' => 'Cheyenne Rail Waypoint', 'lat' => 41.139981, 'lng' => -104.820246, 'desc' => 'Waybill compliance hold issued due to revised manifest weight.'],
                ],
                'exception' => [
                    'type' => 'DOCUMENTATION_ISSUE',
                    'severity' => 'MEDIUM',
                    'status' => 'INVESTIGATING',
                    'description' => 'Discrepancy identified between electronic Bill of Lading tare weight and physical scale measurement.',
                    'detected_at' => $now->copy()->subHours(18),
                ]
            ],

            // 10. Delivered (On Time)
            [
                'shipment_number' => 'SHP-2026-00110',
                'customer_id' => $customer1->id,
                'carrier_id' => $maersk->id,
                'origin_id' => $locRtd->id,
                'destination_id' => $locSha->id,
                'cargo_type' => 'Automotive Transmission Assemblies',
                'weight' => 24000.00,
                'volume' => 70.00,
                'expected_departure' => $now->copy()->subDays(28),
                'expected_arrival' => $now->copy()->subDays(3),
                'estimated_arrival' => $now->copy()->subDays(3),
                'current_status' => 'DELIVERED',
                'delay_status' => 'ON_TIME',
                'delay_duration_hours' => 0,
                'items' => [
                    ['item_name' => 'Dual-Clutch 8-Speed Gearboxes', 'quantity' => 60, 'weight' => 18000.00, 'length' => 120, 'width' => 100, 'height' => 120, 'hs_code' => '8708.40.00'],
                    ['item_name' => 'Transmission Control Units (TCU)', 'quantity' => 240, 'weight' => 6000.00, 'length' => 100, 'width' => 80, 'height' => 100, 'hs_code' => '9032.89.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(28), 'location_id' => $locRtd->id, 'location_name' => 'Rotterdam EuroMax Terminal', 'lat' => 51.955400, 'lng' => 4.143100, 'desc' => 'Loaded aboard MGL Emden.'],
                    ['status' => 'DELIVERED', 'occurred_at' => $now->copy()->subDays(3), 'location_id' => $locSha->id, 'location_name' => 'Shanghai Lingang Auto Plant', 'lat' => 31.230416, 'lng' => 121.473701, 'desc' => 'Goods received by production quality team.'],
                ],
            ],

            // 11. Delivered (On Time)
            [
                'shipment_number' => 'SHP-2026-00111',
                'customer_id' => $customer2->id,
                'carrier_id' => $cargoPro->id,
                'origin_id' => $locSha->id,
                'destination_id' => $locSgp->id,
                'cargo_type' => 'Lithium Battery Raw Cathode Material',
                'weight' => 21000.00,
                'volume' => 48.00,
                'expected_departure' => $now->copy()->subDays(10),
                'expected_arrival' => $now->copy()->subDays(4),
                'estimated_arrival' => $now->copy()->subDays(4),
                'current_status' => 'DELIVERED',
                'delay_status' => 'ON_TIME',
                'delay_duration_hours' => 0,
                'items' => [
                    ['item_name' => 'Lithium Nickel Manganese Cobalt Oxide', 'quantity' => 840, 'weight' => 21000.00, 'length' => 100, 'width' => 100, 'height' => 120, 'hs_code' => '2841.90.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(10), 'location_id' => $locSha->id, 'location_name' => 'Shanghai Waigaoqiao Berth 5', 'lat' => 31.230416, 'lng' => 121.473701, 'desc' => 'Hazardous container inspection passed.'],
                    ['status' => 'DELIVERED', 'occurred_at' => $now->copy()->subDays(4), 'location_id' => $locSgp->id, 'location_name' => 'Singapore Tuas Energy Storage Facility', 'lat' => 1.264400, 'lng' => 103.840000, 'desc' => 'Successfully discharged and received.'],
                ],
            ],

            // 12. Delivered (On Time)
            [
                'shipment_number' => 'SHP-2026-00112',
                'customer_id' => $customer1->id,
                'carrier_id' => $nusantara->id,
                'origin_id' => $locJkt->id,
                'destination_id' => $locLa->id,
                'cargo_type' => 'Teak Wood Furniture & Handicrafts',
                'weight' => 17200.00,
                'volume' => 64.00,
                'expected_departure' => $now->copy()->subDays(30),
                'expected_arrival' => $now->copy()->subDays(5),
                'estimated_arrival' => $now->copy()->subDays(5),
                'current_status' => 'DELIVERED',
                'delay_status' => 'ON_TIME',
                'delay_duration_hours' => 0,
                'items' => [
                    ['item_name' => 'Javanese Teak Dining Sets', 'quantity' => 120, 'weight' => 10200.00, 'length' => 200, 'width' => 100, 'height' => 100, 'hs_code' => '9403.60.00'],
                    ['item_name' => 'Rattan Lounger Chairs', 'quantity' => 250, 'weight' => 7000.00, 'length' => 150, 'width' => 80, 'height' => 90, 'hs_code' => '9401.53.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(30), 'location_id' => $locJkt->id, 'location_name' => 'Tanjung Priok Container Yard', 'lat' => -6.101831, 'lng' => 106.883705, 'desc' => 'Phytosanitary certificate cleared.'],
                    ['status' => 'DELIVERED', 'occurred_at' => $now->copy()->subDays(5), 'location_id' => $locLa->id, 'location_name' => 'Long Beach Distribution Center', 'lat' => 33.743180, 'lng' => -118.267254, 'desc' => 'Delivered to retail distribution warehouse.'],
                ],
            ],

            // 13. In Transit (On Time)
            [
                'shipment_number' => 'SHP-2026-00113',
                'customer_id' => $customer2->id,
                'carrier_id' => $fastShip->id,
                'origin_id' => $locSf->id,
                'destination_id' => $locLa->id,
                'cargo_type' => 'Data Center Fiber Cables & Patchbays',
                'weight' => 5200.00,
                'volume' => 18.00,
                'expected_departure' => $now->copy()->subDays(1),
                'expected_arrival' => $now->copy()->addDays(1),
                'estimated_arrival' => $now->copy()->addDays(1),
                'current_status' => 'IN_TRANSIT',
                'delay_status' => 'ON_TIME',
                'delay_duration_hours' => 0,
                'items' => [
                    ['item_name' => 'MPO/MTP Trunk Cables 100G', 'quantity' => 400, 'weight' => 2200.00, 'length' => 80, 'width' => 60, 'height' => 60, 'hs_code' => '8544.70.00'],
                    ['item_name' => 'Ultra High Density Patch Panels', 'quantity' => 120, 'weight' => 3000.00, 'length' => 100, 'width' => 60, 'height' => 80, 'hs_code' => '8536.90.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(1), 'location_id' => $locSf->id, 'location_name' => 'San Jose Silicon Valley Warehouse', 'lat' => 37.774930, 'lng' => -122.419416, 'desc' => 'Package scanned into intercity linehaul truck.'],
                    ['status' => 'IN_TRANSIT', 'occurred_at' => $now->copy()->subHours(6), 'location_id' => null, 'location_name' => 'Bakersfield I-5 Checkpoint', 'lat' => 35.373292, 'lng' => -119.018712, 'desc' => 'Driver change completed, on route to LA Basin.'],
                ],
            ],

            // 14. Picked Up (Just Started)
            [
                'shipment_number' => 'SHP-2026-00114',
                'customer_id' => $customer1->id,
                'carrier_id' => $cargoPro->id,
                'origin_id' => $locSgp->id,
                'destination_id' => $locSha->id,
                'cargo_type' => 'Semiconductor Wafer Carriers & FOUPs',
                'weight' => 6800.00,
                'volume' => 22.00,
                'expected_departure' => $now->copy()->subHours(8),
                'expected_arrival' => $now->copy()->addDays(4),
                'estimated_arrival' => $now->copy()->addDays(4),
                'current_status' => 'PICKED_UP',
                'delay_status' => 'ON_TIME',
                'delay_duration_hours' => 0,
                'items' => [
                    ['item_name' => '300mm FOUP Silicon Wafer Pods', 'quantity' => 180, 'weight' => 3800.00, 'length' => 80, 'width' => 80, 'height' => 100, 'hs_code' => '3923.90.00'],
                    ['item_name' => 'Cleanroom Nitrogen Purge Valves', 'quantity' => 360, 'weight' => 3000.00, 'length' => 60, 'width' => 60, 'height' => 60, 'hs_code' => '8481.80.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subHours(8), 'location_id' => $locSgp->id, 'location_name' => 'Pasir Panjang Terminal 4', 'lat' => 1.264400, 'lng' => 103.840000, 'desc' => 'Cargo received and placed on outbound feeder ship.'],
                ],
            ],

            // 15. In Transit (On Time)
            [
                'shipment_number' => 'SHP-2026-00115',
                'customer_id' => $customer2->id,
                'carrier_id' => $maersk->id,
                'origin_id' => $locChi->id,
                'destination_id' => $locRtd->id,
                'cargo_type' => 'Aviation Turbine Components',
                'weight' => 16300.00,
                'volume' => 48.00,
                'expected_departure' => $now->copy()->subDays(6),
                'expected_arrival' => $now->copy()->addDays(7),
                'estimated_arrival' => $now->copy()->addDays(7),
                'current_status' => 'IN_TRANSIT',
                'delay_status' => 'ON_TIME',
                'delay_duration_hours' => 0,
                'items' => [
                    ['item_name' => 'Titanium Alloy Compressor Blades', 'quantity' => 480, 'weight' => 7500.00, 'length' => 100, 'width' => 80, 'height' => 80, 'hs_code' => '8411.91.00'],
                    ['item_name' => 'Turbine Exhaust Casings', 'quantity' => 8, 'weight' => 8800.00, 'length' => 180, 'width' => 180, 'height' => 120, 'hs_code' => '8411.99.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(6), 'location_id' => $locChi->id, 'location_name' => 'Chicago Great Lakes Port', 'lat' => 41.878114, 'lng' => -87.629798, 'desc' => 'Loaded onto intermodal transport.'],
                    ['status' => 'IN_TRANSIT', 'occurred_at' => $now->copy()->subDays(2), 'location_id' => null, 'location_name' => 'North Atlantic Maritime Route', 'lat' => 48.000000, 'lng' => -35.000000, 'desc' => 'Cruising speed 20 knots under favorable wind conditions.'],
                ],
            ],

            // 16. In Transit & Delayed (Minor Port Congestion)
            [
                'shipment_number' => 'SHP-2026-00116',
                'customer_id' => $customer1->id,
                'carrier_id' => $nusantara->id,
                'origin_id' => $locJkt->id,
                'destination_id' => $locSgp->id,
                'cargo_type' => 'Rubber Industrial Conveyor Belting',
                'weight' => 13400.00,
                'volume' => 38.00,
                'expected_departure' => $now->copy()->subDays(3),
                'expected_arrival' => $now->copy()->subHours(2),
                'estimated_arrival' => $now->copy()->addHours(6), // +8h Late (LOW severity)
                'current_status' => 'IN_TRANSIT',
                'delay_status' => 'DELAYED',
                'delay_duration_hours' => 8,
                'items' => [
                    ['item_name' => 'Steel Cord Reinforced Rubber Belting', 'quantity' => 12, 'weight' => 13400.00, 'length' => 200, 'width' => 150, 'height' => 180, 'hs_code' => '4010.12.00'],
                ],
                'events' => [
                    ['status' => 'PICKED_UP', 'occurred_at' => $now->copy()->subDays(3), 'location_id' => $locJkt->id, 'location_name' => 'Tanjung Priok Container Terminal 2', 'lat' => -6.101831, 'lng' => 106.883705, 'desc' => 'Container sealed.'],
                    ['status' => 'IN_TRANSIT', 'occurred_at' => $now->copy()->subHours(5), 'location_id' => $locSgp->id, 'location_name' => 'Singapore Keppel Fairway', 'lat' => 1.250000, 'lng' => 103.820000, 'desc' => 'Vessel waiting in designated anchorage queue.'],
                ],
            ],
        ];

        // Seed shipments, items, tracking events, exceptions, notifications, and audit logs
        foreach ($shipmentsData as $sData) {
            $shipment = Shipment::create([
                'shipment_number' => $sData['shipment_number'],
                'customer_id' => $sData['customer_id'],
                'carrier_id' => $sData['carrier_id'],
                'origin_id' => $sData['origin_id'],
                'destination_id' => $sData['destination_id'],
                'cargo_type' => $sData['cargo_type'],
                'weight' => $sData['weight'],
                'volume' => $sData['volume'],
                'expected_departure' => $sData['expected_departure'],
                'expected_arrival' => $sData['expected_arrival'],
                'estimated_arrival' => $sData['estimated_arrival'],
                'current_status' => $sData['current_status'],
                'delay_status' => $sData['delay_status'],
                'delay_duration_hours' => $sData['delay_duration_hours'],
            ]);

            // Seed items
            if (!empty($sData['items'])) {
                foreach ($sData['items'] as $item) {
                    ShipmentItem::create([
                        'shipment_id' => $shipment->id,
                        'item_name' => $item['item_name'],
                        'quantity' => $item['quantity'],
                        'weight' => $item['weight'],
                        'length' => $item['length'] ?? 100,
                        'width' => $item['width'] ?? 80,
                        'height' => $item['height'] ?? 100,
                        'hs_code' => $item['hs_code'] ?? null,
                    ]);
                }
            }

            // Seed tracking events
            if (!empty($sData['events'])) {
                foreach ($sData['events'] as $evt) {
                    TrackingEvent::create([
                        'shipment_id' => $shipment->id,
                        'created_by' => $operator1->id,
                        'status' => $evt['status'],
                        'occurred_at' => $evt['occurred_at'],
                        'location_id' => $evt['location_id'] ?? null,
                        'location_name' => $evt['location_name'],
                        'latitude' => $evt['lat'],
                        'longitude' => $evt['lng'],
                        'description' => $evt['desc'],
                        'is_exception' => $evt['is_exception'] ?? false,
                    ]);
                }
            }

            // Seed exception if present
            if (!empty($sData['exception'])) {
                $exData = $sData['exception'];
                ShipmentException::create([
                    'shipment_id' => $shipment->id,
                    'reported_by' => $operator2->id,
                    'type' => $exData['type'],
                    'severity' => $exData['severity'],
                    'status' => $exData['status'],
                    'description' => $exData['description'],
                    'detected_at' => $exData['detected_at'],
                ]);

                // Create notification for customer
                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'shipment_id' => $shipment->id,
                    'title' => "Incident Alert: {$exData['type']} on {$shipment->shipment_number}",
                    'message' => "Shipment {$shipment->shipment_number} has an active exception: {$exData['description']}. ETA updated (+{$shipment->delay_duration_hours}h).",
                    'type' => 'EXCEPTION',
                    'is_read' => false,
                ]);

                // Audit log for exception
                AuditLog::create([
                    'user_id' => $operator2->id,
                    'action' => 'EXCEPTION_RAISED',
                    'entity_type' => 'ShipmentException',
                    'entity_id' => $shipment->id,
                    'description' => "Logged {$exData['type']} exception with {$exData['severity']} severity on shipment {$shipment->shipment_number}.",
                    'new_values' => ['type' => $exData['type'], 'severity' => $exData['severity'], 'status' => $exData['status']],
                    'ip_address' => '127.0.0.1',
                ]);
            }

            // Audit log for shipment creation
            AuditLog::create([
                'user_id' => $operator1->id,
                'action' => 'CREATE_SHIPMENT',
                'entity_type' => 'Shipment',
                'entity_id' => $shipment->id,
                'description' => "Created shipment {$shipment->shipment_number} ({$shipment->cargo_type}) for " . ($shipment->customer->name ?? 'Customer') . ".",
                'new_values' => [
                    'shipment_number' => $shipment->shipment_number,
                    'carrier_id' => $shipment->carrier_id,
                    'status' => $shipment->current_status,
                ],
                'ip_address' => '127.0.0.1',
            ]);
        }

        // Additional notifications for delivered shipments
        $deliveredShipments = Shipment::where('current_status', 'DELIVERED')->take(3)->get();
        foreach ($deliveredShipments as $dShip) {
            Notification::create([
                'user_id' => $dShip->customer_id,
                'shipment_id' => $dShip->id,
                'title' => "Consignment Delivered: {$dShip->shipment_number}",
                'message' => "Your cargo ({$dShip->cargo_type}) has arrived safely at {$dShip->destination->name} and was completed on time.",
                'type' => 'DELIVERY',
                'is_read' => true,
                'read_at' => $now->copy()->subHours(10),
            ]);
        }
    }
}
