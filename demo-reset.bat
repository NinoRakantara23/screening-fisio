@echo off
setlocal
title FootScreen Pro - Reset Data Demo
cd /d "%~dp0"

echo ============================================================
echo   FootScreen Pro - Reset data demo
echo ============================================================
echo.
echo   PERINGATAN: SEMUA data di database akan DIHAPUS, lalu diisi
echo   ulang dengan data demo (10 atlet, 300 hasil tes, assessment).
echo   Data yang Anda input sendiri akan hilang.
echo.

set "PHP=php"
where php >nul 2>nul
if errorlevel 1 set "PHP=C:\xampp\php\php.exe"

"%PHP%" -r "exit(@fsockopen('127.0.0.1', 3306) ? 0 : 1);"
if errorlevel 1 (
    echo [GAGAL] MySQL belum menyala. Start MySQL dari XAMPP Control Panel, lalu coba lagi.
    goto :selesai
)

set /p "JAWAB=Ketik YA lalu Enter untuk melanjutkan: "
if /i not "%JAWAB%"=="YA" (
    echo Dibatalkan. Tidak ada data yang diubah.
    goto :selesai
)

echo.
"%PHP%" artisan migrate:fresh --seed --force
if errorlevel 1 (
    echo.
    echo [GAGAL] Reset gagal. Lihat pesan di atas.
    goto :selesai
)

echo.
echo ============================================================
echo   Selesai. Data demo sudah bersih.
echo   Akun: admin@ / fisio@ / pelatih@ / pemain@footscreen.com
echo   Kata sandi semua akun: password123
echo ============================================================

:selesai
echo.
pause
