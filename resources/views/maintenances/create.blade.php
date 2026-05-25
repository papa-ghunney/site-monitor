@extends('layouts.app')

@section('title', 'Schedule Maintenance')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Schedule Maintenance Window</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('maintenances.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Title *</label>
                            <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                                value="{{ old('title') }}" required placeholder="e.g., Server Upgrade">
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Date/Time *</label>
                                <input type="datetime-local" name="start_date"
                                    class="form-control @error('start_date') is-invalid @enderror"
                                    value="{{ old('start_date') }}" required>
                                @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Date/Time *</label>
                                <input type="datetime-local" name="end_date"
                                    class="form-control @error('end_date') is-invalid @enderror"
                                    value="{{ old('end_date') }}" required>
                                @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Affected Monitors</label>
                            <select name="monitors[]" class="form-select" multiple size="5">
                                @foreach($monitors as $monitor)
                                    <option value="{{ $monitor->id }}">{{ $monitor->name }} ({{ strtoupper($monitor->type) }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">Hold Ctrl to select multiple monitors</small>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" name="active" class="form-check-input" value="1" checked>
                            <label class="form-check-label">Active</label>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('maintenances.index') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Schedule Maintenance</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection