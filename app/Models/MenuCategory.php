<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MenuCategory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'restaurant_id', 'parent_id', 'name', 'name_ar',
        'description', 'image', 'sort_order', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function restaurant(): BelongsTo { return $this->belongsTo(Restaurant::class); }
    public function parent(): BelongsTo    { return $this->belongsTo(MenuCategory::class, 'parent_id'); }
    public function children(): HasMany    { return $this->hasMany(MenuCategory::class, 'parent_id'); }
    public function items(): HasMany       { return $this->hasMany(MenuItem::class, 'category_id'); }

    public function scopeActive($q)        { return $q->where('is_active', true); }
}
