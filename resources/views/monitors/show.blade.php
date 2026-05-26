@extends('layouts.app')

@section('title', $monitor->name . ' - Monitor Details')

@section('page-title', 'Monitor Details')

@section('content')

    <div class="row g-4">
        <!-- Header Section with Status -->
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-transparent border-bottom-0 pt-4 px-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div>
                                <h2 class="mb-1 fw-bold">{{ $monitor->name }}</h2>
                                <p class="text-muted mb-0">
                                    <i class="fas fa-clock me-1"></i> Last checked: 
                                    @if($monitor->latestHeartbeat && $monitor->latestHeartbeat->checked_at)
                                        <span class="time-ago" data-timestamp="{{ $monitor->latestHeartbeat->checked_at->timestamp }}">
                                            {{ $monitor->latestHeartbeat->checked_at->diffForHumans() }}
                                        </span>
                                    @else
                                        Never
                                    @endif
                                </p>
                            </div>
                        </div>
                        <div class="text-end">
                            @php
                                $heartbeat = $monitor->latestHeartbeat;
                                $statusClass = $heartbeat && $heartbeat->status == 1 ? 'success' : ($heartbeat && $heartbeat->status == 0 ? 'danger' : 'secondary');
                                $statusText = $heartbeat && $heartbeat->status == 1 ? 'Up' : ($heartbeat && $heartbeat->status == 0 ? 'Down' : 'Unknown');
                                $statusIcon = $heartbeat && $heartbeat->status == 1 ? 'fa-check-circle' : ($heartbeat && $heartbeat->status == 0 ? 'fa-exclamation-triangle' : 'fa-question-circle');
                            @endphp
                            <span class="badge bg-{{ $statusClass }} bg-opacity-10 text-{{ $statusClass }} rounded-pill px-4 py-2 fs-6">
                                <i class="fas {{ $statusIcon }} me-2"></i> {{ $statusText }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

      <!-- Stats Cards Row -->
        <div class="col-12">
            <div class="row g-3">
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted mb-1 small text-uppercase">Uptime (24h)</p>
                                    <h3 class="mb-0 fw-bold" id="uptime24hValue">
                                        {{ number_format($uptime24h, 2) }}%
                                    </h3>
                                    <small class="text-muted">last 24 hours</small>
                                </div>
                                <div class="rounded-circle bg-success bg-opacity-10 p-2">
                                    <i class="fas fa-chart-line text-success"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted mb-1 small text-uppercase">Uptime (30d)</p>
                                    <h3 class="mb-0 fw-bold" id="uptime30dValue">
                                        {{ number_format($uptime30d, 2) }}%
                                    </h3>
                                    <small class="text-muted">last 30 days</small>
                                </div>
                                <div class="rounded-circle bg-info bg-opacity-10 p-2">
                                    <i class="fas fa-calendar-alt text-info"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted mb-1 small text-uppercase">Avg Response</p>
                                    <h3 class="mb-0 fw-bold avg-response">
                                        @if($avgPing24h && $avgPing24h > 0)
                                            {{ round($avgPing24h) }}ms
                                        @else
                                            <span class="text-muted">N/A</span>
                                        @endif
                                    </h3>
                                    @if($avgPing24h && $avgPing24h > 0)
                                        <small class="text-muted">last 24 hours</small>
                                    @else
                                        <small class="text-muted">no data yet</small>
                                    @endif
                                </div>
                                <div class="rounded-circle bg-primary bg-opacity-10 p-2">
                                    <i class="fas fa-tachometer-alt text-primary"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body p-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <p class="text-muted mb-1 small text-uppercase">Check Interval</p>
                                    @php
                                        $intervalSeconds = $monitor->interval ?? 60;
                                        if ($intervalSeconds < 60) {
                                            $intervalDisplay = $intervalSeconds . ' seconds';
                                        } elseif ($intervalSeconds < 3600) {
                                            $intervalDisplay = round($intervalSeconds / 60) . ' minutes';
                                        } else {
                                            $intervalDisplay = round($intervalSeconds / 3600, 1) . ' hours';
                                        }
                                    @endphp
                                    <h3 class="mb-0 fw-bold">
                                        {{ $intervalDisplay }}
                                    </h3>
                                    <small class="text-muted">every {{ $intervalSeconds }} seconds</small>
                                </div>
                                <div class="rounded-circle bg-warning bg-opacity-10 p-2">
                                    <i class="fas fa-hourglass-half text-warning"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content Row -->
        <div class="col-12">
            <div class="row g-4">
                <!-- Left Column - Monitor Info -->
                <div class="col-lg-4">
                    <!-- Monitor Information Card -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-transparent border-bottom-0 pt-4 px-4">
                            <h5 class="mb-0 fw-bold">
                                <i class="fas fa-info-circle me-2 text-primary"></i> Monitor Information
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="mb-3">
                                <label class="text-muted small text-uppercase d-block mb-1">Monitor Type</label>
                                <div class="fw-semibold">
                                    <i class="fas {{ $monitor->type == 'http' || $monitor->type == 'https' ? 'fa-globe' : ($monitor->type == 'port' ? 'fa-plug' : 'fa-microchip') }} me-2 text-primary"></i>
                                    {{ strtoupper($monitor->type) }}
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="text-muted small text-uppercase d-block mb-1">Target</label>
                                <div class="fw-semibold">
                                    @if($monitor->type == 'http' || $monitor->type == 'https')
                                        <i class="fas fa-link me-2 text-primary"></i> {{ $monitor->url }}
                                    @elseif($monitor->type == 'port')
                                        <i class="fas fa-network-wired me-2 text-primary"></i> {{ $monitor->hostname }}:{{ $monitor->port }}
                                    @else
                                        <i class="fas fa-server me-2 text-primary"></i> {{ $monitor->hostname }}
                                    @endif
                                </div>
                            </div>
                            @if($monitor->description)
                                <div class="mb-3">
                                    <label class="text-muted small text-uppercase d-block mb-1">Description</label>
                                    <p class="mb-0">{{ $monitor->description }}</p>
                                </div>
                            @endif
                            <div class="mb-3">
                                <label class="text-muted small text-uppercase d-block mb-1">Timeout</label>
                                <div class="fw-semibold">{{ $monitor->timeout }} seconds</div>
                            </div>
                            <div class="mb-3">
                                <label class="text-muted small text-uppercase d-block mb-1">Status</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="activeSwitch" 
                                           {{ $monitor->active ? 'checked' : '' }} disabled>
                                    <label class="form-check-label" for="activeSwitch">
                                        {{ $monitor->active ? 'Active' : 'Paused' }}
                                    </label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="text-muted small text-uppercase d-block mb-1">Created At</label>
                                <div class="fw-semibold">{{ $monitor->created_at ? $monitor->created_at->format('Y-m-d H:i:s') : 'N/A' }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Certificate Information (if HTTPS) -->
                    @if(($monitor->type == 'http' || $monitor->type == 'https') && isset($certificate) && $certificate)
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-transparent border-bottom-0 pt-4 px-4">
                                <h5 class="mb-0 fw-bold">
                                    <i class="fas fa-lock me-2 text-primary"></i> SSL Certificate
                                </h5>
                            </div>
                            <div class="card-body p-4">
                                <div class="mb-3">
                                    <label class="text-muted small text-uppercase d-block mb-1">Issuer</label>
                                    <div class="fw-semibold small">{{ $certificate->issuer ?? 'N/A' }}</div>
                                </div>
                                <div class="mb-3">
                                    <label class="text-muted small text-uppercase d-block mb-1">Valid From</label>
                                    <div class="fw-semibold">{{ $certificate->valid_from ? $certificate->valid_from->format('Y-m-d') : 'N/A' }}</div>
                                </div>
                                <div class="mb-3">
                                    <label class="text-muted small text-uppercase d-block mb-1">Valid To</label>
                                    @php
                                        $isExpired = $certificate->valid_to && $certificate->valid_to->isPast();
                                        $daysLeft = $certificate->valid_to ? $certificate->valid_to->diffInDays(now()) : 0;
                                        $isExpiring = !$isExpired && $daysLeft < 30;
                                        $expiryClass = $isExpired ? 'text-danger' : ($isExpiring ? 'text-warning' : 'text-success');
                                    @endphp
                                    <div class="fw-semibold {{ $expiryClass }}">
                                        {{ $certificate->valid_to ? $certificate->valid_to->format('Y-m-d') : 'N/A' }}
                                        @if($certificate->valid_to && !$isExpired)
                                            <small class="text-muted">({{ $daysLeft }} days left)</small>
                                        @elseif($isExpired)
                                            <small class="text-danger">(Expired)</small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Right Column - Charts and Heartbeats -->
                <div class="col-lg-8">
                    <!-- Uptime/Downtime Oscillating Chart -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-header bg-transparent border-bottom-0 pt-4 px-4">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                                <div>
                                    <h5 class="mb-0 fw-bold">
                                        <i class="fas fa-waveform me-2 text-primary"></i> Status Timeline
                                    </h5>
                
                                </div>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-success period-btn" data-range="6hours">6H</button>
                                    <button type="button" class="btn btn-outline-success period-btn" data-range="12hours">12H</button>
                                    <button type="button" class="btn btn-outline-success period-btn" data-range="24hours">24H</button>
                                    <button type="button" class="btn btn-outline-success period-btn" data-range="7">7D</button>
                                    <button type="button" class="btn btn-outline-success period-btn" data-range="30">30D</button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-4">
                            <div style="position: relative; min-height: 400px;">
                                <div id="chartLoading" class="text-center py-4 d-none" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: rgba(255,255,255,0.9); width: 100%; z-index: 10; border-radius: 8px;">
                                    <i class="fas fa-spinner fa-pulse fa-2x text-primary"></i>
                                    <p class="mt-2 text-muted">Loading chart data...</p>
                                </div>
                                <canvas id="statusChart"></canvas>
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

                    <!-- Action Buttons -->
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-body p-4">
                            <div class="d-flex gap-2 flex-wrap justify-content-between align-items-center">
                                <div class="d-flex gap-2 flex-wrap">
                                    @if($monitor->active)
                                        <form action="{{ route('monitors.pause', $monitor) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-warning rounded-pill px-4">
                                                <i class="fas fa-pause me-2"></i> Pause 
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('monitors.resume', $monitor) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-success rounded-pill px-4">
                                                <i class="fas fa-play me-2"></i> Resume 
                                            </button>
                                        </form>
                                    @endif
                                    <a  href="{{ route('monitors.edit', $monitor) }}"  role="button" class="btn btn-outline-primary rounded-pill px-4">
                                        <i class="fas fa-edit"></i> Edit Monitor
                                    </a>
                                    <form action="{{ route('monitors.force-check', $monitor) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-info rounded-pill px-4 force-check-btn">
                                            <i class="fas fa-play-circle me-2"></i> Force Check
                                        </button>
                                    </form>
                                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#clearHistoryModal">
                                        <i class="fas fa-trash-alt me-2"></i> Clear History
                                    </button>
                                </div>
                                <button type="button" class="btn btn-danger rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                    <i class="fas fa-trash me-2"></i> Delete Monitor
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Heartbeats History Table -->
                    
                </div>

            </div>
            <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-header bg-transparent border-bottom-0 pt-4 px-4">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                                <h5 class="mb-0 fw-bold">
                                    <i class="fas fa-history me-2 text-primary"></i> Heartbeat History
                                </h5>
                                <div class="d-flex gap-2">
                                    <div class="input-group input-group-sm" style="width: 250px;">
                                        <span class="input-group-text bg-light border-end-0">
                                            <i class="fas fa-search"></i>
                                        </span>
                                        <input type="text" id="searchHeartbeats" class="form-control border-start-0" 
                                               placeholder="Search heartbeats...">
                                    </div>
                                    <button onclick="exportHeartbeats()" class="btn btn-sm btn-outline-success rounded-pill">
                                        <i class="fas fa-download me-1"></i> Export
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" id="heartbeatsTable">
                                    <thead class="bg-light">
                                        <tr class="border-0">
                                            <th class="ps-4 py-3 border-0">Status</th>
                                            <th class="py-3 border-0">Response Time</th>
                                            <th class="py-3 border-0">Checked At</th>
                                            <th class="pe-4 py-3 border-0">Message</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($heartbeats as $heartbeat)
                                            <tr>
                                                <td class="ps-4">
                                                    @if($heartbeat->status == 1)
                                                        <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3 py-2">
                                                            <i class="fas fa-check-circle me-1"></i> UP
                                                        </span>
                                                    @else
                                                        <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-3 py-2">
                                                            <i class="fas fa-exclamation-circle me-1"></i> DOWN
                                                        </span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($heartbeat->ping)
                                                        <span class="fw-semibold {{ $heartbeat->ping < 100 ? 'text-success' : ($heartbeat->ping < 300 ? 'text-warning' : 'text-danger') }}">
                                                            {{ $heartbeat->ping }}ms
                                                        </span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <small class="text-muted time-ago" data-timestamp="{{ $heartbeat->checked_at->timestamp }}">
                                                        {{ $heartbeat->checked_at->diffForHumans() }}
                                                    </small>
                                                </td>
                                                <td>
                                                    <small class="text-muted">{{ $heartbeat->message ?? ($heartbeat->status == 1 ? 'Service is operational' : 'Service unreachable') }}</small>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-5">
                                                    <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                                    <p class="text-muted mb-0">No heartbeat records found.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @if($heartbeats->hasPages())
                            <div class="card-footer bg-transparent border-top-0 py-3 px-4">
                                {{ $heartbeats->links() }}
                            </div>
                        @endif
                    </div>
        </div>
    </div>

    <!-- Clear History Modal -->
    <div class="modal fade" id="clearHistoryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-0 pt-4 px-4">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-exclamation-triangle text-warning me-2"></i> Clear History
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4">
                    <div class="text-center">
                        <i class="fas fa-trash-alt fa-4x text-warning opacity-50 mb-3"></i>
                        <p>Clear all heartbeat history for <strong>{{ $monitor->name }}</strong>?</p>
                        <p class="text-muted small">This action cannot be undone. All heartbeat records will be permanently deleted.</p>
                    </div>
                </div>
                <div class="modal-footer border-0 pb-4 px-4 justify-content-center gap-3">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <form action="{{ route('monitors.clear-events', $monitor) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-warning rounded-pill px-4">Clear History</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow-lg">
                <div class="modal-header border-0 pt-4 px-4">
                    <h5 class="modal-title fw-bold">
                        <i class="fas fa-exclamation-triangle text-danger me-2"></i> Delete Monitor
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4">
                    <div class="text-center">
                        <i class="fas fa-trash-alt fa-4x text-danger opacity-50 mb-3"></i>
                        <p>Delete <strong>{{ $monitor->name }}</strong> permanently?</p>
                        <p class="text-muted small">This action cannot be undone. All heartbeat history will be deleted.</p>
                    </div>
                </div>
                <div class="modal-footer border-0 pb-4 px-4 justify-content-center gap-3">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <form action="{{ route('monitors.destroy', $monitor) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger rounded-pill px-4">Delete Monitor</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('styles')
<style>
    .rounded-4 {
        border-radius: 1rem !important;
    }
    .bg-opacity-10 {
        --bs-bg-opacity: 0.1;
    }
    .table > :not(caption) > * > * {
        border-bottom-width: 1px;
        border-color: #f1f5f9;
    }
    .badge.bg-success.bg-opacity-10 {
        background-color: rgba(34, 197, 94, 0.1) !important;
    }
    .badge.bg-danger.bg-opacity-10 {
        background-color: rgba(239, 68, 68, 0.1) !important;
    }
    .btn-group .btn {
        border-radius: 8px !important;
        margin: 0 2px;
    }
    .btn-group .btn:first-child {
        margin-left: 0;
    }
    .btn-group .btn:last-child {
        margin-right: 0;
    }
    @keyframes statusPulse {
        0% { opacity: 0.6; transform: scale(1); }
        50% { opacity: 1; transform: scale(1.02); }
        100% { opacity: 0.6; transform: scale(1); }
    }
    .status-updated {
        animation: statusPulse 0.5s ease;
    }
    .force-checking {
        opacity: 0.7;
        pointer-events: none;
    }
</style>
@endpush

<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-moment@1.0.1/dist/chartjs-adapter-moment.min.js"></script>

<script>
    let statusChart = null;
    let currentRange = '30';
    let autoRefreshInterval = null;
    let isRefreshing = false;

    // Store original uptime values from PHP
    let originalUptime24h = {{ $uptime24h ?? 0 }};
    let originalUptime30d = {{ $uptime30d ?? 0 }};
    let originalAvgPing = {{ $avgPing24h ?? 0 }};

    // Format relative time
    function formatRelativeTime(timestamp) {
        if (!timestamp || timestamp === 0) return 'Never';
        const now = Math.floor(Date.now() / 1000);
        const diff = now - timestamp;
        if (diff < 0) return 'Just now';
        if (diff < 5) return 'Just now';
        if (diff < 60) return diff + ' seconds ago';
        if (diff < 120) return '1 minute ago';
        if (diff < 3600) return Math.floor(diff / 60) + ' minutes ago';
        if (diff < 7200) return '1 hour ago';
        if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
        if (diff < 172800) return 'Yesterday';
        if (diff < 604800) return Math.floor(diff / 86400) + ' days ago';
        return new Date(timestamp * 1000).toLocaleDateString();
    }

    // Update all relative times
    function updateRelativeTimes() {
        document.querySelectorAll('.time-ago').forEach(el => {
            const timestamp = parseInt(el.getAttribute('data-timestamp'));
            if (timestamp && timestamp > 0) {
                el.textContent = formatRelativeTime(timestamp);
            }
        });
    }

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
            default:
                return 'Date';
        }
    }

    // Load chart data
    async function loadChartData(range) {
        const loadingEl = document.getElementById('chartLoading');
        const canvasEl = document.getElementById('statusChart');

        if (loadingEl) loadingEl.classList.remove('d-none');
        if (canvasEl) canvasEl.style.opacity = '0.5';

        try {
            const response = await fetch('{{ route("monitors.chart-data-api") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    range: range,
                    monitor_ids: [{{ $monitor->id }}],
                    chart_type: 'scatter'
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const result = await response.json();

            if (result.success && result.datasets && result.datasets.length > 0) {
                initStatusChart(result, range);
                currentRange = range;
            } else {
                console.error('Invalid chart data:', result);
                showNoDataMessage();
            }
        } catch (error) {
            console.error('Error loading chart:', error);
            showNoDataMessage();
        } finally {
            if (loadingEl) loadingEl.classList.add('d-none');
            if (canvasEl) canvasEl.style.opacity = '1';
        }
    }

    // Initialize the connected scatter plot
    function initStatusChart(data, range) {
        const canvas = document.getElementById('statusChart');
        if (!canvas) {
            console.error('Canvas element not found');
            return;
        }

        const ctx = canvas.getContext('2d');

        if (statusChart) {
            statusChart.destroy();
            statusChart = null;
        }

        if (!data.datasets || data.datasets.length === 0 || !data.labels || data.labels.length === 0) {
            showNoDataMessage();
            return;
        }

        // Parse dates for time-based x-axis
        const labels = data.labels.map(label => new Date(label));

        const configuredDatasets = data.datasets.map(dataset => ({
            label: dataset.label,
            data: dataset.data.map((value, index) => ({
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
            borderColor: '#3b82f6',
            backgroundColor: '#3b82f6',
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

        statusChart = new Chart(ctx, {
            type: 'scatter',
            data: { datasets: configuredDatasets },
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
                                const date = tooltipItems[0].raw.x;
                                return formatTooltipLabel(moment(date), range);
                            },
                            label: function(context) {
                                const value = context.raw.y;
                                const date = context.raw.x;
                                const status = value === 1 ? '🟢 UP' : (value === 0 ? '🔴 DOWN' : '⚪ Unknown');
                                const timeStr = formatTimeLabel(moment(date), range);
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
                            unit: getTimeUnit(range),
                            displayFormats: getTimeFormats(range)
                        },
                        title: { display: true, text: getXAxisLabel(range), font: { size: 11, weight: 'bold' } },
                        ticks: { maxRotation: 45, autoSkip: true, maxTicksLimit: 10 }
                    },
                    y: {
                        min: -0.2, max: 1.2,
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

        // IMPORTANT: Do NOT update uptime cards from chart data summary
        // The chart data summary contains GLOBAL averages, not monitor-specific ones
        // So we skip calling updateSummaryCards here
    }

    function showNoDataMessage() {
        const canvas = document.getElementById('statusChart');
        if (!canvas) return;
        
        const ctx = canvas.getContext('2d');
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.font = '14px Inter, sans-serif';
        ctx.fillStyle = '#94a3b8';
        ctx.textAlign = 'center';
        ctx.fillText('No status data available for this period', canvas.width / 2, canvas.height / 2);
    }

    // Update monitor-specific stats from auto-check response
    function updateMonitorStats(monitorStats) {
        if (!monitorStats) return;
        
        const stats = monitorStats[{{ $monitor->id }}];
        if (stats) {
            // Update uptime 24h
            const uptime24hEl = document.getElementById('uptime24hValue');
            if (uptime24hEl && stats.uptime_24h !== undefined) {
                const newValue = parseFloat(stats.uptime_24h).toFixed(2);
                uptime24hEl.textContent = newValue + '%';
                
                // Update color based on value
                uptime24hEl.className = 'mb-0 fw-bold';
                if (stats.uptime_24h >= 99) {
                    uptime24hEl.classList.add('text-success');
                } else if (stats.uptime_24h >= 95) {
                    uptime24hEl.classList.add('text-warning');
                } else {
                    uptime24hEl.classList.add('text-danger');
                }
            }
            
            // Update uptime 30d
            const uptime30dEl = document.getElementById('uptime30dValue');
            if (uptime30dEl && stats.uptime_30d !== undefined) {
                const newValue = parseFloat(stats.uptime_30d).toFixed(2);
                uptime30dEl.textContent = newValue + '%';
                
                // Update color based on value
                uptime30dEl.className = 'mb-0 fw-bold';
                if (stats.uptime_30d >= 99) {
                    uptime30dEl.classList.add('text-success');
                } else if (stats.uptime_30d >= 95) {
                    uptime30dEl.classList.add('text-warning');
                } else {
                    uptime30dEl.classList.add('text-danger');
                }
            }
            
            // Update average response time
            const avgResponseEl = document.querySelector('.avg-response');
            if (avgResponseEl && stats.avg_ping_24h !== undefined && stats.avg_ping_24h > 0) {
                avgResponseEl.innerHTML = Math.round(stats.avg_ping_24h) + 'ms';
            }
        }
    }

        // Change chart range - Updated to use btn-success for active state
        function changeChartRange(range) {
            currentRange = range;
            
            document.querySelectorAll('.period-btn').forEach(btn => {
                const btnRange = btn.dataset.range;
                if (btnRange === range) {
                    // Active button - remove outline and add solid success
                    btn.classList.remove('btn-outline-success');
                    btn.classList.remove('btn-outline-secondary');
                    btn.classList.add('btn-success');
                } else {
                    // Inactive button - remove solid and add outline
                    btn.classList.remove('btn-success');
                    btn.classList.add('btn-outline-success');
                }
            });
            
            loadChartData(range);
        }

    // Auto-refresh monitor data
    async function refreshMonitorData() {
        if (isRefreshing) return;
        isRefreshing = true;
        
        try {
            const response = await fetch('{{ route("monitors.auto-check") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ monitor_ids: [{{ $monitor->id }}] })
            });
            
            const data = await response.json();
            
            if (data.success && data.results && data.results.length > 0) {
                const monitorData = data.results[0];
                
                // Update status badge
                if (monitorData.status === 'up') {
                    const statusBadge = document.querySelector('.badge.bg-success.bg-opacity-10, .badge.bg-danger.bg-opacity-10, .badge.bg-secondary.bg-opacity-10');
                    if (statusBadge) {
                        statusBadge.className = 'badge bg-success bg-opacity-10 text-success rounded-pill px-4 py-2 fs-6';
                        statusBadge.innerHTML = '<i class="fas fa-check-circle me-2"></i> Up';
                    }
                } else if (monitorData.status === 'down') {
                    const statusBadge = document.querySelector('.badge.bg-success.bg-opacity-10, .badge.bg-danger.bg-opacity-10, .badge.bg-secondary.bg-opacity-10');
                    if (statusBadge) {
                        statusBadge.className = 'badge bg-danger bg-opacity-10 text-danger rounded-pill px-4 py-2 fs-6';
                        statusBadge.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i> Down';
                    }
                }
                
                // Update last checked time
                if (monitorData.checked_at_timestamp) {
                    const lastCheckedElement = document.querySelector('.text-muted .time-ago');
                    if (lastCheckedElement) {
                        lastCheckedElement.setAttribute('data-timestamp', monitorData.checked_at_timestamp);
                        lastCheckedElement.textContent = formatRelativeTime(monitorData.checked_at_timestamp);
                    }
                }
                
                // Update monitor-specific stats from the response
                if (data.monitor_stats) {
                    updateMonitorStats(data.monitor_stats);
                }
                
                // Add visual feedback
                const cards = document.querySelectorAll('.card');
                cards.forEach(card => {
                    card.classList.add('status-updated');
                    setTimeout(() => card.classList.remove('status-updated'), 500);
                });
                
                // Refresh chart data to show new status (this will NOT overwrite uptime values)
                loadChartData(currentRange);
                
                // Add new heartbeat to table if exists
                if (data.new_heartbeats && data.new_heartbeats.length > 0) {
                    addHeartbeatToTable(data.new_heartbeats[0]);
                }
            }
        } catch (error) {
            console.error('Auto-refresh error:', error);
        } finally {
            isRefreshing = false;
        }
    }

    // Add new heartbeat to the table
    function addHeartbeatToTable(heartbeat) {
        const tbody = document.querySelector('#heartbeatsTable tbody');
        if (!tbody) return;
        
        const statusClass = heartbeat.status === 1 ? 'success' : 'danger';
        const statusIcon = heartbeat.status === 1 ? 'fa-check-circle' : 'fa-exclamation-circle';
        const statusText = heartbeat.status === 1 ? 'UP' : 'DOWN';
        const pingClass = heartbeat.ping < 100 ? 'text-success' : (heartbeat.ping < 300 ? 'text-warning' : 'text-danger');
        
        const newRow = document.createElement('tr');
        newRow.innerHTML = `
            <td class="ps-4">
                <span class="badge bg-${statusClass} bg-opacity-10 text-${statusClass} rounded-pill px-3 py-2">
                    <i class="fas ${statusIcon} me-1"></i> ${statusText}
                </span>
             </td>
             <td>
                <span class="fw-semibold ${pingClass}">
                    ${heartbeat.ping ? heartbeat.ping + 'ms' : '—'}
                </span>
             </td>
             <td>
                <small class="text-muted time-ago" data-timestamp="${Math.floor(Date.now() / 1000)}">
                    Just now
                </small>
             </td>
             <td>
                <small class="text-muted">${heartbeat.message || (heartbeat.status === 1 ? 'Service is operational' : 'Service unreachable')}</small>
             </td>
        `;
        
        tbody.insertBefore(newRow, tbody.firstChild);
        
        // Keep only last 100 rows
        while (tbody.children.length > 100) {
            tbody.removeChild(tbody.lastChild);
        }
        
        // Update the time-ago display
        updateRelativeTimes();
    }

    // Force check button handler
    document.querySelectorAll('.force-check-btn').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            e.preventDefault();
            const form = this.closest('form');
            if (!form) return;
            
            this.classList.add('force-checking');
            const originalHtml = this.innerHTML;
            this.innerHTML = '<i class="fas fa-spinner fa-pulse me-2"></i> Checking...';
            
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Refresh all data
                    await refreshMonitorData();
                    
                    // Show success feedback
                    this.innerHTML = '<i class="fas fa-check me-2"></i> Checked!';
                    setTimeout(() => {
                        this.innerHTML = originalHtml;
                        this.classList.remove('force-checking');
                    }, 2000);
                } else {
                    this.innerHTML = originalHtml;
                    this.classList.remove('force-checking');
                    alert('Check failed: ' + (data.error || 'Unknown error'));
                }
            } catch (error) {
                console.error('Force check error:', error);
                this.innerHTML = originalHtml;
                this.classList.remove('force-checking');
                alert('Check failed. Please try again.');
            }
        });
    });

    // Search functionality for heartbeats table
    const searchInput = document.getElementById('searchHeartbeats');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const table = document.getElementById('heartbeatsTable');
            const tbody = table?.querySelector('tbody');
            if (!tbody) return;
            const rows = tbody.getElementsByTagName('tr');
            for (let row of rows) {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            }
        });
    }

    // Export heartbeats to CSV
    function exportHeartbeats() {
        const rows = document.querySelectorAll('#heartbeatsTable tbody tr');
        const csvRows = [];
        csvRows.push(['Status', 'Response Time (ms)', 'Checked At', 'Message'].join(','));
        for (let row of rows) {
            if (row.style.display !== 'none') {
                const cells = row.querySelectorAll('td');
                if (cells.length >= 4) {
                    const rowData = [
                        cells[0]?.innerText.trim() || '',
                        cells[1]?.innerText.trim() || '',
                        cells[2]?.innerText.trim() || '',
                        cells[3]?.innerText.trim() || ''
                    ];
                    csvRows.push(rowData.map(cell => `"${cell.replace(/"/g, '""')}"`).join(','));
                }
            }
        }
        const blob = new Blob(["\uFEFF" + csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'heartbeats_{{ $monitor->name }}_' + new Date().toISOString().slice(0, 19).replace(/:/g, '-') + '.csv';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        
        // Show toast notification
        const toast = document.createElement('div');
        toast.className = 'alert alert-success shadow-lg border-0 rounded-4 position-fixed bottom-0 end-0 m-3';
        toast.style.zIndex = '9999';
        toast.innerHTML = '<i class="fas fa-check-circle me-2"></i> Export complete!';
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }

    // Start auto-refresh
    function startAutoRefresh() {
        if (autoRefreshInterval) clearInterval(autoRefreshInterval);
        const interval = Math.min({{ $monitor->interval }} * 1000, 30000);
        autoRefreshInterval = setInterval(refreshMonitorData, interval);
    }

    // Event listeners
    document.addEventListener('DOMContentLoaded', function() {
        // Start time updates every second
        setInterval(updateRelativeTimes, 1000);
        
        // Load initial chart
        loadChartData('30');
        
        // Start auto-refresh
        startAutoRefresh();
        
        // Attach click handlers to period buttons
        document.querySelectorAll('.period-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const range = this.dataset.range;
                if (range) changeChartRange(range);
            });
        });
        
        // Refresh on page visibility change
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                refreshMonitorData();
            }
        });
    });

    // Cleanup
    window.addEventListener('beforeunload', function() {
        if (autoRefreshInterval) clearInterval(autoRefreshInterval);
    });
</script>