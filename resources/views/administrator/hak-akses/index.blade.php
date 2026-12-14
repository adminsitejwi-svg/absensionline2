@extends('layouts.app')

{{-- Tampilan & fitur mengikuti halaman Hak Akses dev.jwi.id (portal-toko3 app/Views/HakAkses/index.php), warna hijau --}}

@section('title', 'Hak Akses')
@section('subtitle', 'Atur role setiap akun dan halaman yang dapat dibuka oleh setiap role')
@section('icon', 'ti-shield-lock')

@if ($tersedia)
    @section('aksi')
        <button type="button" class="rfo-btn rfo-btn-blue" onclick="bukaRole(0)">
            <i class="ti ti-plus"></i> Tambah Role
        </button>
    @endsection
@endif

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
    <style>
        .ha-tabs { display: flex; gap: 6px; border-bottom: 1px solid #d1fae5; margin-bottom: 20px; }
        html.dark .ha-tabs { border-color: rgba(255, 255, 255, .1); }
        .ha-tab { padding: 10px 18px; font-weight: 600; font-size: 14px; color: #6b7280; border-bottom: 2px solid transparent; margin-bottom: -1px; cursor: pointer; display: flex; align-items: center; gap: 6px; background: none; }
        .ha-tab.active { color: #078148; border-color: #078148; }
        html.dark .ha-tab { color: #a7c4b5; }
        html.dark .ha-tab.active { color: #6ee7b7; border-color: #6ee7b7; }
        .ha-panel { display: none; }
        .ha-panel.active { display: block; }

        .ha-roles { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px; }
        .ha-role { border: 1px solid #d1fae5; border-radius: 12px; padding: 18px; display: flex; flex-direction: column; gap: 10px; background: #fff; }
        html.dark .ha-role { border-color: rgba(255, 255, 255, .1); background: transparent; }
        .ha-role h3 { font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 8px; }

        .ha-badge { display: inline-flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 600; padding: 3px 9px; border-radius: 999px; background: #e0f5ec; color: #047857; }
        .ha-badge.admin { background: #fef3c7; color: #b45309; }
        .ha-badge.abu { background: #f1f5f9; color: #475569; }
        .ha-badge.ungu { background: #ede9fe; color: #6d28d9; }
        html.dark .ha-badge { background: rgba(16, 185, 129, .15); color: #a7f3d0; }
        html.dark .ha-badge.admin { background: rgba(245, 158, 11, .15); color: #fcd34d; }
        html.dark .ha-badge.abu { background: rgba(255, 255, 255, .08); color: #cbd5e1; }
        html.dark .ha-badge.ungu { background: rgba(139, 92, 246, .16); color: #c4b5fd; }

        .ha-chips { display: flex; flex-wrap: wrap; gap: 4px; }
        .ha-chip { font-size: 11px; padding: 2px 8px; border-radius: 6px; background: #f1f5f9; color: #475569; }
        html.dark .ha-chip { background: rgba(255, 255, 255, .06); color: #cbd5e1; }
        .ha-meta { font-size: 12px; color: #6b7280; }
        html.dark .ha-meta { color: #a7c4b5; }
        .ha-actions { display: flex; gap: 6px; margin-top: auto; padding-top: 6px; }

        .ha-btn { display: inline-flex; align-items: center; gap: 5px; font-size: 13px; font-weight: 600; padding: 7px 12px; border-radius: 8px; border: 1px solid #d1d5db; background: #fff; color: #374151; cursor: pointer; }
        .ha-btn:hover { background: #f9fafb; }
        .ha-btn.hijau { background: #078148; border-color: #078148; color: #fff !important; }
        .ha-btn.hijau:hover { background: #066c3c; }
        .ha-btn.merah { color: #dc2626; border-color: #fecaca; }
        .ha-btn.merah:hover { background: #fef2f2; }
        html.dark .ha-btn { background: #1d2630; border-color: rgba(255, 255, 255, .12); color: #e2e8f0; }
        html.dark .ha-btn.hijau { background: #078148; border-color: #078148; color: #fff; }
        html.dark .ha-btn.merah { color: #fca5a5; border-color: rgba(220, 38, 38, .4); }

        .ha-info { display: flex; gap: 10px; padding: 12px 16px; border-radius: 10px; background: #e0f5ec; color: #065f46; font-size: 13px; margin-bottom: 18px; }
        html.dark .ha-info { background: rgba(16, 185, 129, .1); color: #a7f3d0; }

        .ha-tbl { width: 100%; border-collapse: collapse; font-size: 14px; }
        .ha-tbl th { text-align: left; font-size: 12px; text-transform: uppercase; letter-spacing: .03em; color: #6b7280; padding: 10px 12px; border-bottom: 1px solid #d1fae5; }
        .ha-tbl td { padding: 12px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        html.dark .ha-tbl th, html.dark .ha-tbl td { border-color: rgba(255, 255, 255, .08); }

        /* modal */
        .ha-modal { position: fixed !important; inset: 0; z-index: 2000; background: rgba(15, 23, 42, .55); display: none; align-items: flex-start; justify-content: center; padding: 40px 16px; overflow-y: auto; }
        .ha-modal.show { display: flex; }
        .ha-box { background: #fff; border-radius: 14px; width: 100%; max-width: 860px; box-shadow: 0 25px 60px rgba(0, 0, 0, .25); color: #065f46; }
        html.dark .ha-box { background: #263240; color: #e2e8f0; }
        .ha-box-head { display: flex; align-items: center; justify-content: space-between; padding: 18px 22px; border-bottom: 1px solid #d1fae5; }
        html.dark .ha-box-head, html.dark .ha-box-foot { border-color: rgba(255, 255, 255, .1); }
        .ha-box-head h3 { font-size: 17px; font-weight: 700; }
        .ha-box-body { padding: 20px 22px; }
        .ha-box-foot { display: flex; justify-content: flex-end; gap: 8px; padding: 14px 22px; border-top: 1px solid #d1fae5; }
        .ha-field { margin-bottom: 14px; }
        .ha-field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
        .ha-input { width: 100%; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; background: #fff; color: inherit; }
        .ha-input:disabled { background: #f1f5f9; cursor: not-allowed; }
        html.dark .ha-input { background: #1d2630; border-color: rgba(255, 255, 255, .15); }
        .ha-input:focus { outline: none; border-color: #078148; box-shadow: 0 0 0 3px rgba(7, 129, 72, .15); }

        .ha-grup { border: 1px solid #d1fae5; border-radius: 10px; margin-bottom: 12px; overflow: hidden; }
        html.dark .ha-grup { border-color: rgba(255, 255, 255, .1); }
        .ha-grup-head { display: flex; align-items: center; justify-content: space-between; padding: 10px 14px; background: #f0fdf6; font-weight: 700; font-size: 13px; }
        html.dark .ha-grup-head { background: rgba(255, 255, 255, .04); }
        .ha-grup-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 2px 12px; padding: 10px 14px; }
        .ha-cek { display: flex; align-items: center; gap: 8px; font-size: 13px; padding: 5px 0; cursor: pointer; }
        .ha-cek input { width: 16px; height: 16px; accent-color: #078148; }
        .ha-cek.kunci { opacity: .75; cursor: default; }
        .ha-switch { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border: 1px dashed #a7f3d0; border-radius: 10px; margin-bottom: 14px; font-size: 13px; cursor: pointer; }
        .ha-switch input { width: 18px; height: 18px; accent-color: #078148; flex-shrink: 0; }
        .ha-mati { opacity: .45; pointer-events: none; }
    </style>
@endpush

@php
    $labelHalaman = \App\Support\HakAkses::label();
    $totalHalaman = count($labelHalaman);
    $tabAwal = request('tab') === 'akun' ? 'akun' : 'role';

    // data untuk modal (JavaScript)
    $dataRoles = $roles->map(fn ($r) => [
        'id' => $r->id,
        'nama' => $r->nama,
        'keterangan' => $r->keterangan,
        'is_admin' => (bool) $r->is_admin,
        'halaman' => $r->daftar_halaman,
    ])->values();
    $dataAkun = $akun->map(fn ($a) => [
        'id' => $a->id,
        'nama' => $a->nama,
        'role_id' => $a->roleAkses?->id,
        'akses_khusus' => (bool) $a->akses_khusus,
        'halaman' => $a->daftar_halaman,
    ])->values();
@endphp

@section('content')
    <div class="rfo-page">
        <div class="card">
            <div class="card-body">
                @if (! $tersedia)
                    <div class="ha-info">
                        <i class="ti ti-database-exclamation text-xl"></i>
                        <div>
                            <b>Tabel hak akses belum ada di database.</b><br>
                            Silakan jalankan <code>php artisan migrate</code> (lokal dan hosting), lalu buka halaman ini kembali.
                            Sebelum itu, semua akun masih dapat membuka semua halaman seperti biasa.
                        </div>
                    </div>
                @else
                    <div class="ha-info">
                        <i class="ti ti-info-circle text-xl"></i>
                        <div>
                            Semua halaman, termasuk <b>Beranda</b> dan bagian <b>Informasi</b> (Profile, Log Aktivitas), diatur per role / per akun.
                            Menu <b>Hak Akses</b>, tambah akun, dan hapus akun hanya untuk <b>Administrator</b>.
                            Halaman yang tidak dicentang otomatis hilang dari sidebar dan ditolak bila alamatnya dibuka langsung.
                        </div>
                    </div>

                    <div class="ha-tabs">
                        <button type="button" class="ha-tab {{ $tabAwal === 'role' ? 'active' : '' }}" data-tab="role"><i class="ti ti-users-group"></i> Role ({{ $roles->count() }})</button>
                        <button type="button" class="ha-tab {{ $tabAwal === 'akun' ? 'active' : '' }}" data-tab="akun"><i class="ti ti-user-cog"></i> Akun ({{ $akun->count() }})</button>
                    </div>

                    {{-- ===== TAB ROLE ===== --}}
                    <div class="ha-panel {{ $tabAwal === 'role' ? 'active' : '' }}" id="panel-role">
                        <div class="ha-roles">
                            @foreach ($roles as $r)
                                <div class="ha-role">
                                    <h3>
                                        <i class="ti {{ $r->is_admin ? 'ti-crown' : 'ti-user-shield' }}"></i>
                                        {{ $r->nama }}
                                    </h3>
                                    @if ($r->keterangan)
                                        <div class="ha-meta">{{ $r->keterangan }}</div>
                                    @endif
                                    <div class="flex flex-wrap gap-1">
                                        @if ($r->is_admin)
                                            <span class="ha-badge admin"><i class="ti ti-star"></i> Semua halaman</span>
                                        @else
                                            <span class="ha-badge">{{ count($r->daftar_halaman) }} / {{ $totalHalaman }} halaman</span>
                                        @endif
                                        <span class="ha-badge abu"><i class="ti ti-user"></i> {{ $r->users_count }} akun</span>
                                    </div>
                                    @unless ($r->is_admin)
                                        <div class="ha-chips">
                                            @foreach (array_slice($r->daftar_halaman, 0, 6) as $h)
                                                <span class="ha-chip">{{ $labelHalaman[$h] ?? $h }}</span>
                                            @endforeach
                                            @if (count($r->daftar_halaman) > 6)
                                                <span class="ha-chip">+{{ count($r->daftar_halaman) - 6 }} lainnya</span>
                                            @endif
                                        </div>
                                    @endunless
                                    <div class="ha-actions">
                                        <button type="button" class="ha-btn hijau" onclick="bukaRole({{ $r->id }})">
                                            <i class="ti ti-{{ $r->is_admin ? 'pencil' : 'checklist' }}"></i> {{ $r->is_admin ? 'Ubah' : 'Atur Halaman' }}
                                        </button>
                                        @unless ($r->is_admin)
                                            <button type="button" class="ha-btn merah" onclick="hapusRole({{ $r->id }}, @js($r->nama), {{ $r->users_count }})">
                                                <i class="ti ti-trash"></i> Hapus
                                            </button>
                                        @endunless
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- ===== TAB AKUN ===== --}}
                    <div class="ha-panel {{ $tabAwal === 'akun' ? 'active' : '' }}" id="panel-akun">
                        <div class="table-scroll">
                            <table class="ha-tbl">
                                <thead>
                                    <tr>
                                        <th style="width:50px">No</th>
                                        <th>Username</th>
                                        <th>Role</th>
                                        <th>Halaman yang Bisa Dibuka</th>
                                        <th style="width:120px">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($akun as $a)
                                        @php
                                            $role = $a->roleAkses;
                                            $admin = $role?->is_admin && $a->isAdministrator();
                                            $khusus = ! $admin && $a->akses_khusus;
                                            $jml = $admin ? 0 : ($khusus ? count($a->daftar_halaman)
                                                : count($roles->firstWhere('id', $role?->id)?->daftar_halaman ?? []));
                                        @endphp
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>
                                                <b>{{ $a->nama }}</b>
                                                @if ($a->is(auth()->user()))<span class="ha-badge abu">Anda</span>@endif
                                            </td>
                                            <td>
                                                @if ($role)
                                                    <span class="ha-badge {{ $admin ? 'admin' : '' }}">{{ $role->nama }}</span>
                                                @else
                                                    <span class="ha-badge abu">Tanpa Role</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($admin)
                                                    Semua halaman
                                                @elseif ($khusus)
                                                    <span class="ha-badge">Akses khusus</span> {{ $jml }} halaman
                                                @else
                                                    Ikut role &middot; {{ $jml }} halaman
                                                @endif
                                            </td>
                                            <td>
                                                <button type="button" class="ha-btn hijau" onclick="bukaAkun({{ $a->id }})">
                                                    <i class="ti ti-settings"></i> Atur
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@if ($tersedia)
    @push('scripts')
        {{-- ===== MODAL ROLE ===== --}}
        <div class="ha-modal fixed" id="modalRole">
            <form class="ha-box" method="post" action="{{ route('administrator.hak-akses.role.save') }}">
                @csrf
                <input type="hidden" name="id" id="roleId">
                <div class="ha-box-head">
                    <h3 id="roleJudul">Tambah Role</h3>
                    <button type="button" class="ha-btn" onclick="tutupModal('modalRole')" aria-label="Tutup"><i class="ti ti-x"></i></button>
                </div>
                <div class="ha-box-body">
                    <div class="grid md:grid-cols-2 gap-4">
                        <div class="ha-field">
                            <label for="roleNama">Nama Role</label>
                            <input type="text" name="nama" id="roleNama" class="ha-input" required maxlength="100" placeholder="contoh: Pengurus">
                        </div>
                        <div class="ha-field">
                            <label for="roleKet">Keterangan</label>
                            <input type="text" name="keterangan" id="roleKet" class="ha-input" maxlength="255" placeholder="opsional">
                        </div>
                    </div>
                    <div id="roleAdminInfo" class="ha-info" style="display:none">
                        <i class="ti ti-crown text-xl"></i>
                        <div>Role Administrator selalu dapat membuka semua halaman. Yang dapat diubah hanya nama dan keterangan.</div>
                    </div>
                    <div id="roleHalaman">@include('administrator.hak-akses._halaman')</div>
                </div>
                <div class="ha-box-foot">
                    <button type="button" class="ha-btn" onclick="tutupModal('modalRole')">Batal</button>
                    <button type="submit" class="ha-btn hijau"><i class="ti ti-device-floppy"></i> Simpan</button>
                </div>
            </form>
        </div>

        {{-- ===== MODAL AKUN ===== --}}
        <div class="ha-modal fixed" id="modalAkun">
            <form class="ha-box" method="post" action="{{ route('administrator.hak-akses.akun.save') }}">
                @csrf
                <input type="hidden" name="user_id" id="akunId">
                <div class="ha-box-head">
                    <h3 id="akunJudul">Atur Akun</h3>
                    <button type="button" class="ha-btn" onclick="tutupModal('modalAkun')" aria-label="Tutup"><i class="ti ti-x"></i></button>
                </div>
                <div class="ha-box-body">
                    <div class="ha-field">
                        <label for="akunRole">Role</label>
                        <select name="role_id" id="akunRole" class="ha-input" required>
                            @foreach ($roles as $r)
                                <option value="{{ $r->id }}">{{ $r->nama }}{{ $r->is_admin ? ' (semua halaman)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="ha-switch" id="akunKhususWrap">
                        <input type="checkbox" name="akses_khusus" value="1" id="akunKhusus">
                        <span><b>Akses khusus untuk akun ini</b><br>
                            <span class="ha-meta">Bila dicentang, halaman akun ini dipilih sendiri di bawah (tidak mengikuti role). Bila tidak, halamannya mengikuti role.</span></span>
                    </label>
                    <div id="akunAdminInfo" class="ha-info" style="display:none">
                        <i class="ti ti-crown text-xl"></i>
                        <div>Role Administrator selalu dapat membuka semua halaman.</div>
                    </div>
                    <div id="akunHalaman">@include('administrator.hak-akses._halaman')</div>
                </div>
                <div class="ha-box-foot">
                    <button type="button" class="ha-btn" onclick="tutupModal('modalAkun')">Batal</button>
                    <button type="submit" class="ha-btn hijau"><i class="ti ti-device-floppy"></i> Simpan</button>
                </div>
            </form>
        </div>

        <form id="formHapusRole" method="post" class="hidden">
            @csrf
            @method('DELETE')
        </form>

        <script>
            const HA_ROLES = @json($dataRoles);
            const HA_AKUN = @json($dataAkun);
            const URL_HAPUS_ROLE = @json(route('administrator.hak-akses.role.delete', ['role' => '__ID__']));

            const roleById = id => HA_ROLES.find(r => r.id === id);

            // tab (alamat ?tab=akun agar tetap di tab yang sama setelah simpan)
            function pilihTab(nama) {
                document.querySelectorAll('.ha-tab').forEach(t => t.classList.toggle('active', t.dataset.tab === nama));
                document.querySelectorAll('.ha-panel').forEach(p => p.classList.toggle('active', p.id === 'panel-' + nama));
            }
            document.querySelectorAll('.ha-tab').forEach(t => t.addEventListener('click', () => {
                pilihTab(t.dataset.tab);
                const url = new URL(location.href);
                url.searchParams.set('tab', t.dataset.tab);
                history.replaceState(null, '', url);
            }));

            // modal
            function bukaModal(id) {
                document.getElementById(id).classList.add('show');
                document.body.style.overflow = 'hidden';
            }

            function tutupModal(id) {
                document.getElementById(id).classList.remove('show');
                document.body.style.overflow = '';
            }
            document.querySelectorAll('.ha-modal').forEach(m => m.addEventListener('click', e => {
                if (e.target === m) tutupModal(m.id);
            }));
            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') document.querySelectorAll('.ha-modal.show').forEach(m => tutupModal(m.id));
            });

            // centang halaman di dalam wadah
            function isiCentang(wadah, daftar) {
                const set = new Set((daftar || []).map(s => s.toLowerCase()));
                wadah.querySelectorAll('input[name="halaman[]"]').forEach(c => c.checked = set.has(c.value.toLowerCase()));
                perbaruiHitung(wadah);
            }

            function perbaruiHitung(wadah) {
                wadah.querySelectorAll('.ha-grup').forEach(g => {
                    if (!g.querySelector('.ha-semua')) return;
                    const semua = g.querySelectorAll('input[name="halaman[]"]');
                    const dicek = g.querySelectorAll('input[name="halaman[]"]:checked');
                    g.querySelector('.ha-hitung').textContent = dicek.length + '/' + semua.length;
                    const all = g.querySelector('.ha-semua');
                    all.checked = semua.length > 0 && dicek.length === semua.length;
                    all.indeterminate = dicek.length > 0 && dicek.length < semua.length;
                });
            }
            document.querySelectorAll('.ha-halaman').forEach(w => {
                w.addEventListener('change', e => {
                    if (e.target.classList.contains('ha-semua')) {
                        e.target.closest('.ha-grup').querySelectorAll('input[name="halaman[]"]').forEach(c => c.checked = e.target.checked);
                    }
                    perbaruiHitung(w);
                });
            });

            function setAktif(wadah, aktif) {
                wadah.classList.toggle('ha-mati', !aktif);
                wadah.querySelectorAll('input[name="halaman[]"], .ha-semua').forEach(c => c.disabled = !aktif);
            }

            // ===== role =====
            const roleWadah = document.querySelector('#roleHalaman .ha-halaman');

            function bukaRole(id) {
                const r = id ? roleById(id) : null;
                document.getElementById('roleId').value = r ? r.id : '';
                document.getElementById('roleJudul').textContent = r ? 'Ubah Role: ' + r.nama : 'Tambah Role';
                document.getElementById('roleNama').value = r ? r.nama : '';
                document.getElementById('roleKet').value = r ? (r.keterangan || '') : '';
                const admin = !!(r && r.is_admin);
                document.getElementById('roleAdminInfo').style.display = admin ? 'flex' : 'none';
                document.getElementById('roleHalaman').style.display = admin ? 'none' : '';
                isiCentang(roleWadah, r ? r.halaman : []);
                bukaModal('modalRole');
                setTimeout(() => document.getElementById('roleNama').focus(), 50);
            }

            function hapusRole(id, nama, jumlah) {
                if (jumlah > 0) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Role masih digunakan',
                        text: 'Role "' + nama + '" masih digunakan ' + jumlah + ' akun. Silakan pindahkan akun tersebut ke role lain melalui tab Akun.',
                        confirmButtonColor: '#078148'
                    });
                    return;
                }
                Swal.fire({
                    title: 'Hapus role "' + nama + '"?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then(r => {
                    if (!r.isConfirmed) return;
                    const f = document.getElementById('formHapusRole');
                    f.action = URL_HAPUS_ROLE.replace('__ID__', id);
                    f.submit();
                });
            }

            // ===== akun =====
            const akunRole = document.getElementById('akunRole');
            const akunKhusus = document.getElementById('akunKhusus');
            const akunWadah = document.querySelector('#akunHalaman .ha-halaman');
            let akunAktif = null;

            function segarkanAkun(pakaiDataAkun) {
                const role = roleById(parseInt(akunRole.value, 10));
                const admin = !!(role && role.is_admin);
                document.getElementById('akunAdminInfo').style.display = admin ? 'flex' : 'none';
                document.getElementById('akunKhususWrap').style.display = admin ? 'none' : 'flex';
                document.getElementById('akunHalaman').style.display = admin ? 'none' : '';
                if (admin || !role) return;
                if (akunKhusus.checked) {
                    if (pakaiDataAkun && akunAktif && akunAktif.akses_khusus) isiCentang(akunWadah, akunAktif.halaman);
                    setAktif(akunWadah, true);
                    perbaruiHitung(akunWadah);
                } else {
                    isiCentang(akunWadah, role.halaman); // tampilkan halaman role (hanya dilihat)
                    setAktif(akunWadah, false);
                }
            }

            function bukaAkun(id) {
                akunAktif = HA_AKUN.find(a => a.id === id);
                if (!akunAktif) return;
                document.getElementById('akunId').value = akunAktif.id;
                document.getElementById('akunJudul').textContent = 'Atur Akun: ' + akunAktif.nama;
                if (akunAktif.role_id && roleById(akunAktif.role_id)) akunRole.value = akunAktif.role_id;
                akunKhusus.checked = akunAktif.akses_khusus;
                segarkanAkun(true);
                bukaModal('modalAkun');
            }
            akunRole.addEventListener('change', () => segarkanAkun(false));
            akunKhusus.addEventListener('change', () => {
                // baru dinyalakan: mulai dari halaman role agar tinggal ditambah / dikurangi
                if (akunKhusus.checked) {
                    const role = roleById(parseInt(akunRole.value, 10));
                    isiCentang(akunWadah, akunAktif && akunAktif.akses_khusus ? akunAktif.halaman : (role ? role.halaman : []));
                }
                segarkanAkun(false);
            });
        </script>
    @endpush
@endif
