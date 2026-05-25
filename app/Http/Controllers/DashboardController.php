<?php

namespace App\Http\Controllers;

use App\Models\Monitor;
use App\Models\Heartbeat;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index()
    {
        $dashboardData = Cache::remember('dashboard_data', 300, function () {
            try {
                // Remove parent relationship
                $monitors = Monitor::with(['latestHeartbeat' => function($query) {
                        $query->select('monitor_id', 'status', 'ping', 'checked_at');
                    }])
                    ->select('id', 'name', 'type', 'url', 'hostname', 'port', 'active', 'interval')
                    ->orderBy('name')
                    ->limit(50)
                    ->get();
                
                $stats = $this->calculateStats($monitors);
                
                $importantEvents = Heartbeat::with(['monitor' => function($query) {
                        $query->select('id', 'name');
                    }])
                    ->where('status', 0)
                    ->orderBy('checked_at', 'desc')
                    ->limit(20)
                    ->get();
                
                return [
                    'monitors' => $monitors,
                    'stats' => $stats,
                    'importantEvents' => $importantEvents
                ];
                
            } catch (\Exception $e) {
                Log::error('Dashboard error: ' . $e->getMessage());
                return [
                    'monitors' => collect([]),
                    'stats' => ['up' => 0, 'down' => 0, 'maintenance' => 0, 'unknown' => 0, 'pause' => 0],
                    'importantEvents' => collect([])
                ];
            }
        });
        
        return view('dashboard.index', [
            'monitors' => $dashboardData['monitors'],
            'stats' => $dashboardData['stats'],
            'importantEvents' => $dashboardData['importantEvents']
        ]);
    }
    
    protected function calculateStats($monitors)
    {
        try {
            return [
                'up' => $monitors->filter(fn($m) => $m->latestHeartbeat && $m->latestHeartbeat->status === 1)->count(),
                'down' => $monitors->filter(fn($m) => $m->latestHeartbeat && $m->latestHeartbeat->status === 0)->count(),
                'maintenance' => 0,
                'unknown' => $monitors->filter(fn($m) => !$m->latestHeartbeat)->count(),
                'pause' => $monitors->filter(fn($m) => !$m->active)->count(),
            ];
        } catch (\Exception $e) {
            return ['up' => 0, 'down' => 0, 'maintenance' => 0, 'unknown' => 0, 'pause' => 0];
        }
    }
}