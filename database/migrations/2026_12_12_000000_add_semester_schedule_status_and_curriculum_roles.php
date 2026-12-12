<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tugas_mengajars', function (Blueprint $table): void {
            $table->string('semester', 10)->default('ganjil');
            $table->string('status', 20)->default('published');
            $table->index(
                ['tahun_ajaran_id', 'semester', 'status'],
                'tugas_mengajar_semester_status_idx',
            );
        });

        Schema::table('jadwals', function (Blueprint $table): void {
            $table->string('semester', 10)->default('ganjil');
            $table->string('status', 20)->default('published');
            $table->index(
                ['tahun_ajaran_id', 'semester', 'status'],
                'jadwal_semester_status_idx',
            );
        });

        Schema::table('gurus', function (Blueprint $table): void {
            $table->string('jabatan_kurikulum', 30)->nullable()->unique();
        });

        Schema::table('konsentrasi_keahlian_mata_pelajaran', function (Blueprint $table): void {
            $table->unsignedTinyInteger('kkm')->default(75);
        });
        Schema::table('program_keahlian_mata_pelajaran_kelas_x', function (Blueprint $table): void {
            $table->unsignedTinyInteger('kkm')->default(75);
        });

        foreach (DB::table('tahun_ajarans')->get(['id', 'semester']) as $tahunAjaran) {
            DB::table('tugas_mengajars')
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->update(['semester' => $tahunAjaran->semester]);
            DB::table('jadwals')
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->update(['semester' => $tahunAjaran->semester]);
        }
    }

    public function down(): void
    {
        Schema::table('gurus', function (Blueprint $table): void {
            $table->dropUnique(['jabatan_kurikulum']);
            $table->dropColumn('jabatan_kurikulum');
        });

        Schema::table('program_keahlian_mata_pelajaran_kelas_x', function (Blueprint $table): void {
            $table->dropColumn('kkm');
        });

        Schema::table('konsentrasi_keahlian_mata_pelajaran', function (Blueprint $table): void {
            $table->dropColumn('kkm');
        });

        Schema::table('jadwals', function (Blueprint $table): void {
            $table->dropIndex('jadwal_semester_status_idx');
            $table->dropColumn(['semester', 'status']);
        });

        Schema::table('tugas_mengajars', function (Blueprint $table): void {
            $table->dropIndex('tugas_mengajar_semester_status_idx');
            $table->dropColumn(['semester', 'status']);
        });
    }
};
