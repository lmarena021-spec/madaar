@echo off
setlocal enabledelayedexpansion
title Madar - start with console log
color 0B
chcp 437 >nul

set "XAMPP=C:\xampp"
set "PORT=3306"
set "INI=%XAMPP%\mysql\bin\my.ini"
set "MYDATA=%XAMPP%\mysql\data"

echo ============================================================
echo   MADAR - start MariaDB WITH the console visible
echo ============================================================
echo.
echo   Why: XAMPP Control Panel hides the real error. Running
echo   mysqld in a console shows the exact line where it dies.
echo.
echo   Nothing is changed. If it starts fine, close this window
echo   and use the Control Panel normally from now on.
echo.

REM ---------- read the port from my.ini so we print the truth ----------
if exist "%INI%" (
    for /f "tokens=1,2 delims== " %%a in ('findstr /I /C:"^port" "%INI%" 2^>nul') do (
        set "PORT=%%b"
    )
)

echo   my.ini port  : !PORT!
echo   data folder  : %MYDATA%
echo.

REM ---------- does MariaDB see our app at the right URL? ----------
if exist "%XAMPP%\htdocs\madar\index.php" (
    echo   Madar folder : %XAMPP%\htdocs\madar
    echo   Madar URL    : http://localhost/madar/
    echo   Install URL  : http://localhost/madar/install.php
    echo   Preflight    : http://localhost/madar/preflight.php
) else if exist "%XAMPP%\htdocs\index.php" (
    echo   Madar folder : %XAMPP%\htdocs   ^(root^)
    echo   Madar URL    : http://localhost/
) else (
    echo   !! Could not find Madar in htdocs.
    echo   !! Looked for: htdocs\madar\index.php  and  htdocs\index.php
)
echo.

REM ---------- make sure nothing is already holding the port ----------
tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /I "mysqld.exe" >nul
if not errorlevel 1 (
    echo   A mysqld is already running. Stopping it so we can test cleanly...
    taskkill /F /IM mysqld.exe >nul 2>&1
    timeout /t 2 /nobreak >nul
)
echo.

echo ============================================================
echo   Starting MariaDB in THIS window.
echo   - If it stays running, it is fixed. Close this window and
echo     use XAMPP Control Panel as usual.
echo   - If it prints an error and exits, THAT is the real cause.
echo     Copy the error lines back to me.
echo ============================================================
echo.
echo   Press Ctrl+C to stop MariaDB when you are done testing.
echo.

"%XAMPP%\mysql\bin\mysqld.exe" --defaults-file="%INI%" --console --standalone

echo.
echo ============================================================
echo   MariaDB has EXITED.
echo ============================================================
echo.
echo   If you did NOT press Ctrl+C, it died on its own.
echo   The lines just above this message are the reason.
echo.
if exist "%MYDATA%\mysql_error.log" (
    echo   Last 20 lines of mysql_error.log:
    echo   ------------------------------------------------------
    powershell -NoProfile -Command "Get-Content -LiteralPath '%MYDATA%\mysql_error.log' -Tail 20 -ErrorAction SilentlyContinue"
    echo   ------------------------------------------------------
)
echo.
echo   Also worth checking:
echo     - Does  innodb_log_file_size  appear in my.ini?
echo       If yes, run xampp_mysql_rollback.bat first.
echo     - Does  %MYDATA%\ib_logfile0  exist right now?
if exist "%MYDATA%\ib_logfile0" (echo       yes) else (echo       no - MariaDB deleted them, that is normal on a clean start)
echo.
pause
