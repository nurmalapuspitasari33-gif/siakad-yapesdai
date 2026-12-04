<?php

namespace App\Support;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\TugasMengajar;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class JadwalPrintData
{
    private const PRIORITY_CLASSES = [
        'X AKL',
        'X TF',
        'X TO 1',
        'X TO 2',
        'X TO 3',
        'X TO 4',
        'XI AK',
        'XI FI',
        'XI TKR 1',
        'XI TKR 2',
        'XI TSM',
    ];

    /**
     * @return array{
     *     tahunAjaran: array{id: int, nama_tahun: string, semester: string}|null,
     *     tanggalCetak: string,
     *     kelas: array<int, array{id: int, nama_kelas: string, tingkat: int}>,
     *     jadwals: array<int, array<string, mixed>>,
     *     guruGroups: array<int, array<string, mixed>>,
     *     totalJpPerKelas: array<int, int>,
     *     totalJpKeseluruhan: int
     * }
     */
    public static function make(?TahunAjaran $tahunAjaran): array
    {
        if ($tahunAjaran === null) {
            return [
                'tahunAjaran' => null,
                'tanggalCetak' => now()->locale('id')->translatedFormat('j F Y'),
                'kelas' => [],
                'jadwals' => [],
                'guruGroups' => [],
                'totalJpPerKelas' => [],
                'totalJpKeseluruhan' => 0,
            ];
        }

        $tugasMengajars = TugasMengajar::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->with([
                'guru:id,nama_lengkap,kode_guru',
                'mataPelajaran:id,kode_mapel,nama_mapel',
            ])
            ->get();
        $jadwalModels = Jadwal::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->with([
                'kelas:id,nama_kelas',
                'guru:id,nama_lengkap,kode_guru',
                'mataPelajaran:id,kode_mapel,nama_mapel',
            ])
            ->orderByRaw("CASE hari WHEN 'senin' THEN 1 WHEN 'selasa' THEN 2 WHEN 'rabu' THEN 3 WHEN 'kamis' THEN 4 WHEN 'jumat' THEN 5 WHEN 'sabtu' THEN 6 ELSE 7 END")
            ->orderBy('jam_mulai')
            ->get();
        $kelasIds = $tugasMengajars
            ->pluck('kelas_id')
            ->merge($jadwalModels->pluck('kelas_id'))
            ->unique()
            ->values();
        $kelas = self::sortClasses(
            $tahunAjaran->kelas()
                ->whereIn('id', $kelasIds)
                ->get(['id', 'nama_kelas', 'tingkat']),
        );
        $totalJpPerKelas = array_fill_keys($kelas->pluck('id')->all(), 0);
        $guruGroups = $tugasMengajars
            ->groupBy('guru_id')
            ->map(function (Collection $teacherAssignments) use (&$totalJpPerKelas): array {
                /** @var TugasMengajar $firstAssignment */
                $firstAssignment = $teacherAssignments->first();
                $guru = $firstAssignment->guru;
                $mataPelajaran = $teacherAssignments
                    ->groupBy('mapel_id')
                    ->map(function (Collection $subjectAssignments) use (&$totalJpPerKelas): array {
                        /** @var TugasMengajar $firstSubjectAssignment */
                        $firstSubjectAssignment = $subjectAssignments->first();
                        $kelasJp = [];

                        foreach ($subjectAssignments as $assignment) {
                            $jpTarget = (int) $assignment->jp_per_minggu;
                            $kelasJp[$assignment->kelas_id] = ($kelasJp[$assignment->kelas_id] ?? 0) + $jpTarget;
                            $totalJpPerKelas[$assignment->kelas_id] =
                                ($totalJpPerKelas[$assignment->kelas_id] ?? 0) + $jpTarget;
                        }

                        return [
                            'id' => $firstSubjectAssignment->mapel_id,
                            'kode_mapel' => $firstSubjectAssignment->mataPelajaran?->kode_mapel,
                            'nama_mapel' => $firstSubjectAssignment->mataPelajaran?->nama_mapel ?? 'Mata Pelajaran',
                            'kelasJp' => $kelasJp,
                            'totalJp' => array_sum($kelasJp),
                        ];
                    })
                    ->sort(fn (array $first, array $second): int => strnatcasecmp(
                        $first['nama_mapel'],
                        $second['nama_mapel'],
                    ))
                    ->values();

                return [
                    'id' => $guru->id,
                    'nama_lengkap' => $guru->nama_lengkap,
                    'kode_guru' => $guru->kode_guru,
                    'subjects' => $mataPelajaran->all(),
                    'totalJp' => $teacherAssignments->sum('jp_per_minggu'),
                ];
            })
            ->sort(function (array $first, array $second): int {
                $codeOrder = self::compareTeacherCodes(
                    $first['kode_guru'],
                    $second['kode_guru'],
                );

                return $codeOrder !== 0
                    ? $codeOrder
                    : strnatcasecmp($first['nama_lengkap'], $second['nama_lengkap']);
            })
            ->values();

        $jadwals = $jadwalModels
            ->map(function (Jadwal $jadwal): array {
                $periodIndex = array_search(
                    substr((string) $jadwal->jam_mulai, 0, 5),
                    JadwalTimeCalculator::JAM_KE_MULAI,
                    true,
                );

                return [
                    'id' => $jadwal->id,
                    'kelas_id' => $jadwal->kelas_id,
                    'kelas' => $jadwal->kelas?->nama_kelas,
                    'guru' => [
                        'nama_lengkap' => $jadwal->guru?->nama_lengkap,
                        'kode_guru' => $jadwal->guru?->kode_guru,
                    ],
                    'mataPelajaran' => [
                        'kode_mapel' => $jadwal->mataPelajaran?->kode_mapel,
                        'nama_mapel' => $jadwal->mataPelajaran?->nama_mapel,
                    ],
                    'hari' => $jadwal->hari,
                    'jam_mulai' => substr((string) $jadwal->jam_mulai, 0, 5),
                    'jam_selesai' => substr((string) $jadwal->jam_selesai, 0, 5),
                    'jam_ke_mulai' => $periodIndex === false ? null : $periodIndex + 1,
                    'jumlah_jp' => max(1, (int) ($jadwal->jumlah_jp ?? 1)),
                    'ruang' => $jadwal->ruang,
                ];
            })
            ->all();

        return [
            'tahunAjaran' => [
                'id' => $tahunAjaran->id,
                'nama_tahun' => $tahunAjaran->nama_tahun,
                'semester' => $tahunAjaran->semester,
            ],
            'tanggalCetak' => now()->locale('id')->translatedFormat('j F Y'),
            'kelas' => $kelas
                ->map(fn (Kelas $item): array => [
                    'id' => $item->id,
                    'nama_kelas' => $item->nama_kelas,
                    'tingkat' => $item->tingkat,
                ])
                ->all(),
            'jadwals' => $jadwals,
            'guruGroups' => $guruGroups->all(),
            'totalJpPerKelas' => $totalJpPerKelas,
            'totalJpKeseluruhan' => array_sum($totalJpPerKelas),
        ];
    }

    /**
     * @param  EloquentCollection<int, Kelas>  $classes
     * @return EloquentCollection<int, Kelas>
     */
    private static function sortClasses(EloquentCollection $classes): EloquentCollection
    {
        $priority = array_flip(array_map(
            self::normalizeClassName(...),
            self::PRIORITY_CLASSES,
        ));

        return $classes->sort(function (Kelas $first, Kelas $second) use ($priority): int {
            $firstName = self::normalizeClassName((string) $first->nama_kelas);
            $secondName = self::normalizeClassName((string) $second->nama_kelas);
            $firstPriority = $priority[$firstName] ?? null;
            $secondPriority = $priority[$secondName] ?? null;

            if ($firstPriority !== null || $secondPriority !== null) {
                if ($firstPriority === null) {
                    return 1;
                }

                if ($secondPriority === null) {
                    return -1;
                }

                return $firstPriority <=> $secondPriority;
            }

            $levelOrder = $first->tingkat <=> $second->tingkat;

            return $levelOrder !== 0
                ? $levelOrder
                : strnatcasecmp($first->nama_kelas, $second->nama_kelas);
        })->values();
    }

    private static function normalizeClassName(string $name): string
    {
        return mb_strtolower((string) preg_replace('/\s+/', ' ', trim($name)));
    }

    private static function compareTeacherCodes(?string $first, ?string $second): int
    {
        $first = strtoupper(trim((string) $first));
        $second = strtoupper(trim((string) $second));

        if ($first === '' || $second === '') {
            return $first === $second ? 0 : ($first === '' ? 1 : -1);
        }

        $firstIsLetters = preg_match('/\A[A-Z]+\z/', $first) === 1;
        $secondIsLetters = preg_match('/\A[A-Z]+\z/', $second) === 1;

        if ($firstIsLetters && $secondIsLetters) {
            return self::alphabeticCodeValue($first) <=> self::alphabeticCodeValue($second);
        }

        if ($firstIsLetters !== $secondIsLetters) {
            return $firstIsLetters ? -1 : 1;
        }

        return strnatcasecmp($first, $second);
    }

    private static function alphabeticCodeValue(string $code): int
    {
        $value = 0;

        foreach (str_split($code) as $letter) {
            $value = ($value * 26) + (ord($letter) - ord('A') + 1);
        }

        return $value;
    }
}
