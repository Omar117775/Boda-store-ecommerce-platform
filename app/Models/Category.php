<?php

namespace App\Models;

use App\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasFactory, HasLocalizedAttributes, SoftDeletes;

    protected array $localizable = ['name', 'description', 'meta_title', 'meta_description'];

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::saved(function (self $model): void {
            rescue(fn () => \App\Support\Media::optimise($model->image_path));
            rescue(fn () => \App\Support\Media::optimise($model->banner_path));
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Adds `products_count` covering the category and its subcategories, which
     * is where products actually live.
     */
    public function scopeWithTreeProductCount(Builder $query): Builder
    {
        if ($query->getQuery()->columns === null) {
            $query->select('categories.*');
        }

        return $query->addSelect(['products_count' => Product::query()->active()
            ->selectRaw('count(*)')
            ->whereIn('products.category_id', fn ($sub) => $sub->select('node.id')
                ->from('categories as node')
                ->whereNull('node.deleted_at')
                ->where(fn ($q) => $q->whereColumn('node.id', 'categories.id')
                    ->orWhereColumn('node.parent_id', 'categories.id'))),
        ]);
    }

    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /** IDs of this category and every descendant, for product filtering. */
    public function descendantIds(): array
    {
        $ids = [$this->id];

        foreach ($this->children as $child) {
            $ids = array_merge($ids, $child->descendantIds());
        }

        return $ids;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function getUrlAttribute(): string
    {
        return route('categories.show', ['category' => $this->slug]);
    }
}
