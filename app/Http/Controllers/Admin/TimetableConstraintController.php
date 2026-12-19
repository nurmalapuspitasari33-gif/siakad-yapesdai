<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableConstraint;
use App\Models\TimetableLesson;
use App\Models\TimetablePeriod;
use App\Models\TimetableRoomGroup;
use App\Models\TimetableRuleSetting;
use App\Support\JadwalTimeCalculator;
use App\Support\TimetableTermGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TimetableConstraintController extends Controller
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

    private const ENTITY_TYPES = [
        'teacher' => 'Guru',
        'class' => 'Kelas',
        'room' => 'Grup ruang',
    ];

    public function __construct(private TimetableTermGuard $termGuard) {}

    public function index(Request $request): Response
    {
        Gate::authorize('manageAvailability', ScheduleRun::class);

        $filters = $request->validate([
            'tahun_ajaran_id' => ['nullable', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['nullable', Rule::in(['ganjil', 'genap'])],
            'entity_type' => ['nullable', Rule::in(array_keys(self::ENTITY_TYPES))],
            'entity_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $term = $this->resolveTerm($filters);
        $entityType = $filters['entity_type'] ?? 'teacher';
        $entities = $this->entitiesFor($entityType, $term);
        $selectedEntityId = isset($filters['entity_id'])
            ? (int) $filters['entity_id']
            : ($entities->first()['id'] ?? null);

        if ($selectedEntityId !== null && $term !== null) {
            $this->resolveEntity($entityType, $selectedEntityId, $term);
        }

        $termScope = $term
            ? ['academic_year_id' => (int) $term->academic_year_id, 'semester' => $term->semester]
            : null;
        $periods = $termScope
            ? TimetablePeriod::query()
                ->forAcademicTerm($termScope['academic_year_id'], $termScope['semester'])
                ->where('period_type', 'lesson')
                ->where('is_active', true)
                ->get([
                    'id',
                    'day_of_week',
                    'slot_order',
                    'period_number',
                    'start_time',
                    'end_time',
                ])
                ->sortBy(fn (TimetablePeriod $period): int => (
                    array_search($period->day_of_week, array_keys(self::DAYS), true) * 100
                ) + (int) $period->slot_order)
                ->values()
                ->map(fn (TimetablePeriod $period): array => [
                    'id' => $period->id,
                    'day_of_week' => $period->day_of_week,
                    'slot_order' => $period->slot_order,
                    'period_number' => $period->period_number ?? $period->slot_order,
                    'start_time' => substr((string) $period->start_time, 0, 5),
                    'end_time' => JadwalTimeCalculator::calculateEndTime(
                        substr((string) $period->start_time, 0, 5),
                        1,
                    ),
                ])
            : collect();
        $constraints = $termScope && $selectedEntityId !== null
            ? TimetableConstraint::query()
                ->where($termScope)
                ->where('entity_type', $entityType)
                ->where('entity_id', $selectedEntityId)
                ->whereHas('timetablePeriod', fn ($query) => $query
                    ->where('period_type', 'lesson')
                    ->where('is_active', true))
                ->get(['timetable_period_id', 'constraint_type'])
                ->mapWithKeys(fn (TimetableConstraint $constraint): array => [
                    $constraint->timetable_period_id => $constraint->constraint_type,
                ])
                ->all()
            : [];
        $ruleSettings = $termScope
            ? TimetableRuleSetting::query()
                ->forAcademicTerm($termScope['academic_year_id'], $termScope['semester'])
                ->first()
            : null;
        $assignedTeacherIds = $termScope
            ? TimetableLesson::query()
                ->forAcademicTerm($termScope['academic_year_id'], $termScope['semester'])
                ->distinct()
                ->pluck('guru_id')
            : collect();
        $assignedTeachers = $assignedTeacherIds->isNotEmpty()
            ? Guru::query()
                ->whereIn('id', $assignedTeacherIds)
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap'])
                ->map(fn (Guru $teacher): array => [
                    'id' => $teacher->id,
                    'name' => $teacher->nama_lengkap,
                ])
            : collect();
        $teacherOverride = $selectedEntityId !== null && $entityType === 'teacher'
            ? collect($ruleSettings?->teacher_overrides ?? [])
                ->first(fn (array $override): bool => (
                    (int) ($override['guru_id'] ?? 0) === $selectedEntityId
                ))
            : null;
        $selectedTeacher = $assignedTeachers->first(
            fn (array $teacher): bool => (int) $teacher['id'] === $selectedEntityId,
        );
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

        return Inertia::render('Admin/Timetable/Constraints/Index', [
            'days' => self::DAYS,
            'entityTypes' => self::ENTITY_TYPES,
            'entities' => $entities,
            'selectedTeacherName' => $selectedTeacher['name'] ?? null,
            'entityType' => $entityType,
            'selectedEntityId' => $selectedEntityId,
            'periods' => $periods,
            'constraints' => $constraints,
            'terms' => $terms,
            'sourceTerms' => $term
                ? $terms->filter(fn (array $option): bool => (
                    (int) $option['academic_year_id'] === (int) $term->academic_year_id
                    && $option['semester'] !== $term->semester
                ))->values()
                : collect(),
            'term' => $term ? [
                'id' => $term->id,
                'academic_year_id' => $term->academic_year_id,
                'nama_tahun' => $term->nama_tahun,
                'semester' => $term->semester,
                'is_aktif' => $term->is_aktif,
            ] : null,
            'rules' => [
                'max_teacher_jp_per_day' => $ruleSettings?->max_teacher_jp_per_day,
                'max_teacher_gaps_per_day' => $ruleSettings?->max_teacher_gaps_per_day,
                'max_teacher_teaching_days' => $ruleSettings?->max_teacher_teaching_days,
                'break_cutting_weight' => $ruleSettings?->break_cutting_weight ?? 50,
                'productive_block_weight' => $ruleSettings?->productive_block_weight ?? 50,
                'teacher_override' => $selectedTeacher === null ? null : [
                    'guru_id' => (int) $selectedTeacher['id'],
                    'max_teacher_jp_per_day' => $teacherOverride['max_teacher_jp_per_day'] ?? null,
                    'max_teacher_teaching_days' => $teacherOverride['max_teacher_teaching_days'] ?? null,
                ],
            ],
            'isLocked' => $term ? $this->termGuard->isLocked($term) : false,
            'permissions' => [
                'manageAvailability' => $request->user()->can('manageAvailability', ScheduleRun::class),
                'manageRules' => $request->user()->can('manageRules', ScheduleRun::class),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('manageAvailability', ScheduleRun::class);
        $term = $this->termFromRequest($request);

        DB::transaction(function () use ($request, $term): void {
            $term = $this->termGuard->lockForMutation($term);
            $data = $this->validateMatrix($request, $term);
            $this->resolveEntity($data['entity_type'], (int) $data['entity_id'], $term);

            $periodIdsToClear = array_column(
                array_filter(
                    $data['constraints'],
                    fn (array $constraint): bool => $constraint['constraint_type'] === null,
                ),
                'timetable_period_id',
            );

            if ($periodIdsToClear !== []) {
                TimetableConstraint::query()
                    ->where('academic_year_id', $term->academic_year_id)
                    ->where('semester', $term->semester)
                    ->where('entity_type', $data['entity_type'])
                    ->where('entity_id', $data['entity_id'])
                    ->whereIn('timetable_period_id', $periodIdsToClear)
                    ->delete();
            }

            $updatedAt = now();
            $rowsToSave = array_map(
                fn (array $constraint): array => [
                    'academic_year_id' => $term->academic_year_id,
                    'semester' => $term->semester,
                    'entity_type' => $data['entity_type'],
                    'entity_id' => $data['entity_id'],
                    'timetable_period_id' => $constraint['timetable_period_id'],
                    'constraint_type' => $constraint['constraint_type'],
                    'created_at' => $updatedAt,
                    'updated_at' => $updatedAt,
                ],
                array_values(array_filter(
                    $data['constraints'],
                    fn (array $constraint): bool => $constraint['constraint_type'] !== null,
                )),
            );

            if ($rowsToSave !== []) {
                TimetableConstraint::query()->upsert(
                    $rowsToSave,
                    [
                        'academic_year_id',
                        'semester',
                        'entity_type',
                        'entity_id',
                        'timetable_period_id',
                    ],
                    ['constraint_type', 'updated_at'],
                );
            }
        });

        return $this->redirectToMatrix($term, $request)
            ->with('success', 'Matriks ketersediaan berhasil disimpan.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Gate::authorize('manageAvailability', ScheduleRun::class);
        $term = $this->termFromRequest($request);
        $data = $this->validateEntity($request);

        DB::transaction(function () use ($term, $data): void {
            $term = $this->termGuard->lockForMutation($term);
            $this->resolveEntity($data['entity_type'], (int) $data['entity_id'], $term);

            TimetableConstraint::query()
                ->where('academic_year_id', $term->academic_year_id)
                ->where('semester', $term->semester)
                ->where('entity_type', $data['entity_type'])
                ->where('entity_id', $data['entity_id'])
                ->delete();
        });

        return $this->redirectToMatrix($term, $request)
            ->with('success', 'Matriks ketersediaan untuk entitas ini telah direset.');
    }

    public function copy(Request $request): RedirectResponse
    {
        Gate::authorize('manageAvailability', ScheduleRun::class);
        $term = $this->termFromRequest($request);

        $copiedCount = DB::transaction(function () use ($request, $term): int {
            $term = $this->termGuard->lockForMutation($term);
            $data = $request->validate([
                'entity_type' => ['required', Rule::in(array_keys(self::ENTITY_TYPES))],
                'entity_id' => ['required', 'integer', 'min:1'],
                'source_tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            ]);
            $targetEntity = $this->resolveEntity($data['entity_type'], (int) $data['entity_id'], $term);
            $sourceTerm = TahunAjaran::query()->findOrFail($data['source_tahun_ajaran_id']);
            $this->ensureSourceTermIsSibling($sourceTerm, $term);
            $sourceEntityId = $this->sourceEntityId($targetEntity, $data['entity_type'], $sourceTerm);
            $sourceConstraints = TimetableConstraint::query()
                ->where('academic_year_id', $sourceTerm->academic_year_id)
                ->where('semester', $sourceTerm->semester)
                ->where('entity_type', $data['entity_type'])
                ->where('entity_id', $sourceEntityId)
                ->whereHas('timetablePeriod', fn ($query) => $query
                    ->where('period_type', 'lesson')
                    ->where('is_active', true))
                ->with('timetablePeriod')
                ->get();
            $targetPeriods = TimetablePeriod::query()
                ->forAcademicTerm((int) $term->academic_year_id, $term->semester)
                ->where('period_type', 'lesson')
                ->where('is_active', true)
                ->get(['id', 'day_of_week', 'slot_order', 'period_number'])
                ->groupBy(fn (TimetablePeriod $period): string => $this->periodKey($period));
            $mappedConstraints = $sourceConstraints->map(function (
                TimetableConstraint $constraint,
            ) use ($targetPeriods): array {
                $sourcePeriod = $constraint->timetablePeriod;
                $matchingPeriods = $targetPeriods->get($this->periodKey($sourcePeriod), collect());

                if ($matchingPeriods->count() !== 1) {
                    throw ValidationException::withMessages([
                        'source_tahun_ajaran_id' => 'Profil semester tujuan harus memiliki tepat satu slot pelajaran yang cocok untuk setiap batasan sumber.',
                    ]);
                }

                return [
                    'timetable_period_id' => $matchingPeriods->first()->id,
                    'constraint_type' => $constraint->constraint_type,
                    'notes' => $constraint->notes,
                ];
            });

            TimetableConstraint::query()
                ->where('academic_year_id', $term->academic_year_id)
                ->where('semester', $term->semester)
                ->where('entity_type', $data['entity_type'])
                ->where('entity_id', $data['entity_id'])
                ->delete();

            foreach ($mappedConstraints as $constraint) {
                TimetableConstraint::query()->create([
                    'academic_year_id' => $term->academic_year_id,
                    'semester' => $term->semester,
                    'entity_type' => $data['entity_type'],
                    'entity_id' => $data['entity_id'],
                    ...$constraint,
                ]);
            }

            return $mappedConstraints->count();
        });

        return $this->redirectToMatrix($term, $request)
            ->with('success', "{$copiedCount} batasan matriks berhasil disalin dari semester lain.");
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function resolveTerm(array $filters): ?TahunAjaran
    {
        if (isset($filters['tahun_ajaran_id'])) {
            $term = TahunAjaran::query()->findOrFail($filters['tahun_ajaran_id']);
        } else {
            $term = TahunAjaran::query()
                ->when(isset($filters['semester']), fn ($query) => $query->where(
                    'semester',
                    $filters['semester'],
                ))
                ->where('is_aktif', true)
                ->first();
        }

        if ($term !== null && isset($filters['semester']) && $term->semester !== $filters['semester']) {
            abort(404);
        }

        return $term;
    }

    private function termFromRequest(Request $request): TahunAjaran
    {
        $data = $request->validate([
            'tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
        ]);
        $term = TahunAjaran::query()->findOrFail($data['tahun_ajaran_id']);

        abort_unless($term->semester === $data['semester'], 404);

        return $term;
    }

    /**
     * @return array{entity_type: string, entity_id: int}
     */
    private function validateEntity(Request $request): array
    {
        $data = $request->validate([
            'entity_type' => ['required', Rule::in(array_keys(self::ENTITY_TYPES))],
            'entity_id' => ['required', 'integer', 'min:1'],
        ]);

        return [
            'entity_type' => $data['entity_type'],
            'entity_id' => (int) $data['entity_id'],
        ];
    }

    /**
     * @return array{entity_type: string, entity_id: int, constraints: array<int, array{timetable_period_id: int, constraint_type: string|null}>}
     */
    private function validateMatrix(Request $request, TahunAjaran $term): array
    {
        $data = $request->validate([
            'entity_type' => ['required', Rule::in(array_keys(self::ENTITY_TYPES))],
            'entity_id' => ['required', 'integer', 'min:1'],
            'constraints' => ['present', 'array', 'max:300'],
            'constraints.*.timetable_period_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('timetable_periods', 'id')
                    ->where('academic_year_id', $term->academic_year_id)
                    ->where('semester', $term->semester)
                    ->where('period_type', 'lesson')
                    ->where('is_active', true),
            ],
            'constraints.*.constraint_type' => [
                'present',
                'nullable',
                Rule::in(['available', 'avoid', 'forbidden']),
            ],
        ]);

        return [
            'entity_type' => $data['entity_type'],
            'entity_id' => (int) $data['entity_id'],
            'constraints' => array_map(
                fn (array $constraint): array => [
                    'timetable_period_id' => (int) $constraint['timetable_period_id'],
                    'constraint_type' => $constraint['constraint_type'],
                ],
                $data['constraints'],
            ),
        ];
    }

    private function resolveEntity(string $entityType, int $entityId, TahunAjaran $term): Model
    {
        return match ($entityType) {
            'teacher' => Guru::query()->findOrFail($entityId),
            'class' => Kelas::query()
                ->whereIn('tahun_ajaran_id', $term->kelasTahunAjaranIds())
                ->findOrFail($entityId),
            'room' => TimetableRoomGroup::query()->findOrFail($entityId),
            default => throw ValidationException::withMessages([
                'entity_type' => 'Jenis entitas matriks tidak valid.',
            ]),
        };
    }

    private function entitiesFor(string $entityType, ?TahunAjaran $term): Collection
    {
        return match ($entityType) {
            'teacher' => Guru::query()
                ->orderBy('nama_lengkap')
                ->get(['id', 'nama_lengkap', 'kode_guru'])
                ->map(fn (Guru $teacher): array => [
                    'id' => $teacher->id,
                    'label' => $teacher->nama_lengkap,
                    'detail' => $teacher->kode_guru,
                ]),
            'class' => $term
                ? Kelas::query()
                    ->whereIn('tahun_ajaran_id', $term->kelasTahunAjaranIds())
                    ->orderBy('nama_kelas')
                    ->get(['id', 'nama_kelas'])
                    ->map(fn (Kelas $class): array => [
                        'id' => $class->id,
                        'label' => $class->nama_kelas,
                        'detail' => null,
                    ])
                : collect(),
            'room' => TimetableRoomGroup::query()
                ->orderBy('name')
                ->get(['id', 'name', 'room_type', 'is_active'])
                ->map(fn (TimetableRoomGroup $roomGroup): array => [
                    'id' => $roomGroup->id,
                    'label' => $roomGroup->name,
                    'detail' => $roomGroup->room_type,
                    'is_active' => $roomGroup->is_active,
                ]),
            default => collect(),
        };
    }

    private function sourceEntityId(Model $targetEntity, string $entityType, TahunAjaran $sourceTerm): int
    {
        if ($entityType !== 'class') {
            return (int) $targetEntity->getKey();
        }

        $sourceClasses = Kelas::query()
            ->whereIn('tahun_ajaran_id', $sourceTerm->kelasTahunAjaranIds())
            ->where('nama_kelas', $targetEntity->nama_kelas)
            ->get(['id']);

        if ($sourceClasses->count() !== 1) {
            throw ValidationException::withMessages([
                'source_tahun_ajaran_id' => 'Kelas yang sama tidak ditemukan secara unik pada semester sumber.',
            ]);
        }

        return (int) $sourceClasses->first()->id;
    }

    private function ensureSourceTermIsSibling(TahunAjaran $sourceTerm, TahunAjaran $targetTerm): void
    {
        if (
            (int) $sourceTerm->academic_year_id !== (int) $targetTerm->academic_year_id
            || $sourceTerm->semester === $targetTerm->semester
        ) {
            throw ValidationException::withMessages([
                'source_tahun_ajaran_id' => 'Salin hanya dapat dilakukan dari semester lain pada tahun ajaran yang sama.',
            ]);
        }
    }

    private function periodKey(TimetablePeriod $period): string
    {
        $periodNumber = $period->period_number ?? $period->slot_order;

        return $period->day_of_week.'|'.$periodNumber;
    }

    private function redirectToMatrix(TahunAjaran $term, Request $request): RedirectResponse
    {
        $entityType = $request->input('entity_type');
        $entityId = $request->input('entity_id');

        return redirect()->route('admin.timetable.constraints.index', [
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'entity_type' => in_array($entityType, array_keys(self::ENTITY_TYPES), true)
                ? $entityType
                : 'teacher',
            'entity_id' => is_numeric($entityId) ? (int) $entityId : null,
        ]);
    }
}
