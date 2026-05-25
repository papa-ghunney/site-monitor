<?php

namespace App\Http\Controllers;

use App\Models\NotificationChannel;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class NotificationChannelController extends Controller
{
    /**
     * Display a listing of notification channels
     */
    public function index()
    {
        $channels = NotificationChannel::all();
        return view('notification-channels.index', compact('channels'));
    }
    
    /**
     * Show form for creating a new channel
     */
    public function create()
    {
        return view('notification-channels.create');
    }
    
    /**
     * Store a newly created channel
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:email,slack,webhook,telegram',
            'config' => 'required|array',
            'is_active' => 'nullable|boolean',
        ]);
        
        $validated['is_active'] = $request->has('is_active');
        $validated['config'] = $this->validateChannelConfig($validated['type'], $validated['config']);
        
        $channel = NotificationChannel::create($validated);
        
        return redirect()->route('settings.notifications')
            ->with('success', 'Notification channel created successfully!');
    }
    
    /**
     * Show form for editing a channel
     */
    public function edit(NotificationChannel $notificationChannel)
    {
        return view('notification-channels.edit', compact('notificationChannel'));
    }
    
    /**
     * Update the specified channel
     */
    public function update(Request $request, NotificationChannel $notificationChannel)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:email,slack,webhook,telegram',
            'config' => 'required|array',
            'is_active' => 'nullable|boolean',
        ]);
        
        $validated['is_active'] = $request->has('is_active');
        $validated['config'] = $this->validateChannelConfig($validated['type'], $validated['config']);
        
        $notificationChannel->update($validated);
        
        return redirect()->route('settings.notifications')
            ->with('success', 'Notification channel updated successfully!');
    }
    
    /**
     * Delete a channel
     */
    public function destroy(NotificationChannel $notificationChannel)
    {
        $notificationChannel->delete();
        
        return redirect()->route('settings.notifications')
            ->with('success', 'Notification channel deleted successfully!');
    }
    
    /**
     * Test a notification channel
     */
    public function test(Request $request, NotificationChannel $notificationChannel, NotificationService $notificationService)
    {
        $testMessage = $request->get('test_message', 'Test notification from your monitoring system.');
        
        // Create a dummy monitor for testing
        $testMonitor = new \App\Models\Monitor();
        $testMonitor->id = 0;
        $testMonitor->name = 'Test Monitor';
        $testMonitor->type = 'http';
        $testMonitor->url = 'https://example.com';
        
        try {
            $result = $notificationService->sendTestNotification($notificationChannel, $testMonitor, $testMessage);
            
            if ($result) {
                return response()->json([
                    'success' => true,
                    'message' => 'Test notification sent successfully!'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to send test notification.'
                ], 500);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Validate channel configuration based on type
     */
    protected function validateChannelConfig($type, $config)
    {
        switch ($type) {
            case 'email':
                return $this->validateEmailConfig($config);
            case 'slack':
                return $this->validateSlackConfig($config);
            case 'webhook':
                return $this->validateWebhookConfig($config);
            case 'telegram':
                return $this->validateTelegramConfig($config);
            default:
                throw new \Exception('Invalid channel type');
        }
    }
    
    protected function validateEmailConfig($config)
    {
        return $this->validate($config, [
            'emails' => 'required|string',
            'smtp_host' => 'nullable|string',
            'smtp_port' => 'nullable|integer',
            'smtp_username' => 'nullable|string',
            'smtp_password' => 'nullable|string',
        ]);
    }
    
    protected function validateSlackConfig($config)
    {
        return $this->validate($config, [
            'webhook_url' => 'required|url',
        ]);
    }
    
    protected function validateWebhookConfig($config)
    {
        return $this->validate($config, [
            'webhook_url' => 'required|url',
            'method' => 'nullable|in:GET,POST,PUT',
            'headers' => 'nullable|array',
        ]);
    }
    
    protected function validateTelegramConfig($config)
    {
        return $this->validate($config, [
            'bot_token' => 'required|string',
            'chat_id' => 'required|string',
        ]);
    }
}