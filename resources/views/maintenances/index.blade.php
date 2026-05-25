@extends('layouts.app')

@section('title', 'Maintenance')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-tools me-2"></i>
                Maintenance Windows
            </h5>
            <a href="{{ route('maintenances.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus me-2"></i> Schedule Maintenance
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                            <th>Monitors</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($maintenances as $maintenance)
                            <tr>
                                <td>{{ $maintenance->title }}</td>
                                <td>{{ $maintenance->start_date->format('Y-m-d H:i') }}</td>
                                <td>{{ $maintenance->end_date->format('Y-m-d H:i') }}</td>
                                <td>
                                    @if($maintenance->active && now()->between($maintenance->start_date, $maintenance->end_date))
                                        <span class="badge bg-warning">Active</span>
                                    @elseif($maintenance->active && now()->lt($maintenance->start_date))
                                        <span class="badge bg-info">Scheduled</span>
                                    @elseif($maintenance->active && now()->gt($maintenance->end_date))
                                        <span class="badge bg-secondary">Completed</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td>{{ $maintenance->monitors->count() }}</td>
                                <td>
                                    <form action="{{ route('maintenances.destroy', $maintenance) }}" method="POST"
                                        class="d-inline" onsubmit="return confirm('Delete this maintenance window?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <i class="fas fa-tools fa-2x text-muted mb-2 d-block"></i>
                                    <p class="text-muted mb-0">No maintenance windows scheduled.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection