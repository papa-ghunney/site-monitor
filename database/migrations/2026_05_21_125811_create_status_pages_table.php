<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('status_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('footer_text')->nullable();
            $table->string('theme')->default('auto');
            $table->timestamps();
        });
        
        Schema::create('status_page_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('status_page_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->integer('order')->default(0);
            $table->timestamps();
        });
        
        Schema::create('status_page_monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('status_page_id')->constrained()->onDelete('cascade');
            $table->foreignId('monitor_id')->constrained()->onDelete('cascade');
            $table->foreignId('group_id')->nullable()->constrained('status_page_groups');
            $table->integer('order')->default(0);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('status_page_monitors');
        Schema::dropIfExists('status_page_groups');
        Schema::dropIfExists('status_pages');
    }
};