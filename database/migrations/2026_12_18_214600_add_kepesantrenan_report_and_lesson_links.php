<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mata_pelajarans', function (Blueprint $table): void {
            $table->enum('kelompok_mapel', [
                'umum',
                'kejuruan',
                'muatan_lokal',
                'kepesantrenan',
            ])->default('umum')->change();
        });

        Schema::table('mapel_pesantrens', function (Blueprint $table): void {
            $table->string('kelompok_mapel', 32)->default('kepesantrenan');
        });

        Schema::table('mapel_pesantren_tingkat', function (Blueprint $table): void {
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->unsignedTinyInteger('kkm')->default(75);
        });

        Schema::table('timetable_lessons', function (Blueprint $table): void {
            $table->foreignId('penugasan_guru_pesantren_id')->nullable();
            $table->unique(
                'penugasan_guru_pesantren_id',
                'timetable_lessons_pesantren_assignment_unique',
            );
            $table->foreign('penugasan_guru_pesantren_id')
                ->references('id')
                ->on('penugasan_guru_pesantrens')
                ->restrictOnDelete();
        });

        DB::table('mapel_pesantrens')->update(['kelompok_mapel' => 'kepesantrenan']);

        $subjects = DB::table('mata_pelajarans')
            ->orderBy('id')
            ->get(['id', 'kode_mapel', 'nama_mapel']);

        foreach ($subjects as $subject) {
            $code = mb_strtoupper(trim((string) $subject->kode_mapel));
            $normalizedName = mb_strtolower((string) $subject->nama_mapel);
            $normalizedName = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $normalizedName) ?? $normalizedName;
            $isPesantrenSubject = in_array($code, [
                'IMP-BTQ',
                'IMP-NAHWU',
                'IMP-KE-NU-AN',
                'IMP-FIQIH',
            ], true)
                || preg_match('/\b(btq|nahwu|fiqih|fikih)\b/u', $normalizedName) === 1
                || str_starts_with($normalizedName, 'baca tulis')
                || str_contains($normalizedName, 'ke nu an');

            if ($isPesantrenSubject) {
                DB::table('mata_pelajarans')
                    ->where('id', $subject->id)
                    ->update(['kelompok_mapel' => 'kepesantrenan']);
            }
        }

        $levelRows = DB::table('mapel_pesantren_tingkat')
            ->join(
                'mapel_pesantrens',
                'mapel_pesantrens.id',
                '=',
                'mapel_pesantren_tingkat.mapel_pesantren_id',
            )
            ->orderBy('mapel_pesantren_tingkat.tingkat')
            ->orderBy('mapel_pesantrens.nama_mapel')
            ->orderBy('mapel_pesantren_tingkat.mapel_pesantren_id')
            ->get([
                'mapel_pesantren_tingkat.id',
                'mapel_pesantren_tingkat.tingkat',
                'mapel_pesantrens.kkm',
            ]);
        $currentLevel = null;
        $order = 0;

        foreach ($levelRows as $levelRow) {
            if ($currentLevel !== $levelRow->tingkat) {
                $currentLevel = $levelRow->tingkat;
                $order = 0;
            }

            DB::table('mapel_pesantren_tingkat')
                ->where('id', $levelRow->id)
                ->update([
                    'urutan' => ++$order,
                    'kkm' => (int) $levelRow->kkm,
                ]);
        }
    }

    public function down(): void
    {
        if (
            DB::table('mata_pelajarans')->where('kelompok_mapel', 'kepesantrenan')->exists()
            || DB::table('mapel_pesantren_tingkat')->exists()
            || DB::table('timetable_lessons')->whereNotNull('penugasan_guru_pesantren_id')->exists()
        ) {
            throw new RuntimeException(
                'Rollback ditolak karena konfigurasi urutan/KKM atau tautan kartu kepesantrenan sudah berisi data.',
            );
        }

        Schema::table('timetable_lessons', function (Blueprint $table): void {
            $table->dropForeign(['penugasan_guru_pesantren_id']);
            $table->dropUnique('timetable_lessons_pesantren_assignment_unique');
            $table->dropColumn('penugasan_guru_pesantren_id');
        });

        Schema::table('mapel_pesantren_tingkat', function (Blueprint $table): void {
            $table->dropColumn(['urutan', 'kkm']);
        });

        Schema::table('mapel_pesantrens', function (Blueprint $table): void {
            $table->dropColumn('kelompok_mapel');
        });

        Schema::table('mata_pelajarans', function (Blueprint $table): void {
            $table->enum('kelompok_mapel', ['umum', 'kejuruan', 'muatan_lokal'])
                ->default('umum')
                ->change();
        });
    }
};
