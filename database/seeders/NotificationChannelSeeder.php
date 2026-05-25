<?php

namespace Database\Seeders;

use App\Models\NotificationChannel;
use Illuminate\Database\Seeder;

class NotificationChannelSeeder extends Seeder
{
    public function run()
    {
        // Create default email channel (optional)
        NotificationChannel::create([
            'name' => 'Admin Email',
            'type' => 'email',
            'config' => json_encode(['emails' => 'admin@example.com']),
            'is_active' => true,
        ]);
    }
}