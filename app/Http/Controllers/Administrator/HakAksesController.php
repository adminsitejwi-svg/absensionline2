<?php

namespace App\Http\Controllers\Administrator;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\HakAkses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Halaman Hak Akses (khusus role Administrator), mengikuti Informasi > Hak Akses dev.jwi.id.
 *
 * Tab Role : buat / ubah / hapus role + pilih halaman yang boleh dibuka role tersebut.
 * Tab Akun : pilih role setiap akun; bisa juga "akses khusus" (pilih halaman per akun).
 * Role dibuat bebas oleh Administrator beserta halamannya. Jenis login (Administrator / Jamaah)
 * mengikuti halaman yang dicentang (HakAkses::peranDari), jadi tidak perlu dipilih.
 */
class HakAksesController extends Controller
{
    public function index()
    {
        $tersedia = HakAkses::tersedia();
        $roles = collect();
        $akun = collect();

        if ($tersedia) {
            $halamanRole = DB::table('role_akses')->get()->groupBy('role_id');
            $halamanUser = DB::table('user_akses')->get()->groupBy('user_id');

            $roles = Role::withCount('users')->orderByDesc('is_admin')->orderBy('nama')->get()
                ->each(function (Role $r) use ($halamanRole) {
                    $r->daftar_halaman = HakAkses::rapikan($halamanRole->get($r->id)?->pluck('halaman')->all() ?? []);
                });

            $akun = User::with('roleAkses')->orderBy('nama')->get()
                ->each(function (User $u) use ($halamanUser) {
                    $u->daftar_halaman = HakAkses::rapikan($halamanUser->get($u->id)?->pluck('halaman')->all() ?? []);
                    // akun lama tanpa role: tampilkan role bawaan jenis loginnya
                    if (! $u->roleAkses) {
                        $u->setRelation('roleAkses', HakAkses::role($u));
                    }
                });
        }

        return view('administrator.hak-akses.index', [
            'tersedia' => $tersedia,
            'roles' => $roles,
            'akun' => $akun,
            'grup' => HakAkses::grup(),
        ]);
    }

    /* ======================= ROLE ======================= */

    public function saveRole(Request $request)
    {
        $id = (int) $request->input('id');
        $lama = $id ? Role::withCount('users')->find($id) : null;

        if ($id && ! $lama) {
            return $this->kembali('role')->with('error', 'Role tidak ditemukan.');
        }

        $request->merge(['nama' => trim((string) $request->input('nama'))]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('roles', 'nama')->ignore($id ?: null)],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'halaman' => ['array'],
        ], [
            'nama.required' => 'Nama role wajib diisi.',
            'nama.unique' => 'Role "' . $request->input('nama') . '" sudah ada.',
        ]);

        $halaman = HakAkses::rapikan($data['halaman'] ?? []);
        // role Administrator selalu login Administrator; role lain mengikuti halaman yang dicentang
        $peran = $lama?->is_admin ? 'administrator' : HakAkses::peranDari($halaman);

        $role = DB::transaction(function () use ($lama, $data, $peran, $halaman) {
            $role = $lama ?? new Role(['is_admin' => false]);
            $sebelum = $lama ? $lama->getAttributes() + ['halaman' => implode(', ', $lama->halaman())] : null;

            $role->fill([
                'nama' => $data['nama'],
                'keterangan' => ($data['keterangan'] ?? null) ?: null,
                'peran' => $peran,
            ])->save();

            // role Administrator selalu bisa semua halaman -> daftar halaman tidak dipakai
            if (! $role->is_admin) {
                DB::table('role_akses')->where('role_id', $role->id)->delete();
                if ($halaman) {
                    DB::table('role_akses')->insert(array_map(fn ($h) => ['role_id' => $role->id, 'halaman' => $h], $halaman));
                }

                // akun yang ikut role ini (tanpa akses khusus) ikut jenis login role
                User::where('role_id', $role->id)->where('akses_khusus', false)->update(['role' => $peran]);
            }

            $label = HakAkses::label();
            $ringkas = $role->is_admin ? 'semua halaman' : count($halaman) . ' halaman';

            if ($sebelum) {
                $sebelum = array_diff_key($sebelum, ['users_count' => 1]);
                ActivityLogger::log('Ubah Hak Akses', "Role {$role->nama} diubah ({$ringkas}).", null, [
                    'aksi' => 'update',
                    'halaman' => 'roles',
                    'record_id' => $role->id,
                    'old' => $sebelum,
                    'new' => $role->getAttributes() + ['halaman' => implode(', ', array_map(fn ($h) => $label[$h] ?? $h, $halaman))],
                ]);
            } else {
                ActivityLogger::tambah('roles', $role, "Role {$role->nama} ditambahkan ({$ringkas}).");
            }

            return $role;
        });

        HakAkses::lupakan();

        return $this->kembali('role')->with('success', "Role {$role->nama} berhasil disimpan.");
    }

    public function deleteRole(Role $role)
    {
        if ($role->is_admin) {
            return $this->kembali('role')->with('error', 'Role Administrator tidak dapat dihapus.');
        }

        $dipakai = $role->users()->count();
        if ($dipakai > 0) {
            return $this->kembali('role')
                ->with('error', "Role {$role->nama} masih digunakan {$dipakai} akun. Silakan pindahkan akun tersebut ke role lain terlebih dahulu.");
        }

        $role->delete(); // role_akses ikut terhapus (cascade)
        ActivityLogger::hapus('roles', $role, "Role {$role->nama} dihapus.");
        HakAkses::lupakan();

        return $this->kembali('role')->with('success', "Role {$role->nama} berhasil dihapus.");
    }

    /* ======================= AKUN ======================= */

    public function saveAkun(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'akses_khusus' => ['nullable', 'boolean'],
            'halaman' => ['array'],
        ]);

        $user = User::findOrFail($data['user_id']);
        $role = Role::findOrFail($data['role_id']);
        $khusus = ! $role->is_admin && $request->boolean('akses_khusus');

        // jangan sampai tidak ada Administrator sama sekali
        if (! $role->is_admin && HakAkses::isAdmin($user)) {
            $jumlahAdmin = User::where('role', 'administrator')
                ->whereIn('role_id', Role::where('is_admin', true)->pluck('id'))
                ->count();

            if ($jumlahAdmin <= 1) {
                return $this->kembali('akun')->with('error', "{$user->nama} adalah Administrator terakhir. Silakan jadikan akun lain Administrator terlebih dahulu.");
            }
        }

        $halaman = $khusus ? HakAkses::rapikan($data['halaman'] ?? []) : [];
        // jenis login akun: role Administrator / ikut role / dari halaman akses khusus
        $peran = $role->is_admin ? 'administrator' : ($khusus ? HakAkses::peranDari($halaman) : $role->peran);
        $lama = $user->getAttributes();

        DB::transaction(function () use ($user, $role, $khusus, $halaman, $lama, $peran) {
            $user->update(['role' => $peran, 'role_id' => $role->id, 'akses_khusus' => $khusus]);

            DB::table('user_akses')->where('user_id', $user->id)->delete();
            if ($halaman) {
                DB::table('user_akses')->insert(array_map(fn ($h) => ['user_id' => $user->id, 'halaman' => $h], $halaman));
            }

            $akses = $role->is_admin ? 'semua halaman' : ($khusus ? 'akses khusus ' . count($halaman) . ' halaman' : 'ikut role');
            ActivityLogger::ubah('users', $user, $lama, "Hak akses {$user->nama}: role {$role->nama}, {$akses}.");
        });

        HakAkses::lupakan();

        return $this->kembali('akun')->with('success', "Hak akses akun {$user->nama} berhasil disimpan.");
    }

    private function kembali(string $tab)
    {
        return redirect()->route('administrator.hak-akses.index', ['tab' => $tab]);
    }
}
