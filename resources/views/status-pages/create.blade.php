@extends('layouts.app')

@section('title', 'Create Status Page')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Create New Status Page</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('status-pages.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Page Title *</label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name') }}" required placeholder="e.g., API Status">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="text-muted">This will be displayed as the page title</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Slug *</label>
                            <input type="text" name="slug" class="form-control @error('slug') is-invalid @enderror"
                                value="{{ old('slug') }}" required placeholder="e.g., api-status">
                            @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="text-muted">URL: /status/{slug} (use lowercase letters, numbers, and hyphens
                                only)</small>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            After creating the status page, you can add monitors and customize settings.
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('status-pages.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Create Status Page</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            // Auto-generate slug from title
            document.querySelector('input[name="name"]').addEventListener('input', function () {
                let slug = this.value.toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '');
                document.querySelector('input[name="slug"]').value = slug;
            });
        </script>
    @endpush
@endsection