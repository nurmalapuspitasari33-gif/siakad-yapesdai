<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pendaftaran_spmb_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pendaftaran_spmb_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('kelas_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->string('unit', 20);
            $table->string('no_pendaftaran')->unique();
            $table->enum('status_seleksi', ['pending', 'diterima', 'ditolak'])->default('pending');
            $table->string('kategori_daftar_ulang', 64)->default('reguler');
            $table->timestamp('diterima_at')->nullable();
            $table->boolean('notifikasi_penerimaan_dilihat')->default(false);
            $table->timestamps();

            $table->unique(
                ['pendaftaran_spmb_id', 'unit'],
                'pendaftaran_spmb_targets_application_unit_unique',
            );
            $table->index(
                ['unit', 'status_seleksi'],
                'pendaftaran_spmb_targets_unit_status_index',
            );
        });

        DB::table('pendaftaran_spmbs')
            ->leftJoin('siswas', 'siswas.user_id', '=', 'pendaftaran_spmbs.user_id')
            ->select('pendaftaran_spmbs.*', 'siswas.kelas_id as student_kelas_id')
            ->orderBy('pendaftaran_spmbs.id')
            ->chunkById(500, function ($applications): void {
                $now = now();
                $targets = $applications->map(fn (object $application): array => [
                    'pendaftaran_spmb_id' => $application->id,
                    'kelas_id' => $application->student_kelas_id,
                    'unit' => 'smk',
                    'no_pendaftaran' => $application->no_pendaftaran,
                    'status_seleksi' => $application->status_seleksi,
                    'kategori_daftar_ulang' => $application->kategori_daftar_ulang ?? 'reguler',
                    'diterima_at' => $application->diterima_at,
                    'notifikasi_penerimaan_dilihat' => $application->notifikasi_penerimaan_dilihat ?? false,
                    'created_at' => $application->created_at ?? $now,
                    'updated_at' => $application->updated_at ?? $now,
                ])->all();

                DB::table('pendaftaran_spmb_targets')->insert($targets);
            }, 'pendaftaran_spmbs.id', 'id');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $hasTargetSpecificData = DB::table('pendaftaran_spmb_targets')
            ->where('unit', '<>', 'smk')
            ->orWhereNotNull('kelas_id')
            ->exists()
            || DB::table('pendaftaran_spmb_targets as targets')
                ->join('pendaftaran_spmbs as applications', 'applications.id', '=', 'targets.pendaftaran_spmb_id')
                ->whereColumn('targets.no_pendaftaran', '<>', 'applications.no_pendaftaran')
                ->exists()
            || DB::table('pendaftaran_spmb_targets')
                ->select('pendaftaran_spmb_id')
                ->groupBy('pendaftaran_spmb_id')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

        if ($hasTargetSpecificData) {
            throw new RuntimeException('Cannot roll back SPMB target data without losing target-specific decisions.');
        }

        Schema::dropIfExists('pendaftaran_spmb_targets');
    }
};
