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
        Schema::create('nilai_pkl', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained()->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained()->restrictOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained()->restrictOnDelete();
            $table->string('semester', 10)->default('ganjil');
            $table->string('tempat_pkl')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('nama_pembimbing')->nullable();
            $table->string('nama_instruktur')->nullable();
            $table->unsignedTinyInteger('tp1_skor')->nullable();
            $table->text('tp1_deskripsi')->nullable();
            $table->unsignedTinyInteger('tp2_skor')->nullable();
            $table->text('tp2_deskripsi')->nullable();
            $table->unsignedTinyInteger('tp3_skor')->nullable();
            $table->text('tp3_deskripsi')->nullable();
            $table->unsignedTinyInteger('tp4_skor')->nullable();
            $table->text('tp4_deskripsi')->nullable();
            $table->text('catatan_pkl')->nullable();
            $table->unsignedSmallInteger('sakit')->default(0);
            $table->unsignedSmallInteger('izin')->default(0);
            $table->unsignedSmallInteger('tanpa_keterangan')->default(0);
            $table->text('catatan_wali_kelas')->nullable();
            $table->timestamps();

            $table->unique(
                ['siswa_id', 'kelas_id', 'tahun_ajaran_id', 'semester'],
                'nilai_pkl_student_class_term_unique',
            );
            $table->index(['kelas_id', 'tahun_ajaran_id', 'semester'], 'nilai_pkl_class_term_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nilai_pkl');
    }
};
