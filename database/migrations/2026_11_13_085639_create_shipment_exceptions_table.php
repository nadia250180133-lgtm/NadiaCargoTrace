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
        Schema::create('shipment_exceptions', function (Blueprint $table) {
            $table->id();

            // Relasi ke Shipment
            $table->foreignId('shipment_id')->constrained('shipments')->onDelete('cascade');

            // Operator yang mencatat exception
            $table->foreignId('reported_by')->constrained('users')->onDelete('restrict');

            // Operator yang menyelesaikan exception (nullable jika masih OPEN)
            $table->foreignId('resolved_by')->nullable()->constrained('users')->onDelete('set null');

            // Jenis gangguan (CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE)
            $table->string('type');

            // Tingkat keparahan: LOW, MEDIUM, HIGH
            $table->string('severity')->default('MEDIUM');

            // Siklus penanganan: OPEN, INVESTIGATING, RESOLVED
            $table->string('status')->default('OPEN');

            // Detail kronologi insiden
            $table->text('description');

            // Catatan tindakan pemulihan saat exception ditutup/selesai
            $table->text('resolution_notes')->nullable();

            // Waktu deteksi dan penyelesaian (Slide 8)
            $table->dateTime('detected_at');
            $table->dateTime('resolved_at')->nullable();

            $table->timestamps();

            // Index untuk kecepatan metrik dashboard
            $table->index(['shipment_id', 'status']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_exceptions');
    }
};