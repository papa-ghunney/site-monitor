@echo off
echo Starting XAMPP and Monitor...

:: Start XAMPP
start C:\xampp\xampp-control.exe

:: Wait for XAMPP to start
timeout /t 10 /nobreak

:: Start monitor
cd /d "C:\path\to\your\project"
start /B php artisan monitors:check --daemon --interval=60

echo All services started!