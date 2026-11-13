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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // Aktor yang melakukan aksi (nullable jika aksi otomatis oleh cron/sistem)
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');

            // Jenis aksi, misal: "CREATE_SHIPMENT", "UPDATE_STATUS", "ADD_TRACKING", "RESOLVE_EXCEPTION"
            $table->string('action');

            // Entitas yang dimodifikasi (misal: "Shipment", "Carrier", "ShipmentException")
            $table->string('entity_type');

            // ID dari entitas terkait
            $table->unsignedBigInteger('entity_id')->nullable();

            // Keterangan deskriptif yang mudah dibaca manusia
            $table->text('description');

            // Snapshot data sebelum dan sesudah perubahan (format JSON)
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            // Alamat IP aktor untuk keperluan forensik siber
            $table->string('ip_address', 45)->nullable();

            $table->timestamps();

            // Indexing untuk filter log berdasarkan aktor dan entitas
            $table->index(['entity_type', 'entity_id']);
            $table->index('user_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};