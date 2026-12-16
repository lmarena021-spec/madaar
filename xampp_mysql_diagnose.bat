@echo off
setlocal enabledelayedexpansion
title Madar - MySQL Diagnostic
color 0E
chcp 437 >nul

echo ============================================================
echo   MADAR - XAMPP MySQL Diagnostic
echo   Run this by DOUBLE-CLICKING it. No typing needed.
echo ============================================================
echo.

set "XAMPP=C:\xampp"

REM The app may live in htdocs\madar, htdocs\ itself, or anywhere else.
REM Work it out from where this script is running instead of guessing.
set "APPDIR=%~dp0"
set "APPDIR=%APPDIR:~0,-1%"
set "WEBPATH="
for %%R in ("%APPDIR%") do set "APPNAME=%%~nxR"
if /I "%APPNAME%"=="htdocs" (
    set "WEBPATH="
) else (
    set "WEBPATH=%APPNAME%/"
)
if not defined APPNAME set "WEBPATH="

set "LOG=%XAMPP%\mysql\data\mysql_error.log"
set "DATA=%XAMPP%\mysql\data"

REM ---------- 1) is mysqld running? ----------
echo [1/6] Is MySQL running right now?
tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /I "mysqld.exe" >nul
if errorlevel 1 (
    echo    NO - mysqld.exe is not running. That is why the app cannot connect.
    set "RUNNING=0"
) else (
    echo    YES - mysqld.exe is running.
    set "RUNNING=1"
)
echo.

REM ---------- 2) read the actual error ----------
echo [2/6] Reading the error log...
echo       %LOG%
echo.
if not exist "%LOG%" (
    echo    !! Log file NOT FOUND.
    echo    !! That means MySQL never got far enough to write one.
    echo    !! Most likely cause: leftover temp files or a port conflict.
    goto :nolog
)
echo    ---- last 25 lines of the log ----
echo    ------------------------------------------------------
powershell -NoProfile -Command "Get-Content -Path '%LOG%' -Tail 25 -ErrorAction SilentlyContinue" 2>nul
echo    ------------------------------------------------------
echo.

REM ---------- 3) match known causes ----------
echo [3/6] Matching against known causes...
set "CAUSE="
findstr /I /C:"Bind on TCP/IP" /C:"another mysqld" /C:"Do you already have" /C:"10048" "%LOG%" >nul 2>&1 && set "CAUSE=PORT"
if not defined CAUSE (
    findstr /I /C:"corrupt" /C:"InnoDB: Database page" /C:"innodb_force_recovery" "%LOG%" >nul 2>&1 && set "CAUSE=CORRUPT"
)
if not defined CAUSE (
    findstr /I /C:"Errcode: 13" /C:"Cannot create/write to file" /C:"Permission denied" "%LOG%" >nul 2>&1 && set "CAUSE=PERM"
)
if not defined CAUSE (
    findstr /I /C:"unknown variable" /C:"Aborting" /C:"my.ini" "%LOG%" >nul 2>&1 && set "CAUSE=INI"
)

if "%CAUSE%"=="PORT" goto :port
if "%CAUSE%"=="CORRUPT" goto :corrupt
if "%CAUSE%"=="PERM" goto :perm
if "%CAUSE%"=="INI" goto :ini
echo    Could not match a known pattern in the log text above.
echo    Scroll up and read the lines between the dashed bars.
echo.
goto :ports

:nolog
echo    Skipping the pattern match - no log to read.
echo    Jumping straight to the port check.
echo.
goto :ports

:port
echo    >>> CAUSE FOUND: PORT CONFLICT
echo.
echo    Another MySQL is holding port 3306.
echo    FIX:
echo      1. Open XAMPP Control Panel -^> MySQL -^> Config -^> my.ini
echo      2. Change BOTH  port=3306  to  port=3307
echo      3. Save, then press Start on MySQL
echo      4. Madar now finds 3307 by itself - nothing else to edit.
echo.
goto :ports

:corrupt
echo    >>> CAUSE FOUND: DATABASE CORRUPTION
echo.
echo    FIX (if you do not need the old data):
echo      1. Stop MySQL
echo      2. Rename  %DATA%  to  data_old
echo      3. Make a new folder  %DATA%
echo      4. Copy everything from  %XAMPP%\mysql\backup\  into it
echo      5. Start MySQL, then open  http://localhost/!WEBPATH!install.php
echo.
goto :ports

:perm
echo    >>> CAUSE FOUND: PERMISSION / ANTIVIRUS
echo.
echo    FIX:
echo      1. Add  C:\xampp  to Windows Defender exclusions
echo      2. Right-click xampp-control.exe -^> Run as administrator
echo      Running the file-attribute fix now...
echo.
attrib -R "%DATA%\*.*" /S >nul 2>&1
echo      Done. Try starting MySQL again.
echo.
goto :ports

:ini
echo    >>> CAUSE FOUND: BROKEN my.ini
echo.
echo    FIX:
echo      1. Open %XAMPP%\mysql\bin\my.ini
echo      2. Save it as UTF-8 WITHOUT BOM
echo      3. Use forward slashes  /  in paths, not backslashes
echo      4. If a backup  my.ini.bak  exists, restore it
echo.
goto :ports

:ports
echo [4/6] Which MySQL ports are listening?
set "ANY="
for %%P in (3306 3307 3308) do (
    netstat -ano | findstr /R /C:":%%P .*LISTENING" >nul 2>&1
    if not errorlevel 1 (
        echo    port %%P  -- OPEN / listening
        set "ANY=1"
    ) else (
        echo    port %%P  -- closed
    )
)
echo.
if not defined ANY (
    echo    Nothing is listening. MySQL is simply not up.
) else (
    echo    Something IS listening - so MySQL may have started on a non-default port.
    echo    Madar tries 3306, 3307 and 3308 automatically.
)
echo.

REM ---------- 6) innodb log size mismatch (most common cause of "dies in seconds") ----------
echo [6/6] Did someone change innodb_log_file_size without resetting logs?
set "INI=%XAMPP%\mysql\bin\my.ini"
set "LOGSIZE="
if exist "%INI%" (
    for /f "tokens=1,2 delims==" %%a in ('findstr /I /C:"innodb_log_file_size" "%INI%" 2^>nul') do (
        set "LOGSIZE=%%b"
    )
)
if defined LOGSIZE (
    echo    my.ini sets innodb_log_file_size = !LOGSIZE!
    echo    !! If the ib_logfile0/ib_logfile1 on disk were created at a
    echo    !! different size, MariaDB starts and then dies within seconds.
    echo    !! FIX: stop MySQL, delete ib_logfile0 and ib_logfile1 ONLY,
    echo    !! then start. See xampp_mysql_rollback.bat
) else (
    echo    innodb_log_file_size is NOT set - using the default. Good.
)
echo.
if exist "%LOG%" (
    findstr /I /C:"log file size" /C:"log file size mismatch" /C:"innodb_log_file_size" "%LOG%" >nul 2>&1 && (
        echo    !! The error log CONFIRMS a log-size mismatch.
        echo    !! Run: xampp_mysql_rollback.bat
        echo.
    )
)

REM ---------- 5) leftover temp files (the #1 real fix) ----------
echo [5/6] Leftover temp files from the crash?
if exist "%DATA%\ib_logfile0" (echo    FOUND: ib_logfile0  ^<- these block startup)
if exist "%DATA%\ib_logfile1" (echo    FOUND: ib_logfile1  ^<- these block startup)
if exist "%DATA%\#innodb_temp" (echo    FOUND: #innodb_temp folder)
echo    NOTE: ibdata1 is your actual data. NEVER delete it.
echo.
echo ============================================================
echo   NEXT STEP
echo ============================================================
echo.
echo   Try this, in order:
echo.
echo   1. In XAMPP Control Panel press Start on MySQL.
echo      Does it stay green for more than 10 seconds?
echo.
if "%RUNNING%"=="0" (
echo      If it dies again, the temp files are usually the cause:
echo        - Stop MySQL
echo        - Delete ONLY these three from %DATA%:
echo             ib_logfile0    ib_logfile1    #innodb_temp
echo        - Never touch ibdata1
echo        - Start MySQL again
echo.
)
echo   2. Then open:  http://localhost/!WEBPATH!preflight.php
echo      It reports the exact port MySQL is on.
echo.
echo   3. If still stuck, open in browser:
echo      http://localhost/!WEBPATH!xampp_mysql_fix.php
echo      (works even when MySQL is down)
echo.
echo ============================================================
echo   This window stays open so you can read it.
echo ============================================================
echo.
pause
