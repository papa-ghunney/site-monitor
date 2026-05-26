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

    // Prune heartbeats older than 30 days daily at 2 AM
    $schedule->command('heartbeats:prune --days=30 --keep-per-monitor=5000')
             ->dailyAt('02:00')
             ->appendOutputTo(storage_path('logs/prune-heartbeats.log'));
    
    // Alternative: More aggressive pruning weekly
    $schedule->command('heartbeats:prune --days=90 --keep-per-monitor=1000')
             ->weekly()
             ->sundays()
             ->at('03:00');
}
}