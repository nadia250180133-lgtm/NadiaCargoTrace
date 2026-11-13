<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('shipment_number')->unique(); // Misal: NCT-202611-0001
            
            // Relasi Foreign Keys
            $table->foreignId('customer_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('carrier_id')->constrained('carriers')->onDelete('restrict');
            $table->foreignId('origin_id')->constrained('locations')->onDelete('restrict');
            $table->foreignId('destination_id')->constrained('locations')->onDelete('restrict');

            // Detail Kargo
            $table->string('cargo_type'); // Contoh: "General Cargo", "Electronics", "Perishables"
            $table->decimal('weight', 10, 2); // Satuan kg
            $table->decimal('volume', 10, 2); // Satuan CBM (meter kubik)

            // Jadwal & ETA
            $table->dateTime('expected_departure');
            $table->dateTime('expected_arrival');
            $table->dateTime('estimated_arrival'); // ETA (bisa bergeser jika terjadi delay)

            // Lifecycle & Status Keterlambatan
            // Alur valid: CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
            $table->string('current_status')->default('CREATED');
            $table->string('delay_status')->default('ON_TIME'); // ON_TIME, DELAYED
            $table->unsignedInteger('delay_duration_hours')->default(0);

            $table->timestamps();
            
            // Indexing untuk optimalisasi query search & filter
            $table->index('shipment_number');
            $table->index('current_status');
            $table->index('delay_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};