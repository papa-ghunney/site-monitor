@extends('layouts.app')

@section('title', 'Add Monitor')

@section('page-title', 'Add New Monitor')
@section('content')

    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- Modern card with gradient header -->
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="card-header text-white p-4 border-0" style="background-color: #58c08e;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-white bg-opacity-20 p-3">
                            <i class="fas fa-plus fa-2x text-secondary"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-bold text-white">Create New Monitor</h4>
                            <p class="text-secondary-50 mb-0 small">Configure endpoint monitoring settings</p>
                        </div>
                    </div>
                </div>

                <div class="card-body p-4">
                    <form action="{{ route('monitors.store') }}" method="POST" id="monitorForm">
                        @csrf

                        <!-- Monitor Name with icon -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">
                                 Monitor Name <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                {{-- <span class="input-group-text bg-light border-end-0">
                                    <i class="fas fa-microchip text-muted"></i>
                                </span> --}}
                                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror border-start-0" 
                                       value="{{ old('name') }}" placeholder="e.g., Main Website API" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <small class="text-muted">Give your monitor a descriptive name for easy identification</small>
                        </div>

                        <!-- Monitor Type with icons -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">
                                Monitor Type <span class="text-danger">*</span>
                            </label>
                            <select name="type" id="type" class="form-select @error('type') is-invalid @enderror" required>
                                <option value="">— Select Monitoring Type —</option>
                                <option value="http" {{ old('type') == 'http' ? 'selected' : '' }}>HTTP/HTTPS (Website/API)</option>
                                <option value="port" {{ old('type') == 'port' ? 'selected' : '' }}>TCP Port (Database, SSH, etc.)</option>
                                <option value="ping" {{ old('type') == 'ping' ? 'selected' : '' }}>ICMP Ping (Network Reachability)</option>
                            </select>
                            @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <!-- Dynamic Fields Container -->
                        <div id="urlField" class="mb-4" style="display: none;">
                            <label class="form-label fw-semibold">
                                <i class="fas fa-link me-2 text-secondary"></i> Full URL <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="fas fa-globe"></i>
                                </span>
                                <input type="url" name="url" id="url" class="form-control" value="{{ old('url') }}" 
                                       placeholder="https://yourdomain.com/api/health">
                            </div>
                            <small class="text-muted">Include protocol (http:// or https://)</small>
                        </div>

                        <div id="hostnameField" class="mb-4" style="display: none;">
                            <label class="form-label fw-semibold">
                                <i class="fas fa-network-wired me-2 text-secondary"></i> Hostname / IP Address <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="fas fa-server"></i>
                                </span>
                                <input type="text" name="hostname" id="hostname" class="form-control" value="{{ old('hostname') }}" 
                                       placeholder="example.com or 192.168.1.1">
                            </div>
                        </div>

                        <div id="portField" class="mb-4" style="display: none;">
                            <label class="form-label fw-semibold">
                                <i class="fas fa-plug me-2 text-secondary"></i> Port Number <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="fas fa-hashtag"></i>
                                </span>
                                <input type="number" name="port" id="port" class="form-control" value="{{ old('port') }}" 
                                       placeholder="80, 443, 3306, 22">
                            </div>
                            <small class="text-muted">Common ports: 80 (HTTP), 443 (HTTPS), 3306 (MySQL), 22 (SSH)</small>
                        </div>

                        <!-- Interval & Timeout Row -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    Check Interval
                                </label>
                                <div class="input-group">
                                    <input type="number" name="interval" class="form-control" value="{{ old('interval', 60) }}" min="10">
                                    <span class="input-group-text bg-light">seconds</span>
                                </div>
                                <small class="text-muted">How often to check this monitor</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">
                                    <i class="fas fa-stopwatch me-2 text-secondary"></i> Timeout
                                </label>
                                <div class="input-group">
                                    <input type="number" name="timeout" class="form-control" value="{{ old('timeout', 30) }}" min="1">
                                    <span class="input-group-text bg-light">seconds</span>
                                </div>
                                <small class="text-muted">Maximum wait time for response</small>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="mb-4">
                            <label class="form-label fw-semibold">
                               Description
                            </label>
                            <textarea name="description" class="form-control @error('description') is-invalid @enderror" 
                                      rows="3" placeholder="Optional: Add notes about this monitor...">{{ old('description') }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <!-- Active Toggle Switch (modern) -->
                        <div class="mb-4 p-3 bg-light rounded-4">
                            <div class="form-check form-switch">
                                <input type="checkbox" name="active" class="form-check-input" value="1" id="activeSwitch" {{ old('active', true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="activeSwitch">
                                    <i class="fas fa-play-circle text-success me-2"></i> Active Monitoring
                                </label>
                                <p class="small text-muted mb-0 mt-1 ms-4">When enabled, monitoring will start immediately after creation</p>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary rounded-pill px-4">
                                <i class="fas fa-arrow-left me-2"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-success rounded-pill px-5 shadow-sm">
                                <i class="fas fa-save me-2"></i> Create Monitor
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Help Card -->
            <div class="mt-4 alert opacity-75 alert-info border-0 rounded-4 d-flex align-items-start gap-3">
                <i class="fas fa-lightbulb fa-2x text-info"></i>
                <div>
                    <strong class="d-block mb-1">Need help choosing a monitor type?</strong>
                    <small class="text-muted">
                        • <strong>HTTP/HTTPS:</strong> Best for websites, APIs, and web services. Checks HTTP status codes and response times.<br>
                        • <strong>TCP Port:</strong> Monitor database ports (MySQL, PostgreSQL), SSH, SMTP, or any custom TCP service.<br>
                        • <strong>Ping:</strong> Basic network reachability using ICMP packets — ideal for servers and network devices.
                    </small>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            const typeSelect = document.getElementById('type');
            const urlField = document.getElementById('urlField');
            const hostnameField = document.getElementById('hostnameField');
            const portField = document.getElementById('portField');
            const urlInput = document.getElementById('url');
            const hostnameInput = document.getElementById('hostname');
            const portInput = document.getElementById('port');

            function toggleFields() {
                const type = typeSelect.value;

                // Hide all dynamic fields first
                urlField.style.display = 'none';
                hostnameField.style.display = 'none';
                portField.style.display = 'none';

                // Remove required attributes
                urlInput.required = false;
                hostnameInput.required = false;
                portInput.required = false;

                // Show and set required based on type
                if (type === 'http' || type === 'https') {
                    urlField.style.display = 'block';
                    urlInput.required = true;
                } else if (type === 'ping') {
                    hostnameField.style.display = 'block';
                    hostnameInput.required = true;
                } else if (type === 'port') {
                    hostnameField.style.display = 'block';
                    portField.style.display = 'block';
                    hostnameInput.required = true;
                    portInput.required = true;
                }
            }

            // Initial trigger
            typeSelect.addEventListener('change', toggleFields);
            toggleFields();

            // Optional: Add smooth animation on field visibility
            const fields = [urlField, hostnameField, portField];
            function animateField(field, show) {
                if (show) {
                    field.style.display = 'block';
                    field.style.opacity = '0';
                    field.style.transform = 'translateY(-10px)';
                    setTimeout(() => {
                        field.style.transition = 'all 0.2s ease';
                        field.style.opacity = '1';
                        field.style.transform = 'translateY(0)';
                    }, 10);
                } else {
                    field.style.transition = 'all 0.2s ease';
                    field.style.opacity = '0';
                    field.style.transform = 'translateY(-10px)';
                    setTimeout(() => {
                        field.style.display = 'none';
                    }, 150);
                }
            }

            // Override toggleFields with animation (optional enhancement)
            const originalToggle = toggleFields;
            window.toggleFieldsAnimated = function() {
                const type = typeSelect.value;

                urlField.style.transition = '';
                hostnameField.style.transition = '';
                portField.style.transition = '';

                if (type === 'http' || type === 'https') {
                    urlField.style.display = 'block';
                    hostnameField.style.display = 'none';
                    portField.style.display = 'none';
                    urlInput.required = true;
                    hostnameInput.required = false;
                    portInput.required = false;
                } else if (type === 'ping') {
                    urlField.style.display = 'none';
                    hostnameField.style.display = 'block';
                    portField.style.display = 'none';
                    urlInput.required = false;
                    hostnameInput.required = true;
                    portInput.required = false;
                } else if (type === 'port') {
                    urlField.style.display = 'none';
                    hostnameField.style.display = 'block';
                    portField.style.display = 'block';
                    urlInput.required = false;
                    hostnameInput.required = true;
                    portInput.required = true;
                } else {
                    urlField.style.display = 'none';
                    hostnameField.style.display = 'none';
                    portField.style.display = 'none';
                    urlInput.required = false;
                    hostnameInput.required = false;
                    portInput.required = false;
                }
            };

            // Keep using original for simplicity, but add smooth class
            typeSelect.addEventListener('change', () => {
                setTimeout(() => {
                    const type = typeSelect.value;
                    if (type === 'http') urlField.classList.add('fade-in');
                }, 50);
            });
        </script>

        <style>
            .bg-gradient-primary {
                background: linear-gradient(to right, #00c362 0%, #00c362 100%);
               
            }
            .bg-white.bg-opacity-20 {
                background-color: rgba(255, 255, 255, 0.2);
            }
            .rounded-4 {
                border-radius: 1rem !important;
            }
            .form-control:focus, .form-select:focus {
                border-color: #3b82f6;
                box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
            }
            .input-group-text {
                background-color: #ffffff;
            }
            .form-switch .form-check-input {
                width: 2.5em;
                height: 1.25em;
            }
            .form-switch .form-check-input:checked {
                background-color: #10b981;
                border-color: #10b981;
            }
            .fade-in {
                animation: fadeIn 0.3s ease-out;
            }
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(-8px); }
                to { opacity: 1; transform: translateY(0); }
            }
        </style>
    @endpush

@endsection