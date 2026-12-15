<?php

namespace Tests\Feature\Admin;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Nilai;
use App\Models\ProgramKeahlian;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SiswaControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_an_active_student_account(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = $this->createKelas('X IPA 1');
        $kelasLain = $this->createKelas('X IPA 2');

        $this->actingAs($admin)
            ->get(route('admin.siswa.index', ['kelas_id' => $kelas->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Siswa/Index')
                ->where('filters.kelas_id', (string) $kelas->id));

        $createResponse = $this->actingAs($admin)
            ->post(route('admin.siswa.store'), [
                'nik' => '0012345678901001',
                'nisn' => '1000000001',
                'nama_lengkap' => 'Rani Putri',
                'email' => '',
                'kelas_id' => $kelas->id,
                'no_wa_wali' => '081234567890',
                'nis' => 'SMK-1001',
                'tempat_lahir' => 'Cilacap',
                'tanggal_lahir' => '2010-01-15',
                'jenis_kelamin' => 'P',
                'tipe_program' => 'reguler',
            ])
            ->assertRedirect(route('admin.siswa.index', absolute: false));

        $siswa = Siswa::query()->where('nisn', '1000000001')->firstOrFail();
        $user = $siswa->user;

        $this->assertSame('siswa', $user->role);
        $this->assertSame('rani.p', $user->username);
        $this->assertSame('0012345678901001', $user->nik);
        $this->assertNull($user->email);
        $this->assertSame('aktif', $siswa->status_siswa);
        $temporaryPassword = $createResponse->getSession()->get('temporary_credentials')[0]['password'];
        $this->assertMatchesRegularExpression('/\A(?=.*[A-HJ-NP-Za-hj-km-np-z])(?=.*[2-9])[A-HJ-NP-Za-hj-km-np-z2-9]{8}\z/', $temporaryPassword);
        $this->assertTrue(Hash::check($temporaryPassword, $user->password));
        $this->assertTrue($user->must_change_password);

        $this->actingAs($admin)
            ->get(route('admin.siswa.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.temporaryCredentials.0.password', $temporaryPassword));

        $this->actingAs($admin)
            ->get(route('admin.siswa.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('siswas.data.0.user.nik', '0012345678901001'));

        $this->actingAs($admin)
            ->post(route('admin.siswa.update', $siswa), [
                '_method' => 'put',
                'nik' => '',
                'nisn' => '1000000002',
                'nama_lengkap' => 'Rani Putri Baru',
                'email' => '',
                'password' => '',
                'kelas_id' => $kelasLain->id,
                'no_wa_wali' => '081234567891',
                'nis' => 'SMK-1002',
                'alamat_murid' => 'Jl. Pendidikan',
                'status_keluarga' => 'Anak Kandung',
                'anak_ke' => '2',
                'telepon_rumah' => '0282-123456',
                'diterima_di_kelas' => 'X IPA 2',
                'tanggal_diterima' => '2026-07-15',
                'alamat_ortu' => 'Jl. Orang Tua',
                'telepon_ortu' => '081111111111',
                'pekerjaan_ayah' => 'Petani',
                'pekerjaan_ibu' => 'Guru',
                'nama_wali' => 'Wali Murid',
                'alamat_wali' => 'Jl. Wali',
                'telepon_wali' => '082222222222',
                'pekerjaan_wali' => 'Wiraswasta',
                'foto_siswa' => UploadedFile::fake()->image('foto.jpg', 300, 400),
            ])
            ->assertRedirect(route('admin.siswa.index', absolute: false));

        $siswa->refresh();
        $this->assertSame('1000000002', $siswa->nisn);
        $this->assertSame('0012345678901001', $user->refresh()->nik);
        $this->assertNull($user->email);
        $this->assertSame('Rani Putri Baru', $siswa->nama_lengkap);
        $this->assertSame($kelasLain->id, $siswa->kelas_id);
        $this->assertSame('081234567891', $siswa->no_wa_wali);
        $this->assertSame('SMK-1002', $siswa->nis);
        $this->assertSame('Jl. Pendidikan', $siswa->alamat_murid);
        $this->assertSame('Anak Kandung', $siswa->status_keluarga);
        $this->assertSame(2, $siswa->anak_ke);
        $this->assertSame('0282-123456', $siswa->telepon_rumah);
        $this->assertSame('X IPA 2', $siswa->diterima_di_kelas);
        $this->assertSame('2026-07-15', $siswa->tanggal_diterima->format('Y-m-d'));
        $this->assertSame('Jl. Orang Tua', $siswa->alamat_ortu);
        $this->assertSame('081111111111', $siswa->telepon_ortu);
        $this->assertSame('Petani', $siswa->pekerjaan_ayah);
        $this->assertSame('Guru', $siswa->pekerjaan_ibu);
        $this->assertSame('Wali Murid', $siswa->nama_wali);
        $this->assertSame('Jl. Wali', $siswa->alamat_wali);
        $this->assertSame('082222222222', $siswa->telepon_wali);
        $this->assertSame('Wiraswasta', $siswa->pekerjaan_wali);
        $this->assertNotNull($siswa->foto_siswa_path);
        Storage::disk('public')->assertExists($siswa->foto_siswa_path);

        $tagihan = $siswa->tagihans()->create([
            'judul_tagihan' => 'Tagihan SPP',
            'nominal' => 100000,
            'jatuh_tempo' => '2026-12-31',
        ]);
        $mapel = MataPelajaran::create([
            'kode_mapel' => 'MAT-DELETE',
            'nama_mapel' => 'Matematika',
        ]);
        $nilai = Nilai::create([
            'tahun_ajaran_id' => $kelasLain->tahun_ajaran_id,
            'siswa_id' => $siswa->id,
            'mapel_id' => $mapel->id,
            'nilai_tugas' => 80,
            'nilai_uts' => 80,
            'nilai_uas' => 80,
            'nilai_akhir' => 80,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.siswa.destroy', $siswa))
            ->assertRedirect(route('admin.siswa.index', absolute: false));

        $this->assertDatabaseMissing('siswas', ['id' => $siswa->id]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('tagihans', ['id' => $tagihan->id]);
        $this->assertDatabaseMissing('nilais', ['id' => $nilai->id]);
        Storage::disk('public')->assertMissing($siswa->foto_siswa_path);
    }

    public function test_admin_can_download_an_excel_export_for_all_students_matching_current_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $selectedClass = $this->createKelas('X IPA Export');
        $otherClass = $this->createKelas('X IPA Other');

        foreach (range(1, 11) as $index) {
            $user = User::factory()->create([
                'role' => 'siswa',
                'nik' => $index === 1 ? '0012345678901001' : null,
            ]);
            Siswa::create([
                'user_id' => $user->id,
                'kelas_id' => $selectedClass->id,
                'nisn' => sprintf('%010d', $index),
                'nis' => sprintf('NIS-%04d', $index),
                'nama_lengkap' => $index === 1 ? '=2+2' : sprintf('Siswa %02d', $index),
                'status_siswa' => 'aktif',
            ]);
        }

        $otherUser = User::factory()->create(['role' => 'siswa']);
        Siswa::create([
            'user_id' => $otherUser->id,
            'kelas_id' => $otherClass->id,
            'nisn' => '9999999999',
            'nama_lengkap' => 'Siswa Di Luar Filter',
            'status_siswa' => 'aktif',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.siswa.export', ['kelas_id' => $selectedClass->id]))
            ->assertOk()
            ->assertDownload('data-siswa.xlsx')
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertStreamed();

        $temporaryFile = tempnam(sys_get_temp_dir(), 'siswa-export-');
        file_put_contents($temporaryFile, $response->streamedContent());

        try {
            $spreadsheet = IOFactory::load($temporaryFile);
            $sheet = $spreadsheet->getActiveSheet();

            $this->assertSame('NISN', $sheet->getCell('A1')->getValue());
            $this->assertSame('0000000001', $sheet->getCell('A2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A2')->getDataType());
            $this->assertSame('=2+2', $sheet->getCell('C2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C2')->getDataType());
            $this->assertSame('Siswa 11', $sheet->getCell('C12')->getValue());
            $this->assertNull($sheet->getCell('A13')->getValue());

            $spreadsheet->disconnectWorksheets();
        } finally {
            unlink($temporaryFile);
        }
    }

    public function test_admin_can_import_students_with_generated_temporary_credentials(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $headers = [
            'nisn',
            'nis',
            'nama_lengkap',
            'email',
            'nama_kelas',
            'jenis_kelamin',
            'tempat_lahir',
            'tanggal_lahir',
            'agama',
            'alamat_murid',
            'nama_ayah',
            'nama_ibu',
            'sekolah_asal',
            'no_wa_wali',
            'tipe_program',
            'ukuran_seragam',
            'program_keahlian',
            'konsentrasi_keahlian',
            'status_keluarga',
            'anak_ke',
            'telepon_rumah',
            'diterima_di_kelas',
            'tanggal_diterima',
            'alamat_ortu',
            'telepon_ortu',
            'pekerjaan_ayah',
            'pekerjaan_ibu',
            'nama_wali',
            'alamat_wali',
            'telepon_wali',
            'pekerjaan_wali',
            'nik',
        ];
        $row = array_fill_keys($headers, '');
        $row['nisn'] = '1000000099';
        $row['nama_lengkap'] = 'Siswa Impor';
        $row['tipe_program'] = 'reguler';
        $file = $this->xlsxUpload($headers, [array_values($row)]);

        $response = $this->actingAs($admin)
            ->post(route('admin.siswa.import'), ['file' => $file])
            ->assertRedirect(route('admin.siswa.index', absolute: false));

        $credentials = $response->getSession()->get('temporary_credentials');
        $this->assertCount(1, $credentials);
        $this->assertSame('Siswa Impor', $credentials[0]['name']);
        $this->assertMatchesRegularExpression('/\A(?=.*[A-HJ-NP-Za-hj-km-np-z])(?=.*[2-9])[A-HJ-NP-Za-hj-km-np-z2-9]{8}\z/', $credentials[0]['password']);

        $student = Siswa::query()->where('nisn', '1000000099')->firstOrFail();
        $this->assertTrue(Hash::check($credentials[0]['password'], $student->user->password));
        $this->assertTrue($student->user->must_change_password);

        $this->actingAs($admin)
            ->get(route('admin.siswa.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.temporaryCredentials.0.password', $credentials[0]['password']));
    }

    public function test_non_admin_cannot_manage_student_accounts(): void
    {
        $siswa = User::factory()->create([
            'role' => 'siswa',
            'password' => 'old-password',
        ]);
        $siswaProfile = Siswa::create([
            'user_id' => $siswa->id,
            'kelas_id' => $this->createKelas('X IPA 3')->id,
            'nisn' => '1000000003',
            'nama_lengkap' => 'Siswa Penguji',
            'status_siswa' => 'aktif',
        ]);

        $this->actingAs($siswa)
            ->get(route('admin.siswa.index'))
            ->assertForbidden();

        $this->actingAs($siswa)
            ->get(route('admin.siswa.export'))
            ->assertForbidden();

        $this->actingAs($siswa)
            ->patch(route('admin.siswa.reset-password', $siswaProfile))
            ->assertForbidden();

        $this->actingAs($siswa)
            ->post(route('admin.siswa.credentials.print'), ['siswa_id' => $siswaProfile->id])
            ->assertForbidden();
        $this->actingAs($siswa)
            ->postJson(route('admin.siswa.credentials.print.batch'), ['token' => '00000000-0000-4000-8000-000000000000'])
            ->assertForbidden();

        $this->assertFalse(Hash::check('password', $siswa->refresh()->password));
    }

    public function test_admin_student_list_only_contains_active_students(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach ([
            ['nisn' => '1000000006', 'status_siswa' => 'aktif'],
            ['nisn' => '1000000007', 'status_siswa' => 'calon_spmb'],
            ['nisn' => '1000000008', 'status_siswa' => 'lulus'],
        ] as $studentData) {
            $user = User::factory()->create(['role' => 'siswa']);
            Siswa::create([
                'user_id' => $user->id,
                'nisn' => $studentData['nisn'],
                'nama_lengkap' => 'Siswa '.$studentData['nisn'],
                'status_siswa' => $studentData['status_siswa'],
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.siswa.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Siswa/Index')
                ->has('siswas.data', 1)
                ->where('siswas.data.0.nisn', '1000000006'));
    }

    public function test_admin_can_generate_short_usernames_for_active_students_without_one(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['username' => 'dyas.f']);
        $firstUser = User::factory()->create(['role' => 'siswa', 'username' => null]);
        $secondUser = User::factory()->create(['role' => 'siswa', 'username' => null]);
        Siswa::create([
            'user_id' => $firstUser->id,
            'nisn' => '1000000061',
            'nama_lengkap' => 'Dyas Fiansyah',
            'status_siswa' => 'aktif',
        ]);
        Siswa::create([
            'user_id' => $secondUser->id,
            'nisn' => '1000000062',
            'nama_lengkap' => 'Rizky',
            'status_siswa' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.siswa.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('studentsWithoutUsername', 2));

        $this->actingAs($admin)
            ->patch(route('admin.siswa.generate-usernames'))
            ->assertRedirect(route('admin.siswa.index', absolute: false))
            ->assertSessionHas('success', '2 username siswa berhasil dibuat.');

        $this->assertSame('dyas.f2', $firstUser->refresh()->username);
        $this->assertSame('rizky', $secondUser->refresh()->username);
    }

    public function test_admin_can_print_one_students_new_temporary_credentials_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $class = $this->createKelas('X RPL 1');
        $studentUser = User::factory()->create([
            'role' => 'siswa',
            'username' => null,
            'password' => 'old-password',
            'must_change_password' => false,
        ]);
        $student = Siswa::create([
            'user_id' => $studentUser->id,
            'kelas_id' => $class->id,
            'nisn' => '1000000063',
            'nis' => 'SMK-0063',
            'nama_lengkap' => 'Dyas Fiansyah',
            'status_siswa' => 'aktif',
        ]);

        $startResponse = $this->actingAs($admin)
            ->postJson(route('admin.siswa.credentials.print'), ['siswa_id' => $student->id])
            ->assertOk()
            ->assertJson(['total' => 1]);
        $token = $startResponse->json('token');

        $this->actingAs($admin)
            ->postJson(route('admin.siswa.credentials.print.batch'), ['token' => $token])
            ->assertOk()
            ->assertJson([
                'completed' => true,
                'processed' => 1,
                'total' => 1,
                'has_credentials' => true,
            ]);

        $studentUser->refresh();
        $this->assertSame('dyas.f', $studentUser->username);
        $this->assertTrue($studentUser->must_change_password);
        $this->assertFalse(Hash::check('old-password', $studentUser->password));

        $printResponse = $this->actingAs($admin)
            ->get(route('admin.siswa.credentials.print.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Siswa/Credentials')
                ->has('credentials', 1)
                ->where('credentials.0.nama_lengkap', 'Dyas Fiansyah')
                ->where('credentials.0.kelas', 'X RPL 1')
                ->where('credentials.0.nisn', '1000000063')
                ->where('credentials.0.nis', 'SMK-0063')
                ->where('credentials.0.username', 'dyas.f'));
        $pageData = $printResponse->getOriginalContent()->getData()['page'];
        $printedPassword = $pageData['props']['credentials'][0]['password'];

        $this->assertIsString($printedPassword);
        $this->assertMatchesRegularExpression('/\A(?=.*[A-HJ-NP-Za-hj-km-np-z])(?=.*[2-9])[A-HJ-NP-Za-hj-km-np-z2-9]{8}\z/', $printedPassword);
        $this->assertTrue(Hash::check($printedPassword, $studentUser->password));

        $this->actingAs($admin)
            ->get(route('admin.siswa.credentials.print.show'))
            ->assertRedirect(route('admin.siswa.index', absolute: false));
    }

    public function test_admin_can_print_credentials_for_all_students_in_the_active_class_filter(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $selectedClass = $this->createKelas('X RPL 2');
        $otherClass = $this->createKelas('X TKJ 1');
        $selectedUser = User::factory()->create(['role' => 'siswa']);
        $otherUser = User::factory()->create(['role' => 'siswa']);
        $selectedStudent = Siswa::create([
            'user_id' => $selectedUser->id,
            'kelas_id' => $selectedClass->id,
            'nisn' => '1000000064',
            'nama_lengkap' => 'Siswa Terpilih',
            'status_siswa' => 'aktif',
        ]);
        Siswa::create([
            'user_id' => $otherUser->id,
            'kelas_id' => $otherClass->id,
            'nisn' => '1000000065',
            'nama_lengkap' => 'Siswa Kelas Lain',
            'status_siswa' => 'aktif',
        ]);

        $startResponse = $this->actingAs($admin)
            ->postJson(route('admin.siswa.credentials.print'), ['kelas_id' => (string) $selectedClass->id])
            ->assertOk()
            ->assertJson(['total' => 1]);
        $token = $startResponse->json('token');

        $this->actingAs($admin)
            ->postJson(route('admin.siswa.credentials.print.batch'), ['token' => $token])
            ->assertOk()
            ->assertJson([
                'completed' => true,
                'processed' => 1,
                'total' => 1,
                'has_credentials' => true,
            ]);

        $this->actingAs($admin)
            ->get(route('admin.siswa.credentials.print.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Siswa/Credentials')
                ->has('credentials', 1)
                ->where('credentials.0.nama_lengkap', $selectedStudent->nama_lengkap));

        $this->assertTrue($selectedUser->refresh()->must_change_password);
        $this->assertFalse($otherUser->refresh()->must_change_password);
    }

    public function test_admin_can_process_mass_credential_printing_in_batches_of_fifty(): void
    {
        config(['hashing.bcrypt.rounds' => 4]);
        $admin = User::factory()->create(['role' => 'admin']);
        $class = $this->createKelas('X RPL 3');
        $studentUsers = [];

        foreach (range(1, 51) as $index) {
            $user = User::factory()->create(['role' => 'siswa']);
            $studentUsers[] = $user;

            Siswa::create([
                'user_id' => $user->id,
                'kelas_id' => $class->id,
                'nisn' => str_pad((string) $index, 10, '0', STR_PAD_LEFT),
                'nama_lengkap' => "Siswa Batch {$index}",
                'status_siswa' => 'aktif',
            ]);
        }

        $startResponse = $this->actingAs($admin)
            ->postJson(route('admin.siswa.credentials.print'), ['kelas_id' => (string) $class->id])
            ->assertOk()
            ->assertJson(['total' => 51]);
        $token = $startResponse->json('token');

        $this->actingAs($admin)
            ->postJson(route('admin.siswa.credentials.print.batch'), ['token' => $token])
            ->assertOk()
            ->assertJson([
                'completed' => false,
                'processed' => 50,
                'total' => 51,
            ]);

        $this->actingAs($admin)
            ->postJson(route('admin.siswa.credentials.print.batch'), ['token' => $token])
            ->assertOk()
            ->assertJson([
                'completed' => true,
                'processed' => 51,
                'total' => 51,
                'has_credentials' => true,
            ]);

        $printResponse = $this->actingAs($admin)
            ->get(route('admin.siswa.credentials.print.show'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Siswa/Credentials')
                ->has('credentials', 51)
                ->has('issues', 0));

        $pageData = $printResponse->getOriginalContent()->getData()['page'];
        foreach ($pageData['props']['credentials'] as $credential) {
            $this->assertMatchesRegularExpression('/\A(?=.*[A-HJ-NP-Za-hj-km-np-z])(?=.*[2-9])[A-HJ-NP-Za-hj-km-np-z2-9]{8}\z/', $credential['password']);
        }

        $this->assertTrue(collect($studentUsers)->every(
            static fn (User $user): bool => $user->refresh()->must_change_password,
        ));
    }

    public function test_admin_credentials_print_reports_students_without_a_student_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $misassignedUser = User::factory()->create([
            'role' => 'admin',
            'password' => 'unchanged-password',
            'must_change_password' => false,
        ]);
        Siswa::create([
            'user_id' => $misassignedUser->id,
            'nama_lengkap' => 'Akun Tidak Sesuai',
            'status_siswa' => 'aktif',
        ]);

        $startResponse = $this->actingAs($admin)
            ->postJson(route('admin.siswa.credentials.print'), [])
            ->assertOk()
            ->assertJson(['total' => 1]);
        $token = $startResponse->json('token');

        $this->actingAs($admin)
            ->postJson(route('admin.siswa.credentials.print.batch'), ['token' => $token])
            ->assertOk()
            ->assertJson([
                'completed' => true,
                'processed' => 1,
                'has_credentials' => false,
                'issue_count' => 1,
            ])
            ->assertJsonPath('issues.0', 'Akun Tidak Sesuai: akun pengguna tidak tersedia atau bukan akun siswa; siswa ini dilewati.');

        $this->assertTrue(Hash::check('unchanged-password', $misassignedUser->refresh()->password));
        $this->assertFalse($misassignedUser->must_change_password);
    }

    public function test_admin_can_reset_active_student_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create([
            'role' => 'siswa',
            'password' => 'old-password',
        ]);
        $siswa = Siswa::create([
            'user_id' => $student->id,
            'kelas_id' => $this->createKelas('X IPA 4')->id,
            'nisn' => '1000000004',
            'nama_lengkap' => 'Siswa Uji',
            'status_siswa' => 'aktif',
        ]);

        $response = $this->actingAs($admin)
            ->patch(route('admin.siswa.reset-password', $siswa))
            ->assertRedirect(route('admin.siswa.index', absolute: false))
            ->assertSessionHas('success', 'Kredensial sementara berhasil dibuat.')
            ->assertSessionHas('temporary_password')
            ->assertSessionHas('temporary_password_student', $siswa->id);

        $student->refresh();
        $temporaryPassword = $response->getSession()->get('temporary_password');
        $this->assertIsString($temporaryPassword);
        $this->assertMatchesRegularExpression('/\A(?=.*[A-HJ-NP-Za-hj-km-np-z])(?=.*[2-9])[A-HJ-NP-Za-hj-km-np-z2-9]{8}\z/', $temporaryPassword);
        $this->assertTrue(Hash::check($temporaryPassword, $student->password));
        $this->assertFalse(Hash::check('old-password', $student->password));
        $this->assertTrue($student->must_change_password);

        $this->actingAs($admin)
            ->get(route('admin.siswa.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.temporaryPassword', $temporaryPassword)
                ->where('flash.temporaryPasswordStudent', $siswa->id));

        $this->actingAs($admin)
            ->get(route('admin.siswa.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('flash.temporaryPassword', null)
                ->where('flash.temporaryPasswordStudent', null));
    }

    public function test_temporary_student_password_must_be_changed_before_accessing_other_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create([
            'role' => 'siswa',
            'email' => null,
            'password' => 'old-password',
        ]);
        $siswa = Siswa::create([
            'user_id' => $student->id,
            'nisn' => '1000000092',
            'nama_lengkap' => 'Siswa Wajib Ganti Sandi',
            'status_siswa' => 'aktif',
        ]);

        $resetResponse = $this->actingAs($admin)
            ->patch(route('admin.siswa.reset-password', $siswa))
            ->assertRedirect(route('admin.siswa.index', absolute: false));
        $temporaryPassword = $resetResponse->getSession()->get('temporary_password');

        $this->actingAs($student->refresh())
            ->get('/dashboard')
            ->assertRedirect(route('profile.edit'));

        $this->actingAs($student)
            ->get(route('profile.edit'))
            ->assertOk();

        $this->actingAs($student)
            ->put(route('password.update'), [
                'current_password' => $temporaryPassword,
                'password' => 'New-Secure-Password-123!',
                'password_confirmation' => 'New-Secure-Password-123!',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertFalse($student->refresh()->must_change_password);

        $this->actingAs($student)
            ->get('/dashboard')
            ->assertRedirect(route('siswa.dashboard'));
    }

    public function test_new_student_accepts_an_optional_nik_and_validates_it_when_provided(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.siswa.store'), [
                'nik' => '123456789012345',
                'nisn' => '1000000090',
                'nama_lengkap' => 'NIK Tidak Valid',
                'email' => '',
                'password' => 'password123',
                'tipe_program' => 'reguler',
            ])
            ->assertSessionHasErrors(['nik' => 'NIK harus terdiri dari 16 digit.']);

        $this->assertDatabaseMissing('siswas', ['nisn' => '1000000090']);

        User::factory()->create([
            'nik' => '0012345678901099',
            'role' => 'siswa',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.siswa.store'), [
                'nik' => '0012345678901099',
                'nisn' => '1000000091',
                'nama_lengkap' => 'NIK Duplikat',
                'email' => '',
                'password' => 'password123',
                'tipe_program' => 'reguler',
            ])
            ->assertSessionHasErrors(['nik' => 'NIK sudah digunakan.']);
    }

    public function test_admin_can_create_student_without_nisn_or_nik(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.siswa.store'), [
                'nik' => '',
                'nisn' => '',
                'nama_lengkap' => 'Siswa Tanpa NISN',
                'email' => '',
                'password' => 'password123',
                'tipe_program' => 'reguler',
            ])
            ->assertRedirect(route('admin.siswa.index', absolute: false));

        $student = Siswa::query()->where('nama_lengkap', 'Siswa Tanpa NISN')->firstOrFail();

        $this->assertNull($student->nisn);
        $this->assertNull($student->user->nik);
    }

    public function test_admin_can_remove_student_nisn_and_still_cannot_use_another_students_nisn(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $firstUser = User::factory()->create(['role' => 'siswa']);
        $firstStudent = Siswa::create([
            'user_id' => $firstUser->id,
            'nisn' => '1000000093',
            'nama_lengkap' => 'Siswa Pertama',
            'status_siswa' => 'aktif',
        ]);
        $secondUser = User::factory()->create(['role' => 'siswa']);
        $secondStudent = Siswa::create([
            'user_id' => $secondUser->id,
            'nisn' => '1000000094',
            'nama_lengkap' => 'Siswa Kedua',
            'status_siswa' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.siswa.update', $firstStudent), [
                'nik' => '',
                'nisn' => '',
                'nama_lengkap' => 'Siswa Pertama Diperbarui',
                'email' => '',
                'password' => '',
            ])
            ->assertRedirect(route('admin.siswa.index', absolute: false));

        $this->assertNull($firstStudent->fresh()->nisn);

        $this->actingAs($admin)
            ->put(route('admin.siswa.update', $firstStudent), [
                'nisn' => $secondStudent->nisn,
                'nama_lengkap' => 'Siswa Pertama Diperbarui',
                'password' => '',
            ])
            ->assertSessionHasErrors(['nisn' => 'NISN sudah digunakan.']);
    }

    public function test_admin_cannot_reset_candidate_student_password_from_active_student_management(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $candidate = User::factory()->create([
            'role' => 'siswa',
            'password' => 'old-password',
        ]);
        $siswa = Siswa::create([
            'user_id' => $candidate->id,
            'kelas_id' => null,
            'nisn' => '1000000005',
            'nama_lengkap' => 'Calon Siswa',
            'status_siswa' => 'calon_spmb',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.siswa.reset-password', $siswa))
            ->assertNotFound();

        $this->assertFalse(Hash::check('password', $candidate->refresh()->password));
    }

    public function test_admin_can_create_and_filter_students_without_a_class(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = $this->createKelas('X IPA 5');

        $this->actingAs($admin)
            ->post(route('admin.siswa.store'), [
                'nik' => '0012345678901010',
                'nisn' => '1000000010',
                'nama_lengkap' => 'Siswa Tanpa Kelas',
                'email' => 'tanpa.kelas@sekolah.sch.id',
                'password' => 'password123',
                'kelas_id' => null,
                'tipe_program' => 'reguler',
            ])
            ->assertRedirect(route('admin.siswa.index', absolute: false));

        $siswa = Siswa::query()->where('nisn', '1000000010')->firstOrFail();
        $this->assertNull($siswa->kelas_id);

        $this->actingAs($admin)
            ->get(route('admin.siswa.index', ['kelas_id' => 'tanpa_kelas']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Siswa/Index')
                ->where('filters.kelas_id', 'tanpa_kelas')
                ->where('tanpaKelasCount', 1)
                ->has('siswas.data', 1));
    }

    public function test_admin_can_assign_and_filter_students_by_program_and_concentration(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $program = ProgramKeahlian::create([
            'kode_jurusan' => 'TO',
            'nama_jurusan' => 'Teknik Otomotif',
        ]);
        $concentration = $program->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'TKR',
            'nama_konsentrasi' => 'Teknik Kendaraan Ringan',
        ]);
        $otherProgram = ProgramKeahlian::create([
            'kode_jurusan' => 'TF',
            'nama_jurusan' => 'Teknologi Farmasi',
        ]);
        $otherConcentration = $otherProgram->konsentrasiKeahlians()->create([
            'kode_konsentrasi' => 'FI',
            'nama_konsentrasi' => 'Farmasi Industri',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.siswa.store'), [
                'nik' => '0012345678901040',
                'nisn' => '1000000040',
                'nama_lengkap' => 'Siswa Otomotif',
                'email' => 'otomotif@sekolah.sch.id',
                'password' => 'password123',
                'tipe_program' => 'reguler',
                'program_keahlian_id' => $program->id,
                'konsentrasi_keahlian_id' => $concentration->id,
            ])
            ->assertRedirect(route('admin.siswa.index', absolute: false));

        $this->assertDatabaseHas('siswas', [
            'nisn' => '1000000040',
            'program_keahlian_id' => $program->id,
            'konsentrasi_keahlian_id' => $concentration->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.siswa.index', [
                'program_keahlian_id' => $program->id,
                'konsentrasi_keahlian_id' => $concentration->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.program_keahlian_id', (string) $program->id)
                ->where('filters.konsentrasi_keahlian_id', (string) $concentration->id)
                ->has('siswas.data', 1)
                ->where('siswas.data.0.program_keahlian.nama_jurusan', 'Teknik Otomotif')
                ->where('siswas.data.0.konsentrasi_keahlian.nama_konsentrasi', 'Teknik Kendaraan Ringan'));

        $this->actingAs($admin)
            ->post(route('admin.siswa.store'), [
                'nik' => '0012345678901041',
                'nisn' => '1000000041',
                'nama_lengkap' => 'Siswa Konsentrasi Tidak Cocok',
                'email' => 'tidakcocok@sekolah.sch.id',
                'password' => 'password123',
                'tipe_program' => 'reguler',
                'program_keahlian_id' => $program->id,
                'konsentrasi_keahlian_id' => $otherConcentration->id,
            ])
            ->assertSessionHasErrors('konsentrasi_keahlian_id');

        $this->assertDatabaseMissing('siswas', ['nisn' => '1000000041']);
    }

    public function test_admin_can_update_single_student_class_and_remove_from_class(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = $this->createKelas('X IPA 6');
        $user = User::factory()->create(['role' => 'siswa']);
        $siswa = Siswa::create([
            'user_id' => $user->id,
            'kelas_id' => null,
            'nisn' => '1000000020',
            'nama_lengkap' => 'Siswa Single Class',
            'status_siswa' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.siswa.update-kelas', $siswa), [
                'kelas_id' => $kelas->id,
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertSame($kelas->id, $siswa->refresh()->kelas_id);

        $this->actingAs($admin)
            ->patch(route('admin.siswa.update-kelas', $siswa), [
                'kelas_id' => null,
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertNull($siswa->refresh()->kelas_id);
    }

    public function test_admin_can_batch_update_student_classes_and_remove_from_class(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelasA = $this->createKelas('X IPA 7');
        $kelasB = $this->createKelas('X IPA 8');

        $user1 = User::factory()->create(['role' => 'siswa']);
        $siswa1 = Siswa::create([
            'user_id' => $user1->id,
            'kelas_id' => $kelasA->id,
            'nisn' => '1000000031',
            'nama_lengkap' => 'Siswa Batch 1',
            'status_siswa' => 'aktif',
        ]);

        $user2 = User::factory()->create(['role' => 'siswa']);
        $siswa2 = Siswa::create([
            'user_id' => $user2->id,
            'kelas_id' => null,
            'nisn' => '1000000032',
            'nama_lengkap' => 'Siswa Batch 2',
            'status_siswa' => 'aktif',
        ]);

        // Batch assign to kelasB
        $this->actingAs($admin)
            ->patch(route('admin.siswa.batch-update-kelas'), [
                'siswa_ids' => [$siswa1->id, $siswa2->id],
                'kelas_id' => $kelasB->id,
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertSame($kelasB->id, $siswa1->refresh()->kelas_id);
        $this->assertSame($kelasB->id, $siswa2->refresh()->kelas_id);

        // Batch remove from class
        $this->actingAs($admin)
            ->patch(route('admin.siswa.batch-update-kelas'), [
                'siswa_ids' => [$siswa1->id, $siswa2->id],
                'kelas_id' => null,
            ])
            ->assertStatus(302)
            ->assertSessionHas('success');

        $this->assertNull($siswa1->refresh()->kelas_id);
        $this->assertNull($siswa2->refresh()->kelas_id);
    }

    private function createKelas(string $namaKelas): Kelas
    {
        $tahunAjaran = TahunAjaran::firstOrCreate([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
        ], [
            'is_aktif' => true,
        ]);

        return Kelas::create([
            'tahun_ajaran_id' => $tahunAjaran->id,
            'nama_kelas' => $namaKelas,
            'tingkat' => 10,
        ]);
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
            ->createWithContent('students.xlsx', $content)
            ->mimeType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
