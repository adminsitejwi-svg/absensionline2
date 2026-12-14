{{-- Daftar centang halaman per grup (dipakai modal Role & modal Akun), sama dengan HakAkses/_halaman dev.jwi.id --}}
<div class="ha-halaman">
    @foreach ($grup as $namaGrup => $isi)
        <div class="ha-grup">
            <div class="ha-grup-head">
                <label class="ha-cek" style="padding:0">
                    <input type="checkbox" class="ha-semua">
                    <span>{{ $namaGrup }}</span>
                </label>
                <span class="ha-meta ha-hitung">0/{{ count($isi) }}</span>
            </div>
            <div class="ha-grup-list">
                @foreach ($isi as $kunci => $label)
                    <label class="ha-cek">
                        <input type="checkbox" name="halaman[]" value="{{ $kunci }}">
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    @endforeach

    <div class="ha-meta" style="padding:2px 4px">
        <i class="ti ti-lock"></i> Menu <b>Hak Akses</b>, tambah akun, dan hapus akun selalu khusus Administrator.
    </div>
    <div class="ha-meta" style="padding:2px 4px">
        <i class="ti ti-login"></i> Akun yang mendapat halaman <b>Jadwal Pengajian</b>, <b>Rekap Absensi</b>, <b>Data Jamaah</b>, atau <b>Log Aktivitas</b> masuk melalui tampilan Administrator, selain itu melalui tampilan Jamaah.
    </div>
</div>
