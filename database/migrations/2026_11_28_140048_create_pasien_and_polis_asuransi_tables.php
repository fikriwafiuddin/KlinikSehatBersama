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
        Schema::create('pasien', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 16)->unique();
            $table->string('nama', 100);
            $table->date('tanggal_lahir');
            $table->string('no_tlp', 20)->nullable();
            $table->text('alamat')->nullable();
            $table->timestamps();
        });

        Schema::create('polis_asuransi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pasien')->constrained('pasien')->cascadeOnDelete();
            $table->string('no_polis', 50)->unique();
            $table->string('perusahaan', 100);
            $table->tinyInteger('persen_tanggungan')->comment('0..100');
            $table->timestamps();

            $table->index('id_pasien');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('polis_asuransi');
        Schema::dropIfExists('pasien');
    }
};
