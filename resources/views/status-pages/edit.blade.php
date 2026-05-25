@extends('layouts.app')

@section('title', 'Edit Status Page')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Edit Status Page: {{ $statusPage->title }}</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('status-pages.update', $statusPage->slug) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label">Page Title *</label>
                            <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                                value="{{ old('title', $statusPage->title) }}" required>
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control"
                                rows="3">{{ old('description', $statusPage->description) }}</textarea>
                            <small class="text-muted">Optional description shown below the title</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Footer Text</label>
                            <input type="text" name="footer_text" class="form-control"
                                value="{{ old('footer_text', $statusPage->footer_text) }}">
                            <small class="text-muted">Text shown in the footer</small>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-link me-2"></i>
                            Public URL: <a href="{{ route('status-pages.show', $statusPage->slug) }}" target="_blank">
                                {{ url('/status/' . $statusPage->slug) }}
                            </a>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('status-pages.show', $statusPage->slug) }}"
                                class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Update Status Page</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection