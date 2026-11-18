@php
    $warna = [
        'hadir' => 'bg-emerald-100 text-emerald-700',
        'terlambat' => 'bg-amber-100 text-amber-700',
        'izin' => 'bg-sky-100 text-sky-700',
        'sakit' => 'bg-violet-100 text-violet-700',
        'belum' => 'bg-slate-100 text-slate-600',
        'alpa' => 'bg-red-100 text-red-700',
        'aktif' => 'bg-emerald-100 text-emerald-700',
        'draft' => 'bg-slate-100 text-slate-600',
        'selesai' => 'bg-sky-100 text-sky-700',
        'batal' => 'bg-red-100 text-red-700',
        'dibuka' => 'bg-emerald-100 text-emerald-700',
        'belum_dibuka' => 'bg-amber-100 text-amber-700',
        'ditutup' => 'bg-slate-200 text-slate-600',
        'tidak_aktif' => 'bg-slate-100 text-slate-500',
    ];
    $label = [
        'belum' => 'Belum Absen',
        'alpa' => 'Tidak Hadir',
        'dibuka' => 'Absensi Dibuka',
        'belum_dibuka' => 'Belum Dibuka',
        'ditutup' => 'Absensi Ditutup',
        'tidak_aktif' => 'Tidak Aktif',
    ];
@endphp
<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $warna[$status] ?? 'bg-slate-100 text-slate-600' }}">
    {{ $label[$status] ?? ucfirst($status) }}
</span>
