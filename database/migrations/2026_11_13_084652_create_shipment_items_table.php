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
        Schema::create('shipment_items', function (Blueprint $table) {
            $table->id();
            
            // Relasi ke tabel shipments (jika shipment dihapus, item ikut terhapus / cascade)
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade');

            $table->string('item_name'); // Nama komoditas/barang, misal: "Solar Panel 400W"
            $table->integer('quantity'); // Jumlah unit
            $table->decimal('weight', 10, 2); // Berat item (kg)
            
            // Dimensi kargo (Panjang x Lebar x Tinggi dalam cm)
            $table->decimal('length', 10, 2)->nullable();
            $table->decimal('width', 10, 2)->nullable();
            $table->decimal('height', 10, 2)->nullable();

            // HS Code (Harmonized System Code untuk kepabeanan/customs internasional)
            $table->string('hs_code')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_items');
    }
};