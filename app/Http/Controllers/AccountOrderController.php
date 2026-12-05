<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AccountOrderController extends Controller
{
    public function show(Order $order): View
    {
        if ($order->user_id !== Auth::id()) {
            throw new NotFoundHttpException;
        }

        $order->load(['items', 'shippingMethod', 'governorate', 'statusHistory']);

        return view('orders.show', ['order' => $order, 'public' => false]);
    }
}
