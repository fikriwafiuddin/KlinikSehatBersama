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
        Schema::create('obat', function (Blueprint $table) {
            $table->id();
            $table->string('kode_obat', 20)->unique();
            $table->string('nama_obat', 150);
            $table->unsignedInteger('harga_obat');
            $table->integer('stok')->default(0);
            $table->timestamps();
        });

        Schema::create('resep', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_kunjungan')->unique()->constrained('kunjungan')->cascadeOnDelete();
            $table->enum('status', ['belum ditebus', 'sudah ditebus'])->default('belum ditebus');
            $table->timestamps();
        });

        Schema::create('detail_resep', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_resep')->constrained('resep')->cascadeOnDelete();
            $table->foreignId('id_obat')->constrained('obat')->restrictOnDelete();
            $table->unsignedSmallInteger('jumlah');
            $table->string('aturan_pakai', 100);
            $table->unsignedInteger('harga_obat')->comment('Snapshot of the medicine price');
            $table->boolean('stok_cukup')->default(true);
            $table->timestamps();

            $table->index('id_resep');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_resep');
        Schema::dropIfExists('resep');
        Schema::dropIfExists('obat');
    }
};
