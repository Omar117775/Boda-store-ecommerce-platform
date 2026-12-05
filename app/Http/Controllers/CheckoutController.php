<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CheckoutController extends Controller
{
    public function __construct(private readonly CartService $carts) {}

    public function index(): View|RedirectResponse
    {
        $cart = $this->carts->current(createIfMissing: false);

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        return view('checkout.index');
    }

    /**
     * The confirmation page is reachable straight after placing the order via a
     * one-shot session key, or at any time by the customer who owns it. A guest
     * who has lost the session must use order tracking instead, so an order
     * number alone never exposes someone else's address and phone number.
     */
    public function confirmation(Request $request, Order $order): View
    {
        $justPlaced = $request->session()->get('boda_last_order') === $order->order_number;
        $ownedByUser = Auth::check() && $order->user_id === Auth::id();

        if (! $justPlaced && ! $ownedByUser) {
            throw new NotFoundHttpException;
        }

        $order->load(['items', 'shippingMethod', 'governorate', 'statusHistory']);

        return view('checkout.confirmation', [
            'order' => $order,
            'justPlaced' => $justPlaced,
        ]);
    }
}
