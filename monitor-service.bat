@echo off
title Uptime Monitor Service
cd /d "%~dp0"

:: Set PHP path (adjust if needed)
set PHP_PATH=php

echo ========================================
echo    Uptime Monitor Service
echo    Started: %date% %time%
echo ========================================
echo.

:loop
:: Run the monitor check
%PHP_PATH% artisan monitors:check

:: Wait for 30 seconds before next check
timeout /t 30 /nobreak >nul

goto loop