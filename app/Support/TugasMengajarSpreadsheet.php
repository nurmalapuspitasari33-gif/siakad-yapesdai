<?php

namespace App\Support;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MapelPesantrenTingkat;
use App\Models\MataPelajaran;
use App\Models\PenugasanGuruPesantren;
use App\Models\TahunAjaran;
use App\Models\TugasMengajar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TugasMengajarSpreadsheet
{
    private const HEADERS = [
        'Kelas',
        'Kode Guru',
        'Nama Guru (Akun Website)',
        'Username Website',
        'Mata Pelajaran',
        'Target JP / Minggu',
    ];

    public static function template(): StreamedResponse
    {
        return SpreadsheetFile::downloadTemplate(
            'template-penugasan-mengajar.xlsx',
            self::HEADERS,
            'Penugasan Mengajar',
        );
    }

    /**
     * @return array{imported: int, skipped: array<int, array{row: int, reason: string}>}
     */
    public static function import(UploadedFile $file, TahunAjaran $tahunAjaran): array
    {
        $rows = SpreadsheetFile::readRows($file, self::HEADERS);
        $kelasByName = Kelas::query()
            ->whereIn(
                'tahun_ajaran_id',
                array_unique([$tahunAjaran->id, ...$tahunAjaran->kelasTahunAjaranIds()]),
            )
            ->with(['programKeahlian:id', 'konsentrasiKeahlian:id'])
            ->get([
                'id',
                'tahun_ajaran_id',
                'nama_kelas',
                'tingkat',
                'program_keahlian_id',
                'konsentrasi_keahlian_id',
            ])
            ->groupBy(fn (Kelas $kelas): string => self::normalize((string) $kelas->nama_kelas));
        $gurus = Guru::query()
            ->with('user:id,username,name')
            ->get(['id', 'user_id', 'nama_lengkap', 'kode_guru']);
        $guruByUsername = $gurus->groupBy(
            fn (Guru $guru): string => self::normalize((string) $guru->user?->username),
        );
        $guruByName = collect();

        foreach ($gurus as $guru) {
            foreach ([$guru->nama_lengkap, $guru->user?->name] as $name) {
                $nameKey = self::normalize((string) $name);

                if ($nameKey === '') {
                    continue;
                }

                $matchingNames = $guruByName->get($nameKey, collect());
                $matchingNames->put($guru->id, $guru);
                $guruByName->put($nameKey, $matchingNames);
            }
        }
        $guruByCode = $gurus->filter(
            fn (Guru $guru): bool => trim((string) $guru->kode_guru) !== '',
        )->groupBy(
            fn (Guru $guru): string => self::normalize((string) $guru->kode_guru),
        );
        $subjectsByName = MataPelajaran::query()
            ->with(['programKeahliansKelasX:id', 'konsentrasiKeahlians:id'])
            ->where('kelompok_mapel', '!=', 'kepesantrenan')
            ->get(['id', 'kode_mapel', 'nama_mapel', 'kelompok_mapel'])
            ->groupBy(fn (MataPelajaran $mapel): string => MataPelajaranMatcher::normalize(
                (string) $mapel->nama_mapel,
            ));
        $pesantrenMapels = MapelPesantren::query()->get(['id', 'nama_mapel', 'kode_mapel', 'is_active']);
        $pesantrenMataPelajarans = MataPelajaran::query()
            ->where('kelompok_mapel', 'kepesantrenan')
            ->get(['id', 'nama_mapel', 'kode_mapel']);
        $imported = 0;
        $skipped = [];

        foreach ($rows as $item) {
            $data = $item['data'];
            $rowNumber = $item['row'];
            $className = trim((string) ($data['Kelas'] ?? ''));
            $teacherName = trim((string) ($data['Nama Guru (Akun Website)'] ?? ''));
            $teacherUsername = trim((string) ($data['Username Website'] ?? ''));
            $teacherCode = trim((string) ($data['Kode Guru'] ?? ''));
            $subjectName = trim((string) ($data['Mata Pelajaran'] ?? ''));
            $targetJp = trim((string) ($data['Target JP / Minggu'] ?? ''));

            if ($className === '') {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Nama kelas wajib diisi.'];

                continue;
            }

            $matchingClasses = $kelasByName->get(self::normalize($className), collect());
            $classesForTerm = $matchingClasses->where('tahun_ajaran_id', $tahunAjaran->id);

            if ($classesForTerm->isNotEmpty()) {
                $matchingClasses = $classesForTerm;
            }

            if ($matchingClasses->count() !== 1) {
                $reason = $matchingClasses->isEmpty()
                    ? 'Kelas tidak ditemukan pada tahun ajaran aktif.'
                    : 'Nama kelas ditemukan lebih dari satu kali pada tahun ajaran aktif.';
                $skipped[] = ['row' => $rowNumber, 'reason' => $reason];

                continue;
            }

            [$guru, $teacherError] = self::resolveTeacher(
                $guruByUsername,
                $guruByName,
                $guruByCode,
                $teacherUsername,
                $teacherName,
                $teacherCode,
            );

            if ($teacherError !== null) {
                $skipped[] = ['row' => $rowNumber, 'reason' => $teacherError];

                continue;
            }

            if ($subjectName === '') {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Nama mata pelajaran wajib diisi.'];

                continue;
            }

            if ($targetJp === '' || ! preg_match('/\A\d{1,3}\z/', $targetJp)) {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Target JP/Minggu harus berupa bilangan bulat.'];

                continue;
            }

            $targetJp = (int) $targetJp;

            if ($targetJp < 1 || $targetJp > 255) {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Target JP/Minggu harus antara 1 dan 255.'];

                continue;
            }

            if (mb_strlen($teacherCode) > 10) {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Kode Guru maksimal 10 karakter.'];

                continue;
            }

            /** @var Kelas $kelas */
            $kelas = $matchingClasses->first();
            /** @var Guru $guru */
            $pesantrenSubject = MataPelajaranMatcher::pesantrenSubject($subjectName);

            if (
                $pesantrenSubject !== null
                || $pesantrenMapels->contains(
                    fn (MapelPesantren $mapel): bool => MataPelajaranMatcher::matches(
                        (string) $mapel->nama_mapel,
                        $subjectName,
                    ),
                )
                || $pesantrenMataPelajarans->contains(
                    fn (MataPelajaran $mapel): bool => MataPelajaranMatcher::matches(
                        (string) $mapel->nama_mapel,
                        $subjectName,
                    ),
                )
            ) {
                $skipReason = DB::transaction(fn (): ?string => self::savePesantrenAssignment(
                    $tahunAjaran,
                    $kelas,
                    $guru,
                    $teacherCode,
                    $subjectName,
                    $pesantrenSubject ?? $subjectName,
                    $targetJp,
                ));

                if ($skipReason !== null) {
                    $skipped[] = ['row' => $rowNumber, 'reason' => $skipReason];

                    continue;
                }

                $imported++;

                continue;
            }

            $skipReason = DB::transaction(function () use (
                $tahunAjaran,
                $kelas,
                $guru,
                $teacherCode,
                $subjectName,
                $targetJp,
                $subjectsByName,
            ): ?string {
                $assignmentIdentity = [
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'semester' => $tahunAjaran->semester,
                    'kelas_id' => $kelas->id,
                    'guru_id' => $guru->id,
                ];
                $matchingAssignments = TugasMengajar::query()
                    ->where($assignmentIdentity)
                    ->with([
                        'mataPelajaran:id,nama_mapel',
                        'jadwals:id,tugas_mengajar_id,jumlah_jp',
                    ])
                    ->lockForUpdate()
                    ->get()
                    ->filter(fn (TugasMengajar $assignment): bool => MataPelajaranMatcher::matches(
                        (string) $assignment->mataPelajaran?->nama_mapel,
                        $subjectName,
                    ));

                if ($matchingAssignments->isNotEmpty()) {
                    $scheduledJp = (int) $matchingAssignments->sum(
                        fn (TugasMengajar $assignment): int => (int) $assignment->jadwals->sum('jumlah_jp'),
                    );

                    if ($scheduledJp > $targetJp) {
                        return 'Target JP lebih kecil daripada JP yang sudah dijadwalkan.';
                    }
                }

                [$mapel, $subjectError] = self::resolveSubject($subjectsByName, $subjectName, $kelas);

                if ($subjectError !== null) {
                    return $subjectError;
                }

                if ($teacherCode !== '') {
                    $guru->update(['kode_guru' => $teacherCode]);
                }

                self::connectSubjectToClass($mapel, $kelas);

                TugasMengajar::query()->updateOrCreate(
                    [
                        ...$assignmentIdentity,
                        'mapel_id' => $mapel->id,
                    ],
                    ['jp_per_minggu' => $targetJp, 'status' => 'published'],
                );

                return null;
            });

            if ($skipReason !== null) {
                $skipped[] = ['row' => $rowNumber, 'reason' => $skipReason];

                continue;
            }

            $imported++;
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
        ];
    }

    private static function savePesantrenAssignment(
        TahunAjaran $tahunAjaran,
        Kelas $kelas,
        Guru $guru,
        string $teacherCode,
        string $subjectName,
        string $canonicalSubjectName,
        int $targetJp,
    ): ?string {
        $level = match ((int) $kelas->tingkat) {
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
            default => null,
        };

        if ($level === null) {
            return 'Tingkat kelas tidak valid untuk penugasan kepesantrenan.';
        }

        $matchingSubjects = MapelPesantren::query()
            ->get()
            ->filter(fn (MapelPesantren $mapel): bool => MataPelajaranMatcher::pesantrenSubject(
                (string) $mapel->nama_mapel,
                (string) $mapel->kode_mapel,
            ) === $canonicalSubjectName || MataPelajaranMatcher::matches(
                (string) $mapel->nama_mapel,
                $subjectName,
            ));

        if ($matchingSubjects->count() > 1) {
            return "Nama mata pelajaran {$subjectName} cocok dengan beberapa mapel kepesantrenan.";
        }

        $mapelPesantren = $matchingSubjects->first()
            ?? MapelPesantren::query()->create(['nama_mapel' => $canonicalSubjectName]);

        if (! $mapelPesantren->is_active) {
            return "Mata pelajaran kepesantrenan {$mapelPesantren->nama_mapel} tidak aktif.";
        }

        $identity = [
            'mapel_pesantren_id' => $mapelPesantren->id,
            'kelas_id' => $kelas->id,
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
        ];
        $existingAssignment = PenugasanGuruPesantren::query()
            ->where($identity)
            ->lockForUpdate()
            ->first();
        $scheduledJp = $existingAssignment
            ? $existingAssignment->jadwals()->sum('jumlah_jp')
            : 0;

        if (
            $existingAssignment
            && (int) $existingAssignment->user_id !== (int) $guru->user_id
            && $scheduledJp > 0
        ) {
            return 'Guru tidak dapat diubah setelah penugasan kepesantrenan memiliki jadwal.';
        }

        if ($scheduledJp > $targetJp) {
            return 'Target JP lebih kecil daripada JP yang sudah dijadwalkan.';
        }

        MapelPesantrenTingkat::query()->updateOrCreate([
            'mapel_pesantren_id' => $mapelPesantren->id,
            'tingkat' => $level,
        ]);
        PenugasanGuruPesantren::query()->updateOrCreate(
            $identity,
            [
                'user_id' => $guru->user_id,
                'jp_per_minggu' => $targetJp,
            ],
        );

        if ($teacherCode !== '') {
            $guru->update(['kode_guru' => $teacherCode]);
        }

        return null;
    }

    /**
     * @param  Collection<int, Collection<int, Guru>>  $guruByUsername
     * @param  Collection<int, Collection<int, Guru>>  $guruByName
     * @param  Collection<int, Collection<int, Guru>>  $guruByCode
     * @return array{Guru|null, string|null}
     */
    private static function resolveTeacher(
        Collection $guruByUsername,
        Collection $guruByName,
        Collection $guruByCode,
        string $username,
        string $name,
        string $code,
    ): array {
        if ($username !== '') {
            $matchingUsernames = $guruByUsername->get(self::normalize($username), collect());

            if ($matchingUsernames->count() === 1) {
                return [$matchingUsernames->first(), null];
            }

            if ($matchingUsernames->count() > 1) {
                return [null, 'Username Website cocok dengan lebih dari satu data guru.'];
            }
        }

        $fallbackCandidates = [];

        foreach ([
            $name === '' ? collect() : $guruByName->get(self::normalize($name), collect()),
            $code === '' ? collect() : $guruByCode->get(self::normalize($code), collect()),
        ] as $matches) {
            foreach ($matches as $guru) {
                $fallbackCandidates[$guru->id] = $guru;
            }
        }

        if (count($fallbackCandidates) === 1) {
            return [reset($fallbackCandidates), null];
        }

        if ($fallbackCandidates !== []) {
            return [null, 'Nama Guru atau Kode Guru cocok dengan lebih dari satu data guru.'];
        }

        return [null, 'Guru tidak ditemukan berdasarkan Username Website, Nama Guru, atau Kode Guru.'];
    }

    /**
     * @param  Collection<string, Collection<int, MataPelajaran>>  $subjectsByName
     * @return array{MataPelajaran|null, string|null}
     */
    private static function resolveSubject(
        Collection $subjectsByName,
        string $subjectName,
        Kelas $kelas,
    ): array {
        $nameKey = MataPelajaranMatcher::normalize($subjectName);
        $candidates = $subjectsByName->get($nameKey, collect());

        if ($candidates->isEmpty()) {
            $mapel = MataPelajaran::query()->create([
                'kode_mapel' => self::uniqueSubjectCode($subjectName),
                'nama_mapel' => $subjectName,
                'kelompok_mapel' => 'umum',
            ]);
            $subjectsByName->put($nameKey, collect([$mapel]));

            return [$mapel, null];
        }

        $curriculumCandidates = $candidates->reject(
            fn (MataPelajaran $mapel): bool => MataPelajaranMatcher::isImportedCode(
                (string) $mapel->kode_mapel,
            ),
        );

        if ($curriculumCandidates->isNotEmpty()) {
            $candidates = $curriculumCandidates;
        }

        $connectedCandidates = $candidates->filter(
            fn (MataPelajaran $mapel): bool => self::isConnectedToClass($mapel, $kelas),
        );

        if ($connectedCandidates->count() === 1) {
            return [$connectedCandidates->first(), null];
        }

        if ($connectedCandidates->count() > 1 || $candidates->count() > 1) {
            return [null, 'Nama mata pelajaran cocok dengan beberapa data master yang tidak dapat dibedakan.'];
        }

        return [$candidates->first(), null];
    }

    private static function isConnectedToClass(MataPelajaran $mapel, Kelas $kelas): bool
    {
        if ((int) $kelas->tingkat === 10 && $kelas->program_keahlian_id !== null) {
            return $mapel->programKeahliansKelasX->contains('id', $kelas->program_keahlian_id);
        }

        if ((int) $kelas->tingkat !== 10 && $kelas->konsentrasi_keahlian_id !== null) {
            return $mapel->konsentrasiKeahlians->contains('id', $kelas->konsentrasi_keahlian_id);
        }

        return false;
    }

    private static function connectSubjectToClass(MataPelajaran $mapel, Kelas $kelas): void
    {
        if ((int) $kelas->tingkat === 10 && $kelas->programKeahlian !== null) {
            $relation = $kelas->programKeahlian->mataPelajaranRaporKelasX();

            if (! $relation->where('mata_pelajarans.id', $mapel->id)->exists()) {
                $relation->syncWithoutDetaching([
                    $mapel->id => ['urutan' => (int) $relation->max('urutan') + 1],
                ]);
            }

            return;
        }

        if ((int) $kelas->tingkat !== 10 && $kelas->konsentrasiKeahlian !== null) {
            $relation = $kelas->konsentrasiKeahlian->mataPelajarans();

            if (! $relation->where('mata_pelajarans.id', $mapel->id)->exists()) {
                $relation->syncWithoutDetaching([
                    $mapel->id => ['urutan' => (int) $relation->max('urutan') + 1],
                ]);
            }
        }
    }

    private static function uniqueSubjectCode(string $name): string
    {
        $baseCode = 'IMP-'.Str::upper(Str::slug($name));
        $baseCode = mb_substr($baseCode === 'IMP-' ? 'IMP-MAPEL' : $baseCode, 0, 245);
        $code = $baseCode;
        $suffix = 1;

        while (MataPelajaran::query()->where('kode_mapel', $code)->exists()) {
            $ending = '-'.$suffix;
            $code = mb_substr($baseCode, 0, 255 - mb_strlen($ending)).$ending;
            $suffix++;
        }

        return $code;
    }

    private static function normalize(string $value): string
    {
        return mb_strtolower(trim($value));
    }
}
