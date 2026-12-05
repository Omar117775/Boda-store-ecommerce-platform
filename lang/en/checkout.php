<?php

return [
    'title' => 'Checkout',
    'subtitle' => 'Cash on Delivery, everywhere in Egypt.',

    'steps' => [
        'contact' => 'Contact',
        'delivery' => 'Delivery',
        'payment' => 'Payment',
        'review' => 'Review',
    ],

    'contact' => [
        'title' => 'Contact details',
        'name' => 'Full name',
        'phone' => 'Phone number',
        'phone_hint' => 'Egyptian mobile — the courier will call this number',
        'email' => 'Email address',
        'email_hint' => 'For your order confirmation',
        'have_account' => 'Already have an account?',
        'sign_in' => 'Sign in',
        'guest_note' => 'You can order without an account.',
    ],

    'address' => [
        'title' => 'Delivery address',
        'governorate' => 'Governorate',
        'governorate_placeholder' => 'Choose your governorate',
        'city' => 'City / area',
        'city_placeholder' => 'Choose your city',
        'street' => 'Street address',
        'street_placeholder' => 'Street name and number',
        'building' => 'Building',
        'apartment' => 'Apartment',
        'landmark' => 'Nearby landmark',
        'notes' => 'Delivery notes',
        'notes_placeholder' => 'Anything the courier should know',
        'saved' => 'Saved addresses',
        'use_new' => 'Use a new address',
        'save_address' => 'Save this address to my account',
        'set_default' => 'Make this my default address',
    ],

    'shipping' => [
        'title' => 'Delivery method',
        'estimate' => ':min–:max working days',
        'estimate_one' => ':min working day',
        'select_governorate_first' => 'Choose a governorate to see delivery options',
    ],

    'payment' => [
        'title' => 'Payment',
        'cod' => 'Cash on Delivery',
        'cod_hint' => 'Pay the courier in cash when your order arrives.',
        'online_soon' => 'Card and wallet payments are coming soon.',
        'online_disabled' => 'Not available yet',
    ],

    'summary' => [
        'title' => 'Your order',
        'edit_cart' => 'Edit cart',
        'place_order' => 'Place order',
        'placing' => 'Placing your order…',
        'terms_note' => 'By placing this order you agree to our :terms and :privacy.',
        'terms' => 'Terms',
        'privacy' => 'Privacy Policy',
    ],

    'confirmation' => [
        'title' => 'Order confirmed',
        'thanks' => 'Thank you, :name.',
        'text' => 'We have your order and will call to confirm before dispatch.',
        'order_number' => 'Order number',
        'estimated_delivery' => 'Estimated delivery',
        'payment_note' => 'Please have :amount ready in cash for the courier.',
        'track' => 'Track this order',
        'create_account' => 'Create an account to track this and future orders.',
        'email_sent' => 'A confirmation has been sent to :email.',
    ],

    'errors' => [
        'empty_cart' => 'Your cart is empty.',
        'unsupported_payment' => 'That payment method is not available yet.',
        'governorate_required' => 'Please choose a governorate.',
        'shipping_required' => 'Please choose a delivery method.',
        'phone_invalid' => 'Enter a valid Egyptian mobile number, e.g. 01012345678.',
        'failed' => 'We could not place your order. Nothing has been charged — please try again.',
    ],

    'building' => 'Building',
    'apartment' => 'Apt',
];
