<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->boolean('last_status')->nullable()->after('active');
            $table->timestamp('last_checked_at')->nullable()->after('last_status');
        });
    }

    public function down()
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropColumn(['last_status', 'last_checked_at']);
        });
    }
};