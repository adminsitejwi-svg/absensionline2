<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\JadwalPengajian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogAktivitasTest extends TestCase
{
    use RefreshDatabase;

    private function dataJadwal(array $ubah = []): array
    {
        return $ubah + [
            'nama_pengajian' => 'Kajian Ahad',
            'kategori' => 'kelompok',
            'tanggal' => '2026-11-20',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'absensi_mulai' => '07:30',
            'batas_terlambat' => '08:15',
            'absensi_selesai' => '10:00',
            'lokasi' => 'Aula',
            'status' => 'aktif',
            'semua_peserta' => 1,
        ];
    }

    public function test_create_update_delete_are_logged_with_old_and_new_data(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)->post(route('administrator.jadwal.store'), $this->dataJadwal());
        $jadwal = JadwalPengajian::firstOrFail();

        $this->actingAs($admin)->put(route('administrator.jadwal.update', $jadwal), $this->dataJadwal(['lokasi' => 'Masjid Raya']));
        $this->actingAs($admin)->delete(route('administrator.jadwal.destroy', $jadwal));

        $tambah = ActivityLog::where('aksi', 'create')->where('halaman', 'jadwal_pengajian')->firstOrFail();
        $this->assertSame((string) $jadwal->id, $tambah->record_id);
        $this->assertSame('Kajian Ahad', json_decode($tambah->new_data, true)['nama_pengajian']);

        $ubah = ActivityLog::where('aksi', 'update')->where('halaman', 'jadwal_pengajian')->firstOrFail();
        $this->assertSame(['lokasi' => 'Aula'], json_decode($ubah->old_data, true));
        $this->assertSame(['lokasi' => 'Masjid Raya'], json_decode($ubah->new_data, true));

        $hapus = ActivityLog::where('aksi', 'delete')->where('halaman', 'jadwal_pengajian')->firstOrFail();
        $this->assertSame('Masjid Raya', json_decode($hapus->old_data, true)['lokasi']);
    }

    public function test_password_is_never_stored_in_log(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)->post(route('administrator.users.store'), [
            'nama' => 'Jamaah Baru', 'no_hp' => '081355556666', 'role' => 'user',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ]);

        $log = ActivityLog::where('aksi', 'create')->where('halaman', 'users')->firstOrFail();
        $this->assertArrayNotHasKey('password', json_decode($log->new_data, true));
    }

    public function test_log_page_shows_change_log_table(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $this->actingAs($admin)->post(route('administrator.jadwal.store'), $this->dataJadwal());

        $this->actingAs($admin)->get(route('administrator.log.index'))
            ->assertOk()
            ->assertSee('id="logTable"', false)
            ->assertSee('badge-create', false)
            ->assertSee('Jadwal Pengajian')
            ->assertSee('Cari data...', false);
    }

    public function test_detail_old_new_only_for_schedule_changes(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)->post(route('administrator.jadwal.store'), $this->dataJadwal(['nama_pengajian' => 'Pengajian Kelompok']));
        $jadwal = JadwalPengajian::firstOrFail();
        $this->actingAs($admin)->put(route('administrator.jadwal.update', $jadwal), $this->dataJadwal(['nama_pengajian' => 'Pengajian Kelompok 2']));

        $html = $this->actingAs($admin)->get(route('administrator.log.index'))->assertOk()->getContent();

        // hanya baris "Ubah Jadwal Pengajian" yang membawa Data Lama & Data Baru
        $this->assertSame(1, substr_count($html, 'data-old='));
        $this->assertStringContainsString('Pengajian Kelompok 2', $html);
        $this->assertStringNotContainsString('data-record=', $html);
        $this->assertStringNotContainsString('data-ip=', $html);
    }

    public function test_jamaah_cannot_open_log_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get(route('administrator.log.index'))
            ->assertRedirect(route('login'));
    }
}
