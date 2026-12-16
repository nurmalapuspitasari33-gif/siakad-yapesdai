<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatatanRapor;
use App\Models\Ekstrakurikuler;
use App\Models\TahunAjaran;
use Inertia\Inertia;
use Inertia\Response;

class EkstrakurikulerReportController extends Controller
{
    public function index(): Response
    {
        $tahunAjaranAktif = TahunAjaran::query()
            ->where('is_aktif', true)
            ->first(['id', 'nama_tahun', 'semester']);

        $pesertaPerEkstrakurikuler = array_fill_keys(
            Ekstrakurikuler::query()
                ->where('is_aktif', true)
                ->orderBy('nama_ekstra')
                ->pluck('nama_ekstra')
                ->all(),
            [],
        );

        if ($tahunAjaranAktif) {
            $catatanRapors = CatatanRapor::query()
                ->where('tahun_ajaran_id', $tahunAjaranAktif->id)
                ->with([
                    'siswa:id,kelas_id,nisn,nama_lengkap',
                    'siswa.kelas:id,nama_kelas',
                ])
                ->get([
                    'id',
                    'siswa_id',
                    'ekstra_1_nama',
                    'ekstra_1_ket',
                    'ekstra_2_nama',
                    'ekstra_2_ket',
                    'ekstra_3_nama',
                    'ekstra_3_ket',
                    'ekstra_4_nama',
                    'ekstra_4_ket',
                ]);

            foreach ($catatanRapors as $catatanRapor) {
                $siswa = $catatanRapor->siswa;

                if (! $siswa) {
                    continue;
                }

                foreach (range(1, 4) as $slot) {
                    $namaEkstrakurikuler = trim((string) $catatanRapor->{"ekstra_{$slot}_nama"});

                    if ($namaEkstrakurikuler === '') {
                        continue;
                    }

                    $pesertaPerEkstrakurikuler[$namaEkstrakurikuler] ??= [];
                    $pesertaPerEkstrakurikuler[$namaEkstrakurikuler][] = [
                        'id' => (int) $siswa->id,
                        'nama_lengkap' => $siswa->nama_lengkap,
                        'nisn' => $siswa->nisn,
                        'nama_kelas' => $siswa->kelas?->nama_kelas,
                        'predikat' => $catatanRapor->{"ekstra_{$slot}_ket"},
                    ];
                }
            }
        }

        $activities = collect($pesertaPerEkstrakurikuler)
            ->map(function (array $peserta, string $namaEkstrakurikuler): array {
                $peserta = collect($peserta)
                    ->unique('id')
                    ->sort(function (array $siswaPertama, array $siswaKedua): int {
                        $perbandinganKelas = strnatcasecmp(
                            $siswaPertama['nama_kelas'] ?? '',
                            $siswaKedua['nama_kelas'] ?? '',
                        );

                        return $perbandinganKelas !== 0
                            ? $perbandinganKelas
                            : strnatcasecmp($siswaPertama['nama_lengkap'], $siswaKedua['nama_lengkap']);
                    })
                    ->values()
                    ->all();

                return [
                    'nama_ekstra' => $namaEkstrakurikuler,
                    'jumlah_peserta' => count($peserta),
                    'peserta' => $peserta,
                ];
            })
            ->sortBy('nama_ekstra', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return Inertia::render('Admin/Ekstrakurikuler/Index', [
            'tahunAjaranAktif' => $tahunAjaranAktif ? [
                'nama_tahun' => $tahunAjaranAktif->nama_tahun,
                'semester' => $tahunAjaranAktif->semester,
            ] : null,
            'activities' => $activities,
            'summary' => [
                'jumlah_kegiatan' => $activities->count(),
                'jumlah_siswa' => $activities
                    ->flatMap(fn (array $activity): array => $activity['peserta'])
                    ->pluck('id')
                    ->unique()
                    ->count(),
                'total_keikutsertaan' => $activities->sum('jumlah_peserta'),
            ],
        ]);
    }
}
