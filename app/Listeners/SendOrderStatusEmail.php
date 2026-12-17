<?php

namespace App\Listeners;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderStatusChanged;
use App\Mail\OrderStatusMail;
use App\Mail\PaymentConfirmationMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendOrderStatusEmail implements ShouldQueue
{
    public int $tries = 3;

    public function shouldQueue(OrderStatusChanged $event): bool
    {
        return match ($event->status) {
            OrderStatus::ReadyForPickup, OrderStatus::PickedUp,
            OrderStatus::Delivered, OrderStatus::Cancelled,
            PaymentStatus::Paid, PaymentStatus::Failed, PaymentStatus::Refunded => true,
            PaymentStatus::Pending => $event->previous === PaymentStatus::Failed,
            default => false,
        };
    }

    public function handle(OrderStatusChanged $event): void
    {
        $order = $event->order;
        $email = $order->customer?->email;
        if (! $email) {
            return;
        }

        if ($event->status === PaymentStatus::Paid) {
            $order->loadMissing('items', 'latestPayment.paymentMethod');
            Mail::to($email)->send(new PaymentConfirmationMail($order));
            return;
        }

        Mail::to($email)->send(new OrderStatusMail(
            orderNumber: $order->order_number,
            heading: $event->title(),
            statusMessage: $event->message(),
        ));
    }
}
