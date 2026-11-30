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
            $table->enum('peran', ['admin', 'dokter', 'kasir'])->nullable()->after('email');
            $table->foreignId('id_dokter')->nullable()->after('peran')->constrained('dokter')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['id_dokter']);
            $table->dropColumn(['id_dokter', 'peran']);
        });
    }
};
