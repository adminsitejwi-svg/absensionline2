<?php

namespace App\Http\Controllers\Administrator;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;

/**
 * Log Aktivitas — tampilan & fitur mengikuti halaman Change Log dev.jwi.id
 * (portal-toko3 app/Controllers/Logs.php): data dikirim sekaligus lalu
 * diolah DataTables (cari, urutan, jumlah baris, halaman) di browser.
 */
class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        // Filter opsional dari query string (?aksi=&halaman=&dari=&sampai=&q=)
        $logs = ActivityLog::with('user')
            ->when($request->filled('aksi'), fn ($q) => $q->where('aksi', $request->aksi))
            ->when($request->filled('halaman'), fn ($q) => $q->where('halaman', $request->halaman))
            ->when($request->filled('dari'), fn ($q) => $q->where('created_at', '>=', $request->dari . ' 00:00:00'))
            ->when($request->filled('sampai'), fn ($q) => $q->where('created_at', '<=', $request->sampai . ' 23:59:59'))
            ->when($request->filled('q'), fn ($q) => $q->where(function ($q) use ($request) {
                // whereLike = tidak membedakan huruf besar/kecil di MySQL maupun PostgreSQL (Supabase)
                $q->whereLike('deskripsi', '%' . $request->q . '%')
                    ->orWhereLike('aktivitas', '%' . $request->q . '%')
                    ->orWhereLike('record_id', '%' . $request->q . '%')
                    ->orWhereHas('user', fn ($u) => $u->whereLike('nama', '%' . $request->q . '%'));
            }))
            ->latest('created_at')
            ->latest('id')
            // Batasi 5000 baris terbaru agar halaman tetap ringan.
            ->limit(5000)
            ->get();

        return view('administrator.log.index', compact('logs'));
    }
}
