@extends('layouts.app')

@section('title', 'Certificate Report')

@section('content')
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <h5 class="card-title">Valid Certificates</h5>
                    <h2 class="mb-0">{{ $valid->count() }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-warning text-dark">
                <div class="card-body">
                    <h5 class="card-title">Expiring Soon (≤7 days)</h5>
                    <h2 class="mb-0">{{ $expiringSoon->count() }}</h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <h5 class="card-title">Expired</h5>
                    <h2 class="mb-0">{{ $expired->count() }}</h2>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-lock me-2"></i>
                SSL/TLS Certificate Status
            </h5>
            <a href="{{ route('reports.export', ['type' => 'certificate', 'format' => 'csv']) }}"
                class="btn btn-sm btn-outline-secondary">
                <i class="fas fa-download me-1"></i> Export CSV
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Monitor</th>
                            <th>URL</th>
                            <th>Issuer</th>
                            <th>Valid To</th>
                            <th>Days Remaining</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($certificates as $cert)
                            <tr>
                                <td>
                                    <a href="{{ route('monitors.show', $cert->monitor) }}" class="text-decoration-none">
                                        {{ $cert->monitor->name }}
                                    </a>
                                </td>
                                <td class="text-muted">{{ Str::limit($cert->monitor->url ?? 'N/A', 50) }}</td>
                                <td class="text-muted">{{ Str::limit($cert->issuer ?? 'N/A', 40) }}</td>
                                <td>{{ $cert->valid_to ? $cert->valid_to->format('Y-m-d') : 'N/A' }}</td>
                                <td>
                                    @if($cert->days_remaining)
                                        @if($cert->days_remaining <= 0)
                                            <span class="text-danger">Expired</span>
                                        @elseif($cert->days_remaining <= 7)
                                            <span class="text-warning fw-bold">{{ $cert->days_remaining }} days</span>
                                        @else
                                            <span class="text-success">{{ $cert->days_remaining }} days</span>
                                        @endif
                                    @else
                                        N/A
                                    @endif
                                </td>
                                <td>
                                    @if($cert->isExpired())
                                        <span class="badge bg-danger">Expired</span>
                                    @elseif($cert->isExpiringSoon())
                                        <span class="badge bg-warning">Expiring Soon</span>
                                    @else
                                        <span class="badge bg-success">Valid</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="fas fa-lock fa-2x text-muted mb-2 d-block"></i>
                                    <p class="text-muted mb-0">No certificate data available.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection