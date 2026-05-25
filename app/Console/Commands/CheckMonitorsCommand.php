<?php

namespace App\Console\Commands;

use App\Models\Monitor;
use App\Services\MonitoringService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckMonitorsCommand extends Command
{
    protected $signature = 'monitors:check {--monitor= : Check only a specific monitor by ID} 
                                          {--daemon : Run continuously as a daemon} 
                                          {--interval=60 : Check interval in seconds when in daemon mode}
                                          {--force : Force check even if interval not reached}';
    protected $description = 'Check all active monitors based on their configured intervals';

    public function handle(MonitoringService $monitoringService)
    {
        $monitorId = $this->option('monitor');
        $isDaemon = $this->option('daemon');
        $interval = (int) $this->option('interval');
        $force = $this->option('force');
        
        if ($isDaemon) {
            $this->info("Monitor daemon started. Checking every {$interval} seconds...");
            $this->info("Log file: " . storage_path('logs/monitor.log'));
            
            while (true) {
                $this->runChecks($monitoringService, $monitorId, $force);
                
                // Sleep for the specified interval
                if ($interval > 0) {
                    sleep($interval);
                }
            }
        } else {
            $this->runChecks($monitoringService, $monitorId, $force);
        }
        
        return 0;
    }
    
    protected function runChecks(MonitoringService $monitoringService, $monitorId = null, $force = false)
    {
        $startTime = microtime(true);
        $checkedCount = 0;
        $skippedCount = 0;
        $errorCount = 0;
        
        if ($monitorId) {
            // Check a single monitor
            $monitor = Monitor::find($monitorId);
            if (!$monitor) {
                $this->error("Monitor with ID {$monitorId} not found.");
                return;
            }
            
            $this->info("[" . now()->format('Y-m-d H:i:s') . "] Force checking monitor: {$monitor->name}");
            try {
                $heartbeat = $monitoringService->checkMonitor($monitor);
                $this->displayHeartbeatResult($heartbeat);
                $checkedCount++;
            } catch (\Exception $e) {
                $this->error("Failed to check {$monitor->name}: " . $e->getMessage());
                $errorCount++;
            }
        } else {
            // Check all active monitors
            $monitors = Monitor::where('active', true)->get();
            
            if ($monitors->isEmpty()) {
                $this->warn('No active monitors found.');
                return;
            }
            
            $this->info("========================================");
            $this->info("[" . now()->format('Y-m-d H:i:s') . "] Starting monitor checks...");
            $this->info("========================================");
            
            foreach ($monitors as $monitor) {
                $lastHeartbeat = $monitor->latestHeartbeat;
                $interval = $monitor->interval ?? 60;
                
                // Check if enough time has passed since last check
                $shouldCheck = $force;
                
                if (!$force && $lastHeartbeat && $lastHeartbeat->checked_at) {
                    $secondsSinceLastCheck = now()->diffInSeconds($lastHeartbeat->checked_at);
                    $shouldCheck = $secondsSinceLastCheck >= $interval;
                    
                    if (!$shouldCheck) {
                        $timeLeft = $interval - $secondsSinceLastCheck;
                        $this->line("  ⏭ SKIP: {$monitor->name} - next check in {$timeLeft}s");
                        $skippedCount++;
                        continue;
                    }
                }
                
                try {
                    $this->line("  ✓ CHECK: {$monitor->name} (interval: {$interval}s)");
                    $heartbeat = $monitoringService->checkMonitor($monitor);
                    $checkedCount++;
                    
                    if ($heartbeat->status == 1) {
                        $this->line("    └ ✅ UP - {$heartbeat->ping}ms");
                    } else {
                        $this->error("    └ ❌ DOWN - {$heartbeat->message}");
                    }
                } catch (\Exception $e) {
                    $this->error("  ✗ ERROR: {$monitor->name} - " . $e->getMessage());
                    $errorCount++;
                }
            }
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            $this->info("========================================");
            $this->info("Summary: ✅ {$checkedCount} checked | ⏭ {$skippedCount} skipped | ❌ {$errorCount} errors");
            $this->info("Execution time: {$executionTime}ms");
            $this->info("========================================");
            $this->newLine();
            
            // Log to file
            Log::channel('monitor')->info('Monitor check completed', [
                'checked' => $checkedCount,
                'skipped' => $skippedCount,
                'errors' => $errorCount,
                'execution_time_ms' => $executionTime
            ]);
        }
    }
    
    protected function displayHeartbeatResult($heartbeat)
    {
        if ($heartbeat->status == 1) {
            $this->info("  ✅ Status: UP ({$heartbeat->ping}ms)");
        } else {
            $this->error("  ❌ Status: DOWN - {$heartbeat->message}");
        }
        $this->line("  🕐 Time: {$heartbeat->checked_at}");
    }
}