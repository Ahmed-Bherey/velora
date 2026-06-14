<?php

namespace App\Http\Controllers\Api\V1\Menu;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\MenuCategory;
use App\Models\Restaurant;
use App\Services\MenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function __construct(private readonly MenuService $menuService) {}

    // ── Categories ──────────────────────────────

    public function categories(Restaurant $restaurant, Request $request): JsonResponse
    {
        $categories = $this->menuService->listCategories(
            $restaurant,
            $request->boolean('with_items')
        );
        return ApiResponse::success($categories, 'Categories retrieved.');
    }

    public function storeCategory(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'name_ar'     => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image'       => ['nullable', 'image', 'max:2048'],
            'parent_id'   => ['nullable', 'integer', 'exists:menu_categories,id'],
            'sort_order'  => ['nullable', 'integer'],
            'is_active'   => ['nullable', 'boolean'],
        ]);

        $category = $this->menuService->createCategory($restaurant, $data);
        return ApiResponse::created($category, 'Category created.');
    }

    public function updateCategory(Request $request, Restaurant $restaurant, MenuCategory $category): JsonResponse
    {
        $this->authorize('update', $restaurant);

        if ($category->restaurant_id !== $restaurant->id) {
            return ApiResponse::notFound('Category not found for this restaurant.');
        }

        $data = $request->validate([
            'name'       => ['sometimes', 'string', 'max:255'],
            'name_ar'    => ['nullable', 'string'],
            'description'=> ['nullable', 'string'],
            'image'      => ['nullable', 'image', 'max:2048'],
            'sort_order' => ['nullable', 'integer'],
            'is_active'  => ['nullable', 'boolean'],
        ]);

        return ApiResponse::success($this->menuService->updateCategory($category, $data), 'Category updated.');
    }

    public function destroyCategory(Request $request, Restaurant $restaurant, MenuCategory $category): JsonResponse
    {
        $this->authorize('update', $restaurant);

        if ($category->restaurant_id !== $restaurant->id) {
            return ApiResponse::notFound('Category not found for this restaurant.');
        }

        $this->menuService->deleteCategory($category);
        return ApiResponse::noContent('Category deleted.');
    }

    // ── Items ───────────────────────────────────

    public function items(Request $request, Restaurant $restaurant): JsonResponse
    {
        $items = $this->menuService->listItems(
            $restaurant,
            $request->only(['category_id', 'status', 'search', 'is_featured']),
            $request->integer('per_page', 20)
        );
        return ApiResponse::success($items, 'Menu items retrieved.');
    }

    public function showItem(Restaurant $restaurant, MenuItem $item): JsonResponse
    {
        $item->load(['category:id,name', 'variants', 'addonGroups.addons', 'ingredients', 'availability']);
        return ApiResponse::success($item, 'Item retrieved.');
    }

    public function storeItem(Request $request, Restaurant $restaurant): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'category_id'       => ['required', 'integer', 'exists:menu_categories,id'],
            'name'              => ['required', 'string', 'max:255'],
            'name_ar'           => ['nullable', 'string'],
            'description'       => ['nullable', 'string'],
            'description_ar'    => ['nullable', 'string'],
            'base_price'        => ['required', 'numeric', 'min:0'],
            'image'             => ['nullable', 'image', 'max:3072'],
            'status'            => ['nullable', 'string'],
            'preparation_time'  => ['nullable', 'integer', 'min:1'],
            'calories'          => ['nullable', 'integer'],
            'is_featured'       => ['nullable', 'boolean'],
            'is_vegan'          => ['nullable', 'boolean'],
            'is_gluten_free'    => ['nullable', 'boolean'],
            'is_spicy'          => ['nullable', 'boolean'],
            'sort_order'        => ['nullable', 'integer'],
            'variants'          => ['nullable', 'array'],
            'variants.*.name'   => ['required_with:variants', 'string'],
            'variants.*.price'  => ['required_with:variants', 'numeric'],
            'variants.*.is_default' => ['nullable', 'boolean'],
            'ingredients'       => ['nullable', 'array'],
            'availability'      => ['nullable', 'array'],
        ]);

        $item = $this->menuService->createItem($restaurant, $data);
        return ApiResponse::created($item, 'Menu item created.');
    }

    public function updateItem(Request $request, Restaurant $restaurant, MenuItem $item): JsonResponse
    {
        $this->authorize('update', $restaurant);

        if ($item->restaurant_id !== $restaurant->id) {
            return ApiResponse::notFound('Item not found for this restaurant.');
        }

        $data = $request->validate([
            'name'             => ['sometimes', 'string'],
            'name_ar'          => ['nullable', 'string'],
            'description'      => ['nullable', 'string'],
            'base_price'       => ['sometimes', 'numeric', 'min:0'],
            'image'            => ['nullable', 'image', 'max:3072'],
            'status'           => ['nullable', 'string'],
            'preparation_time' => ['nullable', 'integer'],
            'is_featured'      => ['nullable', 'boolean'],
            'is_vegan'         => ['nullable', 'boolean'],
            'variants'         => ['nullable', 'array'],
        ]);

        return ApiResponse::success($this->menuService->updateItem($item, $data), 'Item updated.');
    }

    public function destroyItem(Request $request, Restaurant $restaurant, MenuItem $item): JsonResponse
    {
        $this->authorize('update', $restaurant);

        if ($item->restaurant_id !== $restaurant->id) {
            return ApiResponse::notFound('Item not found for this restaurant.');
        }

        $this->menuService->deleteItem($item);
        return ApiResponse::noContent('Item deleted.');
    }

    public function syncAddonGroup(Request $request, Restaurant $restaurant, MenuItem $item): JsonResponse
    {
        $this->authorize('update', $restaurant);

        $data = $request->validate([
            'id'             => ['nullable', 'integer'],
            'name'           => ['required', 'string'],
            'is_required'    => ['nullable', 'boolean'],
            'min_selections' => ['nullable', 'integer'],
            'max_selections' => ['nullable', 'integer'],
            'addons'         => ['nullable', 'array'],
            'addons.*.name'  => ['required_with:addons', 'string'],
            'addons.*.price' => ['required_with:addons', 'numeric'],
        ]);

        $this->menuService->syncAddonGroup($item, $data);

        return ApiResponse::success(
            $item->load('addonGroups.addons'),
            'Addon group synced.'
        );
    }
}
