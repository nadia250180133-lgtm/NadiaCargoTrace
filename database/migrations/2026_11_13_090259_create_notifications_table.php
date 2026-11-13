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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();

            // Penerima notifikasi (Customer atau Operator)
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');

            // Pengiriman terkait (opsional/nullable jika notifikasi bersifat sistem umum)
            $table->foreignId('shipment_id')->nullable()->constrained('shipments')->onDelete('cascade');

            // Judul singkat, misal: "Shipment Delayed" atau "Customs Hold Alert"
            $table->string('title');

            // Isi pesan notifikasi
            $table->text('message');

            // Kategori notifikasi: DELAY, EXCEPTION, STATUS_UPDATE, DELIVERY, SYSTEM
            $table->string('type')->default('STATUS_UPDATE');

            // Status keterbacaan (untuk badge notifikasi belum dibaca di navbar)
            $table->boolean('is_read')->default(false);
            $table->dateTime('read_at')->nullable();

            $table->timestamps();

            // Index untuk kecepatan query mengambil notifikasi user
            $table->index(['user_id', 'is_read']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};