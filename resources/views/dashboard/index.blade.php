@extends('layouts.app')

@section('title', 'Dashboard')

@section('page-title', 'Site Monitor')

@section('content')
<!-- Add the same chart components as above but with the dashboard's data -->
<div class="row g-4">
    <!-- ... your existing dashboard content ... -->
    
    <!-- Add this section for charts -->
    <div class="col-12 mt-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-transparent border-bottom-0 pt-4 px-4">
                <h5 class="mb-0 fw-bold">
                    <i class="fas fa-chart-line me-2 text-primary"></i> 30-Day Uptime Trend
                </h5>
            </div>
            <div class="card-body p-4">
                <canvas id="dashboardUptimeChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const chartCtx = document.getElementById('dashboardUptimeChart').getContext('2d');
    const chartData = @json($chartData);
    
    new Chart(chartCtx, {
        type: 'line',
        data: {
            labels: chartData.labels,
            datasets: [{
                label: 'Uptime %',
                data: chartData.data,
                borderColor: '#3b82f6',
                backgroundColor: '#3b82f620',
                borderWidth: 2,
                fill: true,
                tension: 0.4,
                pointRadius: 2,
                pointHoverRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.raw + '% uptime';
                        }
                    }
                }
            },
            scales: {
                y: {
                    min: 0,
                    max: 100,
                    title: {
                        display: true,
                        text: 'Uptime (%)'
                    }
                }
            }
        }
    });
</script>
@endpush