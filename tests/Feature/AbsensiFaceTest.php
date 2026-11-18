<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\FaceTemplate;
use App\Models\JadwalPengajian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AbsensiFaceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $jamaah;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-16 19:10:00');

        $this->admin = User::factory()->create(['role' => 'administrator']);
        $this->jamaah = User::factory()->create(['role' => 'user']);
    }

    private function descriptor(float $geser = 0.0): array
    {
        return array_map(fn ($i) => round(sin($i) * 0.1 + $geser, 6), range(0, 127));
    }

    private function daftarkanWajah(User $user, array $descriptor): void
    {
        FaceTemplate::create([
            'user_id' => $user->id,
            'face_encoding' => $descriptor,
            'algorithm_version' => 'test',
            'registered_by' => $user->id,
            'consent_at' => now(),
            'registered_at' => now(),
            'status' => true,
        ]);
    }

    private function jadwal(array $atribut = []): JadwalPengajian
    {
        $jadwal = JadwalPengajian::create($atribut + [
            'nama_pengajian' => 'Kajian Rutin',
            'tanggal' => '2026-11-16',
            'jam_mulai' => '19:30',
            'jam_selesai' => '21:00',
            'absensi_mulai' => '19:00',
            'batas_terlambat' => '19:30',
            'absensi_selesai' => '21:00',
            'lokasi' => 'Masjid',
            'status' => 'aktif',
            'created_by' => $this->admin->id,
        ]);
        $jadwal->pesertaUsers()->attach($this->jamaah->id);

        return $jadwal;
    }

    public function test_pages_render_for_each_role(): void
    {
        $jadwal = $this->jadwal();

        foreach (['administrator.dashboard', 'administrator.jadwal.index', 'administrator.jadwal.create', 'administrator.absensi.index', 'administrator.users.index', 'administrator.log.index'] as $route) {
            $this->actingAs($this->admin)->get(route($route))->assertOk();
        }
        $this->actingAs($this->admin)->get(route('administrator.jadwal.show', $jadwal))->assertOk();
        $this->actingAs($this->admin)->get(route('administrator.jadwal.edit', $jadwal))->assertOk();

        foreach (['user.dashboard', 'user.absensi.index', 'user.absensi.riwayat', 'profile.index'] as $route) {
            $this->actingAs($this->jamaah)->get(route($route))->assertOk();
        }

        // login terpisah per peran: jamaah tidak punya login administrator -> diarahkan ke halaman login
        auth()->forgetGuards();
        $this->actingAs($this->jamaah)->get(route('administrator.dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboards_show_prayer_card_and_upcoming_schedule(): void
    {
        $this->jadwal(['nama_pengajian' => 'Kajian Mendatang', 'tanggal' => '2026-11-18']);
        $this->jadwal(['nama_pengajian' => 'Kajian Lampau', 'tanggal' => '2026-11-10']);

        foreach ([[$this->admin, 'administrator.dashboard'], [$this->jamaah, 'user.dashboard']] as [$akun, $rute]) {
            $this->actingAs($akun)->get(route($rute))
                ->assertOk()
                ->assertSee('id="waktuSholat"', false)
                // pilihan lokasi: Provinsi -> Kabupaten/Kota dari data 514 kabupaten/kota
                ->assertSee('data-ws="provinsi"', false)
                ->assertSee('assets/theme/wilayah-indonesia.js', false)
                ->assertSee('Jadwal Pengajian Mendatang')
                ->assertSee('Kajian Mendatang');
        }

        // jadwal yang sudah lewat tidak masuk kartu mendatang (dashboard admin tetap punya kartu "Jadwal Terbaru")
        $this->actingAs($this->jamaah)->get(route('user.dashboard'))->assertDontSee('Kajian Lampau');
    }

    public function test_admin_creates_schedule_with_all_participants(): void
    {
        $this->actingAs($this->admin)->post(route('administrator.jadwal.store'), [
            'nama_pengajian' => 'Kajian Ahad',
            'tanggal' => '2026-11-20',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'absensi_mulai' => '07:30',
            'batas_terlambat' => '08:15',
            'absensi_selesai' => '10:00',
            'lokasi' => 'Aula',
            'status' => 'aktif',
            'semua_peserta' => 1,
        ])->assertRedirect(route('administrator.jadwal.index'));

        $jadwal = JadwalPengajian::where('nama_pengajian', 'Kajian Ahad')->firstOrFail();
        $this->assertTrue($jadwal->peserta()->where('user_id', $this->jamaah->id)->exists());
    }

    public function test_jadwal_index_has_view_popup_and_rekap_button(): void
    {
        $jadwal = $this->jadwal(['keterangan' => 'Bawa mushaf']);

        $this->actingAs($this->admin)->get(route('administrator.jadwal.index'))
            ->assertOk()
            ->assertSee('lihatJadwal(', false)
            ->assertSee('Bawa mushaf')
            ->assertSee(route('administrator.jadwal.show', $jadwal), false);

        $this->actingAs($this->admin)->put(route('administrator.jadwal.update', $jadwal), [
            'nama_pengajian' => 'Kajian Rutin Baru',
            'tanggal' => '2026-11-16',
            'jam_mulai' => '19:30',
            'jam_selesai' => '21:00',
            'absensi_mulai' => '19:00',
            'batas_terlambat' => '19:30',
            'absensi_selesai' => '21:00',
            'lokasi' => 'Masjid',
            'status' => 'aktif',
            'semua_peserta' => 1,
        ])->assertRedirect(route('administrator.jadwal.index'));
    }

    public function test_user_registers_face(): void
    {
        $sampel = array_fill(0, 5, $this->descriptor());

        $this->actingAs($this->jamaah)
            ->postJson(route('profile.wajah.store'), ['persetujuan' => 1, 'descriptors' => $sampel])
            ->assertOk();

        $this->assertTrue($this->jamaah->fresh()->hasActiveFace());
    }

    public function test_face_already_used_by_other_account_is_rejected(): void
    {
        $lain = User::factory()->create();
        $this->daftarkanWajah($lain, $this->descriptor());

        $this->actingAs($this->jamaah)
            ->postJson(route('profile.wajah.store'), ['persetujuan' => 1, 'descriptors' => array_fill(0, 5, $this->descriptor(0.001))])
            ->assertStatus(422);
    }

    public function test_matching_face_records_attendance_as_hadir(): void
    {
        $this->daftarkanWajah($this->jamaah, $this->descriptor());
        $jadwal = $this->jadwal();

        $this->actingAs($this->jamaah)
            ->postJson(route('user.absensi.store', $jadwal), ['descriptor' => $this->descriptor(0.002), 'liveness' => 1])
            ->assertOk()
            ->assertJson(['status' => 'hadir']);

        $this->assertDatabaseHas('absensi', [
            'user_id' => $this->jamaah->id,
            'jadwal_id' => $jadwal->id,
            'status_kehadiran' => 'hadir',
            'metode_absensi' => 'face_recognition',
        ]);
    }

    public function test_attendance_after_late_limit_is_terlambat(): void
    {
        Carbon::setTestNow('2026-11-16 19:45:00');
        $this->daftarkanWajah($this->jamaah, $this->descriptor());
        $jadwal = $this->jadwal();

        $this->actingAs($this->jamaah)
            ->postJson(route('user.absensi.store', $jadwal), ['descriptor' => $this->descriptor(), 'liveness' => 1])
            ->assertOk()
            ->assertJson(['status' => 'terlambat']);
    }

    public function test_different_face_is_rejected(): void
    {
        $this->daftarkanWajah($this->jamaah, $this->descriptor());
        $jadwal = $this->jadwal();

        $this->actingAs($this->jamaah)
            ->postJson(route('user.absensi.store', $jadwal), ['descriptor' => $this->descriptor(0.08), 'liveness' => 1])
            ->assertStatus(422);

        $this->assertSame(0, Absensi::count());
    }

    public function test_attendance_rejected_outside_window_or_not_participant(): void
    {
        $this->daftarkanWajah($this->jamaah, $this->descriptor());
        $belumDibuka = $this->jadwal(['absensi_mulai' => '19:20', 'batas_terlambat' => '19:40']);

        $this->actingAs($this->jamaah)
            ->postJson(route('user.absensi.store', $belumDibuka), ['descriptor' => $this->descriptor(), 'liveness' => 1])
            ->assertStatus(422);

        $bukanPeserta = $this->jadwal();
        $bukanPeserta->pesertaUsers()->detach();

        $this->actingAs($this->jamaah)
            ->postJson(route('user.absensi.store', $bukanPeserta), ['descriptor' => $this->descriptor(), 'liveness' => 1])
            ->assertStatus(422);

        $this->assertSame(0, Absensi::count());
    }

    public function test_cannot_attend_twice(): void
    {
        $this->daftarkanWajah($this->jamaah, $this->descriptor());
        $jadwal = $this->jadwal();
        $data = ['descriptor' => $this->descriptor(), 'liveness' => 1];

        $this->actingAs($this->jamaah)->postJson(route('user.absensi.store', $jadwal), $data)->assertOk();
        $this->actingAs($this->jamaah)->postJson(route('user.absensi.store', $jadwal), $data)->assertStatus(422);
    }

    public function test_admin_can_attend_own_absensi_and_becomes_participant(): void
    {
        $this->daftarkanWajah($this->admin, $this->descriptor());
        $jadwal = $this->jadwal(); // admin bukan peserta

        foreach (['administrator.absen.index', 'administrator.absen.riwayat'] as $route) {
            $this->actingAs($this->admin)->get(route($route))->assertOk();
        }
        $this->actingAs($this->admin)->get(route('administrator.absen.index'))
            ->assertSee(route('administrator.absen.scan', $jadwal), false);
        $this->actingAs($this->admin)->get(route('administrator.absen.scan', $jadwal))
            ->assertOk()
            ->assertSee(route('administrator.absen.store', $jadwal), false);

        $this->actingAs($this->admin)
            ->postJson(route('administrator.absen.store', $jadwal), ['descriptor' => $this->descriptor(0.002), 'liveness' => 1])
            ->assertOk()
            ->assertJson(['status' => 'hadir', 'redirect' => route('administrator.absen.riwayat')]);

        $this->assertDatabaseHas('absensi', ['user_id' => $this->admin->id, 'jadwal_id' => $jadwal->id]);
        $this->assertTrue($jadwal->peserta()->where('user_id', $this->admin->id)->exists());
    }

    public function test_jamaah_cannot_open_admin_absen_pages(): void
    {
        $this->actingAs($this->jamaah)->get(route('administrator.absen.index'))->assertRedirect(route('login'));
    }

    public function test_face_id_record_changed_to_izin_becomes_manual(): void
    {
        $this->daftarkanWajah($this->jamaah, $this->descriptor());
        $jadwal = $this->jadwal();

        $this->actingAs($this->jamaah)
            ->postJson(route('user.absensi.store', $jadwal), ['descriptor' => $this->descriptor(), 'liveness' => 1])
            ->assertOk();

        // tetap hadir/terlambat -> tetap Face ID
        $this->actingAs($this->admin)->post(route('administrator.absensi.store', $jadwal), [
            'user_id' => $this->jamaah->id, 'status_kehadiran' => 'terlambat',
        ]);
        $absen = Absensi::firstOrFail();
        $this->assertSame('face_recognition', $absen->metode_absensi);
        $this->assertNotNull($absen->confidence_score);

        // diubah izin -> manual, data verifikasi wajah dikosongkan
        $this->actingAs($this->admin)->post(route('administrator.absensi.store', $jadwal), [
            'user_id' => $this->jamaah->id, 'status_kehadiran' => 'izin',
        ]);
        $absen->refresh();
        $this->assertSame('manual', $absen->metode_absensi);
        $this->assertNull($absen->confidence_score);
        $this->assertNull($absen->jam_absensi);

        $this->assertSame(0, Absensi::where('metode_absensi', 'face_recognition')
            ->whereNotIn('status_kehadiran', ['hadir', 'terlambat'])->count());
    }

    public function test_user_submits_izin_from_scan_page_without_face(): void
    {
        $jadwal = $this->jadwal(); // jamaah belum daftar wajah

        // halaman scan tetap bisa dibuka, pilihan Hadir dinonaktifkan
        $this->actingAs($this->jamaah)->get(route('user.absensi.scan', $jadwal))
            ->assertOk()
            ->assertSee('id="pilihStatus"', false)
            ->assertSee(route('user.absensi.izin', $jadwal), false);

        // keterangan wajib
        $this->actingAs($this->jamaah)->post(route('user.absensi.izin', $jadwal), ['status' => 'sakit', 'keterangan' => ''])
            ->assertSessionHasErrors('keterangan');

        $this->actingAs($this->jamaah)->post(route('user.absensi.izin', $jadwal), ['status' => 'sakit', 'keterangan' => 'Demam tinggi'])
            ->assertRedirect(route('user.absensi.riwayat'));

        $this->assertDatabaseHas('absensi', [
            'user_id' => $this->jamaah->id, 'jadwal_id' => $jadwal->id,
            'status_kehadiran' => 'sakit', 'metode_absensi' => 'manual', 'keterangan' => 'Demam tinggi',
        ]);

        // tidak bisa mengajukan dua kali / lalu absen hadir
        $this->actingAs($this->jamaah)->post(route('user.absensi.izin', $jadwal), ['status' => 'izin', 'keterangan' => 'lagi'])
            ->assertSessionHas('error');
    }

    public function test_izin_only_accepts_izin_or_sakit(): void
    {
        $jadwal = $this->jadwal();

        $this->actingAs($this->jamaah)->post(route('user.absensi.izin', $jadwal), ['status' => 'hadir', 'keterangan' => 'curang'])
            ->assertSessionHasErrors('status');
        $this->assertSame(0, Absensi::count());
    }

    public function test_hadir_still_requires_face(): void
    {
        $jadwal = $this->jadwal();

        $this->actingAs($this->jamaah)
            ->postJson(route('user.absensi.store', $jadwal), ['descriptor' => $this->descriptor(), 'liveness' => 1])
            ->assertStatus(422);
    }

    public function test_admin_records_manual_izin(): void
    {
        $jadwal = $this->jadwal();

        $this->actingAs($this->admin)->post(route('administrator.absensi.store', $jadwal), [
            'user_id' => $this->jamaah->id,
            'status_kehadiran' => 'izin',
            'keterangan' => 'Ada keperluan keluarga',
        ])->assertRedirect();

        $this->assertDatabaseHas('absensi', ['user_id' => $this->jamaah->id, 'status_kehadiran' => 'izin', 'metode_absensi' => 'manual']);
    }
}
