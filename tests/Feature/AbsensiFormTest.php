<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\JadwalPengajian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AbsensiFormTest extends TestCase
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
            'kategori' => 'desa',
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
        $this->assertSame('desa', $jadwal->kategori);
        $this->assertTrue($jadwal->peserta()->where('user_id', $this->jamaah->id)->exists());
        $this->assertTrue($jadwal->peserta()->where('user_id', $this->admin->id)->exists());
    }

    public function test_kategori_wajib_dan_otomatis_tampil_di_form_absensi(): void
    {
        $jadwal = $this->jadwal(['kategori' => 'daerah']);
        $this->actingAs($this->admin)->get(route('administrator.jadwal.edit', $jadwal))
            ->assertSee('<option value="daerah" selected>Daerah</option>', false);
        $this->actingAs($this->jamaah)->get(route('user.absensi.form', $jadwal))
            ->assertOk()
            ->assertSee('id="kategori" class="rf-input" value="Daerah" readonly', false)
            ->assertSee('<option value="hadir" selected>', false);
        $this->actingAs($this->jamaah)->post(route('user.absensi.store', $jadwal), ['status' => 'hadir'])->assertSessionHas('success');

        foreach ([[], ['kategori' => 'lainnya']] as $isi) {
            $this->actingAs($this->admin)->post(route('administrator.jadwal.store'), $isi)->assertSessionHasErrors('kategori');
        }
    }

    public function test_participant_list_contains_all_active_accounts(): void
    {
        $nonaktif = $this->jamaah->replicate(['kode_pengguna'])->fill(['nama' => 'Akun Nonaktif', 'no_hp' => '089999999999']);
        $nonaktif->status = false;
        $nonaktif->save();

        $this->actingAs($this->admin)->get(route('administrator.jadwal.create'))
            ->assertOk()
            ->assertSee('Semua akun aktif (2)')
            ->assertSee('name="peserta[]" value="' . $this->jamaah->id . '"', false)
            ->assertSee('name="peserta[]" value="' . $this->admin->id . '"', false)
            ->assertDontSee('name="peserta[]" value="' . $nonaktif->id . '"', false);

        // akun administrator juga dapat dipilih satu per satu
        $jadwal = $this->jadwal();
        $this->actingAs($this->admin)->put(route('administrator.jadwal.update', $jadwal), [
            'nama_pengajian' => 'Kajian Pilihan',
            'kategori' => 'kelompok',
            'tanggal' => '2026-11-16',
            'jam_mulai' => '19:30',
            'jam_selesai' => '21:00',
            'absensi_mulai' => '19:00',
            'batas_terlambat' => '19:30',
            'absensi_selesai' => '21:00',
            'lokasi' => 'Masjid',
            'status' => 'aktif',
            'peserta' => [$this->admin->id],
        ])->assertSessionHasNoErrors();
        $this->assertSame([$this->admin->id], $jadwal->peserta()->pluck('user_id')->all());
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
            'kategori' => 'kelompok',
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

    public function test_form_is_filled_from_account_and_schedule(): void
    {
        $jadwal = $this->jadwal();

        $this->actingAs($this->jamaah)->get(route('user.absensi.index'))
            ->assertSee(route('user.absensi.form', $jadwal), false);

        $this->actingAs($this->jamaah)->get(route('user.absensi.form', $jadwal))
            ->assertOk()
            ->assertSee('value="' . e($this->jamaah->nama) . '" readonly', false)
            ->assertSee('value="Kajian Rutin" readonly', false)
            ->assertSee('value="19:10:00" readonly', false)
            ->assertSee('id="grupDeskripsi" class="rf-group hidden"', false)
            ->assertDontSee('Face ID');
    }

    public function test_hadir_uses_server_time_and_logged_in_account(): void
    {
        $jadwal = $this->jadwal();

        // nama, jam & deskripsi kiriman untuk Hadir diabaikan
        $this->actingAs($this->jamaah)->post(route('user.absensi.store', $jadwal), [
            'status' => 'hadir', 'nama' => 'Orang Lain', 'user_id' => $this->admin->id, 'jam_absensi' => '2026-11-16 18:00:00',
        ])->assertRedirect(route('user.absensi.riwayat'));

        $absen = Absensi::sole();
        $this->assertSame($this->jamaah->id, $absen->user_id);
        $this->assertSame('hadir', $absen->status_kehadiran);
        $this->assertSame('form', $absen->metode_absensi);
        $this->assertSame('2026-11-16 19:10:00', $absen->jam_absensi->format('Y-m-d H:i:s'));
        $this->assertNull($absen->keterangan);

        $this->actingAs($this->jamaah)->get(route('user.absensi.riwayat'))->assertOk()->assertSee('ti-clipboard-check"></i> Form', false);
    }

    public function test_attendance_after_late_limit_is_terlambat(): void
    {
        Carbon::setTestNow('2026-11-16 19:45:00');
        $jadwal = $this->jadwal();

        $this->actingAs($this->jamaah)->post(route('user.absensi.store', $jadwal), ['status' => 'hadir'])->assertRedirect();

        $this->assertSame('terlambat', Absensi::sole()->status_kehadiran);
    }

    public function test_hadir_tampil_dengan_keterangan_on_time_atau_terlambat(): void
    {
        foreach (['19:10' => 'On Time', '19:45' => 'Terlambat'] as $jam => $keterangan) {
            Carbon::setTestNow("2026-11-16 {$jam}:00");
            Absensi::query()->delete();
            $jadwal = $this->jadwal();

            $this->actingAs($this->jamaah)->post(route('user.absensi.store', $jadwal), ['status' => 'hadir'])
                ->assertSessionHas('success', "Absensi berhasil dicatat: Hadir ({$keterangan}) pukul {$jam}.");
            $this->actingAs($this->jamaah)->get(route('user.absensi.index'))->assertSee("Tercatat {$jam} · {$keterangan}");

            foreach ([[$this->jamaah, route('user.absensi.riwayat')], [$this->admin, route('administrator.absensi.index')], [$this->admin, route('administrator.jadwal.show', $jadwal)]] as [$akun, $url]) {
                $isi = $this->actingAs($akun)->get($url)->assertOk()->getContent();
                $this->assertStringContainsString('badge badge-hadir"><i class="ti ti-circle-check"></i> Hadir</span>', $isi, $url);
                $this->assertStringNotContainsString('badge badge-terlambat', $isi, $url);
                $this->assertMatchesRegularExpression('~<td class="(wrap|rk-long)">' . $keterangan . '</td>~', $isi, $url);
            }
        }

        $absensi = Absensi::sole();
        $this->assertSame('Terlambat — ban bocor', $absensi->fill(['keterangan' => 'ban bocor'])->keteranganTampil());
        $this->assertSame('Demam', $absensi->fill(['status_kehadiran' => 'izin', 'keterangan' => 'Demam'])->keteranganTampil());
    }

    public function test_izin_and_sakit_require_description(): void
    {
        foreach (['izin', 'sakit'] as $status) {
            $jadwal = $this->jadwal();

            $this->actingAs($this->jamaah)->post(route('user.absensi.store', $jadwal), ['status' => $status, 'keterangan' => '  '])
                ->assertSessionHasErrors('keterangan');

            $this->actingAs($this->jamaah)->post(route('user.absensi.store', $jadwal), ['status' => $status, 'keterangan' => 'Demam tinggi'])
                ->assertRedirect(route('user.absensi.riwayat'));

            $this->assertDatabaseHas('absensi', [
                'user_id' => $this->jamaah->id, 'jadwal_id' => $jadwal->id, 'status_kehadiran' => $status,
                'metode_absensi' => 'form', 'keterangan' => 'Demam tinggi', 'jam_absensi' => null,
            ]);
        }
    }

    public function test_description_is_shown_again_after_failed_submit(): void
    {
        $jadwal = $this->jadwal();

        $this->actingAs($this->jamaah)->from(route('user.absensi.form', $jadwal))->followingRedirects()
            ->post(route('user.absensi.store', $jadwal), ['status' => 'sakit', 'keterangan' => ''])
            ->assertOk()
            ->assertSee('Deskripsi wajib diisi untuk Izin / Sakit.')
            ->assertSee('id="grupDeskripsi" class="rf-group"', false);
    }

    public function test_only_hadir_izin_sakit_are_accepted(): void
    {
        $jadwal = $this->jadwal();

        foreach (['terlambat', 'alpa', ''] as $status) {
            $this->actingAs($this->jamaah)->post(route('user.absensi.store', $jadwal), ['status' => $status, 'keterangan' => 'x'])
                ->assertSessionHasErrors('status');
        }
        $this->assertSame(0, Absensi::count());
    }

    public function test_attendance_rejected_outside_window_or_not_participant(): void
    {
        $belumDibuka = $this->jadwal(['absensi_mulai' => '19:20', 'batas_terlambat' => '19:40']);
        $ditutup = $this->jadwal(['absensi_selesai' => '19:05']);
        $bukanPeserta = $this->jadwal();
        $bukanPeserta->pesertaUsers()->detach();

        foreach ([$belumDibuka, $ditutup, $bukanPeserta] as $jadwal) {
            $this->actingAs($this->jamaah)->get(route('user.absensi.form', $jadwal))->assertRedirect(route('user.absensi.index'));
            $this->actingAs($this->jamaah)->post(route('user.absensi.store', $jadwal), ['status' => 'hadir'])->assertSessionHas('error');
        }
        $this->assertSame(0, Absensi::count());
    }

    public function test_cannot_attend_twice(): void
    {
        $jadwal = $this->jadwal();

        $this->actingAs($this->jamaah)->post(route('user.absensi.store', $jadwal), ['status' => 'hadir'])->assertSessionHas('success');
        $this->actingAs($this->jamaah)->post(route('user.absensi.store', $jadwal), ['status' => 'izin', 'keterangan' => 'lagi'])->assertSessionHas('error');

        $this->assertSame('hadir', Absensi::sole()->status_kehadiran);
    }

    public function test_admin_can_attend_own_absensi_and_becomes_participant(): void
    {
        $jadwal = $this->jadwal(); // admin bukan peserta

        $this->actingAs($this->admin)->get(route('administrator.absen.index'))
            ->assertOk()->assertSee(route('administrator.absen.form', $jadwal), false);
        $this->actingAs($this->admin)->get(route('administrator.absen.form', $jadwal))
            ->assertOk()->assertSee(route('administrator.absen.store', $jadwal), false);

        $this->actingAs($this->admin)->post(route('administrator.absen.store', $jadwal), ['status' => 'hadir'])
            ->assertRedirect(route('administrator.absen.riwayat'));

        $this->assertDatabaseHas('absensi', ['user_id' => $this->admin->id, 'jadwal_id' => $jadwal->id]);
        $this->assertTrue($jadwal->peserta()->where('user_id', $this->admin->id)->exists());
    }

    public function test_jamaah_cannot_open_admin_absen_pages(): void
    {
        $this->actingAs($this->jamaah)->get(route('administrator.absen.index'))->assertRedirect(route('login'));
    }

    public function test_form_record_changed_to_izin_by_admin_becomes_manual(): void
    {
        $jadwal = $this->jadwal();
        $this->actingAs($this->jamaah)->post(route('user.absensi.store', $jadwal), ['status' => 'hadir']);

        $ubah = fn (string $status) => $this->actingAs($this->admin)->post(route('administrator.absensi.store', $jadwal), [
            'user_id' => $this->jamaah->id, 'status_kehadiran' => $status,
        ]);

        $ubah('terlambat');
        $this->assertSame('form', Absensi::sole()->metode_absensi);

        $ubah('izin');
        $this->assertSame('manual', Absensi::sole()->metode_absensi);
        $this->assertNull(Absensi::sole()->jam_absensi);

        $this->actingAs($this->admin)->get(route('administrator.jadwal.show', $jadwal))->assertOk()->assertDontSee('Face ID');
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
