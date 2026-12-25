<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi_harian_kelas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained()->restrictOnDelete();
            $table->enum('semester', ['ganjil', 'genap']);
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('siswa_id')->constrained('siswas')->restrictOnDelete();
            $table->date('tanggal');
            $table->enum('status', ['H', 'S', 'I', 'A'])->default('H');
            $table->string('keterangan')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()
                ->constrained('gurus')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['kelas_id', 'siswa_id', 'tanggal'],
                'absensi_harian_kelas_student_date_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_harian_kelas');
    }
};
