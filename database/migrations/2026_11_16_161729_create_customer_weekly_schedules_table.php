<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('customer_weekly_schedules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->cascadeOnDelete();

            // ISO-weekdag: maandag = 1, zondag = 7
            $table->unsignedTinyInteger('day_of_week');

            // Openingstijden of toegestane leveringstijden
            $table->enum('type', ['opening', 'delivery']);

            $table->time('start_time');
            $table->time('end_time');

            $table->timestamps();

            $table->index([
                'customer_id',
                'day_of_week',
                'type',
            ], 'customer_weekly_schedule_lookup');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_weekly_schedules');
    }
};
