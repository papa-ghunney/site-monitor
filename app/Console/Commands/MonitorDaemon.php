<?php

namespace App\Console\Commands;

use App\Services\MonitoringService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class MonitorDaemon extends Command
{
    protected $signature = 'monitor:daemon {--interval=60 : Check interval in seconds}';
    protected $description = 'Run monitoring continuously as a daemon';

    public function handle(MonitoringService $monitoringService)
    {
        $interval = (int) $this->option('interval');
        $this->info("Monitor daemon started. Checking every {$interval} seconds...");
        
        while (true) {
            try {
                $this->info('[' . now()->format('Y-m-d H:i:s') . '] Running monitor checks...');
                $monitoringService->checkAllMonitors();
                $this->info('[' . now()->format('Y-m-d H:i:s') . '] Monitor checks completed.');
            } catch (\Exception $e) {
                $this->error('Error: ' . $e->getMessage());
                Log::error('Monitor daemon error: ' . $e->getMessage());
            }
            
            // Sleep for the specified interval
            sleep($interval);
        }
    }
}