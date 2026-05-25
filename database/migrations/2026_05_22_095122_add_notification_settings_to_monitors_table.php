<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->boolean('notify_on_down')->default(true);
            $table->boolean('notify_on_recovery')->default(true);
            $table->boolean('notify_on_certificate_expiry')->default(false);
            $table->integer('certificate_expiry_days')->default(14);
            $table->integer('expected_status')->nullable();
        });
    }

    public function down()
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropColumn([
                'notify_on_down',
                'notify_on_recovery',
                'notify_on_certificate_expiry',
                'certificate_expiry_days',
                'expected_status'
            ]);
        });
    }
};