<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule)
{
    // Run the monitor check command every minute (only one)
    $schedule->command('monitors:auto-check')->everyMinute();
    
    // Optional: Run certificate expiry check daily
    $schedule->command('certificates:check')->daily();
}
}