@extends('layouts.app')

@section('title', 'Status Pages')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-file-alt me-2"></i>
                Status Pages
            </h5>
            <a href="{{ route('status-pages.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus me-2"></i> Create Status Page
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Slug</th>
                            <th>Monitors</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($statusPages as $statusPage)
                            <tr>
                                <td>{{ $statusPage->title }}</td>
                                <td><code>{{ $statusPage->slug }}</code></td>
                                <td>{{ $statusPage->monitors_count }}</td>
                                <td>{{ $statusPage->created_at->format('Y-m-d') }}</td>
                                <td>
                                    <a href="{{ route('status-pages.show', $statusPage->slug) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('status-pages.edit', $statusPage->slug) }}"
                                        class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                        onclick="confirmDelete('{{ $statusPage->slug }}', '{{ $statusPage->title }}')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4">
                                    <i class="fas fa-file-alt fa-2x text-muted mb-2 d-block"></i>
                                    <p class="text-muted mb-0">No status pages created yet.</p>
                                    <a href="{{ route('status-pages.create') }}" class="btn btn-primary mt-3">
                                        Create Your First Status Page
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Delete Status Page</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete <strong id="deleteStatusPageName"></strong>?</p>
                    <p class="text-danger mb-0">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <form id="deleteForm" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function confirmDelete(slug, name) {
                document.getElementById('deleteStatusPageName').textContent = name;
                document.getElementById('deleteForm').action = '/status-pages/' + slug;
                new bootstrap.Modal(document.getElementById('deleteModal')).show();
            }
        </script>
    @endpush
@endsection