<?php

namespace App\Console\Commands;

use App\Models\Monitor;
use App\Models\Heartbeat;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class AutoCheckMonitors extends Command
{
    protected $signature = 'monitors:auto-check';
    protected $description = 'Auto check all monitors that are due';

    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        parent::__construct();
        $this->notificationService = $notificationService;
    }

    public function handle()
    {
        $monitors = Monitor::where('active', true)->get();
        
        foreach ($monitors as $monitor) {
            $lastCheck = $monitor->last_checked_at;
            $interval = $monitor->interval;
            
            $isDue = false;
            if (!$lastCheck) {
                $isDue = true;
            } else {
                $nextCheck = Carbon::parse($lastCheck)->addSeconds($interval);
                $isDue = Carbon::now()->gte($nextCheck);
            }
            
            if ($isDue) {
                $this->performCheck($monitor);
            }
        }
        
        $this->info('Monitor check completed.');
    }
    
    private function performCheck($monitor)
    {
        // Your existing performCheck logic here (copy from controller)
    }
}