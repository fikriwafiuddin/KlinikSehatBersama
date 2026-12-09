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
        Schema::create('diagnosis', function (Blueprint $table) {
            $table->id();
            $table->string('kode_diagnosis', 20)->unique();
            $table->string('nama_diagnosis', 150);
            $table->timestamps();
        });

        Schema::table('diagnosis_kunjungan', function (Blueprint $table) {
            $table->foreignId('id_diagnosis')
                ->nullable()
                ->after('id_kunjungan')
                ->constrained('diagnosis')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('diagnosis_kunjungan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_diagnosis');
        });

        Schema::dropIfExists('diagnosis');
    }
};
