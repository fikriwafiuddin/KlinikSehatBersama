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
        Schema::create('jadwal_praktik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_dokter')->constrained('dokter')->cascadeOnDelete();
            $table->tinyInteger('hari')->comment('1=Senin ... 7=Minggu (ISO)');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->timestamps();

            $table->unique(['id_dokter', 'hari']);
            $table->index('hari');
        });

        Schema::create('kehadiran_dokter', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_dokter')->constrained('dokter')->cascadeOnDelete();
            $table->date('tanggal');
            $table->enum('status', ['hadir', 'tidak hadir'])->default('hadir');
            $table->timestamps();

            $table->unique(['id_dokter', 'tanggal']);
            $table->index('tanggal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kehadiran_dokter');
        Schema::dropIfExists('jadwal_praktik');
    }
};
