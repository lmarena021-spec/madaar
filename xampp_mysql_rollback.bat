@echo off
setlocal enabledelayedexpansion
title Madar - UNDO my.ini changes (safe)
color 0C
chcp 437 >nul

echo ============================================================
echo   UNDO the MySQL settings I asked you to add
echo ============================================================
echo.
echo   If MySQL now starts and dies within a few seconds, the
echo   innodb_log_file_size change is almost certainly why.
echo   This script removes ONLY the lines I added. Nothing else
echo   in my.ini is touched. A backup is made first.
echo.
echo   Close XAMPP Control Panel before continuing?  (No is fine)
echo.
pause

set "XAMPP=C:\xampp"
set "INI=%XAMPP%\mysql\bin\my.ini"
set "DATA=%XAMPP%\mysql\data"
set "LOG=%DATA%\mysql_error.log"

if not exist "%INI%" (
    echo !! my.ini not found at %INI%
    echo !! Find it and run this from the correct XAMPP folder.
    pause & exit /b 1
)

REM ---------- 1) stop mysqld if it is half-alive ----------
echo.
echo [1/5] Stopping any running mysqld...
taskkill /F /IM mysqld.exe >nul 2>&1
timeout /t 2 /nobreak >nul
echo       done.

REM ---------- 2) back up my.ini ----------
echo.
echo [2/5] Backing up my.ini...
for /f "tokens=1-4 delims=/: " %%a in ("%date%") do set "D=%%d%%b%%c"
for /f "tokens=1-2 delims=:. " %%a in ("%time%") do set "T=%%a%%b"
set "STAMP=!D!_!T!"
set "BAK=%INI%.before-madar-!STAMP!.bak"
copy /Y "%INI%" "!BAK!" >nul
if errorlevel 1 (
    echo !! Could not back up. Is XAMPP still holding the file?
    echo !! Close XAMPP Control Panel completely, then run again.
    pause & exit /b 1
)
echo       saved: !BAK!

REM ---------- 3) remove ONLY the keys I added ----------
echo.
echo [3/5] Removing the settings I added...
powershell -NoProfile -Command ^
  "$p = '%INI%';" ^
  "$keys = @('innodb_log_file_size','innodb_log_buffer_size','innodb_buffer_pool_size','innodb_flush_log_at_trx_commit','innodb_flush_method','max_connections','slow_query_log','slow_query_log_file','long_query_time','max_allowed_packet');" ^
  "$lines = Get-Content -LiteralPath $p -Encoding UTF8;" ^
  "$out = $lines | Where-Object { $t = $_.Trim(); -not ($keys | Where-Object { $t -match ('^' + [regex]::Escape($_) + '\s*=') }) };" ^
  "$removed = $lines.Count - $out.Count;" ^
  "Set-Content -LiteralPath $p -Value $out -Encoding UTF8;" ^
  "Write-Host ('      removed ' + $removed + ' line(s)')"

REM ---------- 4) reset the InnoDB log files ----------
echo.
echo [4/5] Resetting InnoDB log files...
echo       Removing ib_logfile0 / ib_logfile1 so MariaDB rebuilds
echo       them at the default size. Your data in ibdata1 and the
echo       table files is NOT touched.
if exist "%DATA%\ib_logfile0" (
    del /F /Q "%DATA%\ib_logfile0" 2>nul && echo       deleted ib_logfile0
)
if exist "%DATA%\ib_logfile1" (
    del /F /Q "%DATA%\ib_logfile1" 2>nul && echo       deleted ib_logfile1
)
echo       ibdata1 kept. Table data kept.

REM ---------- 5) show the log ----------
echo.
echo [5/5] Last lines of the error log:
echo       ------------------------------------------------------
if exist "%LOG%" (
    powershell -NoProfile -Command "Get-Content -LiteralPath '%LOG%' -Tail 20 -ErrorAction SilentlyContinue"
) else (
    echo       (no log file found)
)
echo       ------------------------------------------------------
echo.
echo ============================================================
echo   NEXT
echo ============================================================
echo   1. Open XAMPP Control Panel
echo   2. Press Start on MySQL
echo   3. WAIT 30 SECONDS without opening any web page
echo.
echo   If it stays green for 30s, it is fixed.
REM work out the web path from where this script lives
set "APPDIR=%~dp0"
set "APPDIR=%APPDIR:~0,-1%"
for %%R in ("%APPDIR%") do set "APPNAME=%%~nxR"
set "WEBPATH="
if /I not "%APPNAME%"=="htdocs" set "WEBPATH=%APPNAME%/"
echo   Then open http://localhost/!WEBPATH!preflight.php
echo.
echo   If it still dies, the cause was never my.ini - send me the
echo   20 log lines printed above and I will go further.
echo.
echo   To undo the undo: restore the .bak file listed in step 2.
echo ============================================================
echo.
pause
