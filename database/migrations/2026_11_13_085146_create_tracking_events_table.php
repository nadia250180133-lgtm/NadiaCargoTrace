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
        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();

            // Relasi ke shipment (Jika shipment dihapus, event history ikut terhapus)
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade');

            // Operator/User yang mencatat event ini
            $table->foreignId('created_by')->constrained('users')->onDelete('restrict');

            // Tipe event / Status lifecycle (misal: PICKED_UP, DEPARTED_PORT, IN_TRANSIT, DELIVERED, EXCEPTION)
            $table->string('status');

            // Waktu aktual kejadian di lapangan
            $table->dateTime('occurred_at');

            // Relasi ke master lokasi (opsional/nullable jika terjadi di tengah laut/transit khusus)
            $table->foreignId('location_id')->nullable()->constrained('locations')->onDelete('set null');
            
            // Nama titik lokasi aktual (contoh: "Checkpoint Port Klang" atau "Sunda Strait")
            $table->string('location_name');

            // Koordinat geografis untuk Leaflet.js Map Marker
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Keterangan perjalanan
            $table->text('description');

            // Penanda apakah event ini merupakan kejadian darurat/exception (Slide 7)
            $table->boolean('is_exception')->default(false);

            $table->timestamps();

            // Indexing agar render timeline dan peta berkecepatan tinggi
            $table->index(['shipment_id', 'occurred_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tracking_events');
    }
};