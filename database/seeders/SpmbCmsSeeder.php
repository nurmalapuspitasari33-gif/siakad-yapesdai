<?php

namespace Database\Seeders;

use App\Models\GelombangSpmb;
use App\Models\SpmbBanner;
use App\Models\SpmbContent;
use Illuminate\Database\Seeder;

class SpmbCmsSeeder extends Seeder
{
    public function run(): void
    {
        GelombangSpmb::query()->firstOrCreate(
            ['nama_gelombang' => 'Gelombang 1'],
            [
                'tahun_ajaran' => '2026/2027',
                'tanggal_mulai' => '2026-11-01',
                'tanggal_selesai' => '2027-07-31',
                'kuota' => 180,
                'keterangan' => 'Pendaftaran murid baru tahun ajaran 2026/2027.',
                'is_active' => true,
            ],
        );

        foreach ([
            [
                'kicker' => "Sistem Penerimaan Murid Baru (SPMB) • SMK Al Mu'allim Kesugihan",
                'judul' => 'Wujudkan Masa Depan Vokasi Unggul, Kompeten, dan Berakhlak Mulia.',
                'subjudul' => 'Pendaftaran peserta didik baru berbasis NIK kini lebih cepat, transparan, dan terintegrasi langsung dengan Sistem Informasi Akademik sekolah.',
                'cta_label' => 'Daftar Sekarang',
                'cta_url' => '/register',
                'urutan' => 1,
            ],
            [
                'kicker' => 'Penerimaan Murid Baru · Tahun Ajaran 2026/2027',
                'judul' => 'Siap Kerja, Santun dalam Sikap, Tangguh di Era Industri.',
                'subjudul' => 'Pilih kompetensi keahlian sesuai minatmu, lengkapi berkas secara daring, dan pantau status seleksi dari mana saja.',
                'cta_label' => 'Daftar Sekarang',
                'cta_url' => '/register',
                'urutan' => 2,
            ],
        ] as $banner) {
            SpmbBanner::query()->firstOrCreate(
                ['unit' => 'smk', 'judul' => $banner['judul']],
                [...$banner, 'unit' => 'smk', 'is_active' => true],
            );
        }

        $defaultContents = [
            'jalur_seleksi' => [
                [
                    'judul' => 'Jalur Reguler',
                    'badge' => 'Penerimaan Umum',
                    'deskripsi' => 'Jalur penerimaan umum bagi calon murid baru sesuai kuota kompetensi keahlian.',
                    'syarat_utama' => 'NIK 16 digit, Kartu Keluarga, dan biodata calon murid.',
                    'jadwal_kuota' => 'Mengikuti periode gelombang pendaftaran aktif.',
                    'status_buka' => true,
                ],
                [
                    'judul' => 'Jalur Prestasi Akademik / Non-Akademik',
                    'badge' => 'Akademik & Non-Akademik',
                    'deskripsi' => 'Jalur bagi calon murid dengan capaian prestasi akademik atau nonakademik.',
                    'syarat_utama' => 'NIK 16 digit, Kartu Keluarga, dan bukti prestasi yang dapat diverifikasi.',
                    'jadwal_kuota' => 'Berkas prestasi diverifikasi panitia.',
                    'status_buka' => true,
                ],
                [
                    'judul' => 'Jalur Afirmasi / Beasiswa',
                    'badge' => 'Dukungan Pendidikan',
                    'deskripsi' => 'Jalur bantuan pendidikan sesuai kategori dan ketentuan sekolah.',
                    'syarat_utama' => 'NIK 16 digit, Kartu Keluarga, dan dokumen pendukung sesuai kategori.',
                    'jadwal_kuota' => 'Kuota dan syarat mengikuti kebijakan sekolah.',
                    'status_buka' => true,
                ],
            ],
            'persyaratan' => [
                ['judul' => 'Kartu Keluarga & NIK 16 Digit', 'deskripsi' => 'Foto atau pindai Kartu Keluarga yang jelas dan terbaca.'],
                ['judul' => 'Akta Kelahiran', 'deskripsi' => 'Foto atau pindai dokumen yang terbaca jelas.'],
                ['judul' => 'Ijazah / SKL SMP/MTs', 'deskripsi' => 'Ijazah atau Surat Keterangan Lulus dari SMP/MTs.'],
                ['judul' => 'Pas Foto Terbaru', 'deskripsi' => 'Pas foto calon murid dengan tampilan yang jelas.'],
                ['judul' => 'Surat Keterangan Sehat', 'deskripsi' => 'Termasuk keterangan bebas buta warna untuk kompetensi keahlian terkait.'],
            ],
            'alur' => [
                ['judul' => 'Buat Akun dengan NIK 16 Digit', 'deskripsi' => 'Daftarkan akun menggunakan NIK yang tercantum pada Kartu Keluarga.'],
                ['judul' => 'Lengkapi Biodata & Pilih Kompetensi Keahlian', 'deskripsi' => 'Isi data diri, asal sekolah, dan pilihan kompetensi keahlian.'],
                ['judul' => 'Unggah Foto Berkas Persyaratan', 'deskripsi' => 'Unggah foto dokumen persyaratan dengan hasil yang jelas dan terbaca.'],
                ['judul' => 'Cetak Formulir & Pantau Hasil Verifikasi', 'deskripsi' => 'Cetak bukti pendaftaran dan pantau status verifikasi secara berkala.'],
            ],
            'kontak' => [
                'nomor_whatsapp' => '',
                'nomor_telepon' => '',
                'email' => '',
                'alamat' => '',
            ],
        ];

        $previousDefaultContents = [
            'jalur_seleksi' => [
                [
                    'judul' => 'Reguler',
                    'badge' => 'Jalur Umum',
                    'deskripsi' => 'Jalur penerimaan umum bagi calon murid baru sesuai kuota kompetensi keahlian.',
                    'jadwal_kuota' => 'Jadwal mengikuti gelombang aktif.',
                    'status_buka' => true,
                ],
                [
                    'judul' => 'Prestasi',
                    'badge' => 'Akademik & Nonakademik',
                    'deskripsi' => 'Jalur bagi calon murid dengan capaian prestasi akademik atau nonakademik.',
                    'jadwal_kuota' => 'Berkas prestasi diverifikasi panitia.',
                    'status_buka' => true,
                ],
                [
                    'judul' => 'Beasiswa / Afirmasi',
                    'badge' => 'Dukungan Pendidikan',
                    'deskripsi' => 'Jalur bantuan pendidikan sesuai kategori dan ketentuan sekolah.',
                    'jadwal_kuota' => 'Kuota dan syarat mengikuti kebijakan sekolah.',
                    'status_buka' => true,
                ],
            ],
            'persyaratan' => [
                ['judul' => 'Kartu Keluarga', 'deskripsi' => 'Foto atau pindai dokumen yang terbaca jelas.'],
                ['judul' => 'Akta Kelahiran', 'deskripsi' => 'Foto atau pindai dokumen yang terbaca jelas.'],
                ['judul' => 'Ijazah atau SKL', 'deskripsi' => 'Ijazah atau surat keterangan lulus.'],
                ['judul' => 'Pas Foto', 'deskripsi' => 'Pas foto calon murid dengan latar yang jelas.'],
            ],
            'alur' => [
                ['judul' => 'Buat Akun dengan NIK KK', 'deskripsi' => 'Gunakan NIK 16 digit pada Kartu Keluarga.'],
                ['judul' => 'Lengkapi Biodata & Jurusan', 'deskripsi' => 'Isi identitas, asal sekolah, dan pilihan keahlian.'],
                ['judul' => 'Unggah Foto Berkas Persyaratan', 'deskripsi' => 'Unggah hingga 20 foto dokumen yang terbaca jelas.'],
                ['judul' => 'Cetak Bukti Formulir & Pantau Verifikasi', 'deskripsi' => 'Simpan bukti pendaftaran dan cek status seleksi.'],
            ],
        ];

        foreach ($defaultContents as $contentKey => $content) {
            $contentRecord = SpmbContent::query()->firstOrCreate(
                ['unit' => 'smk', 'content_key' => $contentKey],
                ['content' => $content],
            );

            $previousDefault = $previousDefaultContents[$contentKey] ?? null;

            if (
                ! $contentRecord->wasRecentlyCreated
                && (empty($contentRecord->content) || ($previousDefault !== null && $contentRecord->content === $previousDefault))
            ) {
                $contentRecord->update(['content' => $content]);
            }
        }
    }
}
