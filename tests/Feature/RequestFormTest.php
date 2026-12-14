<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\RequestForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RequestFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RequestForm::lupakan();
    }

    private function fields(): array
    {
        return [
            ['id' => 'fnama1', 'tipe' => 'teks', 'label' => 'Nama kegiatan', 'wajib' => true],
            ['id' => 'fpilih', 'tipe' => 'pilihan', 'label' => 'Kehadiran', 'opsi' => ['Hadir', 'Tidak'], 'wajib' => true],
            ['id' => 'fbagi1', 'tipe' => 'bagian', 'label' => 'Lampiran'],
            ['id' => 'ffile1', 'tipe' => 'file', 'label' => 'Bukti', 'wajib' => false],
        ];
    }

    /** admin membuat request untuk $target, lalu mengembalikan id-nya */
    private function buat(User $admin, array $target, array $lain = []): int
    {
        $this->actingAs($admin)->post(route('request.kelola.simpan', ['peran' => 'administrator']), $lain + [
            'judul' => 'Pendataan Desember',
            'deskripsi' => 'Mohon diisi',
            'halaman' => 'riwayat',
            'status' => 'aktif',
            'fields_json' => json_encode($this->fields()),
            'target' => array_map(fn ($u) => $u->id, $target),
        ])->assertSessionHas('success');

        return (int) DB::table('request_form')->max('id');
    }

    public function test_admin_creates_request_and_target_fills_it(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'administrator']);
        $jamaah = User::factory()->create(['role' => 'user']);
        $id = $this->buat($admin, [$jamaah]);

        $this->assertSame(4, count(RequestForm::fields(DB::table('request_form')->value('fields'))));

        // jamaah melihat request di daftar & sidebar badge
        $this->actingAs($jamaah)->get(route('request.index', ['peran' => 'user']))
            ->assertOk()->assertSee('Pendataan Desember')->assertSee('Isi Sekarang');

        // pengingat muncul di halaman yang dipilih
        $this->actingAs($jamaah)->get(route('user.absensi.riwayat'))
            ->assertOk()->assertSee('request untuk halaman ini', false);

        // wajib kosong -> ditolak
        $this->actingAs($jamaah)->post(route('request.kirim', ['peran' => 'user', 'id' => $id]), ['f' => ['fnama1' => '']])
            ->assertSessionHas('errors_field');

        $this->actingAs($jamaah)->post(route('request.kirim', ['peran' => 'user', 'id' => $id]), [
            'f' => ['fnama1' => 'Kajian Ahad', 'fpilih' => 'Hadir'],
            'file_ffile1' => UploadedFile::fake()->create('bukti.pdf', 20, 'application/pdf'),
        ])->assertSessionHas('success');

        $j = DB::table('request_jawaban')->first();
        $isi = json_decode($j->jawaban, true);
        $this->assertSame('terkirim', $j->status);
        $this->assertSame('Kajian Ahad', $isi['fnama1']);
        $this->assertSame('bukti.pdf', $isi['ffile1']['nama']);
        Storage::disk('local')->assertExists('request/' . $id . '/' . $isi['ffile1']['file']);

        // tidak boleh mengubah (boleh_ubah = 0)
        $this->actingAs($jamaah)->post(route('request.kirim', ['peran' => 'user', 'id' => $id]), [
            'f' => ['fnama1' => 'Lain', 'fpilih' => 'Tidak'],
        ])->assertSessionHas('error');

        // pembuat melihat jawaban + file
        $this->actingAs($admin)->get(route('request.kelola.jawaban', ['peran' => 'administrator', 'id' => $id]))
            ->assertOk()->assertSee('Kajian Ahad');
        $this->actingAs($admin)->get(route('request.file', ['peran' => 'administrator', 'jawaban' => $j->id, 'fid' => 'ffile1']))
            ->assertOk();
    }

    public function test_non_target_and_non_admin_are_blocked(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $jamaah = User::factory()->create(['role' => 'user']);
        $lain = User::factory()->create(['role' => 'user']);
        $id = $this->buat($admin, [$jamaah]);

        $this->actingAs($lain)->get(route('request.isi', ['peran' => 'user', 'id' => $id]))
            ->assertRedirect()->assertSessionHas('error');
        $this->actingAs($lain)->get('/user/request/kelola/buat')->assertRedirect(route('user.dashboard'));

        // admin lain (bukan pembuat) tidak bisa mengelola
        $admin2 = User::factory()->create(['role' => 'administrator']);
        $this->actingAs($admin2)->get(route('request.kelola.ubah', ['peran' => 'administrator', 'id' => $id]))
            ->assertRedirect()->assertSessionHas('error');
    }

    public function test_approval_flow_by_penanggung_jawab(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $pj = User::factory()->create(['role' => 'administrator']);
        $jamaah = User::factory()->create(['role' => 'user']);
        $id = $this->buat($admin, [$jamaah]);

        $this->actingAs($jamaah)->post(route('request.kirim', ['peran' => 'user', 'id' => $id]), [
            'f' => ['fnama1' => 'Kajian', 'fpilih' => 'Hadir'],
        ])->assertSessionHas('success');
        $jid = (int) DB::table('request_jawaban')->value('id');

        // PJ hanya bisa dipilih setelah ditutup
        $this->actingAs($admin)->post(route('request.kelola.pj', ['peran' => 'administrator', 'id' => $id]), ['pj' => [$pj->id]])
            ->assertSessionHas('error');
        $this->actingAs($admin)->patch(route('request.kelola.status', ['peran' => 'administrator', 'id' => $id]))->assertSessionHas('success');
        // akun jamaah tidak dapat dijadikan PJ
        $this->actingAs($admin)->post(route('request.kelola.pj', ['peran' => 'administrator', 'id' => $id]), ['pj' => [$pj->id, $jamaah->id]])
            ->assertSessionHas('success');
        $this->assertSame([$pj->id], DB::table('request_pj')->pluck('user_id')->map(fn ($v) => (int) $v)->all());

        $proses = fn (string $aksi, string $catatan = '') => $this->actingAs($pj)->post(route('request.tangani.proses', ['peran' => 'administrator']), [
            'request_id' => $id, 'jawaban_id' => [$jid], 'aksi' => $aksi, 'catatan' => $catatan,
        ]);

        $proses('resolve')->assertSessionHas('error'); // belum di-approve
        $proses('approve')->assertSessionHas('success');
        $this->assertSame('diproses', DB::table('request_jawaban')->value('status'));
        $proses('batal')->assertSessionHas('error'); // alasan wajib
        $proses('resolve', 'Selesai')->assertSessionHas('success');
        $j = DB::table('request_jawaban')->first();
        $this->assertSame('selesai', $j->status);
        $this->assertSame($pj->id, (int) $j->selesai_oleh);

        $this->actingAs($pj)->get(route('request.index', ['peran' => 'administrator', 'tab' => 'tugas']))
            ->assertOk()->assertSee('Approval');
        $this->actingAs($pj)->get(route('request.tangani.show', ['peran' => 'administrator', 'id' => $id]))->assertOk();

        // bukan PJ ditolak
        $this->actingAs($admin)->post(route('request.tangani.proses', ['peran' => 'administrator']), [
            'request_id' => $id, 'jawaban_id' => [$jid], 'aksi' => 'buka',
        ])->assertSessionHas('error');

        // jamaah melihat status Resolved
        $this->actingAs($jamaah)->get(route('request.index', ['peran' => 'user']))->assertSee('Resolved');
    }

    public function test_builder_validation_and_delete(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $this->actingAs($admin)->get(route('request.kelola.buat', ['peran' => 'administrator']))->assertOk()->assertSee('Pertanyaan Form');

        $this->actingAs($admin)->post(route('request.kelola.simpan', ['peran' => 'administrator']), [
            'judul' => '', 'fields_json' => '[]', 'target' => [],
        ])->assertSessionHas('rq_errors');
        $this->assertSame(0, DB::table('request_form')->count());

        $jamaah = User::factory()->create(['role' => 'user']);
        $id = $this->buat($admin, [$jamaah]);
        $this->actingAs($admin)->delete(route('request.kelola.hapus', ['peran' => 'administrator', 'id' => $id]))->assertSessionHas('success');
        $this->assertSame(0, DB::table('request_form')->count());
        $this->assertSame(0, DB::table('request_target')->count());
    }

    public function test_limited_admin_role_cannot_manage_requests(): void
    {
        $role = Role::create(['nama' => 'Pengurus', 'peran' => 'administrator']);
        \Illuminate\Support\Facades\DB::table('role_akses')->insert(['role_id' => $role->id, 'halaman' => 'beranda']);
        $pengurus = User::factory()->create(['role' => 'administrator', 'role_id' => $role->id]);

        $this->actingAs($pengurus)->get(route('request.index', ['peran' => 'administrator']))
            ->assertOk()->assertDontSee('Kelola Request');
        $this->actingAs($pengurus)->get(route('request.kelola.buat', ['peran' => 'administrator']))
            ->assertRedirect(route('administrator.dashboard'));
    }
}
