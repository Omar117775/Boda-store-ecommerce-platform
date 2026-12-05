<?php

return [
    'mail' => [
        'reset_subject' => 'Reset your BODA STORE password',
        'greeting' => 'Hello :name,',
        'reset_intro' => 'We received a request to reset the password for your account.',
        'reset_button' => 'Choose a new password',
        'reset_expiry' => 'This link works once and expires in :minutes minutes.',
        'reset_ignore' => 'If you did not ask for this, ignore this email: your password stays as it is.',
    ],

    'title' => 'My account',
    'greeting' => 'Hello, :name',

    'nav' => [
        'overview' => 'Overview',
        'orders' => 'Orders',
        'addresses' => 'Addresses',
        'profile' => 'Profile',
        'security' => 'Security',
        'logout' => 'Sign out',
    ],

    'auth' => [
        'login_title' => 'Sign in',
        'login_subtitle' => 'Welcome back.',
        'register_title' => 'Create an account',
        'register_subtitle' => 'Faster checkout and your full order history.',
        'name' => 'Full name',
        'email' => 'Email address',
        'phone' => 'Phone number',
        'password' => 'Password',
        'password_confirm' => 'Confirm password',
        'current_password' => 'Current password',
        'new_password' => 'New password',
        'remember' => 'Keep me signed in',
        'forgot' => 'Forgot your password?',
        'login' => 'Sign in',
        'register' => 'Create account',
        'no_account' => 'Do not have an account?',
        'have_account' => 'Already registered?',
        'logout_confirm' => 'Sign out of your account?',
        'reset_title' => 'Reset your password',
        'reset_subtitle' => 'We will email you a secure link.',
        'send_link' => 'Send reset link',
        'reset_sent' => 'If that email is registered, a reset link is on its way.',
        'reset_done' => 'Your password has been changed.',
    ],

    'overview' => [
        'recent_orders' => 'Recent orders',
        'total_orders' => 'Orders placed',
        'default_address' => 'Default address',
        'no_address' => 'No address saved yet.',
        'add_address' => 'Add an address',
    ],

    'addresses' => [
        'title' => 'Saved addresses',
        'add' => 'Add address',
        'edit' => 'Edit address',
        'label' => 'Label',
        'label_placeholder' => 'Home, office…',
        'default' => 'Default',
        'make_default' => 'Make default',
        'delete_confirm' => 'Delete this address?',
        'saved' => 'Address saved.',
        'deleted' => 'Address deleted.',
        'empty' => 'You have not saved an address yet.',
    ],

    'profile' => [
        'title' => 'Your details',
        'saved' => 'Your details have been updated.',
        'language' => 'Preferred language',
    ],

    'security' => [
        'title' => 'Password',
        'subtitle' => 'Use at least 8 characters.',
        'changed' => 'Your password has been changed.',
        'wrong_current' => 'That is not your current password.',
    ],
];
