<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\KategoriBeasiswa;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuruDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $guru = $request->user()->guru;
        $tahunAjaranAktif = TahunAjaran::query()
            ->where('is_aktif', true)
            ->first(['id', 'nama_tahun', 'semester']);
        $localNow = now('Asia/Jakarta');
        $hariIni = [
            0 => 'minggu',
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'kamis',
            5 => 'jumat',
            6 => 'sabtu',
        ][$localNow->dayOfWeek];
        $startOfTodayUtc = $localNow->copy()->startOfDay()->utc();
        $startOfTomorrowUtc = $localNow->copy()->addDay()->startOfDay()->utc();
        $now = now();

        $jadwals = $guru && $tahunAjaranAktif
            ? $guru->jadwals()
                ->publishedForSemester($tahunAjaranAktif->id, $tahunAjaranAktif->semester)
                ->with(['kelas:id,nama_kelas', 'mataPelajaran:id,nama_mapel'])
                ->orderByRaw("CASE hari WHEN 'senin' THEN 1 WHEN 'selasa' THEN 2 WHEN 'rabu' THEN 3 WHEN 'kamis' THEN 4 WHEN 'jumat' THEN 5 WHEN 'sabtu' THEN 6 ELSE 7 END")
                ->orderBy('jam_mulai')
                ->get()
                ->map(fn ($jadwal): array => [
                    'id' => $jadwal->id,
                    'hari' => $jadwal->hari,
                    'jam_mulai' => substr($jadwal->jam_mulai, 0, 5),
                    'jam_selesai' => substr($jadwal->jam_selesai, 0, 5),
                    'ruang' => $jadwal->ruang,
                    'kelas_id' => $jadwal->kelas_id,
                    'kelas' => $jadwal->kelas?->nama_kelas,
                    'mapel_id' => $jadwal->mapel_id,
                    'mata_pelajaran' => $jadwal->mataPelajaran?->nama_mapel,
                ])
            : collect();
        $jadwalHariIni = $jadwals->where('hari', $hariIni)->values();

        $kelasWalianAktif = $guru?->kelasWalianAktif() ?? collect();
        if ($kelasWalianAktif->isNotEmpty() && $tahunAjaranAktif) {
            $kelasWalianAktif
                ->load('tahunAjaran:id,nama_tahun')
                ->load([
                    'siswas' => fn ($query) => $query
                        ->where('status_siswa', 'aktif')
                        ->with([
                            'user:id,name,username,email,nik',
                            'kategoriBeasiswa:id,nama_beasiswa',
                        ])
                        ->orderBy('nama_lengkap'),
                ])
                ->loadCount([
                    'siswas as siswa_aktif_count' => fn ($query) => $query
                        ->where('status_siswa', 'aktif'),
                    'siswas as siswa_dengan_catatan_count' => fn ($query) => $query
                        ->where('status_siswa', 'aktif')
                        ->whereHas('catatanRapors', fn ($query) => $query
                            ->where('tahun_ajaran_id', $tahunAjaranAktif->id)),
                ]);
        }
        $kelasWalian = $kelasWalianAktif->map(fn ($kelas): array => [
            'id' => $kelas->id,
            'nama_kelas' => $kelas->nama_kelas,
            'tingkat' => $kelas->tingkat,
            'tahun_ajaran' => $kelas->tahunAjaran?->nama_tahun,
            'jumlah_siswa' => $kelas->siswa_aktif_count ?? 0,
            'jumlah_catatan_rapor' => $kelas->siswa_dengan_catatan_count ?? 0,
            'siswas' => $kelas->siswas->map(fn ($siswa): array => [
                'id' => $siswa->id,
                'nis' => $siswa->nis,
                'nisn' => $siswa->nisn,
                'nama_lengkap' => $siswa->nama_lengkap,
                'no_wa_wali' => $siswa->no_wa_wali,
                'nik' => $siswa->user?->nik,
                'email' => $siswa->user?->email,
                'tempat_lahir' => $siswa->tempat_lahir,
                'tanggal_lahir' => $siswa->tanggal_lahir?->format('Y-m-d'),
                'jenis_kelamin' => $siswa->jenis_kelamin,
                'agama' => $siswa->agama,
                'status_keluarga' => $siswa->status_keluarga,
                'anak_ke' => $siswa->anak_ke,
                'alamat_murid' => $siswa->alamat_murid,
                'telepon_rumah' => $siswa->telepon_rumah,
                'sekolah_asal' => $siswa->sekolah_asal,
                'diterima_di_kelas' => $siswa->diterima_di_kelas,
                'tanggal_diterima' => $siswa->tanggal_diterima?->format('Y-m-d'),
                'nama_ayah' => $siswa->nama_ayah,
                'nama_ibu' => $siswa->nama_ibu,
                'alamat_ortu' => $siswa->alamat_ortu,
                'telepon_ortu' => $siswa->telepon_ortu,
                'pekerjaan_ayah' => $siswa->pekerjaan_ayah,
                'pekerjaan_ibu' => $siswa->pekerjaan_ibu,
                'nama_wali' => $siswa->nama_wali,
                'alamat_wali' => $siswa->alamat_wali,
                'telepon_wali' => $siswa->telepon_wali,
                'pekerjaan_wali' => $siswa->pekerjaan_wali,
                'ukuran_seragam' => $siswa->ukuran_seragam,
                'tipe_program' => $siswa->tipe_program,
                'kategori_beasiswa_id' => $siswa->kategori_beasiswa_id,
                'kategori_beasiswa' => $siswa->kategoriBeasiswa?->nama_beasiswa,
            ])->values(),
        ]);
        $hasRaporPkl = $tahunAjaranAktif?->semester === 'ganjil'
            && $kelasWalianAktif->contains(fn ($kelas): bool => $kelas->tingkat === 12);
        $isKaprogKonsentrasi = $guru
            && $request->user()->penugasanKaprogKonsentrasis()->exists();
        $ujiansAktif = $guru && $tahunAjaranAktif
            ? $guru->ujians()
                ->whereHas('kelas', fn ($query) => $query
                    ->whereIn('tahun_ajaran_id', $tahunAjaranAktif->kelasTahunAjaranIds()))
                ->where('waktu_mulai', '>=', $startOfTodayUtc)
                ->where('waktu_mulai', '<', $startOfTomorrowUtc)
                ->where('waktu_mulai', '<=', $now)
                ->orderBy('waktu_mulai')
                ->orderBy('id')
                ->withCount('bankSoals')
                ->get()
                ->filter(fn ($ujian): bool => $ujian->waktu_mulai
                    ->copy()
                    ->addMinutes($ujian->durasi_menit)
                    ->isAfter($now))
                ->values()
            : collect();

        return Inertia::render('Dashboard/Guru', [
            'tahunAjaranAktif' => $tahunAjaranAktif ? [
                'nama_tahun' => $tahunAjaranAktif->nama_tahun,
                'semester' => $tahunAjaranAktif->semester,
            ] : null,
            'guru' => [
                'nama_lengkap' => $guru?->nama_lengkap ?? $request->user()->name,
                'is_wali_kelas' => $kelasWalianAktif->isNotEmpty(),
                'wali_kelas_nama_kelas' => $kelasWalianAktif->pluck('nama_kelas')->implode(', '),
                'jumlah_siswa_walian' => $kelasWalian->sum('jumlah_siswa'),
                'is_kaprog_konsentrasi' => (bool) $isKaprogKonsentrasi,
            ],
            'jadwals' => $jadwals,
            'jadwalHariIni' => $jadwalHariIni,
            'hariIni' => ucfirst($hariIni),
            'ujiansAktif' => $ujiansAktif->count(),
            'bankSoalAktif' => $ujiansAktif->sum('bank_soals_count'),
            'kelasWalian' => $kelasWalian,
            'kategoriBeasiswas' => KategoriBeasiswa::query()
                ->orderBy('nama_beasiswa')
                ->get(['id', 'nama_beasiswa']),
            'hasRaporPkl' => $hasRaporPkl,
        ]);
    }
}
