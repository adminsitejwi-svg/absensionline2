@echo off
REM ============================================================
REM  Bagikan Absensi Pengajian lewat INTERNET dengan ngrok (link https).
REM  Klik dua kali file ini. Link untuk pengguna ada di baris
REM  "Forwarding" (https://....ngrok-free.app atau .dev).
REM  Syarat: XAMPP Apache & MySQL menyala dan laptop ini tetap hidup.
REM  Tutup jendela ini untuk berhenti berbagi.
REM
REM  Server yang dipakai:
REM   - Apache XAMPP port 8002 (cepat, banyak user sekaligus) -> diatur di
REM     C:\xampp\apache\conf\extra\absensi-pengajian.conf
REM   - bila Apache port 8002 belum aktif: server bawaan PHP port 8001
REM     (Windows hanya 1 proses, lebih lambat bila banyak user bersamaan)
REM
REM  Catatan: akun ngrok gratis hanya bisa 1 tunnel sekaligus.
REM  Matikan dulu bagikan-internet.bat proyek lain (mis. portal-toko3).
REM ============================================================
cd /d "%~dp0"
title Berbagi lewat internet (ngrok) - Absensi Pengajian

REM Cari ngrok di PATH, kalau tidak ada pakai bawaan Laragon
set NGROK=ngrok
where ngrok >nul 2>nul
if errorlevel 1 set NGROK="C:\laragon\bin\ngrok\ngrok.exe"
if not exist "C:\laragon\bin\ngrok\ngrok.exe" (
    where ngrok >nul 2>nul
    if errorlevel 1 (
        echo ngrok belum terpasang. Unduh dari https://ngrok.com/download
        pause
        exit /b 1
    )
)

set PORT=
curl -s -f -o nul -m 5 http://127.0.0.1:8002/login
if not errorlevel 1 (
    set PORT=8002
    echo Memakai Apache XAMPP port 8002.
    goto mulai
)

echo Apache port 8002 belum aktif. Untuk banyak user, restart Apache di XAMPP Control Panel (Stop lalu Start).
curl -s -f -o nul -m 3 http://127.0.0.1:8001/login
if errorlevel 1 (
    start "Server - Absensi Pengajian" cmd /k "C:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8001"
    timeout /t 3 /nobreak >nul
) else (
    echo Server bawaan PHP sudah berjalan di port 8001.
)
set PORT=8001

:mulai
echo Link untuk pengguna ada di baris "Forwarding" di bawah ini.
echo.
%NGROK% http %PORT%
pause
