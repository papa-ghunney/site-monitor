<?php

namespace App\Services;

use App\Models\Monitor;
use App\Models\NotificationChannel;
use App\Models\NotificationLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
class NotificationService
{
    protected $channels = [];
    protected $tableExists = false;

   public function __construct()
{
    // Check if table exists before querying
    try {
        $this->tableExists = Schema::hasTable('notification_channels');
        
        if ($this->tableExists) {
            try {
                $this->channels = NotificationChannel::where('is_active', true)
                    ->orderBy('priority')
                    ->get();
            } catch (\Exception $e) {
                Log::warning('Could not load notification channels: ' . $e->getMessage());
                $this->tableExists = false;
                $this->channels = [];
            }
        }
    } catch (\Exception $e) {
        // Table doesn't exist or database connection issue
        Log::warning('Notification channels table not available: ' . $e->getMessage());
        $this->tableExists = false;
        $this->channels = [];
    }
}

    public function sendDownAlert($monitor, $message)
        {
            if (!$this->tableExists) {
                // Log the alert instead of trying to send
                Log::warning('DOWN ALERT (table not ready): ' . $monitor->name . ' - ' . $message);
                return;
            }
            
            foreach ($this->channels as $channel) {
                $this->sendToChannel($channel, 'Monitor Down', $message, ['monitor' => $monitor]);
            }
        }

    public function sendRecoveryAlert(Monitor $monitor, $message)
    {
        if (!$monitor->notify_on_recovery) {
            return;
        }

        $this->sendNotification($monitor, 'recovery', $message);
    }

    public function sendCertificateExpiryAlert(Monitor $monitor, $message)
    {
        if (!$monitor->notify_on_certificate_expiry) {
            return;
        }

        $this->sendNotification($monitor, 'certificate_expiry', $message);
    }

    protected function sendNotification(Monitor $monitor, $type, $message)
    {
        foreach ($this->channels as $channel) {
            try {
                $sent = $this->sendViaChannel($channel, $monitor, $message);
                
                NotificationLog::create([
                    'monitor_id' => $monitor->id,
                    'type' => $type,
                    'channel_type' => $channel->type,
                    'message' => $message,
                    'sent' => $sent,
                    'error_message' => $sent ? null : 'Failed to send'
                ]);
            } catch (\Exception $e) {
                Log::error('Notification failed: ' . $e->getMessage());
                
                NotificationLog::create([
                    'monitor_id' => $monitor->id,
                    'type' => $type,
                    'channel_type' => $channel->type,
                    'message' => $message,
                    'sent' => false,
                    'error_message' => $e->getMessage()
                ]);
            }
        }
    }

    protected function sendViaChannel($channel, $monitor, $message)
    {
        $config = $channel->config;
        
        switch ($channel->type) {
            case 'email':
                return $this->sendEmail($config, $monitor, $message);
            case 'slack':
                return $this->sendSlack($config, $monitor, $message);
            case 'webhook':
                return $this->sendWebhook($config, $monitor, $message);
            case 'telegram':
                return $this->sendTelegram($config, $monitor, $message);
            default:
                return false;
        }
    }

    protected function sendEmail($config, $monitor, $message)
    {
        $emails = explode(',', $config['emails'] ?? '');
        
        foreach ($emails as $email) {
            Mail::raw($message, function ($mail) use ($email, $monitor) {
                $mail->to(trim($email))
                    ->subject("[Uptime Monitor] {$monitor->name} - Alert");
            });
        }
        
        return true;
    }

    protected function sendSlack($config, $monitor, $message)
    {
        $webhookUrl = $config['webhook_url'] ?? null;
        
        if (!$webhookUrl) {
            return false;
        }
        
        $response = Http::post($webhookUrl, [
            'text' => "*{$monitor->name}*\n{$message}",
            'attachments' => [
                [
                    'color' => $this->getColorForMessage($message),
                    'fields' => [
                        [
                            'title' => 'Monitor',
                            'value' => $monitor->name,
                            'short' => true
                        ],
                        [
                            'title' => 'Time',
                            'value' => now()->format('Y-m-d H:i:s'),
                            'short' => true
                        ]
                    ]
                ]
            ]
        ]);
        
        return $response->successful();
    }

    protected function sendWebhook($config, $monitor, $message)
    {
        $webhookUrl = $config['webhook_url'] ?? null;
        
        if (!$webhookUrl) {
            return false;
        }
        
        $response = Http::post($webhookUrl, [
            'monitor_id' => $monitor->id,
            'monitor_name' => $monitor->name,
            'message' => $message,
            'timestamp' => now()->toIso8601String(),
            'status' => strpos($message, 'DOWN') !== false ? 'down' : 'up'
        ]);
        
        return $response->successful();
    }

    protected function sendTelegram($config, $monitor, $message)
    {
        $botToken = $config['bot_token'] ?? null;
        $chatId = $config['chat_id'] ?? null;
        
        if (!$botToken || !$chatId) {
            return false;
        }
        
        $response = Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => "🔔 *{$monitor->name}*\n\n{$message}",
            'parse_mode' => 'Markdown'
        ]);
        
        return $response->successful();
    }

    protected function getColorForMessage($message)
    {
        return strpos($message, 'DOWN') !== false ? 'danger' : 'good';
    }

    /**
 * Send a test notification through a channel
 */
public function sendTestNotification($channel, $monitor, $message)
{
    try {
        $config = $channel->config;
        
        switch ($channel->type) {
            case 'email':
                return $this->sendTestEmail($config, $monitor, $message);
            case 'slack':
                return $this->sendTestSlack($config, $monitor, $message);
            case 'webhook':
                return $this->sendTestWebhook($config, $monitor, $message);
            case 'telegram':
                return $this->sendTestTelegram($config, $monitor, $message);
            default:
                return false;
        }
    } catch (\Exception $e) {
        Log::error('Test notification failed: ' . $e->getMessage());
        return false;
    }
}

    protected function sendTestEmail($config, $monitor, $message)
    {
        $emails = explode(',', $config['emails'] ?? '');
        
        foreach ($emails as $email) {
            Mail::raw($message, function ($mail) use ($email, $monitor) {
                $mail->to(trim($email))
                    ->subject("[TEST] Uptime Monitor - {$monitor->name}");
            });
        }
        
        return true;
    }

    protected function sendTestSlack($config, $monitor, $message)
    {
        $webhookUrl = $config['webhook_url'] ?? null;
        
        if (!$webhookUrl) {
            return false;
        }
        
        $response = Http::post($webhookUrl, [
            'text' => "*🧪 TEST NOTIFICATION*\n*Monitor:* {$monitor->name}\n*Message:* {$message}",
            'attachments' => [
                [
                    'color' => 'good',
                    'fields' => [
                        ['title' => 'Type', 'value' => 'Test Notification', 'short' => true],
                        ['title' => 'Time', 'value' => now()->format('Y-m-d H:i:s'), 'short' => true]
                    ]
                ]
            ]
        ]);
        
        return $response->successful();
    }

    protected function sendTestWebhook($config, $monitor, $message)
    {
        $webhookUrl = $config['webhook_url'] ?? null;
        
        if (!$webhookUrl) {
            return false;
        }
        
        $method = $config['method'] ?? 'POST';
        $headers = $config['headers'] ?? [];
        
        $response = Http::withHeaders($headers)->send($method, $webhookUrl, [
            'json' => [
                'test' => true,
                'monitor' => $monitor->name,
                'message' => $message,
                'timestamp' => now()->toIso8601String()
            ]
        ]);
        
        return $response->successful();
    }

    protected function sendTestTelegram($config, $monitor, $message)
    {
        $botToken = $config['bot_token'] ?? null;
        $chatId = $config['chat_id'] ?? null;
        
        if (!$botToken || !$chatId) {
            return false;
        }
        
        $response = Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
            'chat_id' => $chatId,
            'text' => "🧪 *TEST NOTIFICATION*\n\n*Monitor:* {$monitor->name}\n*Message:* {$message}",
            'parse_mode' => 'Markdown'
        ]);
        
        return $response->successful();
}
}