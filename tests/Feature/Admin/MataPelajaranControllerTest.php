<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MapelPesantrenTingkat;
use App\Models\MataPelajaran;
use App\Models\PengaturanSekolah;
use App\Models\ProgramKeahlian;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MataPelajaranControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_search_and_delete_subjects(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->post(route('admin.mapel.store'), [
                'kode_mapel' => 'MAT-001',
                'nama_mapel' => 'Matematika',
                'kelompok_mapel' => 'umum',
            ])
            ->assertRedirectToRoute('admin.mapel.index');
        $this->post(route('admin.mapel.store'), [
            'kode_mapel' => 'BIN-001',
            'nama_mapel' => 'Bahasa Indonesia',
            'kelompok_mapel' => 'umum',
        ])->assertRedirectToRoute('admin.mapel.index');

        $matematika = MataPelajaran::query()->where('kode_mapel', 'MAT-001')->firstOrFail();
        $this->assertDatabaseHas('mata_pelajarans', [
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);

        $this->put(route('admin.mapel.update', $matematika), [
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika Wajib',
            'kelompok_mapel' => 'kejuruan',
        ])->assertRedirectToRoute('admin.mapel.index');

        $this->assertDatabaseHas('mata_pelajarans', [
            'id' => $matematika->id,
            'nama_mapel' => 'Matematika Wajib',
            'kelompok_mapel' => 'kejuruan',
        ]);

        $this->get(route('admin.mapel.index', ['search' => 'MAT']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Mapel/Index')
                ->where('filters.search', 'MAT')
                ->has('mataPelajarans.data', 1)
                ->where('mataPelajarans.data.0.kode_mapel', 'MAT-001'));

        $this->delete(route('admin.mapel.destroy', $matematika))
            ->assertRedirectToRoute('admin.mapel.index');

        $this->assertModelMissing($matematika);
    }

    public function test_subject_search_treats_query_as_a_value_and_returns_no_unmatched_rows(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.mapel.index', ['search' => "' OR 1=1 --"]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Mapel/Index')
                ->has('mataPelajarans.data', 0));

        $this->assertDatabaseHas('mata_pelajarans', ['kode_mapel' => 'MAT-001']);
    }

    public function test_subject_pagination_keeps_the_mapel_tab_active_for_curriculum_managers(): void
    {
        $user = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $user->id,
            'nip' => '19870031',
            'nama_lengkap' => 'Waka Kurikulum',
            'jabatan_kurikulum' => 'waka_kurikulum',
        ]);

        for ($index = 1; $index <= 11; $index++) {
            MataPelajaran::create([
                'kode_mapel' => 'MAP-'.$index,
                'nama_mapel' => 'Mapel '.$index,
            ]);
        }

        $this->actingAs($user)
            ->get(route('admin.mapel.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('isKurikulumManager', true)
                ->where('activeTab', 'urutan-rapor')
                ->where('mataPelajarans.links.2.url', route('admin.mapel.index', [
                    'tab' => 'mapel',
                    'page' => 2,
                ])));

        $this->actingAs($user)
            ->get(route('admin.mapel.index', ['page' => 2, 'tab' => 'mapel']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('activeTab', 'mapel')
                ->has('mataPelajarans.data', 1));
    }

    public function test_duplicate_subject_code_is_rejected_with_a_message(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.mapel.store'), [
                'kode_mapel' => 'MAT-001',
                'nama_mapel' => 'Matematika Lain',
            ])
            ->assertSessionHasErrors([
                'kode_mapel' => 'Kode mata pelajaran sudah digunakan.',
            ]);

        $this->assertDatabaseCount('mata_pelajarans', 1);
    }

    public function test_subject_group_is_required_and_restricted_to_supported_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.mapel.store'), [
                'kode_mapel' => 'MUL-001',
                'nama_mapel' => 'Muatan Lokal',
                'kelompok_mapel' => 'pilihan',
            ])
            ->assertSessionHasErrors('kelompok_mapel');

        $this->assertDatabaseCount('mata_pelajarans', 0);

        $this->post(route('admin.mapel.store'), [
            'kode_mapel' => 'MUL-001',
            'nama_mapel' => 'Muatan Lokal',
        ])->assertSessionHasErrors('kelompok_mapel');
    }

    public function test_kepesantrenan_group_can_be_created_and_filtered(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        MataPelajaran::create([
            'kode_mapel' => 'BTQ',
            'nama_mapel' => 'BTQ',
            'kelompok_mapel' => 'kepesantrenan',
        ]);
        MataPelajaran::create([
            'kode_mapel' => 'MAT',
            'nama_mapel' => 'Matematika',
            'kelompok_mapel' => 'umum',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.mapel.index', ['kelompok_mapel' => 'kepesantrenan']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.kelompok_mapel', 'kepesantrenan')
                ->has('mataPelajarans.data', 1)
                ->where('mataPelajarans.data.0.nama_mapel', 'BTQ')
                ->has('mapelOptions', 1)
                ->where('mapelOptions.0.nama_mapel', 'Matematika'));

        $this->post(route('admin.mapel.store'), [
            'kode_mapel' => 'FIQ',
            'nama_mapel' => 'Fiqih',
            'kelompok_mapel' => 'kepesantrenan',
        ])->assertRedirectToRoute('admin.mapel.index');

        $this->assertDatabaseHas('mata_pelajarans', [
            'kode_mapel' => 'FIQ',
            'kelompok_mapel' => 'kepesantrenan',
        ]);
    }

    public function test_pesantren_report_order_and_kkm_are_saved_per_grade(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $nahwu = MapelPesantren::create([
            'kode_mapel' => 'NAH',
            'nama_mapel' => 'Nahwu',
            'kkm' => 72,
        ]);
        $btq = MapelPesantren::create([
            'kode_mapel' => 'BTQ',
            'nama_mapel' => 'BTQ',
            'kkm' => 75,
        ]);
        MapelPesantrenTingkat::create([
            'mapel_pesantren_id' => $nahwu->id,
            'tingkat' => 'X',
        ]);
        MapelPesantrenTingkat::create([
            'mapel_pesantren_id' => $btq->id,
            'tingkat' => 'X',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.kepesantrenan.rapor-urutan.update'), [
                'tingkat' => 'X',
                'mapel_ids' => [$btq->id, $nahwu->id],
                'mapel_kkm' => [
                    $btq->id => 80,
                    $nahwu->id => 68,
                ],
            ])
            ->assertRedirectToRoute('admin.mapel.index', ['tab' => 'urutan-rapor']);

        $this->assertDatabaseHas('mapel_pesantren_tingkat', [
            'mapel_pesantren_id' => $btq->id,
            'tingkat' => 'X',
            'urutan' => 1,
            'kkm' => 80,
        ]);
        $this->assertDatabaseHas('mapel_pesantren_tingkat', [
            'mapel_pesantren_id' => $nahwu->id,
            'tingkat' => 'X',
            'urutan' => 2,
            'kkm' => 68,
        ]);

        $this->get(route('admin.mapel.index', ['tab' => 'urutan-rapor']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pesantrenLevels.0.mata_pelajaran_ids', [
                    'pesantren-'.$btq->id,
                    'pesantren-'.$nahwu->id,
                ])
                ->where('pesantrenLevels.0.mata_pelajaran_kkm', [
                    'pesantren-'.$nahwu->id => 68,
                    'pesantren-'.$btq->id => 80,
                ]));
    }

    public function test_admin_can_update_the_kokurikuler_template_from_subject_management(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $template = 'Ananda menunjukkan capaian {predikat} dalam kegiatan kokurikuler.';

        $this->actingAs($admin)
            ->put(route('admin.mapel.template-kokurikuler.update'), [
                'template_kokurikuler' => $template,
            ])
            ->assertRedirectToRoute('admin.mapel.index', ['tab' => 'kokurikuler'])
            ->assertSessionHas('success', 'Templat deskripsi kokurikuler berhasil diperbarui.');

        $this->assertDatabaseHas('pengaturan_sekolahs', [
            'id' => 1,
            'template_kokurikuler' => $template,
        ]);

        $this->get(route('admin.mapel.index', ['tab' => 'kokurikuler']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Mapel/Index')
                ->where('activeTab', 'kokurikuler')
                ->where('templateKokurikuler', $template));
    }

    public function test_admin_can_save_and_view_subject_selection_and_order_per_concentration(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'RPL',
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);
        $concentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'PPLG',
            'nama_konsentrasi' => 'Pengembangan Perangkat Lunak dan Gim',
        ]);
        $otherConcentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'TKJ',
            'nama_konsentrasi' => 'Teknik Komputer dan Jaringan',
        ]);
        $firstSubject = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
            'kelompok_mapel' => 'umum',
        ]);
        $secondSubject = MataPelajaran::create([
            'kode_mapel' => 'BIN-001',
            'nama_mapel' => 'Bahasa Indonesia',
            'kelompok_mapel' => 'umum',
        ]);
        $otherConcentration->mataPelajarans()->attach($firstSubject->id, ['urutan' => 1]);

        $this->actingAs($admin)
            ->put(route('admin.mapel.urutan-rapor.update', $concentration), [
                'mapel_ids' => [$secondSubject->id, $firstSubject->id],
                'mapel_kkm' => [
                    $secondSubject->id => 82,
                    $firstSubject->id => 78,
                ],
            ])
            ->assertRedirectToRoute('admin.mapel.index', ['tab' => 'urutan-rapor'])
            ->assertSessionHas('success', 'Mata pelajaran rapor berhasil disimpan untuk konsentrasi keahlian.');

        $this->assertDatabaseHas('konsentrasi_keahlian_mata_pelajaran', [
            'konsentrasi_keahlian_id' => $concentration->id,
            'mata_pelajaran_id' => $secondSubject->id,
            'urutan' => 1,
            'kkm' => 82,
        ]);
        $this->assertDatabaseHas('konsentrasi_keahlian_mata_pelajaran', [
            'konsentrasi_keahlian_id' => $concentration->id,
            'mata_pelajaran_id' => $firstSubject->id,
            'urutan' => 2,
            'kkm' => 78,
        ]);

        $this->get(route('admin.mapel.index', ['tab' => 'urutan-rapor']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Mapel/Index')
                ->where('activeTab', 'urutan-rapor')
                ->where('konsentrasiKeahlians.0.mata_pelajaran_ids', [
                    $secondSubject->id,
                    $firstSubject->id,
                ])
                ->where('konsentrasiKeahlians.0.mata_pelajaran_kkm', [
                    $secondSubject->id => 82,
                    $firstSubject->id => 78,
                ])
                ->where('konsentrasiKeahlians.1.mata_pelajaran_ids', [$firstSubject->id]));
    }

    public function test_admin_can_save_and_view_subject_selection_for_class_x_programs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'TO',
            'nama_jurusan' => 'Teknik Otomotif',
        ]);
        $firstSubject = MataPelajaran::create([
            'kode_mapel' => 'OTO-001',
            'nama_mapel' => 'Dasar Otomotif',
            'kelompok_mapel' => 'kejuruan',
        ]);
        $secondSubject = MataPelajaran::create([
            'kode_mapel' => 'OTO-002',
            'nama_mapel' => 'Gambar Teknik',
            'kelompok_mapel' => 'kejuruan',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.mapel.urutan-rapor.program-kelas-x.update', $program), [
                'mapel_ids' => [$secondSubject->id, $firstSubject->id],
                'mapel_kkm' => [
                    $secondSubject->id => 88,
                    $firstSubject->id => 80,
                ],
            ])
            ->assertRedirectToRoute('admin.mapel.index', ['tab' => 'urutan-rapor'])
            ->assertSessionHas('success', 'Mata pelajaran rapor kelas X berhasil disimpan untuk program keahlian.');

        $this->assertDatabaseHas('program_keahlian_mata_pelajaran_kelas_x', [
            'program_keahlian_id' => $program->id,
            'mata_pelajaran_id' => $secondSubject->id,
            'urutan' => 1,
            'kkm' => 88,
        ]);
        $this->assertDatabaseHas('program_keahlian_mata_pelajaran_kelas_x', [
            'program_keahlian_id' => $program->id,
            'mata_pelajaran_id' => $firstSubject->id,
            'urutan' => 2,
        ]);

        $this->get(route('admin.mapel.index', ['tab' => 'urutan-rapor']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('programKeahlians.0.mata_pelajaran_ids', [
                    $secondSubject->id,
                    $firstSubject->id,
                ])
                ->where('programKeahlians.0.mata_pelajaran_kkm', [
                    $secondSubject->id => 88,
                    $firstSubject->id => 80,
                ]));
    }

    public function test_curriculum_role_can_manage_report_subjects_and_kkm_without_admin_access(): void
    {
        $user = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $user->id,
            'nip' => '19870031',
            'nama_lengkap' => 'Waka Kurikulum',
            'jabatan_kurikulum' => 'waka_kurikulum',
        ]);
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'RPL',
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);
        $concentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'PPLG',
            'nama_konsentrasi' => 'Pengembangan Perangkat Lunak dan Gim',
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
            'kelompok_mapel' => 'umum',
        ]);

        $this->actingAs($user)
            ->get(route('admin.mapel.index', ['tab' => 'urutan-rapor']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('isKurikulumManager', true)
                ->where('activeTab', 'urutan-rapor'));

        $this->actingAs($user)
            ->put(route('admin.mapel.urutan-rapor.update', $concentration), [
                'mapel_ids' => [$subject->id],
                'mapel_kkm' => [$subject->id => 85],
            ])
            ->assertRedirectToRoute('admin.mapel.index', ['tab' => 'urutan-rapor']);

        $this->assertDatabaseHas('konsentrasi_keahlian_mata_pelajaran', [
            'konsentrasi_keahlian_id' => $concentration->id,
            'mata_pelajaran_id' => $subject->id,
            'kkm' => 85,
        ]);

        $this->actingAs($user)
            ->get(route('admin.guru.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.kepesantrenan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Kepesantrenan/Index')
                ->where('isKurikulumManager', true));

        $this->actingAs($user)
            ->post(route('admin.kepesantrenan.penugasan.store'), [])
            ->assertForbidden();
    }

    public function test_admin_cannot_save_duplicate_subjects_in_a_concentration_report_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'RPL',
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);
        $concentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'PPLG',
            'nama_konsentrasi' => 'Pengembangan Perangkat Lunak dan Gim',
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
            'kelompok_mapel' => 'umum',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.mapel.urutan-rapor.update', $concentration), [
                'mapel_ids' => [$subject->id, $subject->id],
            ])
            ->assertSessionHasErrors([
                'mapel_ids.1' => 'Mata pelajaran tidak boleh dipilih lebih dari satu kali.',
            ]);

        $this->assertDatabaseCount('konsentrasi_keahlian_mata_pelajaran', 0);
    }

    public function test_guests_and_non_admins_cannot_update_concentration_report_subjects(): void
    {
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'RPL',
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);
        $concentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'PPLG',
            'nama_konsentrasi' => 'Pengembangan Perangkat Lunak dan Gim',
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
            'kelompok_mapel' => 'umum',
        ]);
        $payload = ['mapel_ids' => [$subject->id]];
        $url = route('admin.mapel.urutan-rapor.update', $concentration);

        $this->put($url, $payload)
            ->assertRedirectToRoute('login');

        $this->actingAs(User::factory()->create(['role' => 'siswa']))
            ->put($url, $payload)
            ->assertForbidden();

        $this->assertDatabaseCount('konsentrasi_keahlian_mata_pelajaran', 0);
    }

    public function test_guests_and_non_admins_cannot_update_class_x_program_report_subjects(): void
    {
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'TO',
            'nama_jurusan' => 'Teknik Otomotif',
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'OTO-001',
            'nama_mapel' => 'Dasar Otomotif',
            'kelompok_mapel' => 'kejuruan',
        ]);
        $payload = ['mapel_ids' => [$subject->id]];
        $url = route('admin.mapel.urutan-rapor.program-kelas-x.update', $program);

        $this->put($url, $payload)
            ->assertRedirectToRoute('login');

        $this->actingAs(User::factory()->create(['role' => 'siswa']))
            ->put($url, $payload)
            ->assertForbidden();

        $this->assertDatabaseCount('program_keahlian_mata_pelajaran_kelas_x', 0);
    }

    public function test_subject_cannot_be_deleted_while_used_by_a_concentration_report_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'RPL',
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ]);
        $concentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'PPLG',
            'nama_konsentrasi' => 'Pengembangan Perangkat Lunak dan Gim',
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
            'kelompok_mapel' => 'umum',
        ]);
        $concentration->mataPelajarans()->attach($subject->id, ['urutan' => 1]);

        $this->actingAs($admin)
            ->from(route('admin.mapel.index'))
            ->delete(route('admin.mapel.destroy', $subject))
            ->assertRedirectToRoute('admin.mapel.index')
            ->assertSessionHas(
                'error',
                'Mata pelajaran tidak dapat dihapus karena masih digunakan oleh jadwal, penugasan mengajar, ujian, nilai, atau pengaturan urutan rapor.',
            );

        $this->assertModelExists($subject);
    }

    public function test_subject_cannot_be_deleted_while_used_by_a_class_x_program_report_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'TO',
            'nama_jurusan' => 'Teknik Otomotif',
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'OTO-001',
            'nama_mapel' => 'Dasar Otomotif',
            'kelompok_mapel' => 'kejuruan',
        ]);
        $program->mataPelajaranRaporKelasX()->attach($subject->id, ['urutan' => 1]);

        $this->actingAs($admin)
            ->from(route('admin.mapel.index'))
            ->delete(route('admin.mapel.destroy', $subject))
            ->assertRedirectToRoute('admin.mapel.index')
            ->assertSessionHas(
                'error',
                'Mata pelajaran tidak dapat dihapus karena masih digunakan oleh jadwal, penugasan mengajar, ujian, nilai, atau pengaturan urutan rapor.',
            );

        $this->assertModelExists($subject);
    }

    public function test_kokurikuler_template_rejects_values_longer_than_5000_characters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $settings = PengaturanSekolah::query()->findOrFail(1);

        $this->actingAs($admin)
            ->put(route('admin.mapel.template-kokurikuler.update'), [
                'template_kokurikuler' => str_repeat('a', 5001),
            ])
            ->assertSessionHasErrors([
                'template_kokurikuler' => 'Templat deskripsi kokurikuler tidak boleh lebih dari 5000 karakter.',
            ]);

        $this->assertSame(null, $settings->fresh()->template_kokurikuler);
    }

    public function test_kokurikuler_template_must_be_included_in_the_update_request(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $settings = PengaturanSekolah::query()->findOrFail(1);

        $this->actingAs($admin)
            ->put(route('admin.mapel.template-kokurikuler.update'), [])
            ->assertSessionHasErrors([
                'template_kokurikuler' => 'Kolom templat kokurikuler wajib dikirim.',
            ]);

        $this->assertSame(null, $settings->fresh()->template_kokurikuler);
    }

    public function test_subject_cannot_be_deleted_while_used_by_a_schedule(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $subject = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);
        $guruUser = User::factory()->create(['role' => 'guru']);
        $guru = Guru::create([
            'user_id' => $guruUser->id,
            'nip' => 'GURU-004',
            'nama_lengkap' => 'Guru Matematika',
            'is_wali_kelas' => false,
        ]);
        $kelas = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'X IPA 1',
            'tingkat' => 10,
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $subject->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '09:00:00',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.mapel.index'))
            ->delete(route('admin.mapel.destroy', $subject))
            ->assertRedirectToRoute('admin.mapel.index')
            ->assertSessionHas(
                'error',
                'Mata pelajaran tidak dapat dihapus karena masih digunakan oleh jadwal, penugasan mengajar, ujian, nilai, atau pengaturan urutan rapor.',
            );

        $this->assertModelExists($subject);
    }

    public function test_guest_and_non_admin_cannot_access_subject_management(): void
    {
        $this->get(route('admin.mapel.index'))
            ->assertRedirectToRoute('login');

        $this->put(route('admin.mapel.template-kokurikuler.update'), [
            'template_kokurikuler' => 'Tidak diizinkan',
        ])->assertRedirectToRoute('login');

        $siswa = User::factory()->create(['role' => 'siswa']);

        $this->actingAs($siswa)
            ->get(route('admin.mapel.index'))
            ->assertForbidden();

        $this->put(route('admin.mapel.template-kokurikuler.update'), [
            'template_kokurikuler' => 'Tidak diizinkan',
        ])->assertForbidden();

        $this->post(route('admin.mapel.store'), [])
            ->assertForbidden();

        $this->assertDatabaseCount('mata_pelajarans', 0);
    }
}
