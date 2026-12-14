@extends('layouts.app')

{{-- Isi request (akun pengisi) / pratinjau (Administrator yang bukan pengisi),
     mengikuti portal-toko3 app/Views/RequestForm/isi.php.
     Bila tidak dapat mengirim, form tampil hanya-baca dengan jawaban yang tersimpan. --}}

@php
    use App\Support\RequestForm as RF;

    $err = session('errors_field', []);
    $baca = ! $bisaKirim && ! $pratinjau; // pratinjau admin: tampil seperti form kosong, tanpa tombol kirim
    $tgl = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d M Y H:i') : '-';
    $sj = $jawaban['status'] ?? null;
    $no = 0;
@endphp

@section('title', $req['judul'])
@section('subtitle', $pratinjau ? 'Pratinjau form request' : 'Silakan isi form request berikut')
@section('icon', 'ti-forms')
@section('aksi')
    <a href="{{ route('request.index', $pratinjau ? ['tab' => 'kelola'] : []) }}" class="rq-btn"><i class="ti ti-arrow-left"></i> Kembali</a>
@endsection

@push('head-sebelum-tema')
    @include('partials.rfo-assets')
    @include('request._gaya')
    <style>
        .ri-wrap { max-width: 780px; margin: 0 auto; }
        .ri-wrap > .card, .ri-wrap form > .card { margin-bottom: 16px; }
        .ri-head { border-top: 8px solid #078148; }
        .ri-head h1 { font-size: 26px; font-weight: 800; line-height: 1.25; }
        .ri-q { border-left: 4px solid transparent; }
        .ri-q.salah { border-left-color: #ef4444; }
        .ri-q h3 { font-size: 15px; font-weight: 600; margin-bottom: 4px; }
        .ri-q .wajib { color: #ef4444; }
        .ri-q .ket { font-size: 13px; color: #64748b; margin-bottom: 10px; white-space: pre-line; }
        html.dark .ri-q .ket { color: #94a3b8; }
        .ri-q .pesan { color: #ef4444; font-size: 13px; margin-top: 8px; display: flex; gap: 4px; align-items: center; }
        .ri-bagian { background: #078148; color: #fff !important; border-radius: 10px 10px 0 0; padding: 12px 20px; margin-bottom: 0; }
        .ri-bagian h2 { color: #fff !important; }
        .ri-pilih { display: flex; align-items: center; gap: 10px; padding: 7px 0; font-size: 14px; cursor: pointer; }
        .ri-pilih input { width: 18px; height: 18px; accent-color: #078148; flex: none; }
        .ri-skala { display: flex; align-items: flex-end; gap: 4px; flex-wrap: wrap; }
        .ri-skala label { display: flex; flex-direction: column; align-items: center; gap: 6px; min-width: 38px; font-size: 13px; cursor: pointer; }
        .ri-skala input { width: 18px; height: 18px; accent-color: #078148; }
        .ri-skala .ujung { font-size: 12px; color: #64748b; padding: 0 8px 2px; max-width: 120px; }
        .ri-file { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border: 1px solid #e5e7eb; border-radius: 10px; font-size: 13px; margin-bottom: 8px; flex-wrap: wrap; }
        html.dark .ri-file { border-color: rgba(255, 255, 255, .1); }
        .ri-file a { color: #078148; font-weight: 600; word-break: break-all; }
        html.dark .ri-file a { color: #6ee7b7; }
        .ri-baca { font-size: 14px; padding: 8px 12px; background: #f8fafc; border-radius: 8px; white-space: pre-wrap; word-break: break-word; min-height: 38px; }
        html.dark .ri-baca { background: rgba(255, 255, 255, .04); }
        .ri-baca.kosong { color: #94a3b8; font-style: italic; }
    </style>
@endpush

@section('content')
    <div class="rfo-page">
        <div class="ri-wrap">
            @if ($pratinjau)
                <div class="mb-4"><span class="rq-badge kuning"><i class="ti ti-eye"></i> Mode pratinjau Administrator</span></div>
            @endif

            @if ($sj === 'revisi')
                <div class="rq-alert warn"><i class="ti ti-arrow-back-up"></i>
                    <div><b>Administrator meminta revisi.</b>@if ($jawaban['catatan_admin'])<br>{!! nl2br(e($jawaban['catatan_admin'])) !!}@endif</div>
                </div>
            @elseif ($sj === 'disetujui')
                <div class="rq-alert ok"><i class="ti ti-circle-check"></i>
                    <div><b>Jawaban Anda sudah disetujui.</b>@if ($jawaban['catatan_admin'])<br>{!! nl2br(e($jawaban['catatan_admin'])) !!}@endif</div>
                </div>
            @elseif (in_array($sj, ['diproses', 'selesai', 'dibatalkan'], true))
                <div class="rq-alert {{ ['diproses' => 'warn', 'selesai' => 'ok', 'dibatalkan' => 'err'][$sj] }}"><i class="ti {{ ['diproses' => 'ti-progress', 'selesai' => 'ti-circle-check', 'dibatalkan' => 'ti-circle-x'][$sj] }}"></i>
                    <div><b>{{ ['diproses' => 'Permintaan Anda sudah di-approve dan sedang dikerjakan.', 'selesai' => 'Permintaan Anda sudah Resolved.', 'dibatalkan' => 'Permintaan Anda dibatalkan.'][$sj] }}</b>@if ($jawaban['catatan_admin'])<br>{!! nl2br(e($jawaban['catatan_admin'])) !!}@endif</div>
                </div>
            @elseif ($baca && ! $pratinjau)
                <div class="rq-alert info"><i class="ti ti-info-circle"></i> {{ $alasan }}</div>
            @elseif ($sj === 'terkirim')
                <div class="rq-alert info"><i class="ti ti-info-circle"></i> Jawaban sudah dikirim {{ $tgl($jawaban['diubah_at'] ?: $jawaban['dikirim_at']) }}. Anda masih dapat mengubahnya.</div>
            @endif

            <div class="card ri-head">
                <div class="card-body">
                    <h1>{{ $req['judul'] }}</h1>
                    @if ($req['deskripsi'])
                        <p class="mt-3 text-sm" style="white-space:pre-line">{{ $req['deskripsi'] }}</p>
                    @endif
                    <div class="flex flex-wrap gap-2 mt-4">
                        <span class="rq-badge"><i class="ti ti-layout-sidebar"></i> {{ RF::labelHalaman($req['halaman']) }}</span>
                        <span class="rq-badge"><i class="ti ti-clock"></i> {{ $req['batas_waktu'] ? 'Batas ' . $tgl($req['batas_waktu']) : 'Tanpa batas waktu' }}</span>
                        @if ($linkHalaman)
                            <a class="rq-badge biru" href="{{ $linkHalaman }}" target="_blank"><i class="ti ti-external-link"></i> Buka halaman</a>
                        @endif
                    </div>
                    @unless ($baca)
                        <p class="rq-meta mt-3"><span class="text-red-500">*</span> Menunjukkan pertanyaan yang wajib diisi</p>
                    @endunless
                </div>
            </div>

            <form method="post" action="{{ route('request.kirim', $req['id']) }}" enctype="multipart/form-data" id="formIsi" novalidate>
                @csrf

                @foreach ($fields as $f)
                    @php
                        $fid = $f['id'];
                        $tipe = $f['tipe'];
                        $v = $nilai[$fid] ?? null;
                        $nm = 'f[' . $fid . ']';
                        $wj = ! empty($f['wajib']);
                    @endphp

                    @if ($tipe === 'bagian')
                        <div class="card" style="overflow:hidden">
                            <div class="ri-bagian"><h2 class="font-bold text-lg">{{ $f['label'] }}</h2></div>
                            @if (($f['keterangan'] ?? '') !== '')<div class="card-body" style="padding:14px 20px;white-space:pre-line;font-size:14px">{{ $f['keterangan'] }}</div>@endif
                        </div>
                        @continue
                    @endif
                    @php $no++; @endphp
                    <div class="card ri-q {{ isset($err[$fid]) ? 'salah' : '' }}" id="q-{{ $fid }}">
                        <div class="card-body">
                            <h3>{{ $f['label'] }} @if ($wj)<span class="wajib">*</span>@endif</h3>
                            @if (($f['keterangan'] ?? '') !== '')<div class="ket">{{ $f['keterangan'] }}</div>@endif

                            @if ($baca && $tipe !== 'file')
                                @php $teks = RF::teksJawaban($f, $v); @endphp
                                <div class="ri-baca {{ $teks === '' ? 'kosong' : '' }}">{{ $teks === '' ? 'Tidak dijawab' : $teks }}</div>
                            @elseif ($tipe === 'teks')
                                <input type="text" class="rq-input" name="{{ $nm }}" value="{{ (string) $v }}" maxlength="1000" @required($wj) placeholder="Jawaban Anda">
                            @elseif ($tipe === 'paragraf')
                                <textarea class="rq-input" name="{{ $nm }}" rows="4" maxlength="10000" @required($wj) placeholder="Jawaban Anda">{{ (string) $v }}</textarea>
                            @elseif ($tipe === 'angka')
                                <input type="number" step="any" class="rq-input" style="max-width:260px" name="{{ $nm }}" value="{{ (string) $v }}" @required($wj)>
                            @elseif ($tipe === 'email')
                                <input type="email" class="rq-input" style="max-width:360px" name="{{ $nm }}" value="{{ (string) $v }}" @required($wj) placeholder="nama@email.com">
                            @elseif ($tipe === 'tanggal')
                                <input type="date" class="rq-input" style="max-width:220px" name="{{ $nm }}" value="{{ (string) $v }}" @required($wj)>
                            @elseif ($tipe === 'waktu')
                                <input type="time" class="rq-input" style="max-width:160px" name="{{ $nm }}" value="{{ (string) $v }}" @required($wj)>
                            @elseif ($tipe === 'pilihan')
                                @foreach ($f['opsi'] ?? [] as $o)
                                    <label class="ri-pilih"><input type="radio" name="{{ $nm }}" value="{{ $o }}" @checked((string) $v === $o) @required($wj)> {{ $o }}</label>
                                @endforeach
                                @unless ($wj)<button type="button" class="rq-btn kecil mt-1" onclick="this.closest('.card-body').querySelectorAll('input[type=radio]').forEach(r=>r.checked=false)">Kosongkan pilihan</button>@endunless
                            @elseif ($tipe === 'centang')
                                @php $vv = is_array($v) ? array_map('strval', $v) : []; @endphp
                                <div data-wajib-centang="{{ $wj ? 1 : 0 }}">
                                    @foreach ($f['opsi'] ?? [] as $o)
                                        <label class="ri-pilih"><input type="checkbox" name="{{ $nm }}[]" value="{{ $o }}" @checked(in_array($o, $vv, true))> {{ $o }}</label>
                                    @endforeach
                                </div>
                            @elseif ($tipe === 'dropdown')
                                <select class="rq-input" style="max-width:360px" name="{{ $nm }}" @required($wj)>
                                    <option value="">— Pilih —</option>
                                    @foreach ($f['opsi'] ?? [] as $o)
                                        <option value="{{ $o }}" @selected((string) $v === $o)>{{ $o }}</option>
                                    @endforeach
                                </select>
                            @elseif ($tipe === 'skala')
                                <div class="ri-skala">
                                    @if (! empty($f['label_min']))<span class="ujung">{{ $f['label_min'] }}</span>@endif
                                    @for ($n = (int) ($f['min'] ?? 1); $n <= (int) ($f['max'] ?? 5); $n++)
                                        <label>{{ $n }}<input type="radio" name="{{ $nm }}" value="{{ $n }}" @checked((string) $v === (string) $n) @required($wj)></label>
                                    @endfor
                                    @if (! empty($f['label_max']))<span class="ujung">{{ $f['label_max'] }}</span>@endif
                                </div>
                            @endif

                            @if ($tipe === 'file')
                                @php $ada = is_array($v) && ! empty($v['file']); @endphp
                                @if ($ada && $jawaban)
                                    <div class="ri-file">
                                        <i class="ti ti-paperclip"></i>
                                        <a href="{{ route('request.file', [$jawaban['id'], $fid]) }}" target="_blank">{{ $v['nama'] ?? 'file' }}</a>
                                        <span class="rq-meta">{{ isset($v['ukuran']) ? number_format($v['ukuran'] / 1024, 0, ',', '.') . ' KB' : '' }}</span>
                                        @if (! $baca && ! $wj)
                                            <label class="ri-pilih" style="margin-left:auto;padding:0;font-size:12px"><input type="checkbox" name="hapus_file[]" value="{{ $fid }}"> Hapus file</label>
                                        @endif
                                    </div>
                                @elseif ($baca)
                                    <div class="ri-baca kosong">Tidak ada file</div>
                                @endif
                                @unless ($baca)
                                    <input type="file" class="rq-input" name="file_{{ $fid }}" data-wajib-file="{{ $wj && ! $ada ? 1 : 0 }}"
                                        accept="{{ '.' . implode(',.', RF::EKSTENSI) }}">
                                    <div class="rq-meta mt-1">{{ $ada ? 'Pilih file baru untuk mengganti. ' : '' }}Maks. {{ RF::MAKS_KB / 1024 }} MB · {{ implode(', ', RF::EKSTENSI) }}</div>
                                @endunless
                            @endif

                            @if (isset($err[$fid]))
                                <div class="pesan"><i class="ti ti-alert-circle"></i> {{ $err[$fid] }}</div>
                            @endif
                        </div>
                    </div>
                @endforeach

                @if ($pratinjau)
                    <div class="rq-alert warn" style="margin-bottom:2rem"><i class="ti ti-eye"></i> Ini pratinjau. Akun Anda bukan pengisi request ini, sehingga jawaban tidak dapat dikirim.</div>
                @elseif (! $baca)
                    <div class="flex justify-between items-center gap-3 flex-wrap" style="margin-bottom:2rem">
                        <span class="rq-meta">Dikirim sebagai <b>{{ auth()->user()->nama }}</b></span>
                        <button type="submit" class="rq-btn biru" style="padding:10px 22px;font-size:14px" id="btnKirim"><i class="ti ti-send"></i> {{ $jawaban ? 'Kirim Ulang Jawaban' : 'Kirim Jawaban' }}</button>
                    </div>
                @endif
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    @if ($bisaKirim)
        <script>
            // cek wajib di browser (server tetap memeriksa ulang)
            document.getElementById('formIsi').addEventListener('submit', function(e) {
                let pertama = null;
                const tandai = (card, pesan) => {
                    card.classList.add('salah');
                    let p = card.querySelector('.pesan');
                    if (!p) {
                        p = document.createElement('div');
                        p.className = 'pesan';
                        card.querySelector('.card-body').appendChild(p);
                    }
                    p.innerHTML = '<i class="ti ti-alert-circle"></i> ' + pesan;
                    if (!pertama) pertama = card;
                };
                this.querySelectorAll('.ri-q').forEach(c => {
                    c.classList.remove('salah');
                    const p = c.querySelector('.pesan');
                    if (p) p.remove();
                });
                this.querySelectorAll('.ri-q').forEach(card => {
                    const el = card.querySelector('[required]');
                    if (el) {
                        if (el.type === 'radio') {
                            if (!card.querySelector('input[type=radio]:checked')) tandai(card, 'Pertanyaan ini wajib diisi.');
                        } else if (!el.value.trim()) {
                            tandai(card, 'Pertanyaan ini wajib diisi.');
                        } else if (!el.checkValidity()) {
                            tandai(card, el.validationMessage || 'Isian tidak valid.');
                        }
                    } else {
                        const lain = card.querySelector('input[type=email],input[type=number]');
                        if (lain && lain.value && !lain.checkValidity()) tandai(card, lain.validationMessage || 'Isian tidak valid.');
                    }
                    const ce = card.querySelector('[data-wajib-centang="1"]');
                    if (ce && !ce.querySelector('input:checked')) tandai(card, 'Pilih minimal satu.');
                    const fl = card.querySelector('input[type=file]');
                    if (fl) {
                        if (fl.dataset.wajibFile === '1' && !fl.files.length) tandai(card, 'Wajib upload file.');
                        else if (fl.files.length && fl.files[0].size > {{ RF::MAKS_KB * 1024 }}) tandai(card, 'Ukuran file maksimal {{ RF::MAKS_KB / 1024 }} MB.');
                    }
                });
                if (pertama) {
                    e.preventDefault();
                    pertama.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
                const b = document.getElementById('btnKirim');
                b.disabled = true;
                b.innerHTML = '<i class="ti ti-loader-2"></i> Mengirim...';
            });
        </script>
    @endif
    @if ($err)
        <script>
            window.addEventListener('load', () => {
                const c = document.querySelector('.ri-q.salah');
                if (c) setTimeout(() => c.scrollIntoView({ block: 'center' }), 50);
            });
        </script>
    @endif
@endpush
