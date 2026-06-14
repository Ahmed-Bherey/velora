<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Link invoice to reservation for reservation-based payments
            $table->foreignId('reservation_id')
                ->nullable()
                ->after('order_id')
                ->constrained('reservations')
                ->nullOnDelete();

            // Separate delivery_fee line item so invoice reflects order breakdown exactly
            $table->decimal('delivery_fee', 10, 2)
                ->default(0)
                ->after('discount');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['reservation_id']);
            $table->dropColumn(['reservation_id', 'delivery_fee']);
        });
    }
};
