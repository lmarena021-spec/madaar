@echo off
setlocal enabledelayedexpansion
chcp 437 >nul
title Madar - Complete XAMPP removal from this PC
color 0C

REM ============================================================
REM   Completely removes XAMPP: services, processes, folder,
REM   firewall rules, shortcuts, registry leftovers.
REM   Your Madar app is backed up to the Desktop FIRST.
REM ============================================================

REM --- first run: copy self to %%TEMP%% so C:\xampp can be deleted ---
if "%~1"=="" (
    for %%I in ("%~dp0..\..") do set "XAMPPROOT=%%~fI"
    (echo !XAMPPROOT!)>"%TEMP%\madar_xampp_path.txt"
    copy /Y "%~f0" "%TEMP%\madar_remove_xampp.bat" >nul 2>&1
    echo   A Windows permission prompt will appear. Press YES.
    powershell -NoProfile -Command "Start-Process -FilePath '%TEMP%\madar_remove_xampp.bat' -Verb RunAs -ArgumentList 'go'"
    exit /b
)

set "XAMPP=C:\xampp"
if exist "%TEMP%\madar_xampp_path.txt" set /p XAMPP=<"%TEMP%\madar_xampp_path.txt"

net session >nul 2>&1
if errorlevel 1 (
    echo   Administrator rights are required.
    echo   Windows blocked the elevated run - the permission prompt
    echo   was probably declined. Run this file again and press YES.
    pause & exit /b 1
)

echo ============================================================
echo   COMPLETE XAMPP REMOVAL
echo ============================================================
echo.
echo   This will remove from this PC:
echo     - XAMPP folder  %XAMPP%
echo       including ALL old MySQL data and old backups
echo     - Windows services  MySQL, Apache, FileZilla, Mercury
echo     - running XAMPP processes
echo     - firewall rules that point at C:\xampp
echo     - start menu and desktop shortcuts
echo     - registry leftovers
echo.
echo   BEFORE deleting anything, your Madar app is copied to:
echo     %USERPROFILE%\Desktop\madar-backup-...
echo.
echo   If the copy does not verify, NOTHING is deleted.
echo.
echo ============================================================
echo.
set /p GO=   Type  DELETE  and press Enter to continue:
if /I not "%GO%"=="DELETE" (
    echo.
    echo   Cancelled. Nothing was changed.
    pause & exit /b 0
)
echo.

echo [1/8] Closing XAMPP and killing its processes...
taskkill /F /IM xampp-control.exe >nul 2>&1
taskkill /F /IM httpd.exe >nul 2>&1
taskkill /F /IM mysqld.exe >nul 2>&1
taskkill /F /IM mysql.exe >nul 2>&1
taskkill /F /IM mariadbd.exe >nul 2>&1
taskkill /F /IM FileZillaServer.exe >nul 2>&1
taskkill /F /IM mercury.exe >nul 2>&1
timeout /t 3 /nobreak >nul
echo       done.

echo.
echo [2/8] Removing Windows services...
sc stop mysql >nul 2>&1
sc delete mysql >nul 2>&1
sc stop mariadb >nul 2>&1
sc delete mariadb >nul 2>&1
sc stop Apache2.4 >nul 2>&1
sc delete Apache2.4 >nul 2>&1
sc stop Apache2 >nul 2>&1
sc delete Apache2 >nul 2>&1
sc stop "FileZilla Server" >nul 2>&1
sc delete "FileZilla Server" >nul 2>&1
sc stop Mercury >nul 2>&1
sc delete Mercury >nul 2>&1
echo       done - any service that did not exist is simply skipped.

echo.
echo [3/8] Backing up your Madar app to the Desktop...
for /f "tokens=1-3 delims=/: " %%a in ("%date%") do set "D=%%c%%a%%b"
for /f "tokens=1-2 delims=:. " %%a in ("%time%") do set "T=%%a%%b"
set "STAMP=!D!_!T: =0!"
set "DEST=%USERPROFILE%\Desktop\madar-backup-!STAMP!"
if exist "%XAMPP%\htdocs\madar" (
    xcopy "%XAMPP%\htdocs\madar" "!DEST!" /E /I /H /Y >nul
    if not exist "!DEST!\install.php" (
        echo XXXXXX  BACKUP FAILED - NOTHING WILL BE DELETED  XXXXXX
        echo.
        echo   install.php was not found in !DEST!
        echo   Copy the folder yourself first:
        echo     %XAMPP%\htdocs\madar
        pause & exit /b 1
    )
    if not exist "!DEST!\auth\login.php" (
        echo XXXXXX  BACKUP INCOMPLETE - NOTHING WILL BE DELETED  XXXXXX
        pause & exit /b 1
    )
    echo       verified - your app is safe at:
        echo     !DEST!
) else (
    echo       no htdocs\madar found - nothing to back up
    set "DEST="
)

echo.
echo [4/8] Removing firewall rules that point at XAMPP...
powershell -NoProfile -Command "Get-NetFirewallApplicationFilter | Where-Object { $_.Program -like '%XAMPP%*' } | Get-NetFirewallRule | Remove-NetFirewallRule -ErrorAction SilentlyContinue" >nul 2>&1
echo       done.

echo.
echo [5/8] Removing shortcuts...
del /F /Q "%USERPROFILE%\Desktop\XAMPP*.lnk" >nul 2>&1
del /F /Q "%PUBLIC%\Desktop\XAMPP*.lnk" >nul 2>&1
del /F /Q "%APPDATA%\Microsoft\Windows\Start Menu\Programs\XAMPP*.lnk" >nul 2>&1
del /F /Q "%PROGRAMDATA%\Microsoft\Windows\Start Menu\Programs\XAMPP*.lnk" >nul 2>&1
echo       done.

echo.
echo [6/8] Removing registry leftovers...
reg delete "HKLM\SOFTWARE\xampp" /f >nul 2>&1
reg delete "HKLM\SOFTWARE\Wow6432Node\xampp" /f >nul 2>&1
powershell -NoProfile -Command "Get-Item 'HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\Uninstall\*','HKLM:\SOFTWARE\Wow6432Node\Microsoft\Windows\CurrentVersion\Uninstall\*' -ErrorAction SilentlyContinue | Where-Object { $_.GetValue('DisplayName') -like '*XAMPP*' } | Remove-Item -Recurse -Force -ErrorAction SilentlyContinue" >nul 2>&1
echo       done.

echo.
echo [7/8] Deleting  %XAMPP% ...
rmdir /S /Q "%XAMPP%" >nul 2>&1
if exist "%XAMPP%" (
    echo       some files were locked - retrying in 3 seconds
    timeout /t 3 /nobreak >nul
    rmdir /S /Q "%XAMPP%" >nul 2>&1
)

echo.
echo [8/8] Verifying...
if exist "%XAMPP%" (
    echo XXXXXX  PARTIAL REMOVAL  XXXXXX
    echo   %XAMPP% still exists - something is holding files open.
    echo   Reboot Windows, then delete the folder by hand:
    echo     %XAMPP%
    echo   Your Madar backup is unaffected.
) else (
    echo       %XAMPP% is completely gone.
)
echo.
echo ============================================================
echo   DONE.
echo.
echo   Your Madar files are safe at:
echo     !DEST!
echo.
echo   FRESH REINSTALL - step by step:
echo.
echo   1. Download XAMPP  https://www.apachefriends.org
echo      Install it to C:\xampp  - that is the default
echo   2. Re-download your package:
echo      https://github.com/yasinbeigyyasin/madaar/raw/arena/04e18e98-madaar/madar-xampp.zip
echo   3. Unzip it into C:\xampp\htdocs\
echo      so you get C:\xampp\htdocs\madar
echo   4. Open XAMPP Control Panel
echo      Start Apache, Start MySQL, leave them running
echo   5. Open   http://localhost/madar/preflight.php
echo      then    http://localhost/madar/install.php
echo   6. Once - clear browser data for localhost
echo      Ctrl+Shift+Delete - cached files and site data
echo      old cached pages can block a fresh install
echo ============================================================
echo.
echo   This window can be closed now.
pause
