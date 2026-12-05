<?php

namespace App\Models;

use App\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasFactory, HasLocalizedAttributes;

    /** Linked by name from the footer and checkout. */
    public const CORE_SLUGS = ['about', 'shipping-policy', 'returns-policy', 'privacy-policy', 'terms'];

    /** First path segments owned by the application. */
    public const RESERVED_SLUGS = [
        'admin', 'shop', 'categories', 'products', 'cart', 'checkout', 'track', 'contact', 'faq', 'locale',
        'login', 'register', 'logout', 'forgot-password', 'reset-password', 'account', 'invoices', 'storage',
        'livewire', 'up', 'sitemap.xml', 'robots.txt',
    ];

    public function isCore(): bool
    {
        return in_array($this->getOriginal('slug') ?? $this->slug, self::CORE_SLUGS, true);
    }

    protected array $localizable = ['title', 'content', 'meta_title', 'meta_description'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }}
