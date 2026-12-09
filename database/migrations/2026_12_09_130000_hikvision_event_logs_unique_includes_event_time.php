<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hikvision_event_logs')) {
            return;
        }

        Schema::table('hikvision_event_logs', function (Blueprint $table) {
            $table->dropUnique(['device_id', 'serial_no']);
            $table->unique(['device_id', 'serial_no', 'event_time']);
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('hikvision_event_logs')) {
            return;
        }

        Schema::table('hikvision_event_logs', function (Blueprint $table) {
            $table->dropUnique(['device_id', 'serial_no', 'event_time']);
            $table->unique(['device_id', 'serial_no']);
        });
    }
};
