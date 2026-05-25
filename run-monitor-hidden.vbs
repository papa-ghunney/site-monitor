Set WshShell = CreateObject("WScript.Shell")
WshShell.Run "cmd /c cd /d C:\path\to\your\project && php artisan monitors:check --daemon --interval=60", 0, False