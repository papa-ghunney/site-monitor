@extends('layouts.app')

@section('title', 'All Monitors - Complete List')
@section('page-title', 'All Monitors')

@section('content')

    <div class="row">
        <div class="col-12">
            <!-- Header with Actions -->
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <div>
                    <h4 class="mb-1 fw-bold">
                        All Monitors
                    </h4>
                    <p class="text-muted mb-0">Complete list of all monitored websites and services</p>
                </div>
                <div class="d-flex gap-2">
                    <button onclick="window.print()" class="btn btn-outline-primary rounded-pill px-3">
                        <i class="fas fa-print me-2"></i> Print
                    </button>
                    <a href="{{ route('monitors.create') }}" class="btn btn-success rounded-pill px-4">
                        <i class="fas fa-plus me-2"></i> Add New Monitor
                    </a>
                </div>
            </div>

            <!-- Statistics Summary -->
            <div class="row g-3 mb-4">
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm text-center p-3">
                        <i class="fas fa-check-circle text-success opacity-75 fs-3 mb-2"></i>
                        <h3 class="mb-0 fw-bold" id="statUp">{{ $stats['up'] ?? 0 }}</h3>
                        <small class="text-muted">Up</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm text-center p-3">
                        <i class="fas fa-exclamation-circle text-danger opacity-75 fs-3 mb-2"></i>
                        <h3 class="mb-0 fw-bold" id="statDown">{{ $stats['down'] ?? 0 }}</h3>
                        <small class="text-muted">Down</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm text-center p-3">
                        <i class="fas fa-question-circle text-warning opacity-75 fs-3 mb-2"></i>
                        <h3 class="mb-0 fw-bold" id="statUnknown">{{ $stats['unknown'] ?? 0 }}</h3>
                        <small class="text-muted">Unknown</small>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="card border-0 shadow-sm text-center p-3">
                        <i class="fas fa-chart-line text-secondary opacity-75 fs-3 mb-2"></i>
                        <h3 class="mb-0 fw-bold" id="statTotal">{{ $stats['total'] ?? $monitors->total() ?? 0 }}</h3>
                        <small class="text-muted">Total Monitors</small>
                    </div>
                </div>
            </div>

            <!-- Search and Filter Bar -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-3">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" id="searchMonitors" class="form-control border-start-0"
                                    placeholder="Search by name, URL, or hostname...">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select id="statusFilter" class="form-select">
                                <option value="all">All Status</option>
                                <option value="up">Up</option>
                                <option value="down">Down</option>
                                <option value="unknown">Unknown</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select id="typeFilter" class="form-select">
                                <option value="all">All Types</option>
                                <option value="http">HTTP/HTTPS</option>
                                <option value="port">Port</option>
                                <option value="ping">Ping</option>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <button id="refreshNowBtn" class="btn btn-primary rounded-pill w-100" title="Refresh now">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Auto-refresh status indicator -->
            <div class="text-end mb-2">
                <small class="text-muted" id="lastRefreshTime">
                    <i class="fas fa-clock me-1"></i> Last updated: just now
                </small>
                <span class="badge bg-success bg-opacity-10 text-success ms-2" id="autoRefreshBadge">
                    <i class="fas fa-sync-alt fa-fw me-1"></i> Auto-refresh: 30s
                </span>
            </div>

            <!-- Monitors Table -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="monitorsTable">
                            <thead class="bg-light">
                                <tr class="border-0">
                                    <th class="ps-4 py-3 border-0">Monitor</th>
                                    <th class="py-3 border-0">Type</th>
                                    <th class="py-3 border-0">Target</th>
                                    <th class="py-3 border-0">Status</th>
                                    <th class="py-3 border-0">Response</th>
                                    <th class="py-3 border-0">Last Checked</th>
                                    <th class="pe-4 py-3 border-0">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($monitors as $monitor)
                                    @php
                                        $heartbeat = $monitor->latestHeartbeat;

                                        // Get status from heartbeat
                                        $statusClass = 'secondary';
                                        $statusText = 'Unknown';
                                        $statusIcon = 'fa-question-circle';
                                        $pingValue = '—';
                                        $responseClass = '';

                                        if ($heartbeat) {
                                            if ($heartbeat->status == 1) {
                                                $statusClass = 'success';
                                                $statusText = 'Up';
                                                $statusIcon = 'fa-check-circle';
                                            } elseif ($heartbeat->status == 0) {
                                                $statusClass = 'danger';
                                                $statusText = 'Down';
                                                $statusIcon = 'fa-exclamation-triangle';
                                            }

                                            if ($heartbeat->ping) {
                                                $pingValue = $heartbeat->ping . 'ms';
                                                $pingMs = (int) $heartbeat->ping;
                                                $responseClass = $pingMs < 100 ? 'text-success' : ($pingMs < 300 ? 'text-warning' : 'text-danger');
                                            }
                                        }

                                        // IMPORTANT: Get the last checked time from the heartbeat, not from monitor
                                        $lastCheckedTimestamp = 0;
                                        $lastCheckedIso = '';
                                        $lastCheckedHuman = 'Never';

                                        if ($heartbeat && $heartbeat->checked_at) {
                                            $lastCheckedTimestamp = $heartbeat->checked_at->timestamp;
                                            $lastCheckedIso = $heartbeat->checked_at->toIso8601String();
                                            $lastCheckedHuman = $heartbeat->checked_at->diffForHumans();
                                        } elseif ($monitor->last_checked_at) {
                                            // Fallback to monitor's last_checked_at
                                            if ($monitor->last_checked_at instanceof \Carbon\Carbon) {
                                                $lastCheckedTimestamp = $monitor->last_checked_at->timestamp;
                                                $lastCheckedIso = $monitor->last_checked_at->toIso8601String();
                                                $lastCheckedHuman = $monitor->last_checked_at->diffForHumans();
                                            }
                                        }

                                        $target = '';
                                        if ($monitor->type == 'http' || $monitor->type == 'https') {
                                            $target = $monitor->url;
                                        } elseif ($monitor->type == 'port') {
                                            $target = $monitor->hostname . ':' . $monitor->port;
                                        } else {
                                            $target = $monitor->hostname;
                                        }
                                    @endphp
                                    <tr class="monitor-row" data-monitor-id="{{ $monitor->id }}"
                                        data-status="{{ strtolower($statusText) }}" data-type="{{ $monitor->type }}">
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="icon-shape rounded-circle bg-light d-flex align-items-center justify-content-center"
                                                    style="width: 40px; height: 40px;">
                                                    <i
                                                        class="fas text-secondary {{ $monitor->type == 'http' || $monitor->type == 'https' ? 'fa-globe' : ($monitor->type == 'port' ? 'fa-plug' : 'fa-microchip') }}"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0 fw-semibold">{{ $monitor->name }}</h6>
                                                    <small class="text-muted">ID: #{{ $monitor->id }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark rounded-pill">
                                                {{ strtoupper($monitor->type) }}
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted">{{ \Illuminate\Support\Str::limit($target, 40) }}</small>
                                        </td>
                                        <td>
                                            <span
                                                class="badge bg-{{ $statusClass }} bg-opacity-10 text-{{ $statusClass }} rounded-pill px-3 py-2 monitor-status">
                                                <i class="fas {{ $statusIcon }} me-1"></i> <span
                                                    class="status-text">{{ $statusText }}</span>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="fw-semibold {{ $responseClass }} monitor-response">
                                                {{ $pingValue }}
                                            </span>
                                        </td>
                                        <td class="monitor-last-checked-cell">
                                            <small class="text-muted">
                                                @if($lastCheckedTimestamp > 0)
                                                    <span class="time-ago" data-timestamp="{{ $lastCheckedTimestamp }}"
                                                        data-time="{{ $lastCheckedIso }}">
                                                        {{ $lastCheckedHuman }}
                                                    </span>
                                                @else
                                                    Never
                                                @endif
                                            </small>
                                        </td>
                                        <td class="pe-4">
                                            <div class="d-flex gap-2">
                                                <a href="{{ route('monitors.show', $monitor) }}"
                                                    class="btn btn-sm btn-outline-info opacity-75 rounded-pill"
                                                    title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('monitors.edit', $monitor) }}"
                                                    class="btn btn-sm btn-outline-success opacity-75 rounded-pill" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill"
                                                    title="Delete" data-bs-toggle="modal"
                                                    data-bs-target="#deleteModal{{ $monitor->id }}">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- Delete Modal -->
                                    <div class="modal fade" id="deleteModal{{ $monitor->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content rounded-4 border-0 shadow-lg">
                                                <div class="modal-header border-0 pt-4 px-4">
                                                    <h5 class="modal-title fw-bold">
                                                        <i class="fas fa-exclamation-triangle text-danger me-2"></i> Delete
                                                        Monitor
                                                    </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body px-4">
                                                    <div class="text-center">
                                                        <i class="fas fa-trash-alt fa-4x text-danger opacity-50 mb-3"></i>
                                                        <p>Delete <strong>{{ $monitor->name }}</strong> permanently?</p>
                                                        <p class="text-muted small">This action cannot be undone. All heartbeat
                                                            history will be deleted.</p>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-0 pb-4 px-4 justify-content-center gap-3">
                                                    <button type="button" class="btn btn-light rounded-pill px-4"
                                                        data-bs-dismiss="modal">Cancel</button>
                                                    <form action="{{ route('monitors.destroy', $monitor) }}" method="POST">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit"
                                                            class="btn btn-danger rounded-pill px-4">Delete</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
                                            <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                            <p class="text-muted mb-0">No monitors configured yet.</p>
                                            <a href="{{ route('monitors.create') }}"
                                                class="btn btn-sm btn-primary mt-3 rounded-pill">
                                                <i class="fas fa-plus me-1"></i> Create First Monitor
                                            </a>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($monitors->hasPages())
                    <div class="card-footer bg-transparent border-top-0 py-3 px-4">
                        {{ $monitors->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script>
        let autoRefreshInterval = null;
        let timeUpdateInterval = null;
        let isUpdating = false;

        // Format relative time in real-time (updates every second)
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

        // Update all relative times in real-time
        function updateRelativeTimes() {
            const timeElements = document.querySelectorAll('.time-ago');
            timeElements.forEach(el => {
                const timestamp = parseInt(el.getAttribute('data-timestamp'));
                if (timestamp && timestamp > 0) {
                    el.textContent = formatRelativeTime(timestamp);
                }
            });
        }

        // Refresh monitor statuses via auto-check
        async function refreshMonitorStatuses() {
            if (isUpdating) return;
            isUpdating = true;

            const refreshBtn = document.getElementById('refreshNowBtn');
            const originalIcon = refreshBtn?.innerHTML;
            if (refreshBtn) {
                refreshBtn.innerHTML = '<i class="fas fa-spinner fa-pulse"></i>';
                refreshBtn.disabled = true;
            }

            try {
                const response = await fetch('{{ route("monitors.auto-check") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ monitor_ids: [] })
                });

                const data = await response.json();

                if (data.success) {
                    updateMonitorTable(data.results);
                    if (data.stats) updateStatistics(data.stats);
                    updateLastRefreshTime();
                }
            } catch (error) {
                console.error('Refresh error:', error);
            } finally {
                isUpdating = false;
                if (refreshBtn) {
                    refreshBtn.innerHTML = originalIcon;
                    refreshBtn.disabled = false;
                }
            }
        }

        // Update monitor table with new data
        function updateMonitorTable(monitors) {
            monitors.forEach(monitor => {
                const row = document.querySelector(`.monitor-row[data-monitor-id="${monitor.id}"]`);
                if (row) {
                    // Update status
                    const statusBadge = row.querySelector('.monitor-status');
                    if (statusBadge) {
                        const statusClass = monitor.status === 'up' ? 'success' : (monitor.status === 'down' ? 'danger' : 'secondary');
                        const statusIcon = monitor.status === 'up' ? 'fa-check-circle' : (monitor.status === 'down' ? 'fa-exclamation-triangle' : 'fa-question-circle');
                        const statusText = monitor.status === 'up' ? 'Up' : (monitor.status === 'down' ? 'Down' : 'Unknown');
                        statusBadge.className = `badge bg-${statusClass} bg-opacity-10 text-${statusClass} rounded-pill px-3 py-2 monitor-status`;
                        statusBadge.innerHTML = `<i class="fas ${statusIcon} me-1"></i> <span class="status-text">${statusText}</span>`;

                        // Update data-status attribute for filtering
                        row.setAttribute('data-status', monitor.status);
                    }

                    // Update response time
                    const responseSpan = row.querySelector('.monitor-response');
                    if (responseSpan && monitor.response_time) {
                        responseSpan.textContent = monitor.response_time;

                        // Update response time color class
                        const responseTimeMs = parseInt(monitor.response_time);
                        if (!isNaN(responseTimeMs)) {
                            responseSpan.className = `fw-semibold monitor-response ${responseTimeMs < 100 ? 'text-success' : (responseTimeMs < 300 ? 'text-warning' : 'text-danger')
                                }`;
                        }
                    }

                    // Update last checked time with new timestamp if available
                    if (monitor.checked_at_timestamp) {
                        const lastCheckedSpan = row.querySelector('.time-ago');
                        if (lastCheckedSpan) {
                            lastCheckedSpan.setAttribute('data-timestamp', monitor.checked_at_timestamp);
                            lastCheckedSpan.textContent = formatRelativeTime(monitor.checked_at_timestamp);
                        }
                    }

                    // Add visual feedback
                    row.classList.add('updating');
                    setTimeout(() => row.classList.remove('updating'), 500);
                }
            });
        }

        // Update statistics
        function updateStatistics(stats) {
            const upEl = document.getElementById('statUp');
            const downEl = document.getElementById('statDown');
            const unknownEl = document.getElementById('statUnknown');
            const totalEl = document.getElementById('statTotal');

            if (upEl && stats.up !== undefined) upEl.textContent = stats.up;
            if (downEl && stats.down !== undefined) downEl.textContent = stats.down;
            if (unknownEl && stats.unknown !== undefined) unknownEl.textContent = stats.unknown;
            if (totalEl && stats.total !== undefined) totalEl.textContent = stats.total;
        }

        // Update last refresh time
        function updateLastRefreshTime() {
            const el = document.getElementById('lastRefreshTime');
            if (el) {
                const now = new Date();
                el.innerHTML = `<i class="fas fa-clock me-1"></i> Last updated: ${now.toLocaleTimeString()}`;
            }
        }

        // Filter monitors
        function filterMonitors() {
            const searchTerm = document.getElementById('searchMonitors')?.value.toLowerCase() || '';
            const statusFilter = document.getElementById('statusFilter')?.value || 'all';
            const typeFilter = document.getElementById('typeFilter')?.value || 'all';

            document.querySelectorAll('.monitor-row').forEach(row => {
                const text = row.textContent.toLowerCase();
                const status = row.getAttribute('data-status') || '';
                const type = row.getAttribute('data-type') || '';

                const matchesSearch = text.includes(searchTerm);
                const matchesStatus = statusFilter === 'all' || status === statusFilter;
                const matchesType = typeFilter === 'all' || type === typeFilter;

                row.style.display = (matchesSearch && matchesStatus && matchesType) ? '' : 'none';
            });
        }

        // Start auto-refresh
        function startAutoRefresh() {
            if (autoRefreshInterval) clearInterval(autoRefreshInterval);
            // Refresh every 30 seconds
            autoRefreshInterval = setInterval(() => {
                if (!document.hidden) refreshMonitorStatuses();
            }, 30000);
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function () {
            // Update relative times every second
            timeUpdateInterval = setInterval(updateRelativeTimes, 1000);

            // Start auto-refresh
            startAutoRefresh();

            // Set up event listeners
            document.getElementById('refreshNowBtn')?.addEventListener('click', refreshMonitorStatuses);
            document.getElementById('searchMonitors')?.addEventListener('keyup', filterMonitors);
            document.getElementById('statusFilter')?.addEventListener('change', filterMonitors);
            document.getElementById('typeFilter')?.addEventListener('change', filterMonitors);

            // Initial refresh
            setTimeout(refreshMonitorStatuses, 1000);
        });

        // Cleanup
        window.addEventListener('beforeunload', function () {
            if (autoRefreshInterval) clearInterval(autoRefreshInterval);
            if (timeUpdateInterval) clearInterval(timeUpdateInterval);
        });
    </script>
@endpush

@push('styles')
    <style>
        .rounded-4 {
            border-radius: 1rem !important;
        }

        .bg-opacity-10 {
            --bs-bg-opacity: 0.1;
        }

        .monitor-row.updating {
            background-color: rgba(13, 110, 253, 0.05);
            transition: background-color 0.3s ease;
        }

        @keyframes statusPulse {
            0% {
                opacity: 0.6;
                transform: scale(1);
            }

            50% {
                opacity: 1;
                transform: scale(1.02);
            }

            100% {
                opacity: 0.6;
                transform: scale(1);
            }
        }

        .status-updated {
            animation: statusPulse 0.5s ease;
        }
    </style>
@endpush