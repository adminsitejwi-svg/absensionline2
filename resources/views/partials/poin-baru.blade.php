{{-- Pemberitahuan poin baru di semua halaman, tampil sampai ditutup atau halaman Peningkatan Poin dibuka --}}
@php
    $poinRute = $user->isAdministrator() ? 'administrator.poin-saya.' : 'user.poin.';
    $poinBaru = \App\Support\HakAkses::boleh($user, $poinRute . 'index') ? \App\Support\Poin::baru($user) : null;
@endphp
@if ($poinBaru)
    <div role="status" style="display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-bottom:20px;padding:14px 18px;border-radius:14px;background:#078148;color:#fff">
        <i class="ti ti-trending-up" style="font-size:26px;color:#fff"></i>
        <div style="flex:1 1 240px;min-width:0">
            <b style="display:block;color:#fff">Anda mendapat {{ $poinBaru['poin'] }} poin. Total poin Anda: {{ $poinBaru['total'] }}</b>
            <span style="font-size:13px;color:#fff">{{ implode(', ', $poinBaru['rincian']) }}</span>
        </div>
        <a href="{{ route($poinRute . 'index') }}" style="padding:8px 14px;border-radius:10px;background:#fff;color:#065f46;font-size:13px;font-weight:700">Lihat Poin</a>
        <form method="POST" action="{{ route($poinRute . 'dilihat') }}">
            @csrf
            <button type="submit" aria-label="Tutup pemberitahuan" title="Tutup" style="width:36px;height:36px;cursor:pointer"><i class="ti ti-x" style="color:#fff;font-size:20px"></i></button>
        </form>
    </div>
@endif
