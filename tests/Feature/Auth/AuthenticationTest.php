<?php

namespace Tests\Feature\Auth;

use App\Models\Guru;
use App\Models\PengaturanSekolah;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_static_school_logo_is_used_as_the_favicon_when_a_legacy_logo_exists(): void
    {
        PengaturanSekolah::query()->findOrFail(1)->update([
            'logo_path' => 'identitas-sekolah/logo.png',
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertSee(
                'rel="icon" type="image/png" href="'.asset('logo.png').'?v=2"',
                false,
            );
    }

    public function test_static_school_logo_is_used_as_the_favicon_when_no_legacy_logo_exists(): void
    {
        PengaturanSekolah::query()->findOrFail(1)->update([
            'logo_path' => null,
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertSee(
                'rel="icon" type="image/png" href="'.asset('logo.png').'?v=2"',
                false,
            );
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create([
            'nik' => '0012345678901234',
        ]);

        $response = $this->post('/login', [
            'email' => $user->nik,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('siswa.dashboard', absolute: false));
    }

    public function test_users_can_still_authenticate_with_email(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_teacher_can_authenticate_with_generated_username_and_must_change_password(): void
    {
        $user = User::factory()->create([
            'role' => 'guru',
            'username' => 'dewi.puspita',
            'email' => null,
            'password' => 'password',
            'must_change_password' => true,
        ]);

        $response = $this->post('/login', [
            'email' => 'dewi.puspita',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('guru.dashboard', absolute: false));
    }

    public function test_admin_created_teacher_can_sign_in_and_open_the_dashboard_on_first_login(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $createResponse = $this->actingAs($admin)
            ->post(route('admin.guru.store'), [
                'nip' => '19870003',
                'kode_guru' => 'GR-03',
                'nama_lengkap' => 'Guru Login Uji',
                'username' => 'guru.login.uji',
                'is_wali_kelas' => false,
            ])
            ->assertRedirect(route('admin.guru.index', absolute: false));

        $temporaryPassword = $createResponse->getSession()->get('temporary_credentials')[0]['password'];
        $teacher = Guru::query()->where('nip', '19870003')->firstOrFail()->user;

        $this->post('/logout')->assertRedirect('/');

        $response = $this->followingRedirects()->post('/login', [
            'email' => 'guru.login.uji',
            'password' => $temporaryPassword,
        ]);

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Guru')
                ->where('auth.user.must_change_password', true)
                ->where('guru.nama_lengkap', 'Guru Login Uji'));
        $this->assertAuthenticatedAs($teacher);
    }

    public function test_required_password_change_status_is_shared_with_inertia_pages(): void
    {
        $user = User::factory()->create([
            'role' => 'guru',
            'must_change_password' => true,
        ]);

        $this->actingAs($user)
            ->get('/profile')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile/Edit')
                ->where('auth.user.must_change_password', true));
    }

    public function test_student_can_authenticate_with_nisn_as_a_fallback_identifier(): void
    {
        $user = User::factory()->create(['role' => 'siswa', 'email' => null]);
        Siswa::create([
            'user_id' => $user->id,
            'nisn' => '0099887766',
            'nama_lengkap' => 'Siswa Uji',
            'status_siswa' => 'aktif',
        ]);

        $this->post('/login', [
            'email' => '0099887766',
            'password' => 'password',
        ])->assertRedirect(route('siswa.dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_student_can_authenticate_with_nis_as_a_fallback_identifier(): void
    {
        $user = User::factory()->create(['role' => 'siswa', 'email' => null]);
        Siswa::create([
            'user_id' => $user->id,
            'nisn' => null,
            'nis' => 'SMK-2026-001',
            'nama_lengkap' => 'Siswa Uji',
            'status_siswa' => 'aktif',
        ]);

        $this->post('/login', [
            'email' => 'SMK-2026-001',
            'password' => 'password',
        ])->assertRedirect(route('siswa.dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_rejects_a_non_string_identifier(): void
    {
        $this->post('/login', [
            'email' => ['not-an-identifier'],
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_rejects_a_username_with_spaces(): void
    {
        $this->post('/login', [
            'email' => 'dewi puspita',
            'password' => 'password',
        ])->assertSessionHasErrors([
            'email' => 'Masukkan nama pengguna, email yang valid, atau NIK yang terdiri dari 16 digit.',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
