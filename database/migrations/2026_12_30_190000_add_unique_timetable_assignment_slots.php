<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicateTeachingAssignments = DB::table('jadwals')
            ->whereNotNull('tugas_mengajar_id')
            ->select('tugas_mengajar_id', 'hari', 'jam_mulai')
            ->groupBy('tugas_mengajar_id', 'hari', 'jam_mulai')
            ->havingRaw('COUNT(*) > 1')
            ->exists();
        $duplicatePesantrenAssignments = DB::table('jadwals')
            ->whereNotNull('penugasan_guru_pesantren_id')
            ->select('penugasan_guru_pesantren_id', 'hari', 'jam_mulai')
            ->groupBy('penugasan_guru_pesantren_id', 'hari', 'jam_mulai')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateTeachingAssignments || $duplicatePesantrenAssignments) {
            throw new RuntimeException(
                'Tidak dapat membuat indeks jadwal unik: ditemukan penugasan yang terduplikasi pada hari dan jam mulai yang sama. Tinjau data jadwal sebelum menjalankan migrasi ulang.',
            );
        }

        Schema::table('jadwals', function (Blueprint $table): void {
            $table->unique(
                ['tugas_mengajar_id', 'hari', 'jam_mulai'],
                'jadwals_teaching_assignment_slot_unique',
            );
            $table->unique(
                ['penugasan_guru_pesantren_id', 'hari', 'jam_mulai'],
                'jadwals_pesantren_assignment_slot_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('jadwals', function (Blueprint $table): void {
            $table->dropUnique('jadwals_pesantren_assignment_slot_unique');
            $table->dropUnique('jadwals_teaching_assignment_slot_unique');
        });
    }
};
