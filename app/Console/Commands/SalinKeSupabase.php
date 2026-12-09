<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyalin seluruh data dari database MySQL lokal ke database Supabase (PostgreSQL).
 *
 * Urutan pakai:
 *   1. Isi SUPABASE_DB_URL di .env
 *   2. php artisan migrate --database=supabase --force   (membuat tabel di Supabase)
 *   3. php artisan supabase:salin                        (menyalin data)
 *
 * Data MySQL tidak diubah sama sekali; hanya dibaca.
 */
class SalinKeSupabase extends Command
{
    protected $signature = 'supabase:salin
        {--dari=mysql : Koneksi sumber}
        {--ke=supabase : Koneksi tujuan (PostgreSQL)}
        {--kosongkan : Kosongkan dulu tabel tujuan yang sudah berisi data}';

    protected $description = 'Salin data dari MySQL lokal ke database Supabase (PostgreSQL)';

    /** Tabel bawaan Laravel yang isinya sementara, tidak perlu disalin */
    private const LEWATI = ['migrations', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sessions'];

    public function handle(): int
    {
        $dari = DB::connection($this->option('dari'));
        $ke = DB::connection($this->option('ke'));

        if ($ke->getDriverName() !== 'pgsql') {
            $this->error('Koneksi tujuan harus PostgreSQL (Supabase).');

            return self::FAILURE;
        }

        // hanya database aplikasi ini (MySQL) dan schema public (Supabase), bukan semua database di server
        $tabelTujuan = collect(Schema::connection($this->option('ke'))->getTableListing('public', schemaQualified: false));
        $tabel = collect(Schema::connection($this->option('dari'))->getTableListing($dari->getDatabaseName(), schemaQualified: false))
            ->reject(fn ($t) => in_array($t, self::LEWATI, true))
            ->values();

        $belumAda = $tabel->diff($tabelTujuan);
        if ($belumAda->isNotEmpty()) {
            $this->error('Tabel belum ada di Supabase: ' . $belumAda->implode(', '));
            $this->line('Jalankan dulu: php artisan migrate --database=' . $this->option('ke') . ' --force');

            return self::FAILURE;
        }

        $urutan = $this->urutkanMenurutForeignKey($tabel->all());

        $berisi = collect($urutan)->filter(fn ($t) => $ke->table($t)->exists());
        if ($berisi->isNotEmpty()) {
            if (! $this->option('kosongkan')) {
                $this->error('Tabel tujuan sudah berisi data: ' . $berisi->implode(', '));
                $this->line('Tambahkan --kosongkan untuk mengosongkan tabel Supabase tersebut lalu menyalin ulang.');

                return self::FAILURE;
            }
            $ke->statement('TRUNCATE ' . collect($urutan)->map(fn ($t) => '"' . $t . '"')->implode(', ') . ' RESTART IDENTITY CASCADE');
        }

        $ke->transaction(function () use ($dari, $ke, $urutan): void {
            foreach ($urutan as $t) {
                $kolomSumber = collect(Schema::connection($this->option('dari'))->getColumns($t))->pluck('name');
                $kolomTujuan = collect(Schema::connection($this->option('ke'))->getColumns($t))->keyBy('name');
                $kolom = $kolomSumber->filter(fn ($k) => $kolomTujuan->has($k))->values()->all();
                $boolean = collect($kolom)->filter(fn ($k) => $kolomTujuan[$k]['type_name'] === 'bool')->all();

                $jumlah = 0;
                $query = $dari->table($t)->select($kolom);
                $query = in_array('id', $kolom, true) ? $query->orderBy('id') : $query->orderBy($kolom[0]);

                $query->chunk(500, function ($baris) use ($ke, $t, $boolean, &$jumlah): void {
                    $data = $baris->map(function ($r) use ($boolean) {
                        $r = (array) $r;
                        foreach ($boolean as $k) {
                            $r[$k] = $r[$k] === null ? null : (bool) $r[$k];
                        }

                        return $r;
                    })->all();
                    $ke->table($t)->insert($data);
                    $jumlah += count($data);
                });

                // nomor id berikutnya di PostgreSQL melanjutkan id terbesar
                if (in_array('id', $kolom, true)) {
                    $ke->statement(
                        "SELECT setval(pg_get_serial_sequence('\"$t\"', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM \"$t\""
                    );
                }

                $this->line(sprintf('  %-28s %6d baris', $t, $jumlah));
            }
        });

        $this->info('Selesai. Data MySQL sudah tersalin ke Supabase.');

        return self::SUCCESS;
    }

    /** Tabel induk disalin lebih dulu daripada tabel yang merujuknya. */
    private function urutkanMenurutForeignKey(array $tabel): array
    {
        $induk = [];
        foreach ($tabel as $t) {
            $induk[$t] = collect(Schema::connection($this->option('dari'))->getForeignKeys($t))
                ->pluck('foreign_table')
                ->filter(fn ($f) => $f !== $t && in_array($f, $tabel, true))
                ->unique()->values()->all();
        }

        $hasil = [];
        $kunjungi = function (string $t, array $jejak = []) use (&$kunjungi, &$hasil, $induk): void {
            if (in_array($t, $hasil, true) || in_array($t, $jejak, true)) {
                return;
            }
            foreach ($induk[$t] as $i) {
                $kunjungi($i, [...$jejak, $t]);
            }
            $hasil[] = $t;
        };
        foreach ($tabel as $t) {
            $kunjungi($t);
        }

        return $hasil;
    }
}
