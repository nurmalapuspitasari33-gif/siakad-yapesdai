<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScheduleRun;
use App\Models\TahunAjaran;
use App\Models\TimetableRuleSetting;
use App\Support\TimetableTermGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TimetableRuleSettingController extends Controller
{
    public function __construct(private TimetableTermGuard $termGuard) {}

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('manageRules', ScheduleRun::class);
        $term = $this->termFromRequest($request);

        DB::transaction(function () use ($request, $term): void {
            $term = $this->termGuard->lockForMutation($term);
            $data = $request->validate([
                'max_teacher_jp_per_day' => ['nullable', 'integer', 'min:1', 'max:24'],
                'max_teacher_gaps_per_day' => ['nullable', 'integer', 'min:0', 'max:12'],
                'max_teacher_teaching_days' => ['nullable', 'integer', 'min:1', 'max:7'],
                'break_cutting_weight' => ['required', 'integer', 'min:0', 'max:100'],
                'productive_block_weight' => ['required', 'integer', 'min:0', 'max:100'],
                'teacher_override' => [
                    'nullable',
                    'array:guru_id,max_teacher_jp_per_day,max_teacher_teaching_days',
                ],
                'teacher_override.guru_id' => [
                    'required_with:teacher_override',
                    'integer',
                    Rule::exists('timetable_lessons', 'guru_id')
                        ->where('academic_year_id', $term->academic_year_id)
                        ->where('semester', $term->semester),
                ],
                'teacher_override.max_teacher_jp_per_day' => ['nullable', 'integer', 'min:1', 'max:24'],
                'teacher_override.max_teacher_teaching_days' => ['nullable', 'integer', 'min:1', 'max:7'],
            ]);
            $settings = TimetableRuleSetting::query()
                ->forAcademicTerm((int) $term->academic_year_id, (string) $term->semester)
                ->first();
            $teacherOverrides = collect($settings?->teacher_overrides ?? []);

            if (is_array($data['teacher_override'] ?? null)) {
                $teacherOverride = $data['teacher_override'];
                $teacherOverrides = $teacherOverrides
                    ->reject(fn (array $override): bool => (
                        (int) ($override['guru_id'] ?? 0) === (int) $teacherOverride['guru_id']
                    ))
                    ->values();

                if (
                    ($teacherOverride['max_teacher_jp_per_day'] ?? null) !== null
                    || ($teacherOverride['max_teacher_teaching_days'] ?? null) !== null
                ) {
                    $teacherOverrides->push([
                        'guru_id' => (int) $teacherOverride['guru_id'],
                        'max_teacher_jp_per_day' => isset($teacherOverride['max_teacher_jp_per_day'])
                            ? (int) $teacherOverride['max_teacher_jp_per_day']
                            : null,
                        'max_teacher_teaching_days' => isset($teacherOverride['max_teacher_teaching_days'])
                            ? (int) $teacherOverride['max_teacher_teaching_days']
                            : null,
                    ]);
                }
            }

            unset($data['teacher_override']);
            $data['teacher_overrides'] = $teacherOverrides->all();

            TimetableRuleSetting::query()->updateOrCreate([
                'academic_year_id' => $term->academic_year_id,
                'semester' => $term->semester,
            ], $data);
        });

        return $this->redirectToMatrix($term, $request)
            ->with('success', 'Batas dan bobot aturan jadwal berhasil disimpan.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Gate::authorize('manageRules', ScheduleRun::class);
        $term = $this->termFromRequest($request);

        DB::transaction(function () use ($term): void {
            $term = $this->termGuard->lockForMutation($term);

            TimetableRuleSetting::query()
                ->forAcademicTerm((int) $term->academic_year_id, (string) $term->semester)
                ->delete();
        });

        return $this->redirectToMatrix($term, $request)
            ->with('success', 'Batas dan bobot aturan jadwal dikembalikan ke nilai awal.');
    }

    public function copy(Request $request): RedirectResponse
    {
        Gate::authorize('manageRules', ScheduleRun::class);
        $term = $this->termFromRequest($request);

        DB::transaction(function () use ($request, $term): void {
            $term = $this->termGuard->lockForMutation($term);
            $data = $request->validate([
                'source_tahun_ajaran_id' => ['required', 'integer', Rule::exists('tahun_ajarans', 'id')],
            ]);
            $sourceTerm = TahunAjaran::query()->findOrFail($data['source_tahun_ajaran_id']);

            if (
                (int) $sourceTerm->academic_year_id !== (int) $term->academic_year_id
                || $sourceTerm->semester === $term->semester
            ) {
                throw ValidationException::withMessages([
                    'source_tahun_ajaran_id' => 'Salin hanya dapat dilakukan dari semester lain pada tahun ajaran yang sama.',
                ]);
            }

            $sourceSettings = TimetableRuleSetting::query()
                ->forAcademicTerm((int) $sourceTerm->academic_year_id, (string) $sourceTerm->semester)
                ->first();

            if ($sourceSettings === null) {
                TimetableRuleSetting::query()
                    ->forAcademicTerm((int) $term->academic_year_id, (string) $term->semester)
                    ->delete();

                return;
            }

            TimetableRuleSetting::query()->updateOrCreate([
                'academic_year_id' => $term->academic_year_id,
                'semester' => $term->semester,
            ], [
                'max_teacher_jp_per_day' => $sourceSettings->max_teacher_jp_per_day,
                'max_teacher_gaps_per_day' => $sourceSettings->max_teacher_gaps_per_day,
                'max_teacher_teaching_days' => $sourceSettings->max_teacher_teaching_days,
                'break_cutting_weight' => $sourceSettings->break_cutting_weight,
                'productive_block_weight' => $sourceSettings->productive_block_weight,
                'teacher_overrides' => $sourceSettings->teacher_overrides ?? [],
            ]);
        });

        return $this->redirectToMatrix($term, $request)
            ->with('success', 'Batas dan bobot berhasil disalin dari semester lain.');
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

    private function redirectToMatrix(TahunAjaran $term, Request $request): RedirectResponse
    {
        $entityType = $request->input('entity_type');
        $entityId = $request->input('entity_id');

        return redirect()->route('admin.timetable.constraints.index', [
            'tahun_ajaran_id' => $term->id,
            'semester' => $term->semester,
            'entity_type' => in_array($entityType, ['teacher', 'class', 'room'], true)
                ? $entityType
                : 'teacher',
            'entity_id' => is_numeric($entityId) ? (int) $entityId : null,
        ]);
    }
}
