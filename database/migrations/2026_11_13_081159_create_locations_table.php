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
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Contoh: "Tanjung Priok Port" atau "Warehouse Jakarta"
            $table->string('country'); // Contoh: "Indonesia", "Germany"
            $table->string('city'); // Contoh: "Jakarta", "Hamburg"
            $table->decimal('latitude', 10, 7)->nullable(); // Koordinat peta OpenStreetMap
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};