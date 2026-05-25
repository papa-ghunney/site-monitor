@extends('layouts.app')

@section('title', 'Notification Settings')
@section('page-title', 'Notification Settings')

@section('content')

    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1 fw-bold">
                        <i class="fas fa-bell me-2 text-primary"></i> Notification Channels
                    </h4>
                    <p class="text-muted mb-0">Configure how you receive alerts from your monitors</p>
                </div>
                <a href="{{ route('notification-channels.create') }}" class="btn btn-primary rounded-pill px-4">
                    <i class="fas fa-plus me-2"></i> Add Channel
                </a>
            </div>

            <!-- Info Alert -->
            <div class="alert alert-info border-0 rounded-4 mb-4">
                <div class="d-flex align-items-center gap-3">
                    <i class="fas fa-info-circle fa-2x"></i>
                    <div>
                        <strong>How notifications work:</strong>
                        <p class="mb-0 small">Each monitor has its own notification settings. When a monitor goes down or
                            recovers,
                            notifications will be sent through all active channels configured below.</p>
                    </div>
                </div>
            </div>

            <!-- Notification Channels List -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-transparent border-bottom-0 pt-4 px-4">
                    <h5 class="mb-0 fw-bold">
                        <i class="fas fa-globe me-2 text-primary"></i> Global Notification Channels
                    </h5>
                    <p class="text-muted small mb-0">These channels will receive alerts from all monitors that have
                        notifications enabled</p>
                </div>
                <div class="card-body p-0">
                    @if($channels->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light">
                                    <tr>
                                        <th class="ps-4 py-3">Name</th>
                                        <th class="py-3">Type</th>
                                        <th class="py-3">Configuration</th>
                                        <th class="py-3">Status</th>
                                        <th class="pe-4 py-3">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($channels as $channel)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="d-flex align-items-center gap-2">
                                                    <i
                                                        class="fas {{ $channel->type == 'email' ? 'fa-envelope' : ($channel->type == 'slack' ? 'fa-slack' : ($channel->type == 'telegram' ? 'fa-telegram' : 'fa-webhook')) }} text-primary"></i>
                                                    <span class="fw-semibold">{{ $channel->name }}</span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark rounded-pill">
                                                    {{ strtoupper($channel->type) }}
                                                </span>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    @if($channel->type == 'email')
                                                        {{ $channel->config['emails'] ?? 'N/A' }}
                                                    @elseif($channel->type == 'slack')
                                                        {{ \Illuminate\Support\Str::limit($channel->config['webhook_url'] ?? 'N/A', 30) }}
                                                    @elseif($channel->type == 'telegram')
                                                        Chat ID: {{ $channel->config['chat_id'] ?? 'N/A' }}
                                                    @else
                                                        {{ \Illuminate\Support\Str::limit($channel->config['webhook_url'] ?? 'N/A', 30) }}
                                                    @endif
                                                </small>
                                            </td>
                                            <td>
                                                @if($channel->is_active)
                                                    <span class="badge bg-success bg-opacity-10 text-success rounded-pill">
                                                        <i class="fas fa-check-circle me-1"></i> Active
                                                    </span>
                                                @else
                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill">
                                                        <i class="fas fa-pause me-1"></i> Inactive
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="pe-4">
                                                <div class="d-flex gap-2">
                                                    <button type="button" class="btn btn-sm btn-outline-info rounded-pill"
                                                        data-bs-toggle="modal" data-bs-target="#testModal{{ $channel->id }}"
                                                        title="Test Channel">
                                                        <i class="fas fa-vial"></i>
                                                    </button>
                                                    <a href="{{ route('notification-channels.edit', $channel) }}"
                                                        class="btn btn-sm btn-outline-warning rounded-pill" title="Edit">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill"
                                                        data-bs-toggle="modal" data-bs-target="#deleteModal{{ $channel->id }}"
                                                        title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>

                                        <!-- Test Modal -->
                                        <div class="modal fade" id="testModal{{ $channel->id }}" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content rounded-4">
                                                    <div class="modal-header border-0 pt-4 px-4">
                                                        <h5 class="modal-title">Test {{ $channel->name }}</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body px-4">
                                                        <p>Send a test notification to <strong>{{ $channel->name }}</strong>?</p>
                                                        <div class="mb-3">
                                                            <label class="form-label small">Custom Message (Optional)</label>
                                                            <input type="text" id="testMessage{{ $channel->id }}"
                                                                class="form-control"
                                                                placeholder="This is a test notification from Uptime Monitor">
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-0 pb-4 px-4 justify-content-center gap-3">
                                                        <button type="button" class="btn btn-light rounded-pill px-4"
                                                            data-bs-dismiss="modal">Cancel</button>
                                                        <button type="button" class="btn btn-primary rounded-pill px-4"
                                                            onclick="sendTestNotification({{ $channel->id }})">
                                                            Send Test
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Delete Modal -->
                                        <div class="modal fade" id="deleteModal{{ $channel->id }}" tabindex="-1">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content rounded-4">
                                                    <div class="modal-header border-0 pt-4 px-4">
                                                        <h5 class="modal-title">Delete Channel</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body px-4 text-center">
                                                        <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                                                        <p>Delete <strong>{{ $channel->name }}</strong> permanently?</p>
                                                        <p class="text-muted small">This action cannot be undone.</p>
                                                    </div>
                                                    <div class="modal-footer border-0 pb-4 px-4 justify-content-center gap-3">
                                                        <button type="button" class="btn btn-light rounded-pill px-4"
                                                            data-bs-dismiss="modal">Cancel</button>
                                                        <form action="{{ route('notification-channels.destroy', $channel) }}"
                                                            method="POST">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit"
                                                                class="btn btn-danger rounded-pill px-4">Delete</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
                            <p class="text-muted mb-0">No notification channels configured yet.</p>
                            <p class="small text-muted">Add a channel to start receiving alerts.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Help Section -->
            <div class="card border-0 shadow-sm rounded-4 mt-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">
                        <i class="fas fa-question-circle me-2 text-primary"></i> Need Help?
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="d-flex gap-2">
                                <i class="fas fa-envelope text-primary mt-1"></i>
                                <div>
                                    <strong>Email</strong>
                                    <p class="small text-muted mb-0">Comma-separated list of email addresses</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex gap-2">
                                <i class="fab fa-slack text-primary mt-1"></i>
                                <div>
                                    <strong>Slack</strong>
                                    <p class="small text-muted mb-0">Incoming webhook URL from Slack</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex gap-2">
                                <i class="fab fa-telegram text-primary mt-1"></i>
                                <div>
                                    <strong>Telegram</strong>
                                    <p class="small text-muted mb-0">Bot token and chat ID required</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function sendTestNotification(channelId) {
            const messageInput = document.getElementById(`testMessage${channelId}`);
            const testMessage = messageInput ? messageInput.value : '';

            fetch(`/notification-channels/${channelId}/test`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ test_message: testMessage })
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Test notification sent successfully!');
                        // Close modal
                        const modal = bootstrap.Modal.getInstance(document.getElementById(`testModal${channelId}`));
                        if (modal) modal.hide();
                    } else {
                        alert('Failed to send test notification: ' + (data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while sending the test notification.');
                });
        }
    </script>

@endsection