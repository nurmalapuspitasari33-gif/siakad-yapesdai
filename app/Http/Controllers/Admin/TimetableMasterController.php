<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableLesson;
use App\Models\TimetablePeriod;
use App\Models\TimetableRoomGroup;
use App\Services\Timetable\TimetablePeriodNormalizer;
use App\Support\TimetableLessonSynchronizer;
use App\Support\TimetablePeriodSchedule;
use App\Support\TimetableTermGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TimetableMasterController extends Controller
{
    private const DAYS = [
        'senin' => 'Senin',
        'selasa' => 'Selasa',
        'rabu' => 'Rabu',
        'kamis' => 'Kamis',
        'jumat' => 'Jumat',
        'sabtu' => 'Sabtu',
        'minggu' => 'Minggu',
    ];

    private const PERIOD_TYPES = [
        'lesson' => 'Pelajaran',
        'break' => 'Istirahat',
        'prayer' => 'Ibadah',
        'ceremony' => 'Upacara',
    ];

    public function __construct(private TimetableTermGuard $termGuard) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ScheduleRun::class);

        $filters = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
            'tab' => ['nullable', Rule::in(['periods', 'room-groups', 'lessons'])],
        ]);
        $term = $this->resolveTerm($filters);
        $termScope = $term
            ? [
                'academic_year_id' => (int) $term->academic_year_id,
                'semester' => $term->semester,
            ]
            : null;
        $periodsByDay = $term
            ? TimetablePeriod::query()
                ->forAcademicTerm($termScope['academic_year_id'], $termScope['semester'])
                ->orderBy('day_of_week')
                ->orderBy('slot_order')
                ->get()
                ->groupBy('day_of_week')
                ->map(fn ($periods) => $periods->map(fn (TimetablePeriod $period): array => [
                    'id' => $period->id,
                    'day_of_week' => $period->day_of_week,
                    'slot_order' => $period->slot_order,
                    'period_number' => $period->period_number,
                    'period_type' => $period->period_type,
                    'label' => $period->label,
                    'start_time' => substr((string) $period->start_time, 0, 5),
                    'end_time' => substr((string) $period->end_time, 0, 5),
                    'is_active' => $period->is_active,
                ])->values())
            : collect();
        $periodCount = $periodsByDay->sum(fn ($periods): int => $periods->count());
        $roomGroups = TimetableRoomGroup::query()
            ->orderBy('name')
            ->get()
            ->map(fn (TimetableRoomGroup $roomGroup): array => [
                'id' => $roomGroup->id,
                'name' => $roomGroup->name,
                'room_type' => $roomGroup->room_type,
                'room_names' => $roomGroup->room_names ?? [],
                'description' => $roomGroup->description,
                'is_active' => $roomGroup->is_active,
            ]);
        $lessons = $term
            ? TimetableLesson::query()
                ->forAcademicTerm($termScope['academic_year_id'], $termScope['semester'])
                ->with([
                    'kelas:id,nama_kelas',
                    'guru:id,nama_lengkap',
                    'mataPelajaran:id,nama_mapel',
                    'mapelPesantren:id,nama_mapel',
                    'requiredRoomGroup:id,name',
                    'tugasMengajar:id,jp_per_minggu',
                    'penugasanGuruPesantren:id,jp_per_minggu',
                ])
                ->orderBy('kelas_id')
                ->orderBy('guru_id')
                ->orderBy('id')
                ->get()
                ->map(fn (TimetableLesson $lesson): array => $this->lessonData($lesson))
            : collect();
        $terms = TahunAjaran::query()
            ->orderByDesc('nama_tahun')
            ->orderBy('semester')
            ->get(['id', 'academic_year_id', 'nama_tahun', 'semester', 'is_aktif'])
            ->map(fn (TahunAjaran $option): array => [
                'id' => $option->id,
                'academic_year_id' => $option->academic_year_id,
                'nama_tahun' => $option->nama_tahun,
                'semester' => $option->semester,
                'is_aktif' => $option->is_aktif,
            ]);

        return Inertia::render('Admin/Timetable/Masters/Index', [
            'days' => self::DAYS,
            'periodTypes' => self::PERIOD_TYPES,
            'periodsByDay' => $periodsByDay,
            'periodCount' => $periodCount,
            'roomGroups' => $roomGroups,
            'lessons' => $lessons,
            'terms' => $terms,
            'term' => $term ? [
                'id' => $term->id,
                'academic_year_id' => $term->academic_year_id,
                'nama_tahun' => $term->nama_tahun,
                'semester' => $term->semester,
                'is_aktif' => $term->is_aktif,
            ] : null,
            'isLocked' => $term ? $this->termGuard->isLocked($term) : false,
            'activeTab' => $filters['tab'] ?? 'periods',
            'permissions' => [
                'manageRules' => $request->user()->can('manageRules', ScheduleRun::class),
                'manageCards' => $request->user()->can('manageCards', ScheduleRun::class),
            ],
        ]);
    }

    public function initializeStandardPeriods(
        Request $request,
        TimetablePeriodNormalizer $normalizer,
    ): RedirectResponse {
        Gate::authorize('manageRules', ScheduleRun::class);
        $term = $this->termFromRequest($request);
        $normalizer->initializeEmptyTerm($term);

        return $this->redirectToTerm($term, 'periods')
            ->with('success', 'Pola standar berhasil diisi: 61 slot (48 JP KBM dan 13 non-KBM).');
    }

    public function storePeriod(Request $request): RedirectResponse
    {
        Gate::authorize('manageRules', ScheduleRun::class);
        $term = $this->termFromRequest($request);
        $data = $this->validatedPeriod($request);
        $this->ensureUniquePeriodOrder($term, $data['day_of_week'], (int) $data['slot_order']);
        $this->ensurePeriodDoesNotOverlap($term, $data['day_of_week'], $data['start_time'], $data['end_time']);

        TimetablePeriod::query()->create([
            ...$this->periodAttributes($data),
            'academic_year_id' => $term->academic_year_id,
            'semester' => $term->semester,
        ]);

        return $this->redirectToTerm($term, 'periods')
            ->with('success', 'Slot bel berhasil ditambahkan.');
    }

    public function updatePeriod(Request $request, TimetablePeriod $timetablePeriod): RedirectResponse
    {
        Gate::authorize('manageRules', ScheduleRun::class);
        $term = $this->termFromRequest($request);
        $this->ensurePeriodBelongsToTerm($timetablePeriod, $term);
        $this->ensurePeriodIsNotPublished($timetablePeriod);
        $data = $this->validatedPeriod($request);
        $this->ensurePeriodCanBeChangedForConstraints($timetablePeriod, $data);
        $this->ensureUniquePeriodOrder(
            $term,
            $data['day_of_week'],
            (int) $data['slot_order'],
            $timetablePeriod->id,
        );
        $this->ensurePeriodDoesNotOverlap(
            $term,
            $data['day_of_week'],
            $data['start_time'],
            $data['end_time'],
            $timetablePeriod->id,
        );

        $timetablePeriod->update($this->periodAttributes($data));

        return $this->redirectToTerm($term, 'periods')
            ->with('success', 'Slot bel berhasil diperbarui.');
    }

    public function destroyPeriod(Request $request, TimetablePeriod $timetablePeriod): RedirectResponse
    {
        Gate::authorize('manageRules', ScheduleRun::class);
        $term = $this->termFromRequest($request);
        $this->ensurePeriodBelongsToTerm($timetablePeriod, $term);

        if ($timetablePeriod->scheduleEntries()->exists()) {
            throw ValidationException::withMessages([
                'period' => 'Slot bel yang sudah dipakai pada hasil jadwal tidak dapat dihapus.',
            ]);
        }

        if ($timetablePeriod->constraints()->exists()) {
            throw ValidationException::withMessages([
                'period' => 'Slot yang memiliki aturan ketersediaan tidak dapat dihapus. Reset matriks terkait terlebih dahulu.',
            ]);
        }

        $timetablePeriod->delete();

        return $this->redirectToTerm($term, 'periods')
            ->with('success', 'Slot bel berhasil dihapus.');
    }

    public function storeRoomGroup(Request $request): RedirectResponse
    {
        Gate::authorize('manageRules', ScheduleRun::class);
        $term = $this->termFromRequest($request);
        $data = $this->validatedRoomGroup($request);
        $this->ensureUniqueRoomGroupName($data['name']);

        TimetableRoomGroup::query()->create($data);

        return $this->redirectToTerm($term, 'room-groups')
            ->with('success', 'Grup ruang berhasil ditambahkan.');
    }

    public function updateRoomGroup(Request $request, TimetableRoomGroup $timetableRoomGroup): RedirectResponse
    {
        Gate::authorize('manageRules', ScheduleRun::class);
        $term = $this->termFromRequest($request);
        $data = $this->validatedRoomGroup($request);
        $this->ensureUniqueRoomGroupName($data['name'], $timetableRoomGroup->id);
        $timetableRoomGroup->update($data);

        return $this->redirectToTerm($term, 'room-groups')
            ->with('success', 'Grup ruang berhasil diperbarui.');
    }

    public function destroyRoomGroup(Request $request, TimetableRoomGroup $timetableRoomGroup): RedirectResponse
    {
        Gate::authorize('manageRules', ScheduleRun::class);
        $term = $this->termFromRequest($request);

        if (
            $timetableRoomGroup->timetableLessons()->exists()
            || $timetableRoomGroup->scheduleEntries()->exists()
        ) {
            throw ValidationException::withMessages([
                'room_group' => 'Grup ruang yang sudah menjadi kebutuhan kartu atau hasil jadwal tidak dapat dihapus.',
            ]);
        }

        $timetableRoomGroup->delete();

        return $this->redirectToTerm($term, 'room-groups')
            ->with('success', 'Grup ruang berhasil dihapus.');
    }

    public function syncLessons(
        Request $request,
        TimetableLessonSynchronizer $synchronizer,
    ): RedirectResponse {
        Gate::authorize('manageCards', ScheduleRun::class);
        $term = $this->termFromRequest($request);
        $result = $synchronizer->synchronize($term);

        return $this->redirectToTerm($term, 'lessons')
            ->with(
                'success',
                "{$result['created']} kartu dibuat dan {$result['updated']} kartu disinkronkan.",
            );
    }

    public function updateLesson(Request $request, TimetableLesson $timetableLesson): RedirectResponse
    {
        Gate::authorize('manageCards', ScheduleRun::class);
        $term = $this->termFromRequest($request);
        $this->ensureLessonBelongsToTerm($timetableLesson, $term);
        $totalJp = (int) $timetableLesson->jp_per_week;
        $data = $request->validate([
            'min_block' => ['required', 'integer', 'min:1', 'max:'.$totalJp],
            'max_block' => ['required', 'integer', 'min:1', 'max:'.$totalJp],
            'split_pattern' => [
                'required',
                'string',
                'max:1024',
                'regex:/\A[1-9]\d*(?:\+[1-9]\d*)*\z/',
            ],
            'required_room_group_id' => [
                'nullable',
                'integer',
                Rule::exists('timetable_room_groups', 'id')->where('is_active', true),
            ],
            'joint_group_key' => ['nullable', 'string', 'max:64'],
            'joint_group_type' => ['nullable', Rule::in(['joint_class', 'team_teaching'])],
        ]);
        $minBlock = (int) $data['min_block'];
        $maxBlock = (int) $data['max_block'];
        $splitPattern = array_map('intval', explode('+', $data['split_pattern']));

        if ($minBlock > $maxBlock) {
            throw ValidationException::withMessages([
                'max_block' => 'Blok maksimum harus sama dengan atau lebih besar dari blok minimum.',
            ]);
        }

        if (
            array_sum($splitPattern) !== $totalJp
            || collect($splitPattern)->contains(fn (int $block): bool => $block < $minBlock || $block > $maxBlock)
        ) {
            throw ValidationException::withMessages([
                'split_pattern' => "Pola blok harus berjumlah {$totalJp} JP dan setiap blok berada dalam rentang minimum-maksimum.",
            ]);
        }

        if (
            (($data['joint_group_key'] ?? null) === null)
            !== (($data['joint_group_type'] ?? null) === null)
        ) {
            throw ValidationException::withMessages([
                'joint_group_key' => 'Jenis dan kode grup gabungan harus diisi bersama.',
            ]);
        }

        $hasPublishedEntries = $timetableLesson->scheduleEntries()
            ->whereHas('scheduleRun', fn ($query) => $query->where(
                fn ($runQuery) => $runQuery
                    ->where('status', 'published')
                    ->orWhereNotNull('locked_at'),
            ))
            ->exists();

        if ($hasPublishedEntries) {
            throw ValidationException::withMessages([
                'timetable_lesson' => 'Kartu yang telah masuk jadwal terbit atau terkunci tidak dapat diubah.',
            ]);
        }

        $timetableLesson->update([
            'min_block' => $minBlock,
            'max_block' => $maxBlock,
            'split_pattern' => $splitPattern,
            'required_room_group_id' => $data['required_room_group_id'] ?? null,
            'joint_group_key' => $data['joint_group_key'] ?? null,
            'joint_group_type' => $data['joint_group_type'] ?? null,
        ]);

        return $this->redirectToTerm($term, 'lessons')
            ->with('success', 'Pengaturan kartu pelajaran berhasil diperbarui.');
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function resolveTerm(array $filters): ?TahunAjaran
    {
        if (! isset($filters['tahun_ajaran_id'])) {
            $term = TahunAjaran::query()->where('is_aktif', true)->first();

            if ($term && isset($filters['semester']) && $filters['semester'] !== $term->semester) {
                throw ValidationException::withMessages([
                    'semester' => 'Semester tidak sesuai dengan tahun ajaran aktif.',
                ]);
            }

            return $term;
        }

        $term = TahunAjaran::query()->findOrFail($filters['tahun_ajaran_id']);

        if (isset($filters['semester']) && $filters['semester'] !== $term->semester) {
            throw ValidationException::withMessages([
                'semester' => 'Semester tidak sesuai dengan tahun ajaran yang dipilih.',
            ]);
        }

        return $term;
    }

    private function termFromRequest(Request $request): TahunAjaran
    {
        $filters = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
        ]);
        $term = TahunAjaran::query()->findOrFail($filters['tahun_ajaran_id']);

        if ($filters['semester'] !== $term->semester) {
            throw ValidationException::withMessages([
                'semester' => 'Semester tidak sesuai dengan tahun ajaran yang dipilih.',
            ]);
        }

        return $term;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedPeriod(Request $request): array
    {
        $data = $request->validate([
            'day_of_week' => ['required', Rule::in(array_keys(self::DAYS))],
            'slot_order' => ['required', 'integer', 'min:1', 'max:100'],
            'period_number' => ['nullable', 'integer', 'min:1', 'max:30'],
            'period_type' => ['required', Rule::in(array_keys(self::PERIOD_TYPES))],
            'label' => ['nullable', 'string', 'max:255'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($data['period_type'] === 'lesson' && empty($data['period_number'])) {
            throw ValidationException::withMessages([
                'period_number' => 'Nomor jam wajib diisi untuk slot pelajaran.',
            ]);
        }

        if ($data['period_type'] === 'lesson') {
            $durationMinutes = TimetablePeriodSchedule::durationMinutes(
                $data['start_time'],
                $data['end_time'],
            );
            $maximumMinutes = TimetablePeriodSchedule::singlePeriodMinutes(
                $data['day_of_week'],
                $data['start_time'],
            );
            $allowedDurations = [$maximumMinutes];
            if ($data['day_of_week'] === 'jumat' && $data['start_time'] === '10:00') {
                $allowedDurations[] = 40;
            }

            if (
                ! in_array($durationMinutes, $allowedDurations, true)
                || TimetablePeriodSchedule::overlapsNonKbm(
                    $data['day_of_week'],
                    $data['start_time'],
                    $data['end_time'],
                )
            ) {
                throw ValidationException::withMessages([
                    'end_time' => 'Slot pelajaran hanya boleh memuat satu JP dan tidak boleh melewati waktu non-KBM.',
                ]);
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function periodAttributes(array $data): array
    {
        return [
            'day_of_week' => $data['day_of_week'],
            'slot_order' => (int) $data['slot_order'],
            'period_number' => $data['period_type'] === 'lesson'
                ? TimetablePeriodSchedule::periodNumber(
                    $data['start_time'],
                    (int) $data['period_number'],
                )
                : null,
            'slot_type' => $data['period_type'] === 'lesson' ? 'lesson' : 'break',
            'period_type' => $data['period_type'],
            'label' => trim((string) ($data['label'] ?? '')) ?: null,
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'is_active' => (bool) $data['is_active'],
        ];
    }

    private function ensureUniquePeriodOrder(
        TahunAjaran $term,
        string $day,
        int $slotOrder,
        ?int $ignoreId = null,
    ): void {
        $duplicateExists = TimetablePeriod::query()
            ->forAcademicTerm((int) $term->academic_year_id, $term->semester)
            ->where('day_of_week', $day)
            ->where('slot_order', $slotOrder)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'slot_order' => 'Urutan slot tersebut sudah digunakan pada hari ini.',
            ]);
        }
    }

    private function ensurePeriodDoesNotOverlap(
        TahunAjaran $term,
        string $day,
        string $startTime,
        string $endTime,
        ?int $ignoreId = null,
    ): void {
        $overlapExists = TimetablePeriod::query()
            ->forAcademicTerm((int) $term->academic_year_id, $term->semester)
            ->where('day_of_week', $day)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($overlapExists) {
            throw ValidationException::withMessages([
                'start_time' => 'Rentang waktu slot bertabrakan dengan slot lain pada hari tersebut.',
            ]);
        }
    }

    private function ensurePeriodIsNotPublished(TimetablePeriod $period): void
    {
        $hasPublishedEntries = $period->scheduleEntries()
            ->whereHas('scheduleRun', fn ($query) => $query->where(
                fn ($runQuery) => $runQuery
                    ->where('status', 'published')
                    ->orWhereNotNull('locked_at'),
            ))
            ->exists();

        if ($hasPublishedEntries) {
            throw ValidationException::withMessages([
                'period' => 'Slot yang digunakan pada jadwal terbit atau terkunci tidak dapat diubah.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensurePeriodCanBeChangedForConstraints(TimetablePeriod $period, array $data): void
    {
        if (
            ($data['period_type'] !== 'lesson' || ! $data['is_active'])
            && $period->constraints()->exists()
        ) {
            throw ValidationException::withMessages([
                'period_type' => 'Slot yang memiliki aturan ketersediaan tidak dapat dinonaktifkan atau diubah menjadi non-pelajaran. Reset matriks terkait terlebih dahulu.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedRoomGroup(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'room_type' => ['required', Rule::in(['theory', 'lab', 'workshop', 'other'])],
            'room_names' => ['required', 'array', 'min:1', 'max:50'],
            'room_names.*' => ['required', 'string', 'max:100', 'distinct'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
        ]);
    }

    private function ensureUniqueRoomGroupName(string $name, ?int $ignoreId = null): void
    {
        $duplicateExists = TimetableRoomGroup::query()
            ->where('name', $name)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'name' => 'Nama grup ruang sudah digunakan.',
            ]);
        }
    }

    private function ensurePeriodBelongsToTerm(TimetablePeriod $period, TahunAjaran $term): void
    {
        abort_unless(
            (int) $period->academic_year_id === (int) $term->academic_year_id
                && $period->semester === $term->semester,
            404,
        );
    }

    private function ensureLessonBelongsToTerm(TimetableLesson $lesson, TahunAjaran $term): void
    {
        abort_unless(
            (int) $lesson->academic_year_id === (int) $term->academic_year_id
                && $lesson->semester === $term->semester,
            404,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function lessonData(TimetableLesson $lesson): array
    {
        $expectedJp = $lesson->tugasMengajar?->jp_per_minggu
            ?? $lesson->penugasanGuruPesantren?->jp_per_minggu;
        $currentJp = (int) $lesson->jp_per_week;

        return [
            'id' => $lesson->id,
            'kelas' => $lesson->kelas?->nama_kelas,
            'guru' => $lesson->guru?->nama_lengkap,
            'mata_pelajaran' => $lesson->mataPelajaran?->nama_mapel
                ?? $lesson->mapelPesantren?->nama_mapel,
            'total_jp' => $currentJp,
            'expected_jp' => $expectedJp === null ? null : (int) $expectedJp,
            'validation_status' => $expectedJp === null
                ? ($lesson->source_jadwal_id === null ? 'unlinked' : 'legacy')
                : ((int) $expectedJp === $currentJp ? 'valid' : 'mismatch'),
            'min_block' => (int) $lesson->min_block,
            'max_block' => (int) $lesson->max_block,
            'split_pattern' => $lesson->split_pattern ?? [],
            'required_room_group_id' => $lesson->required_room_group_id,
            'joint_group_key' => $lesson->joint_group_key,
            'joint_group_type' => $lesson->joint_group_type,
            'required_room_group' => $lesson->requiredRoomGroup?->name,
        ];
    }

    private function redirectToTerm(TahunAjaran $term, string $tab): RedirectResponse
    {
        return redirect()->route('admin.timetable.master.index', [
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'tab' => $tab,
        ]);
    }
}
