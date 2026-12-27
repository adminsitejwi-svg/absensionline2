<?php

namespace App\Models\Concerns;

/**
 * Tampilan status kehadiran untuk absensi & absensi diwakilkan.
 *
 * Di database, hadir setelah batas terlambat tetap disimpan sebagai status_kehadiran "terlambat".
 * Di halaman, statusnya "Hadir" dan ketepatan waktunya (On Time / Terlambat) tampil di Keterangan.
 */
trait TampilanKehadiran
{
    /** status untuk badge & ikon: hadir | izin | sakit */
    public function statusTampil(): string
    {
        return $this->status_kehadiran === 'terlambat' ? 'hadir' : (string) $this->status_kehadiran;
    }

    public function labelStatus(): string
    {
        return ucfirst($this->statusTampil());
    }

    /** "On Time" / "Terlambat" untuk yang hadir, null untuk izin & sakit */
    public function ketepatan(): ?string
    {
        return match ($this->status_kehadiran) {
            'hadir' => 'On Time',
            'terlambat' => 'Terlambat',
            default => null,
        };
    }

    /** untuk pesan & log: "Hadir (On Time)", "Hadir (Terlambat)", "Izin", "Sakit" */
    public function labelLengkap(): string
    {
        return $this->labelStatus() . ($this->ketepatan() ? " ({$this->ketepatan()})" : '');
    }

    /** "Diwakilkan oleh ..." untuk absensi yang dicatat akun lain */
    protected function infoWakil(): ?string
    {
        return null;
    }

    /** ketepatan waktu, diikuti yang mewakili & catatan bila ada: "Terlambat — ban bocor" */
    public function keteranganTampil(): string
    {
        return implode(' — ', array_filter([$this->ketepatan(), $this->infoWakil(), trim((string) $this->keterangan)], 'strlen')) ?: '-';
    }
}
