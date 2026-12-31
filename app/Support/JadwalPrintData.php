<?php

namespace App\Support;

use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\PenugasanGuruPesantren;
use App\Models\TahunAjaran;
use App\Models\TimetableNonScheduledAssignment;
use App\Models\TimetablePeriod;
use App\Models\TugasMengajar;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class JadwalPrintData
{
    /**
     * @return array{
     *     tahunAjaran: array{id: int, nama_tahun: string, semester: string}|null,
     *     tanggalCetak: string,
     *     kelas: array<int, array{id: int, nama_kelas: string, tingkat: int, wali_kelas: string|null}>,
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
                'customPeriodLabels' => [],
                'totalJpPerKelas' => [],
                'totalJpKeseluruhan' => 0,
            ];
        }

        $tugasMengajars = TugasMengajar::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('semester', $tahunAjaran->semester)
            ->with([
                'guru:id,nama_lengkap,kode_guru',
                'mataPelajaran:id,kode_mapel,nama_mapel',
            ])
            ->get()
            ->filter(fn (TugasMengajar $assignment): bool => MataPelajaranMatcher::pesantrenSubject(
                (string) $assignment->mataPelajaran?->nama_mapel,
                (string) $assignment->mataPelajaran?->kode_mapel,
            ) === null);
        $pesantrenAssignments = PenugasanGuruPesantren::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('semester', $tahunAjaran->semester)
            ->with([
                'user:id,name',
                'user.guru:id,user_id,nama_lengkap,kode_guru',
                'mapelPesantren:id,kode_mapel,nama_mapel',
                'kelas:id,nama_kelas',
            ])
            ->withSum('jadwals', 'jumlah_jp')
            ->get();
        $jadwalModels = Jadwal::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('semester', $tahunAjaran->semester)
            ->where('status', 'published')
            ->with([
                'kelas:id,nama_kelas',
                'guru:id,nama_lengkap,kode_guru',
                'mataPelajaran:id,kode_mapel,nama_mapel',
                'mapelPesantren:id,kode_mapel,nama_mapel',
            ])
            ->orderByRaw("CASE hari WHEN 'senin' THEN 1 WHEN 'selasa' THEN 2 WHEN 'rabu' THEN 3 WHEN 'kamis' THEN 4 WHEN 'jumat' THEN 5 WHEN 'sabtu' THEN 6 ELSE 7 END")
            ->orderBy('jam_mulai')
            ->get();
        $kelasIds = $tugasMengajars
            ->pluck('kelas_id')
            ->merge($pesantrenAssignments->pluck('kelas_id'))
            ->merge($jadwalModels->pluck('kelas_id'))
            ->unique()
            ->values();
        $kelas = self::sortClasses(
            Kelas::query()
                ->whereIn('tahun_ajaran_id', $tahunAjaran->kelasTahunAjaranIds())
                ->whereIn('id', $kelasIds)
                ->with('waliKelas:id,nama_lengkap')
                ->get(['id', 'nama_kelas', 'tingkat', 'wali_kelas_id']),
        );
        $totalJpPerKelas = array_fill_keys($kelas->pluck('id')->all(), 0);
        $guruGroups = self::makeTeacherGroups(
            $tugasMengajars,
            $pesantrenAssignments,
            $totalJpPerKelas,
        );
        $nonScheduledAssignments = TimetableNonScheduledAssignment::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('semester', $tahunAjaran->semester)
            ->with('teacher:id,nama_lengkap,kode_guru')
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get();
        $customPeriodLabels = TimetablePeriod::query()
            ->forAcademicTerm((int) $tahunAjaran->academic_year_id, (string) $tahunAjaran->semester)
            ->whereNotNull('label')
            ->where('label', '!=', '')
            ->orderBy('day_of_week')
            ->orderBy('slot_order')
            ->get(['day_of_week', 'start_time', 'end_time', 'period_type', 'label'])
            ->map(fn (TimetablePeriod $period): array => [
                'day_of_week' => $period->day_of_week,
                'start_time' => substr((string) $period->start_time, 0, 5),
                'end_time' => substr((string) $period->end_time, 0, 5),
                'period_type' => $period->period_type,
                'label' => $period->label,
            ])
            ->all();
        $guruGroups = self::mergeNonScheduledAssignments(
            $guruGroups,
            $nonScheduledAssignments,
        );
        $teacherCodes = self::teacherCodeMap($guruGroups, $jadwalModels);
        $guruGroups = $guruGroups
            ->map(fn (array $group): array => [
                ...$group,
                'kode_guru' => $teacherCodes[$group['id']] ?? $group['kode_guru'] ?? null,
            ])
            ->sort(function (array $first, array $second): int {
                $codeOrder = self::compareTeacherCodes($first['kode_guru'], $second['kode_guru']);

                return $codeOrder !== 0
                    ? $codeOrder
                    : strnatcasecmp($first['nama_lengkap'], $second['nama_lengkap']);
            })
            ->values();

        $jadwals = $jadwalModels
            ->map(function (Jadwal $jadwal) use ($teacherCodes): array {
                $periodIndex = array_search(
                    substr((string) $jadwal->jam_mulai, 0, 5),
                    JadwalTimeCalculator::JAM_KE_MULAI,
                    true,
                );

                $mapel = $jadwal->mapelPesantren ?? $jadwal->mataPelajaran;

                return [
                    'id' => $jadwal->id,
                    'kelas_id' => $jadwal->kelas_id,
                    'kelas' => $jadwal->kelas?->nama_kelas,
                    'guru' => [
                        'id' => $jadwal->guru_id,
                        'nama_lengkap' => $jadwal->guru?->nama_lengkap,
                        'kode_guru' => $teacherCodes[$jadwal->guru_id] ?? $jadwal->guru?->kode_guru,
                    ],
                    'mataPelajaran' => [
                        'kode_mapel' => $mapel?->kode_mapel,
                        'nama_mapel' => $mapel?->nama_mapel,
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
                    'wali_kelas' => $item->waliKelas?->nama_lengkap,
                ])
                ->all(),
            'jadwals' => $jadwals,
            'guruGroups' => $guruGroups->all(),
            'customPeriodLabels' => $customPeriodLabels,
            'totalJpPerKelas' => $totalJpPerKelas,
            'totalJpKeseluruhan' => array_sum($totalJpPerKelas)
                + (int) $nonScheduledAssignments->sum('jp'),
        ];
    }

    /**
     * @param  Collection<int, TugasMengajar>  $tugasMengajars
     * @param  Collection<int, PenugasanGuruPesantren>  $pesantrenAssignments
     * @param  array<int, int>  $totalJpPerKelas
     * @return Collection<int, array<string, mixed>>
     */
    private static function makeTeacherGroups(
        Collection $tugasMengajars,
        Collection $pesantrenAssignments,
        array &$totalJpPerKelas,
    ): Collection {
        $rows = collect();

        foreach ($tugasMengajars as $assignment) {
            $teacher = $assignment->guru;
            $subject = $assignment->mataPelajaran;
            $targetJp = (int) $assignment->jp_per_minggu;
            $totalJpPerKelas[$assignment->kelas_id] =
                ($totalJpPerKelas[$assignment->kelas_id] ?? 0) + $targetJp;

            $rows->push([
                'teacher_id' => (int) $assignment->guru_id,
                'nama_lengkap' => $teacher?->nama_lengkap ?? 'Guru',
                'kode_guru' => $teacher?->kode_guru,
                'subject_key' => 'umum:'.$assignment->mapel_id,
                'subject_id' => $assignment->mapel_id,
                'kode_mapel' => $subject?->kode_mapel,
                'nama_mapel' => $subject?->nama_mapel ?? 'Mata Pelajaran',
                'kelas_id' => (int) $assignment->kelas_id,
                'target_jp' => $targetJp,
            ]);
        }

        foreach ($pesantrenAssignments as $assignment) {
            $teacher = $assignment->user?->guru;
            $targetJp = max(
                (int) ($assignment->jp_per_minggu ?? 0),
                (int) ($assignment->jadwals_sum_jumlah_jp ?? 0),
            );
            $totalJpPerKelas[$assignment->kelas_id] =
                ($totalJpPerKelas[$assignment->kelas_id] ?? 0) + $targetJp;

            $rows->push([
                'teacher_id' => $teacher?->id ?? -((int) $assignment->user_id),
                'nama_lengkap' => $teacher?->nama_lengkap ?? $assignment->user?->name ?? 'Guru',
                'kode_guru' => $teacher?->kode_guru,
                'subject_key' => 'pesantren:'.$assignment->mapel_pesantren_id,
                'subject_id' => 'pesantren-'.$assignment->mapel_pesantren_id,
                'kode_mapel' => $assignment->mapelPesantren?->kode_mapel,
                'nama_mapel' => $assignment->mapelPesantren?->nama_mapel ?? 'Mapel Kepesantrenan',
                'kelas_id' => (int) $assignment->kelas_id,
                'target_jp' => $targetJp,
            ]);
        }

        return $rows
            ->groupBy('teacher_id')
            ->map(function (Collection $teacherAssignments): array {
                $firstAssignment = $teacherAssignments->first();
                $subjects = $teacherAssignments
                    ->groupBy('subject_key')
                    ->map(function (Collection $subjectAssignments): array {
                        $firstSubjectAssignment = $subjectAssignments->first();
                        $kelasJp = $subjectAssignments
                            ->groupBy('kelas_id')
                            ->map(fn (Collection $classAssignments): int => (int) $classAssignments->sum('target_jp'))
                            ->all();

                        return [
                            'id' => $firstSubjectAssignment['subject_id'],
                            'kode_mapel' => $firstSubjectAssignment['kode_mapel'],
                            'nama_mapel' => $firstSubjectAssignment['nama_mapel'],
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
                    'id' => $firstAssignment['teacher_id'],
                    'nama_lengkap' => $firstAssignment['nama_lengkap'],
                    'kode_guru' => $firstAssignment['kode_guru'],
                    'subjects' => $subjects->all(),
                    'totalJp' => $teacherAssignments->sum('target_jp'),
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
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $guruGroups
     * @param  EloquentCollection<int, TimetableNonScheduledAssignment>  $assignments
     * @return Collection<int, array<string, mixed>>
     */
    private static function mergeNonScheduledAssignments(
        Collection $guruGroups,
        EloquentCollection $assignments,
    ): Collection {
        $groups = $guruGroups->keyBy('id');

        foreach ($assignments as $assignment) {
            $teacherId = (int) $assignment->teacher_id;
            $group = $groups->get($teacherId);

            if (! $group) {
                $group = [
                    'id' => $teacherId,
                    'nama_lengkap' => $assignment->teacher?->nama_lengkap ?? 'Guru',
                    'kode_guru' => $assignment->teacher?->kode_guru,
                    'subjects' => [],
                    'totalJp' => 0,
                ];
            }

            $group['subjects'][] = [
                'id' => 'non-scheduled-'.$assignment->id,
                'kode_mapel' => null,
                'nama_mapel' => $assignment->label,
                'kelasJp' => [],
                'totalJp' => (int) $assignment->jp,
                'is_non_scheduled' => true,
            ];
            $group['totalJp'] = (int) $group['totalJp'] + (int) $assignment->jp;
            $groups->put($teacherId, $group);
        }

        return $groups
            ->values()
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
    }

    /**
     * @param  EloquentCollection<int, Kelas>  $classes
     * @return EloquentCollection<int, Kelas>
     */
    private static function sortClasses(EloquentCollection $classes): EloquentCollection
    {
        return $classes->sort(function (Kelas $first, Kelas $second): int {
            $firstName = self::normalizeClassName((string) $first->nama_kelas);
            $secondName = self::normalizeClassName((string) $second->nama_kelas);
            $classOrder = ClassNameSorter::compare($firstName, $secondName);

            return $classOrder !== 0
                ? $classOrder
                : $first->tingkat <=> $second->tingkat;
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

    /**
     * @param  Collection<int, array<string, mixed>>  $teacherGroups
     * @param  EloquentCollection<int, Jadwal>  $schedules
     * @return array<int, string>
     */
    private static function teacherCodeMap(Collection $teacherGroups, EloquentCollection $schedules): array
    {
        $teachers = $teacherGroups
            ->map(fn (array $group): array => [
                'id' => (int) $group['id'],
                'name' => (string) $group['nama_lengkap'],
                'code' => $group['kode_guru'],
            ])
            ->concat($schedules->map(fn (Jadwal $schedule): array => [
                'id' => $schedule->guru_id === null ? null : (int) $schedule->guru_id,
                'name' => (string) ($schedule->guru?->nama_lengkap ?? ''),
                'code' => $schedule->guru?->kode_guru,
            ]))
            ->filter(fn (array $teacher): bool => $teacher['id'] !== null)
            ->keyBy('id');
        $codes = [];
        $usedCodes = [];

        foreach ($teachers as $teacherId => $teacher) {
            $code = strtoupper(trim((string) ($teacher['code'] ?? '')));
            if ($code === '') {
                continue;
            }

            $codes[(int) $teacherId] = $code;
            $usedCodes[$code] = true;
        }

        $teachersWithoutCodes = $teachers
            ->reject(fn (array $teacher): bool => trim((string) ($teacher['code'] ?? '')) !== '')
            ->sort(function (array $first, array $second): int {
                $nameOrder = strnatcasecmp($first['name'], $second['name']);

                return $nameOrder !== 0 ? $nameOrder : $first['id'] <=> $second['id'];
            });
        $nextCodeIndex = 1;

        foreach ($teachersWithoutCodes as $teacherId => $teacher) {
            do {
                $code = self::alphabeticTeacherCode($nextCodeIndex++);
            } while (isset($usedCodes[$code]));

            $codes[(int) $teacherId] = $code;
            $usedCodes[$code] = true;
        }

        return $codes;
    }

    private static function alphabeticTeacherCode(int $index): string
    {
        $code = '';

        while ($index > 0) {
            $index--;
            $code = chr(ord('A') + ($index % 26)).$code;
            $index = intdiv($index, 26);
        }

        return $code;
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
