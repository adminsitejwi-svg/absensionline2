<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\HakAkses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'administrator']);
    }

    public function test_seeded_roles_and_new_accounts_get_default_role(): void
    {
        $this->assertTrue(Role::where('nama', 'Administrator')->where('is_admin', true)->exists());
        $this->assertTrue(Role::where('nama', 'Jamaah')->where('peran', 'user')->exists());

        $jamaah = User::factory()->create(['role' => 'user']);
        $this->assertSame(Role::where('nama', 'Jamaah')->value('id'), $jamaah->role_id);
    }

    public function test_admin_opens_page_and_sees_menu(): void
    {
        $this->actingAs($this->admin())
            ->get(route('administrator.hak-akses.index'))
            ->assertOk()
            ->assertSee('Tambah Role')
            ->assertSee('Hak Akses');
    }

    public function test_jamaah_cannot_open_hak_akses(): void
    {
        $jamaah = User::factory()->create(['role' => 'user']);

        $this->actingAs($jamaah)->get('/administrator/hak-akses')->assertRedirect();
    }

    public function test_jamaah_role_gets_beranda_and_profile_like_dev_jwi(): void
    {
        $jamaah = Role::firstWhere('nama', 'Jamaah');
        $this->assertEqualsCanonicalizing(['beranda', 'absensi', 'riwayat', 'wakil', 'poin', 'profile'], $jamaah->halaman());
    }

    public function test_custom_role_only_opens_checked_pages_and_login_follows_pages(): void
    {
        $admin = $this->admin();

        // role dibuat bebas oleh admin; halaman Pengajian -> login Administrator
        $this->actingAs($admin)->post(route('administrator.hak-akses.role.save'), [
            'nama' => 'Pengurus',
            'halaman' => ['beranda', 'jadwal', 'absensi', 'tidak.ada'],
        ])->assertRedirect()->assertSessionHas('success');

        $role = Role::firstWhere('nama', 'Pengurus');
        $this->assertEqualsCanonicalizing(['beranda', 'jadwal', 'absensi'], $role->halaman()); // kunci tak dikenal dibuang
        $this->assertSame('administrator', $role->peran);

        $pengurus = User::factory()->create(['role' => 'administrator', 'role_id' => $role->id]);
        HakAkses::lupakan();

        $this->actingAs($pengurus);
        $this->get(route('administrator.jadwal.index'))->assertOk();
        $this->get(route('administrator.absen.index'))->assertOk();
        $this->get(route('administrator.dashboard'))->assertOk()
            ->assertSee('Jadwal Pengajian')
            ->assertDontSee('Log Aktivitas');
        $this->get(route('administrator.log.index'))
            ->assertRedirect(route('administrator.dashboard'))
            ->assertSessionHas('error');
        $this->get(route('profile.index', ['peran' => 'administrator']))->assertRedirect(route('administrator.dashboard'));
        $this->get(route('administrator.hak-akses.index'))->assertRedirect(route('administrator.dashboard'));
        $this->get(route('administrator.users.create'))->assertRedirect(route('administrator.dashboard'));

        // halaman Pengajian dilepas -> role & akunnya pindah ke login Jamaah
        $this->actingAs($admin)->post(route('administrator.hak-akses.role.save'), [
            'id' => $role->id, 'nama' => 'Pengurus', 'halaman' => ['absensi'],
        ])->assertSessionHas('success');
        $this->assertSame('user', $role->fresh()->peran);
        $this->assertSame('user', $pengurus->fresh()->role);
    }

    public function test_without_beranda_goes_to_first_allowed_page(): void
    {
        $role = Role::create(['nama' => 'Petugas Absen', 'peran' => 'user']);
        DB::table('role_akses')->insert(['role_id' => $role->id, 'halaman' => 'riwayat']);
        $user = User::factory()->create(['role' => 'user', 'role_id' => $role->id]);

        $this->assertSame('user.absensi.riwayat', $user->dashboardRoute());
        $this->actingAs($user)->get(route('user.dashboard'))
            ->assertRedirect(route('user.absensi.riwayat'));
    }

    public function test_account_without_any_page_cannot_login(): void
    {
        $role = Role::create(['nama' => 'Kosong', 'peran' => 'user']);
        User::factory()->create(['role' => 'user', 'role_id' => $role->id, 'nama' => 'Akun Kosong', 'password' => 'rahasia123']);

        $this->post(route('login.process'), ['nama' => 'Akun Kosong', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('nama');
        $this->assertGuest('user');
    }

    public function test_account_special_access_overrides_role(): void
    {
        $admin = $this->admin();
        $jamaah = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)->post(route('administrator.hak-akses.akun.save'), [
            'user_id' => $jamaah->id,
            'role_id' => Role::where('nama', 'Jamaah')->value('id'),
            'akses_khusus' => 1,
            'halaman' => ['beranda', 'riwayat'],
        ])->assertSessionHas('success');

        $this->assertTrue($jamaah->fresh()->akses_khusus);
        $this->assertSame('user', $jamaah->fresh()->role);
        HakAkses::lupakan();

        $this->actingAs($jamaah->fresh());
        $this->get(route('user.absensi.riwayat'))->assertOk();
        $this->get(route('user.absensi.index'))->assertRedirect(route('user.dashboard'));
        $this->get(route('user.wakil.index'))->assertRedirect(route('user.dashboard'));
    }

    public function test_changing_role_changes_login_type(): void
    {
        $admin = $this->admin();
        $jamaah = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)->post(route('administrator.hak-akses.akun.save'), [
            'user_id' => $jamaah->id,
            'role_id' => Role::where('is_admin', true)->value('id'),
        ])->assertSessionHas('success');

        $this->assertSame('administrator', $jamaah->fresh()->role);
    }

    public function test_last_administrator_cannot_be_demoted(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('administrator.hak-akses.akun.save'), [
            'user_id' => $admin->id,
            'role_id' => Role::where('nama', 'Jamaah')->value('id'),
        ])->assertSessionHas('error');

        $this->assertSame('administrator', $admin->fresh()->role);
    }

    public function test_role_in_use_or_admin_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->delete(route('administrator.hak-akses.role.delete', Role::where('is_admin', true)->first()))
            ->assertSessionHas('error');

        User::factory()->create(['role' => 'user']);
        $this->delete(route('administrator.hak-akses.role.delete', Role::firstWhere('nama', 'Jamaah')))
            ->assertSessionHas('error');

        $kosong = Role::create(['nama' => 'Tamu', 'peran' => 'user']);
        DB::table('role_akses')->insert(['role_id' => $kosong->id, 'halaman' => 'riwayat']);
        $this->delete(route('administrator.hak-akses.role.delete', $kosong))->assertSessionHas('success');
        $this->assertDatabaseMissing('roles', ['id' => $kosong->id]);
        $this->assertDatabaseMissing('role_akses', ['role_id' => $kosong->id]);
    }

    public function test_add_account_with_role_id_sets_login_type(): void
    {
        $role = Role::create(['nama' => 'Pengurus', 'peran' => 'administrator']);

        $this->actingAs($this->admin())->post(route('administrator.users.store'), [
            'nama' => 'Pengurus Baru',
            'no_hp' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role_id' => $role->id,
        ])->assertSessionHasNoErrors();

        $user = User::firstWhere('nama', 'Pengurus Baru');
        $this->assertSame('administrator', $user->role);
        $this->assertSame($role->id, $user->role_id);
    }

    public function test_role_dibaca_sekali_untuk_banyak_akun(): void
    {
        $akun = User::factory()->count(20)->create(['role' => 'user']);
        HakAkses::lupakan();
        HakAkses::tersedia();
        \Illuminate\Support\Facades\DB::enableQueryLog();
        $akun->each(fn ($u) => HakAkses::halaman($u));
        $this->assertLessThanOrEqual(3, count(\Illuminate\Support\Facades\DB::getQueryLog()));
    }
}
