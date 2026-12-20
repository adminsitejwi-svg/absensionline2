<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_opens_for_admin_and_jamaah(): void
    {
        foreach (['administrator', 'user'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->get(route('profile.index'))
                ->assertOk()
                ->assertSee($user->nama)
                ->assertDontSee('Face ID');
        }
    }

    public function test_update_profile_data(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->put(route('profile.update'), ['nama' => 'Nama Baru', 'no_hp' => '0813 4444-5555'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $user->fresh()->nama);
        $this->assertSame('081344445555', $user->fresh()->no_hp);
    }

    public function test_change_password_requires_old_password(): void
    {
        $user = User::factory()->create(['role' => 'user', 'password' => 'password']);

        $this->actingAs($user)
            ->put(route('profile.password'), ['password_lama' => 'salah123', 'password' => 'rahasiaBaru1', 'password_confirmation' => 'rahasiaBaru1'])
            ->assertSessionHasErrors('password_lama');

        $this->actingAs($user)
            ->put(route('profile.password'), ['password_lama' => 'password', 'password' => 'rahasiaBaru1', 'password_confirmation' => 'rahasiaBaru1'])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('rahasiaBaru1', $user->fresh()->password));
    }

    public function test_error_message_shows_only_icon_without_bullet(): void
    {
        $user = User::factory()->create(['role' => 'user', 'password' => 'password']);

        $html = $this->actingAs($user)
            ->from(route('profile.index'))
            ->followingRedirects()
            ->put(route('profile.password'), ['password_lama' => 'salah123', 'password' => 'rahasiaBaru1', 'password_confirmation' => 'rahasiaBaru1'])
            ->assertOk()
            ->assertSee('ti-alert-circle', false)
            ->assertSee('Password lama tidak sesuai.')
            ->getContent();

        $this->assertStringNotContainsString('list-disc', $html);
        // pop up Edit Profile langsung terbuka di tab Ganti Password saat simpan gagal
        $this->assertStringContainsString('id="modalProfile" class="fixed inset-0 z-[2000] flex', $html);
        $this->assertStringContainsString('data-tab="password"', $html);
        $this->assertStringNotContainsString('<li>Password lama tidak sesuai.</li>', $html);
    }

    public function test_guest_cannot_open_profile(): void
    {
        $this->get(route('profile.index', ['peran' => 'user']))->assertRedirect(route('login'));
        $this->get(route('profile.index', ['peran' => 'administrator']))->assertRedirect(route('login'));
    }
}
