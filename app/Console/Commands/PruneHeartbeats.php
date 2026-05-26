<?php

namespace App\Console\Commands;

use App\Models\Heartbeat;
use App\Models\Monitor;
use Carbon\Carbon;
use Illuminate\Console\Command;

class PruneHeartbeats extends Command
{
    protected $signature = 'heartbeats:prune {--days=30 : Days to keep} {--keep-per-monitor=1000 : Keep last N heartbeats per monitor}';
    protected $description = 'Prune old heartbeat records to save database space';

    public function handle()
    {
        $days = $this->option('days');
        $keepPerMonitor = $this->option('keep-per-monitor');
        
        $this->info("Pruning heartbeats older than {$days} days...");
        
        $cutoffDate = Carbon::now()->subDays($days);
        $deleted = Heartbeat::where('checked_at', '<', $cutoffDate)->delete();
        
        $this->info("Deleted {$deleted} heartbeats older than {$days} days");
        
        // Optional: Keep only last N per monitor
        if ($keepPerMonitor > 0) {
            $this->info("Keeping only last {$keepPerMonitor} heartbeats per monitor...");
            $totalDeleted = 0;
            
            foreach (Monitor::all() as $monitor) {
                $keepIds = $monitor->heartbeats()
                    ->latest('checked_at')
                    ->limit($keepPerMonitor)
                    ->pluck('id');
                
                $deletedCount = $monitor->heartbeats()
                    ->whereNotIn('id', $keepIds)
                    ->delete();
                
                $totalDeleted += $deletedCount;
            }
            
            $this->info("Deleted {$totalDeleted} additional heartbeats to keep limit per monitor");
        }
        
        $this->info("Pruning complete!");
    }
}