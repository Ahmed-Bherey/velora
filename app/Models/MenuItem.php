<?php

namespace App\Models;

use App\Enums\MenuItemStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'restaurant_id', 'category_id', 'name', 'name_ar', 'description', 'description_ar',
        'base_price', 'sku', 'image', 'images', 'status', 'preparation_time',
        'calories', 'is_featured', 'is_vegan', 'is_gluten_free', 'is_spicy', 'sort_order',
    ];

    protected $casts = [
        'base_price'     => 'float',
        'images'         => 'array',
        'is_featured'    => 'boolean',
        'is_vegan'       => 'boolean',
        'is_gluten_free' => 'boolean',
        'is_spicy'       => 'boolean',
        'status'         => MenuItemStatus::class,
    ];

    public function restaurant(): BelongsTo  { return $this->belongsTo(Restaurant::class); }
    public function category(): BelongsTo    { return $this->belongsTo(MenuCategory::class, 'category_id'); }
    public function variants(): HasMany      { return $this->hasMany(MenuVariant::class); }
    public function addonGroups(): HasMany   { return $this->hasMany(MenuAddonGroup::class); }
    public function ingredients(): HasMany   { return $this->hasMany(MenuIngredient::class); }
    public function availability(): HasMany  { return $this->hasMany(MenuAvailability::class); }

    public function scopeAvailable($q)      { return $q->where('status', MenuItemStatus::AVAILABLE); }
    public function scopeFeatured($q)       { return $q->where('is_featured', true); }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }
}
