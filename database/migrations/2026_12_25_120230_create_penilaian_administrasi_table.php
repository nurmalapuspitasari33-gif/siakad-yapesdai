<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penilaian_administrasi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained()->restrictOnDelete();
            $table->enum('semester', ['ganjil', 'genap']);
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('mapel_id')->constrained('mata_pelajarans')->restrictOnDelete();
            $table->foreignId('guru_id')->constrained('gurus')->restrictOnDelete();
            $table->foreignId('siswa_id')->constrained('siswas')->restrictOnDelete();
            $table->unsignedTinyInteger('tp1')->nullable();
            $table->unsignedTinyInteger('tp2')->nullable();
            $table->unsignedTinyInteger('tp3')->nullable();
            $table->unsignedTinyInteger('tp4')->nullable();
            $table->unsignedTinyInteger('tp5')->nullable();
            $table->unsignedTinyInteger('lm1_tes')->nullable();
            $table->unsignedTinyInteger('lm1_nontes')->nullable();
            $table->unsignedTinyInteger('lm2_tes')->nullable();
            $table->unsignedTinyInteger('lm2_nontes')->nullable();
            $table->unsignedTinyInteger('lm3_tes')->nullable();
            $table->unsignedTinyInteger('lm3_nontes')->nullable();
            $table->unsignedTinyInteger('lm4_tes')->nullable();
            $table->unsignedTinyInteger('lm4_nontes')->nullable();
            $table->unsignedTinyInteger('lm5_tes')->nullable();
            $table->unsignedTinyInteger('lm5_nontes')->nullable();
            $table->unsignedTinyInteger('tengah_semester')->nullable();
            $table->unsignedTinyInteger('akhir_semester')->nullable();
            $table->text('deskripsi_capaian')->nullable();
            $table->timestamps();

            $table->unique(
                ['tahun_ajaran_id', 'semester', 'kelas_id', 'mapel_id', 'siswa_id'],
                'penilaian_administrasi_scope_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian_administrasi');
    }
};
