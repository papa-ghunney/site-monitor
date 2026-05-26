<?php

namespace App\Http\Controllers;

use App\Models\Monitor;
use App\Models\Heartbeat;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class MonitorController extends Controller
{
    // ----------------------------------------------------------------
    // Constructor – MUST be first so $notificationService is always
    // available to every method below.
    // ----------------------------------------------------------------

    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    // ================================================================
    // DASHBOARD
    // ================================================================

    /**
     * Display the main dashboard with monitors and aggregate statistics.
     */
    public function dashboard()
    {
        $monitors = Monitor::with('latestHeartbeat')->orderBy('name')->get();

        // Use a single consistent helper so counts never diverge.
        $stats = $this->buildMonitorStats($monitors);

        // Down monitors: active monitors whose latest heartbeat is 0.
        $downMonitors = $monitors->filter(function (Monitor $m) {
            $hb = $m->latestHeartbeat;
            return $m->active && $hb && $hb->status === 0;
        })->values();

        $recentHeartbeats = Heartbeat::with('monitor')
            ->latest('checked_at')
            ->take(20)
            ->get();

        $recentReports = [
            'daily_avg_uptime'          => $this->calculateUptimePercentage(1),
            'weekly_avg_uptime'         => $this->calculateUptimePercentage(7),
            'monthly_avg_uptime'        => $this->calculateUptimePercentage(30),
            'total_incidents_this_week' => Heartbeat::where('status', 0)
                ->where('checked_at', '>=', Carbon::now()->subDays(7))
                ->count(),
        ];

        return view('monitors.index', compact(
            'monitors',
            'stats',
            'downMonitors',
            'recentHeartbeats',
            'recentReports'
        ));
    }

    // ================================================================
    // RESOURCE METHODS
    // ================================================================

    /**
     * Paginated list of monitors – provides all variables the shared
     * view requires so it never throws "undefined variable" errors.
     */
    public function index()
    {
        $monitors = Monitor::with('latestHeartbeat')->orderBy('name')->paginate(20);

        // Build stats from all monitors (not just the current page).
        $allMonitors = Monitor::with('latestHeartbeat')->get();
        $stats = $this->buildMonitorStats($allMonitors);

        $downMonitors = collect(); // empty collection – index page shows minimal info
        $recentHeartbeats = collect();
        $recentReports = [
            'daily_avg_uptime'          => $this->calculateUptimePercentage(1),
            'weekly_avg_uptime'         => $this->calculateUptimePercentage(7),
            'monthly_avg_uptime'        => $this->calculateUptimePercentage(30),
            'total_incidents_this_week' => Heartbeat::where('status', 0)
                ->where('checked_at', '>=', Carbon::now()->subDays(7))
                ->count(),
        ];

        return view('monitors.index', compact(
            'monitors',
            'stats',
            'downMonitors',
            'recentHeartbeats',
            'recentReports'
        ));
    }

    public function create()
    {
        return view('monitors.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validateMonitorRequest($request);

        $monitor = Monitor::create($validated);

        return redirect()->route('monitors.show', $monitor)
            ->with('success', 'Monitor created successfully.');
    }
    public function show(Monitor $monitor)
    {
        $heartbeats = $monitor->heartbeats()->latest('checked_at')->paginate(50);
        $latestHeartbeat = $monitor->latestHeartbeat;

        // Calculate uptime percentages correctly
        $uptime24h = $this->getMonitorUptime($monitor, 1);
        $uptime30d = $this->getMonitorUptime($monitor, 30);
        $avgPing24h = $this->getAverageResponseTime($monitor, 1);
        $chartData = $this->prepareChartData($monitor, 30);

        // Debug: Log the values to see if they're correct
        \Log::info("Monitor {$monitor->id} - {$monitor->name} - Uptime 24h: {$uptime24h}%, Uptime 30d: {$uptime30d}%");

        $certificate = null;
        if (in_array($monitor->type, ['http', 'https'])) {
            $certificate = $monitor->latestCertificate;
        }

        $stats = [
            'uptime_24h'   => $uptime24h,
            'uptime_30d'   => $uptime30d,
            'avg_response' => $avgPing24h,
            'total_checks' => $monitor->heartbeats()->count(),
            'down_events'  => $monitor->heartbeats()->where('status', 0)->count(),
        ];

        return view('monitors.show', compact(
            'monitor',
            'heartbeats',
            'latestHeartbeat',
            'stats',
            'uptime24h',
            'uptime30d',
            'avgPing24h',
            'certificate',
            'chartData'
        ));
    }

    public function edit(Monitor $monitor)
    {
        return view('monitors.edit', compact('monitor'));
    }

    public function update(Request $request, Monitor $monitor)
    {
        $validated = $this->validateMonitorRequest($request);

        $monitor->update($validated);

        return redirect()->route('monitors.show', $monitor)
            ->with('success', 'Monitor updated successfully.');
    }

    public function destroy(Monitor $monitor)
    {
        $monitor->delete();

        return redirect()->route('monitors.index')
            ->with('success', 'Monitor deleted successfully.');
    }

    // ================================================================
    // FULL MONITOR LIST
    // ================================================================

    public function listAll()
    {
        $monitors    = Monitor::with('latestHeartbeat')->orderBy('name')->paginate(20);
        $allMonitors = Monitor::with('latestHeartbeat')->get();
        $stats       = $this->buildMonitorStats($allMonitors);

        $additionalStats = [
            'avg_response_time'    => Heartbeat::whereNotNull('ping')->avg('ping'),
            'total_checks_today'   => Heartbeat::whereDate('checked_at', Carbon::today())->count(),
            'total_incidents'      => Heartbeat::where('status', 0)->count(),
        ];

        return view('monitors.list', compact('monitors', 'stats', 'additionalStats'));
    }

    // ================================================================
    // AUTO-CHECK (AJAX)
    // ================================================================

    public function autoCheck(Request $request)
    {
        try {
            $monitorIds = $request->input('monitor_ids', []);

            $query = Monitor::with('latestHeartbeat');
            if (! empty($monitorIds)) {
                $query->whereIn('id', $monitorIds);
            }
            $monitors = $query->get();

            $results       = [];
            $newHeartbeats = [];

            foreach ($monitors as $monitor) {
                $isDue = $this->isMonitorDue($monitor);

                if ($isDue && $monitor->active) {
                    $heartbeat = $this->performCheck($monitor);

                    $newHeartbeats[] = [
                        'id'           => $heartbeat->id,
                        'monitor_id'   => $monitor->id,
                        'monitor_name' => $monitor->name,
                        'status'       => $heartbeat->status,
                        'ping'         => $heartbeat->ping,
                        'message'      => $heartbeat->message,
                        'checked_at'   => $heartbeat->checked_at->toIso8601String(),
                    ];

                    $results[] = [
                        'id'                   => $monitor->id,
                        'status'               => $heartbeat->status === 1 ? 'up' : 'down',
                        'status_text'          => $heartbeat->status === 1 ? 'Up' : 'Down',
                        'response_time'        => $heartbeat->ping ? $heartbeat->ping . 'ms' : '—',
                        'checked'              => true,
                        'checked_at_timestamp' => $heartbeat->checked_at->timestamp,
                    ];
                } else {
                    $latestHeartbeat = $monitor->latestHeartbeat;
                    [$status, $status_text] = $this->heartbeatStatusLabel($latestHeartbeat);

                    $results[] = [
                        'id'                   => $monitor->id,
                        'status'               => $status,
                        'status_text'          => $status_text,
                        'response_time'        => $latestHeartbeat && $latestHeartbeat->ping
                                                    ? $latestHeartbeat->ping . 'ms' : '—',
                        'checked'              => false,
                        'checked_at_timestamp' => $latestHeartbeat && $latestHeartbeat->checked_at
                                                    ? $latestHeartbeat->checked_at->timestamp : null,
                    ];
                }
            }

            // Recalculate stats with consistent active-filter.
            $allMonitors  = Monitor::with('latestHeartbeat')->get();
            $stats        = $this->buildMonitorStats($allMonitors);
            $stats['total'] = $allMonitors->count();

            $monitorStats = [];
            foreach ($monitors as $monitor) {
                $monitorStats[$monitor->id] = [
                    'uptime_24h'   => $this->getMonitorUptime($monitor, 1),
                    'uptime_30d'   => $this->getMonitorUptime($monitor, 30),
                    'avg_ping_24h' => $this->getAverageResponseTime($monitor, 1),
                ];
            }

            return response()->json([
                'success'        => true,
                'results'        => $results,
                'stats'          => $stats,
                'monitor_stats'  => $monitorStats,
                'new_heartbeats' => $newHeartbeats,
            ]);

        } catch (\Exception $e) {
            \Log::error('Auto check failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    // ================================================================
    // CHART DATA (AJAX)
    // ================================================================

    public function getChartDataApi(Request $request)
    {
        try {
            $range      = $request->input('range', '30');
            $monitorIds = $request->input('monitor_ids', []);

            if (empty($monitorIds)) {
                return response()->json(['success' => false, 'message' => 'No monitors selected']);
            }

            $startDate = $this->resolveStartDate($range);

            $heartbeats = Heartbeat::whereIn('monitor_id', $monitorIds)
                ->whereBetween('checked_at', [$startDate, Carbon::now()])
                ->orderBy('checked_at', 'asc')
                ->get();

            $grouped  = $heartbeats->groupBy('monitor_id');
            $monitors = Monitor::whereIn('id', $monitorIds)->get()->keyBy('id');

            $datasets  = [];
            $allLabels = [];

            foreach ($grouped as $monitorId => $hbGroup) {
                $monitor = $monitors[$monitorId] ?? null;
                if (! $monitor) continue;

                $data   = [];
                $labels = [];

                foreach ($hbGroup as $hb) {
                    $data[]   = $hb->status;
                    $labels[] = $hb->checked_at->toIso8601String(); // Send ISO format for proper time handling
                }

                $datasets[]  = ['label' => $monitor->name, 'data' => $data];
                $allLabels   = $labels;
            }

            return response()->json([
                'success'  => true,
                'datasets' => $datasets,
                'labels'   => $allLabels,
                'summary'  => [
                    'daily_uptime'   => $this->calculateUptimePercentage(1),
                    'monthly_uptime' => $this->calculateUptimePercentage(30),
                ],
            ]);

        } catch (\Exception $e) {
            \Log::error('Chart data API error: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    public function getChartData(Monitor $monitor, Request $request)
    {
        $range     = $request->input('range', '30');
        $startDate = $this->resolveStartDate($range);

        $heartbeats = $monitor->heartbeats()
            ->where('checked_at', '>=', $startDate)
            ->orderBy('checked_at', 'asc')
            ->get();

        $data   = [];
        $labels = [];
        foreach ($heartbeats as $hb) {
            $data[]   = $hb->status;
            $labels[] = $hb->checked_at->toIso8601String();
        }

        return response()->json(['labels' => $labels, 'data' => $data]);
    }

    // ================================================================
    // STATUS ENDPOINTS (AJAX)
    // ================================================================

    public function refreshStatus()
    {
        $monitors = Monitor::with('latestHeartbeat')->get();
        $statuses = [];

        foreach ($monitors as $monitor) {
            $hb = $monitor->latestHeartbeat;
            [$status] = $this->heartbeatStatusLabel($hb);

            $statuses[$monitor->id] = [
                'status'        => $status,
                'response_time' => $hb && $hb->ping ? $hb->ping . 'ms' : '—',
                'last_checked'  => $hb ? $hb->checked_at->diffForHumans() : 'Never',
            ];
        }

        return response()->json($statuses);
    }

        public function getDownMonitors()
    {
        try {
            $monitors = Monitor::with('latestHeartbeat')->get();
            
            $downMonitors = [];
            
            foreach ($monitors as $monitor) {
                $heartbeat = $monitor->latestHeartbeat;
                
                // A monitor is considered DOWN ONLY if active, has heartbeat, and status is 0
                if ($monitor->active && $heartbeat && $heartbeat->status === 0) {
                    // Format a user-friendly message based on monitor type
                    $downMessage = $heartbeat->message ?? 'Service unreachable';
                    
                    // Add type-specific context to the message
                    if ($monitor->type == 'port') {
                        $downMessage = "Port {$monitor->port} is closed or unreachable: " . $downMessage;
                    } elseif ($monitor->type == 'ping') {
                        $downMessage = "Host {$monitor->hostname} is not responding: " . $downMessage;
                    }
                    
                    $downMonitors[] = [
                        'id' => $monitor->id,
                        'name' => $monitor->name,
                        'type' => $monitor->type,
                        'target' => $this->getMonitorTarget($monitor),
                        'status' => 'down',
                        'message' => $downMessage,
                        'last_checked' => $heartbeat->checked_at ? $heartbeat->checked_at->toIso8601String() : null,
                        'last_checked_human' => $heartbeat->checked_at ? $heartbeat->checked_at->diffForHumans() : 'Never',
                        'latest_heartbeat' => $heartbeat ? [
                            'status' => $heartbeat->status,
                            'ping' => $heartbeat->ping,
                            'message' => $heartbeat->message,
                            'checked_at' => $heartbeat->checked_at ? $heartbeat->checked_at->toIso8601String() : null
                        ] : null
                    ];
                }
            }
            
            return response()->json([
                'success' => true,
                'down_monitors' => $downMonitors,
                'down_count' => count($downMonitors),
                'has_heartbeats' => Heartbeat::count() > 0,
                'timestamp' => now()->toIso8601String()
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Get down monitors error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'down_monitors' => [],
                'down_count' => 0
            ]);
        }
    }

    // ================================================================
    // MONITOR ACTIONS
    // ================================================================

    public function forceCheck(Monitor $monitor)
    {
        $heartbeat = $this->performCheck($monitor);

        if (request()->wantsJson()) {
            return response()->json([
                'success'       => true,
                'status'        => $heartbeat->status === 1 ? 'up' : 'down',
                'response_time' => $heartbeat->ping . 'ms',
                'message'       => $heartbeat->message,
            ]);
        }

        return redirect()->back()->with('success', 'Monitor checked successfully.');
    }

    public function pause(Monitor $monitor)
    {
        $monitor->update(['active' => false]);
        return redirect()->back()->with('success', 'Monitor paused successfully.');
    }

    public function resume(Monitor $monitor)
    {
        $monitor->update(['active' => true]);
        return redirect()->back()->with('success', 'Monitor resumed successfully.');
    }

    public function clearEvents(Monitor $monitor)
    {
        $monitor->heartbeats()->delete();
        return redirect()->back()->with('success', 'Events cleared successfully.');
    }

    public function clearAllEvents()
    {
        Heartbeat::truncate();
        return redirect()->back()->with('success', 'All events cleared successfully.');
    }

    // ================================================================
    // REPORTS
    // ================================================================

    public function certificateReport()
    {
        $monitors = Monitor::whereIn('type', ['http', 'https'])
            ->with('latestCertificate')
            ->get();

        return view('reports.certificates', compact('monitors'));
    }

    public function uptimeReport(Request $request)
    {
        $days     = (int) $request->input('days', 30);
        $monitors = Monitor::with('heartbeats')->get();
        $since    = Carbon::now()->subDays($days);

        $report = [];
        foreach ($monitors as $monitor) {
            $report[$monitor->id] = [
                'name'         => $monitor->name,
                'uptime'       => $this->getMonitorUptime($monitor, $days),
                'avg_response' => $this->getAverageResponseTime($monitor, $days),
                'total_checks' => $monitor->heartbeats()->where('checked_at', '>=', $since)->count(),
                'down_events'  => $monitor->heartbeats()->where('status', 0)->where('checked_at', '>=', $since)->count(),
            ];
        }

        return view('reports.uptime', compact('report', 'days'));
    }

    public function exportReport(Request $request)
    {
        $format   = $request->input('format', 'csv');
        $days     = (int) $request->input('days', 30);
        $since    = Carbon::now()->subDays($days);
        $monitors = Monitor::with('heartbeats')->get();

        $report = $monitors->map(function (Monitor $monitor) use ($since, $days) {
            return [
                'Monitor Name'      => $monitor->name,
                'Type'              => $monitor->type,
                'Uptime %'          => $this->getMonitorUptime($monitor, $days),
                'Avg Response (ms)' => $this->getAverageResponseTime($monitor, $days),
                'Total Checks'      => $monitor->heartbeats()->where('checked_at', '>=', $since)->count(),
                'Down Events'       => $monitor->heartbeats()->where('status', 0)->where('checked_at', '>=', $since)->count(),
            ];
        })->toArray();

        if ($format === 'csv') {
            $filename = 'uptime-report-' . date('Y-m-d') . '.csv';
            $handle   = fopen('php://temp', 'w');
            fputcsv($handle, array_keys($report[0] ?? []));
            foreach ($report as $row) {
                fputcsv($handle, $row);
            }
            rewind($handle);
            $csv = stream_get_contents($handle);
            fclose($handle);

            return response($csv, 200)
                ->header('Content-Type', 'text/csv')
                ->header('Content-Disposition', "attachment; filename={$filename}");
        }

        return response()->json($report);
    }

    // ================================================================
    // PRIVATE HELPERS
    // ================================================================

    /**
     * The single source of truth for performing a monitor check.
     * All notification logic lives here.
     */
   private function performCheck(Monitor $monitor)
    {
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
                        $message = 'Port ' . $monitor->port . ' is open and accepting connections';
                    } else {
                        $isUp = false;
                        $message = 'Port ' . $monitor->port . ' is closed or unreachable: ' . ($errstr ?: 'Connection refused');
                    }
                    break;
                    
                case 'ping':
                    // Simple ping check using fsockopen on port 80 (ICMP is not easily done in PHP)
                    $connection = @fsockopen($monitor->hostname, 80, $errno, $errstr, $monitor->timeout ?? 10);
                    if ($connection) {
                        fclose($connection);
                        $isUp = true;
                        $message = 'Host ' . $monitor->hostname . ' is reachable';
                    } else {
                        $isUp = false;
                        $message = 'Host ' . $monitor->hostname . ' is unreachable: ' . ($errstr ?: 'No response');
                    }
                    break;
                    
                default:
                    $isUp = false;
                    $message = 'Unknown monitor type: ' . $monitor->type;
            }
            
            $responseTime = round((microtime(true) - $startTime) * 1000);
            
            // Get previous status
            $previousHeartbeat = $monitor->heartbeats()
                ->latest('checked_at')
                ->first();
            
            $previousStatus = $previousHeartbeat ? $previousHeartbeat->status : null;
            $statusChanged = $previousStatus !== ($isUp ? 1 : 0);
            
            // Create heartbeat
            $heartbeat = Heartbeat::create([
                'monitor_id' => $monitor->id,
                'status' => $isUp ? 1 : 0,
                'ping' => $responseTime,
                'message' => $message,
                'checked_at' => now(),
            ]);
            
            // Update monitor
            $monitor->update([
                'last_status' => $isUp ? 1 : 0,
                'last_checked_at' => now(),
            ]);
            
            // Send notifications on status change
            if ($statusChanged) {
                if (!$isUp && $monitor->notify_on_down) {
                    $alertMessage = "🔴 DOWN ALERT: {$monitor->name} is DOWN!\n\n";
                    $alertMessage .= "Type: " . strtoupper($monitor->type) . "\n";
                    $alertMessage .= "Target: " . $this->getMonitorTarget($monitor) . "\n";
                    $alertMessage .= "Error: {$message}\n";
                    $alertMessage .= "Time: " . now()->format('Y-m-d H:i:s');
                    
                    $this->notificationService->sendDownAlert($monitor, $alertMessage);
                    
                    session()->flash('down_alert', [
                        'monitor_id' => $monitor->id,
                        'monitor_name' => $monitor->name,
                        'message' => $message,
                        'time' => now()
                    ]);
                } elseif ($isUp && $monitor->notify_on_recovery && $previousStatus === 0) {
                    $recoveryMessage = "🟢 RECOVERY ALERT: {$monitor->name} is back UP!\n\n";
                    $recoveryMessage .= "Type: " . strtoupper($monitor->type) . "\n";
                    $recoveryMessage .= "Target: " . $this->getMonitorTarget($monitor) . "\n";
                    $recoveryMessage .= "Response Time: {$responseTime}ms\n";
                    $recoveryMessage .= "Time: " . now()->format('Y-m-d H:i:s');
                    
                    $this->notificationService->sendRecoveryAlert($monitor, $recoveryMessage);
                    
                    session()->flash('recovery_alert', [
                        'monitor_id' => $monitor->id,
                        'monitor_name' => $monitor->name,
                        'time' => now()
                    ]);
                }
            }
            
            return $heartbeat;
            
        } catch (\Exception $e) {
            \Log::error('Monitor check failed: ' . $e->getMessage());
            
            return Heartbeat::create([
                'monitor_id' => $monitor->id,
                'status' => 0,
                'message' => 'Check failed: ' . $e->getMessage(),
                'checked_at' => now(),
            ]);
        }
    }

    /**
     * Build unified up/down/unknown stats from a collection of monitors.
     * Consistent active-filter used everywhere (dashboard, index, autoCheck).
     */
    private function buildMonitorStats($monitors): array
    {
        $up      = 0;
        $down    = 0;
        $unknown = 0;

        foreach ($monitors as $monitor) {
            $hb = $monitor->latestHeartbeat;

            if (! $hb) {
                $unknown++;
            } elseif ($hb->status === 1) {
                $up++;
            } elseif ($monitor->active && $hb->status === 0) {
                $down++;
            } else {
                $unknown++;
            }
        }

        // Add total to the stats array
        return compact('up', 'down', 'unknown') + ['total' => $monitors->count()];
    }

    /**
     * Return [statusString, statusText] for a nullable heartbeat.
     */
    private function heartbeatStatusLabel(?Heartbeat $hb): array
    {
        if (! $hb) {
            return ['unknown', 'Unknown'];
        }
        return $hb->status === 1 ? ['up', 'Up'] : ['down', 'Down'];
    }

    /**
     * Returns true when the monitor is overdue for a check.
     */
    private function isMonitorDue(Monitor $monitor): bool
    {
        $lastCheck = $monitor->last_checked_at;
        if (! $lastCheck) {
            return true;
        }
        return Carbon::now()->gte(Carbon::parse($lastCheck)->addSeconds($monitor->interval));
    }

    /**
     * Resolve a Carbon start date from a range string.
     */
    private function resolveStartDate(string $range): Carbon
    {
        return match ($range) {
            '6hours'  => Carbon::now()->subHours(6),
            '12hours' => Carbon::now()->subHours(12),
            '24hours' => Carbon::now()->subHours(24),
            '7'       => Carbon::now()->subDays(7),
            default   => Carbon::now()->subDays(30),
        };
    }

    /**
     * Global uptime percentage across ALL monitors for the given period.
     */
    private function calculateUptimePercentage(int $days): float
    {
        $heartbeats = Heartbeat::where('checked_at', '>=', Carbon::now()->subDays($days))->get();

        if ($heartbeats->isEmpty()) {
            return 100.0;
        }

        return round(($heartbeats->where('status', 1)->count() / $heartbeats->count()) * 100, 2);
    }
/**
 * Per-monitor uptime percentage for the given period.
 */
private function getMonitorUptime(Monitor $monitor, int $days): float
{
    $startDate = Carbon::now()->subDays($days);

     // Use database aggregation instead of loading all records
    $totalChecks = $monitor->heartbeats()
        ->where('checked_at', '>=', $startDate)
        ->count();
    
    if ($totalChecks === 0) {
        return 100.0;
    }
    

     $upChecks = $monitor->heartbeats()
        ->where('checked_at', '>=', $startDate)
        ->where('status', 1)
        ->count();
    
    return round(($upChecks / $totalChecks) * 100, 2);

    // $heartbeats = $monitor->heartbeats()
    //     ->where('checked_at', '>=', $startDate)
    //     ->get();

    // if ($heartbeats->isEmpty()) {
    //     return 100.0; // If no data, assume 100% uptime
    // }

    // $totalChecks = $heartbeats->count();
    // $upChecks = $heartbeats->where('status', 1)->count();
    
    // $uptime = ($upChecks / $totalChecks) * 100;
    
    // return round($uptime, 2);
}

    /**
     * Per-monitor average response time (ms) for the given period.
     */
    private function getAverageResponseTime(Monitor $monitor, int $days): ?float
    {
        $avg = $monitor->heartbeats()
            ->where('checked_at', '>=', Carbon::now()->subDays($days))
            ->whereNotNull('ping')
            ->avg('ping');

        return $avg ? round($avg, 2) : null;
    }

    /**
     * Prepare daily-bucketed chart data for the monitor show page.
     */
    private function prepareChartData(Monitor $monitor, int $days): array
    {
        $heartbeats = $monitor->heartbeats()
            ->where('checked_at', '>=', Carbon::now()->subDays($days))
            ->orderBy('checked_at', 'asc')
            ->get();

        if ($heartbeats->isEmpty()) {
            return ['labels' => [], 'data' => []];
        }

        $daily = [];
        foreach ($heartbeats as $hb) {
            $date = $hb->checked_at->format('Y-m-d');
            if (! isset($daily[$date])) {
                $daily[$date] = ['total' => 0, 'up' => 0];
            }
            $daily[$date]['total']++;
            if ($hb->status === 1) {
                $daily[$date]['up']++;
            }
        }

        $labels = [];
        $data   = [];
        foreach ($daily as $date => $row) {
            $labels[] = $date;
            $data[]   = round(($row['up'] / $row['total']) * 100, 2);
        }

        return compact('labels', 'data');
    }

    /**
     * Human-readable target string for a monitor.
     */
    private function getMonitorTarget(Monitor $monitor): string
    {
            switch ($monitor->type) {
            case 'http':
            case 'https':
                return $monitor->url;
            case 'port':
                return $monitor->hostname . ':' . $monitor->port;
            case 'ping':
                return $monitor->hostname;
            default:
                return $monitor->name;
        }
    }

    /**
     * Shared validation rules for store/update.
     */
    private function validateMonitorRequest(Request $request): array
    {
        $validated = $request->validate([
            'name'                          => 'required|string|max:255',
            'type'                          => 'required|in:http,https,port,ping',
            'url'                           => 'required_if:type,http,https|nullable|url',
            'hostname'                      => 'required_if:type,port,ping|nullable|string|max:255',
            'port'                          => 'required_if:type,port|nullable|integer|min:1|max:65535',
            'interval'                      => 'required|integer|min:30|max:86400',
            'timeout'                       => 'required|integer|min:1|max:300',
            'description'                   => 'nullable|string',
            'active'                        => 'boolean',
            'notify_on_down'                => 'boolean',
            'notify_on_recovery'            => 'boolean',
            'notify_on_certificate_expiry'  => 'boolean',
            'certificate_expiry_days'       => 'nullable|integer|min:1|max:365',
        ]);

        // Checkboxes are absent from the request when unchecked; normalise to bool.
        $validated['active']                       = $request->has('active');
        $validated['notify_on_down']               = $request->has('notify_on_down');
        $validated['notify_on_recovery']           = $request->has('notify_on_recovery');
        $validated['notify_on_certificate_expiry'] = $request->has('notify_on_certificate_expiry');

        return $validated;
    }

    /**
 * Automatically clean old heartbeat records
 * Call this from a scheduled job or manually
 */
public function pruneOldHeartbeats(int $daysToKeep = 30): int
{
    $cutoffDate = Carbon::now()->subDays($daysToKeep);
    
    $deleted = Heartbeat::where('checked_at', '<', $cutoffDate)->delete();
    
    \Log::info("Pruned {$deleted} old heartbeat records older than {$daysToKeep} days");
    
    return $deleted;
}

/**
 * Keep only last N heartbeats per monitor (more aggressive pruning)
 */
public function keepLastHeartbeatsPerMonitor(int $keepCount = 1000): int
{
    $deleted = 0;
    $monitors = Monitor::all();
    
    foreach ($monitors as $monitor) {
        // Get IDs to keep
        $keepIds = $monitor->heartbeats()
            ->latest('checked_at')
            ->limit($keepCount)
            ->pluck('id');
        
        // Delete everything else
        $deleted += $monitor->heartbeats()
            ->whereNotIn('id', $keepIds)
            ->delete();
    }
    
    \Log::info("Kept {$keepCount} heartbeats per monitor, deleted {$deleted} records");
    
    return $deleted;
}

/**
 * Aggregate old heartbeats into daily summaries (more efficient storage)
 */
    public function aggregateOldHeartbeats(int $daysToAggregate = 90): void
    {
        $cutoffDate = Carbon::now()->subDays($daysToAggregate);
        
        // Get all monitors with old heartbeats
        $monitors = Monitor::whereHas('heartbeats', function($q) use ($cutoffDate) {
            $q->where('checked_at', '<', $cutoffDate);
        })->get();
        
        foreach ($monitors as $monitor) {
            // Get heartbeats older than cutoff
            $oldHeartbeats = $monitor->heartbeats()
                ->where('checked_at', '<', $cutoffDate)
                ->orderBy('checked_at', 'asc')
                ->get();
            
            // Group by day
            $dailyGroups = $oldHeartbeats->groupBy(function($hb) {
                return $hb->checked_at->format('Y-m-d');
            });
            
            // Create daily aggregates
            foreach ($dailyGroups as $date => $heartbeats) {
                $totalChecks = $heartbeats->count();
                $upChecks = $heartbeats->where('status', 1)->count();
                $avgPing = $heartbeats->whereNotNull('ping')->avg('ping');
                
                // Store in a daily_summaries table (you'd need to create this)
                // For now, just log the aggregation
                \Log::info("Monitor {$monitor->id} on {$date}: {$upChecks}/{$totalChecks} up, avg ping: {$avgPing}ms");
            }
            
            // Delete old heartbeats after aggregation
            $deleted = $monitor->heartbeats()
                ->where('checked_at', '<', $cutoffDate)
                ->delete();
                
            \Log::info("Aggregated and deleted {$deleted} old heartbeats for monitor {$monitor->name}");
        }
    }

    public function pruneHeartbeats(Request $request)
{
    $daysToKeep = $request->input('days_to_keep', 30);
    
    $cutoffDate = Carbon::now()->subDays($daysToKeep);
    $deleted = Heartbeat::where('checked_at', '<', $cutoffDate)->delete();
    
    return redirect()->back()->with('success', "Deleted {$deleted} old heartbeat records.");
}

}