@echo off
setlocal
title FootScreen Pro - Server Demo
cd /d "%~dp0"

echo ============================================================
echo   FootScreen Pro - Menyalakan aplikasi untuk demo
echo ============================================================
echo.

rem --- 1. PHP --------------------------------------------------------
set "PHP=php"
where php >nul 2>nul
if errorlevel 1 set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" if /i not "%PHP%"=="php" (
    echo [GAGAL] PHP tidak ditemukan. Pastikan XAMPP terpasang di C:\xampp.
    goto :gagal
)

rem --- 2. MySQL (harus dinyalakan dari XAMPP Control Panel) -----------
"%PHP%" -r "exit(@fsockopen('127.0.0.1', 3306) ? 0 : 1);"
if errorlevel 1 (
    echo [GAGAL] MySQL belum menyala.
    echo.
    echo   1. Buka XAMPP Control Panel.
    echo   2. Klik Start SATU KALI pada baris MySQL, tunggu sampai hijau.
    echo   3. Jalankan file ini lagi.
    goto :gagal
)
echo [OK] MySQL menyala.

rem --- 3. Dependensi & tampilan (hanya jika belum ada) ----------------
if not exist "vendor\autoload.php" (
    echo [..] Memasang dependensi PHP ^(composer install^)...
    call composer install --no-interaction || goto :gagal
)
if not exist "public\build\manifest.json" (
    echo [..] Membangun tampilan ^(npm install + npm run build^)...
    call npm install --no-audit --no-fund || goto :gagal
    call npm run build || goto :gagal
)
echo [OK] Dependensi dan tampilan siap.

rem --- 4. Database sudah berisi tabel? --------------------------------
"%PHP%" artisan migrate:status >nul 2>nul
if errorlevel 1 (
    echo [GAGAL] Tabel database belum dibuat. Jalankan demo-reset.bat terlebih dahulu.
    goto :gagal
)
"%PHP%" artisan migrate --force >nul || goto :gagal
echo [OK] Database siap.

rem --- 5. Server sudah jalan? Cukup buka browser ----------------------
"%PHP%" -r "exit(@fsockopen('127.0.0.1', 8000) ? 0 : 1);"
if not errorlevel 1 (
    echo [OK] Aplikasi sudah berjalan di http://127.0.0.1:8000
    if not defined DEMO_NO_BROWSER start "" "http://127.0.0.1:8000"
    timeout /t 3 >nul
    exit /b 0
)

echo.
echo ============================================================
echo   Aplikasi berjalan di  http://127.0.0.1:8000
echo   Browser akan terbuka otomatis.
echo.
echo   JANGAN tutup jendela ini selama demo.
echo   Untuk mematikan: tutup jendela ini atau tekan Ctrl+C.
echo ============================================================
echo.
if not defined DEMO_NO_BROWSER start "" /b cmd /c "timeout /t 3 >nul && start http://127.0.0.1:8000"
"%PHP%" artisan serve --host=127.0.0.1 --port=8000
exit /b 0

:gagal
echo.
pause
exit /b 1
