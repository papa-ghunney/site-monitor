<?php

namespace App\Services;

use App\Models\Monitor;
use App\Models\Heartbeat;
use App\Models\Certificate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MonitoringService
{
    protected $notificationService;
    protected $previousHeartbeatCache = [];

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Check a single monitor
     */
    public function checkMonitor(Monitor $monitor): Heartbeat
    {
        // Get previous heartbeat to determine status change
        $previousHeartbeat = $monitor->latestHeartbeat;
        $wasDown = $previousHeartbeat && $previousHeartbeat->status == 0;
        
        $startTime = microtime(true);
        $status = 0; // 0 = down, 1 = up
        $message = null;
        $ping = null;
        
        try {
            switch ($monitor->type) {
                case 'http':
                case 'https':
                    $result = $this->checkHttp($monitor);
                    $status = $result['status'];
                    $message = $result['message'];
                    $ping = $result['ping'];
                    break;
                    
                case 'port':
                    $result = $this->checkPort($monitor);
                    $status = $result['status'];
                    $message = $result['message'];
                    $ping = $result['ping'];
                    break;
                    
                case 'ping':
                    $result = $this->checkPing($monitor);
                    $status = $result['status'];
                    $message = $result['message'];
                    $ping = $result['ping'];
                    break;
            }
        } catch (\Exception $e) {
            $status = 0;
            $message = 'Error: ' . $e->getMessage();
            $ping = null;
            Log::error('Monitor check error: ' . $e->getMessage(), [
                'monitor_id' => $monitor->id,
                'monitor_name' => $monitor->name
            ]);
        }
        
        $responseTime = round((microtime(true) - $startTime) * 1000, 2);
        
        // Create heartbeat record
        $heartbeat = $monitor->heartbeats()->create([
            'status' => $status,
            'ping' => $ping ?? $responseTime,
            'message' => $message,
            'checked_at' => now(),
        ]);
        
        // Update monitor's last check information
        $oldStatus = $monitor->last_status;
        $monitor->last_status = $status;
        $monitor->last_checked_at = now();
        $monitor->save();
        
        // Send notifications based on status change
        $this->sendStatusNotifications($monitor, $status, $oldStatus, $heartbeat);
        
        // Check SSL certificate for HTTPS monitors (only if status is up)
        if (($monitor->type === 'http' || $monitor->type === 'https') && 
            str_starts_with($monitor->url, 'https') && $status == 1) {
            $this->checkCertificate($monitor);
        }
        
        // Check certificate expiry notifications (separate from status checks)
        $this->checkCertificateExpiryNotification($monitor);
        
        return $heartbeat;
    }
    
    /**
     * Send notifications based on status changes
     */
    protected function sendStatusNotifications(Monitor $monitor, int $newStatus, $oldStatus, Heartbeat $heartbeat): void
    {
        // Skip notifications if notification service is not available or no channels exist
        if (!$this->notificationService) {
            Log::info('Notification service not available, skipping notifications');
            return;
        }
        
        try {
            // Monitor just went DOWN
            if ($newStatus == 0 && ($oldStatus == 1 || $oldStatus === null)) {
                $downMessage = $this->buildDownMessage($monitor, $heartbeat);
                $this->notificationService->sendDownAlert($monitor, $downMessage);
                Log::info('Down notification sent', [
                    'monitor_id' => $monitor->id,
                    'monitor_name' => $monitor->name
                ]);
            }
            
            // Monitor just RECOVERED (was down, now up)
            if ($newStatus == 1 && $oldStatus == 0) {
                $recoveryMessage = $this->buildRecoveryMessage($monitor, $heartbeat);
                $this->notificationService->sendRecoveryAlert($monitor, $recoveryMessage);
                Log::info('Recovery notification sent', [
                    'monitor_id' => $monitor->id,
                    'monitor_name' => $monitor->name
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to send notification: ' . $e->getMessage(), [
                'monitor_id' => $monitor->id,
                'monitor_name' => $monitor->name
            ]);
        }
    }
    
    /**
     * Build down notification message
     */
    protected function buildDownMessage(Monitor $monitor, Heartbeat $heartbeat): string
    {
        $target = $this->getMonitorTarget($monitor);
        $type = strtoupper($monitor->type);
        
        return sprintf(
            "🚨 DOWN ALERT - %s\n\n" .
            "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n" .
            "📊 Monitor: %s\n" .
            "🔧 Type: %s\n" .
            "🎯 Target: %s\n" .
            "📝 Message: %s\n" .
            "⏱️ Time: %s\n" .
            "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n" .
            "⚠️ Service is currently unavailable. Please investigate immediately.",
            $monitor->name,
            $monitor->name,
            $type,
            $target,
            $heartbeat->message ?? 'No response received',
            now()->format('Y-m-d H:i:s')
        );
    }
    
    /**
     * Build recovery notification message
     */
    protected function buildRecoveryMessage(Monitor $monitor, Heartbeat $heartbeat): string
    {
        $target = $this->getMonitorTarget($monitor);
        $type = strtoupper($monitor->type);
        $downtimeDuration = $this->getDowntimeDuration($monitor);
        
        return sprintf(
            "✅ RECOVERY ALERT - %s\n\n" .
            "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n" .
            "📊 Monitor: %s\n" .
            "🔧 Type: %s\n" .
            "🎯 Target: %s\n" .
            "⚡ Response: %s\n" .
            "⏱️ Time: %s\n" .
            "📉 Downtime: %s\n" .
            "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n" .
            "✅ Service is back online and operational.",
            $monitor->name,
            $monitor->name,
            $type,
            $target,
            $heartbeat->ping ? $heartbeat->ping . 'ms' : 'N/A',
            now()->format('Y-m-d H:i:s'),
            $downtimeDuration
        );
    }
    
    /**
     * Get monitor target for display
     */
    protected function getMonitorTarget(Monitor $monitor): string
    {
        if ($monitor->type == 'http' || $monitor->type == 'https') {
            return $monitor->url;
        } elseif ($monitor->type == 'port') {
            return $monitor->hostname . ':' . $monitor->port;
        } else {
            return $monitor->hostname;
        }
    }
    
    /**
     * Calculate downtime duration
     */
    protected function getDowntimeDuration(Monitor $monitor): string
    {
        $lastDownHeartbeat = $monitor->heartbeats()
            ->where('status', 0)
            ->orderBy('checked_at', 'desc')
            ->first();
            
        if ($lastDownHeartbeat && $lastDownHeartbeat->checked_at) {
            $duration = now()->diff($lastDownHeartbeat->checked_at);
            if ($duration->days > 0) {
                return sprintf('%d days, %d hours, %d minutes', 
                    $duration->days, $duration->h, $duration->i);
            } elseif ($duration->h > 0) {
                return sprintf('%d hours, %d minutes', $duration->h, $duration->i);
            } else {
                return sprintf('%d minutes', max(1, $duration->i));
            }
        }
        
        return 'Unknown';
    }
    
    /**
     * Check certificate expiry and send notifications if needed
     */
    protected function checkCertificateExpiryNotification(Monitor $monitor): void
    {
        $certificate = $monitor->latestCertificate;
        
        if (!$certificate || !$certificate->valid_to) {
            return;
        }
        
        $daysUntilExpiry = now()->diffInDays($certificate->valid_to, false);
        $notifyDays = $monitor->certificate_expiry_days ?? 14;
        
        // Check if certificate is expiring soon and we should notify
        if ($daysUntilExpiry <= $notifyDays && $daysUntilExpiry >= 0) {
            // Check if we already sent a notification for this certificate
            $lastNotification = $monitor->notificationLogs()
                ->where('type', 'certificate_expiry')
                ->where('created_at', '>=', now()->subDays(1))
                ->exists();
                
            if (!$lastNotification) {
                $message = $this->buildCertificateExpiryMessage($monitor, $certificate, $daysUntilExpiry);
                $this->notificationService->sendCertificateExpiryAlert($monitor, $message);
            }
        }
    }
    
    /**
     * Build certificate expiry notification message
     */
    protected function buildCertificateExpiryMessage(Monitor $monitor, Certificate $certificate, int $daysUntilExpiry): string
    {
        $target = $this->getMonitorTarget($monitor);
        
        $urgency = $daysUntilExpiry <= 7 ? 'CRITICAL' : ($daysUntilExpiry <= 14 ? 'WARNING' : 'INFO');
        $emoji = $daysUntilExpiry <= 7 ? '🔴' : ($daysUntilExpiry <= 14 ? '🟡' : '🔵');
        
        return sprintf(
            "%s SSL CERTIFICATE EXPIRY %s - %s\n\n" .
            "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n" .
            "📊 Monitor: %s\n" .
            "🎯 Target: %s\n" .
            "🔒 Issuer: %s\n" .
            "📅 Expires: %s\n" .
            "⏰ Days Left: %d days\n" .
            "🚨 Urgency: %s\n" .
            "━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n" .
            "⚠️ Please renew your SSL certificate before it expires!",
            $emoji,
            $urgency,
            $monitor->name,
            $monitor->name,
            $target,
            $certificate->issuer ?? 'Unknown',
            $certificate->valid_to->format('Y-m-d'),
            $daysUntilExpiry,
            $urgency
        );
    }
    
    /**
     * Check HTTP/HTTPS monitor
     */
    private function checkHttp(Monitor $monitor): array
    {
        $url = $monitor->url;
        $timeout = $monitor->timeout ?? 30;
        
        try {
            $startTime = microtime(true);
            $response = Http::timeout($timeout)
                ->withOptions([
                    'verify' => false,
                    'allow_redirects' => true,
                ])
                ->get($url);
            
            $ping = round((microtime(true) - $startTime) * 1000, 2);
            
            // Check expected status code if set
            $expectedStatus = $monitor->expected_status ?? null;
            if ($expectedStatus && $response->status() != $expectedStatus) {
                return [
                    'status' => 0,
                    'message' => "Expected HTTP {$expectedStatus}, got {$response->status()}",
                    'ping' => $ping,
                ];
            }
            
            // Consider 200-399 as successful
            $isSuccessful = $response->successful() || $response->redirect();
            $status = $isSuccessful ? 1 : 0;
            $message = $isSuccessful ? "HTTP {$response->status()}" : "HTTP Error {$response->status()}";
            
            return [
                'status' => $status,
                'message' => $message,
                'ping' => $ping,
            ];
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return [
                'status' => 0,
                'message' => 'Connection timeout or refused',
                'ping' => null,
            ];
        } catch (\Illuminate\Http\Client\RequestException $e) {
            return [
                'status' => 0,
                'message' => 'Request failed: ' . ($e->response?->status() ?? 'Unknown error'),
                'ping' => null,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 0,
                'message' => 'Error: ' . $e->getMessage(),
                'ping' => null,
            ];
        }
    }
    
    /**
     * Check port monitor
     */
    private function checkPort(Monitor $monitor): array
    {
        $hostname = $monitor->hostname;
        $port = $monitor->port;
        $timeout = $monitor->timeout ?? 30;
        
        try {
            $startTime = microtime(true);
            $socket = @fsockopen($hostname, $port, $errno, $errstr, $timeout);
            $ping = round((microtime(true) - $startTime) * 1000, 2);
            
            if ($socket) {
                fclose($socket);
                return [
                    'status' => 1,
                    'message' => "Port {$port} is open",
                    'ping' => $ping,
                ];
            } else {
                $errorMsg = $errstr ?: "Connection refused";
                return [
                    'status' => 0,
                    'message' => "Port {$port} is closed: {$errorMsg}",
                    'ping' => null,
                ];
            }
        } catch (\Exception $e) {
            return [
                'status' => 0,
                'message' => 'Connection failed: ' . $e->getMessage(),
                'ping' => null,
            ];
        }
    }
    
    /**
     * Check ping monitor
     */
    private function checkPing(Monitor $monitor): array
    {
        $hostname = $monitor->hostname;
        $timeout = $monitor->timeout ?? 30;
        
        try {
            $startTime = microtime(true);
            
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                $command = sprintf('ping -n 1 -w %d %s', $timeout * 1000, escapeshellarg($hostname));
            } else {
                $command = sprintf('ping -c 1 -W %d %s', $timeout, escapeshellarg($hostname));
            }
            
            $output = null;
            $resultCode = null;
            exec($command, $output, $resultCode);
            
            $ping = round((microtime(true) - $startTime) * 1000, 2);
            
            if ($resultCode === 0) {
                $pingTime = $this->parsePingTime($output);
                return [
                    'status' => 1,
                    'message' => 'Ping successful',
                    'ping' => $pingTime ?? $ping,
                ];
            } else {
                return [
                    'status' => 0,
                    'message' => 'Host unreachable or no response',
                    'ping' => null,
                ];
            }
        } catch (\Exception $e) {
            return [
                'status' => 0,
                'message' => 'Ping failed: ' . $e->getMessage(),
                'ping' => null,
            ];
        }
    }
    
    /**
     * Parse ping time from output
     */
    private function parsePingTime(array $output): ?float
    {
        foreach ($output as $line) {
            if (preg_match('/time[= <]*([0-9.]+)\s*ms/i', $line, $matches)) {
                return (float) $matches[1];
            }
        }
        return null;
    }
    
    /**
     * Check SSL certificate for HTTPS monitor
     */
    private function checkCertificate(Monitor $monitor): ?Certificate
    {
        $url = parse_url($monitor->url);
        $hostname = $url['host'] ?? $monitor->hostname;
        
        try {
            $context = stream_context_create([
                'ssl' => [
                    'capture_peer_cert' => true,
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
            ]);
            
            $client = stream_socket_client(
                "ssl://{$hostname}:443",
                $errno,
                $errstr,
                30,
                STREAM_CLIENT_CONNECT,
                $context
            );
            
            if ($client) {
                $params = stream_context_get_params($client);
                $cert = openssl_x509_parse($params['options']['ssl']['peer_certificate']);
                fclose($client);
                
                if ($cert) {
                    $validFrom = \DateTime::createFromFormat('U', $cert['validFrom_time_t']);
                    $validTo = \DateTime::createFromFormat('U', $cert['validTo_time_t']);
                    
                    return Certificate::updateOrCreate(
                        ['monitor_id' => $monitor->id],
                        [
                            'subject' => $cert['name'] ?? null,
                            'issuer' => $cert['issuer']['CN'] ?? null,
                            'valid_from' => $validFrom,
                            'valid_to' => $validTo,
                            'serial_number' => $cert['serialNumber'] ?? null,
                        ]
                    );
                }
            }
        } catch (\Exception $e) {
            Log::error('Certificate check failed for monitor ' . $monitor->id . ': ' . $e->getMessage());
        }
        
        return null;
    }
    
    /**
     * Check all active monitors
     */
    public function checkAllMonitors(): void
    {
        $monitors = Monitor::where('active', true)->get();
        
        Log::info('Starting check for all monitors', ['count' => $monitors->count()]);
        
        foreach ($monitors as $monitor) {
            try {
                $this->checkMonitor($monitor);
                Log::debug('Monitor checked successfully', ['monitor_id' => $monitor->id, 'name' => $monitor->name]);
            } catch (\Exception $e) {
                Log::error("Failed to check monitor {$monitor->id} ({$monitor->name}): " . $e->getMessage(), [
                    'exception' => $e
                ]);
            }
        }
        
        Log::info('Finished checking all monitors');
    }
}