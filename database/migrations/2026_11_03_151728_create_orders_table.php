<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Zakelijke klant
            $table->foreignId('customer_id')
                ->constrained()
                ->restrictOnDelete();

            // Uniek, leesbaar bestelnummer
            $table->string('order_number')->unique();

            // Bestelstatus
            $table->string('status', 30)->default('pending');

            // Gewenste leverdatum
            $table->date('delivery_date')->nullable();

            // Moment waarop de bestelling werd geplaatst
            $table->timestamp('placed_at')->nullable();

            // Moment waarop de beheerder bevestigde
            $table->timestamp('confirmed_at')->nullable();

            // Moment waarop de bestelling werd geleverd
            $table->timestamp('delivered_at')->nullable();

            // Moment waarop de bestelling werd geannuleerd
            $table->timestamp('cancelled_at')->nullable();

            // Totaalbedragen in euro
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);

            // Opmerkingen
            $table->text('customer_notes')->nullable();
            $table->text('admin_notes')->nullable();

            // Tijdstippen van aanmaak en wijziging
            $table->timestamps();

            // Indexen voor veelgebruikte zoekopdrachten
            $table->index(['customer_id', 'created_at']);
            $table->index(['status', 'delivery_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
