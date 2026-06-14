<?php

namespace App\Services;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Restaurant;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;

class MenuService
{
    // ── Categories ──────────────────────────────────────

    public function listCategories(Restaurant $restaurant, bool $withItems = false)
    {
        $query = $restaurant->menuCategories()
            ->whereNull('parent_id')
            ->with($withItems ? ['children.items', 'items'] : ['children'])
            ->orderBy('sort_order');

        return $query->get();
    }

    public function createCategory(Restaurant $restaurant, array $data): MenuCategory
    {
        if (!empty($data['image']) && $data['image'] instanceof UploadedFile) {
            $data['image'] = $data['image']->store('menu/categories', 'public');
        }

        return $restaurant->menuCategories()->create($data);
    }

    public function updateCategory(MenuCategory $category, array $data): MenuCategory
    {
        if (!empty($data['image']) && $data['image'] instanceof UploadedFile) {
            if ($category->image) Storage::disk('public')->delete($category->image);
            $data['image'] = $data['image']->store('menu/categories', 'public');
        }

        $category->update($data);
        return $category->fresh();
    }

    public function deleteCategory(MenuCategory $category): bool
    {
        if ($category->image) Storage::disk('public')->delete($category->image);
        return $category->delete();
    }

    // ── Items ───────────────────────────────────────────

    public function listItems(Restaurant $restaurant, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = $restaurant->menuItems()
            ->with(['category:id,name', 'variants', 'addonGroups.addons'])
            ->orderBy('sort_order');

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['search'])) {
            $query->where(fn ($q) =>
                $q->where('name', 'LIKE', "%{$filters['search']}%")
                  ->orWhere('name_ar', 'LIKE', "%{$filters['search']}%")
            );
        }
        if (isset($filters['is_featured'])) {
            $query->where('is_featured', (bool) $filters['is_featured']);
        }

        return $query->paginate($perPage);
    }

    public function createItem(Restaurant $restaurant, array $data): MenuItem
    {
        if (!empty($data['image']) && $data['image'] instanceof UploadedFile) {
            $data['image'] = $data['image']->store('menu/items', 'public');
        }

        $item = $restaurant->menuItems()->create($data);

        if (!empty($data['variants'])) {
            foreach ($data['variants'] as $v) {
                $item->variants()->create($v);
            }
        }
        if (!empty($data['ingredients'])) {
            foreach ($data['ingredients'] as $ing) {
                $item->ingredients()->create($ing);
            }
        }
        if (!empty($data['availability'])) {
            foreach ($data['availability'] as $av) {
                $item->availability()->create($av);
            }
        }

        return $item->load(['variants', 'addonGroups.addons', 'ingredients', 'availability']);
    }

    public function updateItem(MenuItem $item, array $data): MenuItem
    {
        if (!empty($data['image']) && $data['image'] instanceof UploadedFile) {
            if ($item->image) Storage::disk('public')->delete($item->image);
            $data['image'] = $data['image']->store('menu/items', 'public');
        }

        $item->update($data);

        // Sync variants if provided
        if (isset($data['variants'])) {
            $item->variants()->delete();
            foreach ($data['variants'] as $v) {
                $item->variants()->create($v);
            }
        }

        return $item->fresh()->load(['variants', 'addonGroups.addons', 'ingredients']);
    }

    public function deleteItem(MenuItem $item): bool
    {
        if ($item->image) Storage::disk('public')->delete($item->image);
        return $item->delete();
    }

    public function syncAddonGroup(MenuItem $item, array $groupData): void
    {
        $group = $item->addonGroups()->updateOrCreate(
            ['id' => $groupData['id'] ?? null],
            array_filter([
                'name'           => $groupData['name'],
                'is_required'    => $groupData['is_required'] ?? false,
                'min_selections' => $groupData['min_selections'] ?? 0,
                'max_selections' => $groupData['max_selections'] ?? 1,
            ])
        );

        if (!empty($groupData['addons'])) {
            $group->addons()->delete();
            foreach ($groupData['addons'] as $addon) {
                $group->addons()->create($addon);
            }
        }
    }
}
