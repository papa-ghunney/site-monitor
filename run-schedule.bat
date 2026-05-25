@echo off
cd C:\xampp\htdocs\site-tracker
start /B php artisan monitors:check --daemon --interval=60
echo Monitor daemon started