<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensi_harian_kelas', function (Blueprint $table): void {
            $table->enum('status', ['H', 'S', 'I', 'A', 'B', 'T'])
                ->default('H')
                ->change();
            $table->integer('menit_terlambat')->nullable();
            $table->text('catatan_piket')->nullable();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::create('guru_piket_schedules', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('guru_id')->constrained('gurus')->restrictOnDelete();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('absensi_jp_pikets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('absensi_harian_kelas_id')
                ->nullable()
                ->constrained('absensi_harian_kelas')
                ->nullOnDelete();
            $table->date('tanggal');
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->foreignId('siswa_id')->constrained('siswas')->restrictOnDelete();
            $table->unsignedTinyInteger('jp_ke');
            $table->enum('status', ['B'])->default('B');
            $table->text('catatan')->nullable();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->unique(
                ['tanggal', 'siswa_id', 'jp_ke'],
                'absensi_jp_pikets_date_student_period_unique',
            );
        });

        Schema::create('surat_izin_pikets', function (Blueprint $table): void {
            $table->id();
            $table->string('nomor_surat')->nullable();
            $table->enum('jenis', ['masuk', 'keluar']);
            $table->date('tanggal');
            $table->time('jam');
            $table->foreignId('siswa_id')->constrained('siswas')->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->integer('menit_terlambat')->nullable();
            $table->text('alasan');
            $table->foreignId('guru_piket_id')->constrained('gurus')->restrictOnDelete();
            $table->foreignId('guru_bk_id')->constrained('users')->restrictOnDelete();
            $table->string('status_kembali')->nullable();
            $table->timestamps();
        });

        Schema::create('guru_tidak_hadir_pikets', function (Blueprint $table): void {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('guru_id')->constrained('gurus')->restrictOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->restrictOnDelete();
            $table->string('jp_ke');
            $table->text('rincian_tugas')->nullable();
            $table->string('alasan');
            $table->foreignId('guru_piket_id')
                ->nullable()
                ->constrained('gurus')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('absensi_harian_kelas')->whereIn('status', ['B', 'T'])->exists()) {
            throw new RuntimeException(
                'Cannot roll back: absensi_harian_kelas contains B or T statuses.',
            );
        }

        Schema::dropIfExists('guru_tidak_hadir_pikets');
        Schema::dropIfExists('surat_izin_pikets');
        Schema::dropIfExists('absensi_jp_pikets');
        Schema::dropIfExists('guru_piket_schedules');

        Schema::table('absensi_harian_kelas', function (Blueprint $table): void {
            $table->dropForeign(['updated_by']);
            $table->dropColumn(['menit_terlambat', 'catatan_piket', 'updated_by']);
            $table->enum('status', ['H', 'S', 'I', 'A'])->default('H')->change();
        });
    }
};
