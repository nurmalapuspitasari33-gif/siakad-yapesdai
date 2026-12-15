<?php

namespace App\Support;

use App\Models\Siswa;
use Illuminate\Support\Facades\Storage;

class StudentReportData
{
    /**
     * @return array<string, mixed>
     */
    public static function identity(Siswa $siswa): array
    {
        $guardianName = self::displayGuardianName($siswa);

        return [
            'nama_lengkap' => $siswa->nama_lengkap,
            'nis' => $siswa->nis,
            'nisn' => $siswa->nisn,
            'kelas' => $siswa->kelas?->nama_kelas,
            'fase' => $siswa->kelas?->fase,
            'program_keahlian' => $siswa->programKeahlian?->nama_jurusan,
            'konsentrasi_keahlian' => $siswa->konsentrasiKeahlian?->nama_konsentrasi,
            'foto_siswa_url' => $siswa->foto_siswa_path
                ? Storage::disk('public')->url($siswa->foto_siswa_path)
                : null,
            'tempat_lahir' => $siswa->tempat_lahir,
            'tanggal_lahir' => $siswa->tanggal_lahir?->toDateString(),
            'jenis_kelamin' => match ($siswa->jenis_kelamin) {
                'L' => 'Laki-laki',
                'P' => 'Perempuan',
                default => $siswa->jenis_kelamin,
            },
            'agama' => $siswa->agama,
            'status_keluarga' => $siswa->status_keluarga,
            'anak_ke' => $siswa->anak_ke,
            'alamat_murid' => $siswa->alamat_murid,
            'telepon_rumah' => $siswa->telepon_rumah,
            'sekolah_asal' => $siswa->sekolah_asal,
            'diterima_di_kelas' => $siswa->diterima_di_kelas,
            'tanggal_diterima' => $siswa->tanggal_diterima?->toDateString(),
            'nama_ayah' => self::isDeceased($siswa->pekerjaan_ayah) ? '-' : $siswa->nama_ayah,
            'pekerjaan_ayah' => self::displayEmployment($siswa->pekerjaan_ayah),
            'nama_ibu' => $siswa->nama_ibu,
            'pekerjaan_ibu' => self::displayEmployment($siswa->pekerjaan_ibu),
            'alamat_ortu' => $siswa->alamat_ortu,
            'telepon_ortu' => $siswa->telepon_ortu,
            'nama_wali' => $guardianName,
            'pekerjaan_wali' => $guardianName === null
                ? null
                : self::displayEmployment($siswa->pekerjaan_wali),
            'alamat_wali' => $siswa->alamat_wali,
            'telepon_wali' => $siswa->telepon_wali,
            'ukuran_seragam' => $siswa->ukuran_seragam,
            'tipe_program' => $siswa->tipe_program,
            'kategori_beasiswa' => $siswa->kategoriBeasiswa?->nama_beasiswa,
        ];
    }

    private static function displayGuardianName(Siswa $siswa): ?string
    {
        $guardianName = trim($siswa->nama_wali ?? '');
        $normalizedGuardianName = self::normalizeName($guardianName);

        if ($normalizedGuardianName === '' || in_array($normalizedGuardianName, [
            self::normalizeName($siswa->nama_ayah),
            self::normalizeName($siswa->nama_ibu),
        ], true)) {
            return null;
        }

        return $guardianName;
    }

    private static function displayEmployment(?string $employment): ?string
    {
        return self::isDeceased($employment)
            ? 'Tidak bekerja'
            : $employment;
    }

    private static function isDeceased(?string $employment): bool
    {
        return $employment !== null && mb_stripos($employment, 'meninggal') !== false;
    }

    private static function normalizeName(?string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($name ?? '')) ?? '');
    }
}
