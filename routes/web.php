<?php

use App\Http\Controllers\MonitorController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\NotificationChannelController;
use Illuminate\Support\Facades\Route;

// ============================================================
// Dashboard
// ============================================================
Route::get('/', [MonitorController::class, 'dashboard'])->name('dashboard');

// ============================================================
// IMPORTANT: All fixed-segment monitor routes MUST come
// before Route::resource() so they are not swallowed by the
// {monitor} wildcard.
// ============================================================

// List page (full paginated list)
Route::get('/monitors/list', [MonitorController::class, 'listAll'])->name('monitors.list');

// AJAX / action routes with no {monitor} wildcard
Route::get('/monitors/refresh-status',   [MonitorController::class, 'refreshStatus'])->name('monitors.refresh-status');
Route::post('/monitors/auto-check',      [MonitorController::class, 'autoCheck'])->name('monitors.auto-check');
Route::post('/monitors/chart-data-api',  [MonitorController::class, 'getChartDataApi'])->name('monitors.chart-data-api');
Route::get('/monitors/down-monitors',    [MonitorController::class, 'getDownMonitors'])->name('monitors.down-monitors');

// ============================================================
// Resource routes  (registers monitors/{monitor} wildcard)
// ============================================================
Route::resource('monitors', MonitorController::class);

// ============================================================
// Per-monitor action routes  (all use {monitor} binding)
// ============================================================
Route::post('/monitors/{monitor}/pause',        [MonitorController::class, 'pause'])->name('monitors.pause');
Route::post('/monitors/{monitor}/resume',       [MonitorController::class, 'resume'])->name('monitors.resume');
Route::post('/monitors/{monitor}/force-check',  [MonitorController::class, 'forceCheck'])->name('monitors.force-check');
Route::delete('/monitors/{monitor}/clear-events', [MonitorController::class, 'clearEvents'])->name('monitors.clear-events');
Route::get('/monitors/{monitor}/chart-data',    [MonitorController::class, 'getChartData'])->name('monitors.chart-data');

// Clear ALL heartbeats (no monitor binding)
Route::delete('/clear-all-events', [MonitorController::class, 'clearAllEvents'])->name('clear-all-events');

// ============================================================
// Report routes
// ============================================================
Route::get('/reports/certificates', [MonitorController::class, 'certificateReport'])->name('reports.certificates');
Route::get('/reports/uptime',       [MonitorController::class, 'uptimeReport'])->name('reports.uptime');
Route::get('/reports/export',       [MonitorController::class, 'exportReport'])->name('reports.export');

// ============================================================
// Settings
// ============================================================
Route::prefix('settings')->name('settings.')->group(function () {
    Route::get('/',               [SettingsController::class, 'index'])->name('index');
    Route::get('/notifications',  [SettingsController::class, 'notifications'])->name('notifications');
    Route::post('/notifications', [SettingsController::class, 'updateNotifications'])->name('notifications.update');
    Route::post('/test-notification', [SettingsController::class, 'testNotification'])->name('test-notification');
});



Route::post('/prune-heartbeats', [MonitorController::class, 'pruneHeartbeats'])->name('prune.heartbeats');

// ============================================================
// Notification Channels
// ============================================================
// Route::resource('notification-channels', NotificationChannelController::class);
// Route::post('/notification-channels/{channel}/test', [NotificationChannelController::class, 'test'])
//     ->name('notification-channels.test');