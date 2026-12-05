<?php

return [
    'title' => 'Your cart',
    'drawer_title' => 'Cart',
    'empty_title' => 'Your cart is empty',
    'empty_text' => 'Nothing here yet. The collections are a good place to start.',

    'summary' => [
        'title' => 'Order summary',
        'subtotal' => 'Subtotal',
        'discount' => 'Discount',
        'shipping' => 'Shipping',
        'shipping_at_checkout' => 'Calculated at checkout',
        'total' => 'Total',
        'items' => ':count items',
        'items_one' => '1 item',
        'free_shipping_progress' => 'Spend :amount more for free standard delivery',
        'free_shipping_reached' => 'You have free standard delivery',
    ],

    'coupon' => [
        'label' => 'Discount code',
        'placeholder' => 'Enter code',
        'applied' => 'Code :code applied',
        'remove' => 'Remove code',
    ],

    'errors' => [
        'unavailable' => 'This product is no longer available.',
        'select_options' => 'Please choose the options first.',
        'invalid_variant' => 'That option is not available.',
        'out_of_stock' => 'This product is out of stock.',
        'stock_limited' => 'Only :count available — we adjusted the quantity.',
        'insufficient_stock' => 'Not enough stock for :name.',
        'max_quantity' => 'Maximum quantity reached.',
    ],

    'notices' => [
        'removed' => ':name is no longer available and was removed from your cart.',
        'removed_out_of_stock' => ':name sold out and was removed from your cart.',
        'quantity_reduced' => 'We reduced :name to :count — that is all the stock we have.',
        'added' => 'Added to your cart.',
        'updated' => 'Cart updated.',
        'item_removed' => 'Item removed.',
        'cleared' => 'Cart cleared.',
    ],
];
