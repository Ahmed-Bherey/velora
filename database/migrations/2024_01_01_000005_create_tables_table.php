<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hall_id')->constrained('halls')->cascadeOnDelete();
            $table->string('name', 100);
            $table->tinyInteger('capacity')->unsigned();
            $table->enum('shape', ['rectangle', 'circle', 'square'])->default('rectangle');
            $table->decimal('x_position', 8, 2)->default(0);
            $table->decimal('y_position', 8, 2)->default(0);
            $table->decimal('width', 8, 2)->default(100);
            $table->decimal('height', 8, 2)->default(100);
            $table->decimal('rotation', 5, 2)->default(0);
            $table->boolean('is_vip')->default(false);
            $table->enum('status', ['available', 'unavailable', 'maintenance', 'reserved'])->default('available');
            $table->softDeletes();
            $table->timestamps();

            $table->index('hall_id');
            $table->index('status');
            $table->index(['hall_id', 'status']);
            $table->index(['hall_id', 'capacity', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tables');
    }
};
