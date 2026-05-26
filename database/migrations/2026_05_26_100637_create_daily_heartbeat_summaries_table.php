<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('daily_heartbeat_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitor_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->integer('total_checks')->default(0);
            $table->integer('up_checks')->default(0);
            $table->integer('down_checks')->default(0);
            $table->float('uptime_percentage')->default(0);
            $table->float('avg_response_time')->nullable();
            $table->integer('min_response_time')->nullable();
            $table->integer('max_response_time')->nullable();
            $table->timestamps();
            
            $table->unique(['monitor_id', 'date']);
            $table->index('date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('daily_heartbeat_summaries');
    }
};