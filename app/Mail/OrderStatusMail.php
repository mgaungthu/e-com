<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderStatusMail extends Mailable
{
    public function __construct(
        public string $orderNumber,
        public string $heading,
        public string $statusMessage,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->heading.' - '.$this->orderNumber);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.orders.status-update');
    }
}
