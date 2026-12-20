<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\JadwalPengajian;
use App\Models\User;
use App\Support\Poin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PoinTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $jamaah;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-02-10 10:00:00');
        $this->admin = User::factory()->create(['role' => 'administrator', 'nama' => 'Admin Uji']);
        $this->jamaah = User::factory()->create(['nama' => 'Jamaah Uji']);
    }

    private function isi(int $bulan, array $jumlah)
    {
        return $this->actingAs($this->admin)->post(route('administrator.poin.simpan'), [
            'tahun' => 2027, 'bulan' => $bulan, 'jumlah' => [$this->jamaah->id => $jumlah],
        ]);
    }

    private function absen(string $tanggal, string $status): void
    {
        $jadwal = JadwalPengajian::create([
            'nama_pengajian' => 'Kelompok', 'tanggal' => $tanggal, 'jam_mulai' => '20:00:00', 'jam_selesai' => '22:00:00',
            'absensi_mulai' => '19:30:00', 'batas_terlambat' => '20:15:00', 'absensi_selesai' => '22:00:00',
            'lokasi' => 'Masjid', 'status' => 'aktif', 'created_by' => $this->admin->id,
        ]);
        Absensi::create([
            'user_id' => $this->jamaah->id, 'jadwal_id' => $jadwal->id, 'tanggal_absensi' => $tanggal,
            'status_kehadiran' => $status, 'metode_absensi' => 'form',
        ]);
    }

    private function total(int $tahun): int
    {
        return array_sum(Poin::perJenis(Poin::kehadiran($tahun, $this->jamaah->id)[$this->jamaah->id] ?? [])) * Poin::nilai();
    }

    public function test_poin_bertambah_setiap_kehadiran_dan_kembali_nol_setiap_tahun(): void
    {
        // contoh alur: bulan pertama daerah, desa, kelompok = 15; bulan kedua daerah, desa = 25
        $this->isi(1, ['daerah' => 1, 'desa' => 1])->assertSessionHasNoErrors();
        $this->absen('2027-01-31', 'terlambat');
        $this->assertSame(15, $this->total(2027));

        $this->isi(2, ['daerah' => 1, 'desa' => 1]);
        $this->assertSame(25, $this->total(2027));
        $this->assertSame([15, 25], Poin::kumulatif(Poin::kehadiran(2027)[$this->jamaah->id], 2027));

        $this->travelTo('2028-01-01 08:00:00');
        $this->assertSame(0, $this->total(Poin::tahunBawaan()));
        $this->assertSame(25, $this->total(2027));
    }

    public function test_kelompok_dihitung_otomatis_per_jadwal_tanpa_izin_dan_sakit(): void
    {
        $this->absen('2027-01-02', 'izin');
        $this->absen('2027-01-09', 'sakit');
        $this->assertSame(0, $this->total(2027));

        // kehadiran 2026 masuk ke tahun 2026, tidak terbawa ke 2027
        $this->absen('2026-12-19', 'hadir');
        $this->assertSame(5, $this->total(2026));
        $this->assertSame(0, $this->total(2027));
    }

    public function test_orang_yang_diwakilkan_punya_poin_sendiri(): void
    {
        $this->absen('2027-01-05', 'hadir');
        $jadwal = JadwalPengajian::first();
        foreach (['Budi  Santoso' => 'hadir', 'Siti' => 'izin'] as $nama => $status) {
            DB::table('absensi_wakil')->insert(['kode_wakil' => 'WK-' . $status, 'jadwal_id' => $jadwal->id, 'diwakili_oleh' => $this->jamaah->id,
                'nama_lengkap' => $nama, 'tanggal_absensi' => '2027-01-05', 'status_kehadiran' => $status]);
        }

        $this->actingAs($this->admin)->post(route('administrator.poin.simpan'), [
            'tahun' => 2027, 'bulan' => 1, 'jumlah' => [$this->jamaah->id => ['daerah' => 0, 'desa' => 0]],
            'wakil' => [
                ['akun' => $this->jamaah->id, 'nama' => 'budi santoso', 'daerah' => 2, 'desa' => 1],
                ['akun' => $this->admin->id, 'nama' => 'budi santoso', 'daerah' => 9, 'desa' => 9], // bukan yang mewakili: diabaikan
            ],
        ])->assertSessionHasNoErrors();

        $wakil = Poin::wakil(2027);
        $this->assertCount(2, $wakil);
        $this->assertSame(['daerah' => 2, 'desa' => 1, 'kelompok' => 1], Poin::perJenis($wakil[$this->jamaah->id . '|budi santoso']['perBulan']));
        $this->assertSame(0, array_sum(Poin::perJenis($wakil[$this->jamaah->id . '|siti']['perBulan'])));
        $this->assertSame(5, $this->total(2027)); // poin akun yang mewakili tidak bertambah

        $this->get(route('administrator.poin.isi', ['bulan' => 1]))->assertOk()->assertSee('Akun sendiri')->assertSee('Budi Santoso');
        $this->get(route('administrator.poin.index'))->assertOk()->assertSee('Budi Santoso');
        $this->get(route('administrator.poin.show', ['user' => $this->jamaah, 'wakil' => 'budi santoso']))->assertOk()->assertSee('Diwakilkan oleh Jamaah Uji');
        $this->get(route('administrator.poin.show', ['user' => $this->jamaah, 'wakil' => 'tidak ada']))->assertNotFound();
    }

    public function test_pemberitahuan_tampil_sampai_ditutup_dan_koreksi_memperbarui_poin(): void
    {
        $this->isi(1, ['daerah' => 1, 'desa' => 2]);
        $this->actingAs($this->jamaah)->get(route('user.dashboard'))->assertOk()
            ->assertSee('Anda mendapat 15 poin. Total poin Anda: 15')
            ->assertSee('Pengajian Desa Januari (+10)');
        $this->post(route('user.poin.dilihat'))->assertRedirect();
        $this->get(route('user.dashboard'))->assertDontSee('Anda mendapat');

        // salah isi dikoreksi: total turun, tanpa pemberitahuan poin baru
        $this->isi(1, ['daerah' => 1, 'desa' => 1]);
        $this->assertSame(10, $this->total(2027));
        $this->actingAs($this->jamaah)->get(route('user.dashboard'))->assertDontSee('Anda mendapat');

        // membuka halaman poin juga menutup pemberitahuan
        $this->isi(2, ['daerah' => 1, 'desa' => 0]);
        $this->actingAs($this->jamaah)->get(route('user.dashboard'))->assertSee('Anda mendapat 5 poin. Total poin Anda: 15');
        $this->get(route('user.poin.index'))->assertOk()->assertSee('Riwayat poin')->assertDontSee('Anda mendapat');
        $this->get(route('user.dashboard'))->assertDontSee('Anda mendapat');
    }

    public function test_isian_tidak_sah_ditolak_dan_perubahan_masuk_log(): void
    {
        $this->isi(1, ['daerah' => 32])->assertSessionHasErrors();
        $this->isi(1, ['daerah' => -1])->assertSessionHasErrors();
        $this->isi(1, ['kelompok' => 1])->assertSessionHasErrors();
        $this->isi(13, ['daerah' => 1])->assertSessionHasErrors('bulan');
        $this->assertSame(0, DB::table('poin_kehadiran')->count());

        $this->isi(1, ['daerah' => 1]);
        $this->isi(1, ['daerah' => 1]);
        $this->assertSame(1, DB::table('activity_logs')->where('halaman', 'poin_kehadiran')->count());
    }

    public function test_halaman_admin_dan_batas_akses(): void
    {
        $this->isi(1, ['daerah' => 2]);
        $this->get(route('administrator.poin.index'))->assertOk()->assertSee('Jamaah Uji');
        $this->get(route('administrator.poin.index', ['bulan' => 1, 'jenis' => 'desa']))->assertOk();
        $this->get(route('administrator.poin.index', ['tahun' => 'x', 'bulan' => '99', 'jenis' => 'x']))->assertOk();
        $this->get(route('administrator.poin.isi'))->assertOk()->assertSee('Februari 2027');
        $this->get(route('administrator.poin.show', $this->jamaah))->assertOk()->assertSee('Poin Jamaah Uji');
        $this->get(route('administrator.poin-saya.index'))->assertOk();
        $this->delete(route('administrator.users.destroy', $this->jamaah))->assertSessionHas('success');
        $this->assertSame(0, DB::table('poin_kehadiran')->count());
    }

    public function test_jamaah_tidak_bisa_mengisi_poin(): void
    {
        $this->actingAs($this->jamaah)->post(route('administrator.poin.simpan'), [
            'tahun' => 2027, 'bulan' => 1, 'jumlah' => [$this->jamaah->id => ['daerah' => 5]],
        ])->assertRedirect();

        $this->assertSame(0, DB::table('poin_kehadiran')->count());
    }
}
