<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdministrasiKelasPdfTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_blanko_preview_includes_all_classes_for_each_tab_without_mapel_or_month(): void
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
                'jenis_kelamin' => $index === 0 ? 'L' : 'P',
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
                ->assertSee('Cetak / Simpan PDF')
                ->assertSee('Siswa Kelas X AKL')
                ->assertSee('Siswa Kelas XI AKL')
                ->assertSee('size: 330mm 215mm;', false)
                ->assertSee('TAHUN AJARAN 2026/2027')
                ->assertSee('SEMESTER')
                ->assertSee('GANJIL');

            $this->assertSame(2, substr_count($response->getContent(), 'class="print-page"'));
            $this->assertSame(2, substr_count($response->getContent(), 'class="student-name"'));

            if ($tab === 'absen-kelas') {
                $response->assertSee('BULAN ....................')
                    ->assertDontSee('Sucipto Aji Wibowo, S.Pd')
                    ->assertSee('TAHUN AJARAN 2026/2027')
                    ->assertSee('SEMESTER : GANJIL')
                    ->assertSee('Jumlah laki-laki : 1')
                    ->assertSee('Jumlah laki-laki : 0')
                    ->assertSee('Jumlah perempuan : 1')
                    ->assertSee('Jumlah perempuan : 0')
                    ->assertSee('Jumlah murid : 1');
            } elseif ($tab === 'absen-guru') {
                $response->assertSee('TANGGAL/BULAN SETIAP PERTEMUAN')
                    ->assertSee('Samsul Rohman, S.Pd');
            }
        }
    }

    public function test_curriculum_role_accounts_can_open_and_print_administrasi_kelas(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $kelas = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'X AKL',
            'tingkat' => 10,
        ]);

        $waka = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $waka->id,
            'nip' => 'WAKA-KURIKULUM-001',
            'nama_lengkap' => 'Waka Kurikulum',
            'jabatan_kurikulum' => 'waka_kurikulum',
        ]);
        $staff = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $staff->id,
            'nip' => 'STAFF-KURIKULUM-001',
            'nama_lengkap' => 'Staf Kurikulum',
            'jabatan_kurikulum' => 'asisten_waka_kurikulum',
        ]);

        foreach ([$waka, $staff] as $user) {
            $this->actingAs($user)
                ->get(route('admin.administrasi-kelas.index'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Guru/AdministrasiKelas/Index')
                    ->where('canAccessAllClasses', true)
                    ->has('kelasOptions', 1));

            $this->actingAs($user)
                ->get(route('admin.administrasi-kelas.absen-kelas', [
                    'kelas_id' => $kelas->id,
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'semester' => 'ganjil',
                    'bulan' => 1,
                ]))
                ->assertOk()
                ->assertJsonPath('kelas.nama_kelas', 'X AKL');

            foreach (['absen-kelas', 'absen-guru', 'nilai-akhir'] as $tab) {
                $this->actingAs($user)
                    ->get(route('admin.administrasi-kelas.pdf', [
                        'tab' => $tab,
                        'mode' => 'blanko',
                        'tahun_ajaran_id' => $tahunAjaran->id,
                        'semester' => 'ganjil',
                    ]))
                    ->assertOk()
                    ->assertSee('X AKL');
            }
        }

        $unassignedGuru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($unassignedGuru)
            ->get(route('admin.administrasi-kelas.index'))
            ->assertForbidden();

        $this->actingAs($waka)
            ->get(route('admin.pengaturan.index'))
            ->assertForbidden();
    }

    public function test_wali_can_preview_blanko_for_assigned_class_without_subject_filter(): void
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
            $response = $this->actingAs($waliUser)
                ->get(route('guru.administrasi-kelas.pdf', [
                    'tab' => $tab,
                    'mode' => 'blanko',
                    'tahun_ajaran_id' => $tahunAjaranGenap->id,
                    'semester' => 'genap',
                    'kelas_id' => $assignedClass->id,
                ]));

            $response
                ->assertOk()
                ->assertSee('Cetak / Simpan PDF')
                ->assertSee('X AKL');

            if ($tab === 'absen-kelas') {
                $response->assertSee('Wali Kelas Blanko');
            }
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

    public function test_wali_capabilities_remain_available_when_another_class_is_selected_during_genap(): void
    {
        $waliUser = User::factory()->create(['role' => 'guru']);
        $wali = Guru::create([
            'user_id' => $waliUser->id,
            'nip' => 'GURU-NAV-001',
            'nama_lengkap' => 'Wali Navigasi',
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
        $waliClass = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
            'wali_kelas_id' => $wali->id,
            'nama_kelas' => 'X TO 2',
            'tingkat' => 10,
        ]);
        $teachingClass = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaranGanjil->id,
            'nama_kelas' => 'X TO 1',
            'tingkat' => 10,
        ]);
        $mapel = MataPelajaran::create([
            'kode_mapel' => 'NAV-001',
            'nama_mapel' => 'Dasar Kejuruan',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaranGenap->id,
            'semester' => 'genap',
            'kelas_id' => $teachingClass->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $wali->id,
            'jumlah_jp' => 2,
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:20',
            'status' => 'published',
        ]);

        $this->actingAs($waliUser)
            ->get(route('guru.administrasi-kelas.index', [
                'kelas_id' => $teachingClass->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/AdministrasiKelas/Index')
                ->where('selectedFilters.kelas_id', $teachingClass->id)
                ->where('roleCapabilities.is_wali_kelas', true)
                ->where('roleCapabilities.wali_kelas_name', $waliClass->nama_kelas));
    }

    public function test_teacher_can_print_online_recap_for_assigned_classes_but_not_class_attendance(): void
    {
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $assignedClass = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'X IPA 1',
            'tingkat' => 10,
        ]);
        $unassignedClass = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'X IPA 2',
            'tingkat' => 10,
        ]);
        $teacherUser = User::factory()->create(['role' => 'guru']);
        $teacher = Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => 'GURU-REKAP-001',
            'nama_lengkap' => 'Guru Pengampu',
        ]);
        $mapel = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'semester' => $tahunAjaran->semester,
            'kelas_id' => $assignedClass->id,
            'mapel_id' => $mapel->id,
            'guru_id' => $teacher->id,
            'jumlah_jp' => 2,
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:20',
            'status' => 'published',
        ]);

        $this->actingAs($teacherUser)
            ->get(route('guru.administrasi-kelas.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Guru/AdministrasiKelas/Index')
                ->where('canAccessAllClasses', false)
                ->has('kelasOptions', 1)
                ->where('kelasOptions.0.id', $assignedClass->id)
                ->where('mapelOptions.0.id', $mapel->id)
                ->where('mapelOptions.0.kelas_id', $assignedClass->id));

        $this->actingAs($teacherUser)
            ->get(route('guru.administrasi-kelas.absen-guru', [
                'kelas_id' => $assignedClass->id,
                'mapel_id' => $mapel->id,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'semester' => 'ganjil',
                'guru_id' => $teacher->id,
            ]))
            ->assertOk()
            ->assertJsonPath('kelas.nama_kelas', 'X IPA 1');

        $this->actingAs($teacherUser)
            ->get(route('guru.administrasi-kelas.absen-kelas', [
                'kelas_id' => $assignedClass->id,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'semester' => 'ganjil',
                'bulan' => 1,
            ]))
            ->assertNotFound();

        $this->actingAs($teacherUser)
            ->get(route('guru.administrasi-kelas.absen-guru', [
                'kelas_id' => $unassignedClass->id,
                'mapel_id' => $mapel->id,
                'tahun_ajaran_id' => $tahunAjaran->id,
                'semester' => 'ganjil',
                'guru_id' => $teacher->id,
            ]))
            ->assertNotFound();

        $this->actingAs($teacherUser)
            ->get(route('guru.administrasi-kelas.pdf', [
                'tab' => 'absen-guru',
                'mode' => 'rekap',
                'tahun_ajaran_id' => $tahunAjaran->id,
                'semester' => 'ganjil',
                'kelas_id' => $assignedClass->id,
                'mapel_id' => $mapel->id,
                'guru_id' => $teacher->id,
            ]))
            ->assertOk()
            ->assertSee('X IPA 1');
    }
}
