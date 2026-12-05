<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Rules\EgyptianPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class OrderTrackingController extends Controller
{
    public function form(): View
    {
        return view('orders.track');
    }

    /**
     * Requires BOTH the order number and the phone number it was placed with,
     * then redirects to a signed, expiring URL. An order number on its own is
     * never enough to see a customer's address.
     */
    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:32'],
            'phone' => ['required', 'string', new EgyptianPhone],
        ]);

        $phone = EgyptianPhone::normalise($validated['phone']);

        $order = Order::where('order_number', strtoupper(trim($validated['order_number'])))
            ->where('customer_phone', $phone)
            ->first();

        if (! $order) {
            return back()
                ->withInput($request->only('order_number'))
                ->withErrors(['order_number' => __('orders.tracking.not_found')]);
        }

        return redirect()->to(URL::temporarySignedRoute(
            'orders.track.show',
            now()->addHours(6),
            ['order' => $order->order_number],
        ));
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'shippingMethod', 'governorate', 'statusHistory']);

        return view('orders.show', [
            'order' => $order,
            'public' => true,
        ]);
    }
}
