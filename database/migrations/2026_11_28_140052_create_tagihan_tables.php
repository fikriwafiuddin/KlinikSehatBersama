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
        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_kunjungan')->unique()->constrained('kunjungan')->restrictOnDelete();
            $table->unsignedInteger('total_biaya')->default(0);
            $table->enum('status', ['terbuka', 'ditutup'])->default('terbuka');
            $table->dateTime('tanggal_tutup')->nullable();
            $table->string('catatan_tutup', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('detail_tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_tagihan')->constrained('tagihan')->cascadeOnDelete();
            $table->enum('jenis_biaya', ['pendaftaran', 'pemeriksaan', 'tindakan', 'obat']);
            $table->string('nama_biaya', 150);
            $table->string('referensi_tipe', 50)->nullable();
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->unsignedInteger('nominal');
            $table->unsignedInteger('ditanggung_asuransi')->default(0);
            $table->unsignedInteger('ditanggung_pasien')->default(0);
            $table->enum('status_bayar', ['belum lunas', 'menunggu klaim', 'lunas'])->default('belum lunas');
            $table->timestamps();

            $table->index('id_tagihan');
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_tagihan')->constrained('tagihan')->cascadeOnDelete();
            $table->enum('metode', ['tunai', 'asuransi']);
            $table->unsignedInteger('jumlah');
            $table->enum('status', ['belum lunas', 'menunggu klaim', 'lunas'])->default('belum lunas');
            $table->timestamps();

            $table->index('id_tagihan');
        });

        Schema::create('klaim_asuransi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pembayaran')->unique()->constrained('pembayaran')->cascadeOnDelete();
            $table->foreignId('id_polis')->constrained('polis_asuransi')->restrictOnDelete();
            $table->unsignedInteger('jumlah_diajukan');
            $table->unsignedInteger('jumlah_disetujui')->nullable();
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak'])->default('diajukan');
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('klaim_asuransi');
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('detail_tagihan');
        Schema::dropIfExists('tagihan');
    }
};
