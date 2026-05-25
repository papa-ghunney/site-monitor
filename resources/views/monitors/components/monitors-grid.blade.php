@forelse($monitors as $monitor)
    @php
        $heartbeat = $monitor->latestHeartbeat;
        $statusClass = $heartbeat && $heartbeat->status == 1 ? 'success' : 'danger';
        $statusText = $heartbeat && $heartbeat->status == 1 ? 'Operational' : 'Down';
        $statusIcon = $heartbeat && $heartbeat->status == 1 ? 'fa-check-circle' : 'fa-exclamation-triangle';
        if (!$heartbeat) {
            $statusClass = 'secondary';
            $statusText = 'Unknown';
            $statusIcon = 'fa-question-circle';
        }
        $pingValue = $heartbeat && $heartbeat->ping ? $heartbeat->ping . 'ms' : '—';
    @endphp
    <div class="col-lg-6 col-xl-4 monitor-card" data-monitor-id="{{ $monitor->id }}">
        <div class="card border-0 shadow-sm rounded-4 h-100 overflow-hidden hover-lift">
            <div class="position-relative">
                <div class="status-bar bg-{{ $statusClass }}" style="height: 4px;"></div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="icon-circle bg-{{ $statusClass }} bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center"
                                style="width: 52px; height: 52px;">
                                <i
                                    class="fas {{ $monitor->type == 'http' || $monitor->type == 'https' ? 'fa-globe' : ($monitor->type == 'port' ? 'fa-plug' : 'fa-microchip') }} fa-xl text-{{ $statusClass }}"></i>
                            </div>
                            <div>
                                <h5 class="mb-1 fw-bold">{{ $monitor->name }}</h5>
                                <span
                                    class="badge bg-{{ $statusClass }} bg-opacity-10 text-{{ $statusClass }} rounded-pill px-3 py-1">
                                    <i class="fas {{ $statusIcon }} me-1"></i> {{ $statusText }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex align-items-center gap-2 text-muted mb-2">
                            <i class="fas fa-link fa-sm"></i>
                            <small class="text-truncate">
                                @if($monitor->type == 'http' || $monitor->type == 'https')
                                    {{ \Illuminate\Support\Str::limit($monitor->url, 40) }}
                                @elseif($monitor->type == 'port')
                                    {{ $monitor->hostname }}:{{ $monitor->port }}
                                @else
                                    {{ $monitor->hostname }}
                                @endif
                            </small>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center gap-3">
                                <div>
                                    <i class="fas fa-chart-line text-muted fa-sm"></i>
                                    <span class="small fw-semibold ms-1">{{ $pingValue }}</span>
                                </div>
                                <div>
                                    <i class="fas fa-clock text-muted fa-sm"></i>
                                    <span class="small ms-1">{{ $monitor->interval ?? 5 }} min</span>
                                </div>
                            </div>
                            <div>
                                <span class="badge bg-light text-dark rounded-pill">
                                    <i class="fas fa-tag me-1"></i> {{ strtoupper($monitor->type) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    @if($heartbeat)
                        <div class="small text-muted mb-3">
                            <i class="far fa-calendar-alt me-1"></i> Last check: {{ $heartbeat->checked_at->diffForHumans() }}
                        </div>
                    @else
                        <div class="small text-muted mb-3">
                            <i class="fas fa-spinner fa-pulse me-1"></i> Waiting for first check...
                        </div>
                    @endif

                    <div class="d-flex gap-2 mt-3 pt-2 border-top">
                        <a href="{{ route('monitors.show', $monitor) }}"
                            class="btn btn-sm btn-outline-primary rounded-pill flex-grow-1">
                            <i class="fas fa-eye me-1"></i> View
                        </a>
                        <a href="{{ route('monitors.edit', $monitor) }}"
                            class="btn btn-sm btn-outline-warning rounded-pill flex-grow-1">
                            <i class="fas fa-edit me-1"></i> Edit
                        </a>
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill flex-grow-1"
                            data-bs-toggle="modal" data-bs-target="#deleteModal{{ $monitor->id }}">
                            <i class="fas fa-trash-alt me-1"></i> Delete
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal fade" id="deleteModal{{ $monitor->id }}" tabindex="-1" aria-hidden="true">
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
                        <p class="text-muted small">This action cannot be undone.</p>
                    </div>
                </div>
                <div class="modal-footer border-0 pb-4 px-4 justify-content-center gap-3">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <form action="{{ route('monitors.destroy', $monitor) }}" method="POST" class="delete-form"
                        data-monitor-id="{{ $monitor->id }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger rounded-pill px-4">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@empty
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center py-5">
                <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                <h5>No Monitors Found</h5>
                <a href="{{ route('monitors.create') }}" class="btn btn-primary rounded-pill mt-3">
                    <i class="fas fa-plus-circle me-2"></i> Add Monitor
                </a>
            </div>
        </div>
    </div>
@endforelse