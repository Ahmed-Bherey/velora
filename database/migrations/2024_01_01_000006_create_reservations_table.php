<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('restaurant_id')->constrained('restaurants')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('restaurant_branches')->cascadeOnDelete();
            $table->foreignId('hall_id')->constrained('halls')->cascadeOnDelete();
            $table->foreignId('table_id')->constrained('tables')->cascadeOnDelete();
            $table->date('reservation_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->tinyInteger('guest_count')->unsigned();
            $table->enum('status', ['pending', 'confirmed', 'checked_in', 'completed', 'cancelled', 'expired'])
                  ->default('pending');
            $table->text('special_requests')->nullable();
            $table->string('confirmation_code', 20)->unique();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->softDeletes();
            $table->timestamps();

            // Fast availability lookup (most critical query path)
            $table->index(['table_id', 'reservation_date', 'status'], 'idx_res_avail');

            // Customer history
            $table->index(['customer_id', 'status', 'reservation_date'], 'idx_res_customer');

            // Branch daily operations view
            $table->index(['branch_id', 'reservation_date', 'status'], 'idx_res_branch_date');

            // Restaurant-level queries
            $table->index(['restaurant_id', 'reservation_date'], 'idx_res_restaurant_date');

            // Time-range overlap queries / double-booking guard (SELECT FOR UPDATE in service layer)
            $table->index(['table_id', 'reservation_date', 'start_time', 'end_time'], 'idx_res_slot');
        });

        // idx_res_slot is already created inside Schema::create above via $table->index().
        // The raw ALTER TABLE ADD INDEX was MySQL-only and is replaced with the portable Blueprint API.
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
