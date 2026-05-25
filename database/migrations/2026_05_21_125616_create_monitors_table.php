<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('monitors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['http', 'https', 'port', 'ping']);
            $table->string('url')->nullable();
            $table->string('hostname')->nullable();
            $table->integer('port')->nullable();
            $table->integer('interval')->default(60);
            $table->integer('timeout')->default(30);
            $table->boolean('active')->default(true);
            $table->text('description')->nullable();
            $table->json('settings')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('monitors');
            $table->integer('weight')->default(0);
            $table->timestamps();
            
            $table->index(['active', 'name']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('monitors');
    }
};