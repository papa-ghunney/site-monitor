@extends('layouts.app')

@section('title', $statusPage->title)

@section('content')
    <div class="card">
        <div class="card-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0">{{ $statusPage->title }}</h4>
                    @if($statusPage->description)
                        <p class="text-muted mb-0 mt-2">{{ $statusPage->description }}</p>
                    @endif
                </div>
                <div class="btn-group">
                    <a href="{{ route('status-pages.edit', $statusPage->slug) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-edit"></i> Edit
                    </a>
                    <a href="{{ url('/status/' . $statusPage->slug) }}" target="_blank"
                        class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-external-link-alt"></i> View Public Page
                    </a>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>
                To add monitors to this status page, edit the status page settings from the public page.
            </div>

            <h5>Groups</h5>
            @forelse($groups as $group)
                <div class="card mb-3">
                    <div class="card-header">
                        <strong>{{ $group->name }}</strong>
                    </div>
                    <div class="card-body">
                        @if($group->monitors->count() > 0)
                            <ul class="list-group">
                                @foreach($group->monitors as $monitor)
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        {{ $monitor->name }}
                                        @php
                                            $heartbeat = $monitor->latestHeartbeat;
                                            $statusClass = $heartbeat && $heartbeat->status == 1 ? 'success' : 'danger';
                                            $statusText = $heartbeat && $heartbeat->status == 1 ? 'Up' : 'Down';
                                        @endphp
                                        <span class="badge bg-{{ $statusClass }}">{{ $statusText }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-muted mb-0">No monitors in this group.</p>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-muted">No groups created yet.</p>
            @endforelse

            @if($maintenances->count() > 0)
                <h5 class="mt-4">Active Maintenance</h5>
                @foreach($maintenances as $maintenance)
                    <div class="alert alert-warning">
                        <i class="fas fa-tools me-2"></i>
                        <strong>{{ $maintenance->title }}</strong>
                        <p class="mb-0 small">{{ $maintenance->description }}</p>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
@endsection