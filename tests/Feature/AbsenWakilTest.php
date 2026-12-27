<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\AbsensiWakil;
use App\Models\JadwalPengajian;
use App\Models\User;
use App\Support\Poin;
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

        // nama dipilih dari akun peserta jadwal
        $data['user_id'] = $this->akun($data['nama_lengkap'])->id;
        unset($data['nama_lengkap']);

        return $this->actingAs($akun)->post(route("{$rute}.wakil.store"), $data + ['jadwal_id' => $this->jadwal->id]);
    }

    private function akun(string $nama): User
    {
        $akun = User::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->first() ?? User::factory()->create(['role' => 'user', 'nama' => $nama]);
        $this->jadwal->pesertaUsers()->syncWithoutDetaching([$akun->id]);

        return $akun;
    }

    /** data lama: nama diketik manual, tanpa akun */
    private function wakilLama(string $nama): AbsensiWakil
    {
        return AbsensiWakil::create(['kode_wakil' => AbsensiWakil::buatKode($nama), 'jadwal_id' => $this->jadwal->id, 'diwakili_oleh' => $this->pencatat->id,
            'nama_lengkap' => $nama, 'tanggal_absensi' => '2026-11-16', 'jam_absensi' => now(), 'status_kehadiran' => 'hadir']);
    }

    public function test_data_lama_dihubungkan_ke_akun_dengan_nama_yang_sama(): void
    {
        $faza = $this->akun('Faza');
        $sudahAbsen = $this->akun('Siti');
        Absensi::create(['user_id' => $sudahAbsen->id, 'jadwal_id' => $this->jadwal->id, 'tanggal_absensi' => '2026-11-16', 'status_kehadiran' => 'izin', 'metode_absensi' => 'form']);
        $cocok = $this->wakilLama(' faza');
        $lewati = [$this->wakilLama('Siti'), $this->wakilLama('Tanpa Akun')];

        $migrasi = require database_path('migrations/2026_12_27_000004_hubungkan_wakil_lama_ke_akun.php');
        $migrasi->up();
        $migrasi->up(); // aman dijalankan ulang

        $absensi = Absensi::where('user_id', $faza->id)->sole();
        $this->assertSame($absensi->id, $cocok->fresh()->absensi_id);
        $this->assertSame(['hadir', 'diwakilkan'], [$absensi->status_kehadiran, $absensi->metode_absensi]);
        foreach ($lewati as $w) {
            $this->assertNull($w->fresh()->absensi_id);
        }
        $this->assertSame(2, Absensi::count());
        $this->actingAs($faza)->get(route('user.absensi.riwayat'))->assertOk()->assertSee('Diwakilkan oleh Ahmad Fauzi');
    }

    public function test_pages_render_for_both_roles(): void
    {
        foreach (['user' => $this->pencatat, 'administrator' => $this->admin] as $role => $akun) {
            $this->actingAs($akun)->get(route("{$role}.wakil.index"))->assertOk();
            $this->actingAs($akun)->get(route("{$role}.wakil.create"))
                ->assertOk()
                ->assertSee('name="user_id"', false)->assertSee('Kategori Kegiatan')->assertSee('Jam Kehadiran');
        }
    }

    public function test_hadir_tercatat_di_akun_yang_diwakili_dan_riwayat_yang_mewakili(): void
    {
        $this->kirim($this->pencatat, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'hadir'])
            ->assertRedirect(route('user.wakil.index'));

        $w = AbsensiWakil::firstOrFail();
        $this->assertSame('WK-NA-001', $w->kode_wakil);
        $this->assertSame('Nur Aisyah', $w->nama_lengkap);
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

        // absensi & poin masuk ke akun yang diwakili, dihitung satu kali
        $nur = $this->akun('Nur Aisyah');
        $absensi = Absensi::sole();
        $this->assertSame([$nur->id, 'hadir', 'diwakilkan'], [$absensi->user_id, $absensi->status_kehadiran, $absensi->metode_absensi]);
        $this->assertSame('On Time — Diwakilkan oleh Ahmad Fauzi', $absensi->keteranganTampil());
        $this->actingAs($nur)->get(route('user.absensi.riwayat'))->assertSee('On Time — Diwakilkan oleh Ahmad Fauzi');
        $this->assertSame(['kelompok' => ['hadir' => 1]], Poin::kehadiran(2026)[$nur->id][11]);
        $this->assertArrayNotHasKey($this->pencatat->id, Poin::kehadiran(2026));
        $this->assertSame([], Poin::wakil(2026));
        $this->actingAs($this->admin)->get(route('administrator.jadwal.show', $this->jadwal))->assertSee('0 akun · 1 diwakilkan');

        // yang diwakili tidak bisa absen lagi, yang mewakili masih bisa
        $this->actingAs($nur)->post(route('user.absensi.store', $this->jadwal), ['status' => 'hadir'])->assertSessionHas('error');
        $this->actingAs($this->pencatat)->post(route('user.absensi.store', $this->jadwal), ['status' => 'hadir'])->assertSessionHas('success');
    }

    public function test_pilihan_nama_hanya_akun_yang_belum_absen(): void
    {
        $belum = $this->akun('Belum Absen');
        $sudah = $this->akun('Sudah Absen');
        Absensi::create(['user_id' => $sudah->id, 'jadwal_id' => $this->jadwal->id, 'tanggal_absensi' => '2026-11-16', 'status_kehadiran' => 'izin', 'metode_absensi' => 'form']);
        $bukanPeserta = User::factory()->create(['role' => 'user', 'nama' => 'Bukan Peserta']);
        $nonaktif = $this->akun('Akun Nonaktif');
        $nonaktif->update(['status' => false]);

        $akun = $this->actingAs($this->pencatat)->get(route('user.wakil.create'))->assertOk()->viewData('akun')[$this->jadwal->id];
        $this->assertSame([$this->admin->id, $belum->id], $akun->pluck('id')->all());

        foreach ([$sudah, $bukanPeserta, $nonaktif, $this->pencatat] as $u) {
            $this->post(route('user.wakil.store'), ['jadwal_id' => $this->jadwal->id, 'user_id' => $u->id, 'status' => 'hadir'])->assertSessionHasErrors('user_id');
        }
        $this->assertSame(0, AbsensiWakil::count());
    }

    public function test_perubahan_dan_penghapusan_sama_di_kedua_data(): void
    {
        $this->kirim($this->pencatat, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'hadir']);
        $w = AbsensiWakil::sole();

        // diubah oleh yang mewakili; nama akun tidak berubah
        $this->put(route('user.wakil.update', $w), ['nama_lengkap' => 'Nama Lain', 'status' => 'sakit', 'keterangan' => 'Demam'])->assertSessionHasNoErrors();
        $a = Absensi::sole();
        $this->assertSame(['sakit', null, 'Demam', 'Nur Aisyah'], [$a->status_kehadiran, $a->jam_absensi, $a->keterangan, $w->refresh()->nama_lengkap]);

        // diubah administrator lewat Absensi Individu
        $this->actingAs($this->admin)->post(route('administrator.absensi.store', $this->jadwal), ['user_id' => $a->user_id, 'status_kehadiran' => 'terlambat', 'keterangan' => 'Macet'])->assertSessionHasNoErrors();
        $this->assertSame(['terlambat', 'Macet'], [$w->refresh()->status_kehadiran, $w->keterangan]);
        $this->assertSame('diwakilkan', $a->refresh()->metode_absensi);
        $this->assertSame('2026-11-16 19:10:00', $w->jam_absensi->format('Y-m-d H:i:s'));

        $this->delete(route('administrator.absensi.destroy', $a));
        $this->assertSame(0, AbsensiWakil::count());

        $this->kirim($this->pencatat, ['nama_lengkap' => 'Nur Aisyah', 'status' => 'hadir'])->assertSessionHasNoErrors();
        $this->delete(route('user.wakil.destroy', AbsensiWakil::sole()));
        $this->assertSame(0, Absensi::count());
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
        $this->kirim($this->admin, ['nama_lengkap' => 'nur aisyah', 'status' => 'hadir'])->assertSessionHasErrors('user_id');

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
        $w = $this->wakilLama('Nur Aisyah');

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
        $this->wakilLama('Nur Aisyah');
        $budi = $this->wakilLama('Budi Santoso');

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
        $w = $this->wakilLama('Nur Aisyah');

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
