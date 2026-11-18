<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginBersamaTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_jamaah_can_be_logged_in_together_in_one_browser(): void
    {
        $admin = User::factory()->create(['role' => 'administrator', 'nama' => 'Admin Masjid', 'password' => 'rahasia123']);
        $jamaah = User::factory()->create(['role' => 'user', 'nama' => 'Ahmad Fauzi', 'password' => 'rahasia123']);

        $this->post(route('login.process'), ['nama' => 'Admin Masjid', 'password' => 'rahasia123'])
            ->assertRedirect(route('administrator.dashboard'));

        // halaman login tetap bisa dibuka untuk login akun kedua
        $this->get(route('login'))->assertOk();

        $this->post(route('login.process'), ['nama' => 'Ahmad Fauzi', 'password' => 'rahasia123'])
            ->assertRedirect(route('user.dashboard'));

        $this->assertAuthenticatedAs($admin, 'administrator');
        $this->assertAuthenticatedAs($jamaah, 'user');
        $this->get(route('administrator.dashboard'))->assertOk();
        $this->get(route('user.dashboard'))->assertOk();
        $this->get(route('profile.index', ['peran' => 'administrator']))->assertOk()->assertSee('Admin Masjid');
        $this->get(route('profile.index', ['peran' => 'user']))->assertOk()->assertSee('Ahmad Fauzi');

        // logout jamaah tidak mengeluarkan administrator
        $this->post(route('logout', ['peran' => 'user']))->assertRedirect(route('login'));
        $this->assertGuest('user');
        $this->assertAuthenticatedAs($admin, 'administrator');
        $this->get(route('administrator.dashboard'))->assertOk();
        $this->get(route('user.dashboard'))->assertRedirect(route('login'));
    }
}
