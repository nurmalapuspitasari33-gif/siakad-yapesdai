<?php

namespace App\Http\Controllers\Kepesantrenan;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\PengaturanBulanSholat;
use App\Models\PengaturanKepesantrenan;
use App\Models\RekapSholatBulanan;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Support\KepesantrenanCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class KaprogKepesantrenanController extends Controller
{
    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function index(Request $request, KepesantrenanCalculator $calculator): Response
    {
        $this->authorizeKaprog($request);
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->first();
        $selectedClassId = null;
        $classes = $activeYear
            ? Kelas::query()
                ->whereIn('tahun_ajaran_id', $activeYear->kelasTahunAjaranIds())
                ->whereIn('tingkat', [10, 11, 12])
                ->orderBy('tingkat')
                ->orderBy('nama_kelas')
                ->get(['id', 'nama_kelas', 'tingkat', 'tahun_ajaran_id'])
            : collect();

        if ($request->filled('kelas_id')) {
            $validated = $request->validate([
                'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')
                    ->where(fn ($query) => $query
                        ->whereIn('tahun_ajaran_id', $activeYear?->kelasTahunAjaranIds() ?? [])
                        ->whereIn('tingkat', [10, 11, 12]))],
            ]);
            $selectedClassId = (int) $validated['kelas_id'];
        } else {
            $selectedClassId = $classes->first()?->id;
        }

        $monthSettings = collect();
        $activeMonths = collect();
        $template = null;

        if ($activeYear) {
            $monthSettings = PengaturanBulanSholat::query()
                ->where('tahun_ajaran_id', $activeYear->id)
                ->where('semester', $activeYear->semester)
                ->get()
                ->keyBy('bulan');
            $activeMonths = $monthSettings->filter(fn (PengaturanBulanSholat $month): bool => $month->is_aktif);
            $template = PengaturanKepesantrenan::query()->firstOrCreate(
                ['tahun_ajaran_id' => $activeYear->id, 'semester' => $activeYear->semester],
                [
                    'template_akhlak' => $calculator->defaultTemplateAkhlak(),
                    'template_kepribadian' => $calculator->defaultTemplateKepribadian(),
                ],
            );
        }

        $students = collect();

        if ($selectedClassId && $activeYear) {
            $students = Siswa::query()
                ->where('kelas_id', $selectedClassId)
                ->where('status_siswa', 'aktif')
                ->with(['rekapSholatBulanans' => fn ($query) => $query
                    ->where('tahun_ajaran_id', $activeYear->id)
                    ->where('semester', $activeYear->semester)])
                ->orderBy('nama_lengkap')
                ->get(['id', 'kelas_id', 'nisn', 'nama_lengkap'])
                ->map(function (Siswa $student) use ($activeMonths, $calculator, $template): array {
                    $attendance = $student->rekapSholatBulanans
                        ->whereIn('bulan', $activeMonths->pluck('bulan'));

                    return [
                        'id' => $student->id,
                        'nisn' => $student->nisn,
                        'nama_lengkap' => $student->nama_lengkap,
                        'rekap' => $student->rekapSholatBulanans
                            ->mapWithKeys(fn (RekapSholatBulanan $record): array => [$record->bulan => [
                                'hadir_dhuha' => $record->hadir_dhuha,
                                'hadir_dhuhur' => $record->hadir_dhuhur,
                            ]]),
                        'ringkasan' => $calculator->reportDescriptions(
                            $activeMonths,
                            $attendance,
                            $template?->template_akhlak,
                            $template?->template_kepribadian,
                        ),
                    ];
                });
        }

        return Inertia::render('Kepesantrenan/RekapSholat', [
            'tahunAjaranAktif' => $activeYear ? [
                'id' => $activeYear->id,
                'nama_tahun' => $activeYear->nama_tahun,
                'semester' => $activeYear->semester,
            ] : null,
            'kelasOptions' => $classes->map(fn (Kelas $class): array => [
                'id' => $class->id,
                'nama_kelas' => $class->nama_kelas,
                'tingkat' => $class->tingkat,
            ]),
            'selectedKelasId' => (string) ($selectedClassId ?? ''),
            'isWaliKelas' => (bool) ($request->user()->guru?->is_wali_kelas ?? false),
            'months' => collect(self::MONTHS)->map(fn (string $name, int $number): array => [
                'bulan' => $number,
                'nama_bulan' => $name,
                'is_aktif' => (bool) ($monthSettings->get($number)?->is_aktif ?? false),
                'target_dhuha' => (int) ($monthSettings->get($number)?->target_dhuha ?? 0),
                'target_dhuhur' => (int) ($monthSettings->get($number)?->target_dhuhur ?? 0),
            ])->values(),
            'activeMonths' => $activeMonths->map(fn (PengaturanBulanSholat $month): array => [
                'bulan' => $month->bulan,
                'nama_bulan' => $month->nama_bulan,
                'target_dhuha' => $month->target_dhuha,
                'target_dhuhur' => $month->target_dhuhur,
            ])->values(),
            'templates' => [
                'template_akhlak' => $template?->template_akhlak ?? $calculator->defaultTemplateAkhlak(),
                'template_kepribadian' => $template?->template_kepribadian ?? $calculator->defaultTemplateKepribadian(),
            ],
            'siswas' => $students,
        ]);
    }

    public function updateMonths(Request $request): RedirectResponse
    {
        $this->authorizeKaprog($request);
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->firstOrFail();
        $validated = $request->validate([
            'months' => ['required', 'array', 'size:12'],
            'months.*.bulan' => ['required', 'integer', 'between:1,12', 'distinct'],
            'months.*.is_aktif' => ['required', 'boolean'],
            'months.*.target_dhuha' => ['required', 'integer', 'between:0,31'],
            'months.*.target_dhuhur' => ['required', 'integer', 'between:0,31'],
        ]);

        DB::transaction(function () use ($validated, $activeYear): void {
            foreach ($validated['months'] as $monthData) {
                PengaturanBulanSholat::query()->updateOrCreate(
                    [
                        'tahun_ajaran_id' => $activeYear->id,
                        'semester' => $activeYear->semester,
                        'bulan' => $monthData['bulan'],
                    ],
                    [
                        'nama_bulan' => self::MONTHS[$monthData['bulan']],
                        'is_aktif' => $monthData['is_aktif'],
                        'target_dhuha' => $monthData['target_dhuha'],
                        'target_dhuhur' => $monthData['target_dhuhur'],
                    ],
                );
            }
        });

        return to_route('kepesantrenan.rekap-sholat.index')->with('success', 'Bulan dan target sholat berhasil disimpan.');
    }

    public function updateTemplates(Request $request, KepesantrenanCalculator $calculator): RedirectResponse
    {
        $this->authorizeKaprog($request);
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->firstOrFail();
        $validated = $request->validate([
            'template_akhlak' => ['required', 'string', 'max:5000', 'regex:/\{predikat\}/'],
            'template_kepribadian' => ['required', 'string', 'max:5000', 'regex:/\{predikat\}/'],
        ], [
            'template_akhlak.regex' => 'Template Akhlak wajib memuat penanda {predikat}.',
            'template_kepribadian.regex' => 'Template Kepribadian wajib memuat penanda {predikat}.',
        ]);

        PengaturanKepesantrenan::query()->updateOrCreate(
            ['tahun_ajaran_id' => $activeYear->id, 'semester' => $activeYear->semester],
            [
                'template_akhlak' => $validated['template_akhlak'] ?? $calculator->defaultTemplateAkhlak(),
                'template_kepribadian' => $validated['template_kepribadian'] ?? $calculator->defaultTemplateKepribadian(),
            ],
        );

        return to_route('kepesantrenan.rekap-sholat.index')->with('success', 'Template deskripsi kepesantrenan berhasil disimpan.');
    }

    public function storeAttendance(Request $request): RedirectResponse
    {
        $this->authorizeKaprog($request);
        $activeYear = TahunAjaran::query()->where('is_aktif', true)->firstOrFail();
        $validated = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::exists('kelas', 'id')
                ->where(fn ($query) => $query
                    ->whereIn('tahun_ajaran_id', $activeYear->kelasTahunAjaranIds())
                    ->whereIn('tingkat', [10, 11, 12]))],
            'bulan' => ['required', 'integer', Rule::exists('pengaturan_bulan_sholats', 'bulan')
                ->where('tahun_ajaran_id', $activeYear->id)
                ->where('semester', $activeYear->semester)
                ->where('is_aktif', true)],
            'rekap' => ['required', 'array', 'min:1'],
            'rekap.*.siswa_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('siswas', 'id')
                    ->where('kelas_id', $request->input('kelas_id'))
                    ->where('status_siswa', 'aktif'),
            ],
            'rekap.*.hadir_dhuha' => ['required', 'integer', 'min:0'],
            'rekap.*.hadir_dhuhur' => ['required', 'integer', 'min:0'],
        ], [
            'rekap.*.siswa_id.exists' => 'Daftar siswa berubah. Muat ulang halaman sebelum menyimpan rekap.',
        ]);
        $month = PengaturanBulanSholat::query()
            ->where('tahun_ajaran_id', $activeYear->id)
            ->where('semester', $activeYear->semester)
            ->where('bulan', $validated['bulan'])
            ->where('is_aktif', true)
            ->firstOrFail();

        foreach ($validated['rekap'] as $index => $record) {
            if (
                $record['hadir_dhuha'] > $month->target_dhuha
                || $record['hadir_dhuhur'] > $month->target_dhuhur
            ) {
                throw ValidationException::withMessages([
                    "rekap.{$index}.hadir_dhuha" => 'Kehadiran tidak boleh melebihi target hari efektif pada bulan tersebut.',
                ]);
            }
        }

        $now = now();
        $rows = collect($validated['rekap'])->map(fn (array $record): array => [
            'siswa_id' => $record['siswa_id'],
            'kelas_id' => $validated['kelas_id'],
            'tahun_ajaran_id' => $activeYear->id,
            'semester' => $activeYear->semester,
            'bulan' => $validated['bulan'],
            'hadir_dhuha' => $record['hadir_dhuha'],
            'hadir_dhuhur' => $record['hadir_dhuhur'],
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        RekapSholatBulanan::query()->upsert(
            $rows,
            ['siswa_id', 'kelas_id', 'tahun_ajaran_id', 'semester', 'bulan'],
            ['hadir_dhuha', 'hadir_dhuhur', 'updated_at'],
        );

        return to_route('kepesantrenan.rekap-sholat.index', ['kelas_id' => $validated['kelas_id']])
            ->with('success', 'Rekap kehadiran sholat berhasil disimpan.');
    }

    private function authorizeKaprog(Request $request): void
    {
        abort_unless($request->user()?->role === 'guru' && $request->user()->is_kaprog_kepesantrenan, 403);
    }
}
