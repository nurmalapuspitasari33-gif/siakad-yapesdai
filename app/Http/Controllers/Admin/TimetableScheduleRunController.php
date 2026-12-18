<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableLesson;
use App\Models\TimetablePeriod;
use App\Services\Timetable\AscSchedulerService;
use App\Support\TimetableTermGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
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

        return response()->json([
            'term' => [
                'tahun_ajaran_id' => $term->id,
                'academic_year_id' => $term->academic_year_id,
                'nama_tahun' => $term->nama_tahun,
                'semester' => $term->semester,
                'is_locked' => $this->termGuard->isLocked($term),
            ],
            'can_manage' => Gate::allows('generate', ScheduleRun::class),
            'runs' => $runs,
        ]);
    }

    public function generate(Request $request, AscSchedulerService $scheduler): JsonResponse
    {
        Gate::authorize('generate', ScheduleRun::class);

        $data = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'max_seconds' => ['nullable', 'integer', 'min:1', 'max:8'],
            'max_iterations' => ['nullable', 'integer', 'min:1', 'max:5000'],
        ]);
        $term = $this->termFromData($data);
        $run = $scheduler->generate(
            $term,
            (int) $request->user()->id,
            (int) ($data['max_seconds'] ?? 3),
            (int) ($data['max_iterations'] ?? 1000),
        );

        return response()->json([
            'run' => $this->runData($run),
        ], 201);
    }

    public function show(ScheduleRun $scheduleRun): JsonResponse
    {
        Gate::authorize('view', $scheduleRun);

        $termScope = [
            'academic_year_id' => (int) $scheduleRun->academic_year_id,
            'semester' => (string) $scheduleRun->semester,
        ];
        $scheduleRun->load([
            'entries.timetableLesson.kelas:id,nama_kelas',
            'entries.timetableLesson.guru:id,nama_lengkap',
            'entries.timetableLesson.mataPelajaran:id,nama_mapel',
            'entries.timetableLesson.mapelPesantren:id,nama_mapel',
            'entries.timetablePeriod:id,day_of_week,period_number,slot_order,start_time,end_time',
            'entries.roomGroup:id,name',
        ]);
        $lessons = TimetableLesson::query()
            ->forAcademicTerm($termScope['academic_year_id'], $termScope['semester'])
            ->with([
                'kelas:id,nama_kelas',
                'guru:id,nama_lengkap',
                'mataPelajaran:id,nama_mapel',
                'mapelPesantren:id,nama_mapel',
                'requiredRoomGroup:id,name,room_names,is_active',
            ])
            ->orderBy('kelas_id')
            ->orderBy('guru_id')
            ->orderBy('id')
            ->get();
        $periodOptions = TimetablePeriod::query()
            ->forAcademicTerm($termScope['academic_year_id'], $termScope['semester'])
            ->where('is_active', true)
            ->where('slot_type', 'lesson')
            ->where('period_type', 'lesson')
            ->orderByRaw("CASE day_of_week WHEN 'senin' THEN 1 WHEN 'selasa' THEN 2 WHEN 'rabu' THEN 3 WHEN 'kamis' THEN 4 WHEN 'jumat' THEN 5 WHEN 'sabtu' THEN 6 ELSE 7 END")
            ->orderBy('slot_order')
            ->get(['id', 'day_of_week', 'period_number', 'slot_order', 'start_time', 'end_time'])
            ->map(fn (TimetablePeriod $period): array => [
                'id' => $period->id,
                'day_of_week' => $period->day_of_week,
                'period_number' => $period->period_number ?? $period->slot_order,
                'slot_order' => $period->slot_order,
                'start_time' => substr((string) $period->start_time, 0, 5),
                'end_time' => substr((string) $period->end_time, 0, 5),
            ]);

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
                        'kelas' => $entry->timetableLesson?->kelas?->nama_kelas,
                        'guru' => $entry->timetableLesson?->guru?->nama_lengkap,
                        'mata_pelajaran' => $entry->timetableLesson?->mataPelajaran?->nama_mapel
                            ?? $entry->timetableLesson?->mapelPesantren?->nama_mapel,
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
                'kelas' => $lesson->kelas?->nama_kelas,
                'guru' => $lesson->guru?->nama_lengkap,
                'mata_pelajaran' => $lesson->mataPelajaran?->nama_mapel
                    ?? $lesson->mapelPesantren?->nama_mapel,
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

            return $scheduler->moveDraftBlock(
                $run,
                $lesson,
                (int) $data['segment_number'],
                $period,
                $data['room_name_snapshot'] ?? null,
            );
        });

        return response()->json([
            'run' => $this->runData($updatedRun),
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
        ];
    }
}
