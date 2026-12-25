<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penilaian_administrasi_materi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained()->restrictOnDelete();
            $table->enum('semester', ['ganjil', 'genap']);
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('mapel_id')->constrained('mata_pelajarans')->restrictOnDelete();
            $table->foreignId('guru_id')->constrained('gurus')->restrictOnDelete();
            $table->text('tp1_deskripsi')->nullable();
            $table->text('tp2_deskripsi')->nullable();
            $table->text('tp3_deskripsi')->nullable();
            $table->text('tp4_deskripsi')->nullable();
            $table->text('tp5_deskripsi')->nullable();
            $table->text('lm1_deskripsi')->nullable();
            $table->text('lm2_deskripsi')->nullable();
            $table->text('lm3_deskripsi')->nullable();
            $table->text('lm4_deskripsi')->nullable();
            $table->text('lm5_deskripsi')->nullable();
            $table->timestamps();

            $table->unique(
                ['tahun_ajaran_id', 'semester', 'kelas_id', 'mapel_id'],
                'penilaian_administrasi_materi_scope_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penilaian_administrasi_materi');
    }
};
