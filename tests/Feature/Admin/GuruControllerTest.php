<?php

namespace Tests\Feature\Admin;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\MataPelajaran;
use App\Models\ProgramKeahlian;
use App\Models\TahunAjaran;
use App\Models\TugasMengajar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class GuruControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_assign_and_clear_waka_kesiswaan_access_for_a_teacher(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $teacher->id,
            'nip' => '19870039',
            'nama_lengkap' => 'Guru Waka Kesiswaan',
            'is_wali_kelas' => false,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.guru.penugasan-waka-kesiswaan.update'), [
                'user_id' => $teacher->id,
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false))
            ->assertSessionHas('success', 'Penugasan Waka Kesiswaan berhasil diperbarui.');

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'role' => 'waka_kesiswaan',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.guru.penugasan-waka-kesiswaan.update'), [
                'user_id' => null,
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false));

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'role' => 'guru',
        ]);
    }

    public function test_admin_can_assign_and_clear_kepala_sekolah_access_for_a_teacher(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $guru = Guru::create([
            'user_id' => $teacher->id,
            'nip' => '19870043',
            'nama_lengkap' => 'Guru Kepala Sekolah',
            'is_wali_kelas' => false,
        ]);
        $this->withoutVite();

        $this->actingAs($admin)
            ->get(route('admin.guru.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kepalaSekolahUserId', null)
                ->where('kepalaSekolahGuruOptions.0.id', $teacher->id)
                ->where('kepalaSekolahGuruOptions.0.nama_lengkap', $guru->nama_lengkap));

        $this->actingAs($admin)
            ->put(route('admin.guru.penugasan-kepala-sekolah.update'), [
                'user_id' => $teacher->id,
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false))
            ->assertSessionHas('success', 'Penugasan Kepala Sekolah berhasil diperbarui.');

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'role' => 'kepala_sekolah',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.guru.penugasan-kepala-sekolah.update'), [
                'user_id' => null,
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false));

        $this->assertDatabaseHas('users', [
            'id' => $teacher->id,
            'role' => 'guru',
        ]);
    }

    public function test_admin_can_assign_multiple_kaprog_concentrations_and_replace_an_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $firstTeacher = User::factory()->create(['role' => 'guru']);
        $secondTeacher = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $firstTeacher->id,
            'nip' => '19870040',
            'nama_lengkap' => 'Kaprog Pertama',
            'is_wali_kelas' => false,
        ]);
        Guru::create([
            'user_id' => $secondTeacher->id,
            'nip' => '19870041',
            'nama_lengkap' => 'Kaprog Kedua',
            'is_wali_kelas' => false,
        ]);
        $concentrations = $this->createKaprogConcentrations();
        $assignments = [
            ['konsentrasi_keahlian_id' => $concentrations['FI'], 'user_id' => $firstTeacher->id],
            ['konsentrasi_keahlian_id' => $concentrations['AK'], 'user_id' => $firstTeacher->id],
            ['konsentrasi_keahlian_id' => $concentrations['TKR'], 'user_id' => $secondTeacher->id],
            ['konsentrasi_keahlian_id' => $concentrations['TSM'], 'user_id' => null],
        ];

        $this->withoutVite();
        $this->actingAs($admin)
            ->get(route('admin.guru.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Guru/Index')
                ->has('kaprogConcentrations', 4)
                ->where('kaprogConcentrations.0.kode', 'FI')
                ->has('kaprogGuruOptions', 2));

        $this->actingAs($admin)
            ->put(route('admin.guru.penugasan-kaprog.update'), [
                'kaprog_assignments' => $assignments,
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false))
            ->assertSessionHas('success', 'Penugasan Kaprog konsentrasi berhasil diperbarui.');

        $this->assertDatabaseCount('penugasan_kaprog_konsentrasis', 3);
        $this->assertDatabaseHas('penugasan_kaprog_konsentrasis', [
            'konsentrasi_keahlian_id' => $concentrations['FI'],
            'user_id' => $firstTeacher->id,
        ]);
        $this->assertDatabaseHas('penugasan_kaprog_konsentrasis', [
            'konsentrasi_keahlian_id' => $concentrations['AK'],
            'user_id' => $firstTeacher->id,
        ]);

        $assignments[2]['user_id'] = $firstTeacher->id;
        $this->actingAs($admin)
            ->put(route('admin.guru.penugasan-kaprog.update'), [
                'kaprog_assignments' => $assignments,
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false));

        $this->assertDatabaseCount('penugasan_kaprog_konsentrasis', 3);
        $this->assertDatabaseHas('penugasan_kaprog_konsentrasis', [
            'konsentrasi_keahlian_id' => $concentrations['TKR'],
            'user_id' => $firstTeacher->id,
        ]);
    }

    public function test_admin_can_assign_kaprog_using_existing_kk_concentration_codes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'guru']);
        Guru::create([
            'user_id' => $teacher->id,
            'nip' => '19870042',
            'nama_lengkap' => 'Kaprog Konsentrasi',
            'is_wali_kelas' => false,
        ]);
        $programs = [
            [
                'kode_jurusan' => 'P002',
                'nama_jurusan' => 'Akuntansi dan Keuangan Lembaga',
                'kode_konsentrasi' => 'KK03',
                'nama_konsentrasi' => 'Akuntansi',
            ],
            [
                'kode_jurusan' => 'P001',
                'nama_jurusan' => 'Teknik Otomotif',
                'kode_konsentrasi' => 'KK01',
                'nama_konsentrasi' => 'Teknik Kendaraan Ringan',
            ],
            [
                'kode_jurusan' => 'P003',
                'nama_jurusan' => 'Teknologi Farmasi',
                'kode_konsentrasi' => 'KK04',
                'nama_konsentrasi' => 'Farmasi Industri',
            ],
        ];
        $concentrationIds = [];

        foreach ($programs as $programData) {
            $program = ProgramKeahlian::create([
                'kode_jurusan' => $programData['kode_jurusan'],
                'nama_jurusan' => $programData['nama_jurusan'],
            ]);
            $concentrationIds[] = $program->konsentrasiKeahlians()->create([
                'kode_konsentrasi' => $programData['kode_konsentrasi'],
                'nama_konsentrasi' => $programData['nama_konsentrasi'],
            ])->id;
        }

        $motorProgram = ProgramKeahlian::create([
            'kode_jurusan' => 'P004',
            'nama_jurusan' => 'Teknik Sepeda Motor',
        ]);
        $concentrationIds[] = $motorProgram->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'KK02',
            'nama_konsentrasi' => 'Teknik Sepeda Motor',
        ])->id;

        $this->withoutVite();
        $this->actingAs($admin)
            ->get(route('admin.guru.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Guru/Index')
                ->has('kaprogConcentrations', 4)
                ->where('kaprogConcentrations.0.kode', 'KK03')
                ->where('kaprogConcentrations.1.kode', 'KK01')
                ->where('kaprogConcentrations.2.kode', 'KK04')
                ->where('kaprogConcentrations.3.kode', 'KK02'));

        $this->actingAs($admin)
            ->put(route('admin.guru.penugasan-kaprog.update'), [
                'kaprog_assignments' => array_map(
                    fn (int $id): array => [
                        'konsentrasi_keahlian_id' => $id,
                        'user_id' => $teacher->id,
                    ],
                    $concentrationIds,
                ),
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false))
            ->assertSessionHas('success', 'Penugasan Kaprog konsentrasi berhasil diperbarui.');

        $this->assertDatabaseCount('penugasan_kaprog_konsentrasis', 4);
        foreach ($concentrationIds as $concentrationId) {
            $this->assertDatabaseHas('penugasan_kaprog_konsentrasis', [
                'konsentrasi_keahlian_id' => $concentrationId,
                'user_id' => $teacher->id,
            ]);
        }
    }

    public function test_admin_must_submit_all_four_allowed_kaprog_concentrations(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $concentrations = $this->createKaprogConcentrations();

        $this->actingAs($admin)
            ->from(route('admin.guru.index'))
            ->put(route('admin.guru.penugasan-kaprog.update'), [
                'kaprog_assignments' => [
                    ['konsentrasi_keahlian_id' => $concentrations['FI'], 'user_id' => null],
                    ['konsentrasi_keahlian_id' => $concentrations['AK'], 'user_id' => null],
                    ['konsentrasi_keahlian_id' => $concentrations['TKR'], 'user_id' => null],
                ],
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false))
            ->assertSessionHasErrors('kaprog_assignments');

        $this->assertDatabaseCount('penugasan_kaprog_konsentrasis', 0);
    }

    public function test_admin_cannot_assign_a_kaprog_to_an_unsupported_concentration(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $concentrations = $this->createKaprogConcentrations();
        $program = ProgramKeahlian::query()->firstOrFail();
        $unsupportedConcentration = KonsentrasiKeahlian::create([
            'program_keahlian_id' => $program->id,
            'kode_konsentrasi' => 'PPLG',
            'nama_konsentrasi' => 'Pengembangan Perangkat Lunak dan Gim',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.guru.index'))
            ->put(route('admin.guru.penugasan-kaprog.update'), [
                'kaprog_assignments' => [
                    ['konsentrasi_keahlian_id' => $unsupportedConcentration->id, 'user_id' => null],
                    ['konsentrasi_keahlian_id' => $concentrations['AK'], 'user_id' => null],
                    ['konsentrasi_keahlian_id' => $concentrations['TKR'], 'user_id' => null],
                    ['konsentrasi_keahlian_id' => $concentrations['TSM'], 'user_id' => null],
                ],
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false))
            ->assertSessionHasErrors('kaprog_assignments.0.konsentrasi_keahlian_id');

        $this->assertDatabaseCount('penugasan_kaprog_konsentrasis', 0);
    }

    public function test_admin_can_create_update_and_delete_a_teacher_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.guru.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Guru/Index'));

        $createResponse = $this->actingAs($admin)
            ->post(route('admin.guru.store'), [
                'nip' => '19870001',
                'kode_guru' => 'GR-01',
                'nama_lengkap' => 'Dewi Puspita, S.T., M.Pd.',
                'username' => 'dewi.puspita',
                'no_wa' => '081234567890',
                'is_wali_kelas' => true,
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false));

        $guru = Guru::query()->where('nip', '19870001')->firstOrFail();
        $user = $guru->user;

        $this->assertSame('guru', $user->role);
        $this->assertSame('dewi.puspita', $user->username);
        $this->assertSame('GR-01', $guru->kode_guru);
        $this->assertSame('Dewi Puspita, S.T., M.Pd.', $user->name);
        $this->assertNull($user->email);
        $this->assertTrue($guru->is_wali_kelas);
        $temporaryPassword = $createResponse->getSession()->get('temporary_credentials')[0]['password'];
        $this->assertMatchesRegularExpression('/\A(?=.*[A-HJ-NP-Za-hj-km-np-z])(?=.*[2-9])[A-HJ-NP-Za-hj-km-np-z2-9]{8}\z/', $temporaryPassword);
        $this->assertTrue(Hash::check($temporaryPassword, $user->password));
        $this->assertTrue($user->must_change_password);
        $this->assertNotNull($user->email_verified_at);

        $this->actingAs($admin)
            ->get(route('admin.guru.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.temporaryCredentials.0.password', $temporaryPassword));

        $this->actingAs($admin)
            ->get(route('admin.guru.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.temporaryCredentials', null));

        $user->forceFill(['must_change_password' => false])->save();

        $this->actingAs($admin)
            ->put(route('admin.guru.update', $guru), [
                'nip' => '19870002',
                'kode_guru' => 'GR-02',
                'nama_lengkap' => 'Dewi Puspita Baru, S.Pd.',
                'username' => 'dewi.guru',
                'email' => 'dewi.baru@sekolah.sch.id',
                'no_wa' => '081234567891',
                'password' => 'teacher-secret-2026',
                'is_wali_kelas' => false,
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false));

        $guru->refresh();
        $user->refresh();
        $this->assertSame('19870002', $guru->nip);
        $this->assertSame('GR-02', $guru->kode_guru);
        $this->assertFalse($guru->is_wali_kelas);
        $this->assertSame('dewi.guru', $user->username);
        $this->assertSame('Dewi Puspita Baru, S.Pd.', $user->name);
        $this->assertSame('dewi.baru@sekolah.sch.id', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('teacher-secret-2026', $user->password));
        $this->assertTrue($user->must_change_password);

        $this->actingAs($admin)
            ->delete(route('admin.guru.destroy', $guru))
            ->assertRedirect(route('admin.guru.index', absolute: false));

        $this->assertDatabaseMissing('gurus', ['id' => $guru->id]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_can_import_teachers_with_generated_temporary_credentials(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $headers = ['niky', 'nama_lengkap', 'email', 'no_wa', 'is_wali_kelas', 'nama_kelas_wali', 'kode_guru'];
        $file = $this->xlsxUpload($headers, [
            ['19870099', 'Guru Impor', '', '', 'tidak', '', 'GR-99'],
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.guru.import'), ['file' => $file])
            ->assertRedirect(route('admin.guru.index', absolute: false));

        $credentials = $response->getSession()->get('temporary_credentials');
        $this->assertCount(1, $credentials);
        $this->assertSame('Guru Impor', $credentials[0]['name']);
        $this->assertMatchesRegularExpression('/\A(?=.*[A-HJ-NP-Za-hj-km-np-z])(?=.*[2-9])[A-HJ-NP-Za-hj-km-np-z2-9]{8}\z/', $credentials[0]['password']);

        $teacher = User::query()->where('username', $credentials[0]['username'])->firstOrFail();
        $this->assertTrue(Hash::check($credentials[0]['password'], $teacher->password));
        $this->assertTrue($teacher->must_change_password);

        $this->actingAs($admin)
            ->get(route('admin.guru.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.temporaryCredentials.0.password', $credentials[0]['password']));
    }

    public function test_admin_cannot_assign_a_username_already_used_by_another_teacher(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.guru.store'), [
                'nip' => '19870020',
                'nama_lengkap' => 'Dewi Puspita',
                'username' => 'dewi.puspita',
                'password' => 'password-pertama',
                'is_wali_kelas' => false,
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false));

        $this->actingAs($admin)
            ->from(route('admin.guru.index'))
            ->post(route('admin.guru.store'), [
                'nip' => '19870021',
                'nama_lengkap' => 'Guru Dengan Username Sama',
                'username' => 'dewi.puspita',
                'password' => 'password-kedua',
                'is_wali_kelas' => false,
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false))
            ->assertSessionHasErrors([
                'username' => 'Username sudah digunakan.',
            ]);

        $this->assertDatabaseCount('gurus', 1);
        $this->assertDatabaseHas('users', ['username' => 'dewi.puspita']);
    }

    public function test_admin_cannot_use_a_sixteen_digit_username_that_would_be_treated_as_a_nik(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.guru.index'))
            ->post(route('admin.guru.store'), [
                'nip' => '19870023',
                'nama_lengkap' => 'Guru Pengguna NIK',
                'username' => '1234567890123456',
                'password' => 'teacher-secret-2026',
                'is_wali_kelas' => false,
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false))
            ->assertSessionHasErrors([
                'username' => 'Username tidak boleh berupa 16 digit angka karena akan dianggap sebagai NIK.',
            ]);

        $this->assertDatabaseCount('gurus', 0);
    }

    public function test_migration_shortens_existing_teacher_usernames_without_changing_other_accounts(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'username' => 'ACHMAD.SYAFIIQUNNAJA',
        ]);
        $teacher = User::factory()->create([
            'role' => 'guru',
            'name' => 'Achmad Syafiiqunnaja, S.T., M.Pd.',
            'username' => 'achmad.syafiiqunnaja.s.t.m.pd',
            'password' => 'secure-password',
            'must_change_password' => false,
        ]);
        Guru::create([
            'user_id' => $teacher->id,
            'nip' => '19870022',
            'nama_lengkap' => 'Achmad Syafiiqunnaja, S.T., M.Pd.',
            'is_wali_kelas' => false,
        ]);

        $migration = require database_path('migrations/2026_11_27_184234_update_teacher_usernames_without_titles.php');
        $migration->up();

        $teacher->refresh();
        $admin->refresh();
        $this->assertSame('achmad.syafiiqunnaja.2', $teacher->username);
        $this->assertTrue(Hash::check('secure-password', $teacher->password));
        $this->assertFalse($teacher->must_change_password);
        $this->assertSame('ACHMAD.SYAFIIQUNNAJA', $admin->username);
    }

    public function test_admin_can_reset_all_teacher_passwords_and_open_a_no_cache_credentials_printout(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        for ($index = 1; $index <= 12; $index++) {
            $name = $index === 1
                ? 'Guru <script>alert(1)</script>'
                : 'Guru Akun '.$index;
            $teacher = User::factory()->create([
                'role' => 'guru',
                'name' => $name,
                'username' => 'guru.'.$index,
                'password' => 'old-password',
                'must_change_password' => false,
            ]);

            Guru::create([
                'user_id' => $teacher->id,
                'nip' => '19870'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'nama_lengkap' => $name,
                'is_wali_kelas' => false,
            ]);
        }

        $response = $this->actingAs($admin)
            ->post(route('admin.guru.credentials-pdf'))
            ->assertOk()
            ->assertViewIs('admin.guru.credentials-pdf')
            ->assertSee('Simpan ke PDF / Cetak')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);

        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);
        $response->assertViewHas('credentials', function (array $credentials) use ($response): bool {
            $this->assertCount(12, $credentials);
            $passwords = [];

            foreach ($credentials as $credential) {
                $teacher = User::query()->where('username', $credential['username'])->firstOrFail();

                $this->assertMatchesRegularExpression('/\A(?=.*[A-HJ-NP-Za-hj-km-np-z])(?=.*[2-9])[A-HJ-NP-Za-hj-km-np-z2-9]{8}\z/', $credential['password']);
                $this->assertTrue(Hash::check($credential['password'], $teacher->password));
                $this->assertTrue($teacher->must_change_password);
                $this->assertNotSame($credential['password'], $teacher->password);
                $response->assertSee($credential['password']);
                $passwords[] = $credential['password'];
            }

            $this->assertCount(12, array_unique($passwords));

            return true;
        });
    }

    public function test_non_admin_cannot_manage_teacher_accounts(): void
    {
        $guru = User::factory()->create([
            'role' => 'guru',
            'password' => 'old-password',
        ]);
        $guruProfile = Guru::create([
            'user_id' => $guru->id,
            'nip' => '19870003',
            'nama_lengkap' => 'Guru Penguji',
            'is_wali_kelas' => false,
        ]);

        $this->actingAs($guru)
            ->get(route('admin.guru.index'))
            ->assertForbidden();

        $this->actingAs($guru)
            ->patch(route('admin.guru.reset-password', $guruProfile))
            ->assertForbidden();

        $this->actingAs($guru)
            ->post(route('admin.guru.credentials-pdf'))
            ->assertForbidden();

        $this->actingAs($guru)
            ->put(route('admin.guru.penugasan-kaprog.update'), [])
            ->assertForbidden();

        $this->assertFalse(Hash::check('password', $guru->refresh()->password));
    }

    public function test_admin_cannot_delete_a_teacher_with_teaching_assignments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacherUser = User::factory()->create(['role' => 'guru']);
        $guru = Guru::create([
            'user_id' => $teacherUser->id,
            'nip' => '19870006',
            'nama_lengkap' => 'Guru dengan Penugasan',
            'is_wali_kelas' => false,
        ]);
        $tahunAjaran = TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
        $kelas = Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => 'X IPA 1',
            'tingkat' => 10,
        ]);
        $mapel = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);
        TugasMengajar::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'guru_id' => $guru->id,
            'kelas_id' => $kelas->id,
            'mapel_id' => $mapel->id,
            'jp_per_minggu' => 4,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.guru.index'))
            ->delete(route('admin.guru.destroy', $guru))
            ->assertRedirect(route('admin.guru.index', absolute: false))
            ->assertSessionHas(
                'error',
                'Guru tidak dapat dihapus karena masih memiliki jadwal, penugasan mengajar, ujian, atau kelas wali.',
            );

        $this->assertDatabaseHas('gurus', ['id' => $guru->id]);
        $this->assertDatabaseHas('users', ['id' => $teacherUser->id]);
    }

    public function test_admin_can_reset_teacher_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create([
            'role' => 'guru',
            'password' => 'old-password',
        ]);
        $guru = Guru::create([
            'user_id' => $teacher->id,
            'nip' => '19870004',
            'nama_lengkap' => 'Guru Uji',
            'is_wali_kelas' => false,
        ]);

        $response = $this->actingAs($admin)
            ->patch(route('admin.guru.reset-password', $guru))
            ->assertRedirect(route('admin.guru.index', absolute: false))
            ->assertSessionHas(
                'success',
                'Password sementara berhasil dibuat dan wajib diganti saat login berikutnya.',
            )
            ->assertSessionHas('temporary_password_teacher')
            ->assertSessionHas('temporary_password_teacher_guru', $guru->id);

        $teacher->refresh();
        $temporaryPassword = $response->getSession()->get('temporary_password_teacher');
        $this->assertMatchesRegularExpression('/\A(?=.*[A-HJ-NP-Za-hj-km-np-z])(?=.*[2-9])[A-HJ-NP-Za-hj-km-np-z2-9]{8}\z/', $temporaryPassword);
        $this->assertTrue(Hash::check($temporaryPassword, $teacher->password));
        $this->assertFalse(Hash::check('old-password', $teacher->password));
        $this->assertTrue($teacher->must_change_password);

        $this->actingAs($admin)
            ->get(route('admin.guru.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.temporaryPasswordTeacher', $temporaryPassword)
                ->where('flash.temporaryPasswordTeacherGuru', $guru->id));

        $this->actingAs($admin)
            ->get(route('admin.guru.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.temporaryPasswordTeacher', null)
                ->where('flash.temporaryPasswordTeacherGuru', null));
    }

    public function test_guest_is_redirected_from_teacher_password_reset(): void
    {
        $teacher = User::factory()->create([
            'role' => 'guru',
            'password' => 'old-password',
        ]);
        $guru = Guru::create([
            'user_id' => $teacher->id,
            'nip' => '19870005',
            'nama_lengkap' => 'Guru Uji',
            'is_wali_kelas' => false,
        ]);

        $this->patch(route('admin.guru.reset-password', $guru))
            ->assertRedirect(route('login'));

        $this->post(route('admin.guru.credentials-pdf'))
            ->assertRedirect(route('login'));

        $this->assertFalse(Hash::check('password', $teacher->refresh()->password));
    }

    /**
     * @return array<string, int>
     */
    private function createKaprogConcentrations(): array
    {
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'TO',
            'nama_jurusan' => 'Teknik Otomotif',
        ]);
        $concentrations = [];

        foreach ([
            'FI' => 'Farmasi Industri',
            'AK' => 'Akuntansi dan Keuangan Lembaga',
            'TKR' => 'Teknik Kendaraan Ringan',
            'TSM' => 'Teknik Sepeda Motor',
        ] as $code => $name) {
            $concentration = $program->konsentrasiKeahlians()->create([
                'kode_konsentrasi' => $code,
                'nama_konsentrasi' => $name,
            ]);
            $concentrations[$code] = $concentration->id;
        }

        return $concentrations;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string>>  $rows
     */
    private function xlsxUpload(array $headers, array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headers, null, 'A1');

        foreach ($rows as $index => $row) {
            $sheet->fromArray($row, null, 'A'.($index + 2));
        }

        ob_start();
        (new Xlsx($spreadsheet))->save('php://output');
        $content = ob_get_clean();
        $spreadsheet->disconnectWorksheets();

        return UploadedFile::fake()
            ->createWithContent('teachers.xlsx', $content)
            ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
