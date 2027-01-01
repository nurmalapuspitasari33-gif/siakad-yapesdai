<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ekstrakurikuler;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PenugasanGuruBk;
use App\Models\PenugasanPembinaEkstra;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PenugasanRaporController extends Controller
{
    public function index(): Response
    {
        $tahunAjaran = TahunAjaran::query()->where('is_aktif', true)->first();
        $guruOptions = Guru::query()
            ->whereHas('user', fn ($query) => $query->where('role', 'guru'))
            ->with('user:id,username')
            ->orderBy('nama_lengkap')
            ->get(['id', 'user_id', 'nama_lengkap'])
            ->map(fn (Guru $guru): array => [
                'user_id' => $guru->user_id,
                'nama_lengkap' => $guru->nama_lengkap,
                'username' => $guru->user?->username,
            ]);
        $kelasOptions = $tahunAjaran
            ? Kelas::query()
                ->whereIn('tahun_ajaran_id', $tahunAjaran->kelasTahunAjaranIds())
                ->orderBy('tingkat')
                ->orderBy('nama_kelas')
                ->get(['id', 'nama_kelas', 'tingkat'])
            : collect();
        $ekstrakurikulers = Ekstrakurikuler::query()
            ->where('is_aktif', true)
            ->orderBy('nama_ekstra')
            ->get(['id', 'nama_ekstra']);
        $bkAssignments = $tahunAjaran
            ? PenugasanGuruBk::query()
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->get(['user_id', 'kelas_id'])
                ->groupBy('user_id')
                ->map(fn ($assignments) => $assignments->pluck('kelas_id')->values())
            : collect();
        $ekstraAssignments = $tahunAjaran
            ? PenugasanPembinaEkstra::query()
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->get(['user_id', 'ekstrakurikuler_id'])
                ->groupBy('user_id')
                ->map(fn ($assignments) => $assignments->pluck('ekstrakurikuler_id')->values())
            : collect();

        return Inertia::render('Admin/PenugasanRapor/Index', [
            'tahunAjaranAktif' => $tahunAjaran ? [
                'id' => $tahunAjaran->id,
                'nama_tahun' => $tahunAjaran->nama_tahun,
                'semester' => $tahunAjaran->semester,
            ] : null,
            'guruOptions' => $guruOptions,
            'kelasOptions' => $kelasOptions,
            'ekstrakurikulers' => $ekstrakurikulers,
            'bkAssignments' => $bkAssignments,
            'ekstraAssignments' => $ekstraAssignments,
        ]);
    }

    public function updateGuruBk(Request $request): RedirectResponse
    {
        $tahunAjaran = $this->activeYear();
        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('gurus', 'user_id')],
            'kelas_ids' => ['sometimes', 'array'],
            'kelas_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('kelas', 'id')->whereIn(
                    'tahun_ajaran_id',
                    $tahunAjaran->kelasTahunAjaranIds(),
                ),
            ],
        ]);
        $this->ensureTeacherAccount((int) $validated['user_id']);

        DB::transaction(function () use ($validated, $tahunAjaran): void {
            PenugasanGuruBk::query()
                ->where('user_id', $validated['user_id'])
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->delete();

            foreach ($validated['kelas_ids'] ?? [] as $kelasId) {
                PenugasanGuruBk::query()->create([
                    'user_id' => $validated['user_id'],
                    'kelas_id' => $kelasId,
                    'tahun_ajaran_id' => $tahunAjaran->id,
                ]);
            }
        });

        return to_route('admin.penugasan-rapor.index')
            ->with('success', 'Penugasan Guru BK berhasil diperbarui.');
    }

    public function updatePembinaEkstra(Request $request): RedirectResponse
    {
        $tahunAjaran = $this->activeYear();
        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('gurus', 'user_id')],
            'ekstrakurikuler_ids' => ['sometimes', 'array'],
            'ekstrakurikuler_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('ekstrakurikulers', 'id')->where('is_aktif', true),
            ],
        ]);
        $this->ensureTeacherAccount((int) $validated['user_id']);

        DB::transaction(function () use ($validated, $tahunAjaran): void {
            PenugasanPembinaEkstra::query()
                ->where('user_id', $validated['user_id'])
                ->where('tahun_ajaran_id', $tahunAjaran->id)
                ->delete();

            foreach ($validated['ekstrakurikuler_ids'] ?? [] as $ekstrakurikulerId) {
                PenugasanPembinaEkstra::query()->create([
                    'user_id' => $validated['user_id'],
                    'ekstrakurikuler_id' => $ekstrakurikulerId,
                    'tahun_ajaran_id' => $tahunAjaran->id,
                ]);
            }
        });

        return to_route('admin.penugasan-rapor.index')
            ->with('success', 'Penugasan Pembina Ekstrakurikuler berhasil diperbarui.');
    }

    private function activeYear(): TahunAjaran
    {
        $tahunAjaran = TahunAjaran::query()->where('is_aktif', true)->first();

        if (! $tahunAjaran) {
            throw ValidationException::withMessages([
                'tahun_ajaran_id' => 'Tahun ajaran aktif belum ditetapkan.',
            ]);
        }

        return $tahunAjaran;
    }

    private function ensureTeacherAccount(int $userId): void
    {
        abort_unless(
            Guru::query()
                ->where('user_id', $userId)
                ->whereHas('user', fn ($query) => $query->where('role', 'guru'))
                ->exists(),
            404,
        );
    }
}
