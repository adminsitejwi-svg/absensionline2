<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\HakAkses;
use App\Support\RequestForm as RF;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Halaman Informasi > Request (di bawah Hak Akses), mengikuti RequestForm dev.jwi.id.
 *
 * Administrator  : membuat request berbentuk form (seperti Google Form), memilih akun yang
 *                  boleh mengisi + halaman sidebar terkait, melihat jawaban.
 *                  Semua rute "request.kelola.*" khusus role Administrator (config/hak_akses.php khusus_admin).
 *                  Request HANYA terlihat / bisa diubah / dihapus oleh Administrator yang membuatnya
 *                  (request tanpa pembuat, mis. pembuatnya dihapus, dapat dikelola semua Administrator).
 * Penanggung jawab: akun role Administrator yang dipilih pembuat SETELAH request ditutup (pop-up di Kelola Request).
 *                  Alur jawaban: Menunggu approval -> Approve (Diproses) / Batalkan -> Resolved,
 *                  hanya saat request berstatus ditutup. Satu per satu atau centang banyak / pilih semua.
 * Akun lain      : hanya melihat & mengisi request yang ditujukan ke akunnya.
 *
 * Alamat: /administrator/request/... dan /user/request/... (parameter {peran} seperti Profile).
 */
class RequestController extends Controller
{
    private function user(): User
    {
        return auth()->user();
    }

    private function uid(): int
    {
        return (int) auth()->id();
    }

    private function isAdmin(): bool
    {
        return HakAkses::isAdmin($this->user());
    }

    private function keIndex(string $tab = '')
    {
        return redirect()->route('request.index', $tab ? ['tab' => $tab] : []);
    }

    /* ======================= DAFTAR ======================= */

    public function index()
    {
        $data = [
            'tersedia' => RF::tersedia(),
            'isAdmin' => $this->isAdmin(),
            'saya' => [],
            'kelola' => [],
            'tugas' => [],
            'akunAdmin' => [],
        ];

        if (! $data['tersedia']) {
            return view('request.index', $data);
        }

        $uid = $this->uid();

        // request yang ditujukan ke akun ini
        $data['saya'] = DB::table('request_form as r')
            ->select('r.id', 'r.judul', 'r.deskripsi', 'r.halaman', 'r.batas_waktu', 'r.status', 'r.boleh_ubah',
                'j.id as jawaban_id', 'j.status as status_jawaban', 'j.dikirim_at', 'j.catatan_admin')
            ->join('request_target as t', fn ($q) => $q->on('t.request_id', '=', 'r.id')->where('t.user_id', $uid))
            ->leftJoin('request_jawaban as j', fn ($q) => $q->on('j.request_id', '=', 'r.id')->where('j.user_id', $uid))
            ->orderByDesc('r.created_at')
            ->get()->map(fn ($r) => (array) $r)->all();

        if ($data['isAdmin']) {
            $target = DB::table('request_target')->select('request_id', DB::raw('COUNT(*) as n'))
                ->groupBy('request_id')->pluck('n', 'request_id')->map(fn ($n) => (int) $n)->all();

            // hanya jawaban dari akun yang masih menjadi target
            $terisi = [];
            foreach (DB::table('request_jawaban as j')
                ->select('j.request_id', 'j.status', DB::raw('COUNT(*) as n'))
                ->join('request_target as t', fn ($q) => $q->on('t.request_id', '=', 'j.request_id')->on('t.user_id', '=', 'j.user_id'))
                ->groupBy('j.request_id', 'j.status')->get() as $r) {
                $terisi[(int) $r->request_id][$r->status] = (int) $r->n;
            }

            // hanya request buatan akun ini (request tanpa pembuat: semua Administrator)
            $kelola = DB::table('request_form as r')
                ->select('r.*', 'u.nama as pembuat')
                ->leftJoin('users as u', 'u.id', '=', 'r.created_by')
                ->where(fn ($q) => $q->where('r.created_by', $uid)->orWhereNull('r.created_by'))
                ->orderByDesc('r.created_at')
                ->get()->map(fn ($r) => (array) $r)->all();

            $pj = $kelola ? $this->namaPj(array_map('intval', array_column($kelola, 'id'))) : [];
            // pilihan penanggung jawab di pop-up: hanya akun role Administrator
            $data['akunAdmin'] = $kelola ? array_values(array_filter($this->daftarAkun(), fn ($a) => $a['semua'])) : [];

            foreach ($kelola as &$r) {
                $id = (int) $r['id'];
                $r['jml_target'] = $target[$id] ?? 0;
                $r['jml_status'] = $terisi[$id] ?? [];
                $r['jml_terisi'] = array_sum($r['jml_status']);
                $r['jml_isian'] = count(array_filter(RF::fields($r['fields']), fn ($f) => ($f['tipe'] ?? '') !== 'bagian'));
                $r['pj'] = $pj[$id] ?? [];
            }
            unset($r);

            $data['kelola'] = $kelola;

            // request yang akun ini tangani sebagai penanggung jawab (approve / batalkan / resolved)
            $tugas = DB::table('request_pj as p')
                ->select('r.id', 'r.judul', 'r.deskripsi', 'r.halaman', 'r.batas_waktu', 'r.status', 'u.nama as pembuat')
                ->join('request_form as r', 'r.id', '=', 'p.request_id')
                ->leftJoin('users as u', 'u.id', '=', 'r.created_by')
                ->where('p.user_id', $uid)
                ->orderByDesc('r.created_at')
                ->get()->map(fn ($r) => (array) $r)->all();

            if ($tugas) {
                $jml = [];
                foreach (DB::table('request_jawaban as j')
                    ->select('j.request_id', 'j.status', DB::raw('COUNT(*) as n'))
                    ->join('request_target as t', fn ($q) => $q->on('t.request_id', '=', 'j.request_id')->on('t.user_id', '=', 'j.user_id'))
                    ->whereIn('j.request_id', array_map('intval', array_column($tugas, 'id')))
                    ->groupBy('j.request_id', 'j.status')->get() as $r) {
                    $jml[(int) $r->request_id][$r->status] = (int) $r->n;
                }
                foreach ($tugas as &$r) {
                    $r['jml_status'] = $jml[(int) $r['id']] ?? [];
                }
                unset($r);
            }
            $data['tugas'] = $tugas;
        }

        return view('request.index', $data);
    }

    /* ======================= ADMIN: BUAT / UBAH ======================= */

    public function buat()
    {
        return $this->formBuilder(null);
    }

    public function ubah(int $id)
    {
        $req = $this->ambilMilik($id);
        if (! $req) {
            return $this->bukanMilik();
        }

        return $this->formBuilder($req);
    }

    private function formBuilder(?array $req)
    {
        if (! RF::tersedia()) {
            return $this->belumSiap();
        }

        $target = [];
        $jmlJawaban = 0;
        if ($req) {
            $target = DB::table('request_target')->where('request_id', $req['id'])->pluck('user_id')->map(fn ($v) => (int) $v)->all();
            $jmlJawaban = DB::table('request_jawaban')->where('request_id', $req['id'])->count();
        }

        return view('request.builder', [
            'judulHalaman' => $req ? 'Ubah Request' : 'Buat Request',
            'req' => $req,
            'fields' => $req ? RF::fields($req['fields']) : [],
            'target' => $target,
            'jmlJawaban' => $jmlJawaban,
            'grup' => RF::grupHalaman(),
            'akun' => $this->daftarAkun(),
            'roles' => HakAkses::tersedia() ? Role::orderByDesc('is_admin')->orderBy('nama')->get() : collect(),
        ]);
    }

    /**
     * Semua akun + role + halaman yang dapat dibuka (untuk tanda "tanpa akses" di builder).
     *
     * @return list<array{id:int, nama:string, role_id:int, role:string, semua:bool, halaman:list<string>}>
     */
    private function daftarAkun(): array
    {
        $kunci = array_keys(HakAkses::label());

        return User::orderBy('nama')->get()->map(function (User $u) use ($kunci) {
            $role = HakAkses::tersedia() ? HakAkses::role($u) : null;

            return [
                'id' => (int) $u->id,
                'nama' => $u->nama,
                'role_id' => (int) ($role?->id ?? 0),
                'role' => $role?->nama ?? ($u->isAdministrator() ? 'Administrator' : 'Jamaah'),
                'semua' => HakAkses::isAdmin($u),
                'halaman' => array_values(array_filter($kunci, fn ($k) => RF::bisaBuka($u, $k))),
            ];
        })->all();
    }

    public function simpan(Request $request)
    {
        if (! RF::tersedia()) {
            return $this->belumSiap();
        }

        $id = (int) $request->input('id');
        $lama = $id ? $this->ambilMilik($id) : null;

        if ($id && ! $lama) {
            return $this->bukanMilik();
        }

        $judul = trim((string) $request->input('judul'));
        $deskripsi = trim((string) $request->input('deskripsi'));
        $halaman = trim((string) $request->input('halaman'));
        $batas = trim((string) $request->input('batas_waktu'));
        $status = $request->input('status') === 'ditutup' ? 'ditutup' : 'aktif';
        $bolehUbah = $request->boolean('boleh_ubah');

        $errors = [];

        if ($judul === '') {
            $errors[] = 'Judul request wajib diisi.';
        } elseif (mb_strlen($judul) > 200) {
            $errors[] = 'Judul maksimal 200 karakter.';
        }

        // halaman harus terdaftar di sidebar (config/hak_akses.php), kosong = umum
        if ($halaman !== '' && ! isset(HakAkses::label()[$halaman])) {
            $errors[] = 'Halaman yang dipilih tidak terdaftar di sidebar.';
        }

        $batasDb = null;
        if ($batas !== '') {
            $t = strtotime($batas);
            if ($t === false) {
                $errors[] = 'Format batas waktu tidak valid.';
            } else {
                $batasDb = date('Y-m-d H:i:s', $t);
            }
        }

        [$fields, $errField] = $this->rapikanFields((string) $request->input('fields_json'));
        $errors = array_merge($errors, $errField);

        // akun pengisi
        $target = User::whereIn('id', array_map('intval', (array) $request->input('target', [])))->pluck('id')->map(fn ($v) => (int) $v)->all();
        if (! $target) {
            $errors[] = 'Pilih minimal satu akun yang dapat mengisi request.';
        }

        if ($errors) {
            return back()->withInput()->with('rq_errors', $errors);
        }

        $baris = [
            'judul' => $judul,
            'deskripsi' => $deskripsi !== '' ? $deskripsi : null,
            'halaman' => $halaman ?: null,
            'batas_waktu' => $batasDb,
            'status' => $status,
            'boleh_ubah' => $bolehUbah,
            'fields' => json_encode($fields, JSON_UNESCAPED_UNICODE),
        ];

        DB::transaction(function () use (&$id, $lama, $baris, $target) {
            if ($lama) {
                DB::table('request_form')->where('id', $id)->update($baris + ['updated_at' => now()]);
            } else {
                $id = DB::table('request_form')->insertGetId($baris + [
                    'created_by' => $this->uid() ?: null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('request_target')->where('request_id', $id)->delete();
            DB::table('request_target')->insert(array_map(fn ($u) => ['request_id' => $id, 'user_id' => $u], $target));
        });

        ActivityLogger::log($lama ? 'Ubah Request' : 'Tambah Request',
            'Request "' . $judul . '" ' . ($lama ? 'diubah' : 'dibuat') . ' untuk ' . count($target) . ' akun pengisi.', null, [
                'aksi' => $lama ? 'update' : 'create',
                'halaman' => 'request_form',
                'record_id' => $id,
                'old' => $lama ? array_diff_key($lama, ['fields' => 1]) : null,
                'new' => array_diff_key($baris, ['fields' => 1]) + ['jumlah_pertanyaan' => count($fields), 'jumlah_pengisi' => count($target)],
            ]);

        return $this->keIndex('kelola')->with('success', 'Request "' . $judul . '" berhasil disimpan.');
    }

    /**
     * Bersihkan JSON isian dari builder.
     *
     * @return array{0: list<array>, 1: list<string>}
     */
    private function rapikanFields(string $json): array
    {
        $data = json_decode($json, true);
        $out = [];
        $errors = [];
        $idDipakai = [];
        $adaIsian = false;

        if (! is_array($data)) {
            return [[], ['Susunan isian form tidak terbaca. Silakan muat ulang halaman lalu coba kembali.']];
        }

        foreach (array_values($data) as $i => $f) {
            if (! is_array($f)) {
                continue;
            }
            $no = $i + 1;
            $tipe = (string) ($f['tipe'] ?? '');
            if (! isset(RF::TIPE[$tipe])) {
                $errors[] = 'Isian #' . $no . ': jenis isian tidak dikenal.';
                continue;
            }

            $fid = (string) ($f['id'] ?? '');
            if (! preg_match('/^[a-z0-9]{4,24}$/', $fid) || isset($idDipakai[$fid])) {
                $fid = 'f' . bin2hex(random_bytes(5));
            }
            $idDipakai[$fid] = true;

            $label = trim((string) ($f['label'] ?? ''));
            if ($label === '') {
                $errors[] = 'Isian #' . $no . ': pertanyaan / judul wajib diisi.';
            }

            $baris = [
                'id' => $fid,
                'tipe' => $tipe,
                'label' => mb_substr($label, 0, 500),
                'keterangan' => mb_substr(trim((string) ($f['keterangan'] ?? '')), 0, 2000),
                'wajib' => $tipe !== 'bagian' && ! empty($f['wajib']),
            ];

            if (in_array($tipe, RF::PAKAI_OPSI, true)) {
                $opsi = [];
                foreach ((array) ($f['opsi'] ?? []) as $o) {
                    $o = mb_substr(trim((string) $o), 0, 300);
                    if ($o !== '' && ! in_array($o, $opsi, true)) {
                        $opsi[] = $o;
                    }
                }
                if (! $opsi) {
                    $errors[] = 'Isian "' . ($label ?: '#' . $no) . '": tambahkan minimal satu opsi.';
                }
                $baris['opsi'] = $opsi;
            }

            if ($tipe === 'skala') {
                $baris += [
                    'min' => (int) ($f['min'] ?? 1) === 0 ? 0 : 1,
                    'max' => max(2, min(10, (int) ($f['max'] ?? 5))),
                    'label_min' => mb_substr(trim((string) ($f['label_min'] ?? '')), 0, 100),
                    'label_max' => mb_substr(trim((string) ($f['label_max'] ?? '')), 0, 100),
                ];
            }

            if ($tipe !== 'bagian') {
                $adaIsian = true;
            }
            $out[] = $baris;
        }

        if (! $adaIsian) {
            $errors[] = 'Tambahkan minimal satu pertanyaan di form.';
        }

        return [$out, $errors];
    }

    public function hapus(int $id)
    {
        if (! RF::tersedia()) {
            return $this->belumSiap();
        }

        $req = $this->ambilMilik($id);
        if (! $req) {
            return $this->bukanMilik();
        }

        // target, jawaban & penanggung jawab ikut terhapus (cascade)
        DB::table('request_form')->where('id', $req['id'])->delete();
        RF::disk()->deleteDirectory(RF::folder((int) $req['id']));

        ActivityLogger::log('Hapus Request', 'Request "' . $req['judul'] . '" dihapus beserta jawabannya.', null, [
            'aksi' => 'delete',
            'halaman' => 'request_form',
            'record_id' => $req['id'],
            'old' => array_diff_key($req, ['fields' => 1]),
        ]);

        return $this->keIndex('kelola')->with('success', 'Request "' . $req['judul'] . '" berhasil dihapus.');
    }

    public function status(int $id)
    {
        if (! RF::tersedia()) {
            return $this->belumSiap();
        }

        $req = $this->ambilMilik($id);
        if (! $req) {
            return $this->bukanMilik();
        }

        $baru = $req['status'] === 'aktif' ? 'ditutup' : 'aktif';
        DB::table('request_form')->where('id', $req['id'])->update(['status' => $baru, 'updated_at' => now()]);

        return $this->keIndex('kelola')
            ->with('success', 'Request "' . $req['judul'] . '" ' . ($baru === 'aktif' ? 'dibuka kembali.' : 'ditutup.'));
    }

    /* ======================= ADMIN: JAWABAN ======================= */

    public function jawaban(int $id)
    {
        if (! RF::tersedia()) {
            return $this->belumSiap();
        }

        $req = $this->ambilMilik($id);
        if (! $req) {
            return $this->bukanMilik();
        }

        return $this->halamanJawaban($req, 'kelola');
    }

    /** Halaman jawaban: pembuat ($mode 'kelola', memantau) atau penanggung jawab ($mode 'tangani') */
    private function halamanJawaban(array $req, string $mode)
    {
        $target = DB::table('request_target as t')
            ->select('t.user_id', 'u.nama')
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->where('t.request_id', $req['id'])
            ->orderBy('u.nama')->get()->map(fn ($r) => (array) $r)->all();

        $jawaban = DB::table('request_jawaban as j')
            ->select('j.*', 'u.nama', 'r.nama as reviewer', 'a.nama as approver', 's.nama as resolver')
            ->leftJoin('users as u', 'u.id', '=', 'j.user_id')
            ->leftJoin('users as r', 'r.id', '=', 'j.direview_oleh')
            ->leftJoin('users as a', 'a.id', '=', 'j.approve_oleh')
            ->leftJoin('users as s', 's.id', '=', 'j.selesai_oleh')
            ->where('j.request_id', $req['id'])
            ->orderByDesc('j.dikirim_at')
            ->get()->map(fn ($r) => (array) $r)->all();

        $sudah = array_map('intval', array_column($jawaban, 'user_id'));
        $idTarget = array_map('intval', array_column($target, 'user_id'));

        foreach ($jawaban as &$j) {
            $j['isi'] = json_decode((string) $j['jawaban'], true) ?: [];
            $j['target'] = in_array((int) $j['user_id'], $idTarget, true);
        }
        unset($j);

        return view('request.jawaban', [
            'mode' => $mode,
            'pemilik' => $this->pemilik($req),
            'bisaTangani' => $req['status'] === 'ditutup' && $this->isPj((int) $req['id']),
            'pj' => $this->namaPj([(int) $req['id']])[(int) $req['id']] ?? [],
            'pembuat' => $req['created_by'] ? (User::find($req['created_by'])?->nama ?? '-') : '-',
            'req' => $req,
            'fields' => RF::fields($req['fields']),
            'jawaban' => $jawaban,
            'belum' => array_values(array_filter($target, fn ($t) => ! in_array((int) $t['user_id'], $sudah, true))),
            'jmlTarget' => count($target),
        ]);
    }

    /* ======================= PENANGGUNG JAWAB (APPROVAL) ======================= */

    /**
     * Pembuat memilih penanggung jawab lewat pop-up.
     * Hanya dapat dilakukan saat request sudah DITUTUP, dan hanya akun role Administrator.
     */
    public function pilihPj(Request $request, int $id)
    {
        $req = $this->ambilMilik($id);
        if (! $req) {
            return $this->bukanMilik();
        }
        if ($req['status'] !== 'ditutup') {
            return $this->keIndex('kelola')
                ->with('error', 'Silakan tutup (kunci) request "' . $req['judul'] . '" terlebih dahulu sebelum memilih penanggung jawab.');
        }

        $idAdmin = array_column(array_filter($this->daftarAkun(), fn ($a) => $a['semua']), 'id');
        $pilih = array_values(array_unique(array_intersect(
            array_map('intval', (array) $request->input('pj', [])),
            $idAdmin
        )));

        DB::transaction(function () use ($req, $pilih) {
            DB::table('request_pj')->where('request_id', $req['id'])->delete();
            if ($pilih) {
                DB::table('request_pj')->insert(array_map(fn ($u) => ['request_id' => $req['id'], 'user_id' => $u], $pilih));
            }
        });

        return $this->keIndex('kelola')->with('success', $pilih
            ? count($pilih) . ' penanggung jawab untuk "' . $req['judul'] . '" disimpan.'
            : 'Penanggung jawab untuk "' . $req['judul'] . '" dikosongkan.');
    }

    /** Halaman approval untuk penanggung jawab */
    public function tangani(int $id)
    {
        $req = $this->ambil($id);
        if (! $req || ! $this->isPj((int) $req['id'])) {
            return $this->bukanPj();
        }

        return $this->halamanJawaban($req, 'tangani');
    }

    /**
     * Approve / Batalkan / Resolved / Buka lagi untuk satu atau banyak jawaban sekaligus
     * (request_id, jawaban_id[], aksi, catatan).
     */
    public function proses(Request $request)
    {
        $req = $this->ambil((int) $request->input('request_id'));
        if (! $req || ! $this->isPj((int) $req['id'])) {
            return $this->bukanPj();
        }

        $kembali = $request->input('dari') === 'kelola' && $this->pemilik($req)
            ? route('request.kelola.jawaban', $req['id'])
            : route('request.tangani.show', $req['id']);

        if ($req['status'] !== 'ditutup') {
            return redirect($kembali)->with('error', 'Request ini dibuka kembali. Approve, Resolved, dan Batalkan hanya dapat dilakukan saat request ditutup.');
        }

        $aksi = (string) $request->input('aksi');
        $catatan = trim((string) $request->input('catatan'));
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('jawaban_id', [])))));

        // aksi => [status asal yang boleh, status tujuan]
        $aturan = [
            'approve' => [['terkirim'], 'diproses'],
            'batal' => [['terkirim', 'diproses'], 'dibatalkan'],
            'resolve' => [['diproses'], 'selesai'],
            'buka' => [['diproses', 'selesai', 'dibatalkan'], 'terkirim'],
        ];
        if (! isset($aturan[$aksi])) {
            return redirect($kembali)->with('error', 'Aksi tidak dikenal.');
        }
        if (! $ids) {
            return redirect($kembali)->with('error', 'Silakan centang minimal satu jawaban.');
        }
        if ($aksi === 'batal' && $catatan === '') {
            return redirect($kembali)->with('error', 'Silakan tulis alasan pembatalan agar pengisi mengetahuinya.');
        }

        [$asal, $tujuan] = $aturan[$aksi];

        // hanya jawaban dari akun yang masih menjadi pengisi request ini, dengan status asal yang sesuai
        $cocok = DB::table('request_jawaban as j')
            ->join('request_target as t', fn ($q) => $q->on('t.request_id', '=', 'j.request_id')->on('t.user_id', '=', 'j.user_id'))
            ->where('j.request_id', $req['id'])->whereIn('j.id', $ids)->whereIn('j.status', $asal)
            ->pluck('j.id')->map(fn ($v) => (int) $v)->all();

        $lewati = count($ids) - count($cocok);
        $nama = ['approve' => 'di-approve', 'batal' => 'dibatalkan', 'resolve' => 'ditandai Resolved', 'buka' => 'dikembalikan ke Menunggu approval'][$aksi];

        if (! $cocok) {
            $syarat = ['approve' => 'Menunggu approval', 'batal' => 'Menunggu approval / Diproses', 'resolve' => 'Diproses (sudah di-approve)', 'buka' => 'Diproses / Resolved / Dibatalkan'][$aksi];

            return redirect($kembali)->with('error', 'Tidak ada jawaban yang dapat ' . $nama . '. Hanya untuk jawaban berstatus ' . $syarat . '.');
        }

        $sekarang = now();
        $uid = $this->uid() ?: null;
        $ubah = ['status' => $tujuan, 'direview_at' => $sekarang, 'direview_oleh' => $uid];

        switch ($aksi) {
            case 'approve':
                $ubah += ['approve_at' => $sekarang, 'approve_oleh' => $uid];
                if ($catatan !== '') {
                    $ubah['catatan_admin'] = $catatan;
                }
                break;
            case 'resolve':
                $ubah += ['selesai_at' => $sekarang, 'selesai_oleh' => $uid];
                if ($catatan !== '') {
                    $ubah['catatan_admin'] = $catatan;
                }
                break;
            case 'batal':
                $ubah['catatan_admin'] = $catatan;
                break;
            case 'buka':
                $ubah += ['approve_at' => null, 'approve_oleh' => null, 'selesai_at' => null, 'selesai_oleh' => null, 'catatan_admin' => null];
                break;
        }

        DB::table('request_jawaban')->whereIn('id', $cocok)->update($ubah);

        return redirect($kembali)->with('success', count($cocok) . ' jawaban ' . $nama . '.'
            . ($lewati ? ' ' . $lewati . ' dilewati karena statusnya tidak sesuai.' : ''));
    }

    /* ======================= PENGISI ======================= */

    public function isi(int $id)
    {
        if (! RF::tersedia()) {
            return $this->belumSiap();
        }

        $req = $this->ambil($id);
        $uid = $this->uid();

        if (! $req) {
            return $this->keIndex()->with('error', 'Request tidak ditemukan.');
        }

        $target = $this->isTarget((int) $req['id'], $uid);
        if (! $target && ! $this->pemilik($req) && ! $this->isPj((int) $req['id'])) {
            return $this->keIndex()->with('error', 'Request ini tidak ditujukan untuk akun Anda.');
        }

        $jawaban = DB::table('request_jawaban')->where('request_id', $req['id'])->where('user_id', $uid)->first();
        $jawaban = $jawaban ? (array) $jawaban : null;

        [$bisaKirim, $alasan] = $this->bisaKirim($req, $jawaban, $target);

        $nilai = $jawaban ? (json_decode((string) $jawaban['jawaban'], true) ?: []) : [];
        $old = old('f');
        if (is_array($old)) {
            // isi ulang input teks/pilihan setelah gagal validasi (file tetap memakai yang tersimpan)
            foreach ($old as $k => $v) {
                $nilai[$k] = $v;
            }
        }

        $ruteHalaman = RF::ruteHalaman($req['halaman'], (string) $this->user()->role);

        return view('request.isi', [
            'req' => $req,
            'fields' => RF::fields($req['fields']),
            'jawaban' => $jawaban,
            'nilai' => $nilai,
            'bisaKirim' => $bisaKirim,
            'alasan' => $alasan,
            'pratinjau' => ! $target,
            'linkHalaman' => $ruteHalaman && $req['halaman'] && RF::bisaBuka($this->user(), $req['halaman']) ? route($ruteHalaman) : null,
        ]);
    }

    public function kirim(Request $request, int $id)
    {
        if (! RF::tersedia()) {
            return $this->belumSiap();
        }

        $req = $this->ambil($id);
        $uid = $this->uid();

        if (! $req || ! $this->isTarget((int) $req['id'], $uid)) {
            return $this->keIndex()->with('error', 'Request ini tidak ditujukan untuk akun Anda.');
        }

        $jawaban = DB::table('request_jawaban')->where('request_id', $req['id'])->where('user_id', $uid)->first();
        $jawaban = $jawaban ? (array) $jawaban : null;

        [$bisaKirim, $alasan] = $this->bisaKirim($req, $jawaban, true);
        if (! $bisaKirim) {
            return redirect()->route('request.isi', $req['id'])->with('error', $alasan);
        }

        $fields = RF::fields($req['fields']);
        $lama = $jawaban ? (json_decode((string) $jawaban['jawaban'], true) ?: []) : [];
        $post = (array) $request->input('f', []);
        $hapusFile = array_map('strval', (array) $request->input('hapus_file', []));

        $hasil = [];
        $errors = [];
        $fileBaru = [];   // [fid => UploadedFile]

        foreach ($fields as $f) {
            $fid = $f['id'];
            $tipe = $f['tipe'];

            if ($tipe === 'bagian') {
                continue;
            }

            if ($tipe === 'file') {
                $file = $request->file('file_' . $fid);
                if ($file) {
                    if (! $file->isValid()) {
                        $errors[$fid] = 'Upload gagal: ' . $file->getErrorMessage();
                    } elseif (! in_array(strtolower($file->getClientOriginalExtension()), RF::EKSTENSI, true)) {
                        $errors[$fid] = 'Jenis file tidak diizinkan. Diperbolehkan: ' . implode(', ', RF::EKSTENSI) . '.';
                    } elseif ($file->getSize() > RF::MAKS_KB * 1024) {
                        $errors[$fid] = 'Ukuran file maksimal ' . (RF::MAKS_KB / 1024) . ' MB.';
                    } else {
                        $fileBaru[$fid] = $file;
                    }
                    $hasil[$fid] = $lama[$fid] ?? null; // sementara, diganti setelah file disimpan
                } elseif (in_array($fid, $hapusFile, true)) {
                    $hasil[$fid] = null;
                } else {
                    $hasil[$fid] = $lama[$fid] ?? null;
                }

                if (! empty($f['wajib']) && empty($hasil[$fid]) && ! isset($fileBaru[$fid]) && ! isset($errors[$fid])) {
                    $errors[$fid] = 'Wajib upload file.';
                }
                continue;
            }

            $v = $post[$fid] ?? null;

            if ($tipe === 'centang') {
                $v = array_values(array_intersect($f['opsi'] ?? [], array_map('strval', (array) ($v ?? []))));
                if (! empty($f['wajib']) && ! $v) {
                    $errors[$fid] = 'Pilih minimal satu.';
                }
                $hasil[$fid] = $v;
                continue;
            }

            $v = is_array($v) ? '' : trim((string) $v);

            if ($v === '') {
                if (! empty($f['wajib'])) {
                    $errors[$fid] = 'Pertanyaan ini wajib diisi.';
                }
                $hasil[$fid] = '';
                continue;
            }

            switch ($tipe) {
                case 'teks':
                    if (mb_strlen($v) > 1000) {
                        $errors[$fid] = 'Maksimal 1000 karakter.';
                    }
                    break;
                case 'paragraf':
                    if (mb_strlen($v) > 10000) {
                        $errors[$fid] = 'Maksimal 10000 karakter.';
                    }
                    break;
                case 'angka':
                    $v = str_replace(',', '.', $v);
                    if (! is_numeric($v)) {
                        $errors[$fid] = 'Isi dengan angka.';
                    }
                    break;
                case 'email':
                    if (! filter_var($v, FILTER_VALIDATE_EMAIL)) {
                        $errors[$fid] = 'Format email tidak valid.';
                    }
                    break;
                case 'tanggal':
                    $d = \DateTime::createFromFormat('Y-m-d', $v);
                    if (! $d || $d->format('Y-m-d') !== $v) {
                        $errors[$fid] = 'Format tanggal tidak valid.';
                    }
                    break;
                case 'waktu':
                    if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', substr($v, 0, 5))) {
                        $errors[$fid] = 'Format jam tidak valid.';
                    }
                    $v = substr($v, 0, 5);
                    break;
                case 'pilihan':
                case 'dropdown':
                    if (! in_array($v, $f['opsi'] ?? [], true)) {
                        $errors[$fid] = 'Pilihan tidak valid.';
                    }
                    break;
                case 'skala':
                    if (! ctype_digit($v) || (int) $v < (int) ($f['min'] ?? 1) || (int) $v > (int) ($f['max'] ?? 5)) {
                        $errors[$fid] = 'Pilih nilai pada skala.';
                    }
                    $v = (int) $v;
                    break;
            }

            $hasil[$fid] = $v;
        }

        if ($errors) {
            return redirect()->route('request.isi', $req['id'])->withInput($request->except(array_map(fn ($k) => 'file_' . $k, array_keys($fileBaru))))
                ->with('errors_field', $errors)
                ->with('error', 'Masih ada ' . count($errors) . ' isian yang perlu diperbaiki.');
        }

        // simpan file baru, hapus file lama yang diganti / dihapus
        $disk = RF::disk();
        $folder = RF::folder((int) $req['id']);
        foreach ($fields as $f) {
            if ($f['tipe'] !== 'file') {
                continue;
            }
            $fid = $f['id'];
            $fileLama = $lama[$fid] ?? null;

            if (isset($fileBaru[$fid])) {
                $file = $fileBaru[$fid];
                $namaSimpan = $uid . '_' . $fid . '_' . bin2hex(random_bytes(6)) . '.' . strtolower($file->getClientOriginalExtension());
                $ukuran = $file->getSize();
                $disk->putFileAs($folder, $file, $namaSimpan);
                $hasil[$fid] = ['nama' => $file->getClientOriginalName(), 'file' => $namaSimpan, 'ukuran' => $ukuran];
            }

            if (is_array($fileLama) && ! empty($fileLama['file']) && ($hasil[$fid]['file'] ?? null) !== $fileLama['file']) {
                $disk->delete($folder . '/' . basename($fileLama['file']));
            }
        }

        $baris = [
            'jawaban' => json_encode($hasil, JSON_UNESCAPED_UNICODE),
            'status' => 'terkirim',
        ];

        if ($jawaban) {
            DB::table('request_jawaban')->where('id', $jawaban['id'])->update($baris + ['diubah_at' => now()]);
        } else {
            DB::table('request_jawaban')->insert($baris + ['request_id' => $req['id'], 'user_id' => $uid, 'dikirim_at' => now()]);
        }

        return $this->keIndex()->with('success', 'Jawaban untuk "' . $req['judul'] . '" berhasil dikirim.');
    }

    /** Lihat / unduh file jawaban (pemilik jawaban, pembuat request, atau penanggung jawab) */
    public function file(Request $request, int $jawaban, string $fid)
    {
        if (! RF::tersedia()) {
            return $this->belumSiap();
        }

        $j = DB::table('request_jawaban')->where('id', $jawaban)->first();
        if (! $j || ((int) $j->user_id !== $this->uid()
            && ! $this->ambilMilik((int) $j->request_id)
            && ! $this->isPj((int) $j->request_id))) {
            return $this->keIndex()->with('error', 'File tidak ditemukan.');
        }

        $isi = json_decode((string) $j->jawaban, true) ?: [];
        $info = $isi[$fid] ?? null;
        $path = is_array($info) && ! empty($info['file'])
            ? RF::folder((int) $j->request_id) . '/' . basename($info['file'])
            : null;

        $disk = RF::disk();
        if (! $path || ! $disk->exists($path)) {
            return back()->with('error', 'File tidak ditemukan di server.');
        }

        $nama = str_replace(['"', "\r", "\n"], '', $info['nama'] ?? basename($path));
        $mime = $disk->mimeType($path) ?: 'application/octet-stream';
        $aman = in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'], true);

        if (! $request->has('unduh') && $aman) {
            return response($disk->get($path), 200, [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="' . $nama . '"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $disk->download($path, $nama);
    }

    /* ======================= helper ======================= */

    private function ambil(int $id): ?array
    {
        if (! $id) {
            return null;
        }

        $r = DB::table('request_form')->where('id', $id)->first();

        return $r ? (array) $r : null;
    }

    /** Administrator pembuat request (request tanpa pembuat: semua Administrator) */
    private function pemilik(array $req): bool
    {
        if (! $this->isAdmin()) {
            return false;
        }

        return empty($req['created_by']) || (int) $req['created_by'] === $this->uid();
    }

    /** Request milik akun yang login, null bila tidak ada / buatan Administrator lain */
    private function ambilMilik(int $id): ?array
    {
        $req = $this->ambil($id);

        return $req && $this->pemilik($req) ? $req : null;
    }

    private function bukanMilik()
    {
        return $this->keIndex('kelola')->with('error', 'Request tidak ditemukan atau bukan buatan akun Anda.');
    }

    /** Akun yang login adalah penanggung jawab request ini (dan masih role Administrator) */
    private function isPj(int $requestId): bool
    {
        $uid = $this->uid();

        return $uid > 0 && RF::tersedia() && $this->isAdmin()
            && DB::table('request_pj')->where('request_id', $requestId)->where('user_id', $uid)->exists();
    }

    private function bukanPj()
    {
        return $this->keIndex('tugas')->with('error', 'Request tidak ditemukan atau akun Anda bukan penanggung jawab request ini.');
    }

    /**
     * Nama penanggung jawab per request.
     *
     * @return array<int, list<array{user_id:int, nama:?string}>>
     */
    private function namaPj(array $ids): array
    {
        if (! $ids) {
            return [];
        }

        $out = [];
        foreach (DB::table('request_pj as p')
            ->select('p.request_id', 'p.user_id', 'u.nama')
            ->leftJoin('users as u', 'u.id', '=', 'p.user_id')
            ->whereIn('p.request_id', $ids)
            ->orderBy('u.nama')->get() as $r) {
            $out[(int) $r->request_id][] = ['user_id' => (int) $r->user_id, 'nama' => $r->nama];
        }

        return $out;
    }

    private function isTarget(int $requestId, int $userId): bool
    {
        return $userId > 0 && DB::table('request_target')->where('request_id', $requestId)->where('user_id', $userId)->exists();
    }

    /** @return array{0: bool, 1: string} */
    private function bisaKirim(array $req, ?array $jawaban, bool $target): array
    {
        if (! $target) {
            return [false, 'Pratinjau: akun Anda tidak termasuk pengisi request ini.'];
        }
        if ($req['status'] !== 'aktif') {
            return [false, 'Request ini sudah ditutup oleh Administrator.'];
        }
        if ($req['batas_waktu'] && strtotime($req['batas_waktu']) < time()) {
            return [false, 'Batas waktu pengisian sudah lewat.'];
        }
        if (! $jawaban || $jawaban['status'] === 'revisi') {
            return [true, ''];
        }
        if ($jawaban['status'] === 'disetujui') {
            return [false, 'Jawaban Anda sudah disetujui Administrator.'];
        }
        if (in_array($jawaban['status'], ['diproses', 'selesai', 'dibatalkan'], true)) {
            return [false, [
                'diproses' => 'Permintaan Anda sudah di-approve dan sedang dikerjakan.',
                'selesai' => 'Permintaan Anda sudah Resolved.',
                'dibatalkan' => 'Permintaan Anda dibatalkan.',
            ][$jawaban['status']]];
        }
        if ((bool) $req['boleh_ubah']) {
            return [true, ''];
        }

        return [false, 'Jawaban sudah dikirim. Request ini tidak mengizinkan perubahan jawaban.'];
    }

    private function belumSiap()
    {
        return $this->keIndex()->with('error', 'Tabel request belum ada. Silakan jalankan php artisan migrate terlebih dahulu.');
    }
}
