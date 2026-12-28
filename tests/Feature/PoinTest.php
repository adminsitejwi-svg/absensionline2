<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\JadwalPengajian;
use App\Models\User;
use App\Support\Poin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

    private function absen(string $tanggal, string $status, string $kategori = 'kelompok'): void
    {
        $jadwal = JadwalPengajian::create([
            'nama_pengajian' => 'Kelompok', 'kategori' => $kategori, 'tanggal' => $tanggal, 'jam_mulai' => '20:00:00', 'jam_selesai' => '22:00:00',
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
        return Poin::poin(Poin::gabung(Poin::perJenis(Poin::kehadiran($tahun, $this->jamaah->id)[$this->jamaah->id] ?? [])));
    }

    public function test_on_time_5_terlambat_4_izin_sakit_tanpa_poin_di_semua_kategori(): void
    {
        foreach (array_keys(Poin::JENIS) as $n => $jenis) {
            foreach (['hadir', 'terlambat', 'izin', 'sakit'] as $i => $status) {
                $this->absen('2027-01-' . sprintf('%02d', $n * 4 + $i + 1), $status, $jenis);
            }
        }

        $perJenis = Poin::perJenis(Poin::kehadiran(2027)[$this->jamaah->id]);
        foreach ($perJenis as $sel) {
            $this->assertSame(['hadir' => 1, 'terlambat' => 1, 'izin' => 1, 'sakit' => 1], $sel);
            $this->assertSame(9, Poin::poin($sel));
        }
        $this->assertSame(27, $this->total(2027));
    }

    public function test_poin_berjalan_dan_kembali_nol_setiap_tahun(): void
    {
        $this->absen('2026-12-19', 'hadir');
        $this->absen('2027-01-31', 'terlambat', 'desa');
        $this->absen('2027-02-02', 'hadir', 'daerah');

        $this->assertSame(5, $this->total(2026));
        $this->assertSame(9, $this->total(2027));
        $this->assertSame([4, 9], Poin::kumulatif(Poin::kehadiran(2027)[$this->jamaah->id], 2027));

        $this->travelTo('2028-01-01 08:00:00');
        $this->assertSame(0, $this->total(Poin::tahunBawaan()));
        $this->assertSame(9, $this->total(2027));
    }

    public function test_nama_lama_tanpa_akun_punya_poin_sendiri(): void
    {
        $this->absen('2027-01-05', 'hadir', 'desa');
        $jadwal = JadwalPengajian::first();
        foreach (['Budi  Santoso' => 'terlambat', 'Siti' => 'izin'] as $nama => $status) {
            DB::table('absensi_wakil')->insert(['kode_wakil' => 'WK-' . $status, 'jadwal_id' => $jadwal->id, 'diwakili_oleh' => $this->jamaah->id,
                'nama_lengkap' => $nama, 'tanggal_absensi' => '2027-01-05', 'status_kehadiran' => $status]);
        }

        $wakil = Poin::wakil(2027);
        $this->assertCount(2, $wakil);
        $this->assertSame(4, Poin::poin($wakil[$this->jamaah->id . '|budi santoso']['perBulan'][1]['desa']));
        $this->assertSame(0, Poin::poin($wakil[$this->jamaah->id . '|siti']['perBulan'][1]['desa']));
        $this->assertSame(5, $this->total(2027)); // poin akun yang mewakili tidak bertambah

        $this->actingAs($this->admin)->get(route('administrator.poin.index'))->assertOk()->assertSee('Budi Santoso');
        $this->get(route('administrator.poin.show', ['user' => $this->jamaah, 'wakil' => 'budi santoso']))->assertOk()->assertSee('Diwakilkan oleh Jamaah Uji');
        $this->get(route('administrator.poin.show', ['user' => $this->jamaah, 'wakil' => 'tidak ada']))->assertNotFound();
    }

    public function test_pemberitahuan_tampil_sampai_ditutup(): void
    {
        $this->absen('2027-01-03', 'izin');
        $this->actingAs($this->jamaah)->get(route('user.dashboard'))->assertOk()->assertDontSee('Anda mendapat');

        $this->absen('2027-01-05', 'hadir', 'desa');
        $this->absen('2027-01-12', 'terlambat', 'desa');
        $this->get(route('user.dashboard'))->assertSee('Anda mendapat 9 poin. Total poin Anda: 9')->assertSee('Pengajian Desa Januari (+9)');
        $this->post(route('user.poin.dilihat'))->assertRedirect();
        $this->get(route('user.dashboard'))->assertDontSee('Anda mendapat');

        // membuka halaman poin juga menutup pemberitahuan
        $this->absen('2027-02-02', 'hadir', 'daerah');
        $this->get(route('user.dashboard'))->assertSee('Anda mendapat 5 poin. Total poin Anda: 14');
        $this->get(route('user.poin.index'))->assertOk()->assertSee('Riwayat poin')->assertDontSee('Anda mendapat')
            ->assertSee('<span class="poin-izin">1</span>', false);
        $this->get(route('user.dashboard'))->assertDontSee('Anda mendapat');
    }

    public function test_halaman_admin_dan_isi_kehadiran_sudah_dihapus(): void
    {
        $this->absen('2027-01-05', 'sakit', 'daerah');
        $this->actingAs($this->admin)->get(route('administrator.poin.index'))->assertOk()
            ->assertSee('Jamaah Uji')->assertSee('<span class="poin-sakit">1</span>', false)->assertDontSee('Isi Kehadiran');
        $this->get(route('administrator.poin.index', ['bulan' => 1, 'jenis' => 'desa']))->assertOk();
        $this->get(route('administrator.poin.index', ['tahun' => 'x', 'bulan' => '99', 'jenis' => 'x']))->assertOk();
        $this->get(route('administrator.poin.show', $this->jamaah))->assertOk()->assertSee('Poin Jamaah Uji');
        $this->get(route('administrator.poin-saya.index'))->assertOk();

        $this->get('/administrator/poin/isi')->assertNotFound();
        $this->assertFalse(Schema::hasTable('poin_kehadiran') || Schema::hasTable('poin_wakil'));
        $this->delete(route('administrator.users.destroy', $this->jamaah))->assertSessionHas('success');
    }

    public function test_grafik_menampilkan_semua_akun_yang_memiliki_poin(): void
    {
        $this->absen('2027-02-01', 'hadir');
        $jadwal = JadwalPengajian::first();
        foreach (range(1, 12) as $n) {
            Absensi::create(['user_id' => User::factory()->create(['nama' => "Remaja {$n}"])->id, 'jadwal_id' => $jadwal->id, 'tanggal_absensi' => '2027-02-01',
                'status_kehadiran' => $n === 12 ? 'izin' : 'terlambat', 'metode_absensi' => 'form']);
        }

        $isi = $this->actingAs($this->admin)->get(route('administrator.poin.index', ['bulan' => 2]))->assertOk()
            ->assertSee('Poin Absensi Remaja Dan Remaji Februari 2027')->getContent();
        preg_match('/data-poin-peringkat="([^"]*)"/', $isi, $m);
        $baris = array_column(json_decode(html_entity_decode($m[1]), true), null, 'nama');
        $this->assertCount(13, $baris); // Jamaah Uji + 12 orang; admin belum memiliki absensi
        $this->assertSame('Jamaah Uji', array_key_first($baris));
        $this->assertSame(['nama' => 'Remaja 12', 'poin' => ['daerah' => 0, 'desa' => 0, 'kelompok' => 0], 'izin' => 1, 'sakit' => 0], $baris['Remaja 12']);

        $this->get(route('administrator.poin.index'))->assertSee('Poin Absensi Remaja Dan Remaji Januari - Desember 2027');
    }

    public function test_grafik_per_bulan_dan_per_tahun_tetap_tampil_saat_disaring(): void
    {
        $this->absen('2026-12-19', 'hadir');
        $this->absen('2027-01-10', 'terlambat', 'desa');
        $this->absen('2027-02-01', 'izin');
        $this->absen('2027-02-02', 'hadir');
        $ambil = function (array $saring) {
            $isi = $this->actingAs($this->admin)->get(route('administrator.poin.index', $saring))->assertOk()->getContent();
            $data = [];
            foreach (['kolom', 'tahunan'] as $nama) {
                $this->assertSame(2, preg_match_all('/data-poin-' . $nama . '="([^"]*)"/', $isi, $m));
                $data[$nama] = array_map(fn ($j) => array_column(json_decode(html_entity_decode($j), true), 'nilai', 'kunci'), $m[1]);
            }
            $this->assertStringContainsString('data-tahun="[2026,2027]"', $isi);
            $this->assertStringContainsString('data-sorot="' . ($saring['bulan'] ?? '') . '"', $isi);

            return $data;
        };

        $semua = $ambil([]);
        $this->assertSame([4, 0], array_slice($semua['kolom'][0]['desa'], 0, 2));
        $this->assertSame([0, 5], array_slice($semua['kolom'][0]['kelompok'], 0, 2));
        $this->assertSame([0, 1], array_slice($semua['kolom'][1]['izin'], 0, 2));
        $this->assertSame(['daerah' => [0, 0], 'desa' => [0, 4], 'kelompok' => [5, 5]], $semua['tahunan'][0]);
        $this->assertSame(['hadir' => [1, 1], 'terlambat' => [0, 1], 'izin' => [0, 1], 'sakit' => [0, 0]], $semua['tahunan'][1]);

        $this->assertSame($semua, $ambil(['bulan' => 2])); // saringan bulan hanya menyorot
        $this->assertSame($semua['tahunan'], $ambil(['tahun' => 2026])['tahunan']);
        $desa = $ambil(['jenis' => 'desa', 'bulan' => 1]);
        $this->assertSame(['daerah' => [0, 0], 'desa' => [0, 4], 'kelompok' => [0, 0]], $desa['tahunan'][0]);
        $this->assertSame([0, 0], $desa['tahunan'][1]['hadir']);
    }

    public function test_halaman_poin_setiap_jadwal(): void
    {
        $this->absen('2027-02-01', 'terlambat', 'desa');
        $jadwal = JadwalPengajian::first();
        $this->absen('2027-02-02', 'hadir'); // jadwal lain tidak ikut dihitung
        $orang = collect(['Ani' => 'hadir', 'Budi' => 'izin', 'Citra' => 'sakit', 'Dewi' => null])->map(function ($status, $nama) use ($jadwal) {
            $u = User::factory()->create(['nama' => $nama]);
            $jadwal->pesertaUsers()->attach($u->id);
            if ($status) {
                Absensi::create(['user_id' => $u->id, 'jadwal_id' => $jadwal->id, 'tanggal_absensi' => '2027-02-01', 'status_kehadiran' => $status, 'metode_absensi' => 'form']);
            }

            return $u;
        });

        $this->actingAs($orang['Ani'])->get(route('administrator.jadwal.poin', $jadwal))->assertRedirect(route('login')); // khusus administrator
        $this->actingAs($this->admin)->get(route('administrator.jadwal.index'))->assertSee(route('administrator.jadwal.poin', $jadwal), false);
        $halaman = $this->get(route('administrator.jadwal.poin', $jadwal))->assertOk()->assertSee('Poin Absensi Remaja Dan Remaji 01 Februari 2027');
        $this->assertSame([['Ani', 5], ['Jamaah Uji', 4], ['Budi', 0], ['Citra', 0], ['Dewi', 0]],
            $halaman->viewData('baris')->map(fn ($b) => [$b['nama'], $b['poin']])->all());
        preg_match('/data-poin-peringkat="([^"]*)"/', $halaman->getContent(), $m);
        $grafik = json_decode(html_entity_decode($m[1]), true);
        $this->assertCount(4, $grafik); // Dewi belum memiliki absensi
        $this->assertSame(['nama' => 'Ani', 'poin' => ['desa' => 5], 'izin' => 0, 'sakit' => 0], $grafik[0]);
    }

    public function test_migrasi_mengubah_catatan_dilihat_menjadi_poin(): void
    {
        $this->absen('2027-01-05', 'terlambat');
        DB::table('poin_dilihat')->insert(['user_id' => $this->jamaah->id, 'data' => '{"2027-1-kelompok":1,"2027-1-desa":2}']);
        (require database_path('migrations/2026_12_27_000003_hapus_isi_kehadiran.php'))->up();
        $this->assertSame('{"2027-1-kelompok":4}', DB::table('poin_dilihat')->value('data'));
        $this->assertNull(Poin::baru($this->jamaah));
    }
}
