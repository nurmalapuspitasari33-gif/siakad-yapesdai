<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\PenugasanGuruPesantren;
use App\Models\ScheduleEntry;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableConstraint;
use App\Models\TimetableLesson;
use App\Models\TimetablePeriod;
use App\Models\TimetableRoomGroup;
use App\Models\TugasMengajar;
use App\Services\Timetable\AscSchedulerService;
use App\Support\JadwalPrintData;
use App\Support\JadwalTimeCalculator;
use App\Support\TimetableTermGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class TimetableScheduleRunController extends Controller
{
    public function __construct(private TimetableTermGuard $termGuard) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ScheduleRun::class);

        $data = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
        ]);
        $term = $this->termFromData($data);
        $runs = ScheduleRun::query()
            ->forAcademicTerm((int) $term->academic_year_id, (string) $term->semester)
            ->where('status', 'draft')
            ->withCount('entries')
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->get()
            ->map(fn (ScheduleRun $run): array => $this->runData($run));
        $publishedRun = ScheduleRun::query()
            ->forAcademicTerm((int) $term->academic_year_id, (string) $term->semester)
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->first();

        return response()->json([
            'term' => [
                'tahun_ajaran_id' => $term->id,
                'academic_year_id' => $term->academic_year_id,
                'nama_tahun' => $term->nama_tahun,
                'semester' => $term->semester,
                'is_locked' => $this->termGuard->isLocked($term),
            ],
            'can_manage' => Gate::allows('generate', ScheduleRun::class),
            'can_unpublish' => $request->user()->isTimetableAdmin(),
            'published_run' => $publishedRun ? $this->runData($publishedRun) : null,
            'runs' => $runs,
        ]);
    }

    public function generate(Request $request, AscSchedulerService $scheduler): JsonResponse
    {
        Gate::authorize('generate', ScheduleRun::class);

        $data = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'max_seconds' => ['nullable', 'integer', 'min:1', 'max:20'],
            'max_iterations' => ['nullable', 'integer', 'min:1', 'max:30000'],
        ]);
        $term = $this->termFromData($data);
        $run = $scheduler->generate(
            $term,
            (int) $request->user()->id,
            (int) ($data['max_seconds'] ?? 20),
            (int) ($data['max_iterations'] ?? 12000),
        );

        return response()->json([
            'run' => $this->runData($run),
        ], 201);
    }

    public function solverSnapshot(Request $request, AscSchedulerService $scheduler): JsonResponse
    {
        Gate::authorize('generate', ScheduleRun::class);

        $data = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
        ]);

        return response()->json([
            'snapshot' => $scheduler->solverSnapshot($this->termFromData($data)),
        ]);
    }

    public function storeSolverResult(Request $request, AscSchedulerService $scheduler): JsonResponse
    {
        Gate::authorize('generate', ScheduleRun::class);

        $data = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'placements' => ['required', 'array'],
            'placements.*.unit_id' => ['required', 'string', 'max:255'],
            'placements.*.block_index' => ['required', 'integer', 'min:0', 'max:255'],
            'placements.*.start_period_id' => ['required', 'integer', 'min:1'],
            'placements.*.room_name' => ['nullable', 'string', 'max:255'],
            'solver' => ['required', 'array'],
            'solver.status' => ['required', Rule::in(['OPTIMAL', 'FEASIBLE'])],
            'solver.wall_time_seconds' => ['required', 'numeric', 'min:0', 'max:600'],
            'solver.max_seconds' => ['nullable', 'numeric', 'min:0.1', 'max:600'],
            'solver.objective_value' => ['required', 'numeric', 'min:0', 'max:2147483647'],
            'solver.penalties' => ['sometimes', 'array'],
            'solver.penalties.same_lesson_card_day' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'solver.penalties.class_subject_daily_jp' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'solver.penalties.class_teacher_daily_jp' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'solver.penalties.distribution_balance' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'solver.penalties.avoid_slots' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'solver.penalties.cross_breaks' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
        ]);
        $run = $scheduler->createSolverDraft(
            $this->termFromData($data),
            (int) $request->user()->id,
            $data['placements'],
            $data['solver'],
        );

        return response()->json([
            'run' => $this->runData($run),
        ], 201);
    }

    public function show(
        ScheduleRun $scheduleRun,
        AscSchedulerService $scheduler,
    ): JsonResponse {
        Gate::authorize('view', $scheduleRun);

        $term = TahunAjaran::query()
            ->where('academic_year_id', $scheduleRun->academic_year_id)
            ->where('semester', $scheduleRun->semester)
            ->firstOrFail();
        $termScope = [
            'academic_year_id' => (int) $scheduleRun->academic_year_id,
            'semester' => (string) $scheduleRun->semester,
        ];
        $scheduleRun->load([
            'entries.timetableLesson.kelas:id,nama_kelas',
            'entries.timetableLesson.guru:id,nama_lengkap,kode_guru',
            'entries.timetableLesson.mataPelajaran:id,kode_mapel,nama_mapel',
            'entries.timetableLesson.mapelPesantren:id,kode_mapel,nama_mapel',
            'entries.timetablePeriod:id,day_of_week,period_number,slot_order,start_time,end_time',
            'entries.roomGroup:id,name',
        ]);
        $lessons = TimetableLesson::query()
            ->forAcademicTerm($termScope['academic_year_id'], $termScope['semester'])
            ->with([
                'kelas:id,nama_kelas',
                'guru:id,nama_lengkap,kode_guru',
                'mataPelajaran:id,kode_mapel,nama_mapel',
                'mapelPesantren:id,kode_mapel,nama_mapel',
                'requiredRoomGroup:id,name,room_names,is_active',
            ])
            ->orderBy('kelas_id')
            ->orderBy('guru_id')
            ->orderBy('id')
            ->get();
        $periodOptions = TimetablePeriod::query()
            ->forAcademicTerm($termScope['academic_year_id'], $termScope['semester'])
            ->orderByRaw("CASE day_of_week WHEN 'senin' THEN 1 WHEN 'selasa' THEN 2 WHEN 'rabu' THEN 3 WHEN 'kamis' THEN 4 WHEN 'jumat' THEN 5 WHEN 'sabtu' THEN 6 ELSE 7 END")
            ->orderBy('slot_order')
            ->get(['id', 'day_of_week', 'period_number', 'slot_order', 'start_time', 'end_time', 'slot_type', 'period_type', 'is_active'])
            ->map(fn (TimetablePeriod $period): array => [
                'id' => $period->id,
                'day_of_week' => $period->day_of_week,
                'period_number' => $period->period_number ?? $period->slot_order,
                'slot_order' => $period->slot_order,
                'start_time' => substr((string) $period->start_time, 0, 5),
                'end_time' => substr((string) $period->end_time, 0, 5),
                'slot_type' => $period->slot_type,
                'period_type' => $period->period_type,
                'is_active' => $period->is_active,
            ]);
        $constraints = TimetableConstraint::query()
            ->where($termScope)
            ->get(['entity_type', 'entity_id', 'timetable_period_id', 'constraint_type'])
            ->map(fn (TimetableConstraint $constraint): array => [
                'entity_type' => $constraint->entity_type,
                'entity_id' => (int) $constraint->entity_id,
                'timetable_period_id' => (int) $constraint->timetable_period_id,
                'constraint_type' => $constraint->constraint_type,
            ])
            ->values();
        $classLoadSummary = $this->classLoadSummary($term, $scheduleRun);

        return response()->json([
            'run' => [
                ...$this->runData($scheduleRun),
                'entries' => $scheduleRun->entries
                    ->sortBy([
                        ['timetable_period_id', 'asc'],
                        ['timetable_lesson_id', 'asc'],
                        ['segment_number', 'asc'],
                    ])
                    ->values()
                    ->map(fn ($entry): array => [
                        'id' => $entry->id,
                        'timetable_lesson_id' => $entry->timetable_lesson_id,
                        'timetable_period_id' => $entry->timetable_period_id,
                        'segment_number' => $entry->segment_number,
                        'teacher_id' => $entry->timetableLesson?->guru_id,
                        'class_id' => $entry->timetableLesson?->kelas_id,
                        'joint_group_key' => $entry->timetableLesson?->joint_group_key,
                        'joint_group_type' => $entry->timetableLesson?->joint_group_type,
                        'kelas' => $entry->timetableLesson?->kelas?->nama_kelas,
                        'guru' => $entry->timetableLesson?->guru?->nama_lengkap,
                        'kode_guru' => $entry->timetableLesson?->guru?->kode_guru,
                        'mata_pelajaran' => $entry->timetableLesson?->mataPelajaran?->nama_mapel
                            ?? $entry->timetableLesson?->mapelPesantren?->nama_mapel,
                        'kode_mapel' => $entry->timetableLesson?->mataPelajaran?->kode_mapel
                            ?? $entry->timetableLesson?->mapelPesantren?->kode_mapel,
                        'hari' => $entry->timetablePeriod?->day_of_week,
                        'period_number' => $entry->timetablePeriod?->period_number
                            ?? $entry->timetablePeriod?->slot_order,
                        'jam_mulai' => $entry->timetablePeriod?->start_time,
                        'jam_selesai' => $entry->timetablePeriod?->end_time,
                        'duration_jp' => $entry->duration_jp,
                        'room_group_id' => $entry->room_group_id,
                        'room_group' => $entry->roomGroup?->name,
                        'room_name' => $entry->room_name_snapshot,
                        'is_locked' => $entry->is_locked,
                    ]),
            ],
            'cards' => $lessons->map(fn (TimetableLesson $lesson): array => [
                'timetable_lesson_id' => $lesson->id,
                'teacher_id' => $lesson->guru_id,
                'class_id' => $lesson->kelas_id,
                'kelas' => $lesson->kelas?->nama_kelas,
                'guru' => $lesson->guru?->nama_lengkap,
                'kode_guru' => $lesson->guru?->kode_guru,
                'mata_pelajaran' => $lesson->mataPelajaran?->nama_mapel
                    ?? $lesson->mapelPesantren?->nama_mapel,
                'kode_mapel' => $lesson->mataPelajaran?->kode_mapel
                    ?? $lesson->mapelPesantren?->kode_mapel,
                'jp_per_week' => $lesson->jp_per_week,
                'required_room_group_id' => $lesson->required_room_group_id,
                'required_room_group' => $lesson->requiredRoomGroup?->name,
                'room_names' => $lesson->requiredRoomGroup?->is_active
                    ? array_values($lesson->requiredRoomGroup->room_names ?? [])
                    : [],
                'joint_group_key' => $lesson->joint_group_key,
                'joint_group_type' => $lesson->joint_group_type,
            ]),
            'period_options' => $periodOptions,
            'constraints' => $constraints,
            'class_load_summary' => $classLoadSummary,
            'master_data' => [
                'teachers' => $lessons
                    ->unique('guru_id')
                    ->map(fn (TimetableLesson $lesson): array => [
                        'id' => (int) $lesson->guru_id,
                        'name' => $lesson->guru?->nama_lengkap ?? 'Guru',
                        'code' => $lesson->guru?->kode_guru,
                        'jp' => (int) $lessons
                            ->where('guru_id', $lesson->guru_id)
                            ->sum('jp_per_week'),
                    ])
                    ->values(),
                'classes' => collect($classLoadSummary['classes'])->map(fn (array $class): array => [
                    'id' => $class['class_id'],
                    'name' => $class['class_name'],
                    'code' => $class['class_name'],
                    'jp' => $class['assigned_jp'],
                ])->values(),
                'subjects' => $lessons
                    ->map(fn (TimetableLesson $lesson): array => [
                        'id' => $lesson->mapel_id ?? $lesson->mapel_pesantren_id,
                        'name' => $lesson->mataPelajaran?->nama_mapel
                            ?? $lesson->mapelPesantren?->nama_mapel
                            ?? 'Mata pelajaran',
                        'code' => $lesson->mataPelajaran?->kode_mapel
                            ?? $lesson->mapelPesantren?->kode_mapel,
                        'jp' => (int) $lesson->jp_per_week,
                    ])
                    ->unique('id')
                    ->values(),
                'rooms' => TimetableRoomGroup::query()
                    ->orderBy('name')
                    ->get(['id', 'name', 'room_type', 'is_active', 'room_names'])
                    ->map(fn ($room): array => [
                        'id' => (int) $room->id,
                        'name' => $room->name,
                        'code' => strtoupper(substr($room->name, 0, 3)),
                        'jp' => 0,
                        'active' => (bool) $room->is_active,
                        'room_names' => $room->room_names ?? [],
                    ]),
            ],
            'verification' => $scheduler->verifyDraft($scheduleRun),
        ]);
    }

    public function preview(ScheduleRun $scheduleRun): InertiaResponse
    {
        Gate::authorize('view', $scheduleRun);

        $term = TahunAjaran::query()
            ->where('academic_year_id', $scheduleRun->academic_year_id)
            ->where('semester', $scheduleRun->semester)
            ->firstOrFail();
        $printData = JadwalPrintData::make($term);

        $scheduleRun->load([
            'entries.timetableLesson.kelas:id,nama_kelas,tingkat,wali_kelas_id',
            'entries.timetableLesson.kelas.waliKelas:id,nama_lengkap',
            'entries.timetableLesson.guru:id,nama_lengkap,kode_guru',
            'entries.timetableLesson.mataPelajaran:id,kode_mapel,nama_mapel',
            'entries.timetableLesson.mapelPesantren:id,kode_mapel,nama_mapel',
            'entries.timetablePeriod:id,day_of_week,period_number,slot_order,start_time,end_time',
            'entries.roomGroup:id,name',
        ]);
        $periodsByDay = TimetablePeriod::query()
            ->forAcademicTerm((int) $term->academic_year_id, (string) $term->semester)
            ->where('is_active', true)
            ->where('slot_type', 'lesson')
            ->where('period_type', 'lesson')
            ->orderBy('slot_order')
            ->get(['id', 'day_of_week', 'slot_order', 'period_number', 'start_time', 'end_time'])
            ->groupBy('day_of_week')
            ->map(fn ($periods) => $periods->values());
        $teacherCodes = collect($printData['guruGroups'])
            ->mapWithKeys(fn (array $group): array => [(string) $group['id'] => $group['kode_guru']]);
        $entries = $scheduleRun->entries
            ->filter(fn (ScheduleEntry $entry): bool => $entry->timetablePeriod !== null)
            ->map(function (ScheduleEntry $entry) use ($periodsByDay, $teacherCodes): array {
                $lesson = $entry->timetableLesson;
                $period = $entry->timetablePeriod;
                $dayPeriods = $periodsByDay->get($period->day_of_week, collect());
                $periodIndex = $dayPeriods->search(
                    fn (TimetablePeriod $dayPeriod): bool => $dayPeriod->is($period),
                );
                $endPeriod = is_int($periodIndex)
                    ? $dayPeriods->get($periodIndex + (int) $entry->duration_jp - 1)
                    : null;
                $teacher = $lesson?->guru;
                $subject = $lesson?->mataPelajaran ?? $lesson?->mapelPesantren;

                return [
                    'id' => $entry->id,
                    'kelas_id' => $lesson?->kelas_id,
                    'kelas' => $lesson?->kelas?->nama_kelas,
                    'guru' => [
                        'id' => $lesson?->guru_id,
                        'nama_lengkap' => $teacher?->nama_lengkap,
                        'kode_guru' => $teacherCodes->get((string) $teacher?->id) ?? $teacher?->kode_guru,
                    ],
                    'mataPelajaran' => [
                        'kode_mapel' => $subject?->kode_mapel,
                        'nama_mapel' => $subject?->nama_mapel,
                    ],
                    'hari' => $period->day_of_week,
                    'jam_mulai' => substr((string) $period->start_time, 0, 5),
                    'jam_selesai' => substr((string) ($endPeriod?->end_time ?? $period->end_time), 0, 5),
                    'jam_ke_mulai' => $period->period_number ?? $period->slot_order,
                    'jumlah_jp' => max(1, (int) $entry->duration_jp),
                    'ruang' => $entry->room_name_snapshot ?: $entry->roomGroup?->name,
                ];
            })
            ->sortBy(fn (array $entry): string => sprintf(
                '%s-%02d-%010d',
                $entry['hari'],
                $entry['jam_ke_mulai'],
                $entry['id'],
            ))
            ->values();
        $entryClassIds = $scheduleRun->entries
            ->map(fn (ScheduleEntry $entry): ?int => $entry->timetableLesson?->kelas?->id)
            ->filter()
            ->unique()
            ->values();
        $existingClassIds = collect($printData['kelas'])->pluck('id');
        $draftClasses = $scheduleRun->entries
            ->map(fn (ScheduleEntry $entry) => $entry->timetableLesson?->kelas)
            ->filter()
            ->unique('id')
            ->reject(fn ($kelas): bool => $existingClassIds->contains($kelas->id))
            ->map(fn ($kelas): array => [
                'id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'tingkat' => $kelas->tingkat,
                'wali_kelas' => $kelas->waliKelas?->nama_lengkap,
            ]);
        $printData['kelas'] = collect($printData['kelas'])
            ->concat($draftClasses)
            ->values()
            ->all();

        foreach ($entryClassIds as $classId) {
            $printData['totalJpPerKelas'][$classId] ??= 0;
        }

        $printData['jadwals'] = $entries->all();
        $unplacedCards = $scheduleRun->diagnostics['unplaced_cards'] ?? [];

        return Inertia::render('Admin/Jadwal/Print', [
            ...$printData,
            'preview' => true,
            'draftInfo' => [
                'version' => $scheduleRun->version,
                'status' => $scheduleRun->status,
                'placed_blocks' => $entries->count(),
                'unplaced_cards' => count($unplacedCards),
            ],
        ]);
    }

    public function publishDraft(
        Request $request,
        ScheduleRun $scheduleRun,
        AscSchedulerService $scheduler,
    ): JsonResponse {
        Gate::authorize('publish', $scheduleRun);

        $publishedRun = DB::transaction(function () use ($request, $scheduleRun, $scheduler): ScheduleRun {
            $term = TahunAjaran::query()
                ->where('academic_year_id', $scheduleRun->academic_year_id)
                ->where('semester', $scheduleRun->semester)
                ->lockForUpdate()
                ->firstOrFail();
            $this->termGuard->lockForMutation($term);
            $run = ScheduleRun::query()
                ->whereKey($scheduleRun->id)
                ->lockForUpdate()
                ->firstOrFail();
            Gate::authorize('publish', $run);
            $scheduler->validateDraftForPublish($run);

            $entries = $run->entries()
                ->with(['timetableLesson', 'timetablePeriod'])
                ->orderBy('timetable_lesson_id')
                ->orderBy('segment_number')
                ->lockForUpdate()
                ->get();
            $periodsByDay = TimetablePeriod::query()
                ->forAcademicTerm((int) $term->academic_year_id, (string) $term->semester)
                ->where('is_active', true)
                ->where('slot_type', 'lesson')
                ->where('period_type', 'lesson')
                ->orderBy('slot_order')
                ->get()
                ->groupBy('day_of_week');

            Jadwal::query()
                ->forAcademicTerm((int) $term->academic_year_id, (string) $term->semester)
                ->where('tahun_ajaran_id', $term->id)
                ->delete();

            foreach ($entries as $entry) {
                $lesson = $entry->timetableLesson;
                $startPeriod = $entry->timetablePeriod;
                $dayPeriods = $periodsByDay->get($startPeriod->day_of_week, collect())->values();
                $startIndex = $dayPeriods->search(
                    fn (TimetablePeriod $period): bool => (int) $period->id === (int) $startPeriod->id,
                );
                $endPeriod = $startIndex === false
                    ? null
                    : $dayPeriods->get($startIndex + (int) $entry->duration_jp - 1);

                if ($endPeriod === null) {
                    throw new \LogicException('Published schedule block has no matching end period.');
                }

                Jadwal::query()->create([
                    'academic_year_id' => $term->academic_year_id,
                    'tahun_ajaran_id' => $term->id,
                    'semester' => $term->semester,
                    'tugas_mengajar_id' => $lesson->tugas_mengajar_id,
                    'penugasan_guru_pesantren_id' => $lesson->penugasan_guru_pesantren_id,
                    'kelas_id' => $lesson->kelas_id,
                    'mapel_id' => $lesson->mapel_id,
                    'mapel_pesantren_id' => $lesson->mapel_pesantren_id,
                    'guru_id' => $lesson->guru_id,
                    'jumlah_jp' => $entry->duration_jp,
                    'ruang' => $entry->room_name_snapshot,
                    'hari' => $startPeriod->day_of_week,
                    'jam_mulai' => $startPeriod->start_time,
                    'jam_selesai' => JadwalTimeCalculator::calculateEndTime(
                        substr((string) $startPeriod->start_time, 0, 5),
                        (int) $entry->duration_jp,
                    ),
                    'status' => 'published',
                ]);
            }

            $run->update([
                'status' => 'published',
                'published_by' => $request->user()->id,
                'published_at' => now(),
                'locked_by' => $request->user()->id,
                'locked_at' => now(),
            ]);

            return $run->loadCount('entries');
        });

        return response()->json([
            'run' => $this->runData($publishedRun),
            'message' => 'Draft berhasil diterbitkan sebagai jadwal resmi. Mutasi semester kini terkunci.',
        ]);
    }

    public function unpublish(ScheduleRun $scheduleRun): JsonResponse
    {
        Gate::authorize('unlock', $scheduleRun);

        $draftRun = DB::transaction(function () use ($scheduleRun): ScheduleRun {
            $term = TahunAjaran::query()
                ->where('academic_year_id', $scheduleRun->academic_year_id)
                ->where('semester', $scheduleRun->semester)
                ->lockForUpdate()
                ->firstOrFail();
            $run = ScheduleRun::query()
                ->whereKey($scheduleRun->id)
                ->lockForUpdate()
                ->firstOrFail();
            Gate::authorize('unlock', $run);

            Jadwal::query()
                ->forAcademicTerm((int) $term->academic_year_id, (string) $term->semester)
                ->where('tahun_ajaran_id', $term->id)
                ->update(['status' => 'draft']);

            $run->update([
                'status' => 'draft',
                'locked_by' => null,
                'locked_at' => null,
            ]);

            return $run->loadCount('entries');
        });

        return response()->json([
            'run' => $this->runData($draftRun),
            'message' => 'Jadwal dibuka kembali untuk revisi. Jadwal resmi semester ini berubah menjadi draft.',
        ]);
    }

    public function regenerateDraft(
        Request $request,
        ScheduleRun $scheduleRun,
        AscSchedulerService $scheduler,
    ): JsonResponse {
        Gate::authorize('updateDraft', $scheduleRun);
        $data = $request->validate([
            'max_seconds' => ['nullable', 'integer', 'min:1', 'max:20'],
            'max_iterations' => ['nullable', 'integer', 'min:1', 'max:30000'],
        ]);
        $term = TahunAjaran::query()
            ->where('academic_year_id', $scheduleRun->academic_year_id)
            ->where('semester', $scheduleRun->semester)
            ->firstOrFail();
        $run = $scheduler->generate(
            $term,
            (int) $request->user()->id,
            (int) ($data['max_seconds'] ?? 20),
            (int) ($data['max_iterations'] ?? 12000),
            $scheduleRun,
        );

        return response()->json([
            'run' => $this->runData($run),
            'message' => 'Draft baru berhasil dibuat dengan mempertahankan kartu terkunci.',
        ], 201);
    }

    public function autoPlaceUnplaced(
        ScheduleRun $scheduleRun,
        AscSchedulerService $scheduler,
    ): JsonResponse {
        Gate::authorize('updateDraft', $scheduleRun);
        $term = TahunAjaran::query()
            ->where('academic_year_id', $scheduleRun->academic_year_id)
            ->where('semester', $scheduleRun->semester)
            ->firstOrFail();
        $this->termGuard->lockForMutation($term);

        $run = DB::transaction(fn (): ScheduleRun => ScheduleRun::query()
            ->whereKey($scheduleRun->id)
            ->lockForUpdate()
            ->firstOrFail());

        $result = DB::transaction(fn (): array => $scheduler->autoPlaceUnplaced($run, 20));

        return response()->json([
            ...$result,
            'run' => $this->runData($run->fresh()),
        ]);
    }

    public function updateCardLock(
        Request $request,
        ScheduleRun $scheduleRun,
        TimetableLesson $timetableLesson,
        AscSchedulerService $scheduler,
    ): JsonResponse {
        Gate::authorize('updateDraft', $scheduleRun);
        $data = $request->validate([
            'is_locked' => ['required', 'boolean'],
        ]);

        $updatedRun = DB::transaction(function () use (
            $data,
            $scheduleRun,
            $timetableLesson,
            $scheduler,
        ): ScheduleRun {
            $term = TahunAjaran::query()
                ->where('academic_year_id', $scheduleRun->academic_year_id)
                ->where('semester', $scheduleRun->semester)
                ->lockForUpdate()
                ->firstOrFail();
            $this->termGuard->lockForMutation($term);
            $run = ScheduleRun::query()
                ->whereKey($scheduleRun->id)
                ->lockForUpdate()
                ->firstOrFail();
            Gate::authorize('updateDraft', $run);
            $lesson = TimetableLesson::query()
                ->forAcademicTerm((int) $term->academic_year_id, (string) $term->semester)
                ->whereKey($timetableLesson->id)
                ->lockForUpdate()
                ->firstOrFail();

            return $scheduler->setDraftCardLock($run, $lesson, (bool) $data['is_locked']);
        });

        return response()->json([
            'run' => $this->runData($updatedRun),
            'message' => $data['is_locked']
                ? 'Seluruh blok kartu berhasil dikunci.'
                : 'Seluruh blok kartu berhasil dilepas dari kunci.',
        ]);
    }

    public function moveBlock(
        Request $request,
        ScheduleRun $scheduleRun,
        AscSchedulerService $scheduler,
    ): JsonResponse {
        Gate::authorize('updateDraft', $scheduleRun);

        $data = $request->validate([
            'timetable_lesson_id' => [
                'required',
                'integer',
                Rule::exists('timetable_lessons', 'id')->where(fn ($query) => $query
                    ->where('academic_year_id', $scheduleRun->academic_year_id)
                    ->where('semester', $scheduleRun->semester)),
            ],
            'segment_number' => ['required', 'integer', 'min:1', 'max:255'],
            'timetable_period_id' => [
                'required',
                'integer',
                Rule::exists('timetable_periods', 'id')->where(fn ($query) => $query
                    ->where('academic_year_id', $scheduleRun->academic_year_id)
                    ->where('semester', $scheduleRun->semester)),
            ],
            'room_name_snapshot' => ['nullable', 'string', 'max:255'],
            'swap_timetable_lesson_id' => [
                'nullable',
                'required_with:swap_segment_number',
                'integer',
                Rule::exists('timetable_lessons', 'id')->where(fn ($query) => $query
                    ->where('academic_year_id', $scheduleRun->academic_year_id)
                    ->where('semester', $scheduleRun->semester)),
            ],
            'swap_segment_number' => ['nullable', 'required_with:swap_timetable_lesson_id', 'integer', 'min:1', 'max:255'],
        ]);

        $updatedRun = DB::transaction(function () use ($data, $scheduleRun, $scheduler): ScheduleRun {
            $term = TahunAjaran::query()
                ->where('academic_year_id', $scheduleRun->academic_year_id)
                ->where('semester', $scheduleRun->semester)
                ->lockForUpdate()
                ->firstOrFail();
            $this->termGuard->lockForMutation($term);
            $run = ScheduleRun::query()
                ->whereKey($scheduleRun->id)
                ->lockForUpdate()
                ->firstOrFail();
            Gate::authorize('updateDraft', $run);
            $lesson = TimetableLesson::query()
                ->whereKey($data['timetable_lesson_id'])
                ->where('academic_year_id', $term->academic_year_id)
                ->where('semester', $term->semester)
                ->lockForUpdate()
                ->firstOrFail();
            $period = TimetablePeriod::query()
                ->whereKey($data['timetable_period_id'])
                ->where('academic_year_id', $term->academic_year_id)
                ->where('semester', $term->semester)
                ->lockForUpdate()
                ->firstOrFail();

            if (isset($data['swap_timetable_lesson_id'], $data['swap_segment_number'])) {
                $swapLesson = TimetableLesson::query()
                    ->whereKey($data['swap_timetable_lesson_id'])
                    ->where('academic_year_id', $term->academic_year_id)
                    ->where('semester', $term->semester)
                    ->lockForUpdate()
                    ->firstOrFail();

                return $scheduler->swapDraftBlocks(
                    $run,
                    $lesson,
                    (int) $data['segment_number'],
                    $period,
                    $swapLesson,
                    (int) $data['swap_segment_number'],
                );
            }

            return $scheduler->moveDraftBlock(
                $run,
                $lesson,
                (int) $data['segment_number'],
                $period,
                $data['room_name_snapshot'] ?? null,
            );
        });

        $requestedLessonIds = array_values(array_filter([
            (int) $data['timetable_lesson_id'],
            isset($data['swap_timetable_lesson_id']) ? (int) $data['swap_timetable_lesson_id'] : null,
        ]));
        $touchedLessons = TimetableLesson::query()
            ->whereIn('id', $requestedLessonIds)
            ->get(['id', 'joint_group_key']);
        $jointGroupKeys = $touchedLessons->pluck('joint_group_key')->filter()->unique()->values();
        $touchedLessonIds = TimetableLesson::query()
            ->forAcademicTerm((int) $updatedRun->academic_year_id, (string) $updatedRun->semester)
            ->where(function ($query) use ($requestedLessonIds, $jointGroupKeys): void {
                $query->whereIn('id', $requestedLessonIds);

                if ($jointGroupKeys->isNotEmpty()) {
                    $query->orWhereIn('joint_group_key', $jointGroupKeys);
                }
            })
            ->pluck('id');
        $blocks = $updatedRun->entries()
            ->whereIn('timetable_lesson_id', $touchedLessonIds)
            ->with([
                'timetableLesson.kelas:id,nama_kelas',
                'timetableLesson.guru:id,nama_lengkap,kode_guru',
                'timetableLesson.mataPelajaran:id,kode_mapel,nama_mapel',
                'timetableLesson.mapelPesantren:id,kode_mapel,nama_mapel',
                'timetablePeriod:id,day_of_week,period_number,slot_order,start_time,end_time',
                'roomGroup:id,name',
            ])
            ->get()
            ->map(fn (ScheduleEntry $entry): array => $this->draftBlockData($entry));
        $diagnostics = $updatedRun->diagnostics ?? [];

        return response()->json([
            'run' => [
                'id' => $updatedRun->id,
                'entries_count' => $updatedRun->entries_count ?? $updatedRun->entries()->count(),
                'diagnostics' => [
                    'summary' => $diagnostics['summary'] ?? [],
                    'schedule_metrics_stale' => true,
                ],
            ],
            'blocks' => $blocks,
            'message' => 'Penempatan draft berhasil diperbarui.',
        ]);
    }

    public function cloneDraft(Request $request, ScheduleRun $scheduleRun): JsonResponse
    {
        Gate::authorize('cloneDraft', $scheduleRun);

        $clonedRun = DB::transaction(function () use ($request, $scheduleRun): ScheduleRun {
            $term = TahunAjaran::query()
                ->where('academic_year_id', $scheduleRun->academic_year_id)
                ->where('semester', $scheduleRun->semester)
                ->lockForUpdate()
                ->firstOrFail();
            $this->termGuard->lockForMutation($term);
            $sourceRun = ScheduleRun::query()
                ->whereKey($scheduleRun->id)
                ->lockForUpdate()
                ->firstOrFail();
            Gate::authorize('cloneDraft', $sourceRun);
            $version = ((int) ScheduleRun::query()
                ->forAcademicTerm((int) $term->academic_year_id, (string) $term->semester)
                ->lockForUpdate()
                ->max('version')) + 1;
            $diagnostics = $sourceRun->diagnostics ?? [];
            $diagnostics['cloned_from_run_id'] = $sourceRun->id;
            $clonedRun = ScheduleRun::query()->create([
                'academic_year_id' => $term->academic_year_id,
                'semester' => $term->semester,
                'version' => $version,
                'status' => 'draft',
                'score' => $sourceRun->score,
                'diagnostics' => $diagnostics,
                'created_by' => $request->user()->id,
            ]);

            foreach ($sourceRun->entries()->get() as $entry) {
                $clonedRun->entries()->create([
                    'academic_year_id' => $entry->academic_year_id,
                    'semester' => $entry->semester,
                    'timetable_lesson_id' => $entry->timetable_lesson_id,
                    'timetable_period_id' => $entry->timetable_period_id,
                    'room_group_id' => $entry->room_group_id,
                    'legacy_jadwal_id' => null,
                    'segment_number' => $entry->segment_number,
                    'duration_jp' => $entry->duration_jp,
                    'room_name_snapshot' => $entry->room_name_snapshot,
                    'is_locked' => false,
                ]);
            }

            return $clonedRun->loadCount('entries');
        });

        return response()->json([
            'run' => $this->runData($clonedRun),
        ], 201);
    }

    public function destroy(ScheduleRun $scheduleRun): Response
    {
        Gate::authorize('deleteDraft', $scheduleRun);

        DB::transaction(function () use ($scheduleRun): void {
            $term = TahunAjaran::query()
                ->where('academic_year_id', $scheduleRun->academic_year_id)
                ->where('semester', $scheduleRun->semester)
                ->lockForUpdate()
                ->firstOrFail();
            $this->termGuard->lockForMutation($term);
            $run = ScheduleRun::query()
                ->whereKey($scheduleRun->id)
                ->lockForUpdate()
                ->firstOrFail();
            Gate::authorize('deleteDraft', $run);
            $run->delete();
        });

        return response()->noContent();
    }

    /**
     * @param  array{tahun_ajaran_id: int|string, semester: string}  $data
     */
    private function termFromData(array $data): TahunAjaran
    {
        return TahunAjaran::query()
            ->whereKey($data['tahun_ajaran_id'])
            ->where('semester', $data['semester'])
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function runData(ScheduleRun $run): array
    {
        return [
            'id' => $run->id,
            'academic_year_id' => $run->academic_year_id,
            'semester' => $run->semester,
            'version' => $run->version,
            'status' => $run->status,
            'score' => $run->score,
            'diagnostics' => $run->diagnostics,
            'entries_count' => $run->entries_count ?? $run->entries()->count(),
            'created_at' => $run->created_at?->toISOString(),
            'published_at' => $run->published_at?->toISOString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function draftBlockData(ScheduleEntry $entry): array
    {
        return [
            'id' => $entry->id,
            'timetable_lesson_id' => $entry->timetable_lesson_id,
            'timetable_period_id' => $entry->timetable_period_id,
            'segment_number' => $entry->segment_number,
            'teacher_id' => $entry->timetableLesson?->guru_id,
            'class_id' => $entry->timetableLesson?->kelas_id,
            'joint_group_key' => $entry->timetableLesson?->joint_group_key,
            'joint_group_type' => $entry->timetableLesson?->joint_group_type,
            'kelas' => $entry->timetableLesson?->kelas?->nama_kelas,
            'guru' => $entry->timetableLesson?->guru?->nama_lengkap,
            'kode_guru' => $entry->timetableLesson?->guru?->kode_guru,
            'mata_pelajaran' => $entry->timetableLesson?->mataPelajaran?->nama_mapel
                ?? $entry->timetableLesson?->mapelPesantren?->nama_mapel,
            'kode_mapel' => $entry->timetableLesson?->mataPelajaran?->kode_mapel
                ?? $entry->timetableLesson?->mapelPesantren?->kode_mapel,
            'hari' => $entry->timetablePeriod?->day_of_week,
            'period_number' => $entry->timetablePeriod?->period_number
                ?? $entry->timetablePeriod?->slot_order,
            'jam_mulai' => $entry->timetablePeriod?->start_time,
            'jam_selesai' => $entry->timetablePeriod?->end_time,
            'duration_jp' => $entry->duration_jp,
            'room_group_id' => $entry->room_group_id,
            'room_group' => $entry->roomGroup?->name,
            'room_name' => $entry->room_name_snapshot,
            'is_locked' => $entry->is_locked,
        ];
    }

    /**
     * @return array{available_slots_per_week: int, scheduled_run_id: int, classes: array<int, array<string, int|string>>}
     */
    private function classLoadSummary(TahunAjaran $term, ScheduleRun $run): array
    {
        $scope = [
            'academic_year_id' => (int) $term->academic_year_id,
            'semester' => (string) $term->semester,
        ];
        $assignedJpByClass = [];
        $assignmentTotals = [
            TugasMengajar::query()
                ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
                ->where('tahun_ajaran_id', $term->id)
                ->select('kelas_id')
                ->selectRaw('SUM(jp_per_minggu) as total_jp')
                ->groupBy('kelas_id')
                ->get(),
            PenugasanGuruPesantren::query()
                ->where('tahun_ajaran_id', $term->id)
                ->where('semester', $term->semester)
                ->select('kelas_id')
                ->selectRaw('SUM(jp_per_minggu) as total_jp')
                ->groupBy('kelas_id')
                ->get(),
        ];

        foreach ($assignmentTotals as $classTotals) {
            foreach ($classTotals as $classTotal) {
                $classId = (int) $classTotal->kelas_id;
                $assignedJpByClass[$classId] = ($assignedJpByClass[$classId] ?? 0)
                    + (int) $classTotal->total_jp;
            }
        }

        $scheduledJpByClass = ScheduleEntry::query()
            ->join('timetable_lessons', 'schedule_entries.timetable_lesson_id', '=', 'timetable_lessons.id')
            ->where('schedule_entries.schedule_run_id', $run->id)
            ->select('timetable_lessons.kelas_id')
            ->selectRaw('SUM(schedule_entries.duration_jp) as total_jp')
            ->groupBy('timetable_lessons.kelas_id')
            ->pluck('total_jp', 'timetable_lessons.kelas_id');
        $availableSlots = TimetablePeriod::query()
            ->forAcademicTerm($scope['academic_year_id'], $scope['semester'])
            ->where('is_active', true)
            ->where('slot_type', 'lesson')
            ->where('period_type', 'lesson')
            ->count();
        $classes = Kelas::query()
            ->whereIn('tahun_ajaran_id', $term->kelasTahunAjaranIds())
            ->orderBy('nama_kelas')
            ->get(['id', 'nama_kelas'])
            ->map(function (Kelas $class) use (
                $assignedJpByClass,
                $scheduledJpByClass,
                $availableSlots,
            ): array {
                $assignedJp = (int) ($assignedJpByClass[$class->id] ?? 0);
                $difference = $assignedJp - $availableSlots;

                return [
                    'class_id' => (int) $class->id,
                    'class_name' => $class->nama_kelas,
                    'assigned_jp' => $assignedJp,
                    'scheduled_jp' => (int) ($scheduledJpByClass[$class->id] ?? 0),
                    'available_slots' => $availableSlots,
                    'difference' => $difference,
                    'status' => $difference > 0
                        ? 'kelebihan'
                        : ($difference < 0 ? 'kurang' : 'pas'),
                ];
            })
            ->values()
            ->all();

        return [
            'available_slots_per_week' => $availableSlots,
            'scheduled_run_id' => (int) $run->id,
            'classes' => $classes,
        ];
    }
}
