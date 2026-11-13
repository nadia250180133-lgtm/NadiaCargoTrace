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
        Schema::table('users', function (Blueprint $table) {
            // Role pengguna: admin, operator, customer (Default: customer)
            $table->string('role')->default('customer')->after('email');
            
            // Nomor telepon untuk kontak darurat kargo
            $table->string('phone')->nullable()->after('role');
            
            // Indexing kolom role untuk query otorisasi cepat
            $table->index('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'phone']);
        });
    }
};