<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\PenugasanGuruPesantren;
use App\Models\TahunAjaran;
use App\Models\TugasMengajar;
use App\Support\JadwalPrintData;
use App\Support\JadwalSpreadsheet;
use App\Support\JadwalTimeCalculator;
use App\Support\MataPelajaranMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JadwalController extends Controller
{
    private const HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

    private const HARI_GENERATE = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];

    private const MAKSIMAL_JP_PER_SESI = 3;

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
            'kelas_id' => ['nullable', 'integer', Rule::exists('kelas', 'id')],
            'hari' => ['nullable', Rule::in(self::HARI)],
        ]);
        $tahunAjaranAktif = $this->resolveTahunAjaran($filters);

        $jadwals = Jadwal::query()
            ->when($tahunAjaranAktif, fn ($query) => $query
                ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                ->where('semester', $tahunAjaranAktif->semester))
            ->when(! $tahunAjaranAktif, fn ($query) => $query->whereRaw('1 = 0'))
            ->when($filters['kelas_id'] ?? null, fn ($query, $kelasId) => $query->where('kelas_id', $kelasId))
            ->when($filters['hari'] ?? null, fn ($query, $hari) => $query->where('hari', $hari))
            ->with([
                'kelas:id,nama_kelas',
                'mataPelajaran:id,kode_mapel,nama_mapel',
                'mapelPesantren:id,nama_mapel',
                'guru:id,nama_lengkap',
                'tugasMengajar:id,jp_per_minggu',
                'penugasanGuruPesantren:id,jp_per_minggu',
            ])
            ->orderByRaw("CASE hari WHEN 'senin' THEN 1 WHEN 'selasa' THEN 2 WHEN 'rabu' THEN 3 WHEN 'kamis' THEN 4 WHEN 'jumat' THEN 5 WHEN 'sabtu' THEN 6 ELSE 7 END")
            ->orderBy('jam_mulai')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Admin/Jadwal/Index', [
            'jadwals' => $jadwals,
            'kelasOptions' => $tahunAjaranAktif
                ? Kelas::query()
                    ->whereIn('tahun_ajaran_id', $tahunAjaranAktif->kelasTahunAjaranIds())
                    ->orderBy('nama_kelas')
                    ->get(['id', 'nama_kelas'])
                : [],
            'tugasMengajarOptions' => $tahunAjaranAktif
                ? TugasMengajar::query()
                    ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                    ->where('semester', $tahunAjaranAktif->semester)
                    ->with([
                        'kelas:id,nama_kelas',
                        'mataPelajaran:id,kode_mapel,nama_mapel',
                        'guru:id,nama_lengkap',
                    ])
                    ->withSum('jadwals', 'jumlah_jp')
                    ->orderBy('kelas_id')
                    ->orderBy('mapel_id')
                    ->get()
                    ->map(fn (TugasMengajar $tugasMengajar): array => [
                        'type' => 'umum',
                        'id' => $tugasMengajar->id,
                        'kelas' => $tugasMengajar->kelas,
                        'mata_pelajaran' => $tugasMengajar->mataPelajaran,
                        'guru' => $tugasMengajar->guru,
                        'jp_per_minggu' => $tugasMengajar->jp_per_minggu,
                        'jp_terjadwal' => (int) ($tugasMengajar->jadwals_sum_jumlah_jp ?? 0),
                    ])
                : [],
            'pesantrenAssignmentOptions' => $tahunAjaranAktif
                ? PenugasanGuruPesantren::query()
                    ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                    ->where('semester', $tahunAjaranAktif->semester)
                    ->with([
                        'kelas:id,nama_kelas',
                        'mapelPesantren:id,nama_mapel',
                        'user.guru:id,user_id,nama_lengkap,kode_guru',
                    ])
                    ->withSum('jadwals', 'jumlah_jp')
                    ->orderBy('kelas_id')
                    ->orderBy('mapel_pesantren_id')
                    ->get()
                    ->filter(fn (PenugasanGuruPesantren $assignment): bool => $assignment->user?->guru !== null)
                    ->map(fn (PenugasanGuruPesantren $assignment): array => [
                        'type' => 'pesantren',
                        'id' => $assignment->id,
                        'kelas' => $assignment->kelas,
                        'mata_pelajaran' => $assignment->mapelPesantren,
                        'guru' => $assignment->user?->guru,
                        'jp_per_minggu' => $assignment->jp_per_minggu,
                        'jp_terjadwal' => (int) ($assignment->jadwals_sum_jumlah_jp ?? 0),
                    ])
                    ->values()
                : [],
            'jamKeOptions' => array_map(
                fn (int $index, string $jamMulai): array => [
                    'jam_ke' => $index + 1,
                    'jam_mulai' => $jamMulai,
                ],
                array_keys(JadwalTimeCalculator::JAM_KE_MULAI),
                JadwalTimeCalculator::JAM_KE_MULAI,
            ),
            'canGenerateSchedule' => $tahunAjaranAktif
                && (
                    TugasMengajar::query()
                        ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                        ->where('semester', $tahunAjaranAktif->semester)
                        ->exists()
                    || PenugasanGuruPesantren::query()
                        ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                        ->where('semester', $tahunAjaranAktif->semester)
                        ->whereNotNull('jp_per_minggu')
                        ->where('jp_per_minggu', '>', 0)
                        ->exists()
                )
                && ! Jadwal::query()
                    ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                    ->where('semester', $tahunAjaranAktif->semester)
                    ->exists(),
            'hasExistingSchedules' => $tahunAjaranAktif
                && Jadwal::query()
                    ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                    ->where('semester', $tahunAjaranAktif->semester)
                    ->exists(),
            'tahunAjaranAktif' => $tahunAjaranAktif
                ? [
                    'id' => $tahunAjaranAktif->id,
                    'nama_tahun' => $tahunAjaranAktif->nama_tahun,
                    'semester' => $tahunAjaranAktif->semester,
                    'is_aktif' => $tahunAjaranAktif->is_aktif,
                ]
                : null,
            'tahunAjaranOptions' => TahunAjaran::query()
                ->orderByDesc('nama_tahun')
                ->orderBy('semester')
                ->get(['id', 'nama_tahun', 'semester', 'is_aktif']),
            'filters' => [
                'tahun_ajaran_id' => (string) ($tahunAjaranAktif?->id ?? ''),
                'semester' => $tahunAjaranAktif?->semester ?? '',
                'kelas_id' => (string) ($filters['kelas_id'] ?? ''),
                'hari' => $filters['hari'] ?? '',
            ],
        ]);
    }

    public function printSchedule(Request $request): Response
    {
        $tahunAjaranAktif = $this->resolveTahunAjaran($request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]));

        return Inertia::render('Admin/Jadwal/Print', JadwalPrintData::make($tahunAjaranAktif));
    }

    public function template(): StreamedResponse
    {
        return JadwalSpreadsheet::template();
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'extensions:xlsx,xls,csv', 'max:5120'],
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]);
        $tahunAjaranAktif = $this->resolveTahunAjaran($validated);

        if (! $tahunAjaranAktif) {
            return back()->with('error', 'Pilih tahun ajaran dan semester sebelum mengimpor jadwal.');
        }

        $summary = JadwalSpreadsheet::import($validated['file'], $tahunAjaranAktif);
        $message = $summary['imported'].' sesi jadwal berhasil disimpan atau diperbarui.';

        if ($summary['skipped'] !== []) {
            $message .= ' '.count($summary['skipped']).' baris dilewati.';
        }

        return $this->redirectToTerm($tahunAjaranAktif)
            ->with('success', $message)
            ->with('importSummary', $summary);
    }

    public function generate(Request $request): RedirectResponse
    {
        $filters = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]);
        $tahunAjaran = $this->resolveTahunAjaran($filters);
        $semester = $filters['semester'] ?? $tahunAjaran?->semester;

        if (! $tahunAjaran || $tahunAjaran->semester !== $semester) {
            return back()->with('error', 'Pilih tahun ajaran dengan semester yang sesuai sebelum membuat jadwal otomatis.');
        }

        $result = DB::transaction(function () use ($tahunAjaran): array {
            $tahunAjaran = TahunAjaran::query()
                ->whereKey($tahunAjaran->id)
                ->lockForUpdate()
                ->first();

            if (! $tahunAjaran) {
                return ['status' => 'no_active_year'];
            }

            $tugasMengajars = TugasMengajar::query()
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->where('semester', $tahunAjaran->semester)
                ->with([
                    'guru:id,nama_lengkap',
                    'kelas:id,nama_kelas',
                    'mataPelajaran:id,kode_mapel,nama_mapel',
                ])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->filter(fn (TugasMengajar $assignment): bool => MataPelajaranMatcher::pesantrenSubject(
                    (string) $assignment->mataPelajaran?->nama_mapel,
                    (string) $assignment->mataPelajaran?->kode_mapel,
                ) === null);
            $pesantrenAssignments = PenugasanGuruPesantren::query()
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->where('semester', $tahunAjaran->semester)
                ->with([
                    'user.guru:id,user_id,nama_lengkap',
                    'kelas:id,nama_kelas',
                    'mapelPesantren:id,nama_mapel',
                ])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($tugasMengajars->isEmpty() && $pesantrenAssignments->isEmpty()) {
                return ['status' => 'no_assignments'];
            }

            if (Jadwal::query()
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->where('semester', $tahunAjaran->semester)
                ->exists()) {
                return ['status' => 'existing_schedules'];
            }

            $assignmentRows = $this->scheduleAssignmentRows($tugasMengajars, $pesantrenAssignments);
            $missingTeacherAssignments = $assignmentRows->filter(
                fn (array $assignment): bool => $assignment['guru_id'] === null,
            );

            if ($missingTeacherAssignments->isNotEmpty()) {
                return [
                    'status' => 'missing_teacher',
                    'details' => $missingTeacherAssignments
                        ->map(fn (array $item): string => sprintf(
                            '%s / %s / %s',
                            $item['nama_guru'],
                            $item['kelas'],
                            $item['mata_pelajaran'],
                        ))
                        ->implode('; '),
                ];
            }

            $missingTargetAssignments = $assignmentRows->filter(
                fn (array $assignment): bool => $assignment['jp_per_minggu'] === null
                    || $assignment['jp_per_minggu'] < 1,
            );

            if ($missingTargetAssignments->isNotEmpty()) {
                return [
                    'status' => 'missing_target',
                    'details' => $missingTargetAssignments
                        ->map(fn (array $item): string => sprintf(
                            '%s / %s / %s',
                            $item['nama_guru'],
                            $item['kelas'],
                            $item['mata_pelajaran'],
                        ))
                        ->implode('; '),
                ];
            }

            $plan = $this->buildSchedulePlan($assignmentRows);

            if ($plan['belum_terjadwal'] !== []) {
                return [
                    'status' => 'insufficient_slots',
                    'details' => collect($plan['belum_terjadwal'])
                        ->map(fn (array $item): string => sprintf(
                            '%s / %s / %s: %d JP',
                            $item['guru'],
                            $item['kelas'],
                            $item['mata_pelajaran'],
                            $item['jumlah_jp'],
                        ))
                        ->implode('; '),
                ];
            }

            foreach ($plan['jadwals'] as $jadwal) {
                Jadwal::create([
                    ...$jadwal,
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'semester' => $tahunAjaran->semester,
                    'status' => $tahunAjaran->is_aktif ? 'published' : 'draft',
                ]);
            }

            return [
                'status' => 'generated',
                'jumlah_sesi' => count($plan['jadwals']),
                'jumlah_jp' => $assignmentRows->sum('jp_per_minggu'),
                'jadwal_status' => $tahunAjaran->is_aktif ? 'published' : 'draft',
            ];
        });

        if ($result['status'] === 'existing_schedules') {
            return back()->with('error', 'Jadwal pada tahun ajaran dan semester terpilih sudah berisi data. Generator hanya berjalan pada jadwal yang masih kosong; data lama tidak diubah.');
        }

        if ($result['status'] === 'no_assignments') {
            return back()->with('error', 'Tambahkan pembagian tugas mengajar sebelum membuat jadwal otomatis.');
        }

        if ($result['status'] === 'missing_teacher') {
            return back()->with(
                'error',
                'Jadwal otomatis tidak dapat dibuat karena ada penugasan kepesantrenan tanpa data Guru: '.$result['details'].'. Tidak ada jadwal yang disimpan.',
            );
        }

        if ($result['status'] === 'missing_target') {
            return back()->with(
                'error',
                'Jadwal otomatis tidak dapat dibuat karena target JP belum diisi: '.$result['details'].'. Tidak ada jadwal yang disimpan.',
            );
        }

        if ($result['status'] === 'insufficient_slots') {
            return back()->with('error', 'Jadwal otomatis tidak dapat menempatkan semua JP tanpa bentrok. Belum tersusun: '.$result['details'].'. Tidak ada jadwal yang disimpan.');
        }

        if ($result['status'] === 'no_active_year') {
            return back()->with('error', 'Tahun ajaran aktif berubah. Muat ulang halaman lalu coba kembali.');
        }

        return $this->redirectToTerm($tahunAjaran)->with(
            'success',
            sprintf(
                'Jadwal otomatis berhasil dibuat: %d JP dalam %d sesi.',
                $result['jumlah_jp'],
                $result['jumlah_sesi'],
            ).($result['jadwal_status'] === 'draft' ? ' Status jadwal: draft.' : ''),
        );
    }

    public function store(Request $request): RedirectResponse
    {
        $tahunAjaranAktif = $this->resolveTahunAjaran($request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]));

        if (! $tahunAjaranAktif) {
            return back()->with('error', 'Aktifkan tahun ajaran sebelum menambahkan jadwal.');
        }

        $validated = $this->validatedSchedule($request, $tahunAjaranAktif);

        DB::transaction(function () use ($validated, $tahunAjaranAktif): void {
            $validated = $this->applyAssignment($validated, $tahunAjaranAktif);
            $this->ensureWithinWeeklyTarget($validated);
            $this->ensureNoConflict($validated, $tahunAjaranAktif->id, $tahunAjaranAktif->semester);
            unset($validated['target_jp']);

            Jadwal::create([
                ...$validated,
                'tahun_ajaran_id' => $tahunAjaranAktif->id,
                'semester' => $tahunAjaranAktif->semester,
                'status' => $tahunAjaranAktif->is_aktif ? 'published' : 'draft',
            ]);
        });

        return $this->redirectToTerm($tahunAjaranAktif)->with('success', 'Jadwal berhasil ditambahkan.');
    }

    public function update(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $tahunAjaranAktif = $this->resolveTahunAjaran($request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]));
        abort_unless(
            $tahunAjaranAktif && (int) $jadwal->tahun_ajaran_id === (int) $tahunAjaranAktif->id,
            404,
        );

        $validated = $this->validatedSchedule($request, $tahunAjaranAktif, $jadwal);

        DB::transaction(function () use ($validated, $tahunAjaranAktif, $jadwal): void {
            $validated = $this->applyAssignment($validated, $tahunAjaranAktif);
            $this->ensureWithinWeeklyTarget($validated, $jadwal);
            $this->ensureNoConflict($validated, $tahunAjaranAktif->id, $tahunAjaranAktif->semester, $jadwal);
            unset($validated['target_jp']);

            $jadwal->update($validated);
        });

        return $this->redirectToTerm($tahunAjaranAktif)->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Request $request, Jadwal $jadwal): RedirectResponse
    {
        $tahunAjaranAktif = $this->resolveTahunAjaran($request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]));
        abort_unless(
            $tahunAjaranAktif && (int) $jadwal->tahun_ajaran_id === (int) $tahunAjaranAktif->id,
            404,
        );
        $jadwal->delete();

        return $this->redirectToTerm($tahunAjaranAktif)->with('success', 'Jadwal berhasil dihapus.');
    }

    public function publish(TahunAjaran $tahunAjaran): RedirectResponse
    {
        $published = DB::transaction(function () use ($tahunAjaran): bool {
            $lockedTerm = TahunAjaran::query()
                ->whereKey($tahunAjaran->id)
                ->lockForUpdate()
                ->firstOrFail();
            $hasSchedules = Jadwal::query()
                ->where('tahun_ajaran_id', $lockedTerm->id)
                ->where('semester', $lockedTerm->semester)
                ->exists();

            if (! $hasSchedules) {
                return false;
            }

            TahunAjaran::query()
                ->where('is_aktif', true)
                ->lockForUpdate()
                ->get(['id']);
            TahunAjaran::query()->where('is_aktif', true)->update(['is_aktif' => false]);
            Jadwal::query()
                ->where('tahun_ajaran_id', $lockedTerm->id)
                ->where('semester', $lockedTerm->semester)
                ->update(['status' => 'published']);
            $lockedTerm->update(['is_aktif' => true]);

            return true;
        });

        if (! $published) {
            return back()->with('error', 'Jadwal belum tersedia. Buat atau impor jadwal sebelum menerbitkan semester.');
        }

        return to_route('admin.jadwal.index', [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
        ])->with('success', 'Jadwal diterbitkan dan semester berhasil diaktifkan.');
    }

    /**
     * @param  Collection<int, TugasMengajar>  $tugasMengajars
     * @param  Collection<int, PenugasanGuruPesantren>  $pesantrenAssignments
     * @return Collection<int, array<string, mixed>>
     */
    private function scheduleAssignmentRows(
        Collection $tugasMengajars,
        Collection $pesantrenAssignments,
    ): Collection {
        $generalAssignments = $tugasMengajars->map(fn (TugasMengajar $assignment): array => [
            'tugas_mengajar_id' => $assignment->id,
            'penugasan_guru_pesantren_id' => null,
            'kelas_id' => $assignment->kelas_id,
            'mapel_id' => $assignment->mapel_id,
            'mapel_pesantren_id' => null,
            'guru_id' => $assignment->guru_id,
            'jp_per_minggu' => (int) $assignment->jp_per_minggu,
            'nama_guru' => (string) $assignment->guru?->nama_lengkap,
            'kelas' => (string) $assignment->kelas?->nama_kelas,
            'mata_pelajaran' => (string) $assignment->mataPelajaran?->nama_mapel,
        ]);
        $pesantren = $pesantrenAssignments->map(fn (PenugasanGuruPesantren $assignment): array => [
            'tugas_mengajar_id' => null,
            'penugasan_guru_pesantren_id' => $assignment->id,
            'kelas_id' => $assignment->kelas_id,
            'mapel_id' => null,
            'mapel_pesantren_id' => $assignment->mapel_pesantren_id,
            'guru_id' => $assignment->user?->guru?->id,
            'jp_per_minggu' => $assignment->jp_per_minggu === null
                ? null
                : (int) $assignment->jp_per_minggu,
            'nama_guru' => (string) ($assignment->user?->guru?->nama_lengkap ?? $assignment->user?->name),
            'kelas' => (string) $assignment->kelas?->nama_kelas,
            'mata_pelajaran' => (string) $assignment->mapelPesantren?->nama_mapel,
        ]);

        return $generalAssignments->concat($pesantren)->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $assignments
     * @return array{
     *     jadwals: array<int, array<string, mixed>>,
     *     belum_terjadwal: array<int, array{guru: string, kelas: string, mata_pelajaran: string, jumlah_jp: int}>
     * }
     */
    private function buildSchedulePlan(Collection $assignments): array
    {
        $occupied = ['guru' => [], 'kelas' => []];
        $dailyLoads = ['guru' => [], 'kelas' => []];
        $jadwals = [];
        $belumTerjadwal = [];

        foreach ($assignments->sortByDesc('jp_per_minggu')->values() as $assignment) {
            $sisaJp = (int) $assignment['jp_per_minggu'];

            while ($sisaJp > 0) {
                $maksimalBlok = min(self::MAKSIMAL_JP_PER_SESI, $sisaJp);
                $penempatan = null;

                for ($jumlahJp = $maksimalBlok; $jumlahJp >= 1; $jumlahJp--) {
                    $penempatan = $this->findAvailableBlock(
                        $assignment,
                        $jumlahJp,
                        $occupied,
                        $dailyLoads,
                    );

                    if ($penempatan !== null) {
                        break;
                    }
                }

                if ($penempatan === null) {
                    $belumTerjadwal[] = [
                        'guru' => $assignment['nama_guru'],
                        'kelas' => $assignment['kelas'],
                        'mata_pelajaran' => $assignment['mata_pelajaran'],
                        'jumlah_jp' => $sisaJp,
                    ];

                    break;
                }

                $hari = $penempatan['hari'];
                $jamKeMulai = $penempatan['jam_ke_mulai'];
                $jumlahJp = $penempatan['jumlah_jp'];

                for ($jamKe = $jamKeMulai; $jamKe < $jamKeMulai + $jumlahJp; $jamKe++) {
                    $occupied['guru'][$assignment['guru_id']][$hari][$jamKe] = true;
                    $occupied['kelas'][$assignment['kelas_id']][$hari][$jamKe] = true;
                }

                $dailyLoads['guru'][$assignment['guru_id']][$hari] =
                    ($dailyLoads['guru'][$assignment['guru_id']][$hari] ?? 0) + $jumlahJp;
                $dailyLoads['kelas'][$assignment['kelas_id']][$hari] =
                    ($dailyLoads['kelas'][$assignment['kelas_id']][$hari] ?? 0) + $jumlahJp;

                $jamMulai = JadwalTimeCalculator::jamMulaiPeriode($jamKeMulai);
                $jadwals[] = [
                    'tugas_mengajar_id' => $assignment['tugas_mengajar_id'],
                    'penugasan_guru_pesantren_id' => $assignment['penugasan_guru_pesantren_id'],
                    'kelas_id' => $assignment['kelas_id'],
                    'mapel_id' => $assignment['mapel_id'],
                    'mapel_pesantren_id' => $assignment['mapel_pesantren_id'],
                    'guru_id' => $assignment['guru_id'],
                    'jumlah_jp' => $jumlahJp,
                    'ruang' => null,
                    'hari' => $hari,
                    'jam_mulai' => $jamMulai,
                    'jam_selesai' => JadwalTimeCalculator::calculateEndTime($jamMulai, $jumlahJp),
                ];

                $sisaJp -= $jumlahJp;
            }
        }

        return [
            'jadwals' => $jadwals,
            'belum_terjadwal' => $belumTerjadwal,
        ];
    }

    /**
     * @param  array<string, array<int, array<string, array<int, bool>>>>  $occupied
     * @param  array<string, array<int, array<string, int>>>  $dailyLoads
     * @return array{hari: string, jam_ke_mulai: int, jumlah_jp: int}|null
     */
    private function findAvailableBlock(
        array $assignment,
        int $jumlahJp,
        array $occupied,
        array $dailyLoads,
    ): ?array {
        $best = null;
        $bestScore = PHP_INT_MAX;

        foreach (self::HARI_GENERATE as $hari) {
            $maksimalJamKe = JadwalTimeCalculator::maksimalJamKe($hari);
            $lastStartPeriod = $maksimalJamKe - $jumlahJp + 1;

            for ($jamKeMulai = 1; $jamKeMulai <= $lastStartPeriod; $jamKeMulai++) {
                $isAvailable = true;

                for ($jamKe = $jamKeMulai; $jamKe < $jamKeMulai + $jumlahJp; $jamKe++) {
                    if (
                        isset($occupied['guru'][$assignment['guru_id']][$hari][$jamKe])
                        || isset($occupied['kelas'][$assignment['kelas_id']][$hari][$jamKe])
                    ) {
                        $isAvailable = false;

                        break;
                    }
                }

                if (! $isAvailable) {
                    continue;
                }

                $score = ($dailyLoads['guru'][$assignment['guru_id']][$hari] ?? 0)
                    + ($dailyLoads['kelas'][$assignment['kelas_id']][$hari] ?? 0);

                if ($score < $bestScore) {
                    $bestScore = $score;
                    $best = [
                        'hari' => $hari,
                        'jam_ke_mulai' => $jamKeMulai,
                        'jumlah_jp' => $jumlahJp,
                    ];
                }
            }
        }

        return $best;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedSchedule(
        Request $request,
        TahunAjaran $tahunAjaran,
        ?Jadwal $jadwal = null,
    ): array {
        $maksimalJamKe = JadwalTimeCalculator::maksimalJamKe((string) $request->input('hari'));
        $hariValid = self::HARI_GENERATE;

        if ($jadwal?->hari === 'minggu') {
            $hariValid[] = 'minggu';
        }

        $validated = $request->validate([
            'tugas_mengajar_id' => [
                'nullable',
                'required_without:penugasan_guru_pesantren_id',
                'prohibits:penugasan_guru_pesantren_id',
                'integer',
                Rule::exists('tugas_mengajars', 'id')
                    ->where('tahun_ajaran_id', $tahunAjaran->id)
                    ->where('semester', $tahunAjaran->semester),
            ],
            'penugasan_guru_pesantren_id' => [
                'nullable',
                'required_without:tugas_mengajar_id',
                'prohibits:tugas_mengajar_id',
                'integer',
                Rule::exists('penugasan_guru_pesantrens', 'id')
                    ->where('tahun_ajaran_id', $tahunAjaran->id)
                    ->where('semester', $tahunAjaran->semester),
            ],
            'jumlah_jp' => ['required', 'integer', 'min:1', 'max:255'],
            'ruang' => ['nullable', 'string', 'max:100'],
            'hari' => ['required', Rule::in($hariValid)],
            'jam_ke_mulai' => ['required', 'integer', Rule::in(range(1, $maksimalJamKe))],
        ], [
            'tugas_mengajar_id.exists' => 'Pilih penugasan Rapor Umum pada tahun ajaran aktif.',
            'tugas_mengajar_id.prohibits' => 'Pilih satu jenis penugasan saja.',
            'penugasan_guru_pesantren_id.exists' => 'Pilih penugasan kepesantrenan pada tahun ajaran aktif.',
            'penugasan_guru_pesantren_id.prohibits' => 'Pilih satu jenis penugasan saja.',
            'jumlah_jp.required' => 'Jumlah JP pada jadwal wajib diisi.',
            'jumlah_jp.integer' => 'Jumlah JP harus berupa bilangan bulat.',
            'jumlah_jp.min' => 'Jumlah JP minimal satu.',
            'jumlah_jp.max' => 'Jumlah JP maksimal 255.',
            'hari.in' => 'Hari yang dipilih tidak valid.',
            'jam_ke_mulai.required' => 'Pilih jam ke- untuk memulai sesi.',
            'jam_ke_mulai.integer' => 'Jam ke- harus berupa bilangan bulat.',
            'jam_ke_mulai.in' => 'Jam ke- tidak tersedia pada hari yang dipilih.',
        ]);

        $validated['tugas_mengajar_id'] = isset($validated['tugas_mengajar_id'])
            ? (int) $validated['tugas_mengajar_id']
            : null;
        $validated['penugasan_guru_pesantren_id'] = isset($validated['penugasan_guru_pesantren_id'])
            ? (int) $validated['penugasan_guru_pesantren_id']
            : null;
        $validated['jumlah_jp'] = (int) $validated['jumlah_jp'];
        $validated['jam_ke_mulai'] = (int) $validated['jam_ke_mulai'];

        if ($maksimalJamKe < $validated['jam_ke_mulai'] + $validated['jumlah_jp'] - 1) {
            $message = $validated['hari'] === 'jumat'
                ? 'Jadwal hari Jumat hanya dapat berlangsung sampai jam ke-5.'
                : 'Jadwal tidak dapat berlangsung melewati jam ke-9.';

            throw ValidationException::withMessages([
                'jumlah_jp' => $message,
            ]);
        }

        $validated['jam_mulai'] = JadwalTimeCalculator::jamMulaiPeriode($validated['jam_ke_mulai']);
        unset($validated['jam_ke_mulai']);

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function applyAssignment(array $validated, TahunAjaran $tahunAjaran): array
    {
        if ($validated['penugasan_guru_pesantren_id'] !== null) {
            $assignment = PenugasanGuruPesantren::query()
                ->whereKey($validated['penugasan_guru_pesantren_id'])
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->where('semester', $tahunAjaran->semester)
                ->with('mapelPesantren:id,nama_mapel')
                ->lockForUpdate()
                ->firstOrFail();
            $guruId = Guru::query()
                ->where('user_id', $assignment->user_id)
                ->lockForUpdate()
                ->value('id');

            if ($guruId === null) {
                throw ValidationException::withMessages([
                    'penugasan_guru_pesantren_id' => 'Guru pada penugasan kepesantrenan tidak ditemukan.',
                ]);
            }

            Kelas::query()
                ->whereKey($assignment->kelas_id)
                ->whereIn('tahun_ajaran_id', $tahunAjaran->kelasTahunAjaranIds())
                ->lockForUpdate()
                ->firstOrFail();
            $validated['kelas_id'] = $assignment->kelas_id;
            $validated['mapel_id'] = null;
            $validated['mapel_pesantren_id'] = $assignment->mapel_pesantren_id;
            $validated['guru_id'] = (int) $guruId;
            $validated['target_jp'] = $assignment->jp_per_minggu;
        } else {
            $assignment = TugasMengajar::query()
                ->whereKey($validated['tugas_mengajar_id'])
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->where('semester', $tahunAjaran->semester)
                ->lockForUpdate()
                ->firstOrFail();

            Kelas::query()->whereKey($assignment->kelas_id)->lockForUpdate()->firstOrFail();
            Guru::query()->whereKey($assignment->guru_id)->lockForUpdate()->firstOrFail();
            $validated['mapel_id'] = $assignment->mapel_id;
            $validated['mapel_pesantren_id'] = null;
            $validated['kelas_id'] = $assignment->kelas_id;
            $validated['guru_id'] = $assignment->guru_id;
            $validated['target_jp'] = (int) $assignment->jp_per_minggu;
        }

        $validated['tugas_mengajar_id'] ??= null;
        $validated['jam_selesai'] = JadwalTimeCalculator::calculateEndTime(
            $validated['jam_mulai'],
            (int) $validated['jumlah_jp'],
        );

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function ensureWithinWeeklyTarget(
        array $validated,
        ?Jadwal $jadwal = null,
    ): void {
        if ($validated['target_jp'] === null) {
            return;
        }

        $scheduledJp = Jadwal::query()
            ->where(
                $validated['penugasan_guru_pesantren_id'] !== null
                    ? 'penugasan_guru_pesantren_id'
                    : 'tugas_mengajar_id',
                $validated['penugasan_guru_pesantren_id'] ?? $validated['tugas_mengajar_id'],
            )
            ->when($jadwal, fn ($query) => $query->where('id', '!=', $jadwal->id))
            ->sum('jumlah_jp');

        if ($scheduledJp + $validated['jumlah_jp'] > $validated['target_jp']) {
            throw ValidationException::withMessages([
                'jumlah_jp' => 'Jumlah JP pada jadwal melebihi target JP mingguan penugasan.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function ensureNoConflict(
        array $validated,
        int $tahunAjaranId,
        string $semester,
        ?Jadwal $jadwal = null,
    ): void {
        $hasConflict = Jadwal::query()
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('semester', $semester)
            ->where('hari', $validated['hari'])
            ->where('jam_mulai', '<', $validated['jam_selesai'])
            ->where('jam_selesai', '>', $validated['jam_mulai'])
            ->where(fn ($query) => $query
                ->where('kelas_id', $validated['kelas_id'])
                ->orWhere('guru_id', $validated['guru_id']))
            ->when($jadwal, fn ($query) => $query->where('id', '!=', $jadwal->id))
            ->exists();

        if ($hasConflict) {
            throw ValidationException::withMessages([
                'jam_mulai' => 'Jadwal bertabrakan dengan jadwal kelas atau guru pada hari yang sama.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function resolveTahunAjaran(array $filters): ?TahunAjaran
    {
        if (isset($filters['tahun_ajaran_id'])) {
            return TahunAjaran::query()
                ->whereKey($filters['tahun_ajaran_id'])
                ->when(
                    isset($filters['semester']),
                    fn ($query) => $query->where('semester', $filters['semester']),
                )
                ->firstOrFail();
        }

        return TahunAjaran::query()->where('is_aktif', true)->first();
    }

    private function redirectToTerm(TahunAjaran $tahunAjaran): RedirectResponse
    {
        return to_route(
            'admin.jadwal.index',
            $tahunAjaran->is_aktif
                ? []
                : [
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'semester' => $tahunAjaran->semester,
                ],
        );
    }
}
