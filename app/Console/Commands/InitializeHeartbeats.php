<?php

namespace App\Console\Commands;

use App\Models\Monitor;
use App\Models\Heartbeat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class InitializeHeartbeats extends Command
{
    protected $signature = 'monitors:init-heartbeats';
    protected $description = 'Initialize heartbeat records for all monitors';

    public function handle()
    {
        $monitors = Monitor::where('active', true)->get();
        
        foreach ($monitors as $monitor) {
            $this->info("Checking monitor: {$monitor->name}");
            
            try {
                $startTime = microtime(true);
                $isUp = false;
                $message = '';
                
                switch ($monitor->type) {
                    case 'http':
                    case 'https':
                        try {
                            $response = Http::timeout($monitor->timeout ?? 30)
                                ->get($monitor->url);
                            $isUp = $response->successful();
                            $message = $isUp ? 'HTTP ' . $response->status() : 'HTTP Error: ' . $response->status();
                        } catch (\Exception $e) {
                            $isUp = false;
                            $message = 'Connection failed: ' . $e->getMessage();
                        }
                        break;
                        
                    case 'port':
                        $connection = @fsockopen(
                            $monitor->hostname, 
                            $monitor->port, 
                            $errno, 
                            $errstr, 
                            $monitor->timeout ?? 10
                        );
                        if ($connection) {
                            fclose($connection);
                            $isUp = true;
                            $message = 'Port ' . $monitor->port . ' is open';
                        } else {
                            $isUp = false;
                            $message = 'Port ' . $monitor->port . ' is closed: ' . $errstr;
                        }
                        break;
                        
                    default:
                        $isUp = false;
                        $message = 'Unknown monitor type';
                }
                
                $responseTime = round((microtime(true) - $startTime) * 1000);
                
                // Create heartbeat
                $heartbeat = Heartbeat::create([
                    'monitor_id' => $monitor->id,
                    'status' => $isUp ? 1 : 0,
                    'ping' => $responseTime,
                    'message' => $message,
                    'checked_at' => Carbon::now(),
                ]);
                
                // Update monitor
                $monitor->update([
                    'last_status' => $isUp ? 1 : 0,
                    'last_checked_at' => Carbon::now(),
                ]);
                
                $this->info("  Status: " . ($isUp ? "UP ✓" : "DOWN ✗"));
                
            } catch (\Exception $e) {
                $this->error("  Error: " . $e->getMessage());
            }
        }
        
        $this->info("\nHeartbeat initialization complete!");
    }
}