<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderPlaced extends Mailable
{
    public function __construct(public readonly Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('orders.mail.subject', ['number' => $this->order->order_number]));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.order-placed');
    }
}
