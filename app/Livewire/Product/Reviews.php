<?php

namespace App\Livewire\Product;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Support\Facades\Auth;
use App\Livewire\Concerns\ThrottlesActions;
use Livewire\Component;
use Livewire\WithPagination;

class Reviews extends Component
{
    use ThrottlesActions;
    use WithPagination;

    public Product $product;

    public bool $formOpen = false;

    public bool $submitted = false;

    public string $authorName = '';

    public int $rating = 5;

    public string $title = '';

    public string $body = '';

    public function mount(Product $product): void
    {
        $this->product = $product;
        $this->authorName = Auth::user()?->name ?? '';
    }

    protected function rules(): array
    {
        return [
            'authorName' => ['required', 'string', 'min:2', 'max:120'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:160'],
            'body' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'authorName' => __('shop.reviews_form.name'),
            'rating' => __('shop.reviews_form.rating'),
            'title' => __('shop.product.review_title'),
            'body' => __('shop.product.review_body'),
        ];
    }

    public function submit(): void
    {
        $validated = $this->validate();
        $this->throttle('review', 4, 600, 'body');

        $user = Auth::user();

        // A review is marked verified only when this account actually has a
        // delivered order containing this product.
        $verifiedOrder = $user
            ? Order::where('user_id', $user->id)
                ->whereIn('status', ['delivered', 'shipped'])
                ->whereHas('items', fn ($q) => $q->where('product_id', $this->product->id))
                ->latest()
                ->first()
            : null;

        Review::create([
            'product_id' => $this->product->id,
            'user_id' => $user?->id,
            'order_id' => $verifiedOrder?->id,
            'author_name' => $validated['authorName'],
            'rating' => $validated['rating'],
            'title' => $validated['title'] ?: null,
            'body' => $validated['body'],
            // Reviews are held for moderation rather than published straight away.
            'is_approved' => false,
            'is_verified_purchase' => $verifiedOrder !== null,
        ]);

        $this->reset(['title', 'body']);
        $this->rating = 5;
        $this->formOpen = false;
        $this->submitted = true;
    }

    public function render()
    {
        $reviews = Review::where('product_id', $this->product->id)
            ->where('is_approved', true)
            ->latest()
            ->paginate(5);

        $breakdown = Review::where('product_id', $this->product->id)
            ->where('is_approved', true)
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        return view('livewire.product.reviews', [
            'reviews' => $reviews,
            'breakdown' => $breakdown,
        ]);
    }
}
