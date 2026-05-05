@echo off
REM ============================================================================
REM  SCMS Notification Worker - Task Scheduler Setup Script
REM  This script registers the notification worker to run every 20 minutes
REM  
REM  IMPORTANT: Run this as Administrator
REM  
REM  To run: Right-click this file and select "Run as administrator"
REM ============================================================================

echo.
echo ===== SCMS Notification Worker - Task Scheduler Setup =====
echo.

REM Get PHP path
for /f "tokens=*" %%i in ('where php.exe') do set PHP_PATH=%%i

if "%PHP_PATH%"=="" (
    echo ERROR: PHP not found in PATH. Please install PHP or add it to your PATH.
    echo.
    pause
    exit /b 1
)

echo PHP Found: %PHP_PATH%
echo.

REM Set the script path
set SCRIPT_PATH=C:\xampp\htdocs\scms\send_notifications.php

if not exist "%SCRIPT_PATH%" (
    echo ERROR: Script not found at %SCRIPT_PATH%
    echo Please ensure send_notifications.php is in the correct location.
    echo.
    pause
    exit /b 1
)

echo Script Found: %SCRIPT_PATH%
echo.

REM Create the task
echo Creating Task Scheduler task...
echo.

schtasks /create ^
    /tn "SCMS\Notification Worker" ^
    /tr "\"%PHP_PATH%\" \"%SCRIPT_PATH%\"" ^
    /sc minute ^
    /mo 20 ^
    /f ^
    /ru SYSTEM

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ===== SUCCESS =====
    echo Task created: "SCMS\Notification Worker"
    echo Frequency: Every 20 minutes
    echo.
    echo The notification worker will:
    echo   1. Send queued emails to students and staff
    echo   2. Alert department staff about pending concerns
    echo   3. Auto-escalate concerns that breach SLA
    echo.
    echo You can view/edit the task in:
    echo   Control Panel ^> Administrative Tools ^> Task Scheduler
    echo.
) else (
    echo.
    echo ===== ERROR =====
    echo Failed to create task. Error code: %ERRORLEVEL%
    echo.
    echo Possible reasons:
    echo   - Not running as Administrator
    echo   - A task with this name already exists
    echo.
    echo To delete existing task:
    echo   schtasks /delete "SCMS\Notification Worker" /f
    echo.
)

echo.
pause
