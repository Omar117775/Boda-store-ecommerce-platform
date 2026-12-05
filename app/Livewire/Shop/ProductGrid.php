<?php

namespace App\Livewire\Shop;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ProductGrid extends Component
{
    use WithPagination;

    /** Locked to a single category when rendered on a category page. */
    #[Locked]
    public ?string $lockedCategory = null;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'category', except: '')]
    public string $categorySlug = '';

    #[Url(as: 'sort', except: 'featured')]
    public string $sort = 'featured';

    #[Url(as: 'min', except: null)]
    public ?string $minPrice = null;

    #[Url(as: 'max', except: null)]
    public ?string $maxPrice = null;

    #[Url(as: 'sale', except: false)]
    public bool $onSale = false;

    #[Url(as: 'available', except: false)]
    public bool $inStock = false;

    public int $perPage = 12;

    public const SORTS = ['featured', 'newest', 'price_asc', 'price_desc', 'popular', 'rating'];

    public function mount(array $initial = [], ?string $lockedCategory = null): void
    {
        $this->lockedCategory = $lockedCategory;

        $this->search = (string) ($initial['search'] ?? '');
        $this->categorySlug = $lockedCategory ? '' : (string) ($initial['categorySlug'] ?? '');
        $this->sort = in_array($initial['sort'] ?? '', self::SORTS, true) ? $initial['sort'] : 'featured';
        $this->onSale = (bool) ($initial['onSale'] ?? false);
        $this->inStock = (bool) ($initial['inStock'] ?? false);
        $this->minPrice = $this->sanitisePrice($initial['minPrice'] ?? null);
        $this->maxPrice = $this->sanitisePrice($initial['maxPrice'] ?? null);
    }

    // Any filter change returns to page one.
    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedCategorySlug(): void { $this->resetPage(); }
    public function updatedSort(): void { $this->resetPage(); }
    public function updatedMinPrice(): void { $this->minPrice = $this->sanitisePrice($this->minPrice); $this->resetPage(); }
    public function updatedMaxPrice(): void { $this->maxPrice = $this->sanitisePrice($this->maxPrice); $this->resetPage(); }
    public function updatedOnSale(): void { $this->resetPage(); }
    public function updatedInStock(): void { $this->resetPage(); }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->categorySlug = '';
        $this->sort = 'featured';
        $this->minPrice = null;
        $this->maxPrice = null;
        $this->onSale = false;
        $this->inStock = false;
        $this->resetPage();
    }

    public function removeFilter(string $filter): void
    {
        match ($filter) {
            'search' => $this->search = '',
            'category' => $this->categorySlug = '',
            'price' => [$this->minPrice, $this->maxPrice] = [null, null],
            'sale' => $this->onSale = false,
            'stock' => $this->inStock = false,
            default => null,
        };

        $this->resetPage();
    }

    private function sanitisePrice(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $number = filter_var($value, FILTER_VALIDATE_FLOAT);

        return $number === false || $number < 0 ? null : (string) (int) $number;
    }

    /** @return array<int, array{key: string, label: string}> */
    public function getActiveFiltersProperty(): array
    {
        $active = [];

        if ($this->search !== '') {
            $active[] = ['key' => 'search', 'label' => '“'.$this->search.'”'];
        }

        if ($this->categorySlug !== '') {
            $name = Category::where('slug', $this->categorySlug)->value(Category::localizedColumn('name'));

            if ($name) {
                $active[] = ['key' => 'category', 'label' => $name];
            }
        }

        if ($this->minPrice !== null || $this->maxPrice !== null) {
            $active[] = [
                'key' => 'price',
                'label' => trim(($this->minPrice ?? '0').' – '.($this->maxPrice ?? '∞')).' '.__('common.currency'),
            ];
        }

        if ($this->onSale) {
            $active[] = ['key' => 'sale', 'label' => __('shop.filters.on_sale_only')];
        }

        if ($this->inStock) {
            $active[] = ['key' => 'stock', 'label' => __('shop.filters.in_stock_only')];
        }

        return $active;
    }

    private function query(): Builder
    {
        $query = Product::query()
            ->active()
            ->with(['primaryImage', 'category', 'images' => fn ($q) => $q->limit(2)]);

        if ($this->search !== '') {
            $query->search($this->search);
        }

        $slug = $this->lockedCategory ?: $this->categorySlug;

        if ($slug !== '') {
            $category = Category::active()->with('children')->where('slug', $slug)->first();

            if ($category) {
                $query->whereIn('category_id', $category->descendantIds());
            } else {
                // An unknown slug must return nothing, not everything.
                $query->whereRaw('1 = 0');
            }
        }

        if ($this->minPrice !== null) {
            $query->whereRaw('COALESCE(sale_price, price) >= ?', [(float) $this->minPrice]);
        }

        if ($this->maxPrice !== null) {
            $query->whereRaw('COALESCE(sale_price, price) <= ?', [(float) $this->maxPrice]);
        }

        if ($this->onSale) {
            $query->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price');
        }

        if ($this->inStock) {
            $query->inStock();
        }

        return match ($this->sort) {
            'newest' => $query->latest('published_at')->latest('id'),
            'price_asc' => $query->orderByRaw('COALESCE(sale_price, price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, price) DESC'),
            'popular' => $query->orderByDesc('sales_count')->orderByDesc('views_count'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('reviews_count'),
            default => $query->orderByDesc('is_featured')->orderByDesc('sales_count')->latest('published_at'),
        };
    }

    public function render()
    {
        return view('livewire.shop.product-grid', [
            'products' => $this->query()->paginate($this->perPage),
            'categories' => Category::active()
                ->roots()
                ->with(['children' => fn ($q) => $q->active()->orderBy('sort_order')])
                ->withTreeProductCount()
                ->orderBy('sort_order')
                ->get(),
            'activeFilters' => $this->activeFilters,
        ]);
    }
}
