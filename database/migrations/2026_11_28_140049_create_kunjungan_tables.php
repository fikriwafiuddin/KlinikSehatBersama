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
        Schema::create('kunjungan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pasien')->constrained('pasien')->restrictOnDelete();
            $table->foreignId('id_dokter')->constrained('dokter')->restrictOnDelete();
            $table->date('tanggal');
            $table->unsignedSmallInteger('no_antrean');
            $table->enum('status', ['terdaftar', 'sedang diperiksa', 'selesai diperiksa', 'dibatalkan'])
                ->default('terdaftar');
            $table->text('keluhan')->nullable();
            $table->text('hasil_pemeriksaan')->nullable();
            $table->text('catatan_tambahan')->nullable();
            $table->string('alasan_pembatalan', 255)->nullable();
            $table->timestamps();

            $table->unique(['id_dokter', 'tanggal', 'no_antrean']);
            $table->index(['tanggal', 'status']);
            $table->index('id_pasien');
        });

        Schema::create('pemindahan_pasien', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_kunjungan')->constrained('kunjungan')->cascadeOnDelete();
            $table->foreignId('id_dokter_asal')->constrained('dokter')->restrictOnDelete();
            $table->foreignId('id_dokter_tujuan')->constrained('dokter')->restrictOnDelete();
            $table->dateTime('waktu');
            $table->string('alasan', 255);
            $table->timestamps();

            $table->index('id_kunjungan');
        });

        Schema::create('diagnosis_kunjungan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_kunjungan')->constrained('kunjungan')->cascadeOnDelete();
            $table->string('kode_diagnosis', 20);
            $table->string('nama_diagnosis', 150);
            $table->timestamps();

            $table->index('id_kunjungan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('diagnosis_kunjungan');
        Schema::dropIfExists('pemindahan_pasien');
        Schema::dropIfExists('kunjungan');
    }
};
