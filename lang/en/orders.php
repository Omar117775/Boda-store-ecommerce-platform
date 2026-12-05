<?php

return [
    'errors' => [
        'transition' => 'An order cannot move from :from to :to.',
    ],

    'mail' => [
        'subject' => 'Your BODA STORE order :number',
        'intro' => 'Thank you, :name. We have your order and will call to confirm before dispatch.',
        'pay' => 'Please have :amount ready in cash for the courier.',
        'track' => 'Track your order with its number and your phone number.',
    ],

    'status' => [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'returned' => 'Returned',
    ],

    'payment_status' => [
        'pending' => 'Awaiting payment',
        'paid' => 'Paid',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
    ],

    'payment_method' => [
        'cod' => 'Cash on Delivery',
    ],

    'history' => [
        'placed' => 'Order placed by the customer',
        'title' => 'Order history',
    ],

    'labels' => [
        'order' => 'Order',
        'orders' => 'Orders',
        'order_number' => 'Order number',
        'placed_on' => 'Placed on',
        'status' => 'Status',
        'items' => 'Items',
        'shipping_address' => 'Shipping address',
        'payment_method' => 'Payment method',
        'delivery_method' => 'Delivery method',
        'subtotal' => 'Subtotal',
        'discount' => 'Discount',
        'shipping' => 'Shipping',
        'total' => 'Total',
        'quantity' => 'Qty',
        'track' => 'Track order',
        'reorder' => 'Order again',
        'cancel' => 'Cancel order',
        'invoice' => 'Invoice',
        'notes' => 'Delivery notes',
    ],

    'tracking' => [
        'title' => 'Order tracking',
        'lookup_title' => 'Track an order',
        'lookup_text' => 'Enter your order number and the phone number you ordered with.',
        'order_number' => 'Order number',
        'phone' => 'Phone number',
        'submit' => 'Track',
        'not_found' => 'We could not find an order with those details.',
    ],

    'cancel' => [
        'confirm' => 'Cancel this order? This cannot be undone.',
        'done' => 'Your order has been cancelled.',
        'not_allowed' => 'This order can no longer be cancelled. Please contact us.',
        'reason' => 'Cancelled by the customer',
    ],

    'empty' => [
        'title' => 'No orders yet',
        'text' => 'When you place an order it will appear here.',
    ],
];
