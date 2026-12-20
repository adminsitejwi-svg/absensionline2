<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TambahAkunTest extends TestCase
{
    use RefreshDatabase;

    private function data(string $role): array
    {
        return [
            'nama' => 'Contoh ' . $role,
            'no_hp' => $role === 'user' ? '081111111111' : '082222222222',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => $role,
        ];
    }

    public function test_public_register_page_is_removed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', $this->data('administrator'))->assertNotFound();
        $this->assertDatabaseMissing('users', ['nama' => 'Contoh administrator']);
    }

    public function test_admin_adds_account_for_each_role_and_it_can_login(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);

        foreach (['user', 'administrator'] as $role) {
            $this->actingAs($admin)
                ->post(route('administrator.users.store'), $this->data($role))
                ->assertSessionHasNoErrors()
                ->assertRedirect();

            $this->assertSame($role, User::firstWhere('nama', "Contoh {$role}")->role);
        }

        auth()->logout();

        $this->post(route('login.process'), ['nama' => 'Contoh user', 'password' => 'rahasia123'])
            ->assertRedirect(route('user.dashboard'));
    }

    public function test_password_confirmation_must_match(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->post(route('administrator.users.store'), ['password_confirmation' => 'lain12345'] + $this->data('user'))
            ->assertSessionHasErrors('password');
    }

    public function test_admin_deletes_account_with_its_data(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $jamaah = User::factory()->create(['role' => 'user']);

        \Illuminate\Support\Facades\DB::table('face_templates')->insert([
            'user_id' => $jamaah->id, 'face_encoding' => '[0.1]', 'algorithm_version' => 'test',
            'registered_by' => $jamaah->id, 'consent_at' => now(), 'registered_at' => now(),
        ]);
        $jadwal = \App\Models\JadwalPengajian::create([
            'nama_pengajian' => 'Kajian', 'tanggal' => today(), 'jam_mulai' => '19:00', 'jam_selesai' => '20:00',
            'absensi_mulai' => '18:30', 'batas_terlambat' => '19:00', 'absensi_selesai' => '20:00',
            'lokasi' => 'Masjid', 'status' => 'aktif', 'created_by' => $admin->id,
        ]);
        $jadwal->pesertaUsers()->attach($jamaah->id);
        \App\Models\Absensi::create([
            'user_id' => $jamaah->id, 'jadwal_id' => $jadwal->id, 'tanggal_absensi' => today(),
            'jam_absensi' => now(), 'status_kehadiran' => 'hadir',
        ]);

        $this->actingAs($admin)
            ->delete(route('administrator.users.destroy', $jamaah))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $jamaah->id]);
        $this->assertDatabaseMissing('face_templates', ['user_id' => $jamaah->id]);
        $this->assertDatabaseMissing('absensi', ['user_id' => $jamaah->id]);
        $this->assertDatabaseMissing('jadwal_peserta', ['user_id' => $jamaah->id]);
    }

    public function test_cannot_delete_self_or_schedule_creator(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $adminLain = User::factory()->create(['role' => 'administrator']);
        \App\Models\JadwalPengajian::create([
            'nama_pengajian' => 'Kajian', 'tanggal' => today(), 'jam_mulai' => '19:00', 'jam_selesai' => '20:00',
            'absensi_mulai' => '18:30', 'batas_terlambat' => '19:00', 'absensi_selesai' => '20:00',
            'lokasi' => 'Masjid', 'status' => 'aktif', 'created_by' => $adminLain->id,
        ]);

        $this->actingAs($admin)->delete(route('administrator.users.destroy', $admin))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('administrator.users.destroy', $adminLain))->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $adminLain->id]);
    }

    public function test_forgot_password_pages_are_removed(): void
    {
        $this->get('/forgot-password')->assertNotFound();
        $this->get('/reset-password/token-apa-saja')->assertNotFound();
        $this->get(route('login'))->assertOk()->assertDontSee('Lupa password');
    }

    public function test_register_page_is_separate_and_returns_to_list(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)->get(route('administrator.users.index'))
            ->assertOk()
            ->assertSee(route('administrator.users.create'), false)
            ->assertSee('id="userTable"', false);

        $this->actingAs($admin)->get(route('administrator.users.create'))
            ->assertOk()
            ->assertSee('id="registerForm"', false)
            ->assertSee('Daftar Sebagai');

        // berhasil -> kembali ke daftar Data Jamaah
        $this->actingAs($admin)->post(route('administrator.users.store'), $this->data('user'))
            ->assertRedirect(route('administrator.users.index'));

        // gagal -> tetap di halaman Register User, pesan di dalam form
        $this->actingAs($admin)
            ->from(route('administrator.users.create'))
            ->post(route('administrator.users.store'), $this->data('user'))
            ->assertRedirect(route('administrator.users.create'))
            ->assertSessionHasErrors(['nama', 'no_hp']);
    }

    public function test_login_uses_full_name(): void
    {
        $user = User::factory()->create(['nama' => 'Siti Aminah', 'password' => 'rahasia123', 'role' => 'user']);

        $this->post(route('login.process'), ['nama' => 'Siti Aminah', 'password' => 'salah123'])
            ->assertSessionHasErrors('nama');
        $this->assertGuest('user');

        // spasi di awal/akhir & huruf besar/kecil tidak masalah
        $this->post(route('login.process'), ['nama' => '  siti aminah ', 'password' => 'rahasia123'])
            ->assertRedirect(route('user.dashboard'));
        $this->assertAuthenticatedAs($user, 'user');
    }

    public function test_phone_number_is_cleaned_and_validated(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)->post(route('administrator.users.store'), ['no_hp' => '0812-3456 7890'] + $this->data('user'))
            ->assertSessionHasNoErrors();
        $this->assertSame('081234567890', User::firstWhere('nama', 'Contoh user')->no_hp);

        $this->actingAs($admin)->post(route('administrator.users.store'), ['nama' => 'Orang Lain', 'no_hp' => 'abc123'] + $this->data('user'))
            ->assertSessionHasErrors('no_hp');
    }

    public function test_jamaah_cannot_add_account(): void
    {
        $jamaah = User::factory()->create(['role' => 'user']);

        $this->actingAs($jamaah)
            ->post(route('administrator.users.store'), $this->data('administrator'))
            ->assertRedirect(route('login'));
    }
}
