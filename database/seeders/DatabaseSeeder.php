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
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. BUAT USERS DENGAN 3 ROLE BERBEDA (Slide 5)
        $admin = User::firstOrCreate(
            ['email' => 'admin@cargotrace.com'],
            [
                'name' => 'Nadia Salsabila (Admin)',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_ADMIN,
                'phone' => '+628119876543',
            ]
        );

        $operator = User::firstOrCreate(
            ['email' => 'operator@cargotrace.com'],
            [
                'name' => 'Budi Santoso (Logistics Operator)',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_OPERATOR,
                'phone' => '+628123456789',
            ]
        );

        $customer = User::firstOrCreate(
            ['email' => 'customer@cargotrace.com'],
            [
                'name' => 'PT Mega Global Industri (Customer)',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_CUSTOMER,
                'phone' => '+628135557788',
            ]
        );

        // 2. BUAT MASTER CARRIERS LOGISTIK GLOBAL
        $maersk = Carrier::firstOrCreate(
            ['code' => 'MAEU'],
            ['name' => 'Maersk Line', 'phone' => '+45 3363 3363', 'email' => 'contact@maersk.com', 'status' => true]
        );
        $msc = Carrier::firstOrCreate(
            ['code' => 'MSCU'],
            ['name' => 'MSC Mediterranean Shipping', 'phone' => '+41 2270 38888', 'email' => 'info@msc.com', 'status' => true]
        );
        $cma = Carrier::firstOrCreate(
            ['code' => 'CMAU'],
            ['name' => 'CMA CGM Group', 'phone' => '+33 4889 19000', 'email' => 'support@cma-cgm.com', 'status' => true]
        );
        $dhl = Carrier::firstOrCreate(
            ['code' => 'DHLE'],
            ['name' => 'DHL Global Forwarding', 'phone' => '+49 2281 820', 'email' => 'freight@dhl.com', 'status' => true]
        );

        // 3. BUAT MASTER LOKASI DENGAN KOORDINAT GPS REALISTIS (Leaflet OpenStreetMap)
        $jkt = Location::firstOrCreate(
            ['name' => 'Port of Tanjung Priok'],
            ['country' => 'Indonesia', 'city' => 'Jakarta', 'latitude' => -6.1018310, 'longitude' => 106.8837050]
        );
        $sgp = Location::firstOrCreate(
            ['name' => 'Port of Singapore'],
            ['country' => 'Singapore', 'city' => 'Singapore', 'latitude' => 1.2644000, 'longitude' => 103.8400000]
        );
        $klg = Location::firstOrCreate(
            ['name' => 'Port Klang'],
            ['country' => 'Malaysia', 'city' => 'Klang', 'latitude' => 2.9999000, 'longitude' => 101.3928000]
        );
        $rtd = Location::firstOrCreate(
            ['name' => 'Port of Rotterdam'],
            ['country' => 'Netherlands', 'city' => 'Rotterdam', 'latitude' => 51.9554000, 'longitude' => 4.1431000]
        );
        $hbg = Location::firstOrCreate(
            ['name' => 'Port of Hamburg'],
            ['country' => 'Germany', 'city' => 'Hamburg', 'latitude' => 53.5323000, 'longitude' => 9.9667000]
        );

        // 4. BUAT CONTOH SHIPMENTS (SKENARIO REALISTIS)
        
        // Skenario A: IN_TRANSIT & DELAYED karena CUSTOMS_HOLD (Skenario Utama PPT)
        $now = Carbon::now();
        $shipmentDelayed = Shipment::firstOrCreate(
            ['shipment_number' => 'NCT-202611-0001'],
            [
                'customer_id' => $customer->id,
                'carrier_id' => $maersk->id,
                'origin_id' => $jkt->id,
                'destination_id' => $hbg->id,
                'cargo_type' => 'Electronic Components & Microchips',
                'weight' => 14250.00,
                'volume' => 48.50,
                'expected_departure' => $now->copy()->subDays(10),
                'expected_arrival' => $now->copy()->addDays(5),
                'estimated_arrival' => $now->copy()->addDays(6)->addHours(8), // Terlambat 32 jam (> 24 jam = HIGH)
                'current_status' => 'IN_TRANSIT',
                'delay_status' => 'DELAYED',
                'delay_duration_hours' => 32,
            ]
        );

        // Items untuk Shipment A
        ShipmentItem::firstOrCreate(
            ['shipment_id' => $shipmentDelayed->id, 'item_name' => 'Integrated Circuits IC-409'],
            ['quantity' => 12000, 'weight' => 6200.00, 'length' => 120.00, 'width' => 80.00, 'height' => 150.00, 'hs_code' => '8542.31.00']
        );
        ShipmentItem::firstOrCreate(
            ['shipment_id' => $shipmentDelayed->id, 'item_name' => 'Lithium Ion Battery Packs'],
            ['quantity' => 4500, 'weight' => 8050.00, 'length' => 120.00, 'width' => 100.00, 'height' => 160.00, 'hs_code' => '8507.60.00']
        );

        // Tracking Timeline untuk Shipment A (Kronologis)
        TrackingEvent::firstOrCreate(
            ['shipment_id' => $shipmentDelayed->id, 'status' => 'PICKED_UP'],
            [
                'created_by' => $operator->id,
                'occurred_at' => $now->copy()->subDays(10),
                'location_id' => $jkt->id,
                'location_name' => 'Tanjung Priok Container Terminal 1',
                'latitude' => -6.1018310,
                'longitude' => 106.8837050,
                'description' => 'Cargo received and sealed into Container MSKU904412.',
                'is_exception' => false,
            ]
        );
        TrackingEvent::firstOrCreate(
            ['shipment_id' => $shipmentDelayed->id, 'status' => 'IN_TRANSIT'],
            [
                'created_by' => $operator->id,
                'occurred_at' => $now->copy()->subDays(7),
                'location_id' => $sgp->id,
                'location_name' => 'Port of Singapore Transshipment Hub',
                'latitude' => 1.2644000,
                'longitude' => 103.8400000,
                'description' => 'Vessel arrived at Singapore hub for transshipment onto mainline carrier.',
                'is_exception' => false,
            ]
        );
        TrackingEvent::firstOrCreate(
            ['shipment_id' => $shipmentDelayed->id, 'status' => 'CUSTOMS_HOLD'],
            [
                'created_by' => $operator->id,
                'occurred_at' => $now->copy()->subDays(2),
                'location_id' => $sgp->id,
                'location_name' => 'Singapore Customs Inspection Area B',
                'latitude' => 1.2680000,
                'longitude' => 103.8420000,
                'description' => 'Physical inspection requested by authority for HS Code 8507.60.00 compliance.',
                'is_exception' => true,
            ]
        );

        // Exception Aktif untuk Shipment A (Customs Hold)
        ShipmentException::firstOrCreate(
            ['shipment_id' => $shipmentDelayed->id, 'type' => 'CUSTOMS_HOLD'],
            [
                'reported_by' => $operator->id,
                'type' => 'CUSTOMS_HOLD',
                'severity' => 'HIGH',
                'status' => 'INVESTIGATING',
                'description' => 'Customs hold placed at Singapore transshipment due to hazardous material documentation re-check.',
                'detected_at' => $now->copy()->subDays(2),
            ]
        );

        // Skenario B: DELIVERED (Sukses & Tepat Waktu)
        $shipmentDelivered = Shipment::firstOrCreate(
            ['shipment_number' => 'NCT-202611-0002'],
            [
                'customer_id' => $customer->id,
                'carrier_id' => $msc->id,
                'origin_id' => $jkt->id,
                'destination_id' => $rtd->id,
                'cargo_type' => 'Automotive Spare Parts',
                'weight' => 22000.00,
                'volume' => 65.00,
                'expected_departure' => $now->copy()->subDays(20),
                'expected_arrival' => $now->copy()->subDays(2),
                'estimated_arrival' => $now->copy()->subDays(2),
                'current_status' => 'DELIVERED',
                'delay_status' => 'ON_TIME',
                'delay_duration_hours' => 0,
            ]
        );

        // Tracking Timeline untuk Shipment B
        TrackingEvent::firstOrCreate(
            ['shipment_id' => $shipmentDelivered->id, 'status' => 'DELIVERED'],
            [
                'created_by' => $operator->id,
                'occurred_at' => $now->copy()->subDays(2),
                'location_id' => $rtd->id,
                'location_name' => 'Rotterdam Gateway Terminal',
                'latitude' => 51.9554000,
                'longitude' => 4.1431000,
                'description' => 'Consignment successfully delivered and signed by consignee representative.',
                'is_exception' => false,
            ]
        );

        // 5. BUAT NOTIFIKASI IN-APP (Slide 10)
        Notification::firstOrCreate(
            ['user_id' => $customer->id, 'title' => 'Customs Hold Alert on NCT-202611-0001'],
            [
                'shipment_id' => $shipmentDelayed->id,
                'title' => 'Customs Hold Alert on NCT-202611-0001',
                'message' => 'Your shipment has encountered a Customs Hold in Singapore. New ETA has been adjusted (+32h).',
                'type' => 'EXCEPTION',
                'is_read' => false,
            ]
        );

        Notification::firstOrCreate(
            ['user_id' => $customer->id, 'title' => 'Shipment Delivered: NCT-202611-0002'],
            [
                'shipment_id' => $shipmentDelivered->id,
                'title' => 'Shipment Delivered: NCT-202611-0002',
                'message' => 'Shipment NCT-202611-0002 has arrived safely at Port of Rotterdam.',
                'type' => 'DELIVERY',
                'is_read' => true,
                'read_at' => $now->copy()->subDays(1),
            ]
        );

        // 6. BUAT AUDIT LOG (Slide 10 & 16)
        AuditLog::firstOrCreate(
            ['action' => 'CREATE_SHIPMENT', 'entity_type' => 'Shipment', 'entity_id' => $shipmentDelayed->id],
            [
                'user_id' => $operator->id,
                'action' => 'CREATE_SHIPMENT',
                'entity_type' => 'Shipment',
                'entity_id' => $shipmentDelayed->id,
                'description' => 'Operator created new export shipment NCT-202611-0001 to Port of Hamburg.',
                'new_values' => ['current_status' => 'CREATED', 'carrier' => 'MAEU'],
                'ip_address' => '127.0.0.1',
            ]
        );

        AuditLog::firstOrCreate(
            ['action' => 'EXCEPTION_RAISED', 'entity_type' => 'ShipmentException'],
            [
                'user_id' => $operator->id,
                'action' => 'EXCEPTION_RAISED',
                'entity_type' => 'ShipmentException',
                'entity_id' => 1,
                'description' => 'System logged CUSTOMS_HOLD exception for shipment NCT-202611-0001.',
                'new_values' => ['type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH'],
                'ip_address' => '127.0.0.1',
            ]
        );
    }
}