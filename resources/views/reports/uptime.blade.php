@extends('layouts.app')

@section('title', 'Uptime Report')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-chart-line me-2"></i>
                Uptime Report (Last {{ $days }} Days)
            </h5>
            <div class="btn-group">
                <a href="{{ route('reports.export', ['type' => 'uptime', 'format' => 'csv']) }}"
                    class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-download me-1"></i> Export CSV
                </a>
                <a href="{{ route('reports.export', ['type' => 'uptime', 'format' => 'json']) }}"
                    class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-code me-1"></i> Export JSON
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Monitor Name</th>
                            <th>Type</th>
                            <th>Uptime</th>
                            <th>Avg Response</th>
                            <th>Current Status</th>
                            <th>Cert Expiry</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($report as $item)
                            <tr>
                                <td>
                                    <a href="{{ route('monitors.show', $item['id']) }}" class="text-decoration-none">
                                        {{ $item['name'] }}
                                    </a>
                                </td>
                                <td><span class="badge bg-secondary">{{ strtoupper($item['type']) }}</span></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span>{{ $item['uptime'] }}%</span>
                                        <div class="progress flex-grow-1" style="width: 100px; height: 6px;">
                                            <div class="progress-bar bg-success" role="progressbar"
                                                style="width: {{ $item['uptime'] }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $item['avg_response'] ? round($item['avg_response'], 2) . 'ms' : 'N/A' }}</td>
                                <td>
                                    @php
                                        $statusClass = match ($item['current_status']) {
                                            'Up' => 'success',
                                            'Down' => 'danger',
                                            'Maintenance' => 'warning',
                                            default => 'secondary'
                                        };
                                    @endphp
                                    <span class="badge bg-{{ $statusClass }}">{{ $item['current_status'] }}</span>
                                </td>
                                <td>
                                    @if($item['certificate_expiry'])
                                        {{ \Carbon\Carbon::parse($item['certificate_expiry'])->format('Y-m-d') }}
                                    @else
                                        N/A
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="fas fa-chart-line fa-2x text-muted mb-2 d-block"></i>
                                    <p class="text-muted mb-0">No data available.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection