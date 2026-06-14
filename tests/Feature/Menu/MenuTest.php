<?php

namespace Tests\Feature\Menu;

use App\Enums\UserRole;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected User $customer;
    protected Restaurant $restaurant;
    protected string $ownerToken;
    protected string $customerToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);

        $this->owner = User::factory()->create();
        $this->owner->assignRole(UserRole::RESTAURANT_OWNER->value);
        $this->ownerToken = $this->owner->createToken('test')->plainTextToken;

        $this->customer = User::factory()->create();
        $this->customer->assignRole(UserRole::CUSTOMER->value);
        $this->customerToken = $this->customer->createToken('test')->plainTextToken;

        $this->restaurant = Restaurant::factory()->create(['owner_id' => $this->owner->id]);
    }

    public function test_owner_can_create_category(): void
    {
        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/menu/categories", [
                 'name'      => 'Starters',
                 'name_ar'   => 'مقبلات',
                 'is_active' => true,
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.name', 'Starters');
    }

    public function test_customer_cannot_create_category(): void
    {
        $this->withToken($this->customerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/menu/categories", [
                 'name' => 'Starters',
             ])
             ->assertStatus(403);
    }

    public function test_public_can_list_menu_items(): void
    {
        $category = MenuCategory::create([
            'restaurant_id' => $this->restaurant->id,
            'name'          => 'Mains',
            'is_active'     => true,
        ]);

        MenuItem::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id'   => $category->id,
            'name'          => 'Grilled Chicken',
            'base_price'    => 85.00,
            'status'        => 'available',
        ]);

        $this->getJson("/api/v1/restaurants/{$this->restaurant->id}/menu")
             ->assertStatus(200)
             ->assertJsonStructure(['data', 'meta']);
    }

    public function test_owner_can_create_menu_item_with_variants(): void
    {
        $category = MenuCategory::create([
            'restaurant_id' => $this->restaurant->id,
            'name'          => 'Drinks',
            'is_active'     => true,
        ]);

        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/menu/items", [
                 'category_id' => $category->id,
                 'name'        => 'Fresh Juice',
                 'base_price'  => 30.00,
                 'status'      => 'available',
                 'variants'    => [
                     ['name' => 'Small',  'price' => 25.00, 'is_default' => true],
                     ['name' => 'Medium', 'price' => 35.00],
                     ['name' => 'Large',  'price' => 45.00],
                 ],
             ])
             ->assertStatus(201)
             ->assertJsonPath('data.name', 'Fresh Juice')
             ->assertJsonCount(3, 'data.variants');
    }

    public function test_owner_can_update_menu_item(): void
    {
        $category = MenuCategory::create([
            'restaurant_id' => $this->restaurant->id,
            'name'          => 'Mains',
            'is_active'     => true,
        ]);

        $item = MenuItem::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id'   => $category->id,
            'name'          => 'Old Name',
            'base_price'    => 50.00,
            'status'        => 'available',
        ]);

        $this->withToken($this->ownerToken)
             ->putJson("/api/v1/restaurants/{$this->restaurant->id}/menu/items/{$item->id}", [
                 'name'       => 'Updated Name',
                 'base_price' => 65.00,
             ])
             ->assertStatus(200)
             ->assertJsonPath('data.name', 'Updated Name');
    }

    public function test_owner_can_delete_menu_item(): void
    {
        $category = MenuCategory::create([
            'restaurant_id' => $this->restaurant->id,
            'name'          => 'Category',
            'is_active'     => true,
        ]);

        $item = MenuItem::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id'   => $category->id,
            'name'          => 'To Delete',
            'base_price'    => 40.00,
            'status'        => 'available',
        ]);

        $this->withToken($this->ownerToken)
             ->deleteJson("/api/v1/restaurants/{$this->restaurant->id}/menu/items/{$item->id}")
             ->assertStatus(200);

        $this->assertSoftDeleted('menu_items', ['id' => $item->id]);
    }

    public function test_addon_group_can_be_synced(): void
    {
        $category = MenuCategory::create([
            'restaurant_id' => $this->restaurant->id,
            'name'          => 'Pizza',
            'is_active'     => true,
        ]);

        $item = MenuItem::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id'   => $category->id,
            'name'          => 'Margherita',
            'base_price'    => 120.00,
            'status'        => 'available',
        ]);

        $this->withToken($this->ownerToken)
             ->postJson("/api/v1/restaurants/{$this->restaurant->id}/menu/items/{$item->id}/addon-groups", [
                 'name'           => 'Extra Toppings',
                 'is_required'    => false,
                 'min_selections' => 0,
                 'max_selections' => 3,
                 'addons'         => [
                     ['name' => 'Extra Cheese', 'price' => 15.00],
                     ['name' => 'Mushrooms',    'price' => 10.00],
                     ['name' => 'Olives',       'price' => 8.00],
                 ],
             ])
             ->assertStatus(200);

        $this->assertDatabaseHas('menu_addon_groups', ['menu_item_id' => $item->id, 'name' => 'Extra Toppings']);
        $this->assertDatabaseHas('menu_addons', ['name' => 'Extra Cheese']);
    }
}
