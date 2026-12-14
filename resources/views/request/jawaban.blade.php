@extends('layouts.app')

{{-- Jawaban request: ringkasan, tabel + export Excel, detail (mengikuti portal-toko3 app/Views/RequestForm/jawaban.php)
     $mode 'kelola'  : pembuat request (memantau status)
     $mode 'tangani' : penanggung jawab (Approve -> Resolved / Batalkan, satu per satu atau centang banyak) --}}

@php
    use App\Support\RequestForm as RF;

    $tgl = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d M Y H:i') : '-';
    $isian = array_values(array_filter($fields, fn ($f) => $f['tipe'] !== 'bagian'));
    $adaPj = (bool) $pj;
    $tangani = $adaPj && $bisaTangani;          // tampilkan centang + tombol approve / resolved / batalkan
    $jmlStat = array_fill_keys(array_keys(RF::STATUS_JAWABAN), 0);
    foreach ($jawaban as $j) {
        if ($j['target']) {
            $jmlStat[$j['status']] = ($jmlStat[$j['status']] ?? 0) + 1;
        }
    }
    $jmlTerisi = array_sum($jmlStat);
    $badge = RF::STATUS_JAWABAN;
    $subjudul = ($mode === 'tangani' ? 'Approval · pembuat ' . $pembuat : 'Jawaban request') . ' · ' . RF::labelHalaman($req['halaman'])
        . ' · ' . ($req['batas_waktu'] ? 'Batas ' . $tgl($req['batas_waktu']) : 'Tanpa batas waktu')
        . ' · ' . ($req['status'] === 'aktif' ? 'Aktif' : 'Ditutup');
@endphp

@section('title', $req['judul'])
@section('subtitle', $subjudul)
@section('icon', 'ti-list-check')
@section('aksi')
    <div class="flex gap-2 flex-wrap">
        <a href="{{ route('request.index', ['tab' => $mode === 'tangani' ? 'tugas' : 'kelola']) }}" class="rq-btn"><i class="ti ti-arrow-left"></i> Kembali</a>
        <a href="{{ route('request.isi', $req['id']) }}" class="rq-btn"><i class="ti ti-eye"></i> Lihat Form</a>
        @if ($pemilik)
            <a href="{{ route('request.kelola.ubah', $req['id']) }}" class="rq-btn biru"><i class="ti ti-edit"></i> Ubah Request</a>
        @endif
    </div>
@endsection

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    @include('request._gaya')
    <style>
        .rj-stat { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px; margin-bottom: 20px; }
        .rj-stat > div { border: 1px solid #d1fae5; border-radius: 12px; padding: 14px 16px; background: #fff; }
        html.dark .rj-stat > div { border-color: rgba(255, 255, 255, .1); background: transparent; }
        .rj-stat b { display: block; font-size: 24px; font-weight: 800; }
        .rj-detail dt { font-size: 13px; font-weight: 700; margin-top: 14px; }
        .rj-detail dd { font-size: 14px; margin-top: 4px; padding: 8px 12px; background: #f8fafc; border-radius: 8px; white-space: pre-wrap; word-break: break-word; }
        html.dark .rj-detail dd { background: rgba(255, 255, 255, .04); }
        .rj-detail dd.kosong { color: #94a3b8; font-style: italic; }
        .rj-detail h4 { margin-top: 18px; padding-bottom: 6px; border-bottom: 2px solid #078148; font-weight: 700; }
        #tblJawaban td { font-size: 13px; }
        #tblJawaban td.isi { max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .rj-aksi { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 14px; padding: 10px 12px; border: 1px dashed #a7f3d0; border-radius: 10px; }
        html.dark .rj-aksi { border-color: rgba(255, 255, 255, .15); }
        #tblJawaban input[type=checkbox], #centangSemua { width: 16px; height: 16px; accent-color: #078148; cursor: pointer; }
        .rj-tautan { color: #078148; font-weight: 600; }
        html.dark .rj-tautan { color: #6ee7b7; }
        .dt-buttons .dt-button { border-radius: 8px !important; }
    </style>
@endpush

@section('content')
    <div class="rfo-page">
        @if ($req['status'] !== 'ditutup')
            <div class="rq-alert info"><i class="ti ti-lock-open"></i>
                <div>Request masih <b>aktif</b>. Penanggung jawab dipilih, serta Approve, Resolved, dan Batalkan dilakukan setelah request <b>ditutup</b>.</div>
            </div>
        @elseif (! $adaPj && $pemilik)
            <div class="rq-alert warn"><i class="ti ti-user-question"></i>
                <div>Request sudah ditutup. Silakan pilih <b>Penanggung Jawab</b> melalui tombol hijau di <a href="{{ route('request.index', ['tab' => 'kelola']) }}" style="text-decoration:underline">Kelola Request</a>.</div>
            </div>
        @endif
        @if ($adaPj)
            <div class="rq-meta" style="margin:-6px 0 16px"><i class="ti ti-user-check"></i> Penanggung jawab:
                @foreach ($pj as $p)<span class="rq-badge hijau">{{ $p['nama'] ?? '(akun terhapus)' }}</span> @endforeach
            </div>
        @endif

        <div class="rj-stat">
            <div><span class="rq-meta">Akun pengisi</span><b>{{ $jmlTarget }}</b></div>
            <div><span class="rq-meta">Sudah mengisi</span><b style="color:#059669">{{ $jmlTerisi }}</b></div>
            <div><span class="rq-meta">Menunggu approval</span><b style="color:#0ea5e9">{{ $jmlStat['terkirim'] }}</b></div>
            <div><span class="rq-meta">Diproses</span><b style="color:#f59e0b">{{ $jmlStat['diproses'] }}</b></div>
            <div><span class="rq-meta">Resolved</span><b style="color:#10b981">{{ $jmlStat['selesai'] }}</b></div>
            <div><span class="rq-meta">Dibatalkan</span><b class="text-red-500">{{ $jmlStat['dibatalkan'] }}</b></div>
            <div><span class="rq-meta">Belum mengisi</span><b class="text-red-500">{{ count($belum) }}</b></div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="rq-tabs">
                    <div class="rq-tab active" data-tab="jawaban"><i class="ti ti-inbox"></i> Jawaban ({{ count($jawaban) }})</div>
                    <div class="rq-tab" data-tab="belum"><i class="ti ti-user-x"></i> Belum mengisi ({{ count($belum) }})</div>
                </div>

                <div class="rq-panel active" id="panel-jawaban">
                    @if (! $jawaban)
                        <div class="rq-kosong"><i class="ti ti-mailbox"></i>Belum ada yang mengisi request ini.</div>
                    @else
                        @if ($tangani)
                            <div class="rj-aksi">
                                <span class="rq-meta"><b id="jmlCentang">0</b> dicentang</span>
                                <button type="button" class="rq-btn kecil" onclick="centangStatus('terkirim')"><i class="ti ti-checks"></i> Pilih semua menunggu</button>
                                <button type="button" class="rq-btn kecil" onclick="centangStatus('diproses')"><i class="ti ti-checks"></i> Pilih semua diproses</button>
                                <button type="button" class="rq-btn kecil" onclick="centangStatus(null)"><i class="ti ti-square-off"></i> Kosongkan</button>
                                <span style="flex:1"></span>
                                <button type="button" class="rq-btn biru" onclick="prosesTerpilih('approve')"><i class="ti ti-thumb-up"></i> Approve</button>
                                <button type="button" class="rq-btn hijau" onclick="prosesTerpilih('resolve')"><i class="ti ti-circle-check"></i> Resolved</button>
                                <button type="button" class="rq-btn merah" onclick="prosesTerpilih('batal')"><i class="ti ti-circle-x"></i> Batalkan</button>
                                <button type="button" class="rq-btn kecil" onclick="prosesTerpilih('buka')" title="Kembalikan ke Menunggu approval"><i class="ti ti-arrow-back-up"></i></button>
                            </div>
                        @endif
                        <div class="rq-tbl-wrap">
                            <table class="rq-tbl display" id="tblJawaban" style="width:100%" data-hp="scroll">
                                <thead>
                                    <tr>
                                        @if ($tangani)<th class="noexport" style="width:28px"><input type="checkbox" id="centangSemua" title="Pilih semua"></th>@endif
                                        <th>Akun</th>
                                        <th>Status</th>
                                        @if ($adaPj)<th>Approve oleh</th><th>Resolved oleh</th>@endif
                                        <th>Dikirim</th>
                                        @foreach ($isian as $f)<th>{{ $f['label'] }}</th>@endforeach
                                        <th class="noexport" style="text-align:right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($jawaban as $j)
                                        @php [$bt, $bw] = $badge[$j['status']] ?? [$j['status'], '']; @endphp
                                        <tr>
                                            @if ($tangani)
                                                <td>@if ($j['target'])<input type="checkbox" class="pilih" value="{{ (int) $j['id'] }}" data-status="{{ $j['status'] }}">@endif</td>
                                            @endif
                                            <td><b>{{ $j['nama'] ?? '(akun terhapus)' }}</b>
                                                @unless ($j['target'])<br><span class="rq-badge" title="Akun ini sudah tidak dipilih sebagai pengisi">bukan pengisi lagi</span>@endunless</td>
                                            <td><span class="rq-badge {{ $bw }}">{{ $bt }}</span>
                                                @if ($j['status'] === 'dibatalkan' && $j['catatan_admin'])<div class="rq-meta" title="{{ $j['catatan_admin'] }}" style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $j['catatan_admin'] }}</div>@endif</td>
                                            @if ($adaPj)
                                                <td style="white-space:nowrap">
                                                    @if ($j['approve_oleh']){{ $j['approver'] ?? '-' }}<div class="rq-meta">{{ $tgl($j['approve_at']) }}</div>@else<span class="rq-meta">-</span>@endif
                                                </td>
                                                <td style="white-space:nowrap">
                                                    @if ($j['selesai_oleh']){{ $j['resolver'] ?? '-' }}<div class="rq-meta">{{ $tgl($j['selesai_at']) }}</div>
                                                    @elseif ($j['status'] === 'dibatalkan')<span class="rq-meta">dibatalkan {{ $j['reviewer'] ?? '-' }}</span>
                                                    @else<span class="rq-meta">-</span>@endif
                                                </td>
                                            @endif
                                            <td style="white-space:nowrap" data-order="{{ $j['diubah_at'] ?: $j['dikirim_at'] }}">{{ $tgl($j['diubah_at'] ?: $j['dikirim_at']) }}</td>
                                            @foreach ($isian as $f)
                                                @php $t = RF::teksJawaban($f, $j['isi'][$f['id']] ?? null); @endphp
                                                <td class="isi" title="{{ $t }}">{{ $t }}</td>
                                            @endforeach
                                            <td style="text-align:right;white-space:nowrap">
                                                <button type="button" class="rq-btn kecil biru" onclick="bukaDetail({{ (int) $j['id'] }})"><i class="ti ti-eye"></i> Detail</button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="rq-panel" id="panel-belum">
                    @if (! $belum)
                        <div class="rq-kosong"><i class="ti ti-circle-check"></i>Semua akun pengisi sudah mengisi.</div>
                    @else
                        <div class="flex flex-wrap gap-2">
                            @foreach ($belum as $b)
                                <span class="rq-badge merah" style="font-size:13px;padding:6px 12px"><i class="ti ti-user"></i> {{ $b['nama'] ?? '(akun terhapus)' }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    {{-- ===== DETAIL + APPROVAL ===== --}}
    @foreach ($jawaban as $j)
        @php [$bt, $bw] = $badge[$j['status']] ?? [$j['status'], '']; @endphp
        <div class="rq-modal fixed" id="detail-{{ (int) $j['id'] }}">
            <form class="rq-box" method="post" action="{{ route('request.tangani.proses') }}">
                @csrf
                <input type="hidden" name="jawaban_id[]" value="{{ (int) $j['id'] }}">
                <input type="hidden" name="request_id" value="{{ (int) $req['id'] }}">
                <input type="hidden" name="dari" value="{{ $mode }}">
                <div class="rq-box-head">
                    <h3><i class="ti ti-user"></i> {{ $j['nama'] ?? '(akun terhapus)' }} <span class="rq-badge {{ $bw }}">{{ $bt }}</span></h3>
                    <button type="button" class="rq-btn kecil" onclick="tutupModal(this)" aria-label="Tutup"><i class="ti ti-x"></i></button>
                </div>
                <div class="rq-box-body">
                    <div class="rq-meta">Dikirim {{ $tgl($j['dikirim_at']) }}{{ $j['diubah_at'] ? ' · diubah ' . $tgl($j['diubah_at']) : '' }}
                        {{ $j['direview_at'] ? ' · direview ' . ($j['reviewer'] ?? '-') . ', ' . $tgl($j['direview_at']) : '' }}</div>
                    <dl class="rj-detail">
                        @foreach ($fields as $f)
                            @if ($f['tipe'] === 'bagian')
                                <h4>{{ $f['label'] }}</h4>
                                @continue
                            @endif
                            @php $v = $j['isi'][$f['id']] ?? null; @endphp
                            <dt>{{ $f['label'] }}</dt>
                            @if ($f['tipe'] === 'file')
                                @if (is_array($v) && ! empty($v['file']))
                                    <dd><i class="ti ti-paperclip"></i>
                                        <a href="{{ route('request.file', [$j['id'], $f['id']]) }}" target="_blank" class="rj-tautan">{{ $v['nama'] ?? 'file' }}</a>
                                        · <a href="{{ route('request.file', [$j['id'], $f['id'], 'unduh' => 1]) }}" class="rj-tautan">Unduh</a></dd>
                                @else
                                    <dd class="kosong">Tidak ada file</dd>
                                @endif
                            @else
                                @php $t = RF::teksJawaban($f, $v); @endphp
                                <dd class="{{ $t === '' ? 'kosong' : '' }}">{{ $t === '' ? 'Tidak dijawab' : $t }}</dd>
                            @endif
                        @endforeach
                    </dl>

                    @if ($adaPj)
                        <div class="rq-meta" style="margin-top:16px">
                            @if ($j['approve_oleh'])Approve: <b>{{ $j['approver'] ?? '-' }}</b>, {{ $tgl($j['approve_at']) }}@endif
                            @if ($j['selesai_oleh']) · Resolved: <b>{{ $j['resolver'] ?? '-' }}</b>, {{ $tgl($j['selesai_at']) }}@endif
                            @if ($j['catatan_admin'])<br>Catatan: {!! nl2br(e($j['catatan_admin'])) !!}@endif
                        </div>
                    @endif

                    @if ($tangani && $j['target'] && $j['status'] !== 'selesai')
                        <div class="rq-field" style="margin-top:20px">
                            <label class="rq-label">Catatan <span class="rq-meta">(wajib bila dibatalkan, terlihat oleh pengisi)</span></label>
                            <textarea class="rq-input" name="catatan" rows="2" placeholder="Contoh: Sudah dikerjakan, data sudah diperbarui"></textarea>
                        </div>
                    @endif
                </div>
                <div class="rq-box-foot">
                    @if ($tangani && $j['target'])
                        @if ($j['status'] !== 'terkirim')
                            <button type="submit" name="aksi" value="buka" class="rq-btn" style="margin-right:auto" title="Kembalikan ke Menunggu approval"><i class="ti ti-arrow-back-up"></i> Buka lagi</button>
                        @endif
                        @if (in_array($j['status'], ['terkirim', 'diproses'], true))
                            <button type="submit" name="aksi" value="batal" class="rq-btn merah"><i class="ti ti-circle-x"></i> Batalkan</button>
                        @endif
                        @if ($j['status'] === 'terkirim')
                            <button type="submit" name="aksi" value="approve" class="rq-btn biru"><i class="ti ti-thumb-up"></i> Approve</button>
                        @elseif ($j['status'] === 'diproses')
                            <button type="submit" name="aksi" value="resolve" class="rq-btn hijau"><i class="ti ti-circle-check"></i> Resolved</button>
                        @endif
                    @else
                        <button type="button" class="rq-btn" onclick="tutupModal(this)">Tutup</button>
                    @endif
                </div>
            </form>
        </div>
    @endforeach

    @if ($tangani)
        {{-- form proses banyak jawaban (diisi lewat JavaScript dari centang di semua halaman tabel) --}}
        <form id="formProses" method="post" action="{{ route('request.tangani.proses') }}" style="display:none">
            @csrf
            <input type="hidden" name="request_id" value="{{ (int) $req['id'] }}">
            <input type="hidden" name="dari" value="{{ $mode }}">
            <input type="hidden" name="aksi">
            <input type="hidden" name="catatan">
        </form>
    @endif

    <script>
        function pilihTab(nama) {
            document.querySelectorAll('.rq-tab').forEach(t => t.classList.toggle('active', t.dataset.tab === nama));
            document.querySelectorAll('.rq-panel').forEach(p => p.classList.toggle('active', p.id === 'panel-' + nama));
        }
        document.querySelectorAll('.rq-tab').forEach(t => t.addEventListener('click', () => pilihTab(t.dataset.tab)));

        function bukaDetail(id) {
            document.getElementById('detail-' + id).classList.add('show');
            document.body.style.overflow = 'hidden';
        }
        function tutupModal(el) {
            el.closest('.rq-modal').classList.remove('show');
            document.body.style.overflow = '';
        }
        document.querySelectorAll('.rq-modal').forEach(m => m.addEventListener('click', e => { if (e.target === m) tutupModal(m.firstElementChild); }));
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') document.querySelectorAll('.rq-modal.show').forEach(m => tutupModal(m.firstElementChild));
        });
        // batalkan wajib ada catatan
        document.querySelectorAll('.rq-modal form').forEach(f => f.addEventListener('submit', e => {
            if (e.submitter && e.submitter.value === 'batal' && f.catatan && !f.catatan.value.trim()) {
                e.preventDefault();
                f.catatan.focus();
                Swal.fire({ icon: 'info', title: 'Tulis alasan pembatalan', text: 'Agar pengisi mengetahui alasan pembatalan.', confirmButtonColor: '#078148' });
            }
        }));

        let tabel = null;
        const kolomDikirim = {{ ($tangani ? 1 : 0) + 2 + ($adaPj ? 2 : 0) }};
        if (window.jQuery && jQuery.fn.DataTable && document.getElementById('tblJawaban')) {
            tabel = jQuery('#tblJawaban').DataTable({
                order: [[kolomDikirim, 'desc']],
                pageLength: 25,
                scrollX: true,
                dom: 'Bfrtip',
                buttons: [{
                    extend: 'excelHtml5',
                    text: '<i class="ti ti-file-spreadsheet"></i> Export Excel',
                    title: @json('Jawaban Request - ' . $req['judul']),
                    exportOptions: { columns: ':not(.noexport)' }
                }],
                columnDefs: [{ targets: 'noexport', orderable: false }],
                language: {
                    search: 'Cari:', info: 'Menampilkan _START_–_END_ dari _TOTAL_ jawaban', infoEmpty: 'Tidak ada data',
                    zeroRecords: 'Tidak ditemukan', paginate: { previous: '‹', next: '›' }
                }
            });
        }

        @if ($tangani)
        // ===== centang banyak + pilih semua (termasuk baris di halaman tabel lain) =====
        const semuaCentang = () => tabel ? Array.from(tabel.$('input.pilih')) : Array.from(document.querySelectorAll('#tblJawaban input.pilih'));
        function hitungCentang() {
            const semua = semuaCentang();
            const n = semua.filter(c => c.checked).length;
            document.getElementById('jmlCentang').textContent = n;
            const head = document.getElementById('centangSemua');
            head.checked = n > 0 && n === semua.length;
            head.indeterminate = n > 0 && n < semua.length;
        }
        function centangStatus(status) {
            semuaCentang().forEach(c => c.checked = status !== null && c.dataset.status === status);
            hitungCentang();
        }
        document.getElementById('centangSemua').addEventListener('change', e => {
            semuaCentang().forEach(c => c.checked = e.target.checked);
            hitungCentang();
        });
        document.getElementById('tblJawaban').addEventListener('change', e => { if (e.target.classList.contains('pilih')) hitungCentang(); });

        const NAMA_AKSI = { approve: 'Approve', resolve: 'Resolved', batal: 'Batalkan', buka: 'Kembalikan ke Menunggu approval' };
        function prosesTerpilih(aksi) {
            const ids = semuaCentang().filter(c => c.checked).map(c => c.value);
            if (!ids.length) {
                Swal.fire({ icon: 'info', title: 'Belum ada yang dicentang', text: 'Silakan centang jawaban terlebih dahulu, atau gunakan "Pilih semua".', confirmButtonColor: '#078148' });
                return;
            }
            Swal.fire({
                title: NAMA_AKSI[aksi] + ' ' + ids.length + ' jawaban?',
                text: aksi === 'resolve' ? 'Hanya jawaban berstatus Diproses (sudah di-approve) yang diubah.' :
                    aksi === 'approve' ? 'Hanya jawaban berstatus Menunggu approval yang diubah.' : '',
                input: aksi === 'buka' ? undefined : 'textarea',
                inputPlaceholder: aksi === 'batal' ? 'Alasan pembatalan (wajib, terlihat oleh pengisi)' : 'Catatan (opsional, terlihat oleh pengisi)',
                inputValidator: v => aksi === 'batal' && !String(v || '').trim() ? 'Alasan pembatalan wajib diisi' : undefined,
                icon: aksi === 'batal' ? 'warning' : 'question',
                showCancelButton: true,
                confirmButtonColor: aksi === 'batal' ? '#dc2626' : '#078148',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, ' + NAMA_AKSI[aksi],
                cancelButtonText: 'Batal'
            }).then(r => {
                if (!r.isConfirmed) return;
                const f = document.getElementById('formProses');
                f.aksi.value = aksi;
                f.catatan.value = typeof r.value === 'string' ? r.value : '';
                f.querySelectorAll('input[name="jawaban_id[]"]').forEach(i => i.remove());
                ids.forEach(id => {
                    const i = document.createElement('input');
                    i.type = 'hidden'; i.name = 'jawaban_id[]'; i.value = id;
                    f.appendChild(i);
                });
                f.submit();
            });
        }
        hitungCentang();
        @endif
    </script>
@endpush
