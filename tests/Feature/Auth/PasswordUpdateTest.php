<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrors([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ])
            ->assertRedirect('/profile');
    }

    public function test_users_with_a_temporary_password_can_change_it_without_entering_the_current_password(): void
    {
        $user = User::factory()->create([
            'role' => 'guru',
            'must_change_password' => true,
        ]);

        $response = $this
            ->actingAs($user)
            ->put('/password', [
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('guru.dashboard'));

        $this->assertTrue(Hash::check('new-secure-password', $user->refresh()->password));
        $this->assertFalse($user->must_change_password);
        $response->assertSessionHas('password_changed', true);
    }

    public function test_temporary_password_change_requires_at_least_eight_characters(): void
    {
        $user = User::factory()->create([
            'must_change_password' => true,
        ]);

        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'password' => 'short12',
                'password_confirmation' => 'short12',
            ])
            ->assertSessionHasErrors([
                'password' => 'Kata sandi baru minimal 8 karakter.',
            ]);

        $this->assertTrue($user->refresh()->must_change_password);
    }

    public function test_users_with_a_temporary_password_are_redirected_to_the_dashboard_from_other_protected_routes(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'must_change_password' => true,
        ]);

        $this->actingAs($user)
            ->patch('/profile/username', ['username' => 'new.username'])
            ->assertRedirect(route('admin.dashboard'));
    }
}
