<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sertifikat_pkl_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('konsentrasi_keahlian_id')
                ->unique()
                ->constrained('konsentrasi_keahlians')
                ->cascadeOnDelete();
            $table->string('nomor_awal', 12)->default('001');
            $table->string('tempat_terbit', 120)->default('Cilacap');
            $table->date('tanggal_terbit')->nullable();
            $table->string('bg_sertifikat_depan')->nullable();
            $table->string('bg_sertifikat_belakang')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sertifikat_pkl_settings');
    }
};
