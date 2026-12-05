<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    /** Printable invoice for staff with permission to view orders. */
    public function __invoke(Order $order): View
    {
        Gate::authorize('view', $order);

        return view('invoices.show', ['order' => $order->load('items')]);
    }
}
