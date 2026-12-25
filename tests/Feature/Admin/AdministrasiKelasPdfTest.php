<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdministrasiKelasPdfTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_blanko_download_combines_one_page_per_class_for_each_tab_without_mapel_or_month(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $classes = collect([
            Kelas::create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'nama_kelas' => 'X AKL',
                'tingkat' => 10,
            ]),
            Kelas::create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'nama_kelas' => 'XI AKL',
                'tingkat' => 11,
            ]),
        ]);

        foreach ($classes as $index => $kelas) {
            $studentUser = User::factory()->create(['role' => 'siswa']);
            Siswa::create([
                'user_id' => $studentUser->id,
                'kelas_id' => $kelas->id,
                'nisn' => sprintf('%010d', $index + 1),
                'nama_lengkap' => "Siswa Kelas {$kelas->nama_kelas}",
                'status_siswa' => 'aktif',
            ]);
        }

        foreach (['absen-kelas', 'absen-guru', 'nilai-akhir'] as $tab) {
            $response = $this->actingAs($admin)->get(route('admin.administrasi-kelas.pdf', [
                'tab' => $tab,
                'mode' => 'blanko',
                'tahun_ajaran_id' => $tahunAjaran->id,
                'semester' => 'ganjil',
            ]));

            $response->assertOk()
                ->assertDownload("administrasi-kelas-{$tab}-blanko-semua-kelas.pdf")
                ->assertHeader('content-type', 'application/pdf');

            $pdf = $response->getContent();
            $this->assertStringStartsWith('%PDF-', $pdf);
            preg_match_all('/\/Type\s*\/Page\b/', $pdf, $pages);
            $this->assertSame(2, count($pages[0]));
        }
    }

    public function test_wali_can_download_blanko_for_assigned_class_without_subject_filter(): void
    {
        $waliUser = User::factory()->create(['role' => 'guru']);
        $wali = Guru::create([
            'user_id' => $waliUser->id,
            'nip' => 'GURU-BLANKO-001',
            'nama_lengkap' => 'Wali Kelas Blanko',
            'is_wali_kelas' => true,
        ]);
        $tahunAjaranGanjil = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => false,
        ]);
        $tahunAjaranGenap = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'genap',
            'is_aktif' => true,
        ]);
        $assignedClass = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
            'wali_kelas_id' => $wali->id,
            'nama_kelas' => 'X AKL',
            'tingkat' => 10,
        ]);
        $otherClass = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
            'nama_kelas' => 'XI AKL',
            'tingkat' => 11,
        ]);

        foreach (['absen-kelas', 'absen-guru', 'nilai-akhir'] as $tab) {
            $this->actingAs($waliUser)
                ->get(route('guru.administrasi-kelas.pdf', [
                    'tab' => $tab,
                    'mode' => 'blanko',
                    'tahun_ajaran_id' => $tahunAjaranGenap->id,
                    'semester' => 'genap',
                    'kelas_id' => $assignedClass->id,
                ]))
                ->assertOk()
                ->assertDownload("administrasi-kelas-{$tab}-blanko-kelas.pdf");
        }

        $this->actingAs($waliUser)
            ->get(route('guru.administrasi-kelas.pdf', [
                'tab' => 'nilai-akhir',
                'mode' => 'blanko',
                'tahun_ajaran_id' => $tahunAjaranGenap->id,
                'semester' => 'genap',
                'kelas_id' => $otherClass->id,
            ]))
            ->assertNotFound();
    }
}
