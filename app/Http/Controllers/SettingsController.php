<?php

namespace App\Http\Controllers;

use App\Models\NotificationChannel;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingsController extends Controller
{
    /**
     * Main settings page
     */
    public function index()
    {
        $notificationChannels = NotificationChannel::all();
        
        return view('settings.index', compact('notificationChannels'));
    }
    
    /**
     * Notification settings page
     */
    public function notifications()
    {
        $channels = NotificationChannel::all();
        
        // Global notification settings (you can store these in a settings table)
        $globalSettings = Cache::get('notification_settings', [
            'enable_global_notifications' => true,
            'default_channels' => $channels->where('is_active', true)->pluck('id')->toArray(),
        ]);
        
        return view('settings.notifications', compact('channels', 'globalSettings'));
    }
    
    /**
     * Update notification settings
     */
    public function updateNotifications(Request $request)
    {
        $validated = $request->validate([
            'enable_global_notifications' => 'boolean',
            'default_channels' => 'array',
        ]);
        
        Cache::put('notification_settings', [
            'enable_global_notifications' => $request->has('enable_global_notifications'),
            'default_channels' => $request->get('default_channels', []),
        ], 86400 * 30); // Cache for 30 days
        
        return redirect()->back()->with('success', 'Notification settings updated successfully!');
    }
    
    /**
     * Test notification
     */
    public function testNotification(Request $request, NotificationService $notificationService)
    {
        $request->validate([
            'channel_id' => 'required|exists:notification_channels,id',
            'test_message' => 'nullable|string|max:500',
        ]);
        
        $channel = NotificationChannel::findOrFail($request->channel_id);
        $testMessage = $request->get('test_message', 'This is a test notification from your Uptime Monitor system.');
        
        try {
            // Create a dummy monitor for testing
            $testMonitor = new \App\Models\Monitor();
            $testMonitor->id = 0;
            $testMonitor->name = 'Test Monitor';
            $testMonitor->type = 'http';
            $testMonitor->url = 'https://example.com';
            
            $result = $notificationService->sendTestNotification($channel, $testMonitor, $testMessage);
            
            if ($result) {
                return response()->json([
                    'success' => true,
                    'message' => 'Test notification sent successfully!'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to send test notification. Please check your channel configuration.'
                ], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}