<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penugasan_guru_pesantrens', function (Blueprint $table): void {
            $table->unsignedTinyInteger('jp_per_minggu')->nullable()->after('semester');
        });

        Schema::table('jadwals', function (Blueprint $table): void {
            $table->dropForeign(['mapel_id']);
            $table->unsignedBigInteger('mapel_id')->nullable()->change();
            $table->foreign('mapel_id')->references('id')->on('mata_pelajarans');
            $table->foreignId('mapel_pesantren_id')
                ->nullable()
                ->after('mapel_id')
                ->constrained('mapel_pesantrens')
                ->restrictOnDelete();
            $table->foreignId('penugasan_guru_pesantren_id')
                ->nullable()
                ->after('tugas_mengajar_id')
                ->constrained('penugasan_guru_pesantrens')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (
            DB::table('jadwals')
                ->whereNull('mapel_id')
                ->orWhereNotNull('mapel_pesantren_id')
                ->orWhereNotNull('penugasan_guru_pesantren_id')
                ->exists()
            || DB::table('penugasan_guru_pesantrens')->whereNotNull('jp_per_minggu')->exists()
        ) {
            throw new RuntimeException(
                'Pesantren schedules or weekly targets exist; migrate their data before rolling back this migration.',
            );
        }

        Schema::table('jadwals', function (Blueprint $table): void {
            $table->dropForeign(['mapel_pesantren_id']);
            $table->dropForeign(['penugasan_guru_pesantren_id']);
            $table->dropForeign(['mapel_id']);
            $table->dropColumn(['mapel_pesantren_id', 'penugasan_guru_pesantren_id']);
            $table->unsignedBigInteger('mapel_id')->nullable(false)->change();
            $table->foreign('mapel_id')->references('id')->on('mata_pelajarans');
        });

        Schema::table('penugasan_guru_pesantrens', function (Blueprint $table): void {
            $table->dropColumn('jp_per_minggu');
        });
    }
};
