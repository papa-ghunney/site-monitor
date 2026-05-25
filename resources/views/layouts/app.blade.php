<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'InApp Inventory')- Inventory Management System</title>

    <!-- Bootstrap 5 CSS + Icons + Fonts -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Tabler Icons (popular, clean icon set) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.30.0/tabler-icons.min.css">
    <!-- Google Fonts: Inter -->
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap"
        rel="stylesheet">
    <!-- ApexCharts (for modern charts) -->
    <!-- Font Awesome 6 (Free CDN) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

    <!-- Chart.js for beautiful charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://fontawesome.com" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.4/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-moment@1.0.1/dist/chartjs-adapter-moment.min.js"></script>
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background-color: #f5f7fb;
            margin: 0;
            padding: 0;
        }

        /* ----- TOPBAR (inspired by InApp Dashboard) ----- */
        .topbar {
            background: white;
            /* border-bottom: 1px solid #e9ecef; */
            position: fixed;
            top: 0;
            right: 0;
            left: 260px;
            z-index: 1030;
            height: 70px;
            padding: 0 1.5rem;
            transition: left 0.3s ease;
        }

        .form-check-input:checked {
            background-color: rgb(44, 157, 100);
            border-color: rgb(44, 157, 100);
        }

        /* Auto-monitoring indicator */
        .auto-monitor-indicator {
            position: fixed;
            bottom: 20px;
            left: 20px;
            background: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 12px;
            z-index: 9999;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .auto-monitor-indicator i {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.5;
            }
        }

        /* Sidebar default state */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 260px;
            height: 100%;
            background: white;
            color: black;
            z-index: 1040;
            transition: transform 0.3s ease, width 0.3s ease;
            box-shadow: 4px 0 20px rgba(0, 0, 0, 0.05);
        }

        .logo-area {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            margin-bottom: 1rem;
        }

        .logo-area a {
            font-size: 1.5rem;
            font-weight: 700;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .logo-icon {
            background: #3b82f6;
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .logo-text {
            color: black;
            font-weight: 600;
            letter-spacing: -0.3px;
        }

        .logo-text span {
            color: rgb(44, 157, 100);
        }

        .sidebar .nav {
            padding: 0 0.75rem;
        }

        .sidebar .nav-link {
            color: black;
            padding: 0.7rem 1rem;
            border-radius: 12px;
            margin-bottom: 0.25rem;
            font-weight: 500;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar .nav-link i,
        .sidebar .nav-link .ti {
            font-size: 1.25rem;
            width: 24px;
        }

        .sidebar .nav-link:hover {
            background: linear-gradient(to right, #6db18e 0%, #6db18e 100%);
            color: white;
        }

        .sidebar .nav-link.active {
            background: linear-gradient(to right, #00c362 0%, #00c362 100%);
            color: white;
            box-shadow: 0 4px 8px rgba(59, 130, 246, 0.3);
        }

        .nav-text {
            flex: 1;
        }

        .nav-small {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
            font-weight: 600;
            padding-left: 0.75rem;
        }

        /* main content wrapper */
        .main-content {
            margin-left: 260px;
            margin-top: 70px;
            padding: 1.75rem 2rem;
            transition: margin-left 0.3s ease;
        }

        /* cards & components */
        .card {
            border: none;
            border-radius: 1.25rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
            transition: transform 0.2s, box-shadow 0.2s;
            background: white;
        }

        .card:hover {
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.08);
        }

        .btn-primary {
            background: #3b82f6;
            border: none;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            border-radius: 12px;
            transition: all 0.2s;
        }

        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-1px);
        }

        .btn-outline-secondary {
            border-radius: 12px;
            border-color: #e2e8f0;
        }

        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .badge-status {
            padding: 0.35rem 0.8rem;
            border-radius: 30px;
            font-weight: 500;
        }

        /* responsive */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .topbar {
                left: 0;
            }

            .main-content {
                margin-left: 0;
            }
        }

        /* overlay for mobile */
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1035;
        }

        .overlay.show {
            display: block;
        }

        /* scrollbar */
        ::-webkit-scrollbar {
            width: 5px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        .footer {
            background: transparent;
            border-top: 1px solid #eef2f6;
            font-size: 0.85rem;
            margin-top: 3rem;
        }
    </style>

    @stack('styles')
</head>

<body>

    <!-- OVERLAY for mobile sidebar -->
    <div id="sidebarOverlay" class="overlay"></div>

    <!-- TOPBAR (inspired by InApp) -->
    <nav class="topbar d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-3">
            <button id="sidebarToggle" class="btn btn-light btn-sm rounded-circle border"
                style="width: 38px; height: 38px;">
                <i class="fa fa-bars"></i>
            </button>

            <h5 class="mb-0 fw-semibold d-none d-sm-block">
                @yield('page-title', 'Dashboard')
            </h5>
        </div>

        <div class="d-flex align-items-center gap-3">
            <!-- Notifications dropdown -->
            <div class="dropdown">
                {{-- <a href="#" class="position-relative btn btn-light btn-icon rounded-circle border p-2"
                    data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="ti ti-bell fs-5"></i>
                    <span
                        class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger mt-1 ms-n1">3</span>
                </a>
                <div class="dropdown-menu dropdown-menu-end p-0 shadow-sm border-0" style="width: 300px;">
                    <div class="p-3 border-bottom bg-light">
                        <h6 class="mb-0">Notifications</h6>
                    </div>
                    <ul class="list-unstyled m-0">
                        <li class="p-3 border-bottom d-flex gap-3">
                            <img src="https://ui-avatars.com/api/?background=3b82f6&color=fff&name=Order" class="avatar"
                                style="width: 40px; height: 40px;">
                            <div>
                                <p class="mb-0 small fw-bold">New order #INV-1234</p>
                                <p class="small text-muted">Order total $345.00</p>
                                <span class="text-secondary small">5 min ago</span>
                            </div>
                        </li>
                        <li class="p-3 border-bottom d-flex gap-3">
                            <img src="https://ui-avatars.com/api/?background=10b981&color=fff&name=Stock" class="avatar"
                                style="width: 40px; height: 40px;">
                            <div>
                                <p class="mb-0 small fw-bold">Low stock alert: Wireless Headphones</p>
                                <p class="small text-muted">Only 3 units left</p>
                                <span class="text-secondary small">1 hour ago</span>
                            </div>
                        </li>
                    </ul>
                    <div class="p-2 text-center">
                        <a href="#" class="small text-primary">View all</a>
                    </div>
                </div>
            </div>

            <!-- User dropdown -->
            {{-- <div class="dropdown">
                <a href="#" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="https://ui-avatars.com/api/?background=1e293b&color=fff&name={{ Auth::user()?->name ?? 'User' }}"
                        class="avatar border border-2 border-white shadow-sm">
                </a>
                <div class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" style="min-width: 220px;">
                    <div class="px-3 py-2 border-bottom">
                        <strong>{{ Auth::user()?->name ?? 'Guest User' }}</strong>
                        <div class="small text-muted">{{ Auth::user()?->email ?? 'guest@inapp.com' }}</div>
                    </div>
                    <div class="py-2">
                        <a class="dropdown-item" href="#"><i class="ti ti-user me-2"></i> Profile</a>
                        <a class="dropdown-item" href="#"><i class="ti ti-settings me-2"></i> Settings</a>
                        <hr class="my-1"> --}}
                        {{-- @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="ti ti-logout me-2"></i>
                                Logout</button>
                        </form>
                        @else
                        <a class="dropdown-item" href="{{ route('login') }}"><i class="ti ti-login me-2"></i> Login</a>
                        <a class="dropdown-item" href="{{ route('register') }}"><i class="ti ti-user-plus me-2"></i>
                            Register</a>
                        @endauth --}}
                        {{--
                    </div>
                </div> --}}
            </div>
        </div>
    </nav>

    <!-- SIDEBAR redesigned -->
    <aside id="sidebar" class="sidebar">
        <div class="logo-area">
            <a href="{{ route('dashboard') }}">
                <img src="{{ asset('20sec.gif') }}" height="35" width="30" alt="SiteTracker Logo" class="logo-img">
                <div class="logo-text">Site<span
                        style="color: linear-gradient(to right, #02fe14 0%, #02fe14 100%)">Monitor</span></div>
            </a>
        </div>
        <ul class="nav flex-column">
            <li class="mt-2"><small class="nav-small">MAIN</small></li>
            <li><a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                    href="{{ route('dashboard') }}"><i class="fas fa-home"></i><span
                        class="nav-text">Dashboard</span></a></li>
            <li><a class="nav-link {{ request()->routeIs('monitors.create') ? 'active' : '' }}"
                    href="{{ route('monitors.create') }}"><i class="fas fa-plus"></i><span class="nav-text">Add New
                        Monitor</span></a></li>

        </ul>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content" id="mainContent">
        <div class="container-fluid px-0">
            <!-- Flash messages section (success, error, etc) -->
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-4 mb-4" role="alert">
                    <i class="ti ti-check-circle me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-4 mb-4" role="alert">
                    <i class="ti ti-alert-circle me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-warning alert-dismissible fade show shadow-sm border-0 rounded-4 mb-4" role="alert">
                    <i class="ti ti-exclamation-circle me-2"></i>
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')

            <!-- Footer inspired by InApp -->
            <footer class="footer text-center py-3 mt-5">
                <p class="mb-0 text-muted">Copyright © {{ date('Y') }} GHQ(DIT)</p>
            </footer>
        </div>
    </main>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Sidebar toggle logic (desktop & mobile)
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('sidebarOverlay');
        const toggleBtn = document.getElementById('sidebarToggle');
        const mainContent = document.getElementById('mainContent');

        function closeSidebar() {
            if (window.innerWidth <= 992) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
            } else {
                // for desktop, we can manage minified version if needed
            }
        }

        function openSidebar() {
            if (window.innerWidth <= 992) {
                sidebar.classList.add('show');
                overlay.classList.add('show');
            }
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                if (window.innerWidth <= 992) {
                    sidebar.classList.toggle('show');
                    overlay.classList.toggle('show');
                } else {
                    // For desktop we could toggle a collapsed class, but default is fine
                    sidebar.style.transform = sidebar.style.transform === 'translateX(-260px)' ? 'translateX(0)' : 'translateX(-260px)';
                    if (sidebar.style.transform === 'translateX(-260px)') {
                        document.querySelector('.topbar').style.left = '0';
                        mainContent.style.marginLeft = '0';
                    } else {
                        document.querySelector('.topbar').style.left = '260px';
                        mainContent.style.marginLeft = '260px';
                    }
                }
            });
        }

        overlay.addEventListener('click', closeSidebar);

        window.addEventListener('resize', function () {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('show');
                overlay.classList.remove('show');
                sidebar.style.transform = '';
                document.querySelector('.topbar').style.left = '';
                mainContent.style.marginLeft = '';
            } else {
                sidebar.style.transform = '';
            }
        });

        // Auto hide alerts
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>

    @stack('scripts')
    <script>
        // Auto-monitoring system - runs continuously in the browser
        (function () {
            let monitoringInterval = null;
            let isMonitoring = false;
            let lastCheckTime = null;

            // Configuration
            const CHECK_INTERVAL = 30000; // Check every 30 seconds (adjust as needed)
            const AUTO_START = true; // Start automatically when page loads

            // Get all monitor IDs from the page
            function getMonitorIds() {
                const ids = [];

                // Look for monitor IDs in various places
                document.querySelectorAll('.monitor-row, .list-group-item-action, [data-monitor-id]').forEach(el => {
                    let id = el.getAttribute('data-monitor-id');
                    if (!id) {
                        const href = el.getAttribute('href');
                        if (href && href.includes('/monitors/')) {
                            id = href.split('/monitors/')[1]?.split('?')[0];
                        }
                    }
                    if (id && !ids.includes(id)) ids.push(id);
                });

                // Also check monitor checkboxes if present
                document.querySelectorAll('.monitor-select').forEach(cb => {
                    const id = cb.value;
                    if (id && !ids.includes(id)) ids.push(id);
                });

                return ids;
            }

            // Update UI with monitoring results
            function updateUI(data) {
                if (!data || !data.results) return;

                // Update each monitor's status in the list
                data.results.forEach(monitor => {
                    // Update monitor list items
                    const monitorLinks = document.querySelectorAll('.list-group-item-action, .list-group-item');
                    monitorLinks.forEach(link => {
                        const href = link.getAttribute('href');
                        if (href && href.includes(`/monitors/${monitor.id}`)) {
                            // Update status badge
                            const badge = link.querySelector('.badge');
                            if (badge) {
                                const statusClass = monitor.status === 'up' ? 'success' : (monitor.status === 'down' ? 'danger' : 'secondary');
                                const statusIcon = monitor.status === 'up' ? 'fa-check-circle' : (monitor.status === 'down' ? 'fa-exclamation-triangle' : 'fa-question-circle');
                                badge.className = `badge bg-${statusClass} bg-opacity-10 text-${statusClass} rounded-pill px-3 py-2`;
                                badge.innerHTML = `<i class="fas ${statusIcon} me-1"></i> ${monitor.status_text}`;
                            }

                            // Update response time
                            const responseSmall = link.querySelector('.text-muted small');
                            if (responseSmall && responseSmall.innerHTML.includes('response')) {
                                responseSmall.innerHTML = `<i class="far fa-clock me-1"></i> ${monitor.response_time} response`;
                            }
                        }
                    });

                    // Update monitor rows in table
                    const monitorRow = document.querySelector(`tr[data-monitor-id="${monitor.id}"], .monitor-row[data-monitor-id="${monitor.id}"]`);
                    if (monitorRow) {
                        const statusCell = monitorRow.querySelector('td:nth-child(4) .badge, td:nth-child(4)');
                        if (statusCell) {
                            const statusClass = monitor.status === 'up' ? 'success' : (monitor.status === 'down' ? 'danger' : 'secondary');
                            const statusIcon = monitor.status === 'up' ? 'fa-check-circle' : (monitor.status === 'down' ? 'fa-exclamation-triangle' : 'fa-question-circle');
                            statusCell.innerHTML = `<span class="badge bg-${statusClass} bg-opacity-10 text-${statusClass} rounded-pill px-3 py-2">
                        <i class="fas ${statusIcon} me-1"></i> ${monitor.status_text}
                    </span>`;
                        }

                        const responseCell = monitorRow.querySelector('td:nth-child(5)');
                        if (responseCell) {
                            responseCell.innerHTML = `<span class="fw-semibold">${monitor.response_time}</span>`;
                        }

                        const lastCheckedCell = monitorRow.querySelector('td:nth-child(6)');
                        if (lastCheckedCell) {
                            lastCheckedCell.innerHTML = `<small class="text-muted">${monitor.checked_at}</small>`;
                        }
                    }
                });

                // Update statistics cards
                if (data.stats) {
                    const statCards = document.querySelectorAll('.col-4 .fw-bold, .col-md-3 .fw-bold');
                    if (statCards.length >= 3) {
                        // Update Up count
                        const upCard = document.querySelector('.text-success + .fw-bold, .fa-check-circle + .fw-bold');
                        if (upCard) upCard.textContent = data.stats.up;

                        // Update Down count
                        const downCard = document.querySelector('.text-danger + .fw-bold, .fa-exclamation-circle + .fw-bold');
                        if (downCard) downCard.textContent = data.stats.down;

                        // Update Unknown count
                        const unknownCard = document.querySelector('.text-warning + .fw-bold, .fa-question-circle + .fw-bold');
                        if (unknownCard) unknownCard.textContent = data.stats.unknown;
                    }
                }

                // Show toast notification for status changes (optional)
                if (data.results.some(r => r.checked)) {
                    const changes = data.results.filter(r => r.checked);
                    if (changes.length > 0) {
                        const lastCheck = localStorage.getItem('lastMonitorStatus');
                        const currentStatus = JSON.stringify(data.results.map(r => ({ id: r.id, status: r.status })));

                        if (lastCheck && lastCheck !== currentStatus) {
                            // Status changed
                            const changedMonitors = data.results.filter(r => {
                                const old = JSON.parse(lastCheck).find(o => o.id === r.id);
                                return old && old.status !== r.status;
                            });

                            if (changedMonitors.length > 0) {
                                showAutoToast(`${changedMonitors.length} monitor(s) changed status!`, 'info');
                            }
                        }

                        localStorage.setItem('lastMonitorStatus', currentStatus);
                    }
                }
            }

            // Show toast notification
            function showAutoToast(message, type = 'success') {
                const toastContainer = document.getElementById('auto-toast-container');
                let container = toastContainer;

                if (!container) {
                    container = document.createElement('div');
                    container.id = 'auto-toast-container';
                    container.className = 'position-fixed bottom-0 end-0 p-3';
                    container.style.zIndex = '9999';
                    document.body.appendChild(container);
                }

                const toast = document.createElement('div');
                toast.className = `alert alert-${type} shadow-lg border-0 rounded-4 mb-2 fade show`;
                toast.style.minWidth = '250px';
                toast.style.animation = 'slideInRight 0.3s ease';
                toast.innerHTML = `
            <div class="d-flex align-items-center gap-2">
                <i class="fas fa-sync-alt fa-spin"></i>
                <span>${message}</span>
                <button type="button" class="btn-close ms-3" data-bs-dismiss="alert"></button>
            </div>
        `;
                container.appendChild(toast);

                setTimeout(() => {
                    toast.classList.remove('show');
                    setTimeout(() => toast.remove(), 300);
                }, 3000);
            }

            // Perform auto-check
            async function performAutoCheck() {
                if (isMonitoring) return;

                isMonitoring = true;
                const monitorIds = getMonitorIds();

                if (monitorIds.length === 0) {
                    isMonitoring = false;
                    return;
                }

                try {
                    const response = await fetch('{{ route("monitors.auto-check") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            monitor_ids: monitorIds
                        })
                    });

                    if (response.ok) {
                        const data = await response.json();
                        if (data.success) {
                            updateUI(data);
                            lastCheckTime = new Date();

                            // Update last check indicator if exists
                            const lastCheckEl = document.getElementById('lastAutoCheck');
                            if (lastCheckEl) {
                                lastCheckEl.textContent = `Last auto-check: ${lastCheckTime.toLocaleTimeString()}`;
                            }
                        }
                    }
                } catch (error) {
                    console.error('Auto-check error:', error);
                } finally {
                    isMonitoring = false;
                }
            }

            // Start auto-monitoring
            function startAutoMonitoring() {
                if (monitoringInterval) {
                    clearInterval(monitoringInterval);
                }

                // Perform first check immediately
                performAutoCheck();

                // Set up interval for subsequent checks
                monitoringInterval = setInterval(performAutoCheck, CHECK_INTERVAL);

                console.log(`Auto-monitoring started - checking every ${CHECK_INTERVAL / 1000} seconds`);
            }

            // Stop auto-monitoring
            function stopAutoMonitoring() {
                if (monitoringInterval) {
                    clearInterval(monitoringInterval);
                    monitoringInterval = null;
                    console.log('Auto-monitoring stopped');
                }
            }

            // Add status indicator to the page
            function addStatusIndicator() {
                const statusHtml = `
            <div class="position-fixed bottom-0 start-0 p-3" style="z-index: 9999;">
                <div class="bg-dark text-white rounded-pill px-3 py-2 small shadow">
                    <i class="fas fa-sync-alt" id="autoCheckIcon"></i>
                    <span id="autoCheckStatus">Auto-monitoring active</span>
                    <span class="text-muted mx-1">•</span>
                    <span id="lastAutoCheck">Initializing...</span>
                </div>
            </div>
        `;

                // Only add if not already present
                if (!document.getElementById('autoCheckStatus')) {
                    document.body.insertAdjacentHTML('beforeend', statusHtml);
                }

                // Animate the icon when checking
                const originalFetch = window.fetch;
                window.fetch = function (...args) {
                    const icon = document.getElementById('autoCheckIcon');
                    if (icon && args[1]?.body?.includes('monitors/auto-check')) {
                        icon.classList.add('fa-spin');
                        setTimeout(() => icon.classList.remove('fa-spin'), 1000);
                    }
                    return originalFetch.apply(this, args);
                };
            }

            // Initialize auto-monitoring when page loads
            if (AUTO_START) {
                document.addEventListener('DOMContentLoaded', function () {
                    setTimeout(() => {
                        addStatusIndicator();
                        startAutoMonitoring();
                    }, 1000);
                });
            }

            // Clean up on page unload
            window.addEventListener('beforeunload', function () {
                stopAutoMonitoring();
            });

            // Expose controls to console for debugging
            window.monitorControls = {
                start: startAutoMonitoring,
                stop: stopAutoMonitoring,
                checkNow: performAutoCheck,
                getInterval: () => CHECK_INTERVAL
            };
        })();
    </script>

    <style>
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
    </style>
</body>

</html>