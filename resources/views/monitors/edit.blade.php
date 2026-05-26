@extends('layouts.app')

@section('title', 'Edit Monitor - ' . $monitor->name)
@section('page-title', 'Edit Monitor')

@section('content')

<div class="row">
    <div class="col-12">
        {{-- <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none"><i class="fas fa-home me-1"></i>Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('monitors.index') }}" class="text-decoration-none"><i class="fas fa-server me-1"></i>Monitors</a></li>
                <li class="breadcrumb-item"><a href="{{ route('monitors.show', $monitor) }}" class="text-decoration-none">{{ $monitor->name }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit</li>
            </ol>
        </nav> --}}

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="card-header bg-white border-bottom-0 pt-4 px-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h4 class="mb-1 fw-bold">
                            <i class="fas fa-edit text-primary me-2"></i> Edit Monitor
                        </h4>
                        <p class="text-muted mb-0 small">Update monitor configuration and notification settings</p>
                    </div>
                    <div>
                        <a href="{{ route('monitors.show', $monitor) }}" class="btn btn-outline-secondary rounded-pill px-4">
                            <i class="fas fa-eye me-2"></i> View Monitor
                        </a>
                        <a href="{{ route('monitors.index') }}" class="btn btn-secondary rounded-pill px-4">
                            <i class="fas fa-arrow-left me-2"></i> Back to List
                        </a>
                    </div>
                </div>
            </div>

            <div class="card-body p-4">
                <form method="POST" action="{{ route('monitors.update', $monitor) }}" id="monitorForm">
                    @csrf
                    @method('PUT')

                    <!-- Monitor Type Indicator -->
                    <div class="alert alert-info bg-info bg-opacity-10 border-0 rounded-3 mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <i class="fas fa-info-circle fa-2x text-info"></i>
                            <div>
                                <strong>Monitor Type:</strong> 
                                @if($monitor->type == 'http' || $monitor->type == 'https')
                                    <span class="badge bg-primary ms-2">HTTP/HTTPS</span>
                                    <p class="small mb-0 mt-1">Monitoring a website or API endpoint</p>
                                @elseif($monitor->type == 'port')
                                    <span class="badge bg-success ms-2">Port</span>
                                    <p class="small mb-0 mt-1">Monitoring a TCP port (SSH, MySQL, etc.)</p>
                                @else
                                    <span class="badge bg-warning ms-2">Ping / ICMP</span>
                                    <p class="small mb-0 mt-1">Monitoring a host via ping</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <!-- Basic Information Column -->
                        <div class="col-lg-6">
                            <div class="card border-0 bg-light rounded-4 h-100">
                                <div class="card-body p-4">
                                    <h5 class="mb-3 fw-semibold">
                                        <i class="fas fa-info-circle me-2 text-primary"></i> Basic Information
                                    </h5>

                                    <div class="mb-3">
                                        <label for="name" class="form-label fw-semibold">
                                            Monitor Name <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white border-end-0">
                                                <i class="fas fa-tag text-muted"></i>
                                            </span>
                                            <input type="text" 
                                                   class="form-control border-start-0 @error('name') is-invalid @enderror" 
                                                   id="name" 
                                                   name="name" 
                                                   value="{{ old('name', $monitor->name) }}" 
                                                   placeholder="e.g., Main Website, API Server, Database"
                                                   required>
                                        </div>
                                        @error('name')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Monitor Type</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white border-end-0">
                                                <i class="fas fa-microchip text-muted"></i>
                                            </span>
                                            <input type="text" 
                                                   class="form-control border-start-0 bg-light" 
                                                   value="{{ strtoupper($monitor->type) }}"
                                                   disabled>
                                        </div>
                                        <input type="hidden" name="type" value="{{ $monitor->type }}">
                                    </div>

                                    @if($monitor->type == 'http' || $monitor->type == 'https')
                                        <div class="mb-3">
                                            <label for="url" class="form-label fw-semibold">
                                                URL / Endpoint <span class="text-danger">*</span>
                                            </label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0">
                                                    <i class="fas fa-link text-muted"></i>
                                                </span>
                                                <input type="url" 
                                                       class="form-control border-start-0 @error('url') is-invalid @enderror" 
                                                       id="url" 
                                                       name="url" 
                                                       value="{{ old('url', $monitor->url) }}" 
                                                       placeholder="https://example.com/api/health"
                                                       required>
                                            </div>
                                            @error('url')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="mb-3">
                                             <label for="timeout" class="form-label fw-semibold">
                                                Timeout <span class="text-danger">*</span>
                                            </label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0">
                                                    <i class="fas fa-code text-muted"></i>
                                                </span>
                                                <input type="number" 
                                                       class="form-control border-start-0 @error('timeout') is-invalid @enderror" 
                                                       id="timeout" 
                                                       name="timeout" 
                                                       value="{{ old('timeout', $monitor->timeout ?? 30) }}" 
                                                       placeholder="30">
                                            </div>
                                            @error('timeout')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                            
                                        </div>
                                        <div class="mb-3">
                                            <label for="timeout">Timeout</label>
                                        </div>

                                    @elseif($monitor->type == 'port')
                                        <div class="mb-3">
                                            <label for="hostname" class="form-label fw-semibold">
                                                Hostname / IP <span class="text-danger">*</span>
                                            </label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0">
                                                    <i class="fas fa-network-wired text-muted"></i>
                                                </span>
                                                <input type="text" 
                                                       class="form-control border-start-0 @error('hostname') is-invalid @enderror" 
                                                       id="hostname" 
                                                       name="hostname" 
                                                       value="{{ old('hostname', $monitor->hostname) }}" 
                                                       placeholder="192.168.1.1 or db.example.com"
                                                       required>
                                            </div>
                                            @error('hostname')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="mb-3">
                                            <label for="port" class="form-label fw-semibold">
                                                Port Number <span class="text-danger">*</span>
                                            </label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0">
                                                    <i class="fas fa-plug text-muted"></i>
                                                </span>
                                                <input type="number" 
                                                       class="form-control border-start-0 @error('port') is-invalid @enderror" 
                                                       id="port" 
                                                       name="port" 
                                                       value="{{ old('port', $monitor->port) }}" 
                                                       placeholder="22, 3306, 5432, 443"
                                                       required>
                                            </div>
                                            @error('port')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror>
                                        </div>

                                    @else
                                        <div class="mb-3">
                                            <label for="hostname" class="form-label fw-semibold">
                                                Hostname / IP <span class="text-danger">*</span>
                                            </label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0">
                                                    <i class="fas fa-server text-muted"></i>
                                                </span>
                                                <input type="text" 
                                                       class="form-control border-start-0 @error('hostname') is-invalid @enderror" 
                                                       id="hostname" 
                                                       name="hostname" 
                                                       value="{{ old('hostname', $monitor->hostname) }}" 
                                                       placeholder="8.8.8.8 or google.com"
                                                       required>
                                            </div>
                                            @error('hostname')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    @endif

                                    <div class="mb-3">
                                        <label for="interval" class="form-label fw-semibold">
                                            Check Interval <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-white border-end-0">
                                                <i class="fas fa-clock text-muted"></i>
                                            </span>
                                            <input type="number" 
                                                   class="form-control border-start-0 @error('interval') is-invalid @enderror" 
                                                   id="interval" 
                                                   name="interval" 
                                                   value="{{ old('interval', $monitor->interval ?? 60) }}" 
                                                   step="1" 
                                                   min="10"
                                                   required>
                                            <span class="input-group-text">seconds</span>
                                        </div>
                                        @error('interval')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Notification Settings Column -->
                        <div class="col-lg-6">
                            <div class="card border-0 bg-light rounded-4 h-100">
                                <div class="card-body p-4">
                                    <h5 class="mb-3 fw-semibold">
                                        <i class="fas fa-bell me-2 text-primary"></i> Notification Settings
                                    </h5>
                                    
                                    <div class="alert alert-secondary bg-white border-0 rounded-3 mb-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="fas fa-info-circle text-info"></i>
                                            <small class="text-muted">Notifications will be sent through global channels configured in Settings.</small>
                                        </div>
                                    </div>

                                    <!-- Notify on Down -->
                                    <div class="mb-4 p-3 bg-white rounded-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <label class="fw-semibold mb-0">
                                                    <i class="fas fa-exclamation-circle text-danger me-2"></i> 
                                                    Notify when monitor goes DOWN
                                                </label>
                                                <p class="small text-muted mb-0 mt-1">Get instant alerts when your service becomes unavailable</p>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" 
                                                       type="checkbox" 
                                                       id="notify_on_down" 
                                                       name="notify_on_down" 
                                                       value="1"
                                                       {{ old('notify_on_down', $monitor->notify_on_down ?? true) ? 'checked' : '' }}
                                                       style="width: 2.5em; height: 1.25em;">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Notify on Recovery -->
                                    <div class="mb-4 p-3 bg-white rounded-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <label class="fw-semibold mb-0">
                                                    <i class="fas fa-check-circle text-success me-2"></i> 
                                                    Notify when monitor RECOVERS
                                                </label>
                                                <p class="small text-muted mb-0 mt-1">Get notified when service returns to operational state</p>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" 
                                                       type="checkbox" 
                                                       id="notify_on_recovery" 
                                                       name="notify_on_recovery" 
                                                       value="1"
                                                       {{ old('notify_on_recovery', $monitor->notify_on_recovery ?? true) ? 'checked' : '' }}
                                                       style="width: 2.5em; height: 1.25em;">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Certificate Expiry Notifications (for HTTPS monitors) -->
                                    @if($monitor->type == 'http' || $monitor->type == 'https')
                                    <div class="mb-4 p-3 bg-white rounded-3">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div>
                                                <label class="fw-semibold mb-0">
                                                    <i class="fas fa-lock text-warning me-2"></i> 
                                                    Notify on SSL Certificate Expiry
                                                </label>
                                                <p class="small text-muted mb-0 mt-1">Alert before SSL certificate expires</p>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" 
                                                       type="checkbox" 
                                                       id="notify_on_certificate_expiry" 
                                                       name="notify_on_certificate_expiry" 
                                                       value="1"
                                                       {{ old('notify_on_certificate_expiry', $monitor->notify_on_certificate_expiry ?? false) ? 'checked' : '' }}
                                                       style="width: 2.5em; height: 1.25em;">
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-12">
                                                <label class="form-label small fw-semibold">Days before expiry to notify</label>
                                                <select class="form-select form-select-sm" name="certificate_expiry_days" id="certificate_expiry_days" {{ !($monitor->notify_on_certificate_expiry ?? false) ? 'disabled' : '' }}>
                                                    <option value="7" {{ old('certificate_expiry_days', $monitor->certificate_expiry_days ?? 14) == 7 ? 'selected' : '' }}>7 days before</option>
                                                    <option value="14" {{ old('certificate_expiry_days', $monitor->certificate_expiry_days ?? 14) == 14 ? 'selected' : '' }}>14 days before</option>
                                                    <option value="30" {{ old('certificate_expiry_days', $monitor->certificate_expiry_days ?? 14) == 30 ? 'selected' : '' }}>30 days before</option>
                                                    <option value="45" {{ old('certificate_expiry_days', $monitor->certificate_expiry_days ?? 14) == 45 ? 'selected' : '' }}>45 days before</option>
                                                    <option value="60" {{ old('certificate_expiry_days', $monitor->certificate_expiry_days ?? 14) == 60 ? 'selected' : '' }}>60 days before</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    @endif

                                    <!-- Global Channels Info -->
                                    <div class="alert alert-primary border-0 rounded-3 mt-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <i class="fas fa-globe mt-1"></i>
                                            <div>
                                                <small class="fw-semibold">Global Notification Channels</small>
                                                <p class="small mb-0 text-muted">Configure email, Slack, webhook, or Telegram channels in <a href="{{ route('settings.notifications') }}" class="text-decoration-none">Settings → Notifications</a></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Description Column - Full Width -->
                        <div class="col-12">
                            <div class="card border-0 bg-light rounded-4">
                                <div class="card-body p-4">
                                    <h5 class="mb-3 fw-semibold">
                                        <i class="fas fa-align-left me-2 text-primary"></i> Description (Optional)
                                    </h5>
                                    <textarea class="form-control @error('description') is-invalid @enderror" 
                                              id="description" 
                                              name="description" 
                                              rows="4" 
                                              placeholder="Add notes about this monitor, its purpose, or maintenance info...">{{ old('description', $monitor->description) }}</textarea>
                                    @error('description')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                        <div>
                            <button type="button" class="btn btn-danger rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                <i class="fas fa-trash-alt me-2"></i> Delete Monitor
                            </button>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('monitors.index') }}" class="btn btn-light rounded-pill px-4">
                                <i class="fas fa-times me-2"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary rounded-pill px-5">
                                <i class="fas fa-save me-2"></i> Update Monitor
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-0 pt-4 px-4">
                <h5 class="modal-title fw-bold" id="deleteModalLabel">
                    <i class="fas fa-exclamation-triangle text-danger me-2"></i> Delete Monitor
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body px-4">
                <div class="text-center mb-3">
                    <i class="fas fa-trash-alt fa-4x text-danger opacity-50 mb-3"></i>
                    <p class="mb-2">Are you sure you want to delete <strong>{{ $monitor->name }}</strong>?</p>
                    <p class="text-muted small mb-0">This action cannot be undone. All monitoring history for this monitor will be permanently deleted.</p>
                </div>
            </div>
            <div class="modal-footer border-0 pb-4 px-4 justify-content-center gap-3">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i> Cancel
                </button>
                <form method="POST" action="{{ route('monitors.destroy', $monitor) }}" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger rounded-pill px-4">
                        <i class="fas fa-trash-alt me-2"></i> Yes, Delete
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // Toggle certificate expiry days dropdown
    document.getElementById('notify_on_certificate_expiry')?.addEventListener('change', function() {
        const daysSelect = document.getElementById('certificate_expiry_days');
        if (daysSelect) {
            daysSelect.disabled = !this.checked;
        }
    });

    // Form validation
    document.getElementById('monitorForm')?.addEventListener('submit', function(e) {
        const name = document.getElementById('name');
        if (name && !name.value.trim()) {
            e.preventDefault();
            name.classList.add('is-invalid');
            alert('Please enter a monitor name');
            name.focus();
            return false;
        }
        
        @if($monitor->type == 'http' || $monitor->type == 'https')
            const url = document.getElementById('url');
            if (url && !url.value.trim()) {
                e.preventDefault();
                url.classList.add('is-invalid');
                alert('Please enter a valid URL');
                url.focus();
                return false;
            }
        @elseif($monitor->type == 'port')
            const hostname = document.getElementById('hostname');
            const port = document.getElementById('port');
            if (hostname && !hostname.value.trim()) {
                e.preventDefault();
                hostname.classList.add('is-invalid');
                alert('Please enter a hostname');
                hostname.focus();
                return false;
            }
            if (port && (!port.value || port.value < 1 || port.value > 65535)) {
                e.preventDefault();
                port.classList.add('is-invalid');
                alert('Please enter a valid port number (1-65535)');
                port.focus();
                return false;
            }
        @else
            const hostname = document.getElementById('hostname');
            if (hostname && !hostname.value.trim()) {
                e.preventDefault();
                hostname.classList.add('is-invalid');
                alert('Please enter a hostname or IP address');
                hostname.focus();
                return false;
            }
        @endif
    });

    // Remove invalid class on input
    document.querySelectorAll('input, textarea, select').forEach(input => {
        input.addEventListener('input', function() {
            this.classList.remove('is-invalid');
        });
    });
</script>
@endpush

@push('styles')
<style>
    .form-control:focus, .input-group-text:focus {
        box-shadow: none;
        border-color: #3b82f6;
    }
    .form-switch .form-check-input:checked {
        background-color: #3b82f6;
        border-color: #3b82f6;
    }
    .bg-opacity-10 {
        --bs-bg-opacity: 0.1;
    }
    .rounded-4 {
        border-radius: 1rem !important;
    }
    .btn-primary {
        background: #3b82f6;
        border: none;
    }
    .btn-primary:hover {
        background: #2563eb;
        transform: translateY(-1px);
    }
    .btn-light:hover {
        background: #f1f5f9;
    }
</style>
@endpush