@extends('layouts.app')

@section('title', 'All Monitors - Monitor Management')
@section('page-title', 'Monitor Management')

@section('content')

<div class="row g-4">
    <!-- Alert Toast Container -->
    <div class="position-fixed top-0 end-0 p-3" style="z-index: 9999; max-width: 400px;" id="alertContainer">
        <!-- Alerts will appear here dynamically -->
    </div>

    <!-- Down Monitors Alert Banner -->
    @if(isset($downMonitors) && $downMonitors->count() > 0)
        <div class="col-12">
            <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4" id="downMonitorsAlert">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <i class="fas fa-exclamation-triangle fa-2x"></i>
                        <div>
                            <strong class="fs-5">⚠️ Monitors Down!</strong>
                            <p class="mb-0 small">{{ $downMonitors->count() }} monitor(s) are currently down.</p>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-danger rounded-pill" onclick="scrollToDownMonitors()">
                        <i class="fas fa-eye me-1"></i> View Details
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- LEFT COLUMN: Monitors List -->
    <div class="col-lg-5 col-xl-4">
        <!-- Add Monitor Button -->
        <div class="card border-0 shadow-sm mb-4 overflow-hidden">
            <div class="card-body p-4 text-center" style="background: rgb(78, 172, 127);">
                <i class="fas fa-chart-line fa-2x mb-3 opacity-75 text-white"></i>
                <h5 class="card-title text-white mb-2">Track Website Status</h5>
                <p class="text-white opacity-75 small mb-3">Track your uptime &amp; performance</p>
                <a href="{{ route('monitors.create') }}" class="btn btn-light rounded-pill px-4 new-monitor-btn">
                    <i class="fas fa-plus text-dark"></i> Add New Site
                </a>
            </div>
        </div>

        <!-- Statistics Summary Cards -->
        <div class="row g-3 mb-4">
            <div class="col-4">
                <div class="card border-0 shadow-sm text-center p-2">
                    <i class="fas fa-check-circle text-success fs-4 mt-2"></i>
                    <h3 class="mb-0 fw-bold" id="statUp">{{ $stats['up'] }}</h3>
                    <small class="text-muted">Up</small>
                </div>
            </div>
            <div class="col-4">
                <div class="card border-0 shadow-sm text-center p-2">
                    <i class="fas fa-exclamation-circle text-danger fs-4 mt-2"></i>
                    <h3 class="mb-0 fw-bold" id="statDown">{{ $stats['down'] }}</h3>
                    <small class="text-muted">Down</small>
                </div>
            </div>
            <div class="col-4">
                <div class="card border-0 shadow-sm text-center p-2">
                    <i class="fas fa-question-circle text-warning fs-4 mt-2"></i>
                    <h3 class="mb-0 fw-bold" id="statUnknown">{{ $stats['unknown'] }}</h3>
                    <small class="text-muted">Unknown</small>
                </div>
            </div>
        </div>

        <!-- Monitors List -->
        <a href="{{ route('monitors.list') }}" class="text-decoration-none text-dark">
            <div class="card border-0 shadow-sm rounded-4 mb-4 hover-card">
                <div class="card-header bg-transparent border-bottom-0 pt-4 px-4">
                    <div class="d-flex justify-content-between align-items-center px-2">
                        <h5 class="mb-0 fw-bold">
                            <i class="fas fa-server me-2 text-secondary"></i> All Monitors
                        </h5>
                        <span class="badge bg-secondary bg-opacity-10 text-dark rounded-pill px-3 py-1" id="totalMonitors">
                            {{ $monitors->count() }} Total
                        </span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush" id="monitorsList">
                        @forelse($monitors->take(5) as $monitor)
                            @php
                                $heartbeat   = $monitor->latestHeartbeat;
                                $statusClass = $heartbeat && $heartbeat->status === 1 ? 'success' : ($heartbeat && $heartbeat->status === 0 ? 'danger' : 'secondary');
                                $statusText  = $heartbeat && $heartbeat->status === 1 ? 'Up'      : ($heartbeat && $heartbeat->status === 0 ? 'Down'    : 'Unknown');
                                $statusIcon  = $heartbeat && $heartbeat->status === 1 ? 'fa-check-circle' : ($heartbeat && $heartbeat->status === 0 ? 'fa-exclamation-triangle' : 'fa-question-circle');
                                $pingValue   = $heartbeat && $heartbeat->ping ? $heartbeat->ping . 'ms' : '—';
                            @endphp
                            <a href="{{ route('monitors.show', $monitor) }}"
                               class="list-group-item list-group-item-action border-0 px-4 py-3 monitor-item"
                               data-monitor-id="{{ $monitor->id }}"
                               data-monitor-interval="{{ $monitor->interval }}">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="icon-shape rounded-circle bg-light d-flex align-items-center justify-content-center"
                                            style="width: 48px; height: 48px;">
                                            <i class="fas {{ in_array($monitor->type, ['http','https']) ? 'fa-globe' : ($monitor->type === 'port' ? 'fa-plug' : 'fa-microchip') }} fa-lg text-secondary"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1 fw-semibold">{{ $monitor->name }}</h6>
                                            <small class="text-muted d-block">
                                                @if(in_array($monitor->type, ['http','https']))
                                                    {{ \Illuminate\Support\Str::limit($monitor->url, 35) }}
                                                @elseif($monitor->type === 'port')
                                                    {{ $monitor->hostname }}:{{ $monitor->port }}
                                                @else
                                                    {{ $monitor->hostname }}
                                                @endif
                                            </small>
                                            <small class="text-muted monitor-response">
                                                <i class="far fa-clock me-1"></i> {{ $pingValue }} response
                                            </small>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-{{ $statusClass }} bg-opacity-10 text-{{ $statusClass }} rounded-pill px-3 py-2 monitor-status">
                                            <i class="fas {{ $statusIcon }} me-1"></i> {{ $statusText }}
                                        </span>
                                    </div>
                                </div>
                            </a>
                        @empty
                            <div class="text-center py-5 px-4">
                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                <p class="text-muted mb-0">No monitors configured yet.</p>
                                <a href="{{ route('monitors.create') }}" class="btn btn-sm btn-primary mt-3 rounded-pill">
                                    <i class="fas fa-plus me-1"></i> Create First Monitor
                                </a>
                            </div>
                        @endforelse
                    </div>
                    @if($monitors->count() > 5)
                        <div class="list-group-item border-0 px-4 py-3 bg-light">
                            <div class="text-center">
                                <a href="{{ route('monitors.list') }}" class="text-secondary text-decoration-none">
                                    <i class="fas fa-arrow-right me-1"></i> View all {{ $monitors->count() }} monitors
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </a>
    </div>

    <!-- RIGHT COLUMN: Charts & Reports -->
    <div class="col-lg-7 col-xl-8">
        <!-- Monitor Selection for Chart -->
        <div class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <i class="fas fa-chart-line text-secondary me-2"></i>
                        <span class="fw-semibold">Select Monitors to Display:</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2" id="monitorCheckboxes">
                        @forelse($monitors->take(10) as $monitor)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input monitor-select" type="checkbox"
                                    value="{{ $monitor->id }}" id="monitor_{{ $monitor->id }}" checked>
                                <label class="form-check-label small" for="monitor_{{ $monitor->id }}">
                                    {{ $monitor->name }}
                                </label>
                            </div>
                        @empty
                            <div class="text-muted small">No monitors available</div>
                        @endforelse
                    </div>
                    <button class="btn btn-sm btn-outline-secondary rounded-pill" id="updateChartBtn">
                        <i class="fas fa-chart-line me-1"></i> Update Chart
                    </button>
                </div>
            </div>
        </div>

        <!-- Uptime/Downtime Oscillating Chart -->
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-transparent border-bottom-0 pt-4 px-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h5 class="mb-0 fw-bold">
                            <i class="fas fa-wave-square me-2 text-secondary"></i> Site Uptime &amp; Downtime Chart
                        </h5>
                    </div>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-success period-btn" data-range="6hours">6H</button>
                        <button type="button" class="btn btn-outline-success period-btn" data-range="12hours">12H</button>
                        <button type="button" class="btn btn-outline-success period-btn" data-range="24hours">24H</button>
                        <button type="button" class="btn btn-outline-success period-btn" data-range="7">7D</button>
                        <button type="button" class="btn btn-success period-btn" data-range="30">30D</button>
                    </div>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="chart-container" style="position: relative; width: 100%; min-height: 450px;">
                    <div id="chartLoading" class="text-center py-4 d-none"
                        style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: rgba(255,255,255,0.9); width: 100%; z-index: 10; border-radius: 8px;">
                        <i class="fas fa-spinner fa-pulse fa-2x text-primary"></i>
                        <p class="mt-2 text-muted">Loading chart data...</p>
                    </div>
                    <canvas id="uptimeDowntimeChart"></canvas>
                </div>
                <div class="mt-3 text-center">
                    <div class="d-inline-flex gap-4">
                        <div><span class="badge bg-success">⬤</span> Up to Up (Green)</div>
                        <div><span class="badge bg-danger">⬤</span> Down to Down (Red)</div>
                        <div><span class="badge bg-warning">⬤</span> Status Change (Orange)</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

        <!-- Down Monitors Section -->
        @if(isset($downMonitors) && $downMonitors->count() > 0)
            <div class="card border-0 shadow-sm rounded-4 mb-4" id="downMonitorsSection">
                <div class="card-header border-bottom-0 bg-danger pt-4 px-4">
                    <div class="d-flex justify-content-between align-items-center pb-3">
                        <h5 class="mb-0 fw-bold text-white">
                            <i class="fas fa-exclamation-triangle me-2"></i> Currently Down
                        </h5>
                        <span class="badge bg-light text-danger rounded-pill">{{ $downMonitors->count() }} Down</span>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @foreach($downMonitors as $downMonitor)
                            @php 
                                $heartbeat = $downMonitor->latestHeartbeat;
                                // Get icon based on monitor type
                                $typeIcon = match($downMonitor->type) {
                                    'http', 'https' => 'fa-globe',
                                    'port' => 'fa-plug',
                                    'ping' => 'fa-microchip',
                                    default => 'fa-server'
                                };
                            @endphp
                            <div class="list-group-item border-0 px-4 py-3">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <i class="fas {{ $typeIcon }} text-danger"></i>
                                            <h6 class="mb-0 fw-semibold">{{ $downMonitor->name }}</h6>
                                            <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill">
                                                {{ strtoupper($downMonitor->type) }}
                                            </span>
                                        </div>
                                        <small class="text-danger d-block mb-1">
                                            <i class="fas fa-clock me-1"></i>
                                            Down since: {{ $heartbeat && $heartbeat->checked_at ? $heartbeat->checked_at->diffForHumans() : 'Unknown' }}
                                        </small>
                                        <div class="small text-muted mt-2">
                                            <i class="fas fa-info-circle me-1 text-danger"></i>
                                            <span class="text-dark">{{ $heartbeat && $heartbeat->message ? $heartbeat->message : 'Service unreachable' }}</span>
                                        </div>
                                        <div class="small text-muted mt-1">
                                            <i class="fas fa-bullseye me-1"></i>
                                            Target: {{ $downMonitor->type == 'http' || $downMonitor->type == 'https' ? $downMonitor->url : ($downMonitor->type == 'port' ? $downMonitor->hostname . ':' . $downMonitor->port : $downMonitor->hostname) }}
                                        </div>
                                    </div>
                                    <div>
                                        <form action="{{ route('monitors.force-check', $downMonitor) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill" title="Force Check">
                                                <i class="fas fa-sync-alt"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
        <div class="row g-4">
          <!-- Reports Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm text-center p-3">
                <i class="fas fa-chart-simple text-secondary fs-3 mb-2"></i>
                <h4 class="mb-0 fw-bold" id="dailyUptime">{{ $recentReports['daily_avg_uptime'] }}%</h4>
                <small class="text-muted">Today's Uptime</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm text-center p-3">
                <i class="fas fa-calendar-week text-secondary fs-3 mb-2"></i>
                <h4 class="mb-0 fw-bold" id="weeklyUptime">{{ $recentReports['weekly_avg_uptime'] }}%</h4>
                <small class="text-muted">Weekly Avg</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm text-center p-3">
                <i class="fas fa-chart-line text-secondary fs-3 mb-2"></i>
                <h4 class="mb-0 fw-bold" id="monthlyUptime">{{ $recentReports['monthly_avg_uptime'] }}%</h4>
                <small class="text-muted">Monthly Avg</small>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm text-center p-3">
                <i class="fas fa-exclamation-triangle text-secondary fs-3 mb-2"></i>
                <h4 class="mb-0 fw-bold" id="incidentsCount">{{ $recentReports['total_incidents_this_week'] }}</h4>
                <small class="text-muted">Incidents (7d)</small>
            </div>
        </div>
    </div>

       
            <!-- Recent Activity Feed -->
        <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-transparent border-bottom py-4 px-4 d-flex justify-content-between align-items-center">
            <div class="col-md-4 col-4">
                <h5 class="mb-0 fw-bold">
                <i class="fas fa-history me-2 text-secondary"></i> Recent Activity
                </h5>
            </div>
                <!-- Add to settings view -->
        <form action="{{ route('prune.heartbeats') }}" method="POST" onsubmit="return confirm('This will delete old heartbeat data. Are you sure?')">
            @csrf
            <div class="row me-4">
                <div class="col-md-6 col 6 g-2">
                    <select name="days_to_keep" class="form-select">
                        <option value="7">Keep last 7 days</option>
                        <option value="30" selected>Keep last 30 days</option>
                        <option value="90">Keep last 90 days</option>
                        <option value="365">Keep last year</option>
                    </select>
                </div>
                <div class="col-md-6 col-6">
                    <button type="submit" class=" mt-2 btn btn-secondary">
                        <i class="fas fa-trash-alt "></i> Prune
                    </button>
                </div>
                    
            
            </div>
        </form>
        </div>
        <div class="card-body p-0">
            <div class="list-group list-group-flush" id="activityFeed">
                @forelse($recentHeartbeats as $heartbeat)
                    <div class="list-group-item border-0 px-4 py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                @if($heartbeat->status === 1)
                                    <i class="fas fa-check-circle text-success fs-5"></i>
                                @else
                                    <i class="fas fa-exclamation-circle text-danger fs-5"></i>
                                @endif
                                <div>
                                    <strong>{{ $heartbeat->monitor->name }}</strong>
                                    <span class="text-muted mx-2">•</span>
                                    @if($heartbeat->status === 1)
                                        <span class="text-success">UP</span>
                                    @else
                                        <span class="text-danger">DOWN</span>
                                    @endif
                                    @if($heartbeat->ping)
                                        <span class="text-muted mx-1">•</span>
                                        <small class="text-muted">{{ $heartbeat->ping }}ms</small>
                                    @endif
                                    <div class="small text-muted mt-1">
                                        {{ $heartbeat->message ?? ($heartbeat->status === 1 ? 'Service is operational' : 'Service unreachable') }}
                                    </div>
                                </div>
                            </div>
                            <small class="text-muted">{{ $heartbeat->checked_at->diffForHumans() }}</small>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-5">
                        <i class="fas fa-check-circle fa-3x text-success mb-3 d-block"></i>
                        <p class="text-muted mb-0">No activity recorded yet.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@endsection

@push('styles')
<style>
    .new-monitor-btn:hover { background-color: rgb(232, 243, 237); }
    .hover-card { transition: transform 0.2s, box-shadow 0.2s; }
    .hover-card:hover { transform: translateY(-2px); box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15) !important; }
    .rounded-4 { border-radius: 1rem !important; }
    .badge.bg-opacity-10 { --bs-bg-opacity: 0.1; }
    .btn-group .btn { border-radius: 8px !important; margin: 0 2px; }
    .btn-group .btn:first-child { margin-left: 0; }
    .btn-group .btn:last-child { margin-right: 0; }
    .chart-container { position: relative; width: 100%; min-height: 450px; }
    canvas { width: 100% !important; height: auto !important; max-height: 450px; }
    .monitor-status-updating { opacity: 0.6; transition: opacity 0.3s; }
    .monitor-item { transition: all 0.2s ease; cursor: pointer; }
    .monitor-item:hover { background-color: #f8f9fa !important; transform: translateX(5px); }
    .list-group-item-action:active { background-color: #e9ecef !important; }
    .monitor-status { pointer-events: none; }
</style>
@endpush

<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-moment@1.0.1/dist/chartjs-adapter-moment.min.js"></script>

<script>
// ============================================================
// CONNECTED SCATTER PLOT CHART
// ============================================================

let uptimeChart = null;
let currentRange = '30';
let autoCheckInterval = null;
let isChecking = false;
let lastCheckTimes = {};
let monitorIntervals = {};

const colorPalette = [
    '#10b981','#3b82f6','#f59e0b','#ef4444','#8b5cf6',
    '#ec4899','#06b6d4','#84cc16','#f97316','#6366f1',
    '#14b8a6','#d946ef','#f43f5e','#eab308','#22c55e'
];

// Format time labels based on range
function formatTimeLabel(date, range) {
    if (!date) return '';
    if (range === '6hours' || range === '12hours' || range === '24hours') {
        return date.format('h:mm A');
    } else if (range === '7') {
        return date.format('ddd, MMM D');
    } else {
        return date.format('MMM D');
    }
}

function formatTooltipLabel(date, range) {
    if (!date) return '';
    if (range === '6hours' || range === '12hours' || range === '24hours') {
        return date.format('MMM D, YYYY [at] h:mm:ss A');
    } else if (range === '7') {
        return date.format('dddd, MMM D, YYYY [at] h:mm A');
    } else {
        return date.format('MMM D, YYYY [at] h:mm A');
    }
}

function getTimeUnit(range) {
    switch(range) {
        case '6hours':
        case '12hours':
        case '24hours':
            return 'hour';
        case '7':
            return 'day';
        case '30':
        default:
            return 'day';
    }
}

function getTimeFormats(range) {
    switch(range) {
        case '6hours':
        case '12hours':
        case '24hours':
            return { hour: 'h:mm A', minute: 'h:mm A' };
        case '7':
            return { day: 'ddd, MMM D', hour: 'MMM D, h:mm A' };
        case '30':
        default:
            return { day: 'MMM D', week: 'MMM D' };
    }
}

function getXAxisLabel(range) {
    switch(range) {
        case '6hours':
        case '12hours':
        case '24hours':
            return 'Time (Local)';
        case '7':
            return 'Date';
        case '30':
        default:
            return 'Date';
    }
}

function getSelectedMonitorIds() {
    return [...document.querySelectorAll('.monitor-select:checked')].map(cb => cb.value);
}

async function fetchChartData() {
    const monitorIds = getSelectedMonitorIds();
    if (monitorIds.length === 0) return null;

    console.log('Fetching chart data for range:', currentRange, 'monitors:', monitorIds);

    try {
        const res = await fetch('{{ route("monitors.chart-data-api") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ 
                range: currentRange, 
                monitor_ids: monitorIds
            })
        });
        if (!res.ok) throw new Error('Network error');
        const result = await res.json();
        console.log('Chart data received:', result);
        return result;
    } catch (err) {
        console.error('fetchChartData:', err);
        return null;
    }
}

async function initChart() {
    const canvas = document.getElementById('uptimeDowntimeChart');
    const loadingEl = document.getElementById('chartLoading');
    if (!canvas) {
        console.error('Canvas element not found');
        return;
    }

    if (loadingEl) loadingEl.classList.remove('d-none');
    canvas.style.opacity = '0.5';

    try {
        const data = await fetchChartData();
        if (!data || !data.success || !data.datasets?.length) {
            console.warn('No chart data available');
            if (loadingEl) loadingEl.classList.add('d-none');
            canvas.style.opacity = '1';
            return;
        }

        if (uptimeChart) {
            uptimeChart.destroy();
            uptimeChart = null;
        }

        // Parse dates
        const labels = data.labels.map(label => new Date(label));
        
        console.log('Labels count:', labels.length);
        console.log('First label:', labels[0]);
        console.log('Last label:', labels[labels.length - 1]);

        const datasets = data.datasets.map((ds, i) => ({
            label: ds.label,
            data: ds.data.map((value, index) => ({
                x: labels[index],
                y: value
            })),
            type: 'scatter',
            showLine: true,
            lineTension: 0.1,
            borderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 6,
            pointBorderWidth: 2,
            pointBorderColor: '#fff',
            fill: false,
            borderColor: colorPalette[i % colorPalette.length],
            backgroundColor: colorPalette[i % colorPalette.length],
            pointBackgroundColor: function(context) {
                const value = context.raw.y;
                return value === 1 ? '#10b981' : '#ef4444';
            },
            segment: {
                borderColor: ctx => {
                    const p0 = ctx.p0.parsed.y;
                    const p1 = ctx.p1.parsed.y;
                    if (p0 === 1 && p1 === 1) return '#10b981';
                    if (p0 === 0 && p1 === 0) return '#ef4444';
                    return '#f59e0b';
                }
            }
        }));

        const ctx = canvas.getContext('2d');
        uptimeChart = new Chart(ctx, {
            type: 'scatter',
            data: { datasets },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            title: function(tooltipItems) {
                                if (!tooltipItems.length) return '';
                                const date = tooltipItems[0].raw.x;
                                return formatTooltipLabel(moment(date), currentRange);
                            },
                            label: function(context) {
                                const value = context.raw.y;
                                const date = context.raw.x;
                                const status = value === 1 ? '🟢 UP' : (value === 0 ? '🔴 DOWN' : '⚪ Unknown');
                                const timeStr = formatTimeLabel(moment(date), currentRange);
                                return `${context.dataset.label}: ${status} at ${timeStr}`;
                            }
                        }
                    },
                    legend: {
                        position: 'top',
                        labels: { font: { size: 11 }, boxWidth: 12, padding: 10, usePointStyle: true }
                    }
                },
                scales: {
                    x: {
                        type: 'time',
                        time: {
                            unit: getTimeUnit(currentRange),
                            displayFormats: getTimeFormats(currentRange),
                            tooltipFormat: 'YYYY-MM-DD HH:mm:ss'
                        },
                        title: { display: true, text: getXAxisLabel(currentRange), font: { size: 11, weight: 'bold' } },
                        ticks: { 
                            maxRotation: 45, 
                            autoSkip: true, 
                            maxTicksLimit: 10,
                            source: 'data'
                        }
                    },
                    y: {
                        min: -0.2, 
                        max: 1.2,
                        title: { display: true, text: 'Status', font: { size: 11, weight: 'bold' } },
                        ticks: {
                            callback: function(value) {
                                if (value === 1) return '🟢 UP';
                                if (value === 0) return '🔴 DOWN';
                                return '';
                            },
                            stepSize: 1
                        },
                        grid: {
                            color: function(context) {
                                if (context.tick.value === 1) return 'rgba(16, 185, 129, 0.2)';
                                if (context.tick.value === 0) return 'rgba(239, 68, 68, 0.2)';
                                return 'rgba(0, 0, 0, 0.1)';
                            }
                        }
                    }
                },
                elements: {
                    point: { radius: 4, hoverRadius: 6, borderWidth: 2, borderColor: '#fff' },
                    line: { borderJoin: 'round', borderCap: 'round', tension: 0.1 }
                }
            }
        });

        console.log('Chart updated successfully for range:', currentRange);
        
        if (data.summary) updateSummaryCards(data.summary);
    } catch (err) {
        console.error('initChart error:', err);
    } finally {
        if (loadingEl) loadingEl.classList.add('d-none');
        canvas.style.opacity = '1';
    }
}

function updateSummaryCards(summary) {
    const set = (id, val) => { const el = document.getElementById(id); if (el && val !== undefined) el.innerText = val; };
    set('dailyUptime', summary.daily_uptime != null ? summary.daily_uptime + '%' : null);
    set('weeklyUptime', summary.weekly_uptime != null ? summary.weekly_uptime + '%' : null);
    set('monthlyUptime', summary.monthly_uptime != null ? summary.monthly_uptime + '%' : null);
    set('incidentsCount', summary.incidents);
}

function changeChartRange(range) {
    console.log('Changing chart range to:', range);
    currentRange = range;
    
    // Update button styles
    document.querySelectorAll('.period-btn').forEach(btn => {
        const btnRange = btn.getAttribute('data-range');
        if (btnRange === range) {
            btn.classList.remove('btn-outline-success');
            btn.classList.add('btn-success');
        } else {
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-success');
        }
    });
    
    // Reload chart with new range
    initChart();
}

// ============================================================
// MONITOR INTERVAL TRACKING & AUTO-CHECK
// ============================================================

function initializeMonitorIntervals() {
    document.querySelectorAll('.monitor-item').forEach(item => {
        const monitorId = parseInt(item.dataset.monitorId);
        const interval = parseInt(item.dataset.monitorInterval) || 60;
        monitorIntervals[monitorId] = interval;
        if (!lastCheckTimes[monitorId]) {
            lastCheckTimes[monitorId] = Date.now() - (Math.random() * interval * 1000);
        }
    });
}

function shouldCheckMonitor(monitorId) {
    const interval = monitorIntervals[monitorId];
    if (!interval) return false;
    const elapsed = (Date.now() - (lastCheckTimes[monitorId] || 0)) / 1000;
    return elapsed >= interval;
}

async function autoCheckMonitors() {
    if (isChecking) return;

    const toCheck = [];
    document.querySelectorAll('.monitor-item').forEach(item => {
        const id = parseInt(item.dataset.monitorId);
        if (shouldCheckMonitor(id)) toCheck.push(id);
    });
    if (!toCheck.length) return;

    isChecking = true;
    try {
        const res = await fetch('{{ route("monitors.auto-check") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ monitor_ids: toCheck })
        });
        const data = await res.json();

        if (data.success) {
            data.results.forEach(r => { if (r.checked) lastCheckTimes[r.id] = Date.now(); });
            updateMonitorStatuses(data.results);
            if (data.stats) updateStatistics(data.stats);
            if (data.results.some(r => r.checked) && data.new_heartbeats) updateActivityFeed(data.new_heartbeats);
            if (data.results.some(r => r.checked)) initChart();
        }
    } catch (err) {
        console.error('autoCheckMonitors:', err);
    } finally {
        isChecking = false;
    }
}

function updateMonitorStatuses(results) {
    results.forEach(result => {
        const el = document.querySelector(`.monitor-item[data-monitor-id="${result.id}"]`);
        if (!el) return;

        const badge = el.querySelector('.monitor-status');
        const respSpan = el.querySelector('.monitor-response');

        let cls = 'secondary', icon = 'fa-question-circle', text = 'Unknown';
        if (result.status === 'up') { cls = 'success'; icon = 'fa-check-circle'; text = 'Up'; }
        if (result.status === 'down') { cls = 'danger'; icon = 'fa-exclamation-triangle'; text = 'Down'; }

        if (badge) {
            badge.className = `badge bg-${cls} bg-opacity-10 text-${cls} rounded-pill px-3 py-2 monitor-status`;
            badge.innerHTML = `<i class="fas ${icon} me-1"></i> ${text}`;
        }
        if (respSpan && result.response_time) {
            respSpan.innerHTML = `<i class="far fa-clock me-1"></i> ${result.response_time} response`;
        }

        el.classList.add('monitor-status-updating');
        setTimeout(() => el.classList.remove('monitor-status-updating'), 300);
    });
}

function updateActivityFeed(newHeartbeats) {
    const feed = document.getElementById('activityFeed');
    if (!feed || !newHeartbeats?.length) return;

    newHeartbeats.forEach(hb => {
        const cls = hb.status === 1 ? 'success' : 'danger';
        const icon = hb.status === 1 ? 'fa-check-circle' : 'fa-exclamation-circle';
        const txt = hb.status === 1 ? 'UP' : 'DOWN';

        feed.insertAdjacentHTML('afterbegin', `
            <div class="list-group-item border-0 px-4 py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-3">
                        <i class="fas ${icon} text-${cls} fs-5"></i>
                        <div>
                            <strong>${hb.monitor_name}</strong>
                            <span class="text-muted mx-2">•</span>
                            <span class="text-${cls}">${txt}</span>
                            ${hb.ping ? `<span class="text-muted mx-1">•</span><small class="text-muted">${hb.ping}ms</small>` : ''}
                            <div class="small text-muted mt-1">
                                ${hb.message || (hb.status === 1 ? 'Service is operational' : 'Service unreachable')}
                            </div>
                        </div>
                    </div>
                    <small class="text-muted">just now</small>
                </div>
            </div>
        `);
    });

    while (feed.children.length > 20) feed.removeChild(feed.lastChild);
}

function updateStatistics(stats) {
    const set = (id, val) => { const el = document.getElementById(id); if (el) el.innerText = val; };
    set('statUp', stats.up);
    set('statDown', stats.down);
    set('statUnknown', stats.unknown);
    set('totalMonitors', (stats.total ?? '') + ' Total');
}

function startAutoChecking() {
    if (autoCheckInterval) clearInterval(autoCheckInterval);
    initializeMonitorIntervals();
    setTimeout(autoCheckMonitors, 1000);
    autoCheckInterval = setInterval(autoCheckMonitors, 1000);
}

function stopAutoChecking() {
    if (autoCheckInterval) { clearInterval(autoCheckInterval); autoCheckInterval = null; }
}

// ============================================================
// ALERT SYSTEM
// ============================================================

let audioAlertEnabled = false;
let desktopNotificationEnabled = false;
let shownAlerts = {};

function requestNotificationPermissions() {
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission().then(p => { desktopNotificationEnabled = p === 'granted'; });
    } else {
        desktopNotificationEnabled = (typeof Notification !== 'undefined') && Notification.permission === 'granted';
    }
}

function showDesktopNotification(title, body) {
    if (!desktopNotificationEnabled) return;
    const n = new Notification(title, { body, requireInteraction: true });
    n.onclick = () => { window.focus(); n.close(); };
}

function playAudioAlert() {
    if (!audioAlertEnabled) return;
    try { new Audio('/sounds/alert.mp3').play().catch(() => {}); } catch(e) {}
}

function showToastAlert(title, message, type = 'danger') {
    const container = document.getElementById('alertContainer');
    if (!container) return;
    const id = 'toast_' + Date.now();
    container.insertAdjacentHTML('beforeend', `
        <div id="${id}" class="toast align-items-center text-white bg-${type} border-0 rounded-3 mb-2 show" role="alert">
            <div class="d-flex">
                <div class="toast-body">
                    <strong><i class="fas ${type === 'danger' ? 'fa-exclamation-triangle' : 'fa-info-circle'} me-2"></i> ${title}</strong>
                    <small class="d-block mt-1">${message}</small>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" onclick="this.closest('.toast').remove()"></button>
            </div>
        </div>
    `);
    setTimeout(() => document.getElementById(id)?.remove(), 10000);
}

async function checkDownMonitors() {
    try {
        const res = await fetch('{{ route("monitors.down-monitors") }}', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();

        if (data.has_heartbeats === false) return;

        if (data.down_monitors?.length) {
            const currentIds = data.down_monitors.map(m => m.id);
            Object.keys(shownAlerts).forEach(id => {
                if (!currentIds.includes(parseInt(id))) delete shownAlerts[id];
            });

            data.down_monitors.forEach(monitor => {
                if (!shownAlerts[monitor.id] && monitor.status === 'down') {
                    showToastAlert('🚨 Monitor Down', `${monitor.name} is DOWN! ${monitor.message || 'Service unreachable'}`, 'danger');
                    showDesktopNotification('Monitor Down', `${monitor.name} is currently offline!`);
                    playAudioAlert();
                    shownAlerts[monitor.id] = Date.now();
                }
            });
        }

        updateDownMonitorsUI(data.down_monitors ?? []);
    } catch (err) {
        console.error('checkDownMonitors:', err);
    }
}

function updateDownMonitorsUI(downMonitors) {
    const count = downMonitors.length;
    const statDownEl = document.getElementById('statDown');
    const section = document.getElementById('downMonitorsSection');

    if (statDownEl) statDownEl.innerText = count;
    if (section) section.style.display = count > 0 ? 'block' : 'none';
}

function scrollToDownMonitors() {
    document.getElementById('downMonitorsSection')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function checkFlashedAlerts() {
    @if(session('down_alert'))
        showToastAlert('🚨 Monitor Down', "{{ addslashes(session('down_alert.monitor_name')) }} is DOWN! {{ addslashes(session('down_alert.message')) }}", 'danger');
        showDesktopNotification('Monitor Down', "{{ addslashes(session('down_alert.monitor_name')) }} is currently offline!");
        if (audioAlertEnabled) playAudioAlert();
    @endif

    @if(session('recovery_alert'))
        showToastAlert('✅ Monitor Recovered', "{{ addslashes(session('recovery_alert.monitor_name')) }} is back UP!", 'success');
        showDesktopNotification('Monitor Recovered', "{{ addslashes(session('recovery_alert.monitor_name')) }} is back online!");
    @endif
}

// ============================================================
// BOOTSTRAP
// ============================================================

document.addEventListener('DOMContentLoaded', function () {
    console.log('DOM loaded, initializing chart...');
    initChart();
    startAutoChecking();

    document.addEventListener('visibilitychange', () => {
        document.hidden ? stopAutoChecking() : startAutoChecking();
    });

    // Range selector buttons
    document.querySelectorAll('.period-btn').forEach(btn => {
        btn.addEventListener('click', function(e) { 
            e.preventDefault(); 
            const range = this.getAttribute('data-range');
            console.log('Period button clicked:', range);
            changeChartRange(range); 
        });
    });

    document.getElementById('updateChartBtn')?.addEventListener('click', function() {
        console.log('Update chart button clicked');
        initChart();
    });

    document.querySelectorAll('.monitor-select').forEach(cb => {
        cb.addEventListener('change', function() {
            console.log('Monitor selection changed');
            initChart();
        });
    });

    window.addEventListener('beforeunload', stopAutoChecking);

    requestNotificationPermissions();
    audioAlertEnabled = localStorage.getItem('audioAlertsEnabled') === 'true';

    setInterval(checkDownMonitors, 10000);
    setTimeout(checkDownMonitors, 3000);

    checkFlashedAlerts();
});
</script>