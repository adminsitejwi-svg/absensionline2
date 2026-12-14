@extends('layouts.app')

{{-- Informasi > Request (mengikuti portal-toko3 app/Views/RequestForm/index.php)
     - Tab "Request Saya"  : request yang ditujukan ke akun yang login
     - Tab "Kelola Request": khusus Administrator, HANYA request buatannya sendiri (buat, ubah, tutup, hapus, pantau status jawaban)
     - Tab "Approval"      : request yang akun ini tangani sebagai penanggung jawab (approve / batalkan / resolved) --}}

@php
    use App\Support\RequestForm as RF;

    $tgl = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d M Y H:i') : '-';
    $lewat = fn ($d) => $d && strtotime($d) < time();
    $tabAwal = in_array(request('tab'), ['kelola', 'tugas'], true) ? request('tab') : 'saya';
    if ($tabAwal === 'kelola' && ! $isAdmin) $tabAwal = 'saya';
    if ($tabAwal === 'tugas' && ! $tugas) $tabAwal = 'saya';
@endphp

@section('title', 'Request')
@section('subtitle', $isAdmin ? 'Buat form permintaan, pilih akun pengisi dan halamannya, lalu pantau jawabannya' : 'Form permintaan dari Administrator yang perlu Anda isi')
@section('icon', 'ti-forms')

@if ($tersedia && $isAdmin)
    @section('aksi')
        <a href="{{ route('request.kelola.buat') }}" class="rfo-btn rfo-btn-blue"><i class="ti ti-plus"></i> Buat Request</a>
    @endsection
@endif

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
    @include('request._gaya')
    <style>
        .rq-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 16px; }
        .rq-card { border: 1px solid #d1fae5; border-radius: 12px; padding: 18px; display: flex; flex-direction: column; gap: 10px; background: #fff; }
        html.dark .rq-card { border-color: rgba(255, 255, 255, .1); background: transparent; }
        .rq-card.perlu { border-color: #6ee7b7; box-shadow: 0 0 0 3px rgba(7, 129, 72, .08); }
        .rq-card h3 { font-size: 16px; font-weight: 700; line-height: 1.35; }
        .rq-card .desk { font-size: 13px; color: #64748b; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        html.dark .rq-card .desk { color: #94a3b8; }
        .rq-card .bawah { margin-top: auto; display: flex; gap: 8px; align-items: center; justify-content: space-between; padding-top: 6px; flex-wrap: wrap; }
        .rq-cat { font-size: 12px; padding: 8px 10px; border-radius: 8px; background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
        html.dark .rq-cat { background: rgba(245, 158, 11, .1); color: #fcd34d; border-color: rgba(245, 158, 11, .3); }

        .pj-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 8px; max-height: 50vh; overflow-y: auto; }
        .pj-akun { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border: 1px solid #e5e7eb; border-radius: 10px; cursor: pointer; font-size: 13px; }
        .pj-akun:has(input:checked) { border-color: #10b981; background: rgba(16, 185, 129, .07); }
        html.dark .pj-akun { border-color: rgba(255, 255, 255, .1); }
        .pj-akun input { width: 16px; height: 16px; accent-color: #10b981; flex: none; }
        .pj-akun > span { min-width: 0; }
        .pj-akun b { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .rq-inline { display: inline; }
    </style>
@endpush

@section('content')
    <div class="rfo-page">
        <div class="card">
            <div class="card-body">
                @if (! $tersedia)
                    <div class="rq-alert info">
                        <i class="ti ti-database-exclamation text-xl"></i>
                        <div><b>Tabel request belum ada di database.</b><br>
                            Silakan jalankan <code>php artisan migrate</code> (lokal dan hosting), lalu buka halaman ini kembali.</div>
                    </div>
                @else
                    @php
                        $perlu = count(array_filter($saya, fn ($r) => $r['status'] === 'aktif' && ! $lewat($r['batas_waktu']) && (! $r['jawaban_id'] || $r['status_jawaban'] === 'revisi')));
                    @endphp
                    <div class="rq-tabs">
                        <div class="rq-tab {{ $tabAwal === 'saya' ? 'active' : '' }}" data-tab="saya"><i class="ti ti-inbox"></i> Request Saya ({{ count($saya) }})
                            @if ($perlu)<span class="rq-badge merah">{{ $perlu }} belum diisi</span>@endif
                        </div>
                        @if ($isAdmin)
                            <div class="rq-tab {{ $tabAwal === 'kelola' ? 'active' : '' }}" data-tab="kelola"><i class="ti ti-settings-cog"></i> Kelola Request ({{ count($kelola) }})</div>
                        @endif
                        @if ($tugas)
                            @php
                                $jmlTugas = 0;
                                foreach ($tugas as $t) {
                                    if ($t['status'] === 'ditutup') {
                                        $jmlTugas += ($t['jml_status']['terkirim'] ?? 0) + ($t['jml_status']['diproses'] ?? 0);
                                    }
                                }
                            @endphp
                            <div class="rq-tab {{ $tabAwal === 'tugas' ? 'active' : '' }}" data-tab="tugas"><i class="ti ti-checklist"></i> Approval ({{ count($tugas) }})
                                @if ($jmlTugas)<span class="rq-badge merah">{{ $jmlTugas }} perlu ditangani</span>@endif
                            </div>
                        @endif
                    </div>

                    {{-- ===== REQUEST SAYA ===== --}}
                    <div class="rq-panel {{ $tabAwal === 'saya' ? 'active' : '' }}" id="panel-saya">
                        @if (! $saya)
                            <div class="rq-kosong"><i class="ti ti-mailbox"></i>Belum ada request untuk akun Anda.</div>
                        @else
                            <div class="rq-grid">
                                @foreach ($saya as $r)
                                    @php
                                        $tutup = $r['status'] !== 'aktif';
                                        $telat = $lewat($r['batas_waktu']);
                                        $sj = $r['status_jawaban'];
                                        $harus = ! $tutup && ! $telat && (! $r['jawaban_id'] || $sj === 'revisi');
                                        if (! $r['jawaban_id']) {
                                            [$bt, $bw] = $tutup ? ['Ditutup', ''] : ($telat ? ['Lewat batas', 'merah'] : ['Belum diisi', 'biru']);
                                        } else {
                                            [$bt, $bw] = RF::STATUS_JAWABAN[$sj] ?? ['Terkirim', 'biru'];
                                        }
                                        $bisaUbah = ! $tutup && ! $telat && $r['jawaban_id'] && ($sj === 'revisi' || ($sj === 'terkirim' && (bool) $r['boleh_ubah']));
                                    @endphp
                                    <div class="rq-card {{ $harus ? 'perlu' : '' }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <h3>{{ $r['judul'] }}</h3>
                                            <span class="rq-badge {{ $bw }}">{{ $bt }}</span>
                                        </div>
                                        @if ($r['deskripsi'])<div class="desk">{{ $r['deskripsi'] }}</div>@endif
                                        <div class="flex flex-wrap gap-2">
                                            <span class="rq-badge"><i class="ti ti-layout-sidebar"></i> {{ RF::labelHalaman($r['halaman']) }}</span>
                                            <span class="rq-badge {{ $telat ? 'merah' : '' }}"><i class="ti ti-clock"></i> {{ $r['batas_waktu'] ? 'Batas ' . $tgl($r['batas_waktu']) : 'Tanpa batas' }}</span>
                                        </div>
                                        @if (in_array($sj, ['revisi', 'dibatalkan', 'diproses', 'selesai'], true) && $r['catatan_admin'])
                                            <div class="rq-cat"><b>{{ ['revisi' => 'Catatan revisi', 'dibatalkan' => 'Alasan dibatalkan', 'diproses' => 'Catatan', 'selesai' => 'Catatan'][$sj] }}:</b> {!! nl2br(e($r['catatan_admin'])) !!}</div>
                                        @endif
                                        <div class="bawah">
                                            <span class="rq-meta">{{ $r['dikirim_at'] ? 'Dikirim ' . $tgl($r['dikirim_at']) : '' }}</span>
                                            @if ($harus)
                                                <a href="{{ route('request.isi', $r['id']) }}" class="rq-btn biru"><i class="ti ti-pencil"></i> {{ $sj === 'revisi' ? 'Perbaiki' : 'Isi Sekarang' }}</a>
                                            @elseif ($bisaUbah)
                                                <a href="{{ route('request.isi', $r['id']) }}" class="rq-btn"><i class="ti ti-edit"></i> Ubah Jawaban</a>
                                            @else
                                                <a href="{{ route('request.isi', $r['id']) }}" class="rq-btn"><i class="ti ti-eye"></i> Lihat</a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    @if ($isAdmin)
                        {{-- ===== KELOLA REQUEST (Administrator) ===== --}}
                        <div class="rq-panel {{ $tabAwal === 'kelola' ? 'active' : '' }}" id="panel-kelola">
                            @if (! $kelola)
                                <div class="rq-kosong"><i class="ti ti-forms"></i>Belum ada request.<br><br>
                                    <a href="{{ route('request.kelola.buat') }}" class="rq-btn biru"><i class="ti ti-plus"></i> Buat Request Pertama</a>
                                </div>
                            @else
                                <div class="rq-tbl-wrap table-scroll">
                                    <table class="rq-tbl" id="tblKelola">
                                        <thead>
                                            <tr>
                                                <th>Judul</th>
                                                <th>Halaman</th>
                                                <th>Pengisian</th>
                                                <th>Batas Waktu</th>
                                                <th>Status</th>
                                                <th style="text-align:right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($kelola as $r)
                                                @php
                                                    $persen = $r['jml_target'] ? round($r['jml_terisi'] / $r['jml_target'] * 100) : 0;
                                                    $telat = $lewat($r['batas_waktu']);
                                                @endphp
                                                <tr>
                                                    <td>
                                                        <b>{{ $r['judul'] }}</b>
                                                        <div class="rq-meta">{{ $r['jml_isian'] }} pertanyaan · dibuat {{ $r['pembuat'] ?? '-' }}, {{ $tgl($r['created_at']) }}</div>
                                                        @if ($r['pj'])
                                                            <div class="rq-meta mt-1"><i class="ti ti-user-check"></i> PJ: {{ implode(', ', array_map(fn ($p) => $p['nama'] ?? '(akun terhapus)', $r['pj'])) }}</div>
                                                        @endif
                                                    </td>
                                                    <td><span class="rq-badge">{{ RF::labelHalaman($r['halaman']) }}</span></td>
                                                    <td style="min-width:150px">
                                                        <div class="flex items-center gap-2">
                                                            <div class="rq-progress flex-1"><span style="width:{{ $persen }}%"></span></div>
                                                            <b class="text-sm">{{ $r['jml_terisi'] }}/{{ $r['jml_target'] }}</b>
                                                        </div>
                                                        <div class="rq-meta mt-1">
                                                            @if (! empty($r['jml_status']['terkirim']) && $r['pj']){{ $r['jml_status']['terkirim'] }} menunggu approval · @endif
                                                            @if (! empty($r['jml_status']['diproses'])){{ $r['jml_status']['diproses'] }} diproses · @endif
                                                            @if (! empty($r['jml_status']['selesai']))<span class="text-emerald-600">{{ $r['jml_status']['selesai'] }} resolved</span> · @endif
                                                            @if (! empty($r['jml_status']['dibatalkan']))<span class="text-red-500">{{ $r['jml_status']['dibatalkan'] }} dibatalkan</span> · @endif
                                                            @if (! empty($r['jml_status']['disetujui'])){{ $r['jml_status']['disetujui'] }} disetujui · @endif
                                                            @if (! empty($r['jml_status']['revisi'])){{ $r['jml_status']['revisi'] }} revisi · @endif
                                                            {{ max(0, $r['jml_target'] - $r['jml_terisi']) }} belum mengisi
                                                        </div>
                                                    </td>
                                                    <td class="{{ $telat ? 'text-red-500' : '' }}" style="white-space:nowrap">
                                                        @if ($r['batas_waktu']){{ $tgl($r['batas_waktu']) }}@else<span class="rq-meta">Tanpa batas</span>@endif
                                                    </td>
                                                    <td>
                                                        @if ($r['status'] !== 'aktif')
                                                            <span class="rq-badge">Ditutup</span>
                                                        @elseif ($telat)
                                                            <span class="rq-badge merah">Lewat batas</span>
                                                        @else
                                                            <span class="rq-badge hijau">Aktif</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="flex gap-1 justify-end flex-wrap">
                                                            <a class="rq-btn kecil biru" href="{{ route('request.kelola.jawaban', $r['id']) }}"><i class="ti ti-list-check"></i> Jawaban</a>
                                                            <a class="rq-btn kecil" href="{{ route('request.isi', $r['id']) }}" title="Pratinjau form"><i class="ti ti-eye"></i></a>
                                                            <a class="rq-btn kecil" href="{{ route('request.kelola.ubah', $r['id']) }}" title="Ubah"><i class="ti ti-edit"></i></a>
                                                            @if ($r['status'] === 'ditutup')
                                                                <button type="button" class="rq-btn kecil hijau" title="Pilih akun role Administrator untuk Approve, Resolved, dan Batalkan"
                                                                    onclick="bukaPj({{ (int) $r['id'] }})"><i class="ti ti-user-check"></i> Penanggung Jawab{{ $r['pj'] ? ' (' . count($r['pj']) . ')' : '' }}</button>
                                                            @endif
                                                            <form method="post" action="{{ route('request.kelola.status', $r['id']) }}" class="rq-inline">
                                                                @csrf
                                                                @method('PATCH')
                                                                <button type="submit" class="rq-btn kecil kuning" title="{{ $r['status'] === 'aktif' ? 'Tutup request' : 'Buka kembali' }}">
                                                                    <i class="ti {{ $r['status'] === 'aktif' ? 'ti-lock' : 'ti-lock-open' }}"></i>
                                                                </button>
                                                            </form>
                                                            <button type="button" class="rq-btn kecil merah" title="Hapus"
                                                                onclick="hapusRequest({{ (int) $r['id'] }}, @js($r['judul']), {{ (int) $r['jml_terisi'] }})"><i class="ti ti-trash"></i></button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if ($tugas)
                        {{-- ===== APPROVAL (penanggung jawab) ===== --}}
                        <div class="rq-panel {{ $tabAwal === 'tugas' ? 'active' : '' }}" id="panel-tugas">
                            <div class="rq-grid">
                                @foreach ($tugas as $r)
                                    @php
                                        $st = $r['jml_status'];
                                        $menunggu = $st['terkirim'] ?? 0;
                                        $proses = $st['diproses'] ?? 0;
                                        $dibuka = $r['status'] !== 'ditutup';
                                    @endphp
                                    <div class="rq-card {{ ! $dibuka && ($menunggu || $proses) ? 'perlu' : '' }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <h3>{{ $r['judul'] }}</h3>
                                            <span class="rq-badge {{ $r['status'] === 'aktif' ? 'hijau' : '' }}">{{ $r['status'] === 'aktif' ? 'Aktif' : 'Ditutup' }}</span>
                                        </div>
                                        @if ($r['deskripsi'])<div class="desk">{{ $r['deskripsi'] }}</div>@endif
                                        <div class="flex flex-wrap gap-2">
                                            <span class="rq-badge"><i class="ti ti-user"></i> Pembuat: {{ $r['pembuat'] ?? '-' }}</span>
                                            @if ($menunggu)<span class="rq-badge biru">{{ $menunggu }} menunggu approval</span>@endif
                                            @if ($proses)<span class="rq-badge kuning">{{ $proses }} diproses</span>@endif
                                            @if (! empty($st['selesai']))<span class="rq-badge hijau">{{ $st['selesai'] }} resolved</span>@endif
                                            @if (! empty($st['dibatalkan']))<span class="rq-badge merah">{{ $st['dibatalkan'] }} dibatalkan</span>@endif
                                        </div>
                                        <div class="bawah">
                                            <span class="rq-meta">{{ $dibuka ? 'Dibuka kembali oleh pembuat, approval ditahan' : '' }}</span>
                                            <a href="{{ route('request.tangani.show', $r['id']) }}" class="rq-btn biru"><i class="ti ti-checklist"></i> Tangani</a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @if ($isAdmin)
        @foreach ($kelola as $r)
            @continue($r['status'] !== 'ditutup')
            @php $pjId = array_column($r['pj'], 'user_id'); @endphp
            {{-- ===== POP-UP PILIH PENANGGUNG JAWAB ===== --}}
            <div class="rq-modal fixed" id="pj-{{ (int) $r['id'] }}">
                <form class="rq-box" method="post" action="{{ route('request.kelola.pj', $r['id']) }}">
                    @csrf
                    <div class="rq-box-head">
                        <h3><i class="ti ti-user-check"></i> Penanggung Jawab: {{ $r['judul'] }}</h3>
                        <button type="button" class="rq-btn kecil" onclick="tutupModal(this)" aria-label="Tutup"><i class="ti ti-x"></i></button>
                    </div>
                    <div class="rq-box-body">
                        <p class="rq-meta" style="margin-bottom:12px">Hanya akun role Administrator. Akun yang dipilih dapat melakukan <b>Approve</b>, <b>Resolved</b>,
                            dan <b>Batalkan</b> jawaban request ini selama request ditutup. Anda tetap dapat memantau semua statusnya.</p>
                        <div class="flex flex-wrap gap-2" style="margin-bottom:12px">
                            <input type="search" class="rq-input pj-cari" placeholder="Cari nama..." style="max-width:260px">
                            <button type="button" class="rq-btn kecil" onclick="pilihSemuaPj(this, true)"><i class="ti ti-checks"></i> Pilih semua</button>
                            <button type="button" class="rq-btn kecil" onclick="pilihSemuaPj(this, false)"><i class="ti ti-square-off"></i> Kosongkan</button>
                        </div>
                        <div class="pj-list">
                            @foreach ($akunAdmin as $a)
                                <label class="pj-akun" data-cari="{{ mb_strtolower($a['nama']) }}">
                                    <input type="checkbox" name="pj[]" value="{{ $a['id'] }}" @checked(in_array($a['id'], $pjId, true))>
                                    <span><b>{{ $a['nama'] }}</b><span class="rq-meta">{{ $a['role'] }}</span></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="rq-box-foot">
                        <span class="rq-meta pj-jml" style="margin-right:auto"></span>
                        <button type="button" class="rq-btn" onclick="tutupModal(this)">Batal</button>
                        <button type="submit" class="rq-btn hijau"><i class="ti ti-device-floppy"></i> Simpan</button>
                    </div>
                </form>
            </div>
        @endforeach

        <form id="formHapusRequest" method="post" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endif

    <script>
        // pop-up penanggung jawab
        function bukaPj(id) {
            document.getElementById('pj-' + id).classList.add('show');
            document.body.style.overflow = 'hidden';
        }
        function tutupModal(el) {
            el.closest('.rq-modal').classList.remove('show');
            document.body.style.overflow = '';
        }
        function hitungPj(m) { m.querySelector('.pj-jml').textContent = m.querySelectorAll('.pj-akun input:checked').length + ' akun dipilih'; }
        function pilihSemuaPj(btn, v) {
            const m = btn.closest('.rq-modal');
            m.querySelectorAll('.pj-akun').forEach(a => { if (a.style.display !== 'none') a.querySelector('input').checked = v; });
            hitungPj(m);
        }
        document.querySelectorAll('.rq-modal').forEach(m => {
            m.addEventListener('click', e => { if (e.target === m) tutupModal(m.firstElementChild); });
            m.addEventListener('change', () => hitungPj(m));
            m.querySelector('.pj-cari').addEventListener('input', e => {
                const q = e.target.value.trim().toLowerCase();
                m.querySelectorAll('.pj-akun').forEach(a => a.style.display = !q || a.dataset.cari.includes(q) ? '' : 'none');
            });
            hitungPj(m);
        });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') document.querySelectorAll('.rq-modal.show').forEach(m => tutupModal(m.firstElementChild));
        });

        // tab (alamat ?tab=kelola agar tetap di tab yang sama setelah simpan)
        function pilihTab(nama) {
            document.querySelectorAll('.rq-tab').forEach(t => t.classList.toggle('active', t.dataset.tab === nama));
            document.querySelectorAll('.rq-panel').forEach(p => p.classList.toggle('active', p.id === 'panel-' + nama));
        }
        document.querySelectorAll('.rq-tab').forEach(t => t.addEventListener('click', () => {
            pilihTab(t.dataset.tab);
            const url = new URL(location.href);
            url.searchParams.set('tab', t.dataset.tab);
            history.replaceState(null, '', url);
        }));

        const URL_HAPUS_REQUEST = @json($isAdmin ? route('request.kelola.hapus', ['id' => '__ID__']) : '');
        function hapusRequest(id, judul, terisi) {
            Swal.fire({
                title: 'Hapus request "' + judul + '"?',
                text: terisi ? terisi + ' jawaban (termasuk file upload) ikut terhapus.' : 'Request ini belum memiliki jawaban.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then(r => {
                if (!r.isConfirmed) return;
                const f = document.getElementById('formHapusRequest');
                f.action = URL_HAPUS_REQUEST.replace('__ID__', id);
                f.submit();
            });
        }
    </script>
@endpush
