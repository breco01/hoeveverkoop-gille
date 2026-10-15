<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();

            // Bedrijfsgegevens
            $table->string('company_name');
            $table->string('vat_number')->nullable();

            // Contactgegevens
            $table->string('contact_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();

            // Facturatieadres
            $table->string('billing_street')->nullable();
            $table->string('billing_number')->nullable();
            $table->string('billing_postal_code')->nullable();
            $table->string('billing_city')->nullable();
            $table->string('billing_country', 2)->default('BE');

            // Leveradres
            $table->string('delivery_street')->nullable();
            $table->string('delivery_number')->nullable();
            $table->string('delivery_postal_code')->nullable();
            $table->string('delivery_city')->nullable();
            $table->string('delivery_country', 2)->default('BE');

            // Praktische leverinformatie
            $table->text('delivery_instructions')->nullable();

            // Accountstatus
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
