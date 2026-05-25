@echo off
title Install Monitor Scheduler Task

:: Get current directory
set "CURRENT_DIR=%~dp0"
set "CURRENT_DIR=%CURRENT_DIR:~0,-1%"

:: Create task
schtasks /create /tn "UptimeMonitor" /tr "%CURRENT_DIR%\run-monitor-hidden.vbs" /sc onstart /delay 0001:00 /ru "SYSTEM" /f

echo Task created successfully!
pause