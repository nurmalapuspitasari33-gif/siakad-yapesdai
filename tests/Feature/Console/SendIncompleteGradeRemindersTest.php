<?php

namespace Tests\Feature\Console;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MapelPesantren;
use App\Models\MataPelajaran;
use App\Models\NilaiGuru;
use App\Models\PenugasanGuruPesantren;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SendIncompleteGradeRemindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_a_personal_reminder_with_the_incomplete_general_grade_summary(): void
    {
        config([
            'services.onesignal.app_id' => 'test-app-id',
            'services.onesignal.rest_api_key' => 'test-rest-api-key',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.onesignal.com/notifications' => Http::response(['id' => 'notification-id'], 200),
        ]);

        $teacher = User::factory()->create(['role' => 'guru']);
        $guru = Guru::create([
            'user_id' => $teacher->id,
            'nip' => '19870001',
            'nama_lengkap' => 'Guru Pengampu',
        ]);
        $activeYear = $this->createActiveYear();
        $class = $this->createClass($activeYear, 'X IPA 1');
        $students = [
            $this->createActiveStudent($class, '0000000001'),
            $this->createActiveStudent($class, '0000000002'),
        ];
        $subject = MataPelajaran::create([
            'kode_mapel' => 'MAT-001',
            'nama_mapel' => 'Matematika',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $activeYear->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'guru_id' => $guru->id,
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
        ]);
        NilaiGuru::create([
            'tahun_ajaran_id' => $activeYear->id,
            'siswa_id' => $students[0]->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'guru_id' => $guru->id,
            'nilai_akhir' => 80,
        ]);

        $this->artisan('reminders:incomplete-grades')->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.onesignal.com/notifications'
            && $request->hasHeader('Authorization', 'Key test-rest-api-key')
            && $request['app_id'] === 'test-app-id'
            && $request['include_aliases'] === ['external_id' => [(string) $teacher->id]]
            && $request['target_channel'] === 'push'
            && $request['headings']['id'] === 'Pengingat Input Nilai'
            && str_contains($request['contents']['id'], 'X IPA 1 / Matematika: 1 dari 2 nilai')
            && $request['url'] === route('guru.nilai.index'));
    }

    public function test_it_skips_a_teacher_whose_assigned_grades_are_complete(): void
    {
        config([
            'services.onesignal.app_id' => 'test-app-id',
            'services.onesignal.rest_api_key' => 'test-rest-api-key',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.onesignal.com/notifications' => Http::response(['id' => 'notification-id'], 200),
        ]);

        $teacher = User::factory()->create(['role' => 'guru']);
        $guru = Guru::create([
            'user_id' => $teacher->id,
            'nip' => '19870002',
            'nama_lengkap' => 'Guru Lengkap',
        ]);
        $activeYear = $this->createActiveYear();
        $class = $this->createClass($activeYear, 'X IPA 2');
        $student = $this->createActiveStudent($class, '0000000003');
        $subject = MataPelajaran::create([
            'kode_mapel' => 'BIO-001',
            'nama_mapel' => 'Biologi',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $activeYear->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'guru_id' => $guru->id,
            'hari' => 'selasa',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
        ]);
        NilaiGuru::create([
            'tahun_ajaran_id' => $activeYear->id,
            'siswa_id' => $student->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'guru_id' => $guru->id,
            'nilai_akhir' => 90,
        ]);

        $this->artisan('reminders:incomplete-grades')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_it_returns_failure_without_sending_when_onesignal_is_not_configured(): void
    {
        config([
            'services.onesignal.app_id' => null,
            'services.onesignal.rest_api_key' => null,
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.onesignal.com/notifications' => Http::response(['id' => 'notification-id'], 200),
        ]);
        $this->createActiveYear();

        $this->artisan('reminders:incomplete-grades')->assertExitCode(1);

        Http::assertNothingSent();
    }

    public function test_it_sends_a_pesantren_reminder_to_the_dedicated_grade_page(): void
    {
        config([
            'services.onesignal.app_id' => 'test-app-id',
            'services.onesignal.rest_api_key' => 'test-rest-api-key',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.onesignal.com/notifications' => Http::response(['id' => 'notification-id'], 200),
        ]);

        $teacher = User::factory()->create(['role' => 'guru']);
        $activeYear = $this->createActiveYear();
        $class = $this->createClass($activeYear, 'VII A');
        $this->createActiveStudent($class, '0000000004');
        $subject = MapelPesantren::create([
            'nama_mapel' => 'Fiqih',
            'kode_mapel' => 'FIQ',
        ]);
        PenugasanGuruPesantren::create([
            'user_id' => $teacher->id,
            'mapel_pesantren_id' => $subject->id,
            'kelas_id' => $class->id,
            'tahun_ajaran_id' => $activeYear->id,
            'semester' => $activeYear->semester,
        ]);
        $this->artisan('reminders:incomplete-grades')->assertSuccessful();

        Http::assertSent(fn (Request $request): bool => $request['include_aliases'] === [
            'external_id' => [(string) $teacher->id],
        ] && $request['url'] === route('guru.nilai-pesantren.index')
            && str_contains($request['contents']['id'], 'VII A / Fiqih: 0 dari 1 nilai'));
    }

    public function test_it_returns_failure_when_onesignal_rejects_a_reminder(): void
    {
        config([
            'services.onesignal.app_id' => 'test-app-id',
            'services.onesignal.rest_api_key' => 'test-rest-api-key',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.onesignal.com/notifications' => Http::response(['errors' => ['invalid target']], 400),
        ]);

        $teacher = User::factory()->create(['role' => 'guru']);
        $guru = Guru::create([
            'user_id' => $teacher->id,
            'nip' => '19870003',
            'nama_lengkap' => 'Guru Gagal',
        ]);
        $activeYear = $this->createActiveYear();
        $class = $this->createClass($activeYear, 'XI IPS 1');
        $this->createActiveStudent($class, '0000000005');
        $subject = MataPelajaran::create([
            'kode_mapel' => 'EKO-001',
            'nama_mapel' => 'Ekonomi',
        ]);
        Jadwal::create([
            'tahun_ajaran_id' => $activeYear->id,
            'kelas_id' => $class->id,
            'mapel_id' => $subject->id,
            'guru_id' => $guru->id,
            'hari' => 'rabu',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
        ]);

        $this->artisan('reminders:incomplete-grades')->assertExitCode(1);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.onesignal.com/notifications');
    }

    private function createActiveYear(): TahunAjaran
    {
        return TahunAjaran::create([
            'nama_tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
    }

    private function createClass(TahunAjaran $activeYear, string $name): Kelas
    {
        return Kelas::create([
            'tahun_ajaran_id' => $activeYear->id,
            'nama_kelas' => $name,
            'tingkat' => 10,
        ]);
    }

    private function createActiveStudent(Kelas $class, string $nisn): Siswa
    {
        return Siswa::create([
            'user_id' => User::factory()->create(['role' => 'siswa'])->id,
            'kelas_id' => $class->id,
            'nisn' => $nisn,
            'nama_lengkap' => "Siswa {$nisn}",
            'status_siswa' => 'aktif',
        ]);
    }
}
