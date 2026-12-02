<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('konsentrasi_keahlians', function (Blueprint $table) {
            $table->json('tujuan_pembelajaran_pkl')->nullable();
        });

        Schema::table('nilai_pkl', function (Blueprint $table) {
            $table->json('tujuan_pembelajaran_pkl')->nullable();
            $table->json('skor_tujuan_pembelajaran')->nullable();
        });

        $defaultObjectives = [
            [
                'tujuan' => 'Menerapkan soft skill yang dibutuhkan dalam dunia kerja',
                'deskripsi' => 'Menunjukkan soft skill yang dibutuhkan dalam dunia kerja.',
            ],
            [
                'tujuan' => 'Menerapkan norma, POS dan K3LH yang ada pada dunia kerja',
                'deskripsi' => 'Menerapkan norma, prosedur operasional, dan K3LH di lingkungan kerja.',
            ],
            [
                'tujuan' => 'Menerapkan kompetensi teknis yang sudah dipelajari di sekolah dan/atau baru dipelajari pada dunia kerja',
                'deskripsi' => 'Menguasai kompetensi teknis sesuai konsentrasi keahlian.',
            ],
            [
                'tujuan' => 'Memahami alur bisnis dunia kerja tempat PKL',
                'deskripsi' => 'Memahami alur bisnis di tempat PKL.',
            ],
        ];

        DB::table('nilai_pkl')->orderBy('id')->chunkById(100, function ($records) use ($defaultObjectives): void {
            foreach ($records as $record) {
                $objectives = $defaultObjectives;
                $scores = [];

                foreach (range(1, 4) as $number) {
                    $description = $record->{"tp{$number}_deskripsi"};
                    $objectives[$number - 1]['deskripsi'] = (string) ($description ?? '');

                    $score = $record->{"tp{$number}_skor"};
                    $scores[] = $score === null ? null : (int) $score;
                }

                DB::table('nilai_pkl')
                    ->where('id', $record->id)
                    ->update([
                        'tujuan_pembelajaran_pkl' => json_encode($objectives, JSON_THROW_ON_ERROR),
                        'skor_tujuan_pembelajaran' => json_encode($scores, JSON_THROW_ON_ERROR),
                    ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('nilai_pkl', function (Blueprint $table) {
            $table->dropColumn(['tujuan_pembelajaran_pkl', 'skor_tujuan_pembelajaran']);
        });

        Schema::table('konsentrasi_keahlians', function (Blueprint $table) {
            $table->dropColumn('tujuan_pembelajaran_pkl');
        });
    }
};
