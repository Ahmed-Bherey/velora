<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('logo', 500)->nullable();
            $table->string('cover_image', 500)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->json('working_hours')->nullable();
            $table->decimal('average_rating', 3, 2)->default(0.00);
            $table->softDeletes();
            $table->timestamps();

            $table->index('owner_id');
            $table->index('status');
            $table->index('average_rating');
            $table->index('slug');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurants');
    }
};
