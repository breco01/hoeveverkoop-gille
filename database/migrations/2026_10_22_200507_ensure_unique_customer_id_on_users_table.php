<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $indexes = DB::select("PRAGMA index_list('users')");

        foreach ($indexes as $index) {
            if ($index->name === 'users_customer_id_unique') {
                return;
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('customer_id', 'users_customer_id_unique');
        });
    }

    public function down(): void
    {
        // De index wordt bewust behouden.
        // Hij kan al vóór deze migratie hebben bestaan.
    }
};