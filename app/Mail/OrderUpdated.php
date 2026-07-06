<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderUpdated extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $oldOrderStatus;
    public $oldPaymentStatus;

    public function __construct(Order $order, $oldOrderStatus, $oldPaymentStatus)
    {
        $this->order = $order;
        $this->oldOrderStatus = $oldOrderStatus;
        $this->oldPaymentStatus = $oldPaymentStatus;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Order Updated - #' . $this->order->order_number,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-updated',
        );
    }
}