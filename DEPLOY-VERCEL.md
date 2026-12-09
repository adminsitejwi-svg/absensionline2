# Deploy ke Vercel + Supabase

Aplikasi berjalan di Vercel memakai runtime komunitas `vercel-php@0.9.0` (PHP 8.5, sama dengan XAMPP lokal),
dan databasenya PostgreSQL di Supabase. File yang terkait:

| File | Isi |
|---|---|
| `api/index.php` | Pintu masuk Laravel di Vercel; folder storage dipindah ke `/tmp/storage` |
| `vercel.json` | Runtime PHP, region Mumbai (`bom1`, sama dengan Supabase), file statis dari `public/`, env bawaan (sesi cookie, cache database, log stderr) |
| `.vercelignore` | File yang tidak ikut diunggah (vendor, node_modules, video adzan 56 MB, .env) |
| `composer.json` script `vercel` | Build CSS/JS (Vite) saat Vercel memasang composer |
| `config/database.php` koneksi `supabase` | Supabase dari komputer lokal (migrasi + salin data) |
| `app/Console/Commands/SalinKeSupabase.php` | `php artisan supabase:salin`: salin data MySQL ke Supabase |

## 1. Siapkan Supabase

1. Buat project di https://supabase.com. Region project ini: **South Asia (Mumbai)**, `ap-south-1` dan simpan password database.
2. Buka **Connect** dan salin connection string **Session pooler** (port 5432).
   Jangan pakai "Direct connection": alamat itu hanya IPv6, sedangkan Vercel memakai IPv4.
3. Di `.env` lokal, tambahkan:
   ```
   SUPABASE_DB_URL="postgresql://postgres.<ref>:<password>@aws-0-ap-south-1.pooler.supabase.com:5432/postgres"
   ```

## 2. Buat tabel dan salin data

```
php artisan migrate --database=supabase --force
php artisan supabase:salin
```

Data MySQL hanya dibaca, tidak diubah. Untuk menyalin ulang, tambahkan `--kosongkan`; tabel di Supabase dikosongkan dulu.

## 3. Deploy di Vercel

1. Di https://vercel.com, pilih **Add New > Project** dan impor repo GitHub `absensionline2`.
   Framework Preset: **Other**. Pengaturan build lainnya sudah ada di `vercel.json`.
2. Isi **Environment Variables**:

   | Nama | Nilai |
   |---|---|
   | `APP_NAME` | `Absensi Pengajian` |
   | `APP_ENV` | `production` |
   | `APP_KEY` | sama dengan `APP_KEY` di `.env` lokal |
   | `APP_DEBUG` | `false` |
   | `APP_URL` | `https://<nama-project>.vercel.app` |
   | `APP_TIMEZONE` | `Asia/Jakarta` |
   | `APP_LOCALE` | `id` |
   | `DB_CONNECTION` | `pgsql` |
   | `DB_URL` | connection string Session pooler yang sama |
   | `DB_SSLMODE` | `require` |
   | `SESSION_ENCRYPT` | `true` |
   | `SESSION_LIFETIME` | `120` |
   | `LOG_LEVEL` | `warning` |
   | `ADZAN_VIDEO_URL` | opsional: link mp4 adzan. Kosong = video YouTube |

3. Klik **Deploy**. Setelah itu setiap `git push` ke branch utama akan deploy ulang otomatis.

## Catatan

- Kamera Face ID butuh HTTPS. Alamat `*.vercel.app` sudah HTTPS.
- Folder `storage` di Vercel hanya ada sementara di `/tmp`. Karena itu sesi disimpan di cookie,
  cache di tabel `cache` Supabase, dan log tampil di menu **Logs** Vercel.
- Video `public/Video/Adzan.mp4` (56 MB) tidak diunggah, karena kuota transfer Vercel Hobby (100 GB/bulan)
  cepat habis bila video ini diputar 5 kali sehari oleh banyak jamaah. Tanpa `ADZAN_VIDEO_URL`, video YouTube yang dipakai.
- Runtime `vercel-php` adalah proyek komunitas dan repo-nya sudah diarsipkan (Oktober 2026).
  Runtime ini masih bisa dipakai, tetapi tidak akan mendapat perbaikan lagi.
