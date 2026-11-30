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
        Schema::create('tindakan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_tindakan', 20)->unique();
            $table->string('nama_tindakan', 150);
            $table->unsignedInteger('tarif');
            $table->timestamps();
        });

        Schema::create('tindakan_kunjungan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_kunjungan')->constrained('kunjungan')->cascadeOnDelete();
            $table->foreignId('id_tindakan')->constrained('tindakan')->restrictOnDelete();
            $table->unsignedSmallInteger('jumlah')->default(1);
            $table->unsignedInteger('biaya')->comment('Snapshot of tarif x jumlah');
            $table->timestamps();

            $table->index('id_kunjungan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tindakan_kunjungan');
        Schema::dropIfExists('tindakan');
    }
};
