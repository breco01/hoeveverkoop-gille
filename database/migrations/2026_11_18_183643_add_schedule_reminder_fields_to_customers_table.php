<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->timestamp('weekly_schedule_confirmed_at')->nullable();
            $table->timestamp('schedule_reminder_snoozed_until')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn([
                'weekly_schedule_confirmed_at',
                'schedule_reminder_snoozed_until',
            ]);
        });
    }
};
