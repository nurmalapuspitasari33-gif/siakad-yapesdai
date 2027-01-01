<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MataPelajaran;
use App\Models\PenugasanGuruPesantren;
use App\Models\PresensiKelas;
use App\Models\ScheduleEntry;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableLesson;
use App\Models\TimetableNonScheduledAssignment;
use App\Models\TugasMengajar;
use App\Models\User;
use App\Support\MataPelajaranMatcher;
use App\Support\TugasMengajarSpreadsheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TugasMengajarController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]);
        $tahunAjaranAktif = $this->resolveTahunAjaran($filters);
        $allMapelOptions = MataPelajaran::query()
            ->orderBy('nama_mapel')
            ->get(['id', 'kode_mapel', 'nama_mapel', 'kelompok_mapel']);
        $generalMapelOptions = $allMapelOptions
            ->reject(fn (MataPelajaran $mapel): bool => $this->isPesantrenMapel($mapel))
            ->values();
        $pesantrenMapels = MapelPesantren::query()
            ->with('tingkat:id,mapel_pesantren_id,tingkat')
            ->orderBy('nama_mapel')
            ->get();
        $scheduledGeneralJp = DB::table('jadwals')
            ->select('tugas_mengajar_id')
            ->selectRaw('SUM(jumlah_jp) as jp_terjadwal')
            ->whereNotNull('tugas_mengajar_id')
            ->groupBy('tugas_mengajar_id');
        $scheduledPesantrenJp = DB::table('jadwals')
            ->select('penugasan_guru_pesantren_id')
            ->selectRaw('SUM(jumlah_jp) as jp_terjadwal')
            ->whereNotNull('penugasan_guru_pesantren_id')
            ->groupBy('penugasan_guru_pesantren_id');

        $generalAssignments = DB::table('tugas_mengajars')
            ->join('gurus', 'gurus.id', '=', 'tugas_mengajars.guru_id')
            ->join('kelas', 'kelas.id', '=', 'tugas_mengajars.kelas_id')
            ->join('mata_pelajarans', 'mata_pelajarans.id', '=', 'tugas_mengajars.mapel_id')
            ->leftJoinSub($scheduledGeneralJp, 'scheduled', fn ($join) => $join
                ->on('scheduled.tugas_mengajar_id', '=', 'tugas_mengajars.id'))
            ->when($tahunAjaranAktif, fn ($query) => $query
                ->where('tugas_mengajars.tahun_ajaran_id', $tahunAjaranAktif->id)
                ->where('tugas_mengajars.semester', $tahunAjaranAktif->semester))
            ->when(! $tahunAjaranAktif, fn ($query) => $query->whereRaw('1 = 0'))
            ->select([
                'tugas_mengajars.id',
                'gurus.id as guru_id',
                'gurus.nama_lengkap as guru_nama',
                'kelas.id as kelas_id',
                'kelas.nama_kelas as kelas_nama',
                'mata_pelajarans.id as mata_pelajaran_id',
                'mata_pelajarans.nama_mapel as mata_pelajaran_nama',
                'mata_pelajarans.kode_mapel as mata_pelajaran_kode',
                'mata_pelajarans.kelompok_mapel',
                'tugas_mengajars.jp_per_minggu',
                'scheduled.jp_terjadwal',
                'tugas_mengajars.status',
            ])
            ->selectRaw("'umum' as assignment_type");

        $pesantrenAssignments = DB::table('penugasan_guru_pesantrens')
            ->join('users', 'users.id', '=', 'penugasan_guru_pesantrens.user_id')
            ->leftJoin('gurus', 'gurus.user_id', '=', 'users.id')
            ->join('kelas', 'kelas.id', '=', 'penugasan_guru_pesantrens.kelas_id')
            ->join('mapel_pesantrens', 'mapel_pesantrens.id', '=', 'penugasan_guru_pesantrens.mapel_pesantren_id')
            ->leftJoinSub($scheduledPesantrenJp, 'scheduled', fn ($join) => $join
                ->on('scheduled.penugasan_guru_pesantren_id', '=', 'penugasan_guru_pesantrens.id'))
            ->when($tahunAjaranAktif, fn ($query) => $query
                ->where('penugasan_guru_pesantrens.tahun_ajaran_id', $tahunAjaranAktif->id)
                ->where('penugasan_guru_pesantrens.semester', $tahunAjaranAktif->semester))
            ->when(! $tahunAjaranAktif, fn ($query) => $query->whereRaw('1 = 0'))
            ->select([
                'penugasan_guru_pesantrens.id',
                'users.id as guru_id',
                DB::raw('COALESCE(gurus.nama_lengkap, users.name) as guru_nama'),
                'kelas.id as kelas_id',
                'kelas.nama_kelas as kelas_nama',
                'mapel_pesantrens.id as mata_pelajaran_id',
                'mapel_pesantrens.nama_mapel as mata_pelajaran_nama',
                'mapel_pesantrens.kode_mapel as mata_pelajaran_kode',
                DB::raw("'kepesantrenan' as kelompok_mapel"),
                'penugasan_guru_pesantrens.jp_per_minggu',
                'scheduled.jp_terjadwal',
                DB::raw("'published' as status"),
                DB::raw("'kepesantrenan' as assignment_type"),
            ]);

        $tugasMengajars = DB::query()
            ->fromSub($generalAssignments->unionAll($pesantrenAssignments), 'assignments')
            ->orderBy('kelas_nama')
            ->orderBy('mata_pelajaran_nama')
            ->orderBy('guru_nama')
            ->orderBy('assignment_type')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (object $assignment): array => [
                'id' => (int) $assignment->id,
                'type' => $assignment->assignment_type,
                'guru' => [
                    'id' => (int) $assignment->guru_id,
                    'nama_lengkap' => $assignment->guru_nama,
                ],
                'kelas' => [
                    'id' => (int) $assignment->kelas_id,
                    'nama_kelas' => $assignment->kelas_nama,
                ],
                'mata_pelajaran' => [
                    'id' => (int) $assignment->mata_pelajaran_id,
                    'nama_mapel' => $assignment->mata_pelajaran_nama,
                    'kode_mapel' => $assignment->mata_pelajaran_kode,
                ],
                'jp_per_minggu' => (int) $assignment->jp_per_minggu,
                'jp_terjadwal' => (int) ($assignment->jp_terjadwal ?? 0),
                'semester' => $tahunAjaranAktif?->semester,
                'status' => $assignment->status,
                'kelompok_mapel' => $assignment->kelompok_mapel,
            ]);
        $nonScheduledAssignments = TimetableNonScheduledAssignment::query()
            ->when($tahunAjaranAktif, fn ($query) => $query
                ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                ->where('semester', $tahunAjaranAktif->semester))
            ->when(! $tahunAjaranAktif, fn ($query) => $query->whereRaw('1 = 0'))
            ->with('teacher:id,nama_lengkap,kode_guru')
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get()
            ->map(fn (TimetableNonScheduledAssignment $assignment): array => [
                'id' => $assignment->id,
                'teacher' => [
                    'id' => $assignment->teacher_id,
                    'nama_lengkap' => $assignment->teacher?->nama_lengkap ?? 'Guru',
                    'kode_guru' => $assignment->teacher?->kode_guru,
                ],
                'label' => $assignment->label,
                'jp' => $assignment->jp,
                'sort_order' => $assignment->sort_order,
            ]);
        $hasPublishedAssignments = $tahunAjaranAktif
            && (
                TugasMengajar::query()
                    ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                    ->where('semester', $tahunAjaranAktif->semester)
                    ->where('status', 'published')
                    ->exists()
                || PenugasanGuruPesantren::query()
                    ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                    ->where('semester', $tahunAjaranAktif->semester)
                    ->exists()
            );

        return Inertia::render('Admin/TugasMengajar/Index', [
            'tugasMengajars' => $tugasMengajars,
            'hasPublishedAssignments' => (bool) $hasPublishedAssignments,
            'nonScheduledAssignments' => $nonScheduledAssignments,
            'guruOptions' => Guru::query()
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap', 'kode_guru']),
            'kelasOptions' => $tahunAjaranAktif
                ? Kelas::query()
                    ->whereIn('tahun_ajaran_id', $tahunAjaranAktif->kelasTahunAjaranIds())
                    ->orderBy('nama_kelas')
                    ->get(['id', 'nama_kelas', 'tingkat'])
                : [],
            'mapelOptions' => $generalMapelOptions,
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
            'pesantrenMapels' => $pesantrenMapels->map(fn (MapelPesantren $mapel): array => [
                'id' => $mapel->id,
                'nama_mapel' => $mapel->nama_mapel,
                'kode_mapel' => $mapel->kode_mapel,
                'kkm' => $mapel->kkm,
                'is_active' => $mapel->is_active,
                'tingkat' => $mapel->tingkat->pluck('tingkat')->values(),
            ]),
            'pesantrenTeacherOptions' => User::query()
                ->where('role', 'guru')
                ->with('guru:id,user_id,nama_lengkap')
                ->whereHas('guru')
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $user): array => [
                    'id' => $user->id,
                    'nama_lengkap' => $user->guru?->nama_lengkap ?? $user->name,
                ]),
            'filters' => [
                'tahun_ajaran_id' => (string) ($tahunAjaranAktif?->id ?? ''),
                'semester' => $tahunAjaranAktif?->semester ?? '',
            ],
        ]);
    }

    public function template(): StreamedResponse
    {
        return TugasMengajarSpreadsheet::template();
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'extensions:xlsx', 'max:5120'],
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]);
        $tahunAjaranAktif = $this->resolveTahunAjaran($validated);

        if (! $tahunAjaranAktif) {
            return back()->with('error', 'Pilih tahun ajaran dan semester sebelum mengimpor tugas mengajar.');
        }

        $summary = TugasMengajarSpreadsheet::import($validated['file'], $tahunAjaranAktif);
        $skippedCount = count($summary['skipped']);
        $message = $summary['imported'].' baris berhasil diimpor atau diperbarui.';

        if ($skippedCount > 0) {
            $message .= " {$skippedCount} baris dilewati.";
        }

        return $this->redirectToTerm($tahunAjaranAktif)
            ->with('success', $message)
            ->with('importSummary', $summary);
    }

    public function store(Request $request): RedirectResponse
    {
        $term = $this->resolveTahunAjaran($request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]));

        if (! $term) {
            return back()->with('error', 'Pilih tahun ajaran dan semester sebelum menambahkan tugas mengajar.');
        }

        $validated = $this->validatedTugasMengajar($request, $term);

        TugasMengajar::create([
            ...$validated,
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
        ]);

        return $this->redirectToTerm($term)->with('success', 'Tugas mengajar berhasil ditambahkan.');
    }

    public function update(Request $request, TugasMengajar $tugasMengajar): RedirectResponse
    {
        $term = $this->resolveTahunAjaran($request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]));
        abort_unless(
            $term && (int) $tugasMengajar->tahun_ajaran_id === (int) $term->id,
            404,
        );

        $validated = $this->validatedTugasMengajar($request, $term, $tugasMengajar);

        DB::transaction(function () use ($validated, $tugasMengajar): void {
            $lockedTugasMengajar = TugasMengajar::query()
                ->whereKey($tugasMengajar->id)
                ->lockForUpdate()
                ->firstOrFail();
            $hasJadwals = $lockedTugasMengajar->jadwals()->exists();

            if (
                $hasJadwals
                && (
                    (int) $validated['guru_id'] !== (int) $lockedTugasMengajar->guru_id
                    || (int) $validated['kelas_id'] !== (int) $lockedTugasMengajar->kelas_id
                    || (int) $validated['mapel_id'] !== (int) $lockedTugasMengajar->mapel_id
                )
            ) {
                throw ValidationException::withMessages([
                    'kelas_id' => 'Guru, kelas, dan mata pelajaran tidak dapat diubah setelah penugasan dipakai pada jadwal.',
                ]);
            }

            $scheduledJp = $lockedTugasMengajar->jadwals()->sum('jumlah_jp');

            if ($scheduledJp > $validated['jp_per_minggu']) {
                throw ValidationException::withMessages([
                    'jp_per_minggu' => 'Target JP tidak boleh lebih kecil dari JP yang sudah dijadwalkan.',
                ]);
            }

            $lockedTugasMengajar->update($validated);
        });

        return $this->redirectToTerm($term)->with('success', 'Tugas mengajar berhasil diperbarui.');
    }

    public function destroy(Request $request, TugasMengajar $tugasMengajar): RedirectResponse
    {
        $term = $this->resolveTahunAjaran($request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]));
        abort_unless(
            $term && (int) $tugasMengajar->tahun_ajaran_id === (int) $term->id,
            404,
        );

        $hasJadwals = DB::transaction(function () use ($tugasMengajar): bool {
            $lockedTugasMengajar = TugasMengajar::query()
                ->whereKey($tugasMengajar->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTugasMengajar->jadwals()->exists()) {
                return true;
            }

            $lockedTugasMengajar->delete();

            return false;
        });

        if ($hasJadwals) {
            return back()->with('error', 'Penugasan tidak dapat dihapus karena sudah digunakan oleh jadwal.');
        }

        return $this->redirectToTerm($term)->with('success', 'Tugas mengajar berhasil dihapus.');
    }

    public function storeNonScheduled(Request $request): RedirectResponse
    {
        $term = $this->resolveTahunAjaran($request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]));

        if (! $term) {
            return back()->with('error', 'Pilih tahun ajaran dan semester sebelum menambahkan tugas tambahan.');
        }

        $validated = $this->validatedNonScheduled($request, $term);
        TimetableNonScheduledAssignment::create([
            ...$validated,
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
        ]);

        return $this->redirectToTerm($term)->with('success', 'Tugas tambahan berhasil ditambahkan.');
    }

    public function updateNonScheduled(
        Request $request,
        TimetableNonScheduledAssignment $nonScheduledAssignment,
    ): RedirectResponse {
        $term = $this->resolveTahunAjaran($request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]));
        abort_unless(
            $term
                && (int) $nonScheduledAssignment->tahun_ajaran_id === (int) $term->id
                && $nonScheduledAssignment->semester === $term->semester,
            404,
        );

        $validated = $this->validatedNonScheduled($request, $term, $nonScheduledAssignment);
        $nonScheduledAssignment->update($validated);

        return $this->redirectToTerm($term)->with('success', 'Tugas tambahan berhasil diperbarui.');
    }

    public function destroyNonScheduled(
        Request $request,
        TimetableNonScheduledAssignment $nonScheduledAssignment,
    ): RedirectResponse {
        $term = $this->resolveTahunAjaran($request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
        ]));
        abort_unless(
            $term
                && (int) $nonScheduledAssignment->tahun_ajaran_id === (int) $term->id
                && $nonScheduledAssignment->semester === $term->semester,
            404,
        );

        $nonScheduledAssignment->delete();

        return $this->redirectToTerm($term)->with('success', 'Tugas tambahan berhasil dihapus.');
    }

    public function destroyAll(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => [
                'required',
                'integer',
                Rule::exists('tahun_ajarans', 'id')->where('semester', $request->input('semester')),
            ],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'confirmation' => ['required', Rule::in(['HAPUS'])],
        ], [
            'confirmation.in' => 'Ketik HAPUS untuk mengonfirmasi penghapusan.',
        ]);
        $term = TahunAjaran::query()
            ->whereKey($validated['tahun_ajaran_id'])
            ->where('semester', $validated['semester'])
            ->firstOrFail();
        $deletionSummary = DB::transaction(function () use ($term): array {
            $lockedTerm = TahunAjaran::query()
                ->whereKey($term->id)
                ->where('semester', $term->semester)
                ->lockForUpdate()
                ->firstOrFail();
            $generalAssignmentIds = TugasMengajar::query()
                ->where('tahun_ajaran_id', $lockedTerm->id)
                ->where('semester', $lockedTerm->semester)
                ->lockForUpdate()
                ->pluck('id');
            $pesantrenAssignmentIds = PenugasanGuruPesantren::query()
                ->where('tahun_ajaran_id', $lockedTerm->id)
                ->where('semester', $lockedTerm->semester)
                ->lockForUpdate()
                ->pluck('id');
            $hasOutOfTermSchedule = Jadwal::query()
                ->where(fn ($query) => $query
                    ->whereIn('tugas_mengajar_id', $generalAssignmentIds)
                    ->orWhereIn('penugasan_guru_pesantren_id', $pesantrenAssignmentIds))
                ->where(fn ($query) => $query
                    ->where('academic_year_id', '!=', $lockedTerm->academic_year_id)
                    ->orWhere('tahun_ajaran_id', '!=', $lockedTerm->id)
                    ->orWhere('semester', '!=', $lockedTerm->semester))
                ->exists();
            $hasOutOfTermTimetableLesson = TimetableLesson::query()
                ->where(fn ($query) => $query
                    ->whereIn('tugas_mengajar_id', $generalAssignmentIds)
                    ->orWhereIn('penugasan_guru_pesantren_id', $pesantrenAssignmentIds))
                ->where(fn ($query) => $query
                    ->where('academic_year_id', '!=', $lockedTerm->academic_year_id)
                    ->orWhere('semester', '!=', $lockedTerm->semester))
                ->exists();

            if ($hasOutOfTermSchedule || $hasOutOfTermTimetableLesson) {
                throw ValidationException::withMessages([
                    'assignments' => 'Sebagian jadwal atau kartu terkait tersimpan di tahun ajaran atau semester lain. Tidak ada data yang dihapus.',
                ]);
            }

            $jadwalIds = Jadwal::query()
                ->where('academic_year_id', $lockedTerm->academic_year_id)
                ->where('tahun_ajaran_id', $lockedTerm->id)
                ->where('semester', $lockedTerm->semester)
                ->where(fn ($query) => $query
                    ->whereIn('tugas_mengajar_id', $generalAssignmentIds)
                    ->orWhereIn('penugasan_guru_pesantren_id', $pesantrenAssignmentIds))
                ->lockForUpdate()
                ->pluck('id');
            $timetableLessonIds = TimetableLesson::query()
                ->forAcademicTerm(
                    (int) $lockedTerm->academic_year_id,
                    (string) $lockedTerm->semester,
                )
                ->where(fn ($query) => $query
                    ->whereIn('tugas_mengajar_id', $generalAssignmentIds)
                    ->orWhereIn('penugasan_guru_pesantren_id', $pesantrenAssignmentIds))
                ->lockForUpdate()
                ->pluck('id');
            $scheduleEntriesQuery = ScheduleEntry::query()
                ->where('academic_year_id', $lockedTerm->academic_year_id)
                ->where('semester', $lockedTerm->semester)
                ->where(fn ($query) => $query
                    ->whereIn('timetable_lesson_id', $timetableLessonIds)
                    ->orWhereIn('legacy_jadwal_id', $jadwalIds));
            $affectedScheduleRunIds = $scheduleEntriesQuery
                ->lockForUpdate()
                ->pluck('schedule_run_id')
                ->unique()
                ->values();
            $deletedAttendanceCount = PresensiKelas::query()
                ->whereIn('jadwal_id', $jadwalIds)
                ->count();
            $deletedScheduleEntryCount = $scheduleEntriesQuery->delete();
            $deletedScheduleCount = Jadwal::query()
                ->where('academic_year_id', $lockedTerm->academic_year_id)
                ->where('tahun_ajaran_id', $lockedTerm->id)
                ->where('semester', $lockedTerm->semester)
                ->whereIn('id', $jadwalIds)
                ->delete();
            $deletedTimetableLessonCount = TimetableLesson::query()
                ->forAcademicTerm(
                    (int) $lockedTerm->academic_year_id,
                    (string) $lockedTerm->semester,
                )
                ->whereIn('id', $timetableLessonIds)
                ->delete();

            $deletedGeneralCount = TugasMengajar::query()
                ->where('tahun_ajaran_id', $lockedTerm->id)
                ->where('semester', $lockedTerm->semester)
                ->whereIn('id', $generalAssignmentIds)
                ->delete();
            $deletedPesantrenCount = PenugasanGuruPesantren::query()
                ->where('tahun_ajaran_id', $lockedTerm->id)
                ->where('semester', $lockedTerm->semester)
                ->whereIn('id', $pesantrenAssignmentIds)
                ->delete();
            $emptyScheduleRunIds = ScheduleRun::query()
                ->forAcademicTerm(
                    (int) $lockedTerm->academic_year_id,
                    (string) $lockedTerm->semester,
                )
                ->whereIn('id', $affectedScheduleRunIds)
                ->whereDoesntHave('entries')
                ->pluck('id');
            ScheduleRun::query()
                ->forAcademicTerm(
                    (int) $lockedTerm->academic_year_id,
                    (string) $lockedTerm->semester,
                )
                ->whereIn('id', $emptyScheduleRunIds)
                ->delete();

            return [
                'deleted_count' => $deletedGeneralCount + $deletedPesantrenCount,
                'deleted_schedule_count' => $deletedScheduleCount,
                'deleted_attendance_count' => $deletedAttendanceCount,
                'deleted_timetable_lesson_count' => $deletedTimetableLessonCount,
                'deleted_schedule_entry_count' => $deletedScheduleEntryCount,
            ];
        });
        $deletedCount = $deletionSummary['deleted_count'];
        $relatedDeletionDetails = array_filter([
            $deletionSummary['deleted_schedule_count'] > 0
                ? "{$deletionSummary['deleted_schedule_count']} jadwal"
                : null,
            $deletionSummary['deleted_attendance_count'] > 0
                ? "{$deletionSummary['deleted_attendance_count']} catatan presensi"
                : null,
            $deletionSummary['deleted_timetable_lesson_count'] > 0
                ? "{$deletionSummary['deleted_timetable_lesson_count']} kartu jadwal"
                : null,
            $deletionSummary['deleted_schedule_entry_count'] > 0
                ? "{$deletionSummary['deleted_schedule_entry_count']} entri jadwal"
                : null,
        ]);
        $successMessage = "{$deletedCount} penugasan berhasil dihapus.";

        if ($relatedDeletionDetails !== []) {
            $successMessage .= ' Data terkait ikut dihapus: '.implode(', ', $relatedDeletionDetails).'.';
        }

        return $this->redirectToTerm($term)
            ->with('deleted_count', $deletedCount)
            ->with('success', $successMessage);
    }

    public function copySemester(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun_ajaran_ganjil_id' => [
                'required',
                'integer',
                Rule::exists('tahun_ajarans', 'id')->where('semester', 'ganjil'),
            ],
            'tahun_ajaran_genap_id' => [
                'required',
                'integer',
                'different:tahun_ajaran_ganjil_id',
                Rule::exists('tahun_ajarans', 'id')->where('semester', 'genap'),
            ],
        ], [
            'tahun_ajaran_genap_id.different' => 'Pilih tahun ajaran Semester Genap yang berbeda.',
        ]);
        $result = DB::transaction(function () use ($validated): array {
            $source = TahunAjaran::query()
                ->whereKey($validated['tahun_ajaran_ganjil_id'])
                ->where('semester', 'ganjil')
                ->lockForUpdate()
                ->firstOrFail();
            $target = TahunAjaran::query()
                ->whereKey($validated['tahun_ajaran_genap_id'])
                ->where('semester', 'genap')
                ->lockForUpdate()
                ->firstOrFail();

            if ($source->nama_tahun !== $target->nama_tahun) {
                throw ValidationException::withMessages([
                    'tahun_ajaran_genap_id' => 'Semester Ganjil dan Genap harus berasal dari tahun ajaran yang sama.',
                ]);
            }

            $sourceClasses = $source->kelas()
                ->with('tugasMengajars')
                ->get(['id', 'nama_kelas'])
                ->groupBy('nama_kelas');
            $targetClasses = Kelas::query()
                ->whereIn('tahun_ajaran_id', $target->kelasTahunAjaranIds())
                ->get(['id', 'nama_kelas'])
                ->groupBy('nama_kelas');
            $legacyTargetClasses = $target->kelas()
                ->get(['id', 'nama_kelas'])
                ->groupBy('nama_kelas');
            $copied = 0;
            $skipped = 0;

            foreach ($sourceClasses as $className => $classes) {
                if ($classes->count() !== 1 || $targetClasses->get($className)?->count() !== 1) {
                    $skipped += $classes->sum(fn (Kelas $kelas): int => $kelas->tugasMengajars->count());

                    continue;
                }

                $targetClass = $targetClasses->get($className)->first();
                $existingClassIds = $legacyTargetClasses->get($className, collect())
                    ->pluck('id')
                    ->push($targetClass->id)
                    ->unique()
                    ->all();

                foreach ($classes->first()->tugasMengajars as $assignment) {
                    $alreadyExists = TugasMengajar::query()
                        ->where('tahun_ajaran_id', $target->id)
                        ->where('semester', 'genap')
                        ->where('guru_id', $assignment->guru_id)
                        ->whereIn('kelas_id', $existingClassIds)
                        ->where('mapel_id', $assignment->mapel_id)
                        ->exists();

                    if ($alreadyExists) {
                        $skipped++;

                        continue;
                    }

                    TugasMengajar::create([
                        'tahun_ajaran_id' => $target->id,
                        'semester' => 'genap',
                        'status' => 'published',
                        'guru_id' => $assignment->guru_id,
                        'kelas_id' => $targetClass->id,
                        'mapel_id' => $assignment->mapel_id,
                        'jp_per_minggu' => $assignment->jp_per_minggu,
                    ]);
                    $copied++;
                }
            }

            $sourcePesantrenAssignments = PenugasanGuruPesantren::query()
                ->where('tahun_ajaran_id', $source->id)
                ->where('semester', 'ganjil')
                ->get();

            foreach ($sourcePesantrenAssignments as $assignment) {
                $sourceClass = Kelas::query()->find($assignment->kelas_id);
                $targetClass = $sourceClass
                    ? $targetClasses->get($sourceClass->nama_kelas)?->first()
                    : null;

                if (! $targetClass) {
                    $skipped++;

                    continue;
                }

                $alreadyExists = PenugasanGuruPesantren::query()
                    ->where('tahun_ajaran_id', $target->id)
                    ->where('semester', 'genap')
                    ->where('user_id', $assignment->user_id)
                    ->where('kelas_id', $targetClass->id)
                    ->where('mapel_pesantren_id', $assignment->mapel_pesantren_id)
                    ->exists();

                if ($alreadyExists) {
                    $skipped++;

                    continue;
                }

                PenugasanGuruPesantren::create([
                    'tahun_ajaran_id' => $target->id,
                    'semester' => 'genap',
                    'user_id' => $assignment->user_id,
                    'kelas_id' => $targetClass->id,
                    'mapel_pesantren_id' => $assignment->mapel_pesantren_id,
                    'jp_per_minggu' => $assignment->jp_per_minggu,
                ]);
                $copied++;
            }

            return ['copied' => $copied, 'skipped' => $skipped, 'target' => $target];
        });

        return $this->redirectToTerm($result['target'])->with(
            'success',
            "Penugasan Semester Ganjil disalin: {$result['copied']} dibuat, {$result['skipped']} dilewati tanpa menimpa data Semester Genap.",
        );
    }

    /**
     * @return array{guru_id: int, kelas_id: int, mapel_id: int, jp_per_minggu: int}
     */
    private function validatedTugasMengajar(
        Request $request,
        TahunAjaran $tahunAjaran,
        ?TugasMengajar $tugasMengajar = null,
    ): array {
        $uniqueMapelRule = Rule::unique('tugas_mengajars', 'mapel_id')
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('semester', $tahunAjaran->semester)
            ->where('guru_id', $request->integer('guru_id'))
            ->where('kelas_id', $request->integer('kelas_id'));

        if ($tugasMengajar) {
            $uniqueMapelRule->ignore($tugasMengajar);
        }

        $validated = $request->validate([
            'guru_id' => ['required', 'integer', Rule::exists('gurus', 'id')],
            'kelas_id' => [
                'required',
                'integer',
                Rule::exists('kelas', 'id')->where(fn ($query) => $query
                    ->whereIn('tahun_ajaran_id', $tahunAjaran->kelasTahunAjaranIds())),
            ],
            'mapel_id' => ['required', 'integer', Rule::exists('mata_pelajarans', 'id'), $uniqueMapelRule],
            'jp_per_minggu' => ['required', 'integer', 'min:1', 'max:255'],
        ], [
            'kelas_id.exists' => 'Pilih kelas pada tahun ajaran aktif.',
            'mapel_id.exists' => 'Mata pelajaran yang dipilih tidak ditemukan.',
            'mapel_id.unique' => 'Kombinasi guru, kelas, dan mata pelajaran tersebut sudah terdaftar.',
            'jp_per_minggu.required' => 'Target JP per minggu wajib diisi.',
            'jp_per_minggu.integer' => 'Target JP harus berupa bilangan bulat.',
            'jp_per_minggu.min' => 'Target JP minimal satu.',
            'jp_per_minggu.max' => 'Target JP maksimal 255.',
        ]);

        $mapel = MataPelajaran::query()->findOrFail((int) $validated['mapel_id']);

        if (
            $this->isPesantrenMapel($mapel)
            && (! $tugasMengajar || (int) $tugasMengajar->mapel_id !== (int) $mapel->id)
        ) {
            throw ValidationException::withMessages([
                'mapel_id' => 'Mapel kepesantrenan tidak dikelola sebagai penugasan umum.',
            ]);
        }

        return [
            'guru_id' => (int) $validated['guru_id'],
            'kelas_id' => (int) $validated['kelas_id'],
            'mapel_id' => (int) $validated['mapel_id'],
            'jp_per_minggu' => (int) $validated['jp_per_minggu'],
        ];
    }

    /**
     * @return array{teacher_id: int, label: string, jp: int, sort_order: int}
     */
    private function validatedNonScheduled(
        Request $request,
        TahunAjaran $tahunAjaran,
        ?TimetableNonScheduledAssignment $assignment = null,
    ): array {
        $uniqueLabelRule = Rule::unique('timetable_non_scheduled_assignments', 'label')
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->where('semester', $tahunAjaran->semester)
            ->where('teacher_id', $request->integer('teacher_id'));

        if ($assignment) {
            $uniqueLabelRule->ignore($assignment);
        }

        $validated = $request->validate([
            'teacher_id' => ['required', 'integer', Rule::exists('gurus', 'id')],
            'label' => ['required', 'string', 'max:255', $uniqueLabelRule],
            'jp' => ['required', 'integer', 'min:1', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], [
            'label.unique' => 'Guru tersebut sudah memiliki tugas dengan label yang sama.',
            'jp.required' => 'JP ekuivalensi wajib diisi.',
            'jp.integer' => 'JP ekuivalensi harus berupa bilangan bulat.',
            'jp.min' => 'JP ekuivalensi minimal satu.',
            'jp.max' => 'JP ekuivalensi maksimal 255.',
        ]);

        return [
            'teacher_id' => (int) $validated['teacher_id'],
            'label' => trim((string) $validated['label']),
            'jp' => (int) $validated['jp'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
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
            'admin.tugas-mengajar.index',
            $tahunAjaran->is_aktif
                ? []
                : [
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'semester' => $tahunAjaran->semester,
                ],
        );
    }

    private function isPesantrenMapel(MataPelajaran $mapel): bool
    {
        return $mapel->kelompok_mapel === 'kepesantrenan'
            || MataPelajaranMatcher::pesantrenSubject(
                (string) $mapel->nama_mapel,
                (string) $mapel->kode_mapel,
            ) !== null;
    }
}
