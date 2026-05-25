<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('heartbeats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitor_id')->constrained()->onDelete('cascade');
            $table->tinyInteger('status')->default(0);
            $table->integer('ping')->nullable();
            $table->text('message')->nullable();
            $table->timestamp('checked_at');
            $table->timestamps();
            
            $table->index(['monitor_id', 'checked_at']);
            $table->index(['status', 'checked_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('heartbeats');
    }
};