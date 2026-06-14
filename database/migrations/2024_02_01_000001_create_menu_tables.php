<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Menu Categories
        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('menu_categories')->nullOnDelete();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['restaurant_id', 'is_active']);
        });

        // Menu Items
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('menu_categories')->cascadeOnDelete();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->text('description')->nullable();
            $table->string('description_ar')->nullable();
            $table->decimal('base_price', 10, 2);
            $table->string('sku')->nullable();
            $table->string('image')->nullable();
            $table->json('images')->nullable();
            $table->enum('status', ['available', 'unavailable', 'out_of_stock'])->default('available');
            $table->integer('preparation_time')->default(15)->comment('minutes');
            $table->integer('calories')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_vegan')->default(false);
            $table->boolean('is_gluten_free')->default(false);
            $table->boolean('is_spicy')->default(false);
            $table->integer('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['restaurant_id', 'category_id', 'status']);
            $table->index(['restaurant_id', 'is_featured']);
        });

        // Menu Variants (e.g. Small/Medium/Large)
        Schema::create('menu_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('price', 10, 2);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index('menu_item_id');
        });

        // Menu Addon Groups (e.g. "Extras", "Sauces")
        Schema::create('menu_addon_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_required')->default(false);
            $table->integer('min_selections')->default(0);
            $table->integer('max_selections')->default(1);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Menu Addons
        Schema::create('menu_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('addon_group_id')->constrained('menu_addon_groups')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index('addon_group_id');
        });

        // Menu Ingredients
        Schema::create('menu_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_removable')->default(true);
            $table->boolean('is_allergen')->default(false);
            $table->timestamps();
        });

        // Menu Availability Schedule
        Schema::create('menu_availability', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $table->string('day_of_week'); // monday, tuesday, etc.
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();

            $table->index(['menu_item_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_availability');
        Schema::dropIfExists('menu_ingredients');
        Schema::dropIfExists('menu_addons');
        Schema::dropIfExists('menu_addon_groups');
        Schema::dropIfExists('menu_variants');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menu_categories');
    }
};
