<?php

namespace App\Console\Commands;

use App\Models\Monitor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class MonitorsReportCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'monitors:report
                            {--email= : Send report to specific email}
                            {--days=30 : Number of days for uptime calculation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate and send daily uptime report';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = $this->option('days');
        $monitors = Monitor::where('active', true)->get();
        
        if ($monitors->isEmpty()) {
            $this->warn('No active monitors found.');
            return Command::SUCCESS;
        }
        
        $report = [];
        $totalUptime = 0;
        
        foreach ($monitors as $monitor) {
            $uptime = $monitor->getUptimeAttribute($days);
            $avgResponse = $monitor->getAveragePingAttribute($days);
            $status = $monitor->status;
            
            $report[] = [
                'name' => $monitor->name,
                'type' => $monitor->type,
                'status' => $status['text'],
                'uptime' => $uptime,
                'avg_response' => $avgResponse ? "{$avgResponse}ms" : 'N/A',
                'last_check' => $monitor->last_checked_at?->diffForHumans() ?? 'Never',
            ];
            
            $totalUptime += $uptime;
        }
        
        $avgUptime = $totalUptime / $monitors->count();
        
        // Log the report
        Log::info('Daily Uptime Report', [
            'total_monitors' => $monitors->count(),
            'avg_uptime' => round($avgUptime, 2),
            'date' => now()->toDateString(),
        ]);
        
        // Display in console
        $this->table(['Name', 'Type', 'Status', 'Uptime %', 'Avg Response', 'Last Check'], $report);
        $this->newLine();
        $this->info("Average uptime across all monitors: " . round($avgUptime, 2) . "%");
        
        // Send email if requested
        if ($email = $this->option('email')) {
            $this->sendEmailReport($email, $report, $avgUptime, $days);
        }
        
        return Command::SUCCESS;
    }
    
    /**
     * Send email report
     */
    protected function sendEmailReport($email, $report, $avgUptime, $days)
    {
        // You'll need to create a mailable class for this
        // For now, just log it
        Log::info("Report would be sent to {$email}");
        $this->info("Report would be sent to {$email}");
        
        // Example mail code (uncomment when you have mail configured):
        /*
        Mail::send('emails.uptime-report', [
            'report' => $report,
            'avgUptime' => $avgUptime,
            'days' => $days,
            'date' => now()->toDateString(),
        ], function ($message) use ($email) {
            $message->to($email)
                    ->subject('Daily Uptime Report - ' . now()->toDateString());
        });
        
        $this->info("Email sent to {$email}");
        */
    }
}