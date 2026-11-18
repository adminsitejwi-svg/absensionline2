<?php

namespace Tests\Feature;

use App\Models\AbsensiWakil;
use App\Models\JadwalPengajian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AbsenWakilTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pencatat;

    private JadwalPengajian $jadwal;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-16 19:10:00');

        $this->admin = User::factory()->create(['role' => 'administrator', 'nama' => 'Admin Masjid']);
        $this->pencatat = User::factory()->create(['role' => 'user', 'nama' => 'Ahmad Fauzi']);

        $this->jadwal = JadwalPengajian::create([
            'nama_pengajian' => 'Kajian Rutin', 'tanggal' => '2026-11-16',
            'jam_mulai' => '19:30', 'jam_selesai' => '21:00',
            'absensi_mulai' => '19:00', 'batas_terlambat' => '19:30', 'absensi_selesai' => '21:00',
            'lokasi' => 'Masjid', 'status' => 'aktif', 'created_by' => $this->admin->id,
        ]);
        $this->jadwal->pesertaUsers()->attach($this->pencatat->id);
    }

    private function kirim(User $akun, array $data)
    {
        $rute = $akun->isAdministrator() ? 'administrator' : 'user';

        return $this->actingAs($akun)->post(route("{$rute}.wakil.store"), $data + ['jadwal_id' => $this->jadwal->id]);
    }

    public function test_pages_render_for_both_roles(): void
    {
        foreach (['user' => $this->pencatat, 'administrator' => $this->admin] as $role => $akun) {
            $this->actingAs($akun)->get(route("{$role}.wakil.index"))->assertOk();
            $this->actingAs($akun)->get(route("{$role}.wakil.create"))
                ->assertOk()
                ->assertSee('name="nama_lengkap"', false); // nama diketik manual
        }
    }

    public function test_manual_name_goes_to_history_and_rekap_of_representing_account(): void
    {
        $this->kirim($this->pencatat, ['nama_lengkap' => '  Nur   Aisyah ', 'status' => 'hadir'])
            ->assertRedirect(route('user.wakil.index'));

        $w = AbsensiWakil::firstOrFail();
        $this->assertSame('WK-NA-001', $w->kode_wakil);
        $this->assertSame('Nur Aisyah', $w->nama_lengkap); // spasi dirapikan
        $this->assertSame('hadir', $w->status_kehadiran);
        $this->assertSame($this->pencatat->id, $w->diwakili_oleh);

        // riwayat akun yang mewakili
        $this->actingAs($this->pencatat)->get(route('user.absensi.riwayat'))
            ->assertSee('Mewakili: Nur Aisyah (WK-NA-001)');

        // rekap admin
        $this->actingAs($this->admin)->get(route('administrator.absensi.index'))
            ->assertSee('WK-NA-001')->assertSee('Ahmad Fauzi');
        $this->actingAs($this->admin)->get(route('administrator.jadwal.show', $this->jadwal))
            ->assertSee('WK-NA-001')->assertSee('Nur Aisyah');

        // pencatat tetap bisa absen untuk dirinya sendiri (tabel terpisah)
        $this->assertSame(0, \App\Models\Absensi::count());
    }

    public function test_one_account_can_represent_several_people_and_codes_are_sequential(): void
    {
        $this->kirim($this->admin, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'izin', 'keterangan' => ''])
            ->assertSessionHasErrors('keterangan');

        $this->kirim($this->admin, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'izin', 'keterangan' => 'Ke luar kota'])
            ->assertSessionHasNoErrors();
        $this->kirim($this->admin, ['nama_lengkap' => 'Budi Santoso', 'status' => 'sakit', 'keterangan' => 'Demam'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['WK-NA-001', 'WK-BS-002'], AbsensiWakil::orderBy('id')->pluck('kode_wakil')->all());
    }

    public function test_same_name_cannot_be_recorded_twice_on_same_schedule(): void
    {
        $this->kirim($this->pencatat, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'hadir'])->assertSessionHasNoErrors();
        $this->kirim($this->admin, ['nama_lengkap' => 'nur aisyah', 'status' => 'hadir'])->assertSessionHasErrors('nama_lengkap');

        $this->assertSame(1, AbsensiWakil::count());
    }

    public function test_index_has_view_edit_delete_actions(): void
    {
        $this->kirim($this->pencatat, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'hadir']);
        $w = AbsensiWakil::firstOrFail();

        $this->actingAs($this->pencatat)->get(route('user.wakil.index'))
            ->assertOk()
            ->assertSee('Detail Absensi Diwakilkan')
            ->assertSee(route('user.wakil.edit', $w))
            ->assertSee(route('user.wakil.destroy', $w));

        $this->actingAs($this->pencatat)->get(route('user.wakil.edit', $w))
            ->assertOk()->assertSee('Edit Absensi Diwakilkan')->assertSee('WK-NA-001')->assertSee('value="Nur Aisyah"', false);
    }

    public function test_owner_can_update_and_code_stays(): void
    {
        $this->kirim($this->pencatat, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'hadir']);
        $w = AbsensiWakil::firstOrFail();

        $this->actingAs($this->pencatat)
            ->put(route('user.wakil.update', $w), ['nama_lengkap' => 'Nur Aisyah Zahra', 'status' => 'sakit', 'keterangan' => 'Demam'])
            ->assertRedirect(route('user.wakil.index'));

        $w->refresh();
        $this->assertSame('WK-NA-001', $w->kode_wakil);
        $this->assertSame('Nur Aisyah Zahra', $w->nama_lengkap);
        $this->assertSame('sakit', $w->status_kehadiran);
        $this->assertNull($w->jam_absensi);
        $this->assertSame('Demam', $w->keterangan);

        // keterangan wajib untuk izin / sakit
        $this->actingAs($this->pencatat)
            ->put(route('user.wakil.update', $w), ['nama_lengkap' => 'Nur Aisyah Zahra', 'status' => 'izin', 'keterangan' => ''])
            ->assertSessionHasErrors('keterangan');
    }

    public function test_update_rejects_duplicate_name_on_same_schedule(): void
    {
        $this->kirim($this->pencatat, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'hadir']);
        $this->kirim($this->pencatat, ['nama_lengkap' => 'Budi Santoso', 'status' => 'hadir']);
        $budi = AbsensiWakil::where('nama_lengkap', 'Budi Santoso')->firstOrFail();

        $this->actingAs($this->pencatat)
            ->put(route('user.wakil.update', $budi), ['nama_lengkap' => 'NUR AISYAH', 'status' => 'hadir'])
            ->assertSessionHasErrors('nama_lengkap');

        // menyimpan nama sendiri (tanpa diubah) tetap boleh
        $this->actingAs($this->pencatat)
            ->put(route('user.wakil.update', $budi), ['nama_lengkap' => 'Budi Santoso', 'status' => 'hadir'])
            ->assertSessionHasNoErrors();
    }

    public function test_owner_can_delete_but_others_cannot_touch(): void
    {
        $this->kirim($this->pencatat, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'hadir']);
        $w = AbsensiWakil::firstOrFail();

        $lain = User::factory()->create(['role' => 'user', 'nama' => 'Orang Lain']);
        $this->actingAs($lain)->get(route('user.wakil.edit', $w))->assertForbidden();
        $this->actingAs($lain)->put(route('user.wakil.update', $w), ['nama_lengkap' => 'X Y Z', 'status' => 'hadir'])->assertForbidden();
        $this->actingAs($lain)->delete(route('user.wakil.destroy', $w))->assertForbidden();
        $this->assertSame(1, AbsensiWakil::count());

        $this->actingAs($this->pencatat)->delete(route('user.wakil.destroy', $w))
            ->assertRedirect(route('user.wakil.index'));
        $this->assertSame(0, AbsensiWakil::count());
    }

    public function test_rekap_page_shows_both_tables_and_admin_can_edit_delete_wakil(): void
    {
        $this->kirim($this->pencatat, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'hadir']);
        $w = AbsensiWakil::firstOrFail();

        $this->actingAs($this->admin)->get(route('administrator.absensi.index'))
            ->assertOk()
            ->assertSee('Kode Username')->assertSee('Nama Username')->assertSee('Jam Absensi')->assertSee('Metode')
            ->assertSee('Tanggal &amp; Jam Diwakilkan', false)->assertSee('Diwakilkan Oleh')
            ->assertSee('Export')
            ->assertDontSee('Skor');

        $this->actingAs($this->admin)
            ->put(route('administrator.absensi.wakil.update', $w), ['nama_lengkap' => 'Nur Aisyah Z', 'status_kehadiran' => 'izin', 'keterangan' => ''])
            ->assertSessionHasErrors('keterangan');

        $this->actingAs($this->admin)
            ->put(route('administrator.absensi.wakil.update', $w), ['nama_lengkap' => 'Nur Aisyah Z', 'status_kehadiran' => 'izin', 'keterangan' => 'Pulang kampung'])
            ->assertRedirect(route('administrator.absensi.index', ['tab' => 'wakil']));
        $w->refresh();
        $this->assertSame(['Nur Aisyah Z', 'izin', null, 'WK-NA-001'], [$w->nama_lengkap, $w->status_kehadiran, $w->jam_absensi, $w->kode_wakil]);

        $this->actingAs($this->admin)->delete(route('administrator.absensi.wakil.destroy', $w))
            ->assertRedirect(route('administrator.absensi.index', ['tab' => 'wakil']));
        $this->assertSame(0, AbsensiWakil::count());
    }

    public function test_hadir_only_when_window_open(): void
    {
        Carbon::setTestNow('2026-11-16 18:00:00'); // absensi belum dibuka

        $this->kirim($this->pencatat, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'hadir'])
            ->assertSessionHasErrors('status');

        // izin tetap boleh sebelum dibuka
        $this->kirim($this->pencatat, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'izin', 'keterangan' => 'Acara keluarga'])
            ->assertSessionHasNoErrors();
    }

    public function test_admin_edits_wakil_from_rekap_jadwal_and_returns_to_tab(): void
    {
        $this->kirim($this->pencatat, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'izin', 'keterangan' => 'Acara keluarga']);
        $w = AbsensiWakil::firstOrFail();
        $show = route('administrator.jadwal.show', [$this->jadwal, 'tab' => 'wakil']);

        $this->actingAs($this->admin)->get($show)
            ->assertOk()->assertSee('Rekap Jadwal')->assertSee('tabelWakil', false)
            ->assertSee('WK-NA-001')->assertDontSee('Tambah Absen');

        $this->actingAs($this->admin)->put(route('administrator.absensi.wakil.update', $w), [
            'nama_lengkap' => 'Nur Aisyah', 'status_kehadiran' => 'sakit', 'keterangan' => 'Demam', '_dari' => 'jadwal',
        ])->assertRedirect($show);
        $this->assertSame('sakit', $w->refresh()->status_kehadiran);

        $this->actingAs($this->admin)->delete(route('administrator.absensi.wakil.destroy', $w), ['_dari' => 'jadwal'])
            ->assertRedirect($show);
        $this->assertSame(0, AbsensiWakil::count());
    }
}
