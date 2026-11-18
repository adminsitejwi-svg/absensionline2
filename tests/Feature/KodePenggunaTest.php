<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KodePenggunaTest extends TestCase
{
    use RefreshDatabase;

    public function test_singkatan_nama(): void
    {
        $this->assertSame('NA', User::singkatanNama('Nasher Amarulloh'));
        $this->assertSame('MRP', User::singkatanNama('Muhammad Rizki Pratama'));
        $this->assertSame('ABC', User::singkatanNama('Ahmad Budi Candra Dewa')); // maksimal 3 huruf
        $this->assertSame('USE', User::singkatanNama('user'));
        $this->assertSame('SN', User::singkatanNama('  siti   nur  '));
    }

    public function test_code_is_generated_automatically_and_sequential(): void
    {
        $a = User::factory()->create(['nama' => 'Nasher Amarulloh']);
        $b = User::factory()->create(['nama' => 'Muhammad Rizki Pratama']);
        $c = User::factory()->create(['nama' => 'Nur Aisyah']); // singkatan sama dengan a, kode tetap beda

        $this->assertSame('PG-NA-001', $a->kode_pengguna);
        $this->assertSame('PG-MRP-002', $b->kode_pengguna);
        $this->assertSame('PG-NA-003', $c->kode_pengguna);
    }

    public function test_code_does_not_change_when_name_changes_and_numbers_continue_after_delete(): void
    {
        $a = User::factory()->create(['nama' => 'Ahmad Fauzi']);
        $b = User::factory()->create(['nama' => 'Budi Santoso']);

        $a->update(['nama' => 'Ahmad Fauzi Ramadhan']);
        $this->assertSame('PG-AF-001', $a->fresh()->kode_pengguna);

        // nomor yang sudah terpakai tidak dipakai ulang
        $b->delete();
        $c = User::factory()->create(['nama' => 'Citra Lestari']);
        $this->assertSame('PG-CL-003', $c->kode_pengguna);
    }

    public function test_admin_add_account_shows_code(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)->post(route('administrator.users.store'), [
            'nama' => 'Siti Aminah', 'no_hp' => '081234567890', 'role' => 'user',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHas('success', fn ($pesan) => str_contains($pesan, 'PG-SA-002'));

        $this->actingAs($admin)->get(route('administrator.users.index'))->assertSee('PG-SA-002');
    }
}
