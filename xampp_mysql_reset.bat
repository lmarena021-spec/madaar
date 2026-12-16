@echo off
setlocal enabledelayedexpansion
title Madar - FULL MySQL factory reset
color 0C
chcp 437 >nul

echo ============================================================
echo   FULL MySQL / MariaDB FACTORY RESET
echo ============================================================
echo.
echo   USE THIS WHEN: MySQL starts and then stops by itself,
echo   over and over, and nothing else has worked.
echo.
echo   WHAT IT DOES
echo     - Stops MariaDB
echo     - Backs up your ENTIRE data folder (nothing is lost)
echo     - Replaces it with XAMPP's pristine copy
echo     - Restarts MariaDB
echo.
echo   WHAT YOU LOSE
echo     Everything currently in MySQL. You have never finished the
echo     Madar install, so in practice: nothing you cannot recreate
echo     in 2 minutes by running install.php again.
echo.
echo   A full backup is still kept. If anything looks wrong, the
echo   script tells you exactly how to put it back.
echo.
echo ============================================================
echo.
set /p GO=   Type  YES  and press Enter to continue:
if /I not "%GO%"=="YES" (
    echo.
    echo   Cancelled. Nothing was changed.
    pause & exit /b 0
)
echo.

set "XAMPP=C:\xampp"
set "DATA=%XAMPP%\mysql\data"
set "BACKUP=%XAMPP%\mysql\backup"
set "INI=%XAMPP%\mysql\bin\my.ini"

if not exist "%DATA%" (
    echo !! Data folder not found: %DATA%
    echo !! Is XAMPP really installed at C:\xampp ?
    pause & exit /b 1
)

REM ---------- 1) stop everything ----------
echo [1/7] Stopping MariaDB...
taskkill /F /IM mysqld.exe >nul 2>&1
taskkill /F /IM mysql.exe >nul 2>&1
timeout /t 3 /nobreak >nul
echo       done.

REM ---------- 2) back up the whole data folder ----------
echo.
echo [2/7] Backing up the entire data folder...
echo       This is the slow step. It may take a minute.
for /f "tokens=1-3 delims=/: " %%a in ("%date%") do set "D=%%c%%a%%b"
for /f "tokens=1-2 delims=:. " %%a in ("%time%") do set "T=%%a%%b"
set "STAMP=!D!_!T: =0!"
set "SAFE=%XAMPP%\mysql\data_backup_!STAMP!"
if exist "!SAFE!" rmdir /S /Q "!SAFE!" 2>nul
xcopy "%DATA%" "!SAFE!" /E /I /H /Y >nul
if not exist "!SAFE!\ibdata1" (
    if not exist "!SAFE!\mysql" (
        echo !! Backup did not complete. ABORTING - nothing was deleted.
        pause & exit /b 1
    )
)
echo       backup saved to:  !SAFE!
echo       (delete it later once Madar works)

REM ---------- 3) take a copy of the old ini if it has my keys ----------
echo.
echo [3/7] Checking my.ini for the settings I told you to add...
if exist "%INI%" (
    findstr /I /C:"innodb_log_file_size" /C:"innodb_redo_log_capacity" "%INI%" >nul 2>&1
    if not errorlevel 1 (
        echo       found - removing them from my.ini
        powershell -NoProfile -Command ^
          "$p='%INI%';" ^
          "$k=@('innodb_log_file_size','innodb_log_buffer_size','innodb_buffer_pool_size','innodb_flush_log_at_trx_commit','innodb_flush_method','max_connections','slow_query_log','slow_query_log_file','long_query_time','max_allowed_packet','innodb_redo_log_capacity');" ^
          "$l=Get-Content -LiteralPath $p -Encoding UTF8;" ^
          "$o=$l | Where-Object { $t=$_.Trim(); -not ($k | Where-Object { $t -match ('^'+[regex]::Escape($_)+'\s*=') }) };" ^
          "Set-Content -LiteralPath $p -Value $o -Encoding UTF8;" ^
          "Write-Host ('      removed ' + ($l.Count-$o.Count) + ' line(s)')"
    ) else (
        echo       clean - nothing to remove
    )
) else (
    echo       my.ini not found at expected path - skipping
)

REM ---------- 4) list what is actually in there (diagnostic) ----------
echo.
echo [4/7] Current redo/log files (both MariaDB layouts checked):
set "ANY="
if exist "%DATA%\ib_logfile0" (echo       ib_logfile0 found   ^(MySQL / MariaDB ^<10.5^) & set "ANY=1")
if exist "%DATA%\ib_logfile1" (echo       ib_logfile1 found & set "ANY=1")
if exist "%DATA%\#innodb_redo" (echo       #innodb_redo folder  ^(MariaDB 10.5+^) & set "ANY=1")
if exist "%DATA%\ibdata1" (echo       ibdata1 present     ^(your actual data^))
if not defined ANY echo       none - the redo logs were already lost
echo.

REM ---------- 5) swap in the pristine copy ----------
echo [5/7] Replacing the data folder with XAMPP's pristine copy...
if not exist "%BACKUP%" (
    echo !! XAMPP has no mysql\backup folder.
    echo !! Falling back to: delete the redo logs only.
    if exist "%DATA%\ib_logfile0" del /F /Q "%DATA%\ib_logfile0" 2>nul
    if exist "%DATA%\ib_logfile1" del /F /Q "%DATA%\ib_logfile1" 2>nul
    if exist "%DATA%\#innodb_redo" rmdir /S /Q "%DATA%\#innodb_redo" 2>nul
    echo       redo logs cleared. ibdata1 kept.
    goto :start
)

ren "%DATA%" "data_old_!STAMP!" 2>nul
if exist "%DATA%" (
    echo !! Could not rename the data folder. Is something still using it?
    echo !! Close XAMPP Control Panel completely and try again.
    pause & exit /b 1
)
xcopy "%BACKUP%" "%DATA%" /E /I /H /Y >nul
if not exist "%DATA%\mysql" (
    echo !! Copy from backup failed. Your data is safe in data_old_!STAMP!
    pause & exit /b 1
)
echo       replaced. old folder kept as: data_old_!STAMP!
echo       (you can delete it once Madar works)

:start
REM ---------- 6) start MariaDB ----------
echo.
echo [6/7] Starting MariaDB...
start "" "%XAMPP%\mysql\bin\mysqld.exe" --defaults-file="%XAMPP%\mysql\bin\my.ini" --standalone
timeout /t 8 /nobreak >nul

REM ---------- 7) verify it actually stayed up ----------
echo.
echo [7/7] Waiting 12 more seconds to be sure it stays up...
timeout /t 12 /nobreak >nul
tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /I "mysqld.exe" >nul
if errorlevel 1 (
    echo.
    echo    XXXXXX  STILL STOPPING  XXXXXX
    echo.
    echo    Even after a factory reset it will not stay up.
    echo    That rules out the data files and my.ini entirely.
    echo    Remaining causes:
    echo      - Windows service "MySQL" already running  ^(services.msc^)
    echo      - Antivirus blocking mysqld.exe
    echo      - Broken XAMPP install  ^(repair / reinstall XAMPP^)
    echo.
    echo    The error log will now say something definite:
    echo      --------------------------------------------------
    if exist "%DATA%\mysql_error.log" powershell -NoProfile -Command "Get-Content -LiteralPath '%DATA%\mysql_error.log' -Tail 25 -ErrorAction SilentlyContinue"
    echo      --------------------------------------------------
    echo.
    echo    Send those lines and this gets solved.
) else (
    echo.
    echo    OK - MariaDB is UP and stayed up.
    echo.
    echo    Next:
    echo      1. http://localhost/madar/preflight.php
    echo      2. http://localhost/madar/install.php
    echo      3. http://localhost/madar/auth/login.php
    echo.
    echo    The app has a DB-diagnosis page too:
    echo      http://localhost/madar/xampp_mysql_fix.php
    echo.
    echo    Cleanup later: delete the data_backup_ folder and data_old_ folder
    echo    inside C:\xampp\mysql
)
echo.
echo ============================================================
pause
