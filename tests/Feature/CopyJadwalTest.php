<?php

namespace Tests\Feature;

use App\Models\JadwalPengajian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CopyJadwalTest extends TestCase
{
    use RefreshDatabase;

    private function jadwal(array $atribut = []): JadwalPengajian
    {
        return new JadwalPengajian($atribut + [
            'nama_pengajian' => 'Pengajian Muda Mudi Kelompok', 'tanggal' => '2026-12-19',
            'jam_mulai' => '20:00:00', 'jam_selesai' => '22:00:00', 'absensi_mulai' => '19:30:00',
            'batas_terlambat' => '20:15:00', 'absensi_selesai' => '22:00:00',
            'lokasi' => 'Masjid Khoirunnajah', 'status' => 'aktif',
        ]);
    }

    public function test_teks_sama_persis_dengan_format_agenda(): void
    {
        $harapan = implode("\n", [
            '📅 *AGENDA MUDA-MUDI KELOMPOK* 📅',
            '',
            '*Pengajian Muda Mudi Kelompok*',
            '',
            '🗓️ : *Sabtu, 19/12/2026*',
            '⏰ : *20.00 - selesai*',
            '🕌 : *Masjid Khoirunnajah*',
            "📚 : - *Al Qur'an ( Bacaan )*",
            '     ',
            '        - *musyawarah muda mudi*',
            '      ',
            '        - Nb : Amal Sholih bisa membawa uang kas 10rb (1 bulan)',
            '',
            '_*Semoga Alloh paring Aman, Selamat, Lancar, Barokah*_',
            '*اَلْحَمْدُلِلّهِ جَزَاكُمُ اللّهُ خَيْرَا*',
        ]);
        $isi = ["Al Qur'an ( Bacaan )", 'musyawarah muda mudi', 'Nb : Amal Sholih bisa membawa uang kas 10rb (1 bulan)'];

        $this->assertSame($harapan, $this->jadwal(['keterangan' => implode("\r\n", $isi)])->teksAgenda());
        $this->assertSame($harapan, $this->jadwal(['keterangan' => '- ' . implode("\r\n \r\n- ", $isi)])->teksAgenda());
    }

    public function test_judul_agenda_mengikuti_kategori(): void
    {
        $this->assertStringStartsWith('📅 *AGENDA MUDA-MUDI DESA* 📅', $this->jadwal(['kategori' => 'desa'])->teksAgenda());
    }

    public function test_baris_lanjutan_dan_keterangan_kosong(): void
    {
        $teks = $this->jadwal(['keterangan' => "- Al Qur'an\r\n          Surat Az Zukhruf\r\n \r\n- K. Jannah\r\n    Halaman : 44"])->teksAgenda();
        $this->assertStringContainsString("📚 : - *Al Qur'an*\n          *Surat Az Zukhruf*\n     \n        - *K. Jannah*\n          *Halaman : 44*\n\n_*Semoga", $teks);

        $this->assertStringNotContainsString('📚', $this->jadwal(['keterangan' => null])->teksAgenda());
    }

    public function test_spasi_khusus_hasil_tempel_tidak_merusak_huruf_tebal(): void
    {
        $teks = $this->jadwal(['lokasi' => "Masjid\u{00A0}", 'keterangan' => "- Al Qur'an\r\n\u{00A0}\u{00A0} Surat Az Zukhruf\r\n\u{00A0}\r\n-\u{00A0}K. Jannah"])->teksAgenda();

        $this->assertStringContainsString("🕌 : *Masjid*\n📚 : - *Al Qur'an*\n          *Surat Az Zukhruf*\n     \n        - *K. Jannah*\n\n", $teks);
    }

    public function test_tombol_copy_ada_di_daftar_jadwal(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $jadwal = $this->jadwal(['created_by' => $admin->id, 'keterangan' => "Al Qur'an"]);
        $jadwal->save();

        $this->actingAs($admin)->get(route('administrator.jadwal.index'))
            ->assertOk()->assertSee('data-teks="' . e($jadwal->teksAgenda()) . '"', false);
    }
}
