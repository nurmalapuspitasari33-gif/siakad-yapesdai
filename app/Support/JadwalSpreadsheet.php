<?php

namespace App\Support;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\PenugasanGuruPesantren;
use App\Models\TahunAjaran;
use App\Models\TugasMengajar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JadwalSpreadsheet
{
    private const HEADERS = [
        'Hari',
        'Kelas',
        'Kode Guru',
        'Username Website',
        'Mata Pelajaran',
        'Mulai Jam Ke',
        'Jumlah JP',
        'Ruang',
    ];

    private const OPTIONAL_HEADERS = ['Nama Guru'];

    private const HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

    public static function template(): StreamedResponse
    {
        return SpreadsheetFile::downloadTemplate(
            'template-jadwal-mengajar.xlsx',
            self::HEADERS,
            'Jadwal Mengajar',
        );
    }

    /**
     * @return array{imported: int, skipped: array<int, array{row: int, reason: string}>}
     */
    public static function import(UploadedFile $file, TahunAjaran $tahunAjaran): array
    {
        $headers = [...self::HEADERS, ...self::OPTIONAL_HEADERS];
        $rows = SpreadsheetFile::readRows(
            $file,
            $headers,
            optionalHeaders: self::OPTIONAL_HEADERS,
            sheetIndex: 0,
        );
        $kelasByName = Kelas::query()
            ->whereIn(
                'tahun_ajaran_id',
                array_unique([$tahunAjaran->id, ...$tahunAjaran->kelasTahunAjaranIds()]),
            )
            ->get(['id', 'nama_kelas', 'tahun_ajaran_id'])
            ->groupBy(fn (Kelas $kelas): string => self::normalize((string) $kelas->nama_kelas));
        $tugasMengajars = TugasMengajar::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('semester', $tahunAjaran->semester)
            ->with([
                'kelas:id,nama_kelas',
                'guru:id,user_id,nama_lengkap,kode_guru',
                'guru.user:id,username,name',
                'mataPelajaran:id,kode_mapel,nama_mapel',
            ])
            ->get();
        $pesantrenAssignments = PenugasanGuruPesantren::query()
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('semester', $tahunAjaran->semester)
            ->with([
                'kelas:id,nama_kelas',
                'mapelPesantren:id,kode_mapel,nama_mapel',
                'user:id,username,name',
                'user.guru:id,user_id,nama_lengkap,kode_guru',
            ])
            ->get();
        $imported = 0;
        $skipped = [];

        foreach ($rows as $item) {
            $data = $item['data'];
            $rowNumber = $item['row'];
            $hari = self::normalize((string) ($data['Hari'] ?? ''));
            $namaKelas = trim((string) ($data['Kelas'] ?? ''));
            $kodeGuru = trim((string) ($data['Kode Guru'] ?? ''));
            $username = trim((string) ($data['Username Website'] ?? ''));
            $namaGuru = trim((string) ($data['Nama Guru'] ?? ''));
            $namaMapel = trim((string) ($data['Mata Pelajaran'] ?? ''));
            $mulaiJamKe = trim((string) ($data['Mulai Jam Ke'] ?? ''));
            $jumlahJp = trim((string) ($data['Jumlah JP'] ?? ''));
            $ruang = trim((string) ($data['Ruang'] ?? ''));

            if (! in_array($hari, self::HARI, true)) {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Hari wajib diisi dengan Senin sampai Sabtu.'];

                continue;
            }

            if ($namaKelas === '') {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Nama kelas wajib diisi.'];

                continue;
            }

            if ($namaMapel === '') {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Nama mata pelajaran wajib diisi.'];

                continue;
            }

            if ($mulaiJamKe === '' || ! preg_match('/\A\d{1,2}\z/', $mulaiJamKe)) {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Mulai Jam Ke harus berupa bilangan bulat.'];

                continue;
            }

            if ($jumlahJp === '' || ! preg_match('/\A\d{1,3}\z/', $jumlahJp)) {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Jumlah JP harus berupa bilangan bulat.'];

                continue;
            }

            $mulaiJamKe = (int) $mulaiJamKe;
            $jumlahJp = (int) $jumlahJp;
            $maksimalJamKe = JadwalTimeCalculator::maksimalJamKe($hari);

            if ($mulaiJamKe < 1 || $mulaiJamKe > $maksimalJamKe) {
                $skipped[] = [
                    'row' => $rowNumber,
                    'reason' => $hari === 'jumat'
                        ? 'Hari Jumat hanya menyediakan jam ke-1 sampai jam ke-5.'
                        : 'Hari tersebut hanya menyediakan jam ke-1 sampai jam ke-9.',
                ];

                continue;
            }

            if ($jumlahJp < 1 || $jumlahJp > 255) {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Jumlah JP harus antara 1 dan 255.'];

                continue;
            }

            if ($mulaiJamKe + $jumlahJp - 1 > $maksimalJamKe) {
                $skipped[] = [
                    'row' => $rowNumber,
                    'reason' => $hari === 'jumat'
                        ? 'Jadwal hari Jumat hanya dapat berlangsung sampai jam ke-5.'
                        : 'Jadwal tidak dapat berlangsung melewati jam ke-9.',
                ];

                continue;
            }

            if (mb_strlen($ruang) > 100) {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Nama ruang maksimal 100 karakter.'];

                continue;
            }

            $matchingClasses = $kelasByName->get(self::normalize($namaKelas), collect());
            $classesForTerm = $matchingClasses->where('tahun_ajaran_id', $tahunAjaran->id);

            if ($classesForTerm->isNotEmpty()) {
                $matchingClasses = $classesForTerm;
            }

            if ($matchingClasses->count() !== 1) {
                $skipped[] = [
                    'row' => $rowNumber,
                    'reason' => $matchingClasses->isEmpty()
                        ? 'Kelas tidak ditemukan pada tahun ajaran aktif.'
                        : 'Nama kelas ditemukan lebih dari satu kali pada tahun ajaran aktif.',
                ];

                continue;
            }

            /** @var Kelas $kelas */
            $kelas = $matchingClasses->first();
            $canonicalPesantrenSubject = MataPelajaranMatcher::pesantrenSubject($namaMapel);

            if ($canonicalPesantrenSubject !== null) {
                $matchingPesantrenAssignments = $pesantrenAssignments
                    ->where('kelas_id', $kelas->id)
                    ->filter(fn (PenugasanGuruPesantren $assignment): bool => MataPelajaranMatcher::pesantrenSubject(
                        (string) $assignment->mapelPesantren?->nama_mapel,
                        (string) $assignment->mapelPesantren?->kode_mapel,
                    ) === $canonicalPesantrenSubject)
                    ->values();

                if ($matchingPesantrenAssignments->isEmpty()) {
                    $skipped[] = [
                        'row' => $rowNumber,
                        'reason' => 'Penugasan kepesantrenan untuk mata pelajaran tersebut tidak ditemukan pada kelas ini di tahun ajaran aktif.',
                    ];

                    continue;
                }

                [$penugasanPesantren, $teacherError] = self::resolvePesantrenTeacher(
                    $matchingPesantrenAssignments,
                    $username,
                    $kodeGuru,
                    $namaGuru,
                );

                if ($teacherError !== null) {
                    $skipped[] = ['row' => $rowNumber, 'reason' => $teacherError];

                    continue;
                }

                if (! $penugasanPesantren instanceof PenugasanGuruPesantren) {
                    $skipped[] = ['row' => $rowNumber, 'reason' => 'Penugasan guru kepesantrenan tidak dapat ditentukan.'];

                    continue;
                }

                $jamMulai = JadwalTimeCalculator::jamMulaiPeriode($mulaiJamKe);
                $jamSelesai = JadwalTimeCalculator::calculateEndTime($jamMulai, $jumlahJp);
                $skipReason = self::savePesantrenSchedule(
                    $tahunAjaran,
                    $penugasanPesantren,
                    $hari,
                    $jamMulai,
                    $jamSelesai,
                    $jumlahJp,
                    $ruang,
                );

                if ($skipReason !== null) {
                    $skipped[] = ['row' => $rowNumber, 'reason' => $skipReason];

                    continue;
                }

                $imported++;

                continue;
            }

            $matchingAssignments = $tugasMengajars
                ->where('kelas_id', $kelas->id)
                ->filter(fn (TugasMengajar $tugasMengajar): bool => MataPelajaranMatcher::matches(
                    (string) $tugasMengajar->mataPelajaran?->nama_mapel,
                    $namaMapel,
                ) && MataPelajaranMatcher::pesantrenSubject(
                    (string) $tugasMengajar->mataPelajaran?->nama_mapel,
                    (string) $tugasMengajar->mataPelajaran?->kode_mapel,
                ) === null)
                ->values();

            if ($matchingAssignments->isEmpty()) {
                $skipped[] = [
                    'row' => $rowNumber,
                    'reason' => 'Penugasan untuk mata pelajaran tersebut tidak ditemukan pada kelas ini di tahun ajaran aktif.',
                ];

                continue;
            }

            [$tugasMengajar, $teacherError] = self::resolveTeacher(
                $matchingAssignments,
                $username,
                $kodeGuru,
                $namaGuru,
            );

            if ($teacherError !== null) {
                $skipped[] = ['row' => $rowNumber, 'reason' => $teacherError];

                continue;
            }

            if (! $tugasMengajar instanceof TugasMengajar) {
                $skipped[] = ['row' => $rowNumber, 'reason' => 'Penugasan guru tidak dapat ditentukan.'];

                continue;
            }

            $jamMulai = JadwalTimeCalculator::jamMulaiPeriode($mulaiJamKe);
            $jamSelesai = JadwalTimeCalculator::calculateEndTime($jamMulai, $jumlahJp);
            $skipReason = DB::transaction(function () use (
                $tahunAjaran,
                $tugasMengajar,
                $hari,
                $jamMulai,
                $jamSelesai,
                $jumlahJp,
                $ruang,
            ): ?string {
                $lockedTugasMengajar = TugasMengajar::query()
                    ->whereKey($tugasMengajar->id)
                    ->where('tahun_ajaran_id', $tahunAjaran->id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedTugasMengajar === null) {
                    return 'Penugasan mengajar tidak lagi tersedia pada tahun ajaran aktif.';
                }

                $kelas = Kelas::query()
                    ->whereKey($lockedTugasMengajar->kelas_id)
                    ->lockForUpdate()
                    ->first();
                $guru = Guru::query()
                    ->whereKey($lockedTugasMengajar->guru_id)
                    ->lockForUpdate()
                    ->first();

                if ($kelas === null || $guru === null) {
                    return 'Data kelas atau guru pada penugasan tidak lagi tersedia.';
                }

                $identity = [
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'semester' => $tahunAjaran->semester,
                    'tugas_mengajar_id' => $lockedTugasMengajar->id,
                    'hari' => $hari,
                    'jam_mulai' => $jamMulai,
                ];
                $existingSchedules = Jadwal::query()
                    ->where($identity)
                    ->lockForUpdate()
                    ->get();

                if ($existingSchedules->count() > 1) {
                    return 'Terdapat lebih dari satu jadwal lama dengan penugasan, hari, dan jam mulai yang sama.';
                }

                $existingSchedule = $existingSchedules->first();
                $scheduledJp = Jadwal::query()
                    ->where('tugas_mengajar_id', $lockedTugasMengajar->id)
                    ->where('semester', $tahunAjaran->semester)
                    ->when(
                        $existingSchedule,
                        fn ($query) => $query->where('id', '!=', $existingSchedule->id),
                    )
                    ->sum('jumlah_jp');

                if ($scheduledJp + $jumlahJp > $lockedTugasMengajar->jp_per_minggu) {
                    return 'Jumlah JP melebihi target mingguan penugasan setelah memperhitungkan jadwal yang sudah tersimpan.';
                }

                $hasConflict = Jadwal::query()
                    ->where('tahun_ajaran_id', $tahunAjaran->id)
                    ->where('semester', $tahunAjaran->semester)
                    ->where('hari', $hari)
                    ->where('jam_mulai', '<', $jamSelesai)
                    ->where('jam_selesai', '>', $jamMulai)
                    ->where(fn ($query) => $query
                        ->where('kelas_id', $lockedTugasMengajar->kelas_id)
                        ->orWhere('guru_id', $lockedTugasMengajar->guru_id))
                    ->when(
                        $existingSchedule,
                        fn ($query) => $query->where('id', '!=', $existingSchedule->id),
                    )
                    ->exists();

                if ($hasConflict) {
                    return 'Jadwal bertabrakan dengan jadwal kelas atau guru pada hari dan waktu yang sama.';
                }

                Jadwal::query()->updateOrCreate(
                    $identity,
                    [
                        'kelas_id' => $lockedTugasMengajar->kelas_id,
                        'mapel_id' => $lockedTugasMengajar->mapel_id,
                        'guru_id' => $lockedTugasMengajar->guru_id,
                        'jumlah_jp' => $jumlahJp,
                        'ruang' => $ruang === '' ? null : $ruang,
                        'jam_selesai' => $jamSelesai,
                        'status' => $tahunAjaran->is_aktif ? 'published' : 'draft',
                    ],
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

    /**
     * @param  Collection<int, TugasMengajar>  $assignments
     * @return array{TugasMengajar|null, string|null}
     */
    private static function resolveTeacher(
        Collection $assignments,
        string $username,
        string $kodeGuru,
        string $namaGuru,
    ): array {
        if ($username !== '') {
            $matchingUsername = $assignments->filter(
                fn (TugasMengajar $assignment): bool => self::normalize(
                    (string) $assignment->guru?->user?->username,
                ) === self::normalize($username),
            );

            if ($matchingUsername->count() === 1) {
                return [$matchingUsername->first(), null];
            }

            if ($matchingUsername->count() > 1) {
                return [null, 'Username Website cocok dengan lebih dari satu penugasan guru untuk kelas dan mata pelajaran ini.'];
            }
        }

        if ($kodeGuru !== '') {
            $matchingCode = $assignments->filter(
                fn (TugasMengajar $assignment): bool => self::normalize(
                    (string) $assignment->guru?->kode_guru,
                ) === self::normalize($kodeGuru),
            );

            if ($matchingCode->count() === 1) {
                return [$matchingCode->first(), null];
            }

            if ($matchingCode->count() > 1) {
                return [null, 'Kode Guru cocok dengan lebih dari satu penugasan untuk kelas dan mata pelajaran ini.'];
            }
        }

        if ($namaGuru !== '') {
            $matchingName = $assignments->filter(
                fn (TugasMengajar $assignment): bool => self::normalize(
                    (string) $assignment->guru?->nama_lengkap,
                ) === self::normalize($namaGuru)
                    || self::normalize((string) $assignment->guru?->user?->name) === self::normalize($namaGuru),
            );

            if ($matchingName->count() === 1) {
                return [$matchingName->first(), null];
            }

            if ($matchingName->count() > 1) {
                return [null, 'Nama Guru cocok dengan lebih dari satu penugasan untuk kelas dan mata pelajaran ini.'];
            }
        }

        return [
            null,
            'Guru tidak ditemukan berdasarkan Username Website, Kode Guru, atau Nama Guru pada penugasan ini.',
        ];
    }

    /**
     * @param  Collection<int, PenugasanGuruPesantren>  $assignments
     * @return array{PenugasanGuruPesantren|null, string|null}
     */
    private static function resolvePesantrenTeacher(
        Collection $assignments,
        string $username,
        string $kodeGuru,
        string $namaGuru,
    ): array {
        if ($username !== '') {
            $matchingUsername = $assignments->filter(
                fn (PenugasanGuruPesantren $assignment): bool => self::normalize(
                    (string) $assignment->user?->username,
                ) === self::normalize($username),
            );

            if ($matchingUsername->count() === 1) {
                return [$matchingUsername->first(), null];
            }

            if ($matchingUsername->count() > 1) {
                return [null, 'Username Website cocok dengan lebih dari satu penugasan kepesantrenan.'];
            }
        }

        if ($kodeGuru !== '') {
            $matchingCode = $assignments->filter(
                fn (PenugasanGuruPesantren $assignment): bool => self::normalize(
                    (string) $assignment->user?->guru?->kode_guru,
                ) === self::normalize($kodeGuru),
            );

            if ($matchingCode->count() === 1) {
                return [$matchingCode->first(), null];
            }

            if ($matchingCode->count() > 1) {
                return [null, 'Kode Guru cocok dengan lebih dari satu penugasan kepesantrenan.'];
            }
        }

        if ($namaGuru !== '') {
            $matchingName = $assignments->filter(
                fn (PenugasanGuruPesantren $assignment): bool => self::normalize(
                    (string) $assignment->user?->guru?->nama_lengkap,
                ) === self::normalize($namaGuru)
                    || self::normalize((string) $assignment->user?->name) === self::normalize($namaGuru),
            );

            if ($matchingName->count() === 1) {
                return [$matchingName->first(), null];
            }

            if ($matchingName->count() > 1) {
                return [null, 'Nama Guru cocok dengan lebih dari satu penugasan kepesantrenan.'];
            }
        }

        return [
            null,
            'Guru tidak ditemukan berdasarkan Username Website, Kode Guru, atau Nama Guru pada penugasan kepesantrenan ini.',
        ];
    }

    private static function savePesantrenSchedule(
        TahunAjaran $tahunAjaran,
        PenugasanGuruPesantren $assignment,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
        int $jumlahJp,
        string $ruang,
    ): ?string {
        return DB::transaction(function () use (
            $tahunAjaran,
            $assignment,
            $hari,
            $jamMulai,
            $jamSelesai,
            $jumlahJp,
            $ruang,
        ): ?string {
            $lockedAssignment = PenugasanGuruPesantren::query()
                ->whereKey($assignment->id)
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->where('semester', $tahunAjaran->semester)
                ->lockForUpdate()
                ->first();

            if ($lockedAssignment === null) {
                return 'Penugasan kepesantrenan tidak lagi tersedia pada tahun ajaran aktif.';
            }

            $guru = Guru::query()
                ->where('user_id', $lockedAssignment->user_id)
                ->lockForUpdate()
                ->first();
            $kelas = Kelas::query()
                ->whereKey($lockedAssignment->kelas_id)
                ->lockForUpdate()
                ->first();

            if ($kelas === null || $guru === null) {
                return 'Data kelas atau guru pada penugasan kepesantrenan tidak lagi tersedia.';
            }

            $identity = [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'semester' => $tahunAjaran->semester,
                'penugasan_guru_pesantren_id' => $lockedAssignment->id,
                'hari' => $hari,
                'jam_mulai' => $jamMulai,
            ];
            $existingSchedules = Jadwal::query()
                ->where($identity)
                ->lockForUpdate()
                ->get();

            if ($existingSchedules->count() > 1) {
                return 'Terdapat lebih dari satu jadwal lama dengan penugasan kepesantrenan, hari, dan jam mulai yang sama.';
            }

            $existingSchedule = $existingSchedules->first();
            $scheduledJp = Jadwal::query()
                ->where('penugasan_guru_pesantren_id', $lockedAssignment->id)
                ->where('semester', $tahunAjaran->semester)
                ->when(
                    $existingSchedule,
                    fn ($query) => $query->where('id', '!=', $existingSchedule->id),
                )
                ->sum('jumlah_jp');

            if (
                $lockedAssignment->jp_per_minggu !== null
                && $scheduledJp + $jumlahJp > $lockedAssignment->jp_per_minggu
            ) {
                return 'Jumlah JP melebihi target mingguan penugasan kepesantrenan.';
            }

            $hasConflict = Jadwal::query()
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->where('semester', $tahunAjaran->semester)
                ->where('hari', $hari)
                ->where('jam_mulai', '<', $jamSelesai)
                ->where('jam_selesai', '>', $jamMulai)
                ->where(fn ($query) => $query
                    ->where('kelas_id', $lockedAssignment->kelas_id)
                    ->orWhere('guru_id', $guru->id))
                ->when(
                    $existingSchedule,
                    fn ($query) => $query->where('id', '!=', $existingSchedule->id),
                )
                ->exists();

            if ($hasConflict) {
                return 'Jadwal bertabrakan dengan jadwal kelas atau guru pada hari dan waktu yang sama.';
            }

            Jadwal::query()->updateOrCreate(
                $identity,
                [
                    'tugas_mengajar_id' => null,
                    'kelas_id' => $lockedAssignment->kelas_id,
                    'mapel_id' => null,
                    'mapel_pesantren_id' => $lockedAssignment->mapel_pesantren_id,
                    'guru_id' => $guru->id,
                    'jumlah_jp' => $jumlahJp,
                    'ruang' => $ruang === '' ? null : $ruang,
                    'jam_selesai' => $jamSelesai,
                    'status' => $tahunAjaran->is_aktif ? 'published' : 'draft',
                ],
            );

            return null;
        });
    }

    private static function normalize(string $value): string
    {
        return mb_strtolower(trim($value));
    }
}
